<?php
declare(strict_types=1);

namespace Aroma\Models;

use PDO;

/**
 * Repositorio OOP para la entidad Cliente.
 */
final class ClienteRepositorio
{
    public function __construct(private PDO $pdo) {}

    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, nombre, email, password_hash, rol FROM clientes WHERE email = ?');
        $stmt->execute([$email]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, nombre, apellido, email, telefono, creado_en FROM clientes WHERE id = ?');
        $stmt->execute([$id]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function existeEmail(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM clientes WHERE email = ?');
        $stmt->execute([$email]);
        return (bool) $stmt->fetchColumn();
    }

    public function registrar(string $nombre, string $apellido, string $email, string $password, string $telefono): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO clientes (nombre, apellido, email, password_hash, telefono)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $nombre,
            $apellido,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $telefono,
        ]);
        return (int) $this->pdo->lastInsertId();
    }
}
