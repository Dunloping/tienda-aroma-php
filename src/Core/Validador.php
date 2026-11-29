<?php
declare(strict_types=1);

namespace Aroma\Core;

/**
 * Validador orientado a objetos para formularios y payloads de API.
 */
final class Validador
{
    private array $errores = [];

    public function agregarError(string $campo, string $mensaje): self
    {
        $this->errores[$campo] = $mensaje;
        return $this;
    }

    public function soloLetras(string $campo, string $valor, int $min = 2, int $max = 60, string $etiqueta = ''): self
    {
        $nombre = $etiqueta ?: $campo;
        if (!preg_match('/^[\p{L}\s\'-]{' . $min . ',' . $max . '}$/u', $valor)) {
            $this->errores[$campo] = "El campo $nombre debe tener entre $min y $max letras.";
        }
        return $this;
    }

    public function longitud(string $campo, string $valor, int $min, int $max, string $mensaje): self
    {
        $len = mb_strlen($valor);
        if ($len < $min || $len > $max) {
            $this->errores[$campo] = $mensaje;
        }
        return $this;
    }

    public function email(string $campo, string $valor): self
    {
        if (!filter_var($valor, FILTER_VALIDATE_EMAIL)) {
            $this->errores[$campo] = 'Ingrese un correo electrónico válido.';
        }
        return $this;
    }

    public function telefonoOpcional(string $campo, string $valor): self
    {
        if ($valor !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $valor)) {
            $this->errores[$campo] = 'Teléfono no válido. Ej.: 0414-1234567';
        }
        return $this;
    }

    public function contrasenaFuerte(string $campo, string $valor): self
    {
        if (strlen($valor) < 8 || !preg_match('/[A-Za-z]/', $valor) || !preg_match('/\d/', $valor)) {
            $this->errores[$campo] = 'Mínimo 8 caracteres, con letras y números.';
        }
        return $this;
    }

    public function rangoDecimal(string $campo, mixed $valor, float $min, float $max, string $mensaje): ?float
    {
        $num = filter_var($valor, FILTER_VALIDATE_FLOAT);
        if ($num === false || $num < $min || $num > $max) {
            $this->errores[$campo] = $mensaje;
            return null;
        }
        return (float) $num;
    }

    public function rangoEntero(string $campo, mixed $valor, int $min, int $max, string $mensaje): ?int
    {
        $num = filter_var($valor, FILTER_VALIDATE_INT);
        if ($num === false || $num < $min || $num > $max) {
            $this->errores[$campo] = $mensaje;
            return null;
        }
        return (int) $num;
    }

    public function tieneErrores(): bool
    {
        return !empty($this->errores);
    }

    public function errores(): array
    {
        return $this->errores;
    }
}
