<?php
/*
 * classes/UserFactory.php
 * Creates the right User object from a row of the users table.
 *
 * Design pattern: FACTORY METHOD
 * UserCreator has the factory method. Each creator subclass makes
 * one type of user: Customer, Manager or Admin.
 */

require_once __DIR__ . "/User.php";

// Creator
abstract class UserCreator
{
    abstract protected function factoryMethod($row);

    public function createUser($row)
    {
        $user = $this->factoryMethod($row);
        return $user;
    }
}

// Concrete creators
class CustomerCreator extends UserCreator
{
    protected function factoryMethod($row)
    {
        return new Customer($row);
    }
}

class ManagerCreator extends UserCreator
{
    protected function factoryMethod($row)
    {
        return new Manager($row);
    }
}

class AdminCreator extends UserCreator
{
    protected function factoryMethod($row)
    {
        return new Admin($row);
    }
}

// Keeps one creator for each role
class UserFactory
{
    private static $creators = null;

    private static function getCreators()
    {
        if (self::$creators == null) {
            self::$creators = [
                'customer' => new CustomerCreator(),
                'manager'  => new ManagerCreator(),
                'admin'    => new AdminCreator(),
            ];
        }
        return self::$creators;
    }

    public static function createUser($row)
    {
        $creators = self::getCreators();
        $role = $row['role'];

        // The database only allows these 3 roles
        if (!isset($creators[$role])) {
            die("Unknown user role: " . htmlspecialchars($role));
        }

        return $creators[$role]->createUser($row);
    }
}
