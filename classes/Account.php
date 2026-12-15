<?php
/*
 * classes/Account.php
 * Database work for user accounts after they are created:
 *   updateProfile()  -> change name and phone (FR-2)
 *   changePassword() -> change password (FR-2)
 *   setBlocked()     -> an admin blocks or unblocks a user (FR-17)
 * These return ['success' => true/false, 'message' => '...']
 *
 * Register, login and logout stay in AuthFacade (classes/AuthFacade.php).
 */

require_once __DIR__ . "/../config/Database.php";

class Account
{
    // Changes the name and phone of a user (FR-2)
    public static function updateProfile($userId, $form)
    {
        $name  = trim($form['name'] ?? "");
        $phone = trim($form['phone'] ?? "");

        // Same rules as AuthFacade::register()
        if (strlen($name) < 3) {
            return ['success' => false, 'message' => "Name must be at least 3 letters."];
        }
        if (!preg_match("/^01[3-9][0-9]{8}$/", $phone)) {
            return ['success' => false, 'message' => "Phone must be a Bangladeshi mobile number, e.g. 01712345678."];
        }

        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("UPDATE users SET name = ?, phone = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $name, $phone, $userId);
        $stmt->execute();

        return ['success' => true, 'message' => "Your profile was saved."];
    }

    // Changes the password, after checking the current one (FR-2)
    public static function changePassword($userId, $form)
    {
        $current = $form['current_password'] ?? "";
        $new     = $form['new_password'] ?? "";
        $confirm = $form['confirm_password'] ?? "";

        if ($current == "" || $new == "") {
            return ['success' => false, 'message' => "Please fill in all the password boxes."];
        }
        if (strlen($new) < 6) {
            return ['success' => false, 'message' => "New password must be at least 6 characters."];
        }
        if ($new != $confirm) {
            return ['success' => false, 'message' => "The two new passwords do not match."];
        }

        $db = Database::getInstance()->getConnection();

        // The current password must be right
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row == null || !password_verify($current, $row['password_hash'])) {
            return ['success' => false, 'message' => "Your current password is wrong."];
        }

        // Save only the hash (NFR-4)
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $stmt->bind_param("si", $hash, $userId);
        $stmt->execute();

        return ['success' => true, 'message' => "Your password was changed."];
    }

    // All users for the admin page (FR-17), with an optional role filter
    public static function getAll($role)
    {
        $db = Database::getInstance()->getConnection();

        if ($role == "customer" || $role == "manager" || $role == "admin") {
            $stmt = $db->prepare("SELECT * FROM users WHERE role = ? ORDER BY name");
            $stmt->bind_param("s", $role);
        } else {
            $stmt = $db->prepare("SELECT * FROM users ORDER BY FIELD(role, 'admin', 'manager', 'customer'), name");
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Blocks ($blocked = 1) or unblocks ($blocked = 0) a user (FR-17).
    // A blocked user is logged out on their next click (AuthFacade::getCurrentUser()).
    public static function setBlocked($adminId, $userId, $blocked)
    {
        if ($userId == $adminId) {
            return ['success' => false, 'message' => "You cannot block yourself."];
        }

        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT name, role FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row == null) {
            return ['success' => false, 'message' => "User not found."];
        }
        // Admins cannot block each other
        if ($row['role'] == "admin") {
            return ['success' => false, 'message' => "Admin accounts cannot be blocked."];
        }

        $stmt = $db->prepare("UPDATE users SET is_blocked = ? WHERE user_id = ?");
        $stmt->bind_param("ii", $blocked, $userId);
        $stmt->execute();

        if ($blocked == 1) {
            return ['success' => true, 'message' => $row['name'] . " is now blocked."];
        }
        return ['success' => true, 'message' => $row['name'] . " is now unblocked."];
    }
}
