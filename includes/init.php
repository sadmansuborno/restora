<?php
/*
 * includes/init.php
 * Included at the top of every page: starts the session,
 * loads the classes and defines small helper functions.
 */

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Bangladesh time
date_default_timezone_set("Asia/Dhaka");

require_once __DIR__ . "/../config/Database.php";
require_once __DIR__ . "/../classes/User.php";
require_once __DIR__ . "/../classes/UserFactory.php";
require_once __DIR__ . "/../classes/AuthFacade.php";
require_once __DIR__ . "/../classes/DashboardProxy.php";
require_once __DIR__ . "/../classes/Restaurant.php";
require_once __DIR__ . "/../classes/RestaurantTable.php";
require_once __DIR__ . "/../classes/MenuItem.php";
require_once __DIR__ . "/../classes/Account.php";
require_once __DIR__ . "/../classes/Notification.php";
require_once __DIR__ . "/../classes/Observer.php";      // Observer pattern
require_once __DIR__ . "/../classes/Observers.php";
require_once __DIR__ . "/../classes/Payment.php";       // Strategy pattern
require_once __DIR__ . "/../classes/Booking.php";
require_once __DIR__ . "/../classes/Order.php";

// Makes text safe to print in HTML (stops XSS)
function e($text)
{
    return htmlspecialchars($text, ENT_QUOTES, "UTF-8");
}

// "2026-12-20" -> "20/12/2026" (NFR-8)
function formatDate($date)
{
    return date("d/m/Y", strtotime($date));
}

// "23:00:00" -> "11:00 PM" (NFR-8)
function formatTime($time)
{
    return date("g:i A", strtotime($time));
}

// 980 -> "৳980" (NFR-8)
function formatTaka($amount)
{
    return "৳" . number_format($amount);
}

// Lets only one role open a page, e.g. requireRole("manager").
// Returns the logged-in user object.
function requireRole($role)
{
    // Proxy: sends guests to the login page
    $guard = new DashboardProxy();
    $user  = $guard->getUser();

    // Logged in, but the wrong role: back to their own dashboard
    if ($user->getRole() != $role) {
        $_SESSION['flash'] = "Sorry, that page is only for " . $role . "s.";
        $_SESSION['flash_type'] = "danger";
        header("Location: dashboard.php");
        exit;
    }

    return $user;
}

// Saves a one-time message and goes to another page.
// $result is the ['success' => ..., 'message' => ...] array the classes return.
function finishWith($result, $page)
{
    $_SESSION['flash'] = $result['message'];
    $_SESSION['flash_type'] = $result['success'] ? "success" : "danger";
    header("Location: " . $page);
    exit;
}

// Bootstrap badge colour for any status word
function statusBadge($status)
{
    if ($status == "approved" || $status == "confirmed" || $status == "completed" || $status == "paid") {
        return "text-bg-success";      // green
    }
    if ($status == "pending" || $status == "unpaid") {
        return "text-bg-warning";      // yellow
    }
    if ($status == "preparing") {
        return "text-bg-info";         // light blue
    }
    if ($status == "ready") {
        return "text-bg-primary";      // blue
    }
    if ($status == "rejected" || $status == "cancelled") {
        return "text-bg-danger";       // red
    }
    return "text-bg-secondary";        // grey
}
