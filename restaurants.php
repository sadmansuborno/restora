<?php
/*
 * restaurants.php
 * List of approved restaurants with search by name, area and cuisine (FR-3).
 * Open to everyone: visitors do not need to log in to look around.
 */

require_once "includes/init.php";

// Facade: who is logged in? (null for a visitor)
$user = AuthFacade::getCurrentUser();

// Filters from the address bar, e.g. restaurants.php?area=Gulshan
$search  = trim($_GET['search'] ?? "");
$area    = $_GET['area'] ?? "";
$cuisine = $_GET['cuisine'] ?? "";

$restaurants = Restaurant::search($search, $area, $cuisine);

// Is any filter used? (to show the "Clear" button)
$filtered = ($search != "" || $area != "" || $cuisine != "");

$pageTitle = "Restaurants";
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <div class="page-hero mb-4">
        <p class="page-hero-hello mb-1">Find a table, skip the queue</p>
        <h1 class="page-title mb-0">Restaurants in Dhaka</h1>
    </div>

    <!-- Search form: text box + area + cuisine -->
    <div class="panel mb-4">
        <form method="GET" action="restaurants.php" class="row g-2">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control"
                       placeholder="Restaurant name, area or cuisine" value="<?php echo e($search); ?>">
            </div>
            <div class="col-6 col-md-2">
                <select name="area" class="form-select">
                    <option value="">Any area</option>
                    <?php foreach (Restaurant::AREAS as $option): ?>
                        <option value="<?php echo e($option); ?>" <?php if ($area == $option) echo "selected"; ?>>
                            <?php echo e($option); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="cuisine" class="form-select">
                    <option value="">Any cuisine</option>
                    <?php foreach (Restaurant::CUISINES as $option): ?>
                        <option value="<?php echo e($option); ?>" <?php if ($cuisine == $option) echo "selected"; ?>>
                            <?php echo e($option); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-brand flex-grow-1">Search</button>
                <?php if ($filtered): ?>
                    <a href="restaurants.php" class="btn btn-outline-secondary">Clear</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <p class="text-muted"><?php echo count($restaurants); ?> restaurant(s) found</p>

    <?php if (count($restaurants) == 0): ?>
        <div class="panel">
            <p class="text-muted mb-0">No restaurants match your search. Try another area or cuisine.</p>
        </div>
    <?php endif; ?>

    <!-- One card per restaurant -->
    <div class="row g-3">
        <?php foreach ($restaurants as $r): ?>
            <div class="col-md-6 col-lg-4">
                <div class="restaurant-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <h2 class="restaurant-name"><?php echo e($r['name']); ?></h2>
                        <span class="badge cuisine-badge"><?php echo e($r['cuisine']); ?></span>
                    </div>
                    <p class="small text-muted mb-1"><?php echo e($r['address']); ?></p>
                    <p class="small mb-3">
                        Open <?php echo formatTime($r['opening_time']); ?> &ndash; <?php echo formatTime($r['closing_time']); ?>
                    </p>
                    <a href="restaurant.php?id=<?php echo e($r['restaurant_id']); ?>#book" class="btn btn-sm btn-brand">Book a table</a>
                    <a href="restaurant.php?id=<?php echo e($r['restaurant_id']); ?>#menu" class="btn btn-sm btn-outline-secondary">View menu</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</main>

<?php include "includes/footer.php"; ?>
