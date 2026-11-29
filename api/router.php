<?php
/**
 * Front Controller para Vercel (plan Hobby admite máx. 12 funciones).
 * Enruta todas las peticiones .php a través de una sola función serverless.
 */
declare(strict_types=1);

$ruta = ltrim((string) ($_GET['__ruta'] ?? 'index.php'), '/');
unset($_GET['__ruta'], $_REQUEST['__ruta']);

$permitidas = [
    'index.php',
    'catalogo.php',
    'producto.php',
    'carrito.php',
    'checkout.php',
    'cuenta.php',
    'login.php',
    'registro.php',
    'logout.php',
    'admin/index.php',
    'api/productos.php',
    'api/carrito.php',
    'api/auth.php',
    'api/pedidos.php',
    'api/admin.php',
    'api/tasa.php',
];

if (!in_array($ruta, $permitidas, true)) {
    http_response_code(404);
    echo '404 — Página no encontrada';
    exit;
}

$_SERVER['SCRIPT_NAME'] = '/' . $ruta;
require __DIR__ . '/../' . $ruta;
