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

// Tasa oficial referencial BCV de respaldo (BsS por 1 USD)
// Si hay conexión, includes/bcv.php consulta https://www.bcv.org.ve/ y la cachea 6 h.
define('TASA_BS_USD_RESPALDO', 928.5454);

// Reglas de envío (valores base en USD, mostrados en BsS + Ref. USD)
define('ENVIO_COSTO', 4.00);
define('ENVIO_GRATIS_DESDE', 35.00);

// Máximo de unidades de un mismo producto por pedido
define('CANTIDAD_MAXIMA', 20);

// Productos por página en el catálogo
define('PRODUCTOS_POR_PAGINA', 9);
