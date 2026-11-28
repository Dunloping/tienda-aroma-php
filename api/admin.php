<?php
/**
 * API del panel de administración (solo rol = 'admin').
 *   GET  ?accion=resumen
 *   GET  ?accion=productos
 *   POST ?accion=guardar_producto
 *   POST ?accion=eliminar_producto   id (desactiva el producto)
 *   GET  ?accion=pedidos
 *   POST ?accion=estado_pedido       id, estado
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/api.php';

$accion = accion([
    'resumen',
    'productos',
    'guardar_producto',
    'eliminar_producto',
    'pedidos',
    'estado_pedido',
]);
exigir_admin();

/* ------------------------------------------------------------------
 *  resumen (métricas generales)
 * ------------------------------------------------------------------ */
if ($accion === 'resumen') {
    $metricas = db()->query(
        'SELECT
           (SELECT COUNT(*) FROM productos WHERE activo = 1) AS productos,
           (SELECT COUNT(*) FROM productos WHERE activo = 1 AND stock <= 5) AS bajo_stock,
           (SELECT COUNT(*) FROM clientes WHERE rol = \'cliente\') AS clientes,
           (SELECT COUNT(*) FROM pedidos) AS pedidos,
           (SELECT COALESCE(SUM(total), 0) FROM pedidos WHERE estado <> \'cancelado\') AS ingresos'
    )->fetch();

    responder([
        'metricas' => [
            'productos'  => (int) $metricas['productos'],
            'bajo_stock' => (int) $metricas['bajo_stock'],
            'clientes'   => (int) $metricas['clientes'],
            'pedidos'    => (int) $metricas['pedidos'],
            'ingresos'   => (float) $metricas['ingresos'],
        ],
    ]);
}

/* ------------------------------------------------------------------
 *  productos (lista completa para el CRUD)
 * ------------------------------------------------------------------ */
if ($accion === 'productos') {
    $filas = db()->query(
        'SELECT p.*, c.nombre AS categoria, m.nombre AS marca
           FROM productos p
           JOIN categorias c ON c.id = p.categoria_id
           JOIN marcas m     ON m.id = p.marca_id
          ORDER BY p.activo DESC, p.id DESC'
    )->fetchAll();

    $productos = array_map(fn (array $p): array => [
        'id'           => (int) $p['id'],
        'categoria_id' => (int) $p['categoria_id'],
        'marca_id'     => (int) $p['marca_id'],
        'categoria'    => $p['categoria'],
        'marca'        => $p['marca'],
        'nombre'       => $p['nombre'],
        'slug'         => $p['slug'],
        'descripcion'  => $p['descripcion'],
        'precio'       => (float) $p['precio'],
        'stock'        => (int) $p['stock'],
        'presentacion' => $p['presentacion'],
        'tueste'       => $p['tueste'] ?? '',
        'imagen'       => $p['imagen'],
        'imagen_url'   => imagen_producto($p['imagen']),
        'destacado'    => (bool) $p['destacado'],
        'activo'       => (bool) $p['activo'],
    ], $filas);

    responder(['productos' => $productos]);
}

/* ------------------------------------------------------------------
 *  pedidos (lista todos los pedidos de los clientes)
 * ------------------------------------------------------------------ */
if ($accion === 'pedidos') {
    $filas = db()->query(
        'SELECT pe.id, pe.total, pe.estado, pe.metodo_pago, pe.creado_en,
                CONCAT(cl.nombre, \' \', cl.apellido) AS cliente, cl.email,
                d.ciudad, d.estado AS estado_dir
           FROM pedidos pe
           JOIN clientes cl   ON cl.id = pe.cliente_id
           JOIN direcciones d ON d.id = pe.direccion_id
          ORDER BY pe.creado_en DESC, pe.id DESC'
    )->fetchAll();

    $pedidos = array_map(fn (array $p): array => [
        'id'          => (int) $p['id'],
        'cliente'     => $p['cliente'],
        'email'       => $p['email'],
        'destino'     => $p['ciudad'] . ', ' . $p['estado_dir'],
        'metodo_pago' => METODOS_PAGO[$p['metodo_pago']],
        'estado'      => $p['estado'],
        'estado_txt'  => ESTADOS_PEDIDO[$p['estado']],
        'total'       => (float) $p['total'],
        'fecha'       => date('d/m/Y H:i', strtotime($p['creado_en'])),
    ], $filas);

    responder(['pedidos' => $pedidos]);
}

exigir_post();

/* ------------------------------------------------------------------
 *  guardar_producto (crear o editar)
 * ------------------------------------------------------------------ */
if ($accion === 'guardar_producto') {
    $id          = entero('id');
    $categoriaId = entero('categoria_id');
    $marcaId     = entero('marca_id');
    $nombre      = campo('nombre', 120);
    $descripcion = campo('descripcion', 2000);
    $precio      = filter_var($_POST['precio'] ?? '', FILTER_VALIDATE_FLOAT);
    $stock       = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
    $presentacion = campo('presentacion', 60);
    $tueste      = (string) ($_POST['tueste'] ?? '');
    $imagen      = basename(campo('imagen', 150) ?: 'bolsa-medio.jpg');
    $destacado   = isset($_POST['destacado']) && $_POST['destacado'] ? 1 : 0;
    $activo      = isset($_POST['activo']) ? ((int) (bool) $_POST['activo']) : 1;

    $imagenesPermitidas = [
        'bolsa-medio.jpg', 'bolsa-claro.jpg', 'bolsa-oscuro.jpg', 'capsulas.jpg',
        'gotero.jpg', 'prensa.jpg', 'moka.jpg', 'molino.jpg',
        'taza.jpg', 'balanza.jpg', 'filtros.jpg',
    ];
    if (!in_array($imagen, $imagenesPermitidas, true)) {
        $imagen = 'bolsa-medio.jpg';
    }

    $errores = [];
    if (mb_strlen($nombre) < 3) {
        $errores['nombre'] = 'El nombre debe tener al menos 3 caracteres.';
    }
    if ($categoriaId <= 0) {
        $errores['categoria_id'] = 'Seleccione una categoría.';
    } else {
        $chkCat = db()->prepare('SELECT 1 FROM categorias WHERE id = ?');
        $chkCat->execute([$categoriaId]);
        if (!$chkCat->fetchColumn()) {
            $errores['categoria_id'] = 'Categoría no válida.';
        }
    }
    if ($marcaId <= 0) {
        $errores['marca_id'] = 'Seleccione una marca.';
    } else {
        $chkMarca = db()->prepare('SELECT 1 FROM marcas WHERE id = ?');
        $chkMarca->execute([$marcaId]);
        if (!$chkMarca->fetchColumn()) {
            $errores['marca_id'] = 'Marca no válida.';
        }
    }
    if ($precio === false || $precio <= 0 || $precio > 10000) {
        $errores['precio'] = 'Ingrese un precio entre 0.01 y 10000 USD.';
    }
    if ($stock === false || $stock < 0 || $stock > 100000) {
        $errores['stock'] = 'El stock debe estar entre 0 y 100000.';
    }
    if (mb_strlen($presentacion) < 2) {
        $errores['presentacion'] = 'Indique la presentación (ej.: 250 g).';
    }
    if (mb_strlen($descripcion) < 10) {
        $errores['descripcion'] = 'La descripción debe tener al menos 10 caracteres.';
    }
    if (!in_array($tueste, ['', 'claro', 'medio', 'oscuro'], true)) {
        $errores['tueste'] = 'Tueste no válido.';
    }
    if ($errores) {
        fallar('Revise los campos del producto.', 422, $errores);
    }

    // Genera un slug legible y único
    $baseSlug = trim((string) preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($nombre)), '-') ?: 'producto';
    $slug = $baseSlug;
    $sufijo = 2;
    while (true) {
        $chk = db()->prepare('SELECT id FROM productos WHERE slug = ? AND id <> ?');
        $chk->execute([$slug, $id]);
        if (!$chk->fetchColumn()) {
            break;
        }
        $slug = $baseSlug . '-' . $sufijo++;
    }

    $tuesteVal = $tueste === '' ? null : $tueste;

    if ($id > 0) {
        $sql = 'UPDATE productos
                   SET categoria_id = ?, marca_id = ?, nombre = ?, slug = ?, descripcion = ?,
                       precio = ?, stock = ?, presentacion = ?, tueste = ?, imagen = ?,
                       destacado = ?, activo = ?
                 WHERE id = ?';
        db()->prepare($sql)->execute([
            $categoriaId, $marcaId, $nombre, $slug, $descripcion,
            $precio, $stock, $presentacion, $tuesteVal, $imagen,
            $destacado, $activo, $id,
        ]);
        responder(['mensaje' => 'Producto actualizado.', 'id' => $id]);
    } else {
        $sql = 'INSERT INTO productos
                   (categoria_id, marca_id, nombre, slug, descripcion, precio, stock,
                    presentacion, tueste, imagen, destacado, activo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        db()->prepare($sql)->execute([
            $categoriaId, $marcaId, $nombre, $slug, $descripcion,
            $precio, $stock, $presentacion, $tuesteVal, $imagen,
            $destacado, $activo,
        ]);
        responder(['mensaje' => 'Producto creado.', 'id' => (int) db()->lastInsertId()], 201);
    }
}

/* ------------------------------------------------------------------
 *  eliminar_producto (baja lógica para preservar pedidos históricos)
 * ------------------------------------------------------------------ */
if ($accion === 'eliminar_producto') {
    $id = entero('id');
    $stmt = db()->prepare('UPDATE productos SET activo = 0 WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        fallar('Producto no encontrado.', 404);
    }
    responder(['mensaje' => 'Producto desactivado del catálogo.']);
}

/* ------------------------------------------------------------------
 *  estado_pedido
 * ------------------------------------------------------------------ */
if ($accion === 'estado_pedido') {
    $id = entero('id');
    $estado = (string) ($_POST['estado'] ?? '');
    if (!array_key_exists($estado, ESTADOS_PEDIDO)) {
        fallar('Estado no válido.', 422);
    }

    $pdo = db();
    $pdo->beginTransaction();

    $consulta = $pdo->prepare('SELECT id, estado FROM pedidos WHERE id = ? FOR UPDATE');
    $consulta->execute([$id]);
    $pedido = $consulta->fetch();

    if (!$pedido) {
        $pdo->rollBack();
        fallar('Pedido no encontrado.', 404);
    }

    // Si pasa a cancelado desde otro estado, devuelve el stock
    if ($estado === 'cancelado' && $pedido['estado'] !== 'cancelado') {
        $pdo->prepare(
            'UPDATE productos pr
               JOIN detalle_pedido dp ON dp.producto_id = pr.id
                SET pr.stock = pr.stock + dp.cantidad
              WHERE dp.pedido_id = ?'
        )->execute([$id]);
    }

    $pdo->prepare('UPDATE pedidos SET estado = ? WHERE id = ?')->execute([$estado, $id]);
    $pdo->commit();

    responder([
        'mensaje'    => "Pedido #$id actualizado a «" . ESTADOS_PEDIDO[$estado] . "».",
        'estado_txt' => ESTADOS_PEDIDO[$estado],
    ]);
}
