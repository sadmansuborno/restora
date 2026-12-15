<?php
/*
 * notifications.php
 * The messages behind the bell in the menu bar. They are saved by the
 * observers (classes/Observers.php) when a booking or order changes.
 * Opening this page marks them all as read.
 */

require_once "includes/init.php";

// Proxy: sends guests to the login page
$guard = new DashboardProxy();
$user  = $guard->getUser();

$notifications = Notification::getForUser($user->getId());

// Seen now, so the bell number goes away.
// (The list above was read first, so new ones are still highlighted this time.)
Notification::markAllRead($user->getId());

$pageTitle = "Notifications";
include "includes/header.php";
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <h1 class="page-title mb-4">Notifications</h1>

            <div class="panel">
                <?php if (count($notifications) == 0): ?>
                    <p class="text-muted mb-0">No notifications yet.</p>
                <?php endif; ?>

                <?php foreach ($notifications as $n): ?>
                    <!-- "unread" adds a gold line on the left -->
                    <div class="booking-item notification <?php if ($n['is_read'] == 0) echo 'unread'; ?>">
                        <div><?php echo e($n['message']); ?></div>
                        <div class="small text-muted">
                            <?php echo formatDate($n['created_at']); ?> <?php echo formatTime($n['created_at']); ?>
                            <?php if ($n['link'] != ""): ?>
                                &middot; <a href="<?php echo e($n['link']); ?>">Open</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        </div>
    </div>
</main>

<?php include "includes/footer.php"; ?>
