<?php
/**
 * Autocargador PSR-4 simple para las clases del espacio de nombres Aroma\.
 */
declare(strict_types=1);

spl_autoload_register(function (string $clase): void {
    $prefijo = 'Aroma\\';
    if (!str_starts_with($clase, $prefijo)) {
        return;
    }
    $relativa = str_replace('\\', '/', substr($clase, strlen($prefijo)));
    $archivo = __DIR__ . '/' . $relativa . '.php';
    if (is_file($archivo)) {
        require_once $archivo;
    }
});
