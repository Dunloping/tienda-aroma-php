<?php
/**
 * Base para los endpoints AJAX: todas las respuestas son JSON.
 *   Éxito: { "ok": true,  ...datos }
 *   Error: { "ok": false, "mensaje": "...", "errores": { campo: "..." } }
 */
declare(strict_types=1);

require_once __DIR__ . '/funciones.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

set_exception_handler(function (Throwable $error): void {
    error_log('[tienda] ' . $error->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'mensaje' => 'Ocurrió un error en el servidor. Intente de nuevo.',
    ], JSON_UNESCAPED_UNICODE);
});

function responder(array $datos = [], int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode(['ok' => true] + $datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function fallar(string $mensaje, int $codigo = 400, array $errores = []): never
{
    http_response_code($codigo);
    $respuesta = ['ok' => false, 'mensaje' => $mensaje];
    if ($errores) {
        $respuesta['errores'] = $errores;
    }
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Acción solicitada (?accion=...) validada contra una lista blanca. */
function accion(array $permitidas): string
{
    $accion = (string) ($_REQUEST['accion'] ?? '');
    if (!in_array($accion, $permitidas, true)) {
        fallar('Acción no válida.', 404);
    }
    return $accion;
}

/** Las acciones que modifican datos deben ser POST con token CSRF. */
function exigir_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        fallar('Método no permitido.', 405);
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? null);
    if (!csrf_valido($token)) {
        fallar('La sesión expiró. Recargue la página.', 419);
    }
}

function exigir_sesion(): array
{
    $usuario = usuario_actual();
    if ($usuario === null) {
        fallar('Debe iniciar sesión.', 401);
    }
    return $usuario;
}

function exigir_admin(): array
{
    $usuario = exigir_sesion();
    if ($usuario['rol'] !== 'admin') {
        fallar('Acceso restringido a administradores.', 403);
    }
    return $usuario;
}

/** Lee un texto del POST, recortado y con longitud máxima. */
function campo(string $nombre, int $maximo = 255): string
{
    $valor = trim((string) ($_POST[$nombre] ?? ''));
    return mb_substr($valor, 0, $maximo);
}

function entero(string $nombre, int $porDefecto = 0): int
{
    $valor = filter_var($_REQUEST[$nombre] ?? null, FILTER_VALIDATE_INT);
    return $valor === false || $valor === null ? $porDefecto : $valor;
}
