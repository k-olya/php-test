<?php

declare(strict_types=1);

namespace Tests;

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Repository/OrderRepository.php';
require_once __DIR__ . '/../src/Repository/TelegramIntegrationRepository.php';
require_once __DIR__ . '/../src/Repository/TelegramSendLogRepository.php';
require_once __DIR__ . '/../src/Client/TelegramClient.php';
require_once __DIR__ . '/../src/Service/TelegramService.php';
require_once __DIR__ . '/../src/Service/OrderService.php';

use PHPUnit\Framework\TestCase;
use App\Repository\OrderRepository;
use App\Repository\TelegramIntegrationRepository;
use App\Repository\TelegramSendLogRepository;
use App\Client\TelegramClient;
use App\Service\TelegramService;
use App\Service\OrderService;

class OrderServiceTest extends TestCase
{
    private $orderRepository;
    private $integrationRepository;
    private $sendLogRepository;
    private $telegramClient;
    private $telegramService;
    private $orderService;

    protected function setUp(): void
    {
        $this->orderRepository = $this->createMock(OrderRepository::class);
        $this->integrationRepository = $this->createMock(TelegramIntegrationRepository::class);
        $this->sendLogRepository = $this->createMock(TelegramSendLogRepository::class);
        $this->telegramClient = $this->createMock(TelegramClient::class);

        $this->telegramService = new TelegramService(
            $this->integrationRepository,
            $this->sendLogRepository,
            $this->telegramClient
        );

        $this->orderService = new OrderService(
            $this->orderRepository,
            $this->telegramService
        );
    }

    /**
     * Test 1: When creating order with enabled integration, TelegramClient is called and log is SENT
     */
    public function testOrderCreationWithEnabledIntegrationSendsTelegramAndLogsSent(): void
    {
        $shopId = 1;
        $orderId = 100;
        $orderNumber = 'A-1001';
        $total = 1500.00;
        $customerName = 'Test Customer';

        $createdOrder = [
            'id' => $orderId,
            'shop_id' => $shopId,
            'number' => $orderNumber,
            'total' => $total,
            'customer_name' => $customerName,
            'created_at' => '2024-01-01 12:00:00',
        ];

        $integration = [
            'id' => 1,
            'shop_id' => $shopId,
            'bot_token' => 'test_token',
            'chat_id' => '123456789',
            'enabled' => 1,
        ];

        // Order repository creates order
        $this->orderRepository
            ->expects($this->once())
            ->method('create')
            ->with($shopId, $orderNumber, $total, $customerName)
            ->willReturn($createdOrder);

        // No existing log entry (idempotency check)
        $this->sendLogRepository
            ->expects($this->once())
            ->method('exists')
            ->with($shopId, $orderId)
            ->willReturn(false);

        // Integration is enabled
        $this->integrationRepository
            ->expects($this->once())
            ->method('findByShopId')
            ->with($shopId)
            ->willReturn($integration);

        // Telegram client is called
        $this->telegramClient
            ->expects($this->once())
            ->method('sendMessage')
            ->with(
                'test_token',
                '123456789',
                $this->stringContains($orderNumber)
            )
            ->willReturn(true);

        // Log entry is created with SENT status
        $this->sendLogRepository
            ->expects($this->once())
            ->method('create')
            ->with(
                $shopId,
                $orderId,
                $this->stringContains($orderNumber),
                'SENT',
                null
            );

        $result = $this->orderService->createOrder($shopId, $orderNumber, $total, $customerName);

        $this->assertEquals($createdOrder, $result['order']);
        $this->assertEquals('sent', $result['telegramStatus']);
    }

    /**
     * Test 2: Idempotency - duplicate order notification does not send again
     */
    public function testIdempotencyPreventsDoubleNotification(): void
    {
        $shopId = 1;
        $orderId = 100;
        $orderNumber = 'A-1002';
        $total = 2000.00;
        $customerName = 'Test Customer 2';

        $createdOrder = [
            'id' => $orderId,
            'shop_id' => $shopId,
            'number' => $orderNumber,
            'total' => $total,
            'customer_name' => $customerName,
            'created_at' => '2024-01-01 12:00:00',
        ];

        // Order repository creates order
        $this->orderRepository
            ->expects($this->once())
            ->method('create')
            ->with($shopId, $orderNumber, $total, $customerName)
            ->willReturn($createdOrder);

        // Log entry already exists (idempotency)
        $this->sendLogRepository
            ->expects($this->once())
            ->method('exists')
            ->with($shopId, $orderId)
            ->willReturn(true);

        // Telegram client should NOT be called
        $this->telegramClient
            ->expects($this->never())
            ->method('sendMessage');

        // No new log entry should be created
        $this->sendLogRepository
            ->expects($this->never())
            ->method('create');

        $result = $this->orderService->createOrder($shopId, $orderNumber, $total, $customerName);

        $this->assertEquals($createdOrder, $result['order']);
        $this->assertEquals('skipped', $result['telegramStatus']);
    }

    /**
     * Test 3: When TelegramClient fails, order is still created and log shows FAILED
     */
    public function testTelegramFailureStillCreatesOrderAndLogsFailed(): void
    {
        $shopId = 1;
        $orderId = 100;
        $orderNumber = 'A-1003';
        $total = 3000.00;
        $customerName = 'Test Customer 3';

        $createdOrder = [
            'id' => $orderId,
            'shop_id' => $shopId,
            'number' => $orderNumber,
            'total' => $total,
            'customer_name' => $customerName,
            'created_at' => '2024-01-01 12:00:00',
        ];

        $integration = [
            'id' => 1,
            'shop_id' => $shopId,
            'bot_token' => 'test_token',
            'chat_id' => '123456789',
            'enabled' => 1,
        ];

        // Order repository creates order
        $this->orderRepository
            ->expects($this->once())
            ->method('create')
            ->with($shopId, $orderNumber, $total, $customerName)
            ->willReturn($createdOrder);

        // No existing log entry
        $this->sendLogRepository
            ->expects($this->once())
            ->method('exists')
            ->with($shopId, $orderId)
            ->willReturn(false);

        // Integration is enabled
        $this->integrationRepository
            ->expects($this->once())
            ->method('findByShopId')
            ->with($shopId)
            ->willReturn($integration);

        // Telegram client throws exception
        $errorMessage = 'Telegram API error: Bad Request';
        $this->telegramClient
            ->expects($this->once())
            ->method('sendMessage')
            ->willThrowException(new \RuntimeException($errorMessage));

        // Log entry is created with FAILED status
        $this->sendLogRepository
            ->expects($this->once())
            ->method('create')
            ->with(
                $shopId,
                $orderId,
                $this->stringContains($orderNumber),
                'FAILED',
                $errorMessage
            );

        $result = $this->orderService->createOrder($shopId, $orderNumber, $total, $customerName);

        // Order is still created successfully
        $this->assertEquals($createdOrder, $result['order']);
        // Status shows failed
        $this->assertEquals('failed', $result['telegramStatus']);
    }
}
