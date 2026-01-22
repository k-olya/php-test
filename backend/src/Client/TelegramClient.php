<?php

declare(strict_types=1);

namespace App\Client;

class TelegramClient
{
    private const API_URL = 'https://api.telegram.org/bot';

    public function sendMessage(string $botToken, string $chatId, string $text): bool
    {
        $url = self::API_URL . $botToken . '/sendMessage';

        $data = [
            'chat_id' => $chatId,
            'text' => $text,
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            throw new \RuntimeException('Failed to send Telegram message: ' . ($response ?: 'No response'));
        }

        $result = json_decode($response, true);
        if (!isset($result['ok']) || !$result['ok']) {
            throw new \RuntimeException('Telegram API error: ' . ($result['description'] ?? 'Unknown error'));
        }

        return true;
    }
}
