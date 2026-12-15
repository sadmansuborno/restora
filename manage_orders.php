<?php
/*
 * manage_orders.php
 * A manager sees incoming orders and moves them along:
 * Pending -> Preparing -> Ready -> Completed (or Cancelled) (FR-15).
 *   manage_orders.php          -> active orders only
 *   manage_orders.php?show=all -> also completed and cancelled
 */

require_once "includes/init.php";

// Proxy + role check: only managers
$user = requireRole("manager");

$showAll = (($_GET['show'] ?? "") == "all");
$backTo  = $showAll ? "manage_orders.php?show=all" : "manage_orders.php";

// Status buttons
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $orderId   = (int) ($_POST['order_id'] ?? 0);
    $newStatus = $_POST['status'] ?? "";

    // Observer: Order tells the customer, and marks cash as paid when completed
    $order  = new Order();
    $result = $order->updateStatus($user->getId(), $orderId, $newStatus);

    finishWith($result, $backTo);
}

// true = only active orders
$orders = Order::getForManager($user->getId(), !$showAll);

// Button text for each next status
$buttonText = [
    'preparing' => "Start preparing",
    'ready'     => "Mark ready",
    'completed' => "Mark completed",
    'cancelled' => "Cancel",
];

$pageTitle = "Orders";
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="page-title mb-0">Orders</h1>
        <!-- Active / all switch -->
        <div class="btn-group">
            <a href="manage_orders.php" class="btn btn-sm <?php echo $showAll ? 'btn-outline-secondary' : 'btn-brand'; ?>">Active</a>
            <a href="manage_orders.php?show=all" class="btn btn-sm <?php echo $showAll ? 'btn-brand' : 'btn-outline-secondary'; ?>">All</a>
        </div>
    </div>

    <?php if (count($orders) == 0): ?>
        <div class="panel"><p class="text-muted mb-0">No orders here. New orders will show up on this page.</p></div>
    <?php endif; ?>

    <div class="row g-3">
        <?php foreach ($orders as $o): ?>
            <div class="col-md-6 col-xl-4">
                <div class="panel h-100 d-flex flex-column">

                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h2 class="restaurant-name mb-0">Order #<?php echo e($o['order_id']); ?></h2>
                            <div class="small text-muted">
                                <?php echo e($o['restaurant_name']); ?> &middot;
                                <?php echo formatDate($o['created_at']); ?> <?php echo formatTime($o['created_at']); ?>
                            </div>
                        </div>
                        <span class="badge <?php echo statusBadge($o['status']); ?>"><?php echo e(ucfirst($o['status'])); ?></span>
                    </div>

                    <!-- Who and when -->
                    <p class="small mb-2">
                        <?php echo e($o['customer_name']); ?> (<?php echo e($o['customer_phone']); ?>)<br>
                        <?php if ($o['order_type'] == "preorder"): ?>
                            <strong>Pre-order:</strong> <?php echo formatDate($o['booking_date']); ?>, <?php echo e($o['time_slot']); ?>, Table <?php echo e($o['table_number']); ?>
                        <?php else: ?>
                            <strong>Takeaway</strong>
                        <?php endif; ?>
                    </p>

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
                    <p class="small mt-2 mb-3">
                        <?php echo ($o['payment_method'] == "bkash") ? "bKash" : "Cash"; ?>
                        <span class="badge <?php echo statusBadge($o['payment_status']); ?>"><?php echo e(ucfirst($o['payment_status'])); ?></span>
                        <?php if ($o['transaction_id'] != null): ?>
                            <span class="text-muted">&middot; TrxID <?php echo e($o['transaction_id']); ?></span>
                        <?php endif; ?>
                    </p>

                    <!-- Buttons for the next steps only (Order::NEXT_STATUS) -->
                    <?php $nextSteps = Order::NEXT_STATUS[$o['status']]; ?>
                    <?php if (count($nextSteps) > 0): ?>
                        <form method="POST" action="<?php echo e($backTo); ?>" class="d-flex gap-2 mt-auto">
                            <input type="hidden" name="order_id" value="<?php echo e($o['order_id']); ?>">
                            <?php foreach ($nextSteps as $step): ?>
                                <?php if ($step == "cancelled"): ?>
                                    <button type="submit" name="status" value="cancelled" class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Cancel this order?');"><?php echo $buttonText[$step]; ?></button>
                                <?php else: ?>
                                    <button type="submit" name="status" value="<?php echo e($step); ?>" class="btn btn-sm btn-brand"><?php echo $buttonText[$step]; ?></button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </form>
                    <?php endif; ?>

                </div>
            </div>
        <?php endforeach; ?>
    </div>

</main>

<?php include "includes/footer.php"; ?>
