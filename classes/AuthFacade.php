<?php
/*
 * classes/AuthFacade.php
 * Handles register, login, logout and "who is logged in".
 *
 * Design pattern: FACADE
 * Pages call one simple function (e.g. AuthFacade::login()) and this class
 * does all the steps behind it: checks, database, password hash, session.
 */

require_once __DIR__ . "/../config/Database.php";
require_once __DIR__ . "/UserFactory.php";

class AuthFacade
{
    // Logs a user in. Returns ['success' => true/false, 'message' => '...']
    public static function login($email, $password)
    {
        // Both boxes must be filled in
        if ($email == "" || $password == "") {
            return ['success' => false, 'message' => "Please enter both email and password."];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => "Please enter a valid email address."];
        }

        // Find the user by email (Singleton: shared database connection)
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();   // null if not found

        // Same message for "no user" and "wrong password", so emails can't be guessed
        if ($row == null || !password_verify($password, $row['password_hash'])) {
            return ['success' => false, 'message' => "Wrong email or password."];
        }

        // Blocked by an admin (FR-17)
        if ($row['is_blocked'] == 1) {
            return ['success' => false, 'message' => "Your account has been blocked. Please contact Restora support."];
        }

        // Factory: make a Customer / Manager / Admin object
        $user = UserFactory::createUser($row);

        // Save the user in the session (new session id for safety)
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['role']    = $user->getRole();

        return ['success' => true, 'message' => "Welcome back, " . $user->getName() . "!"];
    }

    // Creates a new account (FR-1), then logs the person in.
    // $form is the $_POST array from register.php.
    public static function register($form)
    {
        $name     = trim($form['name'] ?? "");
        $email    = trim($form['email'] ?? "");
        $phone    = trim($form['phone'] ?? "");
        $password = $form['password'] ?? "";
        $confirm  = $form['confirm_password'] ?? "";
        $role     = $form['role'] ?? "customer";

        // Check the form, stop at the first problem
        if ($name == "" || $email == "" || $phone == "" || $password == "") {
            return ['success' => false, 'message' => "Please fill in all the boxes."];
        }
        if (strlen($name) < 3) {
            return ['success' => false, 'message' => "Name must be at least 3 letters."];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => "Please enter a valid email address."];
        }
        // Bangladeshi mobile number: 11 digits, starts with 013 to 019
        if (!preg_match("/^01[3-9][0-9]{8}$/", $phone)) {
            return ['success' => false, 'message' => "Phone must be a Bangladeshi mobile number, e.g. 01712345678."];
        }
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => "Password must be at least 6 characters."];
        }
        if ($password != $confirm) {
            return ['success' => false, 'message' => "The two passwords do not match."];
        }
        // Only customer or manager accounts can be made from the website
        if ($role != "customer" && $role != "manager") {
            return ['success' => false, 'message' => "Please choose a valid account type."];
        }

        // Email must not be used already (Singleton: shared database connection)
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc() != null) {
            return ['success' => false, 'message' => "An account with this email already exists. Please log in."];
        }

        // Save a hash of the password, never the password itself (NFR-4)
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $db->prepare("INSERT INTO users (name, email, phone, password_hash, role)
                              VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $phone, $hash, $role);
        if (!$stmt->execute()) {
            return ['success' => false, 'message' => "Something went wrong. Please try again."];
        }

        // Log the new user in straight away
        self::login($email, $password);

        return ['success' => true, 'message' => "Welcome to Restora, " . $name . "! Your account is ready."];
    }

    public static function logout()
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function isLoggedIn()
    {
        return isset($_SESSION['user_id']);
    }

    // Returns the logged-in User object, or null.
    // Reads the user again each time, so a blocked user is logged out on the next click.
    public static function getCurrentUser()
    {
        if (!self::isLoggedIn()) {
            return null;
        }

        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        // Deleted or blocked since login
        if ($row == null || $row['is_blocked'] == 1) {
            self::logout();
            return null;
        }

        // Factory: make the right user object
        return UserFactory::createUser($row);
    }
}
