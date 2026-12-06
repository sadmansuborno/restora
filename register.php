<?php
/*
 * register.php
 * Sign-up form for customers and restaurant managers (FR-1).
 * Uses AuthFacade::register(), which also logs the new user in.
 */

require_once "includes/init.php";

// Facade: already logged in?
if (AuthFacade::isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

// Typed values, put back in the form if there is an error
$name  = "";
$email = "";
$phone = "";
$role  = "customer";

if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $name  = trim($_POST['name'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $phone = trim($_POST['phone'] ?? "");
    $role  = $_POST['role'] ?? "customer";

    // Facade: checks the form, saves the user and logs them in
    $result = AuthFacade::register($_POST);

    if ($result['success']) {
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
    <title>Create account | Restora</title>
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

<!-- Same layout as the login page: photo on the left, form on the right -->
<div class="container-fluid">
    <div class="row min-vh-100">

        <!-- Photo (set in style.css, .login-photo) -->
        <div class="col-lg-6 d-none d-lg-block login-photo"></div>

        <div class="col-lg-6 login-panel d-flex align-items-center justify-content-center py-5 px-4">
            <div class="login-box">

                <!-- Logo -->
                <div class="login-logo text-center mb-4">
                    <span class="login-logo-main">Restora</span>
                    <span class="login-logo-sub">Dining</span>
                </div>

                <h1 class="login-title text-center">Join <span>Restora</span></h1>
                <p class="login-subtitle text-center mb-4">Create your account in one minute</p>

                <?php if ($error != ""): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <!-- PHP checks everything again in AuthFacade::register() -->
                <form method="POST" action="register.php">

                    <!-- Account type -->
                    <div class="mb-3">
                        <label class="login-label">I want to</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="role" id="roleCustomer" value="customer"
                                       <?php if ($role == "customer") echo "checked"; ?>>
                                <label class="btn w-100 role-choice" for="roleCustomer">
                                    <strong>Book tables</strong><br><span class="small">Customer</span>
                                </label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="role" id="roleManager" value="manager"
                                       <?php if ($role == "manager") echo "checked"; ?>>
                                <label class="btn w-100 role-choice" for="roleManager">
                                    <strong>List my restaurant</strong><br><span class="small">Restaurant manager</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="login-label">Full name<span class="login-required">*</span></label>
                        <input type="text" class="form-control login-input" id="name" name="name"
                               placeholder="e.g. Sadia Rahman" value="<?php echo e($name); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="login-label">Email<span class="login-required">*</span></label>
                        <input type="email" class="form-control login-input" id="email" name="email"
                               placeholder="you@example.com" value="<?php echo e($email); ?>" required>
                    </div>

                    <!-- 11-digit number starting with 01 -->
                    <div class="mb-3">
                        <label for="phone" class="login-label">Mobile number<span class="login-required">*</span></label>
                        <input type="tel" class="form-control login-input" id="phone" name="phone"
                               placeholder="01712345678" value="<?php echo e($phone); ?>"
                               pattern="01[3-9][0-9]{8}" title="11-digit Bangladeshi number, e.g. 01712345678" required>
                    </div>

                    <!-- Password and confirm, side by side -->
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label for="password" class="login-label">Password<span class="login-required">*</span></label>
                            <input type="password" class="form-control login-input" id="password" name="password"
                                   placeholder="At least 6 characters" minlength="6" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="confirm_password" class="login-label">Confirm<span class="login-required">*</span></label>
                            <input type="password" class="form-control login-input" id="confirm_password" name="confirm_password"
                                   placeholder="Type it again" minlength="6" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-login w-100 mt-2">Create account</button>
                </form>

                <p class="login-subtitle text-center mt-4 mb-0">
                    Already have an account? <a href="login.php" class="login-link">Log in</a>
                </p>

                <p class="login-footer text-center mt-5 mb-0">
                    Copyright &copy; <?php echo date("Y"); ?> Restora. All rights reserved.
                </p>

            </div>
        </div>
    </div>
</div>

<script src="assets/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>
