-- Database schema for Posiflora Telegram Integration MVP

CREATE TABLE IF NOT EXISTS shops (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS telegram_integrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_id INT NOT NULL,
    bot_token TEXT NOT NULL,
    chat_id TEXT NOT NULL,
    enabled BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_shop (shop_id),
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_id INT NOT NULL,
    number VARCHAR(100) NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    customer_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_shop_number (shop_id, number),
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS telegram_send_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_id INT NOT NULL,
    order_id INT NOT NULL,
    message TEXT NOT NULL,
    status ENUM('SENT', 'FAILED') NOT NULL,
    error TEXT,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_shop_order (shop_id, order_id),
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Seed data: 1 shop
INSERT INTO shops (id, name) VALUES (1, 'Цветочный магазин Posiflora');

-- Seed data: 10 test orders
INSERT INTO orders (shop_id, number, total, customer_name, created_at) VALUES
(1, 'A-1001', 1500.00, 'Иван Петров', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1, 'A-1002', 2300.00, 'Мария Сидорова', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 'A-1003', 890.00, 'Алексей Козлов', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 'A-1004', 3200.00, 'Елена Новикова', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 'A-1005', 1750.00, 'Дмитрий Волков', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'A-1006', 4100.00, 'Анна Морозова', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'A-1007', 2650.00, 'Сергей Лебедев', DATE_SUB(NOW(), INTERVAL 12 HOUR)),
(1, 'A-1008', 980.00, 'Ольга Соколова', DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(1, 'A-1009', 5500.00, 'Николай Федоров', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(1, 'A-1010', 1200.00, 'Татьяна Белова', DATE_SUB(NOW(), INTERVAL 1 HOUR));
