<?php
/*
 * profile.php
 * Every user can see and change their name and phone, and change
 * their password (FR-2). Log out is in the menu bar.
 */

require_once "includes/init.php";

// Proxy: sends guests to the login page
$guard = new DashboardProxy();
$user  = $guard->getUser();

if ($_SERVER['REQUEST_METHOD'] == "POST") {

    // Two forms on this page; the button says which one was sent
    if (($_POST['form'] ?? "") == "password") {
        $result = Account::changePassword($user->getId(), $_POST);
    } else {
        $result = Account::updateProfile($user->getId(), $_POST);
    }

    finishWith($result, "profile.php");
}

$pageTitle = "My profile";
include "includes/header.php";
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">

            <?php include "includes/flash.php"; ?>

            <h1 class="page-title mb-4">My profile</h1>

            <!-- Name and phone -->
            <div class="panel mb-4">
                <h2 class="panel-title">Your details</h2>
                <form method="POST" action="profile.php">
                    <input type="hidden" name="form" value="details">

                    <div class="mb-3">
                        <label class="form-label">Email (used to log in)</label>
                        <input type="email" class="form-control" value="<?php echo e($user->getEmail()); ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input type="text" class="form-control" id="name" name="name"
                               value="<?php echo e($user->getName()); ?>" required minlength="3">
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Mobile number</label>
                        <input type="tel" class="form-control" id="phone" name="phone"
                               value="<?php echo e($user->getPhone()); ?>" required
                               pattern="01[3-9][0-9]{8}" title="11-digit Bangladeshi number, e.g. 01712345678">
                    </div>
                    <button type="submit" class="btn btn-brand">Save details</button>
                </form>
            </div>

            <!-- Password -->
            <div class="panel">
                <h2 class="panel-title">Change password</h2>
                <form method="POST" action="profile.php">
                    <input type="hidden" name="form" value="password">

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current password</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label for="new_password" class="form-label">New password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password"
                                   placeholder="At least 6 characters" minlength="6" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="confirm_password" class="form-label">Confirm new password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   minlength="6" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-secondary">Change password</button>
                </form>
            </div>

        </div>
    </div>
</main>

<?php include "includes/footer.php"; ?>
