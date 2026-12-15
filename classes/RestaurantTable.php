<?php
/*
 * classes/RestaurantTable.php
 * Database work for the tables inside a restaurant:
 *   add(), update(), remove()  -> a manager manages tables (FR-12)
 *   getAvailable()             -> free tables for a date and slot (FR-5)
 * add/update/remove return ['success' => true/false, 'message' => '...']
 */

require_once __DIR__ . "/../config/Database.php";

class RestaurantTable
{
    // Biggest table we allow
    const MAX_CAPACITY = 20;

    // All tables of a restaurant, smallest number first
    public static function getForRestaurant($restaurantId)
    {
        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM restaurant_tables WHERE restaurant_id = ? ORDER BY table_number");
        $stmt->bind_param("i", $restaurantId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Tables with enough seats that have no active booking in that slot (FR-5)
    public static function getAvailable($restaurantId, $date, $timeSlot, $guests)
    {
        $db = Database::getInstance()->getConnection();

        // NOT IN (...) = skip tables that already have a pending or confirmed booking
        $stmt = $db->prepare("SELECT * FROM restaurant_tables
                              WHERE restaurant_id = ?
                              AND capacity >= ?
                              AND table_id NOT IN (
                                  SELECT table_id FROM bookings
                                  WHERE booking_date = ? AND time_slot = ? AND is_active = 1
                              )
                              ORDER BY capacity, table_number");
        $stmt->bind_param("iiss", $restaurantId, $guests, $date, $timeSlot);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Checks the table number and seats typed in the form.
    // Returns "" if OK, or an error message.
    private static function checkForm($tableNumber, $capacity)
    {
        if ($tableNumber < 1 || $tableNumber > 999) {
            return "Table number must be between 1 and 999.";
        }
        if ($capacity < 1 || $capacity > self::MAX_CAPACITY) {
            return "Seats must be between 1 and " . self::MAX_CAPACITY . ".";
        }
        return "";
    }

    // Is this table number already used in this restaurant?
    // $skipTableId lets update() ignore the table being edited.
    private static function numberTaken($restaurantId, $tableNumber, $skipTableId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT table_id FROM restaurant_tables
                              WHERE restaurant_id = ? AND table_number = ? AND table_id != ?");
        $stmt->bind_param("iii", $restaurantId, $tableNumber, $skipTableId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() != null;
    }

    // Adds a table to a restaurant
    public static function add($restaurantId, $form)
    {
        $tableNumber = (int) ($form['table_number'] ?? 0);
        $capacity    = (int) ($form['capacity'] ?? 0);

        $error = self::checkForm($tableNumber, $capacity);
        if ($error != "") {
            return ['success' => false, 'message' => $error];
        }
        if (self::numberTaken($restaurantId, $tableNumber, 0)) {
            return ['success' => false, 'message' => "Table " . $tableNumber . " already exists."];
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("INSERT INTO restaurant_tables (restaurant_id, table_number, capacity) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $restaurantId, $tableNumber, $capacity);
        $stmt->execute();

        return ['success' => true, 'message' => "Table " . $tableNumber . " (" . $capacity . " seats) was added."];
    }

    // Changes the number or seats of a table
    public static function update($restaurantId, $tableId, $form)
    {
        $tableNumber = (int) ($form['table_number'] ?? 0);
        $capacity    = (int) ($form['capacity'] ?? 0);

        $error = self::checkForm($tableNumber, $capacity);
        if ($error != "") {
            return ['success' => false, 'message' => $error];
        }
        if (self::numberTaken($restaurantId, $tableNumber, $tableId)) {
            return ['success' => false, 'message' => "Table " . $tableNumber . " already exists."];
        }

        // "AND restaurant_id = ?" makes sure the table belongs to this restaurant
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE restaurant_tables SET table_number = ?, capacity = ?
                              WHERE table_id = ? AND restaurant_id = ?");
        $stmt->bind_param("iiii", $tableNumber, $capacity, $tableId, $restaurantId);
        $stmt->execute();

        return ['success' => true, 'message' => "Table " . $tableNumber . " was saved."];
    }

    // Removes a table, but only if it was never booked
    // (old bookings must keep pointing to a real table)
    public static function remove($restaurantId, $tableId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT COUNT(*) AS total FROM bookings WHERE table_id = ?");
        $stmt->bind_param("i", $tableId);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()['total'] > 0) {
            return ['success' => false, 'message' => "This table has bookings, so it cannot be removed."];
        }

        $stmt = $db->prepare("DELETE FROM restaurant_tables WHERE table_id = ? AND restaurant_id = ?");
        $stmt->bind_param("ii", $tableId, $restaurantId);
        $stmt->execute();

        if ($stmt->affected_rows == 0) {
            return ['success' => false, 'message' => "Table not found."];
        }
        return ['success' => true, 'message' => "The table was removed."];
    }
}
