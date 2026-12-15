<?php
/*
 * restaurant.php?id=1
 * One restaurant: details and menu (FR-4), check free tables (FR-5)
 * and book one (FR-6).
 *
 * Anyone can look. Only a logged-in customer can book.
 * After booking, the customer goes to order.php to pre-order food (optional).
 */

require_once "includes/init.php";

// Facade: who is logged in? (null for a visitor)
$user = AuthFacade::getCurrentUser();

$restaurantId = (int) ($_GET['id'] ?? 0);
$restaurant   = Restaurant::getById($restaurantId);

// Customers and visitors only see approved restaurants
if ($restaurant == null || $restaurant['status'] != "approved") {
    finishWith(['success' => false, 'message' => "Restaurant not found."], "restaurants.php");
}

// ----- Book a table (the "Book" button sends a POST) -----
if ($_SERVER['REQUEST_METHOD'] == "POST") {

    // Only customers may book (guests go to the login page)
    $user = requireRole("customer");

    // Observer: Booking tells the manager about the new booking
    $booking = new Booking();
    $result  = $booking->create($user->getId(), $restaurantId, $_POST);

    if ($result['success']) {
        // Next step: pre-order food for this booking (or skip it)
        finishWith($result, "order.php?booking_id=" . $result['booking_id']);
    }

    // Failed: come back to the same search
    finishWith($result, "restaurant.php?id=" . $restaurantId .
                        "&date=" . urlencode($_POST['booking_date'] ?? "") .
                        "&slot=" . urlencode($_POST['time_slot'] ?? "") .
                        "&guests=" . urlencode($_POST['party_size'] ?? "") . "#book");
}

// ----- Check free tables (the form sends a GET) -----
$timeSlots = Restaurant::getTimeSlots($restaurant);

$date   = $_GET['date'] ?? date("Y-m-d");
$slot   = $_GET['slot'] ?? "";
$guests = (int) ($_GET['guests'] ?? 2);

$checked    = isset($_GET['slot']);   // did the customer press "Check"?
$checkError = "";
$freeTables = [];

if ($checked) {
    $checkError = Booking::checkRequest($restaurant, $date, $slot, $guests);
    if ($checkError == "") {
        $freeTables = RestaurantTable::getAvailable($restaurantId, $date, $slot, $guests);
    }
}

// Menu, grouped by category for printing
$menuByCategory = [];
foreach (MenuItem::getForRestaurant($restaurantId, true) as $item) {
    $menuByCategory[$item['category']][] = $item;
}

