<?php
/**
 * Configuración general de la tienda.
 * Ajuste los datos de conexión según su instalación de XAMPP / MySQL.
 * También pueden definirse con variables de entorno (DB_HOST, DB_PORT, ...).
 */
declare(strict_types=1);

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'tienda_aroma');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');

define('APP_NAME', 'Aroma & Código');
define('APP_ESLOGAN', 'Café de especialidad, tostado en casa');

// Reglas de envío (en dólares)
define('ENVIO_COSTO', 4.00);
define('ENVIO_GRATIS_DESDE', 35.00);

// Máximo de unidades de un mismo producto por pedido
define('CANTIDAD_MAXIMA', 20);

// Productos por página en el catálogo
define('PRODUCTOS_POR_PAGINA', 9);
