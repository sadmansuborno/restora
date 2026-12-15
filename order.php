<?php
/*
 * order.php
 * The customer's cart: choose how many of each menu item, then pay (FR-8, FR-9).
 *   order.php?booking_id=5     -> pre-order, ready when they arrive for booking 5
 *   order.php?restaurant_id=3  -> takeaway, no booking
 * The total updates while typing (assets/js/order.js). The server
 * works out the real total again from the database prices.
 */

require_once "includes/init.php";

// Proxy + role check: only customers can order
$user = requireRole("customer");

$bookingId    = (int) ($_GET['booking_id'] ?? 0);
$restaurantId = (int) ($_GET['restaurant_id'] ?? 0);
$booking      = null;

// Pre-order: the restaurant comes from the booking
if ($bookingId > 0) {
    $booking = Order::checkBookingForPreorder($user->getId(), $bookingId);

    // A text answer means "not allowed", with the reason
    if (is_string($booking)) {
        finishWith(['success' => false, 'message' => $booking], "my_bookings.php");
    }
    $restaurantId = $booking['restaurant_id'];
}

$restaurant = Restaurant::getById($restaurantId);
if ($restaurant == null || $restaurant['status'] != "approved") {
    finishWith(['success' => false, 'message' => "Restaurant not found."], "restaurants.php");
}

$error = "";

// Remember what was typed if there is an error
$quantities    = $_POST['qty'] ?? [];
$paymentMethod = $_POST['payment_method'] ?? "cash";
$bkashNumber   = $_POST['bkash_number'] ?? $user->getPhone();
$bkashTrx      = $_POST['bkash_trx'] ?? "";

if ($_SERVER['REQUEST_METHOD'] == "POST") {

    // Observer + Strategy: Order saves the payment with the chosen
    // method and tells the manager about the new order
    $order  = new Order();
    $result = $order->place($user->getId(), $restaurantId, $bookingId, $_POST);

    if ($result['success']) {
        finishWith($result, "my_orders.php");
    }
    $error = $result['message'];
}

$menu = MenuItem::getForRestaurant($restaurantId, true);

if ($booking != null) {
    $pageTitle = "Pre-order food";
} else {
    $pageTitle = "Order takeaway";
}
include "includes/header.php";
?>

<main class="container py-4">

    <?php include "includes/flash.php"; ?>

    <?php if ($error != ""): ?>
        <div class="alert alert-danger"><?php echo e($error); ?></div>
    <?php endif; ?>

    <a href="restaurant.php?id=<?php echo e($restaurantId); ?>" class="small text-muted text-decoration-none">&larr; Back to <?php echo e($restaurant['name']); ?></a>

    <h1 class="page-title mt-2 mb-1"><?php echo e($pageTitle); ?> &middot; <?php echo e($restaurant['name']); ?></h1>

    <?php if ($booking != null): ?>
        <p class="text-muted mb-4">
            For your booking on <?php echo formatDate($booking['booking_date']); ?>, <?php echo e($booking['time_slot']); ?>.
            The food will be ready when you arrive.
            <a href="my_bookings.php">Skip, no pre-order</a>
        </p>
    <?php else: ?>
        <p class="text-muted mb-4">Pick it up at <?php echo e($restaurant['address']); ?>.</p>
    <?php endif; ?>

    <?php if (count($menu) == 0): ?>
        <div class="panel"><p class="text-muted mb-0">The menu is not ready yet.</p></div>
    <?php else: ?>

    <!-- The form keeps the same address, so booking_id / restaurant_id stay -->
    <form method="POST" id="orderForm">
        <div class="row g-4">

            <!-- ===== LEFT: menu with quantity boxes (the cart) ===== -->
            <div class="col-lg-7">
                <div class="panel">
                    <h2 class="panel-title">Menu</h2>

                    <?php foreach ($menu as $item): ?>
                        <?php $qty = (int) ($quantities[$item['item_id']] ?? 0); ?>
                        <div class="menu-row">
                            <div>
                                <div class="fw-semibold"><?php echo e($item['name']); ?></div>
                                <div class="small text-muted"><?php echo e($item['category']); ?> &middot; <?php echo formatTaka($item['price']); ?></div>
                            </div>
                            <!-- data-price is read by order.js to add up the total -->
                            <input type="number" class="form-control qty-box" min="0" max="<?php echo Order::MAX_QUANTITY; ?>"
                                   name="qty[<?php echo e($item['item_id']); ?>]" value="<?php echo $qty; ?>"
                                   data-price="<?php echo e($item['price']); ?>"
                                   aria-label="How many <?php echo e($item['name']); ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ===== RIGHT: total and payment (FR-9) ===== -->
            <div class="col-lg-5">
                <div class="panel">
                    <h2 class="panel-title">Your order</h2>

                    <div class="d-flex justify-content-between fs-5 mb-3">
                        <span>Total</span>
                        <strong id="orderTotal">৳0</strong>
                    </div>

                    <label class="form-label">How will you pay?</label>

                    <!-- Strategy pattern on the server: each choice is its own class (classes/Payment.php) -->
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="radio" name="payment_method" id="payCash" value="cash"
                               <?php if ($paymentMethod != "bkash") echo "checked"; ?>>
                        <label class="form-check-label" for="payCash">Cash at the restaurant</label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="payment_method" id="payBkash" value="bkash"
                               <?php if ($paymentMethod == "bkash") echo "checked"; ?>>
                        <label class="form-check-label" for="payBkash">bKash</label>
                    </div>

                    <!-- Shown only when bKash is chosen (order.js) -->
                    <div id="bkashBox" class="demo-box mb-3">
                        <p class="small mb-2">
                            Send the total to <strong>01700-000000</strong> (Restora, test mode),
                            then type your number and the transaction ID from the bKash SMS.
                        </p>
                        <div class="mb-2">
                            <label for="bkash_number" class="form-label small">Your bKash number</label>
                            <input type="tel" class="form-control" id="bkash_number" name="bkash_number"
                                   placeholder="01712345678" value="<?php echo e($bkashNumber); ?>">
                        </div>
                        <div>
                            <label for="bkash_trx" class="form-label small">Transaction ID</label>
                            <input type="text" class="form-control" id="bkash_trx" name="bkash_trx"
                                   placeholder="e.g. 9BK4XT27QA" value="<?php echo e($bkashTrx); ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand w-100">Place order</button>
                </div>
            </div>

        </div>
    </form>

    <?php endif; ?>
</main>

<script src="assets/js/order.js"></script>
<?php include "includes/footer.php"; ?>
