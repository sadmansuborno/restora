<?php
/*
 * classes/Order.php
 * Database work for food orders:
 *   place()          -> a customer orders food: pre-order or takeaway (FR-8, FR-9)
 *   cancel()         -> a customer cancels an order the kitchen has not started
 *   updateStatus()   -> a manager moves an order along (FR-15)
 * These return ['success' => true/false, 'message' => '...']
 *
 * Design pattern: OBSERVER (this class is the "subject")
 * After each change, notify() tells the observers (classes/Observers.php):
 * the customer and manager get a notification, and a cash payment is marked
 * as paid when the order is completed.
 *
 * Design pattern: STRATEGY (used in place())
 * The payment is saved by a CashPayment or BkashPayment object (classes/Payment.php).
 */

require_once __DIR__ . "/../config/Database.php";
require_once __DIR__ . "/Observer.php";
require_once __DIR__ . "/Observers.php";
require_once __DIR__ . "/Payment.php";
require_once __DIR__ . "/Restaurant.php";
require_once __DIR__ . "/MenuItem.php";

class Order extends Subject
{
    // The order of the kitchen steps (FR-10).
    // For each status: the statuses a manager may change it to.
    const NEXT_STATUS = [
        'pending'   => ['preparing', 'cancelled'],
        'preparing' => ['ready'],
        'ready'     => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    // Most of one item in one order
    const MAX_QUANTITY = 20;

    public function __construct()
    {
        // Observer: these hear about every order change
        $this->attach(new CustomerNotifier());
        $this->attach(new ManagerNotifier());
        $this->attach(new CashPaymentObserver());
    }

    // ---------- Helpers that only read ----------

    // Everything the observers need to know about one order
    private static function getDetails($orderId)
    {
        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT o.*, o.user_id AS customer_id, c.name AS customer_name,
                                     r.name AS restaurant_name, r.owner_id AS manager_id
                              FROM orders o
                              JOIN users c       ON o.user_id = c.user_id
                              JOIN restaurants r ON o.restaurant_id = r.restaurant_id
                              WHERE o.order_id = ?");
        $stmt->bind_param("i", $orderId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Adds an 'items' list to each order: [ [name, quantity, unit_price], ... ]
    private static function addItems($orders)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT oi.quantity, oi.unit_price, m.name
                              FROM order_items oi
                              JOIN menu_items m ON oi.item_id = m.item_id
                              WHERE oi.order_id = ?");

        // "&$order" lets us change each order inside the list
        foreach ($orders as &$order) {
            $stmt->bind_param("i", $order['order_id']);
            $stmt->execute();
            $order['items'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        unset($order);

        return $orders;
    }

    // The columns both order lists need: order, restaurant, booking and payment
    const LIST_SQL = "SELECT o.*, r.name AS restaurant_name, c.name AS customer_name, c.phone AS customer_phone,
                             b.booking_date, b.time_slot, t.table_number,
                             p.method AS payment_method, p.status AS payment_status, p.transaction_id
                      FROM orders o
                      JOIN restaurants r            ON o.restaurant_id = r.restaurant_id
                      JOIN users c                  ON o.user_id = c.user_id
                      LEFT JOIN bookings b          ON o.booking_id = b.booking_id
                      LEFT JOIN restaurant_tables t ON b.table_id = t.table_id
                      LEFT JOIN payments p          ON p.order_id = o.order_id";

    // A customer's orders, newest first (FR-10)
    public static function getForCustomer($userId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare(self::LIST_SQL . " WHERE o.user_id = ? ORDER BY o.created_at DESC, o.order_id DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return self::addItems($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    // Orders at a manager's restaurants (FR-15).
    // $onlyActive = true hides completed and cancelled orders.
    public static function getForManager($managerId, $onlyActive)
    {
        $db = Database::getInstance()->getConnection();

        $sql = self::LIST_SQL . " WHERE r.owner_id = ?";
        if ($onlyActive) {
            $sql .= " AND o.status IN ('pending', 'preparing', 'ready')";
        }
        // Oldest first, so the kitchen works in order
        $sql .= " ORDER BY o.created_at, o.order_id";

        $stmt = $db->prepare($sql);
        $stmt->bind_param("i", $managerId);
        $stmt->execute();
        return self::addItems($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    // Checks that a booking can get a pre-order.
    // Returns the booking row, or an error message (text).
    public static function checkBookingForPreorder($customerId, $bookingId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT b.*, t.restaurant_id, o.order_id
                              FROM bookings b
                              JOIN restaurant_tables t ON b.table_id = t.table_id
                              LEFT JOIN orders o       ON o.booking_id = b.booking_id
                              WHERE b.booking_id = ? AND b.user_id = ?");
        $stmt->bind_param("ii", $bookingId, $customerId);
        $stmt->execute();
        $booking = $stmt->get_result()->fetch_assoc();

        if ($booking == null) {
            return "Booking not found.";
        }
        if ($booking['status'] != "pending" && $booking['status'] != "confirmed") {
            return "This booking is " . $booking['status'] . ", so it cannot get a pre-order.";
        }
        if ($booking['booking_date'] < date("Y-m-d")) {
            return "This booking is in the past.";
        }
        // One pre-order per booking (1 : 0..1)
        if ($booking['order_id'] != null) {
            return "This booking already has a pre-order (#" . $booking['order_id'] . ").";
        }
        return $booking;
    }

    // ---------- Changes (each one notifies the observers) ----------

    // A customer places an order (FR-8) and chooses how to pay (FR-9).
    // $bookingId = 0 means takeaway, otherwise it is a pre-order for that booking.
    // $form['qty'] is a list: item_id => quantity. $form['payment_method'] is cash or bkash.
    public function place($customerId, $restaurantId, $bookingId, $form)
    {
        // Only approved restaurants take orders
        $restaurant = Restaurant::getById($restaurantId);
        if ($restaurant == null || $restaurant['status'] != "approved") {
            return ['success' => false, 'message' => "This restaurant is not taking orders."];
        }

        // Pre-order: the booking must be the customer's, active, and at this restaurant
        $orderType = "takeaway";
        if ($bookingId > 0) {
            $booking = self::checkBookingForPreorder($customerId, $bookingId);
            if (is_string($booking)) {
                return ['success' => false, 'message' => $booking];
            }
            if ($booking['restaurant_id'] != $restaurantId) {
                return ['success' => false, 'message' => "This booking is at a different restaurant."];
            }
            $orderType = "preorder";
        }

        // Strategy: pick the payment method
        $strategies = [
            'cash'  => new CashPayment(),
            'bkash' => new BkashPayment(),
        ];
        $method = $form['payment_method'] ?? "";
        if (!isset($strategies[$method])) {
            return ['success' => false, 'message' => "Please choose how you will pay."];
        }
        $payment = new PaymentProcessor($strategies[$method]);

        // Each payment method checks its own boxes
        $error = $payment->check($form);
        if ($error != "") {
            return ['success' => false, 'message' => $error];
        }

        // Build the cart from the menu (prices come from the database, never from the form)
        $quantities = $form['qty'] ?? [];
        if (!is_array($quantities)) {
            $quantities = [];
        }

        $cart  = [];
        $total = 0;
        foreach (MenuItem::getForRestaurant($restaurantId, true) as $item) {
            $quantity = (int) ($quantities[$item['item_id']] ?? 0);

            if ($quantity < 0 || $quantity > self::MAX_QUANTITY) {
                return ['success' => false, 'message' => "You can order 0 to " . self::MAX_QUANTITY . " of each item."];
            }
            if ($quantity > 0) {
                $cart[] = ['item_id' => $item['item_id'], 'quantity' => $quantity, 'unit_price' => $item['price']];
                $total  = $total + $quantity * $item['price'];
            }
        }

        if (count($cart) == 0) {
            return ['success' => false, 'message' => "Your cart is empty. Please add at least one item."];
        }

        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        // Transaction: the order, its items and the payment are saved together,
        // or nothing is saved if something goes wrong
        $db->begin_transaction();
        try {
            // Takeaway orders have no booking (NULL)
            $bookingValue = null;
            if ($bookingId > 0) {
                $bookingValue = $bookingId;
            }

            $stmt = $db->prepare("INSERT INTO orders (user_id, restaurant_id, booking_id, order_type, total_amount, status)
                                  VALUES (?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param("iiisd", $customerId, $restaurantId, $bookingValue, $orderType, $total);
            $stmt->execute();
            $orderId = $db->insert_id;

            // unit_price keeps today's price even if the menu changes later
            $stmt = $db->prepare("INSERT INTO order_items (order_id, item_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
            foreach ($cart as $line) {
                $stmt->bind_param("iiid", $orderId, $line['item_id'], $line['quantity'], $line['unit_price']);
                $stmt->execute();
            }

            // Strategy: CashPayment or BkashPayment saves the payment its own way
            $payment->save($orderId, $total, $form);

            $db->commit();
        } catch (mysqli_sql_exception $error) {
            $db->rollback();
            return ['success' => false, 'message' => "Could not save the order. Please try again."];
        }

        // Observer: tell the manager about the new order
        $this->notify("order_placed", self::getDetails($orderId));

        return ['success' => true,
                'message' => "Order #" . $orderId . " was placed. Total: ৳" . number_format($total) .
                             " (" . $payment->getLabel() . ")."];
    }

    // A customer cancels their own order while it is still pending
    public function cancel($customerId, $orderId)
    {
        $order = self::getDetails($orderId);

        if ($order == null || $order['customer_id'] != $customerId) {
            return ['success' => false, 'message' => "Order not found."];
        }
        if ($order['status'] != "pending") {
            return ['success' => false,
                    'message' => "Order #" . $orderId . " is already " . $order['status'] . ", so it cannot be cancelled."];
        }

        $this->saveStatus($orderId, "cancelled");

        // Observer: tell the manager
        $order['status'] = "cancelled";
        $this->notify("order_cancelled", $order);

        return ['success' => true, 'message' => "Order #" . $orderId . " was cancelled."];
    }

    // A manager moves an order to its next status (FR-15)
    public function updateStatus($managerId, $orderId, $newStatus)
    {
        $order = self::getDetails($orderId);

        // Must be an order at one of this manager's restaurants
        if ($order == null || $order['manager_id'] != $managerId) {
            return ['success' => false, 'message' => "Order not found."];
        }

        // Only the allowed next steps (e.g. no going back from "ready" to "pending")
        if (!in_array($newStatus, self::NEXT_STATUS[$order['status']])) {
            return ['success' => false,
                    'message' => "Order #" . $orderId . " is " . $order['status'] . " and cannot become " . $newStatus . "."];
        }

        $this->saveStatus($orderId, $newStatus);

        // Observer: tell the customer, and mark cash as paid if completed
        $order['status'] = $newStatus;
        $this->notify("order_status_changed", $order);

        return ['success' => true, 'message' => "Order #" . $orderId . " is now " . $newStatus . "."];
    }

    private function saveStatus($orderId, $newStatus)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->bind_param("si", $newStatus, $orderId);
        $stmt->execute();
    }
}
