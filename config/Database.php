<?php
/*
 * config/Database.php
 * Connects the website to the MySQL database.
 *
 * Design pattern: SINGLETON
 * Only one connection is created and shared by everyone.
 * Use it like this:  $db = Database::getInstance()->getConnection();
 */

class Database
{
    // XAMPP default settings
    private $host     = "localhost";
    private $username = "root";
    private $password = "";
    private $dbName   = "restora";

    // Holds the one and only Database object
    private static $instance = null;

    private $connection;

    // Private, so nobody can write "new Database()" from outside
    private function __construct()
    {
        $this->connection = new mysqli($this->host, $this->username, $this->password, $this->dbName);

        if ($this->connection->connect_error) {
            die("Database connection failed: " . $this->connection->connect_error .
                "<br>Check that MySQL is started in XAMPP and that you imported database/restora.sql");
        }

        // utf8mb4 so special characters (like the Taka sign) are saved correctly
        $this->connection->set_charset("utf8mb4");
    }

    // Creates the object the first time, then always returns the same one
    public static function getInstance()
    {
        if (self::$instance == null) {
            self::$instance = new Database();
        }

        return self::$instance;
    }

    public function getConnection()
    {
        return $this->connection;
    }

    // Stops anyone from making a copy with "clone"
    private function __clone()
    {
    }
}
