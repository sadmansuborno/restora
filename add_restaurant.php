<?php
/*
 * add_restaurant.php
 * Form for a manager to add a restaurant (FR-11).
 * It is saved as "pending" until an admin approves it.
 */

require_once "includes/init.php";

// Proxy: sends guests to the login page
$guard = new DashboardProxy();
$user  = $guard->getUser();

// Only managers may add restaurants
if ($user->getRole() != "manager") {
    $_SESSION['flash'] = "Only restaurant managers can add restaurants.";
    $_SESSION['flash_type'] = "danger";
    header("Location: dashboard.php");
    exit;
}

$error = "";

// Starting values for the form boxes
$form = [
    'name'         => "",
    'area'         => "",
    'address'      => "",
    'cuisine'      => "",
    'opening_time' => "11:00",
    'closing_time' => "22:00",
];

if ($_SERVER['REQUEST_METHOD'] == "POST") {

    // Keep what the user typed, in case of an error
    foreach ($form as $key => $value) {
        $form[$key] = trim($_POST[$key] ?? "");
    }

    // Checks happen inside Restaurant::create()
    $result = Restaurant::create($user->getId(), $_POST);

    if ($result['success']) {
        $_SESSION['flash'] = $result['message'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = $result['message'];
    }
}

$pageTitle = "Add restaurant";
include "includes/header.php";
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">

            <a href="dashboard.php" class="small text-muted text-decoration-none">&larr; Back to dashboard</a>
            <h1 class="page-title mt-2 mb-1">Add a restaurant</h1>
            <p class="text-muted mb-4">An admin will review it before customers can see it.</p>

            <?php if ($error != ""): ?>
                <div class="alert alert-danger"><?php echo e($error); ?></div>
            <?php endif; ?>

            <div class="panel">
                <form method="POST" action="add_restaurant.php">

                    <div class="mb-3">
                        <label for="name" class="form-label">Restaurant name</label>
                        <input type="text" class="form-control" id="name" name="name"
                               placeholder="e.g. Dhaka Grill House" value="<?php echo e($form['name']); ?>" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <!-- Area list comes from classes/Restaurant.php -->
                        <div class="col-md-6">
                            <label for="area" class="form-label">Area</label>
                            <select class="form-select" id="area" name="area" required>
                                <option value="">Choose an area</option>
                                <?php foreach (Restaurant::AREAS as $area): ?>
                                    <option value="<?php echo e($area); ?>" <?php if ($form['area'] == $area) echo "selected"; ?>>
                                        <?php echo e($area); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="cuisine" class="form-label">Cuisine</label>
                            <select class="form-select" id="cuisine" name="cuisine" required>
                                <option value="">Choose a cuisine</option>
                                <?php foreach (Restaurant::CUISINES as $cuisine): ?>
                                    <option value="<?php echo e($cuisine); ?>" <?php if ($form['cuisine'] == $cuisine) echo "selected"; ?>>
                                        <?php echo e($cuisine); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label">Full address</label>
                        <input type="text" class="form-control" id="address" name="address"
                               placeholder="e.g. House 12, Road 5, Dhanmondi, Dhaka"
                               value="<?php echo e($form['address']); ?>" required>
                    </div>

                    <!-- Opening hours -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="opening_time" class="form-label">Opens at</label>
                            <input type="time" class="form-control" id="opening_time" name="opening_time"
                                   value="<?php echo e($form['opening_time']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="closing_time" class="form-label">Closes at</label>
                            <input type="time" class="form-control" id="closing_time" name="closing_time"
                                   value="<?php echo e($form['closing_time']); ?>" required>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-brand">Submit for approval</button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>

        </div>
    </div>
</main>

<?php include "includes/footer.php"; ?>
