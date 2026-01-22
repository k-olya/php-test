<?php

declare(strict_types=1);

require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Repository/ShopRepository.php';
require_once __DIR__ . '/src/Repository/TelegramIntegrationRepository.php';
require_once __DIR__ . '/src/Repository/OrderRepository.php';
require_once __DIR__ . '/src/Repository/TelegramSendLogRepository.php';
require_once __DIR__ . '/src/Client/TelegramClient.php';
require_once __DIR__ . '/src/Service/TelegramService.php';
require_once __DIR__ . '/src/Service/OrderService.php';
require_once __DIR__ . '/src/Controller/TelegramController.php';
require_once __DIR__ . '/src/Controller/OrderController.php';

use App\Database;
use App\Repository\ShopRepository;
use App\Repository\TelegramIntegrationRepository;
use App\Repository\OrderRepository;
use App\Repository\TelegramSendLogRepository;
use App\Client\TelegramClient;
use App\Service\TelegramService;
use App\Service\OrderService;
use App\Controller\TelegramController;
use App\Controller\OrderController;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$db = Database::getInstance();

$shopRepository = new ShopRepository($db);
$telegramIntegrationRepository = new TelegramIntegrationRepository($db);
$orderRepository = new OrderRepository($db);
$telegramSendLogRepository = new TelegramSendLogRepository($db);
$telegramClient = new TelegramClient();

$telegramService = new TelegramService(
    $telegramIntegrationRepository,
    $telegramSendLogRepository,
    $telegramClient
);

$orderService = new OrderService(
    $orderRepository,
    $telegramService
);

$telegramController = new TelegramController($telegramService, $shopRepository);
$orderController = new OrderController($orderService, $shopRepository);

$uri = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];

$uri = strtok($uri, '?');
$uri = rtrim($uri, '/');

try {
    // POST /shops/{shopId}/telegram/connect
    if (preg_match('#^/shops/(\d+)/telegram/connect$#', $uri, $matches) && $method === 'POST') {
        $shopId = (int)$matches[1];
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        echo json_encode($telegramController->connect($shopId, $input));
        exit;
    }

    // GET /shops/{shopId}/telegram/status
    if (preg_match('#^/shops/(\d+)/telegram/status$#', $uri, $matches) && $method === 'GET') {
        $shopId = (int)$matches[1];
        echo json_encode($telegramController->status($shopId));
        exit;
    }

    // POST /shops/{shopId}/orders
    if (preg_match('#^/shops/(\d+)/orders$#', $uri, $matches) && $method === 'POST') {
        $shopId = (int)$matches[1];
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        echo json_encode($orderController->create($shopId, $input));
        exit;
    }

    // GET /shops - list all shops (helper endpoint)
    if ($uri === '/shops' && $method === 'GET') {
        echo json_encode($shopRepository->findAll());
        exit;
    }

    // Health check
    if ($uri === '/health' && $method === 'GET') {
        echo json_encode(['status' => 'ok']);
        exit;
    }

    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error', 'message' => $e->getMessage()]);
}
