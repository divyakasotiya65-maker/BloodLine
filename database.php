<?php
/**
 * Database connection manager for BloodLine (Core PHP + MySQLi).
 */
class Database
{
    private static ?mysqli $connection = null;

    private const HOST = 'localhost';
    private const USERNAME = 'root';
    private const PASSWORD = '';
    private const DATABASE = 'bloodline_db';

    public static function getConnection(): mysqli
    {
        if (self::$connection === null) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            try {
                $conn = new mysqli(self::HOST, self::USERNAME, self::PASSWORD, self::DATABASE);
                $conn->set_charset('utf8mb4');
                self::$connection = $conn;
            } catch (mysqli_sql_exception $e) {
                die('Database connection failed. Please make sure MySQL is running in XAMPP and the bloodline_db database exists.');
            }
        }

        return self::$connection;
    }
}
