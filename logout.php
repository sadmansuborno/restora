<?php
// logout.php: logs the user out and goes back to the login page

require_once "includes/init.php";

// Facade: one call logs out
AuthFacade::logout();

// New session just to carry the "logged out" message
session_start();
$_SESSION['flash'] = "You have been logged out.";

header("Location: login.php");
exit;
