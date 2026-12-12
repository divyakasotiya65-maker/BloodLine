<?php
/**
 * Database connection template for BloodLine.
 * Copy this file to config/database.php and fill in your local XAMPP or InfinityFree credentials.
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
                $conn = new mysqli(
                    self::HOST,
                    self::USERNAME,
                    self::PASSWORD,
                    self::DATABASE,
                    3306
                );

                $conn->set_charset('utf8mb4');
                self::$connection = $conn;
            } catch (mysqli_sql_exception $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                die('Database connection failed. Please check database settings.');
            }
        }

        return self::$connection;
    }
}
