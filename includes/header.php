<?php
/*
 * includes/header.php
 * <head> and menu bar for every page.
 * The page must set $user and $pageTitle before including it.
 * $user = null means a visitor who is not logged in (restaurant pages).
 */

// Current file name, to highlight its menu link
$currentPage = basename($_SERVER['PHP_SELF']);

if ($user != null) {
    // e.g. "manager" -> "Manager"
    $roleLabel = ucfirst($user->getRole());
    $menuLinks = $user->getMenuLinks();

    // Number on the bell (unread notifications)
    $unread = Notification::countUnread($user->getId());
} else {
    // Visitors only see the restaurant list
    $menuLinks = ["Restaurants" => "restaurants.php"];
}
?>
<!DOCTYPE html>
<!-- data-bs-theme is "light" or "dark" (set by assets/js/theme.js) -->
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($pageTitle); ?> | Restora</title>
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- In <head> so the saved theme is applied before the page shows -->
    <script src="assets/js/theme.js"></script>
</head>
<body>

<!-- Menu bar -->
<nav class="navbar navbar-expand-lg app-navbar">
    <div class="container">
        <a class="navbar-brand app-logo" href="dashboard.php">Restora</a>

        <!-- Menu button on phones -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainMenu">
            <!-- Each role has its own links (getMenuLinks() in classes/User.php) -->
            <ul class="navbar-nav me-auto">
                <?php foreach ($menuLinks as $label => $link): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php if ($link == $currentPage) echo 'active'; ?>"
                           href="<?php echo e($link); ?>">
                            <?php echo e($label); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($user != null): ?>
                <!-- Bell, user name (opens the profile), role, theme button and logout -->
                <div class="d-flex align-items-center gap-3">
                    <a href="notifications.php" class="bell-link" title="Notifications">
                        <!-- Bell icon -->
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
                        </svg>
                        <!-- Red number only when there is something new -->
                        <?php if ($unread > 0): ?>
                            <span class="bell-count"><?php echo $unread; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="profile.php" class="small text-reset text-decoration-none" title="Your profile">
                        <?php echo e($user->getName()); ?>
                        <span class="badge role-badge role-<?php echo e($user->getRole()); ?>"><?php echo e($roleLabel); ?></span>
                    </a>
                    <?php include "includes/theme_toggle.php"; ?>
                    <a href="logout.php" class="btn btn-sm btn-outline-secondary">Log out</a>
                </div>
            <?php else: ?>
                <!-- Visitor: theme button, log in and register -->
                <div class="d-flex align-items-center gap-2">
                    <?php include "includes/theme_toggle.php"; ?>
                    <a href="login.php" class="btn btn-sm btn-outline-secondary">Log in</a>
                    <a href="register.php" class="btn btn-sm btn-brand">Register</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>
