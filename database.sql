CREATE DATABASE IF NOT EXISTS techshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE techshop;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name_pt VARCHAR(100) NOT NULL,
    name_fr VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') DEFAULT 'customer',
    reset_token VARCHAR(100) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    image_url VARCHAR(300) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending','paid','shipped','delivered','cancelled') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

INSERT IGNORE INTO categories (name_pt, name_fr, slug) VALUES
('Smartphones','Smartphones','smartphones'),
('Computadores','Ordinateurs','computadores'),
('Auscultadores','Écouteurs','auscultadores'),
('Televisões','Télévisions','televisoes'),
('Acessórios','Accessoires','acessorios');

-- Imagens do picsum.photos — funcionam sempre, sem bloqueios
INSERT IGNORE INTO products (category_id, name, description, price, stock, image_url) VALUES
(1,'Samsung Galaxy S24','Smartphone topo de gama com câmara de 200MP',799.99,15,'https://picsum.photos/seed/samsung/400/300'),
(1,'iPhone 15 Pro','O iPhone mais avançado com chip A17 Pro',1199.99,8,'https://picsum.photos/seed/iphone/400/300'),
(2,'MacBook Air M3','Laptop ultra-leve com 18h de autonomia',1299.99,5,'https://picsum.photos/seed/macbook/400/300'),
(2,'Dell XPS 15','Laptop profissional com ecrã OLED 4K',1099.99,7,'https://picsum.photos/seed/dell/400/300'),
(3,'Sony WH-1000XM5','Auscultadores com cancelamento de ruído',349.99,20,'https://picsum.photos/seed/sony/400/300'),
(3,'AirPods Pro 2','Auscultadores sem fio com audio adaptativo',279.99,18,'https://picsum.photos/seed/airpods/400/300'),
(4,'LG OLED C3 55"','TV OLED 4K com 120Hz para gaming',899.99,4,'https://picsum.photos/seed/lgtv/400/300'),
(5,'Carregador MagSafe 15W','Carregamento rápido sem fios para iPhone',49.99,50,'https://picsum.photos/seed/magsafe/400/300');
