<?php
/*
 * includes/header.php
 * <head> and menu bar for every page after login.
 * The page must set $user and $pageTitle before including it.
 */

// Current file name, to highlight its menu link
$currentPage = basename($_SERVER['PHP_SELF']);

// e.g. "manager" -> "Manager"
$roleLabel = ucfirst($user->getRole());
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
                <?php foreach ($user->getMenuLinks() as $label => $link): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php if ($link == $currentPage) echo 'active'; ?>"
                           href="<?php echo e($link); ?>">
                            <?php echo e($label); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- User name, role, theme button and logout -->
            <div class="d-flex align-items-center gap-3">
                <span class="small">
                    <?php echo e($user->getName()); ?>
                    <span class="badge role-badge role-<?php echo e($user->getRole()); ?>"><?php echo e($roleLabel); ?></span>
                </span>
                <?php include "includes/theme_toggle.php"; ?>
                <a href="logout.php" class="btn btn-sm btn-outline-secondary">Log out</a>
            </div>
        </div>
    </div>
</nav>
