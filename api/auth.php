<?php
/**
 * API de autenticación.
 *   POST ?accion=login     email, password
 *   POST ?accion=registro  nombre, apellido, email, telefono, password, password2
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/api.php';

$accion = accion(['login', 'registro']);
exigir_post();

/** Solo se permite volver a páginas propias de la tienda (evita redirecciones abiertas). */
function destino_seguro(string $volver, array $cliente): string
{
    $permitidas = ['index.php', 'catalogo.php', 'carrito.php', 'checkout.php', 'cuenta.php'];
    if (in_array($volver, $permitidas, true)) {
        return url($volver);
    }
    return url($cliente['rol'] === 'admin' ? 'admin/index.php' : 'cuenta.php');
}

if ($accion === 'login') {
    $email = mb_strtolower(campo('email', 120));
    $password = (string) ($_POST['password'] ?? '');

    $errores = [];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'Ingrese un correo válido.';
    }
    if ($password === '') {
        $errores['password'] = 'Ingrese su contraseña.';
    }
    if ($errores) {
        fallar('Revise los datos del formulario.', 422, $errores);
    }

    $consulta = db()->prepare('SELECT id, nombre, email, password_hash, rol FROM clientes WHERE email = ?');
    $consulta->execute([$email]);
    $cliente = $consulta->fetch();

    if (!$cliente || !password_verify($password, $cliente['password_hash'])) {
        fallar('Correo o contraseña incorrectos.', 422);
    }

    iniciar_sesion_cliente($cliente);

    responder([
        'mensaje'  => '¡Bienvenido de nuevo, ' . $cliente['nombre'] . '!',
        'redirigir' => destino_seguro(campo('volver', 40), $cliente),
        'csrf'     => csrf_token(),
    ]);
}

// ---------- registro ----------
$datos = [
    'nombre'   => campo('nombre', 60),
    'apellido' => campo('apellido', 60),
    'email'    => mb_strtolower(campo('email', 120)),
    'telefono' => campo('telefono', 30),
];
$password = (string) ($_POST['password'] ?? '');
$password2 = (string) ($_POST['password2'] ?? '');

$errores = [];
if (!preg_match('/^[\p{L}\s\'-]{2,60}$/u', $datos['nombre'])) {
    $errores['nombre'] = 'El nombre debe tener al menos 2 letras y sin números.';
}
if (!preg_match('/^[\p{L}\s\'-]{2,60}$/u', $datos['apellido'])) {
    $errores['apellido'] = 'El apellido debe tener al menos 2 letras y sin números.';
}
if (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
    $errores['email'] = 'Ingrese un correo válido.';
}
if ($datos['telefono'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $datos['telefono'])) {
    $errores['telefono'] = 'Teléfono no válido. Ej.: 0414-1234567';
}
if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    $errores['password'] = 'Mínimo 8 caracteres, con letras y números.';
}
if ($password !== $password2) {
    $errores['password2'] = 'Las contraseñas no coinciden.';
}

if (!isset($errores['email'])) {
    $existe = db()->prepare('SELECT 1 FROM clientes WHERE email = ?');
    $existe->execute([$datos['email']]);
    if ($existe->fetchColumn()) {
        $errores['email'] = 'Ya existe una cuenta con este correo.';
    }
}

if ($errores) {
    fallar('Revise los datos del formulario.', 422, $errores);
}

$insertar = db()->prepare(
    'INSERT INTO clientes (nombre, apellido, email, password_hash, telefono)
     VALUES (?, ?, ?, ?, ?)'
);
$insertar->execute([
    $datos['nombre'],
    $datos['apellido'],
    $datos['email'],
    password_hash($password, PASSWORD_DEFAULT),
    $datos['telefono'],
]);

$cliente = [
    'id'     => (int) db()->lastInsertId(),
    'nombre' => $datos['nombre'],
    'email'  => $datos['email'],
    'rol'    => 'cliente',
];
iniciar_sesion_cliente($cliente);

responder([
    'mensaje'   => '¡Cuenta creada! Bienvenido, ' . $datos['nombre'] . '.',
    'redirigir' => destino_seguro(campo('volver', 40), $cliente),
    'csrf'      => csrf_token(),
], 201);
