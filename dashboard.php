<?php
/*
 * dashboard.php
 * Home page after login. Customers, managers and admins each see
 * their own dashboard on this same page.
 */

require_once "includes/init.php";

// Proxy: sends guests to the login page
$dashboard = new DashboardProxy();

$user = $dashboard->getUser();     // Customer, Manager or Admin object
$data = $dashboard->getData();     // numbers and lists for this dashboard

// One-time message from another page ("success" = green, "danger" = red)
$flash = "";
$flashType = "success";
if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    if (isset($_SESSION['flash_type'])) {
        $flashType = $_SESSION['flash_type'];
    }
    unset($_SESSION['flash'], $_SESSION['flash_type']);
}

$pageTitle = "Dashboard";
include "includes/header.php";
?>

<main class="container py-4">

    <!-- One-time message -->
    <?php if ($flash != ""): ?>
        <div class="alert alert-<?php echo e($flashType); ?> alert-dismissible fade show" role="alert">
            <?php echo e($flash); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Banner with greeting and title -->
    <div class="page-hero mb-4">
        <p class="page-hero-hello mb-1">Hello, <?php echo e($user->getName()); ?></p>
        <h1 class="page-title mb-0"><?php echo e($user->getDashboardTitle()); ?></h1>
    </div>

    <?php
    // Customer, manager or admin dashboard (uses $user and $data)
    include "includes/" . $user->getDashboardView();
    ?>

</main>

<?php include "includes/footer.php"; ?>
