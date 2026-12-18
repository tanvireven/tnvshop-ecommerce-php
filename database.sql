-- ==========================================================
-- TNVShop - E-Commerce Management System
-- Database Schema & Sample Data
-- ==========================================================

CREATE DATABASE IF NOT EXISTS tnvshop_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE tnvshop_db;

-- ----------------------------------------------------------
-- 1. Users Table (Customers & Admins)
-- ----------------------------------------------------------
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 2. Categories Table
-- ----------------------------------------------------------
CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 3. Products Table
-- ----------------------------------------------------------
CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT 'default-product.png',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 4. Cart Items Table (Database-backed Cart)
-- ----------------------------------------------------------
CREATE TABLE cart_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_product (user_id, product_id),
    CONSTRAINT fk_cart_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_cart_product
        FOREIGN KEY (product_id) REFERENCES products(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 5. Orders Table
-- ----------------------------------------------------------
CREATE TABLE orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    total_amount DECIMAL(10, 2) NOT NULL,
    shipping_name VARCHAR(100) NOT NULL,
    shipping_phone VARCHAR(20) NOT NULL,
    shipping_address TEXT NOT NULL,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery',
    status ENUM('Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- 6. Order Items Table
-- ----------------------------------------------------------
CREATE TABLE order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product
        FOREIGN KEY (product_id) REFERENCES products(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ==========================================================
-- Sample Seed Data
-- ==========================================================

-- Default Users (Password for both accounts is: password)
-- Generated using PHP password_hash('password', PASSWORD_BCRYPT)
INSERT INTO users (name, email, password, phone, address, role, status) VALUES
('System Admin', 'admin@tnvshop.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01700000000', 'PSTU Campus, Dumki, Patuakhali', 'admin', 'active'),
('Rahim Uddin', 'customer@tnvshop.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01800000000', 'House 12, Road 4, Barishal', 'customer', 'active');

-- Sample Categories
INSERT INTO categories (name, slug, description) VALUES
('Electronics', 'electronics', 'Smartphones, headphones, and computer accessories.'),
('Fashion', 'fashion', 'Everyday clothing, footwear, and lifestyle wear.'),
('Books & Stationery', 'books-stationery', 'Academic books, notebooks, and office supplies.'),
('Home & Living', 'home-living', 'Practical essentials for home and desk setups.');

-- Sample Products
INSERT INTO products (category_id, name, slug, description, price, stock, image, status) VALUES
(1, 'Wireless Bluetooth Headphones', 'wireless-bluetooth-headphones', 'Over-ear wireless headphones with 30-hour battery life and clear bass.', 2450.00, 25, 'default-product.png', 'active'),
(1, 'Mechanical Gaming Keyboard', 'mechanical-gaming-keyboard', 'Compact tactile mechanical keyboard with durable keycaps and USB-C.', 3200.00, 15, 'default-product.png', 'active'),
(2, 'Classic Cotton Polo Shirt', 'classic-cotton-polo-shirt', 'Breathable 100% cotton polo shirt suitable for casual and office wear.', 850.00, 40, 'default-product.png', 'active'),
(3, 'Clean Code: Software Craftsmanship', 'clean-code-software-craftsmanship', 'Essential guide to writing readable, maintainable, and scalable software.', 650.00, 30, 'default-product.png', 'active'),
(4, 'LED Desk Study Lamp', 'led-desk-study-lamp', 'Adjustable eye-care LED desk lamp with three brightness levels.', 1150.00, 20, 'default-product.png', 'active');