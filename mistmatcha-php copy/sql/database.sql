-- ============================================================
--  MistMatcha Database
--  Run this file in phpMyAdmin or MySQL CLI:
--  mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS mistmatcha_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE mistmatcha_db;

-- ── Users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    fullname      VARCHAR(100)  NOT NULL,
    username      VARCHAR(60)   NOT NULL UNIQUE,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    avatar_url    TEXT          DEFAULT NULL,
    display_name  VARCHAR(100)  DEFAULT NULL,
    birthdate     DATE          DEFAULT NULL,
    status        ENUM('online','away','busy','offline') DEFAULT 'online',
    role          ENUM('user','admin') DEFAULT 'user',
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ── Products ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150)  NOT NULL,
    description TEXT,
    tag         VARCHAR(50)   DEFAULT NULL,   -- BESTSELLER, NEW, etc.
    category    VARCHAR(80)   DEFAULT NULL,   -- Matcha Originals, etc.
    image_url   VARCHAR(255)  DEFAULT '../image/sensu.jpg',
    price_s     DECIMAL(8,2)  NOT NULL,
    price_m     DECIMAL(8,2)  DEFAULT NULL,
    price_l     DECIMAL(8,2)  DEFAULT NULL,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- ── Orders ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT           NOT NULL,
    total       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status      ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Order Items ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS order_items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    order_id    INT           NOT NULL,
    product_id  INT           NOT NULL,
    size        ENUM('S','M','L') DEFAULT 'S',
    quantity    INT           NOT NULL DEFAULT 1,
    unit_price  DECIMAL(8,2)  NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ── Cart (server-side, optional) ─────────────────────────────
CREATE TABLE IF NOT EXISTS cart (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT           NOT NULL,
    product_id  INT           NOT NULL,
    size        ENUM('S','M','L') DEFAULT 'S',
    quantity    INT           NOT NULL DEFAULT 1,
    added_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart (user_id, product_id, size),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ── Favorites ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS favorites (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    product_id  INT NOT NULL,
    added_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fav (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ============================================================
--  SEED DATA
-- ============================================================

-- Default admin  (password: admin123)
INSERT INTO users (fullname, username, email, password_hash, role)
VALUES ('Admin User', 'admin', 'admin@mistmatcha.com',
        '$2y$12$YourHashHere_replace_with_php_password_hash', 'admin')
ON DUPLICATE KEY UPDATE id = id;

-- Products
INSERT INTO products (name, description, tag, category, image_url, price_s, price_m, price_l) VALUES
('Mango Matcha Latte',     'Never thought to mix mango and matcha, but now I am hooked.',                       'BESTSELLER', 'Matcha Originals',    '../image/mango.png',  14.99, 18.22, 21.99),
('Oreo Matcha Latte',      'The power of changing your life is all in your hands.',                             NULL,         'Matcha Originals',    '../image/oreo.png',   14.99, 18.22, 21.99),
('Classic Matcha Latte',   'Smooth ceremonial-grade matcha whisked with creamy steamed oat milk.',              'POPULAR',    'Matcha Originals',    '../image/sensu.jpg',   5.99,  7.99,  9.99),
('Ceremonial Grade Matcha','First-harvest, stone-ground matcha. Umami-rich with a naturally sweet finish.',     'PREMIUM',    'Matcha Originals',    '../image/sensu.jpg',   7.99, 10.99, 13.99),
('Hojicha Roasted Tea',    'Earthy, toasty, low-caffeine roasted green tea. Warm and comforting.',              NULL,         'Matcha Originals',    '../image/sensu.jpg',   5.49,  7.49,  9.49),
('Matcha Mint Fusion',     'Cool peppermint swirled into vibrant ceremonial matcha. Icy & invigorating.',       'REFRESHING', 'Flavored Fusions',    '../image/sensu.jpg',   6.49,  8.49, 10.49),
('Yuzu Matcha',            'Japanese yuzu citrus meets silky matcha for a bright, tangy-sweet experience.',     'SEASONAL',   'Flavored Fusions',    '../image/sensu.jpg',   6.99,  8.99, 11.49),
('Brown Sugar Matcha',     'Rich brown sugar syrup layered beneath velvety matcha and fresh milk foam.',        'FAN FAVE',   'Flavored Fusions',    '../image/sensu.jpg',   6.29,  8.29, 10.29),
('Sensu Yirgacheffe',      'Floral notes with bright citrus acidity and a tea-like body. Light roast.',         'BESTSELLER', 'Classic Coffee Blends','../image/sensu.jpg', 14.99, 18.22, 21.99),
('Colombian Supremo',      'Rich caramel and balanced acidity. Medium roast.',                                  NULL,         'Classic Coffee Blends','../image/sensu.jpg', 12.99, 16.23, 19.99),
('Dark Roast Espresso',    'Bold chocolate notes with a smooth finish. Dark roast.',                            'NEW',        'Classic Coffee Blends','../image/sensu.jpg', 12.99, 16.23, 19.99);
