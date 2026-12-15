<?php
/*
 * classes/Booking.php
 * Database work for table bookings:
 *   create()  -> a customer books a free table (FR-6)
 *   cancel()  -> a customer cancels, up to 1 hour before the slot (FR-7)
 *   respond() -> a manager confirms or rejects a pending booking (FR-14)
 * These return ['success' => true/false, 'message' => '...']
 *
 * Design pattern: OBSERVER (this class is the "subject")
 * After each change, notify() tells the observers (classes/Observers.php),
 * which send a notification to the customer or the manager.
 * Use it like this:  $booking = new Booking();  $booking->create(...);
 */

require_once __DIR__ . "/../config/Database.php";
require_once __DIR__ . "/Observer.php";
require_once __DIR__ . "/Observers.php";
require_once __DIR__ . "/Restaurant.php";
require_once __DIR__ . "/RestaurantTable.php";

class Booking extends Subject
{
    // Customers can book up to this many days ahead
    const MAX_DAYS_AHEAD = 30;

    // Biggest group for one booking
    const MAX_GUESTS = 20;

    public function __construct()
    {
        // Observer: these two hear about every booking change
        $this->attach(new CustomerNotifier());
        $this->attach(new ManagerNotifier());
    }

    // ---------- Helpers that only read ----------

    // When does a slot start? "2026-12-20" + "7:00 PM - 8:00 PM" -> timestamp of 20/12/2026 7:00 PM
    public static function getSlotStart($date, $timeSlot)
    {
        // The part before " - " is the start time
        $parts = explode(" - ", $timeSlot);
        return strtotime($date . " " . $parts[0]);
    }

    // Checks date, slot and guests for a restaurant (used by FR-5 and FR-6).
    // Returns "" if OK, or an error message.
    public static function checkRequest($restaurant, $date, $timeSlot, $guests)
    {
        // Date must look like 2026-12-20
        if (!preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $date)) {
            return "Please choose a date.";
        }
        if ($date < date("Y-m-d")) {
            return "The date is in the past. Please choose today or a later day.";
        }
        if ($date > date("Y-m-d", strtotime("+" . self::MAX_DAYS_AHEAD . " days"))) {
            return "You can book up to " . self::MAX_DAYS_AHEAD . " days ahead.";
        }

        // Slot must be one of this restaurant's slots
        if (!in_array($timeSlot, Restaurant::getTimeSlots($restaurant))) {
            return "Please choose a time slot from the list.";
        }
        // Today: the slot must not have started yet
        if (self::getSlotStart($date, $timeSlot) <= time()) {
            return "This time slot has already started. Please choose a later one.";
        }

