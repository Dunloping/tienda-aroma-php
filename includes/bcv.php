<?php
/**
 * Obtiene la tasa oficial USD -> BsS desde https://www.bcv.org.ve/
 * con caché en archivo (6 horas) y respaldo seguro si no hay conexión.
 */
declare(strict_types=1);

function tasa_bcv(): array
{
    static $resultado = null;
    if ($resultado !== null) {
        return $resultado;
    }

    // Permite fijar tasa manual por variable de entorno
    $env = getenv('TASA_BS_USD');
    if ($env !== false && is_numeric($env) && (float) $env > 0) {
        return $resultado = [
            'tasa'        => (float) $env,
            'fuente'      => 'entorno',
            'actualizado' => date('d/m/Y H:i'),
        ];
    }

    $archivoCache = __DIR__ . '/../cache/tasa_bcv.json';
    $ttl = 21600; // 6 horas
    $cache = null;

    if (is_file($archivoCache)) {
        $leido = json_decode((string) file_get_contents($archivoCache), true);
        if (is_array($leido) && !empty($leido['tasa']) && (float) $leido['tasa'] > 0) {
            $cache = $leido;
            if (time() - (int) ($leido['timestamp'] ?? 0) < $ttl) {
                return $resultado = [
                    'tasa'        => (float) $leido['tasa'],
                    'fuente'      => 'BCV (caché)',
                    'actualizado' => (string) ($leido['actualizado'] ?? ''),
                ];
            }
        }
    }

    $tasaViva = consultar_bcv_en_vivo();
    if ($tasaViva !== null) {
        $dirCache = dirname($archivoCache);
        if (!is_dir($dirCache)) {
            @mkdir($dirCache, 0775, true);
        }
        $payload = [
            'tasa'        => $tasaViva,
            'timestamp'   => time(),
            'actualizado' => date('d/m/Y H:i'),
        ];
        @file_put_contents($archivoCache, json_encode($payload, JSON_UNESCAPED_UNICODE));

        return $resultado = [
            'tasa'        => $tasaViva,
            'fuente'      => 'BCV (en vivo)',
            'actualizado' => $payload['actualizado'],
        ];
    }

    if ($cache !== null) {
        return $resultado = [
            'tasa'        => (float) $cache['tasa'],
            'fuente'      => 'BCV (caché previo)',
            'actualizado' => (string) ($cache['actualizado'] ?? ''),
        ];
    }

    return $resultado = [
        'tasa'        => TASA_BS_USD_RESPALDO,
        'fuente'      => 'BCV (referencial)',
        'actualizado' => '30/11/2026',
    ];
}

function consultar_bcv_en_vivo(): ?float
{
    if (!function_exists('curl_init')) {
        return null;
    }

    $ch = curl_init('https://www.bcv.org.ve/');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 4,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; AromaCodigo/1.0)',
    ]);
    $html = curl_exec($ch);
    $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!is_string($html) || $html === '' || $codigo >= 400) {
        return null;
    }

    if (preg_match('/id=["\']dolar["\'].*?<strong>\s*([0-9.,]+)\s*<\/strong>/s', $html, $coincidencia)) {
        $limpio = str_replace('.', '', $coincidencia[1]);
        $limpio = str_replace(',', '.', $limpio);
        $valor = (float) $limpio;
        if ($valor > 1.0) {
            return round($valor, 4);
        }
    }

    return null;
}
