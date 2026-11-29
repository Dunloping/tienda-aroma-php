<?php
declare(strict_types=1);

namespace Aroma\Core;

/**
 * Utilidad OOP para emitir respuestas HTTP JSON uniformes.
 */
final class RespuestaJson
{
    public static function ok(array $datos = [], int $codigo = 200): never
    {
        http_response_code($codigo);
        echo json_encode(['ok' => true] + $datos, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function error(string $mensaje, int $codigo = 400, array $errores = []): never
    {
        http_response_code($codigo);
        $cuerpo = ['ok' => false, 'mensaje' => $mensaje];
        if ($errores) {
            $cuerpo['errores'] = $errores;
        }
        echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