        if ($guests < 1 || $guests > self::MAX_GUESTS) {
            return "Number of guests must be between 1 and " . self::MAX_GUESTS . ".";
        }
        return "";
    }

    // Everything the observers need to know about one booking
    private static function getDetails($bookingId)
    {
        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT b.*, b.user_id AS customer_id, c.name AS customer_name,
                                     t.table_number, r.restaurant_id, r.name AS restaurant_name,
                                     r.owner_id AS manager_id
                              FROM bookings b
                              JOIN users c             ON b.user_id = c.user_id
                              JOIN restaurant_tables t ON b.table_id = t.table_id
                              JOIN restaurants r       ON t.restaurant_id = r.restaurant_id
                              WHERE b.booking_id = ?");
        $stmt->bind_param("i", $bookingId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // A customer's bookings, newest date first, with the pre-order (if any)
    public static function getForCustomer($userId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT b.*, t.table_number, r.restaurant_id, r.name AS restaurant_name,
                                     r.address, o.order_id
                              FROM bookings b
                              JOIN restaurant_tables t ON b.table_id = t.table_id
                              JOIN restaurants r       ON t.restaurant_id = r.restaurant_id
                              LEFT JOIN orders o       ON o.booking_id = b.booking_id
                              WHERE b.user_id = ?
                              ORDER BY b.booking_date DESC, b.booking_id DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Bookings at a manager's restaurants (FR-14).
    // $date = "" shows today and later, otherwise only that day.
    public static function getForManager($managerId, $date)
    {
        $db = Database::getInstance()->getConnection();

        $sql = "SELECT b.*, t.table_number, r.name AS restaurant_name,
                       c.name AS customer_name, c.phone AS customer_phone, o.order_id
                FROM bookings b
                JOIN restaurant_tables t ON b.table_id = t.table_id
                JOIN restaurants r       ON t.restaurant_id = r.restaurant_id
                JOIN users c             ON b.user_id = c.user_id
                LEFT JOIN orders o       ON o.booking_id = b.booking_id
                WHERE r.owner_id = ?";

        if ($date == "") {
            $sql .= " AND b.booking_date >= CURDATE()";
            $stmt = $db->prepare($sql . " ORDER BY b.booking_date, b.booking_id");
            $stmt->bind_param("i", $managerId);
        } else {
            $sql .= " AND b.booking_date = ?";
            $stmt = $db->prepare($sql . " ORDER BY b.booking_id");
            $stmt->bind_param("is", $managerId, $date);
        }
        $stmt->execute();
        $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Sort by the real start time of the slot ("10:00 AM" must come before "7:00 PM")
        usort($bookings, function ($a, $b) {
            return Booking::getSlotStart($a['booking_date'], $a['time_slot'])
                 - Booking::getSlotStart($b['booking_date'], $b['time_slot']);
        });

        return $bookings;
    }

    // ---------- Changes (each one notifies the observers) ----------

    // A customer books a table (FR-6). $form has booking_date, time_slot, party_size, table_id.
    public function create($customerId, $restaurantId, $form)
    {
        $date     = $form['booking_date'] ?? "";
        $timeSlot = $form['time_slot'] ?? "";
        $guests   = (int) ($form['party_size'] ?? 0);
        $tableId  = (int) ($form['table_id'] ?? 0);

        // Only approved restaurants take bookings
        $restaurant = Restaurant::getById($restaurantId);
        if ($restaurant == null || $restaurant['status'] != "approved") {
            return ['success' => false, 'message' => "This restaurant is not taking bookings."];
        }

        $error = self::checkRequest($restaurant, $date, $timeSlot, $guests);
        if ($error != "") {
            return ['success' => false, 'message' => $error];
        }

        // The table must still be free and big enough (someone may have booked it a moment ago)
        $freeTables = RestaurantTable::getAvailable($restaurantId, $date, $timeSlot, $guests);
        $tableIsFree = false;
        foreach ($freeTables as $table) {
            if ($table['table_id'] == $tableId) {
                $tableIsFree = true;
            }
        }
        if (!$tableIsFree) {
            return ['success' => false, 'message' => "Sorry, that table was just taken. Please pick another one."];
        }

        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        // Saved as pending until the manager confirms it.
        // The UNIQUE rule in the database is the last safety net against double booking (NFR-5).
        try {
            $stmt = $db->prepare("INSERT INTO bookings (user_id, table_id, booking_date, time_slot, party_size, status)
                                  VALUES (?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param("iissi", $customerId, $tableId, $date, $timeSlot, $guests);
            $stmt->execute();
        } catch (mysqli_sql_exception $error) {
            return ['success' => false, 'message' => "Sorry, that table was just taken. Please pick another one."];
        }

        $bookingId = $db->insert_id;

        // Observer: tell the manager about the new booking
        $this->notify("booking_created", self::getDetails($bookingId));

        return ['success' => true,
                'booking_id' => $bookingId,
                'message' => "Booking #" . $bookingId . " is saved. " . $restaurant['name'] .
                             " will confirm it soon. You can pre-order food below."];
    }

    // A customer cancels their own booking, up to 1 hour before the slot (FR-7)
    public function cancel($customerId, $bookingId)
    {
        $booking = self::getDetails($bookingId);

        if ($booking == null || $booking['customer_id'] != $customerId) {
            return ['success' => false, 'message' => "Booking not found."];
        }
        if ($booking['status'] != "pending" && $booking['status'] != "confirmed") {
            return ['success' => false, 'message' => "This booking is already " . $booking['status'] . "."];
        }

        // 3600 seconds = 1 hour
        $startsAt = self::getSlotStart($booking['booking_date'], $booking['time_slot']);
        if ($startsAt - time() < 3600) {
            return ['success' => false,
                    'message' => "Bookings can be cancelled only up to 1 hour before the time slot."];
        }

        $this->setStatus($bookingId, "cancelled");

        // Observer: tell the manager
        $booking['status'] = "cancelled";
        $this->notify("booking_cancelled", $booking);

        return ['success' => true, 'message' => "Your booking at " . $booking['restaurant_name'] . " was cancelled."];
    }

    // A manager confirms or rejects a pending booking (FR-14). $newStatus = 'confirmed' or 'rejected'.
    public function respond($managerId, $bookingId, $newStatus)
    {
        if ($newStatus != "confirmed" && $newStatus != "rejected") {
            return ['success' => false, 'message' => "Unknown action."];
        }

        $booking = self::getDetails($bookingId);

        // Must be a booking at one of this manager's restaurants
        if ($booking == null || $booking['manager_id'] != $managerId) {
            return ['success' => false, 'message' => "Booking not found."];
        }
        // Only pending bookings can be changed (stops double clicks)
        if ($booking['status'] != "pending") {
            return ['success' => false, 'message' => "This booking is already " . $booking['status'] . "."];
        }

        $this->setStatus($bookingId, $newStatus);

        // Observer: tell the customer ("booking_confirmed" or "booking_rejected")
        $booking['status'] = $newStatus;
        $this->notify("booking_" . $newStatus, $booking);

        return ['success' => true,
                'message' => "Booking #" . $bookingId . " for " . $booking['customer_name'] . " is now " . $newStatus . "."];
    }

    // Saves the new status. Cancelled and rejected bookings free the table
    // (is_active = NULL, see database/restora.sql) and lose their pre-order.
    private function setStatus($bookingId, $newStatus)
    {
        $db = Database::getInstance()->getConnection();

        if ($newStatus == "confirmed") {
            $stmt = $db->prepare("UPDATE bookings SET status = 'confirmed' WHERE booking_id = ?");
            $stmt->bind_param("i", $bookingId);
            $stmt->execute();
            return;
        }

        // Cancelled or rejected: free the table
        $stmt = $db->prepare("UPDATE bookings SET status = ?, is_active = NULL WHERE booking_id = ?");
        $stmt->bind_param("si", $newStatus, $bookingId);
        $stmt->execute();

        // The kitchen has not started the pre-order yet, so cancel it too
        $stmt = $db->prepare("UPDATE orders SET status = 'cancelled' WHERE booking_id = ? AND status = 'pending'");
        $stmt->bind_param("i", $bookingId);
        $stmt->execute();
    }
}
