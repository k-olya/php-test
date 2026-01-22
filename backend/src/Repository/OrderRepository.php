<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

class OrderRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function findByShopId(int $shopId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE shop_id = ? ORDER BY created_at DESC');
        $stmt->execute([$shopId]);
        return $stmt->fetchAll();
    }

    public function findByShopIdAndNumber(int $shopId, string $number): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE shop_id = ? AND number = ?');
        $stmt->execute([$shopId, $number]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * @return array{order: array, created: bool}
     */
    public function createOrFind(int $shopId, string $number, float $total, string $customerName): array
    {
        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO orders (shop_id, number, total, customer_name, created_at) 
             VALUES (?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$shopId, $number, $total, $customerName]);

        if ($stmt->rowCount() > 0) {
            $id = (int)$this->db->lastInsertId();
            return ['order' => $this->findById($id), 'created' => true];
        }

        return ['order' => $this->findByShopIdAndNumber($shopId, $number), 'created' => false];
    }
}
