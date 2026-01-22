<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

class TelegramIntegrationRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByShopId(int $shopId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM telegram_integrations WHERE shop_id = ?');
        $stmt->execute([$shopId]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function upsert(int $shopId, string $botToken, string $chatId, bool $enabled): array
    {
        $existing = $this->findByShopId($shopId);

        if ($existing) {
            $stmt = $this->db->prepare(
                'UPDATE telegram_integrations 
                 SET bot_token = ?, chat_id = ?, enabled = ?, updated_at = NOW() 
                 WHERE shop_id = ?'
            );
            $stmt->execute([$botToken, $chatId, $enabled ? 1 : 0, $shopId]);
        } else {
            $stmt = $this->db->prepare(
                'INSERT INTO telegram_integrations (shop_id, bot_token, chat_id, enabled, created_at, updated_at) 
                 VALUES (?, ?, ?, ?, NOW(), NOW())'
            );
            $stmt->execute([$shopId, $botToken, $chatId, $enabled ? 1 : 0]);
        }

        return $this->findByShopId($shopId);
    }

    public function isEnabled(int $shopId): bool
    {
        $integration = $this->findByShopId($shopId);
        return $integration && (bool)$integration['enabled'];
    }
}
