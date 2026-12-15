<?php
/*
 * includes/dashboard_manager.php
 * Restaurant manager dashboard. Included by dashboard.php ($user, $data).
 */
?>

<!-- ===== Row of 4 number cards ===== -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number"><?php echo count($data['restaurants']); ?></div>
            <div class="stat-label">Your restaurants</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <!-- stat-card-alert = highlighted when there is work waiting -->
        <div class="stat-card <?php if ($data['pendingBookings'] > 0) echo 'stat-card-alert'; ?>">
            <div class="stat-number"><?php echo $data['pendingBookings']; ?></div>
            <div class="stat-label">Bookings to confirm</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card <?php if ($data['activeOrders'] > 0) echo 'stat-card-alert'; ?>">
            <div class="stat-number"><?php echo $data['activeOrders']; ?></div>
            <div class="stat-label">Active orders</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number"><?php echo $data['menuItems']; ?></div>
            <div class="stat-label">Menu items</div>
        </div>
    </div>
</div>

<!-- ===== Table of this manager's restaurants ===== -->
<div class="panel">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="panel-title mb-0">Your restaurants</h2>
        <!-- Opens the form to add a new restaurant (FR-11) -->
        <a href="add_restaurant.php" class="btn btn-sm btn-brand">+ Add restaurant</a>
    </div>

    <?php if (count($data['restaurants']) == 0): ?>
        <p class="text-muted mb-0">You have not added any restaurants yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Area</th>
                        <th>Cuisine</th>
                        <th>Opening hours</th>
                        <th>Status</th>
                        <th class="text-end">Manage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['restaurants'] as $r): ?>
                        <?php
                        // Badge colour for each status
                        if ($r['status'] == 'approved') {
                            $badge = "text-bg-success";
                        } elseif ($r['status'] == 'pending') {
                            $badge = "text-bg-warning";
                        } else {
                            $badge = "text-bg-danger";
                        }
                        ?>
                        <tr>
                            <td class="fw-semibold"><?php echo e($r['name']); ?></td>
                            <td><?php echo e($r['area']); ?></td>
                            <td><?php echo e($r['cuisine']); ?></td>
                            <td><?php echo formatTime($r['opening_time']); ?> &ndash; <?php echo formatTime($r['closing_time']); ?></td>
                            <td>
                                <span class="badge <?php echo $badge; ?>"><?php echo e(ucfirst($r['status'])); ?></span>
                                <?php if ($r['status'] == 'pending'): ?>
                                    <div class="small text-muted">Waiting for admin approval</div>
                                <?php endif; ?>
                            </td>
                            <!-- Set up tables and menu for this restaurant (FR-12, FR-13) -->
                            <td class="text-end text-nowrap">
                                <a href="manage_tables.php?restaurant_id=<?php echo e($r['restaurant_id']); ?>" class="btn btn-sm btn-outline-secondary">Tables</a>
                                <a href="manage_menu.php?restaurant_id=<?php echo e($r['restaurant_id']); ?>" class="btn btn-sm btn-outline-secondary">Menu</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
