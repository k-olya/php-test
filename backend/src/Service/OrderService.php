<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\OrderRepository;

class OrderService
{
    private OrderRepository $orderRepository;
    private TelegramService $telegramService;

    public function __construct(OrderRepository $orderRepository, TelegramService $telegramService)
    {
        $this->orderRepository = $orderRepository;
        $this->telegramService = $telegramService;
    }

    public function createOrder(int $shopId, string $number, float $total, string $customerName): array
    {
        if (empty(trim($number))) {
            throw new \InvalidArgumentException('Order number is required');
        }

        if ($total <= 0) {
            throw new \InvalidArgumentException('Order total must be positive');
        }

        if (empty(trim($customerName))) {
            throw new \InvalidArgumentException('Customer name is required');
        }

        // Atomic create-or-find to prevent race conditions
        $result = $this->orderRepository->createOrFind($shopId, $number, $total, $customerName);
        $order = $result['order'];

        // Always try to send Telegram notification - sendOrderNotification has its own idempotency
        $telegramStatus = $this->telegramService->sendOrderNotification(
            $shopId,
            (int)$order['id'],
            $number,
            $total,
            $customerName
        );

        return [
            'order' => $order,
            'telegramStatus' => $telegramStatus,
        ];
    }
}
