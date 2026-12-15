<?php
/*
 * classes/User.php
 * The User class and its 3 child classes: Customer, Manager and Admin.
 * Each child sets its own dashboard title, menu links, data and view.
 * The objects are created by UserFactory.
 */

// Base class with the info every user has
abstract class User
{
    protected $userId;
    protected $name;
    protected $email;
    protected $phone;
    protected $role;

    // $row is one row from the users table
    public function __construct($row)
    {
        $this->userId = $row['user_id'];
        $this->name   = $row['name'];
        $this->email  = $row['email'];
        $this->phone  = $row['phone'];
        $this->role   = $row['role'];
    }

    public function getId()    { return $this->userId; }
    public function getName()  { return $this->name; }
    public function getEmail() { return $this->email; }
    public function getPhone() { return $this->phone; }
    public function getRole()  { return $this->role; }

    // Every child class must write these

    // The big heading on the dashboard
    abstract public function getDashboardTitle();

    // The links shown in the top menu bar for this role
    abstract public function getMenuLinks();

    // Loads the numbers and lists from the database for the dashboard
    abstract public function getDashboardData();

    // The file inside "includes/" that draws this role's dashboard
    abstract public function getDashboardView();
}


// Customer: books tables and orders food
class Customer extends User
{
    public function getDashboardTitle()
    {
        return "Find a table, skip the queue";
    }

    public function getMenuLinks()
    {
        // label => page
        return [
            "Home"         => "dashboard.php",
            "Restaurants"  => "restaurants.php",
            "My Bookings"  => "my_bookings.php",
            "My Orders"    => "my_orders.php",
        ];
    }

    public function getDashboardData()
    {
        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        $data = [];

        // 1. Approved restaurants, filtered by the search box if used
        $search = isset($_GET['search']) ? trim($_GET['search']) : "";

        if ($search != "") {
            // Search in name, area and cuisine
            $like = "%" . $search . "%";
            $stmt = $db->prepare("SELECT * FROM restaurants
                                  WHERE status = 'approved'
                                  AND (name LIKE ? OR area LIKE ? OR cuisine LIKE ?)
                                  ORDER BY name");
            $stmt->bind_param("sss", $like, $like, $like);
        } else {
            $stmt = $db->prepare("SELECT * FROM restaurants WHERE status = 'approved' ORDER BY name");
        }
        $stmt->execute();
        $data['restaurants'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $data['search'] = $search;

        // 2. Upcoming bookings (today or later, not cancelled)
        $stmt = $db->prepare("SELECT b.booking_id, b.booking_date, b.time_slot, b.party_size, b.status,
                                     r.name AS restaurant_name, t.table_number
                              FROM bookings b
                              JOIN restaurant_tables t ON b.table_id = t.table_id
                              JOIN restaurants r       ON t.restaurant_id = r.restaurant_id
                              WHERE b.user_id = ?
                              AND b.booking_date >= CURDATE()
                              AND b.status IN ('pending', 'confirmed')
                              ORDER BY b.booking_date");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $data['bookings'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // 3. Number of active orders
        $stmt = $db->prepare("SELECT COUNT(*) AS total FROM orders
                              WHERE user_id = ? AND status IN ('pending', 'preparing', 'ready')");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $data['activeOrders'] = $stmt->get_result()->fetch_assoc()['total'];

        return $data;
    }

    public function getDashboardView()
    {
        return "dashboard_customer.php";
    }
}


// Manager: runs one or more restaurants
class Manager extends User
{
    public function getDashboardTitle()
    {
        return "Restaurant Dashboard";
    }

    public function getMenuLinks()
    {
        return [
            "Dashboard" => "dashboard.php",
            "Tables"    => "manage_tables.php",
            "Menu"      => "manage_menu.php",
            "Bookings"  => "manage_bookings.php",
            "Orders"    => "manage_orders.php",
        ];
    }

    public function getDashboardData()
    {
        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();
        $data = [];

        // 1. Restaurants owned by this manager
        $stmt = $db->prepare("SELECT * FROM restaurants WHERE owner_id = ? ORDER BY name");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $data['restaurants'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // 2. Bookings waiting to be confirmed
        $stmt = $db->prepare("SELECT COUNT(*) AS total
                              FROM bookings b
                              JOIN restaurant_tables t ON b.table_id = t.table_id
                              JOIN restaurants r       ON t.restaurant_id = r.restaurant_id
                              WHERE r.owner_id = ? AND b.status = 'pending'");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $data['pendingBookings'] = $stmt->get_result()->fetch_assoc()['total'];

        // 3. Orders not finished yet
        $stmt = $db->prepare("SELECT COUNT(*) AS total
                              FROM orders o
                              JOIN restaurants r ON o.restaurant_id = r.restaurant_id
                              WHERE r.owner_id = ? AND o.status IN ('pending', 'preparing', 'ready')");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $data['activeOrders'] = $stmt->get_result()->fetch_assoc()['total'];

        // 4. Menu items in all their restaurants
        $stmt = $db->prepare("SELECT COUNT(*) AS total
                              FROM menu_items m
                              JOIN restaurants r ON m.restaurant_id = r.restaurant_id
                              WHERE r.owner_id = ?");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $data['menuItems'] = $stmt->get_result()->fetch_assoc()['total'];

        return $data;
    }

    public function getDashboardView()
    {
        return "dashboard_manager.php";
    }
}


// Admin: runs the whole website
class Admin extends User
{
    public function getDashboardTitle()
    {
        return "Admin Panel";
    }

    public function getMenuLinks()
    {
        return [
            "Dashboard"   => "dashboard.php",
            "Restaurants" => "admin_restaurants.php",
            "Users"       => "admin_users.php",
        ];
    }

    public function getDashboardData()
    {
        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();
        $data = [];

        // No user input here, so plain query() is fine

        // 1. Number of users per role (start each at 0)
        $result = $db->query("SELECT role, COUNT(*) AS total FROM users GROUP BY role");
        $data['userCounts'] = ['customer' => 0, 'manager' => 0, 'admin' => 0];
        while ($row = $result->fetch_assoc()) {
            $data['userCounts'][$row['role']] = $row['total'];
        }

        // 2. Blocked users
        $result = $db->query("SELECT COUNT(*) AS total FROM users WHERE is_blocked = 1");
        $data['blockedUsers'] = $result->fetch_assoc()['total'];

        // 3. Restaurants waiting for approval
        $result = $db->query("SELECT r.restaurant_id, r.name, r.area, r.cuisine, u.name AS owner_name
                              FROM restaurants r
                              JOIN users u ON r.owner_id = u.user_id
                              WHERE r.status = 'pending'
                              ORDER BY r.restaurant_id");
        $data['pendingRestaurants'] = $result->fetch_all(MYSQLI_ASSOC);

        // 4. Approved restaurants
        $result = $db->query("SELECT COUNT(*) AS total FROM restaurants WHERE status = 'approved'");
        $data['approvedRestaurants'] = $result->fetch_assoc()['total'];

        // 5. Restaurants already approved or rejected, newest first
        $result = $db->query("SELECT r.name, r.area, r.status, u.name AS owner_name
                              FROM restaurants r
                              JOIN users u ON r.owner_id = u.user_id
                              WHERE r.status != 'pending'
                              ORDER BY r.restaurant_id DESC");
        $data['reviewedRestaurants'] = $result->fetch_all(MYSQLI_ASSOC);

        return $data;
    }

    public function getDashboardView()
    {
        return "dashboard_admin.php";
    }
}
