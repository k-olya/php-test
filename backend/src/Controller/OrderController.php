<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\OrderService;
use App\Repository\ShopRepository;

class OrderController
{
    private OrderService $orderService;
    private ShopRepository $shopRepository;

    public function __construct(OrderService $orderService, ShopRepository $shopRepository)
    {
        $this->orderService = $orderService;
        $this->shopRepository = $shopRepository;
    }

    public function create(int $shopId, array $data): array
    {
        if (!$this->shopRepository->exists($shopId)) {
            throw new \InvalidArgumentException('Shop not found');
        }

        $number = $data['number'] ?? '';
        $total = (float)($data['total'] ?? 0);
        $customerName = $data['customerName'] ?? '';

        return $this->orderService->createOrder($shopId, $number, $total, $customerName);
    }
}
