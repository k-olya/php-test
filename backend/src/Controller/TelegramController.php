<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\TelegramService;
use App\Repository\ShopRepository;

class TelegramController
{
    private TelegramService $telegramService;
    private ShopRepository $shopRepository;

    public function __construct(TelegramService $telegramService, ShopRepository $shopRepository)
    {
        $this->telegramService = $telegramService;
        $this->shopRepository = $shopRepository;
    }

    public function connect(int $shopId, array $data): array
    {
        if (!$this->shopRepository->exists($shopId)) {
            throw new \InvalidArgumentException('Shop not found');
        }

        $botToken = $data['botToken'] ?? '';
        $chatId = $data['chatId'] ?? '';
        $enabled = $data['enabled'] ?? true;

        $integration = $this->telegramService->connect($shopId, $botToken, $chatId, (bool)$enabled);

        return [
            'success' => true,
            'integration' => [
                'id' => $integration['id'],
                'shopId' => $integration['shop_id'],
                'botToken' => $integration['bot_token'],
                'chatId' => $integration['chat_id'],
                'enabled' => (bool)$integration['enabled'],
                'createdAt' => $integration['created_at'],
                'updatedAt' => $integration['updated_at'],
            ],
        ];
    }

    public function status(int $shopId): array
    {
        if (!$this->shopRepository->exists($shopId)) {
            throw new \InvalidArgumentException('Shop not found');
        }

        return $this->telegramService->getStatus($shopId);
    }
}
