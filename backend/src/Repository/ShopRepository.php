<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

class ShopRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM shops WHERE id = ?');
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function findAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM shops');
        return $stmt->fetchAll();
    }

    public function exists(int $id): bool
    {
        return $this->findById($id) !== null;
    }
}
