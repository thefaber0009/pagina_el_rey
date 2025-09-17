-- Database schema for Buñuelos Ordering System
-- Compatible with MySQL/MariaDB for WAMP server

-- Create database (run this first in phpMyAdmin)
-- CREATE DATABASE IF NOT EXISTS bunuelos_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE bunuelos_db;

-- Menu items table
CREATE TABLE IF NOT EXISTS menu_items (
    id VARCHAR(50) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price INT NOT NULL COMMENT 'Price in Colombian pesos (COP)',
    category ENUM('traditional', 'special') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id VARCHAR(50) PRIMARY KEY,
    order_code VARCHAR(20) UNIQUE NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    turn_number VARCHAR(10) NOT NULL,
    order_type ENUM('physical', 'delivery') NOT NULL,
    status ENUM('pending', 'preparing', 'ready', 'delivered') NOT NULL DEFAULT 'pending',
    queue_type ENUM('tradicionales', 'especiales', 'mixtos') NOT NULL,
    total INT NOT NULL COMMENT 'Total in Colombian pesos (COP)',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    delivery_data JSON NULL COMMENT 'Delivery information for delivery orders',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Order items table (many-to-many relationship between orders and menu items)
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(50) NOT NULL,
    menu_item_id VARCHAR(50) NOT NULL,
    quantity INT NOT NULL,
    price INT NOT NULL COMMENT 'Price at time of order in COP',
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id),
    INDEX idx_order_id (order_id),
    INDEX idx_menu_item_id (menu_item_id),
    UNIQUE KEY unique_order_item (order_id, menu_item_id)
);

-- Insert menu items data
INSERT INTO menu_items (id, name, description, price, category) VALUES
('bunuelo-clasico', 'Buñuelo Clásico', 'Buñuelo tradicional con miel, receta original de la abuela', 1500, 'traditional'),
('bunuelo-azucar', 'Buñuelo con Azúcar', 'Buñuelo espolvoreado con azúcar refinada', 2000, 'traditional'),
('bunuelo-queso', 'Buñuelo de Queso Mozarella', 'Buñuelo relleno de queso mozarella derretido', 2500, 'traditional'),
('bunuelo-hawaiano', 'Buñuelo Hawaiano', 'Buñuelo relleno de piña y queso, una combinación tropical', 3000, 'special'),
('bunuelo-ranchero', 'Buñuelo Ranchero', 'Buñuelo relleno de salchicha y queso, sabor tradicional', 3000, 'special'),
('bunuelo-mermelada', 'Buñuelo de Mermelada', 'Buñuelo relleno de mermelada de frutas', 2000, 'special'),
('bunuelo-bocadillo', 'Buñuelo de Bocadillo', 'Buñuelo relleno de bocadillo de guayaba', 2000, 'special'),
('bunuelo-arequipe', 'Buñuelo de Arequipe', 'Buñuelo relleno de arequipe casero', 2000, 'special')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    price = VALUES(price),
    category = VALUES(category);

-- Admin users table for authentication
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE
);

-- Insert default admin user (password configured separately for security)
INSERT INTO admin_users (username, password_hash, full_name, email) VALUES 
('admin', '$2y$10$QB38M/UKHR82NG8X5wUWFeg6Qm0TZSmR20mTDVZqlg7Ks2Y523u0i', 'Administrador Principal', 'admin@bunuelos.com')
ON DUPLICATE KEY UPDATE 
    password_hash = VALUES(password_hash),
    full_name = VALUES(full_name),
    email = VALUES(email);

-- Printer settings table for thermal printer configuration
CREATE TABLE IF NOT EXISTS printer_settings (
    id INT PRIMARY KEY DEFAULT 1,
    config_data JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_single_config CHECK (id = 1)
);

-- Create indexes for better performance
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_order_type ON orders(order_type);
CREATE INDEX idx_orders_queue_type ON orders(queue_type);
CREATE INDEX idx_orders_date ON orders(order_date);
CREATE INDEX idx_admin_username ON admin_users(username);
CREATE INDEX idx_admin_active ON admin_users(is_active);