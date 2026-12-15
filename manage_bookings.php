<?php
/*
 * manage_bookings.php
 * A manager sees the bookings at their restaurants by date and
 * confirms or rejects pending ones (FR-14).
 *   manage_bookings.php             -> today and later
 *   manage_bookings.php?date=...    -> only that day
 */

require_once "includes/init.php";

// Proxy + role check: only managers
$user = requireRole("manager");

$date = $_GET['date'] ?? "";

// Ignore anything that is not a real date like 2026-12-20
if (!preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $date)) {
    $date = "";
}

// "Confirm" or "Reject" button
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $action    = $_POST['action'] ?? "";

    // Observer: Booking tells the customer the answer
    $booking = new Booking();
    $result  = $booking->respond($user->getId(), $bookingId, $action);

    finishWith($result, "manage_bookings.php?date=" . urlencode($date));
}

$bookings = Booking::getForManager($user->getId(), $date);

// How many are waiting for an answer
$waiting = 0;
foreach ($bookings as $b) {
    if ($b['status'] == "pending") {
        $waiting++;
    }
}

$pageTitle = "Bookings";
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <h1 class="page-title mb-3">Bookings</h1>

    <!-- Pick a day -->
    <form method="GET" action="manage_bookings.php" class="d-flex flex-wrap gap-2 align-items-center mb-4">
        <input type="date" name="date" class="form-control picker-select" value="<?php echo e($date); ?>" aria-label="Date">
        <button type="submit" class="btn btn-brand">Show day</button>
        <a href="manage_bookings.php?date=<?php echo date("Y-m-d"); ?>" class="btn btn-outline-secondary">Today</a>
        <a href="manage_bookings.php" class="btn btn-outline-secondary">All upcoming</a>
    </form>

    <div class="panel">
        <h2 class="panel-title">
            <?php if ($date == ""): ?>
                All upcoming bookings
            <?php else: ?>
                Bookings on <?php echo formatDate($date); ?>
            <?php endif; ?>
            <span class="small text-muted fw-normal">&middot; <?php echo count($bookings); ?> total, <?php echo $waiting; ?> to confirm</span>
        </h2>

        <?php if (count($bookings) == 0): ?>
            <p class="text-muted mb-0">No bookings here.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date and time</th>
                            <th>Restaurant</th>
                            <th>Table</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td><?php echo e($b['booking_id']); ?></td>
                                <td>
                                    <?php echo formatDate($b['booking_date']); ?>
                                    <div class="small text-muted"><?php echo e($b['time_slot']); ?></div>
                                </td>
                                <td><?php echo e($b['restaurant_name']); ?></td>
                                <td>
                                    Table <?php echo e($b['table_number']); ?>
                                    <div class="small text-muted"><?php echo e($b['party_size']); ?> guests</div>
                                </td>
                                <td>
                                    <?php echo e($b['customer_name']); ?>
                                    <div class="small text-muted"><?php echo e($b['customer_phone']); ?></div>
                                    <?php if ($b['order_id'] != null): ?>
                                        <div class="small"><a href="manage_orders.php">Pre-order #<?php echo e($b['order_id']); ?></a></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?php echo statusBadge($b['status']); ?>"><?php echo e(ucfirst($b['status'])); ?></span></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($b['status'] == "pending"): ?>
                                        <form method="POST" action="manage_bookings.php?date=<?php echo e(urlencode($date)); ?>" class="d-inline">
                                            <input type="hidden" name="booking_id" value="<?php echo e($b['booking_id']); ?>">
                                            <button type="submit" name="action" value="confirmed" class="btn btn-sm btn-success">Confirm</button>
                                            <button type="submit" name="action" value="rejected" class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Reject this booking?');">Reject</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="small text-muted">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</main>

<?php include "includes/footer.php"; ?>
