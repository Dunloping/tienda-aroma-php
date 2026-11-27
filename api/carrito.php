<?php
/**
 * API del carrito (se guarda en la sesión).
 *   GET  ?accion=ver
 *   POST ?accion=agregar     producto_id, cantidad
 *   POST ?accion=actualizar  producto_id, cantidad
 *   POST ?accion=eliminar    producto_id
 *   POST ?accion=vaciar
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/api.php';

$accion = accion(['ver', 'agregar', 'actualizar', 'eliminar', 'vaciar']);

if ($accion === 'ver') {
    responder(['carrito' => carrito_resumen()]);
}

exigir_post();

if ($accion === 'vaciar') {
    carrito_guardar([]);
    responder(['mensaje' => 'Carrito vaciado.', 'carrito' => carrito_resumen()]);
}

$productoId = entero('producto_id');
$items = carrito();

if ($accion === 'eliminar') {
    unset($items[$productoId]);
    carrito_guardar($items);
    responder(['mensaje' => 'Producto eliminado del carrito.', 'carrito' => carrito_resumen()]);
}

// agregar / actualizar: validar producto y stock
$consulta = db()->prepare('SELECT id, nombre, stock FROM productos WHERE id = ? AND activo = 1');
$consulta->execute([$productoId]);
$producto = $consulta->fetch();

if (!$producto) {
    fallar('El producto no existe o ya no está disponible.', 404);
}

$cantidad = entero('cantidad', 1);
if ($cantidad < 1) {
    fallar('La cantidad debe ser al menos 1.', 422);
}

$maximo = min((int) $producto['stock'], CANTIDAD_MAXIMA);
if ($maximo < 1) {
    fallar('Producto agotado.', 409);
}

$actual = (int) ($items[$productoId] ?? 0);
$nueva = $accion === 'agregar' ? $actual + $cantidad : $cantidad;

if ($accion === 'agregar' && $actual >= $maximo) {
    fallar("Ya tiene en el carrito el máximo disponible ($maximo) de este producto.", 409);
}

$items[$productoId] = min($nueva, $maximo);
carrito_guardar($items);

$mensaje = $accion === 'agregar'
    ? "«{$producto['nombre']}» se agregó al carrito."
    : 'Cantidad actualizada.';

if ($nueva > $maximo) {
    $mensaje .= " Solo hay $maximo unidades disponibles.";
}

responder(['mensaje' => $mensaje, 'carrito' => carrito_resumen()]);
