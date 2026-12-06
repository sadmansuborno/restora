<?php
/*
 * restaurant_status.php
 * Handles the admin's Approve / Reject buttons (FR-16), then goes back
 * to the dashboard. POST data: restaurant_id, action ("approved" or "rejected").
 */

require_once "includes/init.php";

// Proxy: only logged-in users get past this
$guard = new DashboardProxy();
$user  = $guard->getUser();

// Only admins may approve or reject
if ($user->getRole() != "admin") {
    $_SESSION['flash'] = "Only admins can approve or reject restaurants.";
    $_SESSION['flash_type'] = "danger";
    header("Location: dashboard.php");
    exit;
}

// Only react to the form (POST)
if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $restaurantId = (int) ($_POST['restaurant_id'] ?? 0);
    $action       = $_POST['action'] ?? "";

    $result = Restaurant::updateStatus($restaurantId, $action);

    // Message for the dashboard: green if it worked, red if not
    $_SESSION['flash'] = $result['message'];
    $_SESSION['flash_type'] = $result['success'] ? "success" : "danger";
}

header("Location: dashboard.php");
exit;
