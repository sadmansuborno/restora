<?php
/*
 * my_bookings.php
 * A customer's bookings: upcoming and past, with their status.
 * Upcoming ones can be cancelled up to 1 hour before the slot (FR-7)
 * and can get a pre-order (FR-8).
 */

require_once "includes/init.php";

// Proxy + role check: only customers
$user = requireRole("customer");

// "Cancel" button
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    // Observer: Booking tells the manager about the cancellation
    $booking = new Booking();
    finishWith($booking->cancel($user->getId(), $bookingId), "my_bookings.php");
}

// Split the bookings into "upcoming" and "past or cancelled"
$upcoming = [];
$past     = [];
foreach (Booking::getForCustomer($user->getId()) as $b) {
    $isActive = ($b['status'] == "pending" || $b['status'] == "confirmed");
    $notOver  = Booking::getSlotStart($b['booking_date'], $b['time_slot']) > time();

    if ($isActive && $notOver) {
        $upcoming[] = $b;
    } else {
        $past[] = $b;
    }
}

// Upcoming: soonest first (the list came newest first)
$upcoming = array_reverse($upcoming);

$pageTitle = "My bookings";
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title mb-0">My bookings</h1>
        <a href="restaurants.php" class="btn btn-brand">+ Book a table</a>
    </div>

    <!-- ===== Upcoming ===== -->
    <div class="panel mb-4">
        <h2 class="panel-title">Upcoming</h2>

        <?php if (count($upcoming) == 0): ?>
            <p class="text-muted mb-0">No upcoming bookings. <a href="restaurants.php">Find a restaurant</a>.</p>
        <?php endif; ?>

        <?php foreach ($upcoming as $b): ?>
            <?php
            // Can it still be cancelled? (more than 1 hour before the slot)
            $canCancel = Booking::getSlotStart($b['booking_date'], $b['time_slot']) - time() >= 3600;
            ?>
            <div class="booking-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong><?php echo e($b['restaurant_name']); ?></strong>
                    <span class="badge <?php echo statusBadge($b['status']); ?>"><?php echo e(ucfirst($b['status'])); ?></span>
                    <div class="small text-muted">
                        #<?php echo e($b['booking_id']); ?> &middot;
                        <?php echo formatDate($b['booking_date']); ?> &middot; <?php echo e($b['time_slot']); ?> &middot;
                        Table <?php echo e($b['table_number']); ?> &middot; <?php echo e($b['party_size']); ?> guests
                    </div>
                    <?php if ($b['status'] == "pending"): ?>
                        <div class="small text-muted">Waiting for the restaurant to confirm</div>
                    <?php endif; ?>
                </div>

                <div class="d-flex gap-2">
                    <!-- One pre-order per booking -->
                    <?php if ($b['order_id'] == null): ?>
                        <a href="order.php?booking_id=<?php echo e($b['booking_id']); ?>" class="btn btn-sm btn-outline-secondary">Pre-order food</a>
                    <?php else: ?>
                        <a href="my_orders.php" class="btn btn-sm btn-outline-secondary">Pre-order #<?php echo e($b['order_id']); ?></a>
                    <?php endif; ?>

                    <?php if ($canCancel): ?>
                        <form method="POST" action="my_bookings.php">
                            <input type="hidden" name="booking_id" value="<?php echo e($b['booking_id']); ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                    onclick="return confirm('Cancel this booking? A pending pre-order is cancelled too.');">
                                Cancel
                            </button>
                        </form>
                    <?php else: ?>
                        <span class="small text-muted align-self-center">Too late to cancel</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ===== Past and cancelled ===== -->
    <div class="panel">
        <h2 class="panel-title">Past and cancelled</h2>

        <?php if (count($past) == 0): ?>
            <p class="text-muted mb-0">Nothing here yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Restaurant</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Guests</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($past as $b): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo e($b['restaurant_name']); ?></td>
                                <td><?php echo formatDate($b['booking_date']); ?></td>
                                <td><?php echo e($b['time_slot']); ?></td>
                                <td><?php echo e($b['party_size']); ?></td>
                                <td><span class="badge <?php echo statusBadge($b['status']); ?>"><?php echo e(ucfirst($b['status'])); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</main>

<?php include "includes/footer.php"; ?>
