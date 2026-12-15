<?php
/*
 * login.php
 * Login form. Checks the email and password with AuthFacade::login() (FR-1).
 */

require_once "includes/init.php";

// Facade: already logged in?
if (AuthFacade::isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$error = "";    // red message (login failed)
$info  = "";    // blue message (e.g. "You have been logged out")
$email = "";    // keeps the typed email

// One-time message from another page
if (isset($_SESSION['flash'])) {
    $info = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

// Form sent
if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $email    = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    // Facade: one call does the whole login
    $result = AuthFacade::login($email, $password);

    if ($result['success']) {
        // Welcome message for the dashboard
        $_SESSION['flash'] = $result['message'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<!-- data-bs-theme is "light" or "dark" (set by assets/js/theme.js) -->
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in | Restora</title>

    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- In <head> so the saved theme is applied before the page shows -->
    <script src="assets/js/theme.js"></script>
</head>
<body>

<!-- Theme button in the top-right corner -->
<?php
$toggleClass = "theme-toggle-floating";
include "includes/theme_toggle.php";
?>

<!-- Left: photo (hidden on phones), right: login form -->
<div class="container-fluid">
    <div class="row min-vh-100">

        <!-- Photo (set in style.css, .login-photo) -->
        <div class="col-lg-6 d-none d-lg-block login-photo"></div>

        <div class="col-lg-6 login-panel d-flex align-items-center justify-content-center py-5 px-4">
            <div class="login-box">

                <!-- Logo -->
                <div class="login-logo text-center mb-5">
                    <span class="login-logo-main">Restora</span>
                    <span class="login-logo-sub">Dining</span>
                </div>

                <h1 class="login-title text-center">Welcome back, <span>Log in</span></h1>
                <p class="login-subtitle text-center mb-4">Hey, enter your details to sign in to your account</p>

                <!-- Info message -->
                <?php if ($info != ""): ?>
                    <div class="alert alert-info"><?php echo e($info); ?></div>
                <?php endif; ?>

                <!-- Error message -->
                <?php if ($error != ""): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <!-- novalidate: our own JS and PHP checks show the messages -->
                <form method="POST" action="login.php" id="loginForm" novalidate>

                    <div class="mb-4">
                        <label for="email" class="login-label">Email<span class="login-required">*</span></label>
                        <input type="email" class="form-control login-input" id="email" name="email"
                               placeholder="you@example.com" value="<?php echo e($email); ?>" required>
                        <div class="invalid-feedback">Please enter a valid email.</div>
                    </div>

                    <!-- Password with a Show/Hide button inside the box -->
                    <div class="mb-4">
                        <label for="password" class="login-label">Password<span class="login-required">*</span></label>
                        <div class="password-wrap">
                            <input type="password" class="form-control login-input" id="password"
                                   name="password" placeholder="Your password" required>
                            <button class="password-toggle" type="button" id="togglePassword">Show</button>
                            <div class="invalid-feedback">Please enter your password.</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-login w-100 mt-2">Log in</button>
                </form>

                <p class="login-subtitle text-center mt-4 mb-0">
                    Don't have an account? <a href="register.php" class="login-link">Register</a> now
                </p>
                <!-- Visitors can look at restaurants and menus without an account -->
                <p class="login-subtitle text-center mt-2 mb-0">
                    or <a href="restaurants.php" class="login-link">browse restaurants</a> first
                </p>

                <!-- Demo accounts: clicking one fills in the form (assets/js/login.js) -->
                <div class="demo-box mt-4">
                    <div class="fw-semibold mb-2">Demo accounts <span class="demo-note">(password: 123456)</span></div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary demo-btn" data-email="customer@restora.com">Customer</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary demo-btn" data-email="manager@restora.com">Manager</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary demo-btn" data-email="admin@restora.com">Admin</button>
                        <button type="button" class="btn btn-sm btn-outline-danger demo-btn" data-email="blocked@restora.com">Blocked user</button>
                    </div>
                </div>

                <p class="login-footer text-center mt-5 mb-0">
                    Copyright &copy; <?php echo date("Y"); ?> Restora. All rights reserved.
                </p>

            </div>
        </div>
    </div>
</div>

<script src="assets/bootstrap/bootstrap.bundle.min.js"></script>
<script src="assets/js/login.js"></script>
</body>
</html>
