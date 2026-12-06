<?php
/*
 * classes/UserFactory.php
 * Creates the right User object from a row of the users table.
 *
 * Design pattern: FACTORY
 * Looks at the role and returns a Customer, Manager or Admin object.
 */

require_once __DIR__ . "/User.php";

class UserFactory
{
    public static function createUser($row)
    {
        switch ($row['role']) {
            case 'customer':
                return new Customer($row);

            case 'manager':
                return new Manager($row);

            case 'admin':
                return new Admin($row);

            default:
                // The database only allows these 3 roles
                die("Unknown user role: " . htmlspecialchars($row['role']));
        }
    }
}
