
<?php
/**
 * BloodLine - InfinityFree Database Connection
 */

class Database
{
    private static ?mysqli $connection = null;

    private const HOST = 'sql307.infinityfree.com';
    private const USERNAME = 'if0_43652921';
    private const PASSWORD = 'KxZA196Qjx';
    private const DATABASE = 'if0_43652921_bloodline';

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

