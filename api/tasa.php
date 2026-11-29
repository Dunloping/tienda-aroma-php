<?php
/**
 * API pública de tasa de cambio oficial BCV.
 *   GET ?accion=actual
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/api.php';

accion(['actual']);
$info = tasa_bcv();

responder([
    'tasa'        => $info['tasa'],
    'fuente'      => $info['fuente'],
    'actualizado' => $info['actualizado'],
    'formato_bs'  => bs(1),
    'referencia'  => 'https://www.bcv.org.ve/',
]);
