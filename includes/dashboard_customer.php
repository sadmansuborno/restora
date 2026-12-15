<?php
/*
 * includes/dashboard_customer.php
 * Customer dashboard. Included by dashboard.php ($user, $data).
 */
?>

<!-- ===== Row of 3 small number cards ===== -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-number"><?php echo count($data['bookings']); ?></div>
            <div class="stat-label">Upcoming bookings</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-number"><?php echo $data['activeOrders']; ?></div>
            <div class="stat-label">Active orders</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-number"><?php echo count($data['restaurants']); ?></div>
            <div class="stat-label">Restaurants <?php echo ($data['search'] != "") ? "found" : "open on Restora"; ?></div>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- ===== LEFT (wider): search + restaurant list ===== -->
    <div class="col-lg-8">
        <div class="panel">
            <h2 class="panel-title">Restaurants</h2>

            <!-- Search form (FR-3) -->
            <form method="GET" action="dashboard.php" class="d-flex gap-2 mb-3">
                <input type="text" name="search" class="form-control"
                       placeholder="Search by name, area or cuisine (e.g. Dhanmondi, Indian)"
                       value="<?php echo e($data['search']); ?>">
                <button type="submit" class="btn btn-brand">Search</button>
                <!-- Show a "Clear" button only when there is a search -->
                <?php if ($data['search'] != ""): ?>
                    <a href="dashboard.php" class="btn btn-outline-secondary">Clear</a>
                <?php endif; ?>
            </form>

            <!-- Nothing found -->
            <?php if (count($data['restaurants']) == 0): ?>
                <p class="text-muted mb-0">No restaurants match "<?php echo e($data['search']); ?>".</p>
            <?php endif; ?>

            <!-- One card per restaurant -->
            <div class="row g-3">
                <?php foreach ($data['restaurants'] as $r): ?>
                    <div class="col-md-6">
                        <div class="restaurant-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <h3 class="restaurant-name"><?php echo e($r['name']); ?></h3>
                                <!-- Small gold tag with the cuisine name -->
                                <span class="badge cuisine-badge"><?php echo e($r['cuisine']); ?></span>
                            </div>
                            <p class="small text-muted mb-1"><?php echo e($r['address']); ?></p>
                            <p class="small mb-3">
                                Open <?php echo formatTime($r['opening_time']); ?> &ndash; <?php echo formatTime($r['closing_time']); ?>
                            </p>
                            <!-- Both open the restaurant page (restaurant.php) -->
                            <a href="restaurant.php?id=<?php echo e($r['restaurant_id']); ?>#book" class="btn btn-sm btn-brand">Book a table</a>
                            <a href="restaurant.php?id=<?php echo e($r['restaurant_id']); ?>#menu" class="btn btn-sm btn-outline-secondary">View menu</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ===== RIGHT (narrower): upcoming bookings ===== -->
    <div class="col-lg-4">
        <div class="panel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="panel-title mb-0">Your upcoming bookings</h2>
                <a href="my_bookings.php" class="small">See all</a>
            </div>

            <?php if (count($data['bookings']) == 0): ?>
                <p class="text-muted mb-0">No upcoming bookings yet. Pick a restaurant and book a table!</p>
            <?php endif; ?>

            <?php foreach ($data['bookings'] as $b): ?>
                <div class="booking-item">
                    <div class="d-flex justify-content-between">
                        <strong><?php echo e($b['restaurant_name']); ?></strong>
                        <!-- Green badge for confirmed, yellow for pending -->
                        <span class="badge <?php echo ($b['status'] == 'confirmed') ? 'text-bg-success' : 'text-bg-warning'; ?>">
                            <?php echo e(ucfirst($b['status'])); ?>
                        </span>
                    </div>
                    <div class="small text-muted">
                        <?php echo formatDate($b['booking_date']); ?> &middot; <?php echo e($b['time_slot']); ?>
                    </div>
                    <div class="small text-muted">
                        Table <?php echo e($b['table_number']); ?> &middot; <?php echo e($b['party_size']); ?> guests
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>
