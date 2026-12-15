<?php
/*
 * manage_menu.php?restaurant_id=1
 * A manager adds, edits or removes menu items, sets prices and marks
 * items available or unavailable (FR-13).
 */

require_once "includes/init.php";

// Proxy + role check: only managers
$user = requireRole("manager");

// The chosen restaurant, only if this manager owns it
$restaurant = Restaurant::pickOwned($user->getId(), (int) ($_GET['restaurant_id'] ?? 0));

if ($restaurant == null) {
    finishWith(['success' => false, 'message' => "Add a restaurant first."], "add_restaurant.php");
}

$restaurantId = $restaurant['restaurant_id'];
$backTo = "manage_menu.php?restaurant_id=" . $restaurantId;

// Every button on this page sends "action" to say what to do
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $action = $_POST['action'] ?? "";
    $itemId = (int) ($_POST['item_id'] ?? 0);

    if ($action == "add") {
        $result = MenuItem::add($restaurantId, $_POST);
    } elseif ($action == "update") {
        $result = MenuItem::update($restaurantId, $itemId, $_POST);
    } elseif ($action == "toggle") {
        $result = MenuItem::toggleAvailable($restaurantId, $itemId);
    } elseif ($action == "remove") {
        $result = MenuItem::remove($restaurantId, $itemId);
    } else {
        $result = ['success' => false, 'message' => "Unknown action."];
    }

    finishWith($result, $backTo);
}

// false = also show unavailable items
$items = MenuItem::getForRestaurant($restaurantId, false);

$pageTitle = "Menu";
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <h1 class="page-title mb-3">Menu &middot; <?php echo e($restaurant['name']); ?></h1>

    <?php include "includes/restaurant_picker.php"; ?>

    <!-- ===== Add an item ===== -->
    <div class="panel mb-4">
        <h2 class="panel-title">Add a menu item</h2>
        <form method="POST" action="<?php echo e($backTo); ?>" class="row g-2 align-items-end">
            <input type="hidden" name="action" value="add">
            <div class="col-md-5">
                <label for="new_name" class="form-label small mb-0">Name</label>
                <input type="text" class="form-control" id="new_name" name="name" placeholder="e.g. Beef Tehari" required>
            </div>
            <div class="col-6 col-md-3">
                <label for="new_category" class="form-label small mb-0">Category</label>
                <select class="form-select" id="new_category" name="category">
                    <?php foreach (MenuItem::CATEGORIES as $category): ?>
                        <option value="<?php echo e($category); ?>"><?php echo e($category); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="new_price" class="form-label small mb-0">Price (৳)</label>
                <input type="number" class="form-control" id="new_price" name="price" min="1" step="1" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-brand w-100">+ Add</button>
            </div>
        </form>
    </div>

    <!-- ===== The menu ===== -->
    <div class="panel">
        <h2 class="panel-title">Menu items <span class="small text-muted fw-normal">&middot; <?php echo count($items); ?></span></h2>

        <?php if (count($items) == 0): ?>
            <p class="text-muted mb-0">No items yet. Add your first dish above.</p>
        <?php endif; ?>

        <!-- One small form per item -->
        <?php foreach ($items as $item): ?>
            <div class="booking-item <?php if ($item['is_available'] == 0) echo 'item-off'; ?>">
                <form method="POST" action="<?php echo e($backTo); ?>" class="row g-2 align-items-center">
                    <input type="hidden" name="item_id" value="<?php echo e($item['item_id']); ?>">
                    <div class="col-md-4">
                        <input type="text" class="form-control form-control-sm" name="name"
                               value="<?php echo e($item['name']); ?>" required aria-label="Name">
                    </div>
                    <div class="col-6 col-md-2">
                        <select class="form-select form-select-sm" name="category" aria-label="Category">
                            <?php foreach (MenuItem::CATEGORIES as $category): ?>
                                <option value="<?php echo e($category); ?>" <?php if ($item['category'] == $category) echo "selected"; ?>>
                                    <?php echo e($category); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <!-- (float) turns "450.00" into 450 -->
                        <input type="number" class="form-control form-control-sm" name="price" min="1" step="1"
                               value="<?php echo e((float) $item['price']); ?>" required aria-label="Price in Taka">
                    </div>
                    <div class="col-md-4 d-flex flex-wrap gap-1">
                        <button type="submit" name="action" value="update" class="btn btn-sm btn-outline-secondary">Save</button>

                        <!-- Available <-> unavailable -->
                        <?php if ($item['is_available'] == 1): ?>
                            <button type="submit" name="action" value="toggle" class="btn btn-sm btn-outline-warning" formnovalidate>Mark sold out</button>
                        <?php else: ?>
                            <button type="submit" name="action" value="toggle" class="btn btn-sm btn-outline-success" formnovalidate>Mark available</button>
                        <?php endif; ?>

                        <button type="submit" name="action" value="remove" class="btn btn-sm btn-outline-danger" formnovalidate
                                onclick="return confirm('Remove this item from the menu?');">Remove</button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </div>

</main>

<?php include "includes/footer.php"; ?>
