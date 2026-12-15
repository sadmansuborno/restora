<?php
/*
 * manage_tables.php?restaurant_id=1
 * A manager sets opening hours and slot length, and adds, edits or
 * removes the restaurant's tables (FR-12).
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
$backTo = "manage_tables.php?restaurant_id=" . $restaurantId;

// Every button on this page sends "action" to say what to do
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $action  = $_POST['action'] ?? "";
    $tableId = (int) ($_POST['table_id'] ?? 0);

    if ($action == "settings") {
        $result = Restaurant::updateSettings($restaurantId, $user->getId(), $_POST);
    } elseif ($action == "add") {
        $result = RestaurantTable::add($restaurantId, $_POST);
    } elseif ($action == "update") {
        $result = RestaurantTable::update($restaurantId, $tableId, $_POST);
    } elseif ($action == "remove") {
        $result = RestaurantTable::remove($restaurantId, $tableId);
    } else {
        $result = ['success' => false, 'message' => "Unknown action."];
    }

    finishWith($result, $backTo);
}

$tables    = RestaurantTable::getForRestaurant($restaurantId);
$timeSlots = Restaurant::getTimeSlots($restaurant);

// Total seats (shown above the table list) and the next free table number
$totalSeats = 0;
$nextNumber = 1;
foreach ($tables as $table) {
    $totalSeats = $totalSeats + $table['capacity'];
    if ($table['table_number'] >= $nextNumber) {
        $nextNumber = $table['table_number'] + 1;
    }
}

$pageTitle = "Tables";
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <h1 class="page-title mb-3">Tables and time slots &middot; <?php echo e($restaurant['name']); ?></h1>

    <?php include "includes/restaurant_picker.php"; ?>

    <div class="row g-4">

        <!-- ===== LEFT: opening hours and slot length ===== -->
        <div class="col-lg-5">
            <div class="panel">
                <h2 class="panel-title">Opening hours and slots</h2>

                <form method="POST" action="<?php echo e($backTo); ?>">
                    <input type="hidden" name="action" value="settings">

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="opening_time" class="form-label small">Opens at</label>
                            <input type="time" class="form-control" id="opening_time" name="opening_time" required
                                   value="<?php echo e(substr($restaurant['opening_time'], 0, 5)); ?>">
                        </div>
                        <div class="col-6">
                            <label for="closing_time" class="form-label small">Closes at</label>
                            <input type="time" class="form-control" id="closing_time" name="closing_time" required
                                   value="<?php echo e(substr($restaurant['closing_time'], 0, 5)); ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="slot_length" class="form-label small">Each booking lasts</label>
                        <select class="form-select" id="slot_length" name="slot_length">
                            <?php foreach (Restaurant::SLOT_LENGTHS as $minutes): ?>
                                <option value="<?php echo $minutes; ?>" <?php if ($restaurant['slot_length'] == $minutes) echo "selected"; ?>>
                                    <?php echo $minutes; ?> minutes
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-brand">Save</button>
                </form>

                <!-- Preview of the slots customers will see -->
                <p class="small text-muted mt-3 mb-1"><?php echo count($timeSlots); ?> slots a day:</p>
                <div class="d-flex flex-wrap gap-1">
                    <?php foreach ($timeSlots as $slot): ?>
                        <span class="badge text-bg-light border"><?php echo e($slot); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ===== RIGHT: the tables ===== -->
        <div class="col-lg-7">
            <div class="panel">
                <h2 class="panel-title">Tables
                    <span class="small text-muted fw-normal">&middot; <?php echo count($tables); ?> tables, <?php echo $totalSeats; ?> seats</span>
                </h2>

                <?php if (count($tables) == 0): ?>
                    <p class="text-muted">No tables yet. Customers can book only after you add some.</p>
                <?php endif; ?>

                <!-- One small form per table: edit number and seats, or remove -->
                <?php foreach ($tables as $table): ?>
                    <div class="booking-item">
                        <form method="POST" action="<?php echo e($backTo); ?>" class="row g-2 align-items-end">
                            <input type="hidden" name="table_id" value="<?php echo e($table['table_id']); ?>">
                            <div class="col-4">
                                <label class="form-label small mb-0">Table no.</label>
                                <input type="number" class="form-control form-control-sm" name="table_number" min="1" max="999"
                                       value="<?php echo e($table['table_number']); ?>" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small mb-0">Seats</label>
                                <input type="number" class="form-control form-control-sm" name="capacity" min="1"
                                       max="<?php echo RestaurantTable::MAX_CAPACITY; ?>" value="<?php echo e($table['capacity']); ?>" required>
                            </div>
                            <div class="col-4 d-flex gap-1">
                                <button type="submit" name="action" value="update" class="btn btn-sm btn-outline-secondary">Save</button>
                                <!-- formnovalidate: removing works even if a box is empty -->
                                <button type="submit" name="action" value="remove" class="btn btn-sm btn-outline-danger" formnovalidate
                                        onclick="return confirm('Remove this table?');">Remove</button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>

                <!-- Add a new table -->
                <h3 class="menu-category mt-4">Add a table</h3>
                <form method="POST" action="<?php echo e($backTo); ?>" class="row g-2 align-items-end">
                    <input type="hidden" name="action" value="add">
                    <div class="col-4">
                        <label for="new_number" class="form-label small mb-0">Table no.</label>
                        <input type="number" class="form-control form-control-sm" id="new_number" name="table_number"
                               min="1" max="999" value="<?php echo $nextNumber; ?>" required>
                    </div>
                    <div class="col-4">
                        <label for="new_capacity" class="form-label small mb-0">Seats</label>
                        <input type="number" class="form-control form-control-sm" id="new_capacity" name="capacity"
                               min="1" max="<?php echo RestaurantTable::MAX_CAPACITY; ?>" value="4" required>
                    </div>
                    <div class="col-4">
                        <button type="submit" class="btn btn-sm btn-brand">+ Add table</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</main>

<?php include "includes/footer.php"; ?>
