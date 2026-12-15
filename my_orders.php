<?php
/*
 * my_orders.php
 * A customer's orders with their items, status and payment (FR-9, FR-10).
 * A pending order can still be cancelled.
 */

require_once "includes/init.php";

// Proxy + role check: only customers
$user = requireRole("customer");

// "Cancel order" button
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $orderId = (int) ($_POST['order_id'] ?? 0);

    // Observer: Order tells the manager about the cancellation
    $order = new Order();
    finishWith($order->cancel($user->getId(), $orderId), "my_orders.php");
}

$orders = Order::getForCustomer($user->getId());

// The kitchen steps, to draw the progress line
$steps = ["pending", "preparing", "ready", "completed"];

$pageTitle = "My orders";
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <h1 class="page-title mb-4">My orders</h1>

    <?php if (count($orders) == 0): ?>
        <div class="panel">
            <p class="text-muted mb-0">No orders yet. Open a restaurant to order takeaway, or pre-order from <a href="my_bookings.php">My bookings</a>.</p>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <?php foreach ($orders as $o): ?>
            <div class="col-lg-6">
                <div class="panel h-100">

                    <!-- Title line: restaurant, number, status -->
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h2 class="restaurant-name mb-0"><?php echo e($o['restaurant_name']); ?></h2>
                            <div class="small text-muted">
                                Order #<?php echo e($o['order_id']); ?> &middot;
                                <?php echo formatDate($o['created_at']); ?> <?php echo formatTime($o['created_at']); ?>
                            </div>
                        </div>
                        <span class="badge <?php echo statusBadge($o['status']); ?>"><?php echo e(ucfirst($o['status'])); ?></span>
                    </div>

                    <!-- Pre-order or takeaway -->
                    <p class="small mb-2">
                        <?php if ($o['order_type'] == "preorder"): ?>
                            Pre-order for <?php echo formatDate($o['booking_date']); ?>, <?php echo e($o['time_slot']); ?>
                            (Table <?php echo e($o['table_number']); ?>)
                        <?php else: ?>
                            Takeaway
                        <?php endif; ?>
                    </p>

                    <!-- Progress line: Pending > Preparing > Ready > Completed -->
                    <?php if ($o['status'] != "cancelled"): ?>
                        <?php $reached = array_search($o['status'], $steps); ?>
                        <div class="order-steps mb-3">
                            <?php foreach ($steps as $index => $step): ?>
                                <span class="order-step <?php if ($index <= $reached) echo 'done'; ?>"><?php echo ucfirst($step); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Items -->
                    <?php foreach ($o['items'] as $item): ?>
                        <div class="menu-row small">
                            <span><?php echo e($item['quantity']); ?> &times; <?php echo e($item['name']); ?></span>
                            <span><?php echo formatTaka($item['quantity'] * $item['unit_price']); ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div class="menu-row fw-bold">
                        <span>Total</span>
                        <span><?php echo formatTaka($o['total_amount']); ?></span>
                    </div>

                    <!-- Payment (FR-9) -->
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="small">
                            <?php echo ($o['payment_method'] == "bkash") ? "bKash" : "Cash at restaurant"; ?>
                            <span class="badge <?php echo statusBadge($o['payment_status']); ?>"><?php echo e(ucfirst($o['payment_status'])); ?></span>
                            <?php if ($o['transaction_id'] != null): ?>
                                <span class="text-muted">&middot; TrxID <?php echo e($o['transaction_id']); ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if ($o['status'] == "pending"): ?>
                            <form method="POST" action="my_orders.php">
                                <input type="hidden" name="order_id" value="<?php echo e($o['order_id']); ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Cancel this order?');">Cancel order</button>
                            </form>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        <?php endforeach; ?>
    </div>

</main>

<?php include "includes/footer.php"; ?>
