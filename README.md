# Posiflora Telegram Integration MVP

MVP интеграции с Telegram для магазинов Posiflora. Позволяет подключить Telegram-бота и получать уведомления о новых заказах.

## Структура проекта

```
├── backend/           # PHP Backend (Symfony-style)
│   ├── src/
│   │   ├── Client/    # TelegramClient
│   │   ├── Controller/
│   │   ├── Repository/
│   │   └── Service/
│   └── tests/
├── frontend/          # React + TypeScript Frontend
│   └── src/
│       └── pages/
├── database/          # SQL схема и seed данные
└── docker-compose.yml
```

## Запуск проекта

### 1. Запуск Backend (Docker)

```bash
# Создайте .env
cp .env.example .env

# Запуск всех сервисов (backend + MySQL)
docker-compose up -d
```

Backend будет доступен по адресу: `http://localhost:8080`

### 2. Запуск Frontend

```bash
cd frontend

# Установка зависимостей
npm install

# Запуск dev-сервера
npm run dev
```

Frontend будет доступен по адресу: `http://localhost:3000`

Страница интеграции: `http://localhost:3000/shops/1/growth/telegram`

## Seed данные

Тестовые данные автоматически создаются при первом запуске MySQL контейнера:

- **1 магазин**: "Цветочный магазин Posiflora" (id=1)
- **10 тестовых заказов**: с номерами A-1001 до A-1010

Seed данные находятся в файле `database/init.sql`.

Для пересоздания базы данных:
```bash
docker-compose down -v  # Удалить volumes
docker-compose up -d    # Создать заново
```

## Запуск тестов

```bash
cd backend

# Установка зависимостей (PHPUnit)
composer install

# Запуск тестов
composer test
# или
./vendor/bin/phpunit
```

### Покрытие тестами

1. **testOrderCreationWithEnabledIntegrationSendsTelegramAndLogsSent** - при создании заказа с включённой интеграцией вызывается TelegramClient и пишется лог SENT
2. **testIdempotencyPreventsDoubleNotification** - повторная отправка не создаёт дублей telegram_send_log и не шлёт сообщение повторно
3. **testTelegramFailureStillCreatesOrderAndLogsFailed** - при ошибке TelegramClient пишется лог FAILED, а заказ всё равно создаётся

## API Endpoints

### POST /shops/{shopId}/telegram/connect
Подключение/обновление Telegram-интеграции.

```json
{
  "botToken": "123456:ABC-DEF...",
  "chatId": "987654321",
  "enabled": true
}
```

### GET /shops/{shopId}/telegram/status
Получение статуса интеграции.

Ответ:
```json
{
  "configured": true,
  "enabled": true,
  "chatId": "*****4321",
  "lastSentAt": "2024-01-01 12:00:00",
  "sentCount": 5,
  "failedCount": 0
}
```

### POST /shops/{shopId}/orders
Создание заказа (эмуляция).

```json
{
  "number": "A-1005",
  "total": 2490,
  "customerName": "Анна"
}
```

Ответ:
```json
{
  "order": { ... },
  "telegramStatus": "sent" // sent | failed | skipped
}
```

## Telegram-отправка

Для отправки сообщений:

1. Создайте бота через [@BotFather](https://t.me/botfather) в Telegram
2. Скопируйте токен бота (формат: `123456789:ABCdefGHIjklMNOpqrsTUVwxyz`)
3. Напишите любое сообщение вашему боту
4. Получите Chat ID:
   - Откройте `https://api.telegram.org/bot<TOKEN>/getUpdates`
   - Найдите значение `"chat":{"id":...}`
5. Введите токен и Chat ID на странице интеграции
6. Создайте тестовый заказ через API:

```bash
curl -X POST http://localhost:8080/shops/1/orders \
  -H "Content-Type: application/json" \
  -d '{"number": "TEST-001", "total": 1500, "customerName": "Тест"}'
```

## Допущения и упрощения

1. **Отсутствие авторизации** - API не требует аутентификации. Предполагается наличие IAM сервера.

2. **Простой роутинг** - используется простой роутер на регулярных выражениях вместо полноценного фреймворка.

3. **Нет миграций** - схема базы данных создаётся через init.sql

4. **Синхронная отправка** - Telegram-сообщения отправляются синхронно. В production следует использовать очереди (RabbitMQ).

5. **Базовая валидация** - минимальная валидация входных данных. В production добавить Symfony Validator.

6. **Нет rate limiting** - предполагается, что rate limiting будет сконфигурирован на стороне веб-сервера.

7. **Хранение токенов** - токены хранятся в открытом виде. В production их следует шифровать.

8. **Идемпотентность для заказов** - в условии написано про идемпотентность отправок, но поскольку создание нового orderId происходит в том же методе, что и отправка, в тестовых условиях сложно достичь ситуации, когда происходит две отправки с одинаковыми (orderId, shopId). Поэтому реализована идемпотентность заказов по (number, shopId).

9. **Отсутствие повторной отправки** - в production в случае возникновения ошибки, которая, вероятно, не повторится (например, когда моргнула сеть), следует запланировать повторную отправку.

## Переменные окружения

```env
# MySQL
MYSQL_ROOT_PASSWORD=root
MYSQL_DATABASE=posiflora
MYSQL_USER=posiflora
MYSQL_PASSWORD=posiflora123
MYSQL_PORT=3306

# Backend
BACKEND_PORT=8080

# Frontend
FRONTEND_PORT=3000
VITE_API_URL=http://localhost:8080
```
