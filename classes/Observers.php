<?php
/*
 * classes/Observers.php
 * The observers that watch bookings and orders.
 *
 * Design pattern: OBSERVER (see classes/Observer.php)
 * Booking and Order call notify("some_event", $data) when something changes.
 * Every observer below gets that call in update() and only reacts to the
 * events it cares about. To add a new reaction (for example an email later),
 * we only write a new observer and attach it. Booking and Order stay the same.
 *
 *   CustomerNotifier -> tells the customer when the restaurant changes something
 *   ManagerNotifier  -> tells the manager when a customer does something
 *   CashPaymentObserver -> marks a cash payment as paid when the order is completed
 */

require_once __DIR__ . "/Observer.php";
require_once __DIR__ . "/Notification.php";
require_once __DIR__ . "/../config/Database.php";


// Sends a message to the CUSTOMER
class CustomerNotifier implements Observer
{
    public function update($event, $data)
    {
        // "2026-12-20" -> "20/12/2026" (NFR-8)
        $date = "";
        if (isset($data['booking_date'])) {
            $date = date("d/m/Y", strtotime($data['booking_date']));
        }

        if ($event == "booking_confirmed") {
            $message = $data['restaurant_name'] . " confirmed your booking for " . $date . ", " . $data['time_slot'] . ".";
            Notification::add($data['customer_id'], $message, "my_bookings.php");
        }

        if ($event == "booking_rejected") {
            $message = $data['restaurant_name'] . " could not accept your booking for " . $date . ", " . $data['time_slot'] . ".";
            Notification::add($data['customer_id'], $message, "my_bookings.php");
        }

        if ($event == "order_status_changed") {
            $message = "Your order #" . $data['order_id'] . " at " . $data['restaurant_name'] .
                       " is now " . ucfirst($data['status']) . ".";
            Notification::add($data['customer_id'], $message, "my_orders.php");
        }
    }
}


// Sends a message to the restaurant's MANAGER
class ManagerNotifier implements Observer
{
    public function update($event, $data)
    {
        $date = "";
        if (isset($data['booking_date'])) {
            $date = date("d/m/Y", strtotime($data['booking_date']));
        }

        if ($event == "booking_created") {
            $message = $data['customer_name'] . " booked Table " . $data['table_number'] . " at " .
                       $data['restaurant_name'] . " for " . $date . ", " . $data['time_slot'] . ".";
            Notification::add($data['manager_id'], $message, "manage_bookings.php");
        }

        if ($event == "booking_cancelled") {
            $message = $data['customer_name'] . " cancelled the booking for Table " . $data['table_number'] .
                       " at " . $data['restaurant_name'] . " on " . $date . ", " . $data['time_slot'] . ".";
            Notification::add($data['manager_id'], $message, "manage_bookings.php");
        }

        if ($event == "order_placed") {
            // "preorder" -> "pre-order", "takeaway" -> "takeaway order"
            if ($data['order_type'] == "preorder") {
                $kind = "pre-order";
            } else {
                $kind = "takeaway order";
            }
            $message = "New " . $kind . " #" . $data['order_id'] . " at " .
                       $data['restaurant_name'] . " from " . $data['customer_name'] . ".";
            Notification::add($data['manager_id'], $message, "manage_orders.php");
        }

        if ($event == "order_cancelled") {
            $message = $data['customer_name'] . " cancelled order #" . $data['order_id'] .
                       " at " . $data['restaurant_name'] . ".";
            Notification::add($data['manager_id'], $message, "manage_orders.php");
        }
    }
}


// Cash is paid at the restaurant, so when the order is completed
// we mark its cash payment as paid (FR-9)
class CashPaymentObserver implements Observer
{
    public function update($event, $data)
    {
        // Only interested in orders that just became "completed"
        if ($event != "order_status_changed" || $data['status'] != "completed") {
            return;
        }

        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("UPDATE payments SET status = 'paid', paid_at = NOW()
                              WHERE order_id = ? AND method = 'cash' AND status = 'unpaid'");
        $stmt->bind_param("i", $data['order_id']);
        $stmt->execute();
    }
}
