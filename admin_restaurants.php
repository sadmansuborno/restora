<?php
/*
 * admin_restaurants.php
 * Every restaurant on Restora: pending first, then approved and rejected.
 * Pending ones can be approved or rejected here too (FR-16),
 * using the same restaurant_status.php as the dashboard.
 */

require_once "includes/init.php";

// Proxy + role check: only admins
$user = requireRole("admin");

$restaurants = Restaurant::getAll();

$pageTitle = "Restaurants";
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <h1 class="page-title mb-4">All restaurants</h1>

    <div class="panel">
        <?php if (count($restaurants) == 0): ?>
            <p class="text-muted mb-0">No restaurants yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Restaurant</th>
                            <th>Owner</th>
                            <th>Area</th>
                            <th>Cuisine</th>
                            <th>Hours</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($restaurants as $r): ?>
                            <tr>
                                <td class="fw-semibold">
                                    <?php echo e($r['name']); ?>
                                    <div class="small text-muted fw-normal"><?php echo e($r['address']); ?></div>
                                </td>
                                <td><?php echo e($r['owner_name']); ?></td>
                                <td><?php echo e($r['area']); ?></td>
                                <td><?php echo e($r['cuisine']); ?></td>
                                <td class="text-nowrap"><?php echo formatTime($r['opening_time']); ?> &ndash; <?php echo formatTime($r['closing_time']); ?></td>
                                <td><span class="badge <?php echo statusBadge($r['status']); ?>"><?php echo e(ucfirst($r['status'])); ?></span></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($r['status'] == "pending"): ?>
                                        <!-- return_to brings the admin back to this page afterwards -->
                                        <form method="POST" action="restaurant_status.php" class="d-inline">
                                            <input type="hidden" name="restaurant_id" value="<?php echo e($r['restaurant_id']); ?>">
                                            <input type="hidden" name="return_to" value="admin_restaurants.php">
                                            <button type="submit" name="action" value="approved" class="btn btn-sm btn-success">Approve</button>
                                            <button type="submit" name="action" value="rejected" class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Reject this restaurant?');">Reject</button>
                                        </form>
                                    <?php elseif ($r['status'] == "approved"): ?>
                                        <a href="restaurant.php?id=<?php echo e($r['restaurant_id']); ?>" class="btn btn-sm btn-outline-secondary">View page</a>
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
