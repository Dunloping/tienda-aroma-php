<?php
/**
 * Delega la obtención de la tasa oficial BCV al servicio OOP Aroma\Services\TasaBcvService.
 */
declare(strict_types=1);

function tasa_bcv(): array
{
    static $servicio = null;
    if ($servicio === null) {
        $servicio = new Aroma\Services\TasaBcvService();
    }
    return $servicio->obtener();
}
