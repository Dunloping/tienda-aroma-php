<?php
/**
 * Arranque común: configuración, sesión, base de datos y funciones de ayuda.
 * Todas las páginas y endpoints de la API incluyen este archivo.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/bcv.php';

if (!defined('TASA_BS_USD')) {
    define('TASA_BS_USD', tasa_bcv()['tasa']);
}

if (session_status() === PHP_SESSION_NONE) {
    if (getenv('VERCEL')) {
        require_once __DIR__ . '/sesion_cookie.php';
        $secreto = getenv('SESSION_SECRET') ?: hash('sha256', DB_PASS . DB_USER . DB_NAME . 'aroma');
        session_set_save_handler(new SesionCookieHandler($secreto), true);
    }
    session_name('AROMASESSID');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

/* ----------------------------------------------------------------
 *  Utilidades de salida
 * ---------------------------------------------------------------- */

/** Escapa texto para imprimirlo de forma segura en HTML. */
function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/** Convierte un monto base en USD a Bolívares (BsS). */
function a_bs(float|string $usd): float
{
    return round((float) $usd * TASA_BS_USD, 2);
}

/** Formatea un monto en Bolívares (moneda principal): BsS 656,25 */
function bs(float|string $usd): string
{
    return 'BsS ' . number_format(a_bs($usd), 2, ',', '.');
}

/** Formatea un monto referencial en dólares: $12,50 */
function usd(float|string $usd): string
{
    return '$' . number_format((float) $usd, 2, ',', '.');
}

/** Formatea en la moneda principal de la tienda (BsS). */
function dinero(float|string $monto): string
{
    return bs($monto);
}

/** Renderiza precio principal en BsS junto a su referencia en USD. */
function precio_con_ref(float|string $montoUsd, bool $enLinea = false): string
{
    $claseRef = $enLinea ? 'precio-ref precio-ref-inline' : 'precio-ref';
    return '<span class="precio">' . e(bs($montoUsd)) . '</span>'
         . '<span class="' . $claseRef . '">Ref. ' . e(usd($montoUsd)) . '</span>';
}

/**
 * URL relativa a la raíz de la tienda, sin importar en qué carpeta de
 * htdocs se haya copiado el proyecto.
 */
function url(string $ruta = ''): string
{
    static $base = null;

    if ($base === null) {
        if (getenv('VERCEL')) {
            $base = '';
        } else {
            $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
            $appRoot = realpath(__DIR__ . '/..') ?: '';
            $relativa = '';

            if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
                $relativa = str_replace('\\', '/', substr($appRoot, strlen($docRoot)));
            }

            $segmentos = array_filter(explode('/', $relativa), 'strlen');
            $base = $segmentos ? '/' . implode('/', array_map('rawurlencode', $segmentos)) : '';
        }
    }

    return $base . '/' . ltrim($ruta, '/');
}

function imagen_producto(string $archivo): string
{
    return url('assets/img/productos/' . basename($archivo));
}

function redirigir(string $ruta): never
{
    header('Location: ' . url($ruta));
    exit;
}

/* ----------------------------------------------------------------
 *  Seguridad: CSRF y sesión del cliente
 * ---------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valido(?string $token): bool
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

/** Datos del cliente con sesión iniciada o null. */
function usuario_actual(): ?array
{
    return $_SESSION['cliente'] ?? null;
}

function es_admin(): bool
{
    return (usuario_actual()['rol'] ?? '') === 'admin';
}

function iniciar_sesion_cliente(array $cliente): void
{
    session_regenerate_id(true);
    $_SESSION['cliente'] = [
        'id'     => (int) $cliente['id'],
        'nombre' => $cliente['nombre'],
        'email'  => $cliente['email'],
        'rol'    => $cliente['rol'],
    ];
}

/** Para páginas: exige sesión y vuelve a la página tras el login. */
function requiere_login(): array
{
    $usuario = usuario_actual();
    if ($usuario === null) {
        $volver = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        redirigir('login.php?volver=' . rawurlencode($volver));
    }
    return $usuario;
}

