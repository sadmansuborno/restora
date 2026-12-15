<?php
/*
 * classes/Notification.php
 * Database work for the messages users see on notifications.php
 * (the bell in the menu bar). The messages are saved by the
 * observers in classes/Observers.php.
 */

require_once __DIR__ . "/../config/Database.php";

class Notification
{
    // Saves one message for one user
    public static function add($userId, $message, $link)
    {
        // Singleton: shared database connection
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $userId, $message, $link);
        $stmt->execute();
    }

    // All messages for a user, newest first
    public static function getForUser($userId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ?
                              ORDER BY created_at DESC, notification_id DESC LIMIT 50");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // How many messages are not read yet (number on the bell)
    public static function countUnread($userId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc()['total'];
    }

    // Marks all of a user's messages as read
    public static function markAllRead($userId)
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
    }
}
