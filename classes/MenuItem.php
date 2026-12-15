<?php
/*
 * classes/MenuItem.php
 * Database work for menu items (FR-13):
 *   add(), update(), toggleAvailable(), remove()
 * These return ['success' => true/false, 'message' => '...']
 */

require_once __DIR__ . "/../config/Database.php";

class MenuItem
{
    // Choices for the "Category" dropdown
    const CATEGORIES = ["Starter", "Main", "Bread", "Rice", "Sides", "Dessert", "Drinks"];

    // All items of a restaurant.
    // $onlyAvailable = true hides items marked "unavailable" (customer pages).
    public static function getForRestaurant($restaurantId, $onlyAvailable)
    {
        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM menu_items WHERE restaurant_id = ?";
        if ($onlyAvailable) {
            $sql .= " AND is_available = 1";
        }
        // Order the menu like a real one: starters first, drinks last
        $sql .= " ORDER BY FIELD(category, 'Starter', 'Main', 'Bread', 'Rice', 'Sides', 'Dessert', 'Drinks'), name";

        $stmt = $db->prepare($sql);
        $stmt->bind_param("i", $restaurantId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Checks the form. Returns "" if OK, or an error message.
    private static function checkForm($name, $category, $price)
    {
        if (strlen($name) < 2) {
            return "Item name is too short.";
        }
        if (!in_array($category, self::CATEGORIES)) {
            return "Please choose a category from the list.";
        }
        if (!is_numeric($price) || $price <= 0 || $price > 100000) {
            return "Price must be a number between 1 and 100000 Taka.";
        }
        return "";
    }

    // Adds a new menu item
    public static function add($restaurantId, $form)
    {
        $name     = trim($form['name'] ?? "");
        $category = $form['category'] ?? "";
        $price    = trim($form['price'] ?? "");

        $error = self::checkForm($name, $category, $price);
        if ($error != "") {
            return ['success' => false, 'message' => $error];
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("INSERT INTO menu_items (restaurant_id, name, category, price) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issd", $restaurantId, $name, $category, $price);
        $stmt->execute();

        return ['success' => true, 'message' => "\"" . $name . "\" was added to the menu."];
    }

    // Changes name, category and price.
    // Old orders keep their old price (order_items.unit_price), so this is safe.
    public static function update($restaurantId, $itemId, $form)
    {
        $name     = trim($form['name'] ?? "");
        $category = $form['category'] ?? "";
        $price    = trim($form['price'] ?? "");

        $error = self::checkForm($name, $category, $price);
        if ($error != "") {
            return ['success' => false, 'message' => $error];
        }

        // "AND restaurant_id = ?" makes sure the item belongs to this restaurant
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE menu_items SET name = ?, category = ?, price = ?
                              WHERE item_id = ? AND restaurant_id = ?");
        $stmt->bind_param("ssdii", $name, $category, $price, $itemId, $restaurantId);
        $stmt->execute();

        return ['success' => true, 'message' => "\"" . $name . "\" was saved."];
    }

    // Available <-> unavailable (e.g. sold out today)
    public static function toggleAvailable($restaurantId, $itemId)
    {
        $db = Database::getInstance()->getConnection();

        // "1 - is_available" turns 1 into 0 and 0 into 1
        $stmt = $db->prepare("UPDATE menu_items SET is_available = 1 - is_available
                              WHERE item_id = ? AND restaurant_id = ?");
        $stmt->bind_param("ii", $itemId, $restaurantId);
        $stmt->execute();

        if ($stmt->affected_rows == 0) {
            return ['success' => false, 'message' => "Menu item not found."];
        }
        return ['success' => true, 'message' => "Availability changed."];
    }

    // Removes an item, but only if nobody ever ordered it
    // (old orders must keep pointing to a real item)
    public static function remove($restaurantId, $itemId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT COUNT(*) AS total FROM order_items WHERE item_id = ?");
        $stmt->bind_param("i", $itemId);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()['total'] > 0) {
            return ['success' => false,
                    'message' => "This item is in past orders, so it cannot be removed. Mark it unavailable instead."];
        }

        $stmt = $db->prepare("DELETE FROM menu_items WHERE item_id = ? AND restaurant_id = ?");
        $stmt->bind_param("ii", $itemId, $restaurantId);
        $stmt->execute();

        if ($stmt->affected_rows == 0) {
            return ['success' => false, 'message' => "Menu item not found."];
        }
        return ['success' => true, 'message' => "The item was removed from the menu."];
    }
}