function requiere_admin(): array
{
    $usuario = requiere_login();
    if ($usuario['rol'] !== 'admin') {
        redirigir('index.php');
    }
    return $usuario;
}

/* ----------------------------------------------------------------
 *  Carrito (se guarda en la sesión: [producto_id => cantidad])
 * ---------------------------------------------------------------- */

function carrito(): array
{
    return $_SESSION['carrito'] ?? [];
}

function carrito_guardar(array $items): void
{
    $_SESSION['carrito'] = array_filter($items, fn ($cantidad) => $cantidad > 0);
}

function carrito_cantidad_total(): int
{
    return array_sum(carrito());
}

function costo_envio(float $subtotal): float
{
    return ($subtotal <= 0 || $subtotal >= ENVIO_GRATIS_DESDE) ? 0.0 : ENVIO_COSTO;
}

/**
 * Resumen del carrito con los datos actuales de cada producto.
 * Elimina productos inexistentes/inactivos y ajusta cantidades al stock.
 */
function carrito_resumen(): array
{
    $items = carrito();
    $lineas = [];
    $subtotal = 0.0;

    if ($items) {
        $ids = array_map('intval', array_keys($items));
        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        $consulta = db()->prepare(
            "SELECT p.id, p.nombre, p.slug, p.precio, p.stock, p.imagen, p.presentacion,
                    m.nombre AS marca
               FROM productos p
               JOIN marcas m ON m.id = p.marca_id
              WHERE p.activo = 1 AND p.id IN ($marcadores)"
        );
        $consulta->execute($ids);

        $ajustado = [];
        foreach ($consulta->fetchAll() as $p) {
            $cantidad = min((int) $items[$p['id']], (int) $p['stock'], CANTIDAD_MAXIMA);
            if ($cantidad <= 0) {
                continue;
            }
            $ajustado[$p['id']] = $cantidad;
            $totalLinea = round((float) $p['precio'] * $cantidad, 2);
            $subtotal += $totalLinea;
            $lineas[] = [
                'id'           => (int) $p['id'],
                'nombre'       => $p['nombre'],
                'slug'         => $p['slug'],
                'marca'        => $p['marca'],
                'presentacion' => $p['presentacion'],
                'imagen'       => imagen_producto($p['imagen']),
                'precio'       => (float) $p['precio'],
                'stock'        => (int) $p['stock'],
                'cantidad'     => $cantidad,
                'total'        => $totalLinea,
            ];
        }
        carrito_guardar($ajustado);
    }

    $subtotal = round($subtotal, 2);
    $envio = costo_envio($subtotal);

    return [
        'lineas'   => $lineas,
        'cantidad' => carrito_cantidad_total(),
        'subtotal' => $subtotal,
        'envio'    => $envio,
        'total'    => round($subtotal + $envio, 2),
        'faltante_envio_gratis' => $subtotal > 0 && $subtotal < ENVIO_GRATIS_DESDE
            ? round(ENVIO_GRATIS_DESDE - $subtotal, 2)
            : 0.0,
    ];
}

/* ----------------------------------------------------------------
 *  Catálogo
 * ---------------------------------------------------------------- */

function categorias(): array
{
    return db()->query(
        'SELECT c.id, c.nombre, c.slug, c.descripcion, COUNT(p.id) AS total
           FROM categorias c
           LEFT JOIN productos p ON p.categoria_id = c.id AND p.activo = 1
          GROUP BY c.id, c.nombre, c.slug, c.descripcion
          ORDER BY c.id'
    )->fetchAll();
}

function marcas(): array
{
    return db()->query('SELECT id, nombre, pais FROM marcas ORDER BY nombre')->fetchAll();
}

const ESTADOS_PEDIDO = [
    'pendiente' => 'Pendiente',
    'pagado'    => 'Pagado',
    'enviado'   => 'Enviado',
    'entregado' => 'Entregado',
    'cancelado' => 'Cancelado',
];

const METODOS_PAGO = [
    'pago_movil'    => 'Pago móvil',
    'transferencia' => 'Transferencia bancaria',
    'efectivo'      => 'Efectivo contra entrega',
    'tarjeta'       => 'Tarjeta de débito/crédito',
];
