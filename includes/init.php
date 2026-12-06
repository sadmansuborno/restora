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
