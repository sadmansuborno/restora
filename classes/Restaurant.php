<?php
/*
 * classes/Restaurant.php
 * Database work for restaurants:
 *   create()         -> a manager adds a restaurant (FR-11)
 *   updateStatus()   -> an admin approves or rejects it (FR-16)
 *   updateSettings() -> a manager changes opening hours and slot length (FR-12)
 * These return ['success' => true/false, 'message' => '...']
 *
 * The other functions only read restaurants (search, one restaurant,
 * a manager's restaurants, the time slots of a restaurant).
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

    // Choices for "slot length" in minutes (FR-12)
    const SLOT_LENGTHS = [30, 60, 90, 120];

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

    // Approved restaurants for customers and visitors (FR-3).
    // Every filter is optional: "" means "any".
    public static function search($text, $area, $cuisine)
    {
        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        // Build the query step by step, only adding the filters that are used
        $sql    = "SELECT * FROM restaurants WHERE status = 'approved'";
        $types  = "";
        $values = [];

        if ($text != "") {
            $sql .= " AND (name LIKE ? OR area LIKE ? OR cuisine LIKE ?)";
            $like = "%" . $text . "%";
            $types .= "sss";
            $values[] = $like;
            $values[] = $like;
            $values[] = $like;
        }
        if ($area != "") {
            $sql .= " AND area = ?";
            $types .= "s";
            $values[] = $area;
        }
        if ($cuisine != "") {
            $sql .= " AND cuisine = ?";
            $types .= "s";
            $values[] = $cuisine;
        }
        $sql .= " ORDER BY name";

        $stmt = $db->prepare($sql);
        if ($types != "") {
            // "..." passes each value in the list as its own argument
            $stmt->bind_param($types, ...$values);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // One restaurant by id, or null
    public static function getById($restaurantId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM restaurants WHERE restaurant_id = ?");
        $stmt->bind_param("i", $restaurantId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // All restaurants of one manager
    public static function getOwnedBy($ownerId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM restaurants WHERE owner_id = ? ORDER BY name");
        $stmt->bind_param("i", $ownerId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Used by the manager pages (tables, menu): picks the restaurant from the
    // address bar, but only if this manager owns it. Otherwise the first one.
    // Returns null if the manager has no restaurants.
    public static function pickOwned($ownerId, $restaurantId)
    {
        $owned = self::getOwnedBy($ownerId);

        foreach ($owned as $restaurant) {
            if ($restaurant['restaurant_id'] == $restaurantId) {
                return $restaurant;
            }
        }

        if (count($owned) > 0) {
            return $owned[0];
        }
        return null;
    }

    // Every restaurant with its owner's name (admin page)
    public static function getAll()
    {
        $db = Database::getInstance()->getConnection();

        // No user input here, so plain query() is fine
        $result = $db->query("SELECT r.*, u.name AS owner_name
                              FROM restaurants r
                              JOIN users u ON r.owner_id = u.user_id
                              ORDER BY FIELD(r.status, 'pending', 'approved', 'rejected'), r.name");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // The booking slots of a restaurant, e.g. ["11:00 AM - 12:00 PM", "12:00 PM - 1:00 PM", ...]
    // Starts at opening time and adds slot_length minutes until closing time.
    public static function getTimeSlots($restaurant)
    {
        $slots = [];

        // Any date works here, we only need the times
        $start  = strtotime("2000-01-01 " . $restaurant['opening_time']);
        $close  = strtotime("2000-01-01 " . $restaurant['closing_time']);
        $length = $restaurant['slot_length'] * 60;    // minutes -> seconds

        // Only whole slots that end before closing time
        while ($start + $length <= $close) {
            $slots[] = date("g:i A", $start) . " - " . date("g:i A", $start + $length);
            $start = $start + $length;
        }

        return $slots;
    }

    // A manager changes opening hours and slot length (FR-12)
    public static function updateSettings($restaurantId, $ownerId, $form)
    {
        $opening    = $form['opening_time'] ?? "";
        $closing    = $form['closing_time'] ?? "";
        $slotLength = (int) ($form['slot_length'] ?? 0);

        if ($opening == "" || $closing == "") {
            return ['success' => false, 'message' => "Please enter both opening and closing time."];
        }
        // Times from the form are "HH:MM", but the database gives "HH:MM:SS",
        // so cut both to 5 letters before comparing
        $opening = substr($opening, 0, 5);
        $closing = substr($closing, 0, 5);

        if ($closing <= $opening) {
            return ['success' => false, 'message' => "Closing time must be later than opening time."];
        }
        if (!in_array($slotLength, self::SLOT_LENGTHS)) {
            return ['success' => false, 'message' => "Please choose a slot length from the list."];
        }

        // Must be this manager's restaurant
        $restaurant = self::getById($restaurantId);
        if ($restaurant == null || $restaurant['owner_id'] != $ownerId) {
            return ['success' => false, 'message' => "Restaurant not found."];
        }

        // Nothing changed?
        $sameHours = substr($restaurant['opening_time'], 0, 5) == $opening
                  && substr($restaurant['closing_time'], 0, 5) == $closing;
        if ($sameHours && $restaurant['slot_length'] == $slotLength) {
            return ['success' => true, 'message' => "Nothing to change."];
        }

        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        // New hours or slot length would move the slots, and old bookings could
        // then overlap new ones. So only allow it when nothing is booked ahead.
        $stmt = $db->prepare("SELECT COUNT(*) AS total
                              FROM bookings b
                              JOIN restaurant_tables t ON b.table_id = t.table_id
                              WHERE t.restaurant_id = ?
                              AND b.booking_date >= CURDATE()
                              AND b.status IN ('pending', 'confirmed')");
        $stmt->bind_param("i", $restaurantId);
        $stmt->execute();
        $upcoming = $stmt->get_result()->fetch_assoc()['total'];

        if ($upcoming > 0) {
            return ['success' => false,
                    'message' => "You have " . $upcoming . " upcoming booking(s). Hours and slot length can be changed only when nothing is booked ahead."];
        }

        $stmt = $db->prepare("UPDATE restaurants SET opening_time = ?, closing_time = ?, slot_length = ?
                              WHERE restaurant_id = ?");
        $stmt->bind_param("ssii", $opening, $closing, $slotLength, $restaurantId);
        $stmt->execute();

        return ['success' => true, 'message' => "Opening hours and slot length saved."];
    }
}
