<?php
/**
 * API de pedidos del cliente.
 *   POST ?accion=crear      direccion_id | (nueva dirección), metodo_pago, notas
 *   GET  ?accion=listar     pedidos del cliente con sesión
 *   GET  ?accion=detalle    id
 *   POST ?accion=cancelar   id  (solo pedidos pendientes)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/api.php';

$accion = accion(['crear', 'listar', 'detalle', 'cancelar']);
$usuario = exigir_sesion();
$clienteId = $usuario['id'];

/** Busca un pedido del cliente (o de cualquiera si es administrador). */
function pedido_de(int $id, array $usuario): ?array
{
    $consulta = db()->prepare(
        'SELECT pe.*, d.alias, d.direccion, d.ciudad, d.estado AS estado_direccion, d.codigo_postal,
                CONCAT(cl.nombre, \' \', cl.apellido) AS cliente, cl.email, cl.telefono
           FROM pedidos pe
           JOIN direcciones d ON d.id = pe.direccion_id
           JOIN clientes cl   ON cl.id = pe.cliente_id
          WHERE pe.id = ?'
    );
    $consulta->execute([$id]);
    $pedido = $consulta->fetch();

    if (!$pedido || ($usuario['rol'] !== 'admin' && (int) $pedido['cliente_id'] !== $usuario['id'])) {
        return null;
    }
    return $pedido;
}

/* ------------------------------------------------------------------
 *  listar
 * ------------------------------------------------------------------ */
if ($accion === 'listar') {
    $consulta = db()->prepare(
        'SELECT pe.id, pe.total, pe.estado, pe.metodo_pago, pe.creado_en,
                COALESCE(SUM(dp.cantidad), 0) AS articulos
           FROM pedidos pe
           LEFT JOIN detalle_pedido dp ON dp.pedido_id = pe.id
          WHERE pe.cliente_id = ?
          GROUP BY pe.id, pe.total, pe.estado, pe.metodo_pago, pe.creado_en
          ORDER BY pe.creado_en DESC, pe.id DESC'
    );
    $consulta->execute([$clienteId]);

    $pedidos = array_map(fn (array $p): array => [
        'id'          => (int) $p['id'],
        'total'       => (float) $p['total'],
        'estado'      => $p['estado'],
        'estado_txt'  => ESTADOS_PEDIDO[$p['estado']],
        'metodo_pago' => METODOS_PAGO[$p['metodo_pago']],
        'fecha'       => date('d/m/Y H:i', strtotime($p['creado_en'])),
        'articulos'   => (int) $p['articulos'],
    ], $consulta->fetchAll());

    responder(['pedidos' => $pedidos]);
}

/* ------------------------------------------------------------------
 *  detalle
 * ------------------------------------------------------------------ */
if ($accion === 'detalle') {
    $pedido = pedido_de(entero('id'), $usuario);
    if (!$pedido) {
        fallar('Pedido no encontrado.', 404);
    }

    $lineas = db()->prepare(
        'SELECT dp.cantidad, dp.precio_unitario, dp.subtotal, pr.nombre, pr.slug, pr.imagen, pr.presentacion
           FROM detalle_pedido dp
           JOIN productos pr ON pr.id = dp.producto_id
          WHERE dp.pedido_id = ?
          ORDER BY dp.id'
    );
    $lineas->execute([$pedido['id']]);

    responder([
        'pedido' => [
            'id'          => (int) $pedido['id'],
            'cliente'     => $pedido['cliente'],
            'email'       => $pedido['email'],
            'telefono'    => $pedido['telefono'],
            'estado'      => $pedido['estado'],
            'estado_txt'  => ESTADOS_PEDIDO[$pedido['estado']],
            'metodo_pago' => METODOS_PAGO[$pedido['metodo_pago']],
            'fecha'       => date('d/m/Y H:i', strtotime($pedido['creado_en'])),
            'subtotal'    => (float) $pedido['subtotal'],
            'envio'       => (float) $pedido['envio'],
            'total'       => (float) $pedido['total'],
            'notas'       => $pedido['notas'],
            'direccion'   => sprintf(
                '%s: %s, %s, %s %s',
                $pedido['alias'],
                $pedido['direccion'],
                $pedido['ciudad'],
                $pedido['estado_direccion'],
                $pedido['codigo_postal']
            ),
            'lineas' => array_map(fn (array $l): array => [
                'nombre'       => $l['nombre'],
                'presentacion' => $l['presentacion'],
                'imagen'       => imagen_producto($l['imagen']),
                'cantidad'     => (int) $l['cantidad'],
                'precio'       => (float) $l['precio_unitario'],
                'subtotal'     => (float) $l['subtotal'],
            ], $lineas->fetchAll()),
        ],
    ]);
}

exigir_post();

/* ------------------------------------------------------------------
 *  cancelar (devuelve el stock)
 * ------------------------------------------------------------------ */
if ($accion === 'cancelar') {
    $pdo = db();
    $pdo->beginTransaction();

    $consulta = $pdo->prepare('SELECT id, estado FROM pedidos WHERE id = ? AND cliente_id = ? FOR UPDATE');
    $consulta->execute([entero('id'), $clienteId]);
    $pedido = $consulta->fetch();

    if (!$pedido) {
        $pdo->rollBack();
        fallar('Pedido no encontrado.', 404);
    }
    if ($pedido['estado'] !== 'pendiente') {
        $pdo->rollBack();
        fallar('Solo se pueden cancelar pedidos pendientes.', 409);
    }

    $pdo->prepare(
        'UPDATE productos pr
           JOIN detalle_pedido dp ON dp.producto_id = pr.id
            SET pr.stock = pr.stock + dp.cantidad
          WHERE dp.pedido_id = ?'
    )->execute([$pedido['id']]);
    $pdo->prepare("UPDATE pedidos SET estado = 'cancelado' WHERE id = ?")->execute([$pedido['id']]);
    $pdo->commit();

    responder(['mensaje' => "Pedido #{$pedido['id']} cancelado."]);
}

/* ------------------------------------------------------------------
 *  crear pedido (transacción: dirección + pedido + detalle + stock)
 * ------------------------------------------------------------------ */
$items = carrito();
if (!$items) {
    fallar('Su carrito está vacío.', 409);
}

$metodo = (string) ($_POST['metodo_pago'] ?? '');
$notas = campo('notas', 255);
$errores = [];

if (!array_key_exists($metodo, METODOS_PAGO)) {
    $errores['metodo_pago'] = 'Seleccione un método de pago.';
}

$direccionId = entero('direccion_id');
$nuevaDireccion = null;

if ($direccionId > 0) {
    $consulta = db()->prepare('SELECT id FROM direcciones WHERE id = ? AND cliente_id = ?');
    $consulta->execute([$direccionId, $clienteId]);
    if (!$consulta->fetchColumn()) {
        $errores['direccion_id'] = 'Seleccione una dirección válida.';
    }
} else {
    $nuevaDireccion = [
        'alias'         => campo('alias', 40) ?: 'Casa',
        'direccion'     => campo('direccion', 200),
        'ciudad'        => campo('ciudad', 80),
        'estado'        => campo('estado', 80),
        'codigo_postal' => campo('codigo_postal', 10),
    ];
    if (mb_strlen($nuevaDireccion['direccion']) < 8 || !preg_match('/\p{L}/u', $nuevaDireccion['direccion'])) {
        $errores['direccion'] = 'Indique una dirección completa válida (mín. 8 caracteres).';
    }
    if (mb_strlen($nuevaDireccion['ciudad']) < 2 || !preg_match('/\p{L}/u', $nuevaDireccion['ciudad'])) {
        $errores['ciudad'] = 'Indique una ciudad válida.';
    }
    if (mb_strlen($nuevaDireccion['estado']) < 2 || !preg_match('/\p{L}/u', $nuevaDireccion['estado'])) {
        $errores['estado'] = 'Indique un estado válido.';
    }
    if ($nuevaDireccion['codigo_postal'] !== '' && !preg_match('/^\d{4,6}$/', $nuevaDireccion['codigo_postal'])) {
        $errores['codigo_postal'] = 'Código postal de 4 a 6 dígitos.';
    }
}

if ($errores) {
    fallar('Revise los datos del envío.', 422, $errores);
}

$pdo = db();
$pdo->beginTransaction();

try {
    // Bloquea las filas de los productos para evitar vender más del stock
    $ids = array_map('intval', array_keys($items));
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $consulta = $pdo->prepare(
        "SELECT id, nombre, precio, stock FROM productos
          WHERE activo = 1 AND id IN ($marcadores) FOR UPDATE"
    );
    $consulta->execute($ids);
    $productos = [];
    foreach ($consulta->fetchAll() as $p) {
        $productos[(int) $p['id']] = $p;
    }

    $lineas = [];
    $subtotal = 0.0;
    foreach ($items as $id => $cantidad) {
        $p = $productos[(int) $id] ?? null;
        if (!$p) {
            throw new DomainException('Un producto de su carrito ya no está disponible.');
        }
        if ((int) $p['stock'] < $cantidad) {
            throw new DomainException("Solo quedan {$p['stock']} unidades de «{$p['nombre']}».");
        }
        $total = round((float) $p['precio'] * $cantidad, 2);
        $subtotal += $total;
        $lineas[] = [(int) $id, $cantidad, (float) $p['precio'], $total];
    }

    $subtotal = round($subtotal, 2);
    $envio = costo_envio($subtotal);

    if ($nuevaDireccion) {
        $pdo->prepare(
            'INSERT INTO direcciones (cliente_id, alias, direccion, ciudad, estado, codigo_postal)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $clienteId,
            $nuevaDireccion['alias'],
            $nuevaDireccion['direccion'],
            $nuevaDireccion['ciudad'],
            $nuevaDireccion['estado'],
            $nuevaDireccion['codigo_postal'],
        ]);
        $direccionId = (int) $pdo->lastInsertId();
    }

    $pdo->prepare(
        'INSERT INTO pedidos (cliente_id, direccion_id, metodo_pago, subtotal, envio, total, notas)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$clienteId, $direccionId, $metodo, $subtotal, $envio, round($subtotal + $envio, 2), $notas]);
    $pedidoId = (int) $pdo->lastInsertId();

    $detalle = $pdo->prepare(
        'INSERT INTO detalle_pedido (pedido_id, producto_id, cantidad, precio_unitario, subtotal)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stock = $pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id = ?');

    foreach ($lineas as [$productoId, $cantidad, $precio, $total]) {
        $detalle->execute([$pedidoId, $productoId, $cantidad, $precio, $total]);
        $stock->execute([$cantidad, $productoId]);
    }

    $pdo->commit();
} catch (DomainException $error) {
    $pdo->rollBack();
    fallar($error->getMessage(), 409);
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}

carrito_guardar([]);

responder([
    'mensaje'   => "¡Gracias! Su pedido #$pedidoId fue registrado.",
    'pedido_id' => $pedidoId,
    'redirigir' => url('cuenta.php?nuevo=' . $pedidoId),
], 201);