$pageTitle = $restaurant['name'];
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <a href="restaurants.php" class="small text-muted text-decoration-none">&larr; All restaurants</a>

    <!-- Details (FR-4) -->
    <div class="page-hero mt-2 mb-4">
        <p class="page-hero-hello mb-1"><?php echo e($restaurant['cuisine']); ?> &middot; <?php echo e($restaurant['area']); ?></p>
        <h1 class="page-title mb-2"><?php echo e($restaurant['name']); ?></h1>
        <div class="small"><?php echo e($restaurant['address']); ?></div>
        <div class="small">
            Open <?php echo formatTime($restaurant['opening_time']); ?> &ndash; <?php echo formatTime($restaurant['closing_time']); ?>
        </div>
    </div>

    <div class="row g-4">

        <!-- ===== LEFT: book a table ===== -->
        <div class="col-lg-5">
            <div class="panel" id="book">
                <h2 class="panel-title">Book a table</h2>

                <?php if (count($timeSlots) == 0): ?>
                    <p class="text-muted mb-0">This restaurant has no booking slots yet.</p>
                <?php else: ?>

                    <!-- Step 1: date, slot, guests (FR-5) -->
                    <form method="GET" action="restaurant.php#book" class="mb-3">
                        <input type="hidden" name="id" value="<?php echo e($restaurantId); ?>">

                        <div class="mb-2">
                            <label for="date" class="form-label small">Date</label>
                            <input type="date" class="form-control" id="date" name="date" required
                                   value="<?php echo e($date); ?>"
                                   min="<?php echo date("Y-m-d"); ?>"
                                   max="<?php echo date("Y-m-d", strtotime("+" . Booking::MAX_DAYS_AHEAD . " days")); ?>">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-8">
                                <label for="slot" class="form-label small">Time slot</label>
                                <select class="form-select" id="slot" name="slot" required>
                                    <?php foreach ($timeSlots as $option): ?>
                                        <option value="<?php echo e($option); ?>" <?php if ($slot == $option) echo "selected"; ?>>
                                            <?php echo e($option); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4">
                                <label for="guests" class="form-label small">Guests</label>
                                <input type="number" class="form-control" id="guests" name="guests" required
                                       min="1" max="<?php echo Booking::MAX_GUESTS; ?>" value="<?php echo e($guests); ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-brand w-100">Check free tables</button>
                    </form>

                    <!-- Step 2: free tables (FR-6) -->
                    <?php if ($checked): ?>
                        <?php if ($checkError != ""): ?>
                            <div class="alert alert-danger mb-0"><?php echo e($checkError); ?></div>

                        <?php elseif (count($freeTables) == 0): ?>
                            <div class="alert alert-warning mb-0">
                                No free table for <?php echo e($guests); ?> guest(s) in this slot. Please try another time.
                            </div>

                        <?php else: ?>
                            <p class="small text-muted mb-2">
                                Free on <?php echo formatDate($date); ?>, <?php echo e($slot); ?>:
                            </p>

                            <?php foreach ($freeTables as $table): ?>
                                <div class="booking-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Table <?php echo e($table['table_number']); ?></strong>
                                        <span class="small text-muted">&middot; <?php echo e($table['capacity']); ?> seats</span>
                                    </div>

                                    <?php if ($user != null && $user->getRole() == "customer"): ?>
                                        <!-- Sends everything again, the server checks it all once more -->
                                        <form method="POST" action="restaurant.php?id=<?php echo e($restaurantId); ?>">
                                            <input type="hidden" name="booking_date" value="<?php echo e($date); ?>">
                                            <input type="hidden" name="time_slot" value="<?php echo e($slot); ?>">
                                            <input type="hidden" name="party_size" value="<?php echo e($guests); ?>">
                                            <input type="hidden" name="table_id" value="<?php echo e($table['table_id']); ?>">
                                            <button type="submit" class="btn btn-sm btn-brand">Book</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                            <?php if ($user == null): ?>
                                <p class="small mt-3 mb-0">
                                    <a href="login.php">Log in</a> or <a href="register.php">register</a> to book a table.
                                </p>
                            <?php elseif ($user->getRole() != "customer"): ?>
                                <p class="small text-muted mt-3 mb-0">Only customer accounts can book tables.</p>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>

                <?php endif; ?>
            </div>

            <!-- Takeaway: order without a booking (FR-8) -->
            <?php if ($user != null && $user->getRole() == "customer" && count($menuByCategory) > 0): ?>
                <div class="panel mt-4">
                    <h2 class="panel-title">Takeaway</h2>
                    <p class="small text-muted">Order now and pick it up at the restaurant. No booking needed.</p>
                    <a href="order.php?restaurant_id=<?php echo e($restaurantId); ?>" class="btn btn-outline-secondary">Order takeaway</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- ===== RIGHT: menu (FR-4) ===== -->
        <div class="col-lg-7">
            <div class="panel" id="menu">
                <h2 class="panel-title">Menu</h2>

                <?php if (count($menuByCategory) == 0): ?>
                    <p class="text-muted mb-0">The menu is not ready yet.</p>
                <?php endif; ?>

                <?php foreach ($menuByCategory as $category => $items): ?>
                    <h3 class="menu-category"><?php echo e($category); ?></h3>
                    <?php foreach ($items as $item): ?>
                        <div class="menu-row">
                            <span><?php echo e($item['name']); ?></span>
                            <span class="fw-semibold"><?php echo formatTaka($item['price']); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        </div>

    </div>
</main>

<?php include "includes/footer.php"; ?>
