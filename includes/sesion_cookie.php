<?php
/**
 * Manejador de sesiones en cookie firmada (HMAC-SHA256) para entornos
 * serverless sin disco persistente (como Vercel).
 */
declare(strict_types=1);

class SesionCookieHandler implements SessionHandlerInterface
{
    private const COOKIE = 'AROMA_DATA';
    private string $secreto;

    public function __construct(string $secreto)
    {
        $this->secreto = $secreto;
    }

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function destroy(string $id): bool
    {
        setcookie(self::COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        return true;
    }
    public function gc(int $max_lifetime): int|false { return 0; }

    public function read(string $id): string|false
    {
        $raw = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($raw) || !str_contains($raw, '.')) {
            return '';
        }
        [$payload, $firma] = explode('.', $raw, 2);
        $esperada = hash_hmac('sha256', $payload, $this->secreto);
        if (!hash_equals($esperada, $firma)) {
            return '';
        }
        $decodificado = base64_decode(strtr($payload, '-_', '+/'), true);
        return $decodificado === false ? '' : $decodificado;
    }

    public function write(string $id, string $data): bool
    {
        if (headers_sent()) {
            return true;
        }
        $payload = rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
        $firma = hash_hmac('sha256', $payload, $this->secreto);
        setcookie(self::COOKIE, $payload . '.' . $firma, [
            'expires'  => time() + 86400 * 7,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        return true;
    }
}
