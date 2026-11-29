<?php
declare(strict_types=1);

namespace Aroma\Models;

use PDO;

/**
 * Repositorio OOP para la entidad Producto (consultas y CRUD).
 */
final class ProductoRepositorio
{
    public function __construct(private PDO $pdo) {}

    public function destacados(int $limite = 8): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.nombre, p.slug, p.precio, p.stock, p.imagen, p.presentacion, p.destacado,
                    m.nombre AS marca
               FROM productos p
               JOIN marcas m ON m.id = p.marca_id
              WHERE p.activo = 1 AND p.destacado = 1
              ORDER BY p.id
              LIMIT ?'
        );
        $stmt->bindValue(1, $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function buscarPorSlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.nombre AS categoria, c.slug AS categoria_slug, m.nombre AS marca, m.pais
               FROM productos p
               JOIN categorias c ON c.id = p.categoria_id
               JOIN marcas m     ON m.id = p.marca_id
              WHERE p.slug = ? AND p.activo = 1'
        );
        $stmt->execute([$slug]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function relacionados(int $categoriaId, int $excluirId, int $limite = 4): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.nombre, p.slug, p.precio, p.stock, p.imagen, p.presentacion, p.destacado,
                    m.nombre AS marca
               FROM productos p
               JOIN marcas m ON m.id = p.marca_id
              WHERE p.activo = 1 AND p.categoria_id = ? AND p.id <> ?
              ORDER BY p.destacado DESC, RAND()
              LIMIT ?'
        );
        $stmt->bindValue(1, $categoriaId, PDO::PARAM_INT);
        $stmt->bindValue(2, $excluirId, PDO::PARAM_INT);
        $stmt->bindValue(3, $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function existeCategoria(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM categorias WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function existeMarca(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM marcas WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }
}
