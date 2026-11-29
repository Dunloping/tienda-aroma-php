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

$repoClientes = new Aroma\Models\ClienteRepositorio(db());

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

    $validador = (new Aroma\Core\Validador())->email('email', $email);
    if ($password === '') {
        $validador->agregarError('password', 'Ingrese su contraseña.');
    }
    if ($validador->tieneErrores()) {
        fallar('Revise los datos del formulario.', 422, $validador->errores());
    }

    $cliente = $repoClientes->buscarPorEmail($email);

    if (!$cliente || !password_verify($password, $cliente['password_hash'])) {
        fallar('Correo o contraseña incorrectos.', 422);
    }

    iniciar_sesion_cliente($cliente);

    responder([
        'mensaje'   => '¡Bienvenido de nuevo, ' . $cliente['nombre'] . '!',
        'redirigir' => destino_seguro(campo('volver', 40), $cliente),
        'csrf'      => csrf_token(),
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

$validador = (new Aroma\Core\Validador())
    ->soloLetras('nombre', $datos['nombre'], 2, 60, 'nombre')
    ->soloLetras('apellido', $datos['apellido'], 2, 60, 'apellido')
    ->email('email', $datos['email'])
    ->telefonoOpcional('telefono', $datos['telefono'])
    ->contrasenaFuerte('password', $password);

if ($password !== $password2) {
    $validador->agregarError('password2', 'Las contraseñas no coinciden.');
}

if (!isset($validador->errores()['email']) && $repoClientes->existeEmail($datos['email'])) {
    $validador->agregarError('email', 'Ya existe una cuenta con este correo.');
}

if ($validador->tieneErrores()) {
    fallar('Revise los datos del formulario.', 422, $validador->errores());
}

$nuevoId = $repoClientes->registrar(
    $datos['nombre'],
    $datos['apellido'],
    $datos['email'],
    $password,
    $datos['telefono']
);

$cliente = [
    'id'     => $nuevoId,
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
