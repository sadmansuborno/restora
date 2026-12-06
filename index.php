<?php
// index.php: sends the visitor to the dashboard or the login page

require_once "includes/init.php";

// Facade: check the login
if (AuthFacade::isLoggedIn()) {
    header("Location: dashboard.php");
} else {
    header("Location: login.php");
}
exit;
