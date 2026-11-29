<?php
declare(strict_types=1);

namespace Aroma\Core;

use PDO;

/**
 * Conexión única a MySQL/MariaDB mediante PDO (Singleton).
 */
final class Conexion
{
    private static ?PDO $instancia = null;

    private function __construct() {}

    public static function obtener(): PDO
    {
        if (self::$instancia === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT,
                DB_NAME
            );

            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 5,
            ];

            if (getenv('DB_SSL') === '1' && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }

            self::$instancia = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        }

        return self::$instancia;
    }
}
