<?php
/*
 * classes/Restaurant.php
 * Database work for restaurants:
 *   create()       -> a manager adds a restaurant (FR-11)
 *   updateStatus() -> an admin approves or rejects it (FR-16)
 * Both return ['success' => true/false, 'message' => '...']
 */

require_once __DIR__ . "/../config/Database.php";

class Restaurant
{
    // Areas of Dhaka for the "Area" dropdown
    const AREAS = ["Badda", "Banani", "Bashundhara", "Dhanmondi", "Gulshan",
                   "Mirpur", "Mohammadpur", "Motijheel", "Old Dhaka", "Uttara"];

    // Types of food for the "Cuisine" dropdown
    const CUISINES = ["Bangladeshi", "Cafe", "Chinese", "Fast Food", "Indian",
                      "Italian", "Japanese", "Thai", "Other"];

    // Saves a new restaurant as 'pending' until an admin approves it.
    // $form is the $_POST array from add_restaurant.php.
    public static function create($ownerId, $form)
    {
        $name    = trim($form['name'] ?? "");
        $area    = $form['area'] ?? "";
        $address = trim($form['address'] ?? "");
        $cuisine = $form['cuisine'] ?? "";
        $opening = $form['opening_time'] ?? "";
        $closing = $form['closing_time'] ?? "";

        // Check the values
        if ($name == "" || $address == "" || $opening == "" || $closing == "") {
            return ['success' => false, 'message' => "Please fill in all the boxes."];
        }
        if (strlen($name) < 2) {
            return ['success' => false, 'message' => "Restaurant name is too short."];
        }
        // Area and cuisine must be from our lists
        if (!in_array($area, self::AREAS)) {
            return ['success' => false, 'message' => "Please choose an area from the list."];
        }
        if (!in_array($cuisine, self::CUISINES)) {
            return ['success' => false, 'message' => "Please choose a cuisine from the list."];
        }
        // Times are "HH:MM" text, so they can be compared directly
        if ($closing <= $opening) {
            return ['success' => false, 'message' => "Closing time must be later than opening time."];
        }

        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        // Same manager can't add two restaurants with the same name
        $stmt = $db->prepare("SELECT restaurant_id FROM restaurants WHERE owner_id = ? AND name = ?");
        $stmt->bind_param("is", $ownerId, $name);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc() != null) {
            return ['success' => false, 'message' => "You already have a restaurant called \"" . $name . "\"."];
        }

        // Save it
        $stmt = $db->prepare("INSERT INTO restaurants
                                  (owner_id, name, area, address, cuisine, opening_time, closing_time, status)
                              VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("issssss", $ownerId, $name, $area, $address, $cuisine, $opening, $closing);

        if (!$stmt->execute()) {
            return ['success' => false, 'message' => "Could not save the restaurant. Please try again."];
        }

        return ['success' => true,
                'message' => "\"" . $name . "\" was added. It will appear to customers after an admin approves it."];
    }

    // Approves or rejects a pending restaurant ($newStatus = 'approved' or 'rejected')
    public static function updateStatus($restaurantId, $newStatus)
    {
        if ($newStatus != "approved" && $newStatus != "rejected") {
            return ['success' => false, 'message' => "Unknown action."];
        }

        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        // Get the name for the message
        $stmt = $db->prepare("SELECT name, status FROM restaurants WHERE restaurant_id = ?");
        $stmt->bind_param("i", $restaurantId);
        $stmt->execute();
        $restaurant = $stmt->get_result()->fetch_assoc();

        if ($restaurant == null) {
            return ['success' => false, 'message' => "Restaurant not found."];
        }
        // Only pending restaurants can be changed (stops double clicks)
        if ($restaurant['status'] != "pending") {
            return ['success' => false, 'message' => "\"" . $restaurant['name'] . "\" was already " . $restaurant['status'] . "."];
        }

        $stmt = $db->prepare("UPDATE restaurants SET status = ? WHERE restaurant_id = ?");
        $stmt->bind_param("si", $newStatus, $restaurantId);
        $stmt->execute();

        return ['success' => true, 'message' => "\"" . $restaurant['name'] . "\" is now " . $newStatus . "."];
    }
}
