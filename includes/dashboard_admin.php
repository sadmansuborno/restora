<?php
/*
 * includes/dashboard_admin.php
 * Admin dashboard. Included by dashboard.php ($user, $data).
 */
?>

<!-- ===== Row of 4 number cards ===== -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number"><?php echo $data['userCounts']['customer']; ?></div>
            <div class="stat-label">Customers</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number"><?php echo $data['userCounts']['manager']; ?></div>
            <div class="stat-label">Restaurant managers</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number"><?php echo $data['approvedRestaurants']; ?></div>
            <div class="stat-label">Approved restaurants</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number"><?php echo $data['blockedUsers']; ?></div>
            <div class="stat-label">Blocked users</div>
        </div>
    </div>
</div>

<!-- ===== Restaurants waiting for approval (FR-16) ===== -->
<div class="panel">
    <h2 class="panel-title">Restaurants waiting for approval</h2>

    <?php if (count($data['pendingRestaurants']) == 0): ?>
        <p class="text-muted mb-0">Nothing to review. All restaurants are checked.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Restaurant</th>
                        <th>Owner</th>
                        <th>Area</th>
                        <th>Cuisine</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['pendingRestaurants'] as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?php echo e($r['name']); ?></td>
                            <td><?php echo e($r['owner_name']); ?></td>
                            <td><?php echo e($r['area']); ?></td>
                            <td><?php echo e($r['cuisine']); ?></td>
                            <td class="text-end">
                                <!-- Sends the restaurant id and the chosen action to restaurant_status.php -->
                                <form method="POST" action="restaurant_status.php" class="d-inline">
                                    <input type="hidden" name="restaurant_id" value="<?php echo e($r['restaurant_id']); ?>">

                                    <button type="submit" name="action" value="approved" class="btn btn-sm btn-success">
                                        Approve
                                    </button>

                                    <!-- Asks "are you sure?" before rejecting -->
                                    <button type="submit" name="action" value="rejected" class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Reject this restaurant?');">
                                        Reject
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- ===== Restaurants already reviewed ===== -->
<div class="panel mt-4">
    <h2 class="panel-title">Reviewed restaurants</h2>

    <?php if (count($data['reviewedRestaurants']) == 0): ?>
        <p class="text-muted mb-0">No restaurants reviewed yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Restaurant</th>
                        <th>Owner</th>
                        <th>Area</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['reviewedRestaurants'] as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?php echo e($r['name']); ?></td>
                            <td><?php echo e($r['owner_name']); ?></td>
                            <td><?php echo e($r['area']); ?></td>
                            <td>
                                <!-- Green badge for approved, red for rejected -->
                                <span class="badge <?php echo ($r['status'] == 'approved') ? 'text-bg-success' : 'text-bg-danger'; ?>">
                                    <?php echo e(ucfirst($r['status'])); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
