<?php

declare(strict_types=1);

namespace App\Repository;

use App\Support\Text;
use PDO;

/** Единственное место в приложении, где пишется SQL. Все значения — через placeholders. */
final readonly class ProductRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Список с поиском по названию/артикулу ($q) и фильтром по наличию ($stock: 'in' | 'out' | '').
     */
    public function all(string $q = '', string $stock = ''): array
    {
        $sql = 'SELECT id, sku, name, price, stock FROM products';
        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = "(LOWER(name) LIKE :q1 ESCAPE '!' OR LOWER(sku) LIKE :q2 ESCAPE '!')";
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Text::lower($q)) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        if ($stock === 'in') {
            $where[] = 'stock > 0';
        } elseif ($stock === 'out') {
            $where[] = 'stock = 0';
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY name, id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, sku, name, price, stock FROM products WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @param array{sku: string, name: string, price: string, stock: int} $data */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (sku, name, price, stock)
             VALUES (:sku, :name, :price, :stock)'
        );
        $stmt->execute([
            'sku' => $data['sku'],
            'name' => $data['name'],
            'price' => $data['price'],
            'stock' => $data['stock'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array{sku: string, name: string, price: string, stock: int} $data */
    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products SET sku = :sku, name = :name, price = :price, stock = :stock
             WHERE id = :id'
        );
        $stmt->execute([
            'sku' => $data['sku'],
            'name' => $data['name'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /** Проверка уникальности артикула (при изменении — кроме самой записи). */
    public function skuExists(string $sku, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM products WHERE sku = :sku';
        $params = ['sku' => $sku];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }
}
