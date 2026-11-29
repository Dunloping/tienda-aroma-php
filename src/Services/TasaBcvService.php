<?php
declare(strict_types=1);

namespace Aroma\Services;

/**
 * Servicio OOP que consulta la tasa oficial USD -> BsS desde el BCV
 * con caché local (6 horas) y respaldo seguro.
 */
final class TasaBcvService
{
    private const CACHE_TTL = 21600;
    private string $archivoCache;
    private static ?array $cacheMemoria = null;

    public function __construct(?string $archivoCache = null)
    {
        $this->archivoCache = $archivoCache ?? dirname(__DIR__, 2) . '/cache/tasa_bcv.json';
    }

    public function obtener(): array
    {
        if (self::$cacheMemoria !== null) {
            return self::$cacheMemoria;
        }

        $env = getenv('TASA_BS_USD');
        if ($env !== false && is_numeric($env) && (float) $env > 0) {
            return self::$cacheMemoria = [
                'tasa'        => (float) $env,
                'fuente'      => 'entorno',
                'actualizado' => date('d/m/Y H:i'),
            ];
        }

        $cache = $this->leerCache();
        if ($cache !== null && (time() - (int) ($cache['timestamp'] ?? 0)) < self::CACHE_TTL) {
            return self::$cacheMemoria = [
                'tasa'        => (float) $cache['tasa'],
                'fuente'      => 'BCV (caché)',
                'actualizado' => (string) ($cache['actualizado'] ?? ''),
            ];
        }

        $viva = $this->consultarEnVivo();
        if ($viva !== null) {
            $payload = $this->guardarCache($viva);
            return self::$cacheMemoria = [
                'tasa'        => $viva,
                'fuente'      => 'BCV (en vivo)',
                'actualizado' => $payload['actualizado'],
            ];
        }

        if ($cache !== null) {
            return self::$cacheMemoria = [
                'tasa'        => (float) $cache['tasa'],
                'fuente'      => 'BCV (caché previo)',
                'actualizado' => (string) ($cache['actualizado'] ?? ''),
            ];
        }

        return self::$cacheMemoria = [
            'tasa'        => TASA_BS_USD_RESPALDO,
            'fuente'      => 'BCV (referencial)',
            'actualizado' => '30/11/2026',
        ];
    }

    private function leerCache(): ?array
    {
        if (!is_file($this->archivoCache)) {
            return null;
        }
        $leido = json_decode((string) file_get_contents($this->archivoCache), true);
        if (is_array($leido) && !empty($leido['tasa']) && (float) $leido['tasa'] > 0) {
            return $leido;
        }
        return null;
    }

    private function guardarCache(float $tasa): array
    {
        $dir = dirname($this->archivoCache);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $payload = [
            'tasa'        => $tasa,
            'timestamp'   => time(),
            'actualizado' => date('d/m/Y H:i'),
        ];
        @file_put_contents($this->archivoCache, json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $payload;
    }

    private function consultarEnVivo(): ?float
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

        if (preg_match('/id=["\']dolar["\'].*?<strong>\s*([0-9.,]+)\s*<\/strong>/s', $html, $m)) {
            $limpio = str_replace(['.', ','], ['', '.'], $m[1]);
            $valor = (float) $limpio;
            if ($valor > 1.0) {
                return round($valor, 4);
            }
        }

        return null;
    }
}
