<?php
/**
 * API pública del catálogo.
 *   GET ?accion=listar  categoria, marcas[], tueste, q, precio_min, precio_max, orden, pagina
 *   GET ?accion=sugerir q   (autocompletado del buscador)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/api.php';

$accion = accion(['listar', 'sugerir']);

if ($accion === 'sugerir') {
    $q = trim((string) ($_GET['q'] ?? ''));
    if (mb_strlen($q) < 2) {
        responder(['productos' => []]);
    }
    $consulta = db()->prepare(
        'SELECT nombre, slug, precio FROM productos
          WHERE activo = 1 AND nombre LIKE ?
          ORDER BY destacado DESC, nombre LIMIT 6'
    );
    $consulta->execute(['%' . $q . '%']);
    responder(['productos' => $consulta->fetchAll()]);
}

// ---------- listar con filtros ----------
$condiciones = ['p.activo = 1'];
$parametros = [];

$categoria = trim((string) ($_GET['categoria'] ?? ''));
if ($categoria !== '') {
    $condiciones[] = 'c.slug = ?';
    $parametros[] = $categoria;
}

$marcas = array_filter(array_map('intval', (array) ($_GET['marcas'] ?? [])));
if ($marcas) {
    $condiciones[] = 'p.marca_id IN (' . implode(',', array_fill(0, count($marcas), '?')) . ')';
    array_push($parametros, ...array_values($marcas));
}

$tueste = (string) ($_GET['tueste'] ?? '');
if (in_array($tueste, ['claro', 'medio', 'oscuro'], true)) {
    $condiciones[] = 'p.tueste = ?';
    $parametros[] = $tueste;
}

$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $condiciones[] = '(p.nombre LIKE ? OR p.descripcion LIKE ? OR m.nombre LIKE ?)';
    array_push($parametros, "%$q%", "%$q%", "%$q%");
}

$precioMin = filter_var($_GET['precio_min'] ?? '', FILTER_VALIDATE_FLOAT);
$precioMax = filter_var($_GET['precio_max'] ?? '', FILTER_VALIDATE_FLOAT);

if (($precioMin !== false && $precioMin < 0) || ($precioMax !== false && $precioMax < 0)) {
    fallar('Los precios del filtro no pueden ser negativos.', 422);
}
if ($precioMin !== false && $precioMax !== false && $precioMin > $precioMax) {
    fallar('El precio mínimo no puede superar al máximo.', 422);
}

if ($precioMin !== false) {
    $condiciones[] = 'p.precio >= ?';
    $parametros[] = round($precioMin / TASA_BS_USD, 2);
}

if ($precioMax !== false) {
    $condiciones[] = 'p.precio <= ?';
    $parametros[] = round($precioMax / TASA_BS_USD, 2);
}

$ordenes = [
    'destacados'  => 'p.destacado DESC, p.nombre ASC',
    'precio_asc'  => 'p.precio ASC',
    'precio_desc' => 'p.precio DESC',
    'nombre'      => 'p.nombre ASC',
    'nuevos'      => 'p.creado_en DESC, p.id DESC',
];
$orden = $ordenes[$_GET['orden'] ?? ''] ?? $ordenes['destacados'];

$desde = 'FROM productos p
          JOIN categorias c ON c.id = p.categoria_id
          JOIN marcas m     ON m.id = p.marca_id
         WHERE ' . implode(' AND ', $condiciones);

$conteo = db()->prepare("SELECT COUNT(*) $desde");
$conteo->execute($parametros);
$total = (int) $conteo->fetchColumn();

$paginas = max(1, (int) ceil($total / PRODUCTOS_POR_PAGINA));
$pagina = min(max(1, entero('pagina', 1)), $paginas);
$offset = ($pagina - 1) * PRODUCTOS_POR_PAGINA;

$consulta = db()->prepare(
    "SELECT p.id, p.nombre, p.slug, p.precio, p.stock, p.imagen, p.presentacion,
            p.tueste, p.destacado, c.nombre AS categoria, m.nombre AS marca
       $desde
      ORDER BY $orden
      LIMIT " . PRODUCTOS_POR_PAGINA . " OFFSET $offset"
);
$consulta->execute($parametros);

$productos = array_map(function (array $p): array {
    return [
        'id'           => (int) $p['id'],
        'nombre'       => $p['nombre'],
        'url'          => url('producto.php?slug=' . rawurlencode($p['slug'])),
        'precio'       => (float) $p['precio'],
        'stock'        => (int) $p['stock'],
        'imagen'       => imagen_producto($p['imagen']),
        'presentacion' => $p['presentacion'],
        'tueste'       => $p['tueste'],
        'destacado'    => (bool) $p['destacado'],
        'categoria'    => $p['categoria'],
        'marca'        => $p['marca'],
    ];
}, $consulta->fetchAll());

responder([
    'productos' => $productos,
    'total'     => $total,
    'pagina'    => $pagina,
    'paginas'   => $paginas,
]);
