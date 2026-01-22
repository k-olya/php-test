<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

class TelegramSendLogRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByShopAndOrder(int $shopId, int $orderId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM telegram_send_log WHERE shop_id = ? AND order_id = ?'
        );
        $stmt->execute([$shopId, $orderId]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Atomically creates a FAILED log entry or returns existing one.
     * @return array{log: array, created: bool}
     */
    public function createOrFind(int $shopId, int $orderId, string $message): array
    {
        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO telegram_send_log (shop_id, order_id, message, status, sent_at) 
             VALUES (?, ?, ?, "FAILED", NOW())'
        );
        $stmt->execute([$shopId, $orderId, $message]);

        $created = $stmt->rowCount() > 0;
        return ['log' => $this->findByShopAndOrder($shopId, $orderId), 'created' => $created];
    }

    public function updateStatus(int $shopId, int $orderId, string $status, ?string $error = null): void
    {
        $stmt = $this->db->prepare(
            'UPDATE telegram_send_log SET status = ?, error = ? WHERE shop_id = ? AND order_id = ?'
        );
        $stmt->execute([$status, $error, $shopId, $orderId]);
    }

    public function getLastSentAt(int $shopId): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT sent_at FROM telegram_send_log 
             WHERE shop_id = ? AND status = "SENT" 
             ORDER BY sent_at DESC LIMIT 1'
        );
        $stmt->execute([$shopId]);
        $result = $stmt->fetch();
        return $result ? $result['sent_at'] : null;
    }

    public function getSentCountLast7Days(int $shopId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) as count FROM telegram_send_log 
             WHERE shop_id = ? AND status = "SENT" AND sent_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'
        );
        $stmt->execute([$shopId]);
        $result = $stmt->fetch();
        return (int)$result['count'];
    }

    public function getFailedCountLast7Days(int $shopId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) as count FROM telegram_send_log 
             WHERE shop_id = ? AND status = "FAILED" AND sent_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'
        );
        $stmt->execute([$shopId]);
        $result = $stmt->fetch();
        return (int)$result['count'];
    }
}
