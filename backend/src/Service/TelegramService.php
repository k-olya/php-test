<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\TelegramIntegrationRepository;
use App\Repository\TelegramSendLogRepository;
use App\Client\TelegramClient;

class TelegramService
{
    private TelegramIntegrationRepository $integrationRepository;
    private TelegramSendLogRepository $sendLogRepository;
    private TelegramClient $telegramClient;

    public function __construct(
        TelegramIntegrationRepository $integrationRepository,
        TelegramSendLogRepository $sendLogRepository,
        TelegramClient $telegramClient
    ) {
        $this->integrationRepository = $integrationRepository;
        $this->sendLogRepository = $sendLogRepository;
        $this->telegramClient = $telegramClient;
    }

    public function connect(int $shopId, string $botToken, string $chatId, bool $enabled): array
    {
        if (empty(trim($botToken))) {
            throw new \InvalidArgumentException('Bot token is required');
        }

        if (empty(trim($chatId))) {
            throw new \InvalidArgumentException('Chat ID is required');
        }

        return $this->integrationRepository->upsert($shopId, $botToken, $chatId, $enabled);
    }

    public function getStatus(int $shopId): array
    {
        $integration = $this->integrationRepository->findByShopId($shopId);

        if (!$integration) {
            return [
                'configured' => false,
                'enabled' => false,
                'chatId' => null,
                'lastSentAt' => null,
                'sentCount' => 0,
                'failedCount' => 0,
            ];
        }

        $chatId = $integration['chat_id'];
        $maskedChatId = strlen($chatId) > 4 
            ? str_repeat('*', strlen($chatId) - 4) . substr($chatId, -4)
            : $chatId;

        return [
            'configured' => true,
            'enabled' => (bool)$integration['enabled'],
            'chatId' => $maskedChatId,
            'lastSentAt' => $this->sendLogRepository->getLastSentAt($shopId),
            'sentCount' => $this->sendLogRepository->getSentCountLast7Days($shopId),
            'failedCount' => $this->sendLogRepository->getFailedCountLast7Days($shopId),
        ];
    }

    public function sendOrderNotification(int $shopId, int $orderId, string $orderNumber, float $total, string $customerName): string
    {
        $integration = $this->integrationRepository->findByShopId($shopId);

        if (!$integration || !$integration['enabled']) {
            return 'skipped';
        }

        $message = sprintf(
            "Новый заказ %s на сумму %.2f ₽, клиент %s",
            $orderNumber,
            $total,
            $customerName
        );

        // Atomic insert with default FAILED status - prevents race conditions
        $result = $this->sendLogRepository->createOrFind($shopId, $orderId, $message);

        if (!$result['created']) {
            return 'skipped';
        }

        try {
            $this->telegramClient->sendMessage(
                $integration['bot_token'],
                $integration['chat_id'],
                $message
            );

            $this->sendLogRepository->updateStatus($shopId, $orderId, 'SENT');
            return 'sent';
        } catch (\Exception $e) {
            $this->sendLogRepository->updateStatus($shopId, $orderId, 'FAILED', $e->getMessage());
            return 'failed';
        }
    }

    public function isEnabled(int $shopId): bool
    {
        return $this->integrationRepository->isEnabled($shopId);
    }
}
