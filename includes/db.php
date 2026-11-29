<?php
/**
 * Conexión única a MySQL mediante el Singleton OOP Aroma\Core\Conexion.
 */
declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

function db(): PDO
{
    return Aroma\Core\Conexion::obtener();
}
