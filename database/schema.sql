-- Luxelane Database Schema
CREATE DATABASE IF NOT EXISTS luxelane_db;
USE luxelane_db;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(10),
    country VARCHAR(50),
    role ENUM('customer', 'admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    parent_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    discount_price DECIMAL(10,2) DEFAULT NULL,
    sku VARCHAR(100) UNIQUE,
    stock_quantity INT DEFAULT 0,
    category_id INT,
    brand VARCHAR(100),
    color VARCHAR(50),
    size VARCHAR(20),
    material VARCHAR(100),
    weight DECIMAL(8,2),
    dimensions VARCHAR(100),
    status ENUM('active', 'inactive', 'out_of_stock') DEFAULT 'active',
    featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Product images table
CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    alt_text VARCHAR(200),
    is_primary BOOLEAN DEFAULT FALSE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Cart table
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    session_id VARCHAR(255),
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    shipping_address TEXT NOT NULL,
    billing_address TEXT NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    order_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    shipping_cost DECIMAL(10,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order items table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Wishlist table
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
);

-- Insert sample categories
INSERT INTO categories (name, description) VALUES
('Furniture', 'Modern and classic furniture for your home'),
('Clothing', 'Fashionable clothing for men and women'),
('Shoes', 'Comfortable and stylish footwear'),
('Accessories', 'Bags, hats, and other accessories'),
('Electronics', 'Latest electronic gadgets and devices');

-- Insert subcategories
INSERT INTO categories (name, description, parent_id) VALUES
('Living Room', 'Sofas, chairs, tables for living room', 1),
('Bedroom', 'Beds, dressers, nightstands', 1),
('Dining Room', 'Dining tables, chairs, cabinets', 1),
('Men\'s Clothing', 'Shirts, pants, jackets for men', 2),
('Women\'s Clothing', 'Dresses, tops, pants for women', 2),
('Men\'s Shoes', 'Sneakers, dress shoes, boots for men', 3),
('Women\'s Shoes', 'Heels, flats, boots for women', 3),
('Backpacks', 'Travel and everyday backpacks', 4),
('Hats', 'Caps, beanies, sun hats', 4),
('Jewelry', 'Necklaces, rings, earrings', 4);

-- Insert sample admin user
INSERT INTO users (username, email, password, first_name, last_name, role) VALUES
('admin', 'admin@luxelane.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'User', 'admin');

-- Insert sample products
INSERT INTO products (name, description, price, sku, stock_quantity, category_id, brand, status, featured) VALUES
('Modern Sofa Set', 'Comfortable 3-seater sofa with modern design', 899.99, 'SOFA001', 10, 6, 'ModernHome', 'active', TRUE),
('Oak Dining Table', 'Solid oak dining table for 6 people', 599.99, 'TABLE001', 5, 8, 'WoodCraft', 'active', TRUE),
('Men\'s Cotton T-Shirt', '100% cotton comfortable t-shirt', 29.99, 'TSHIRT001', 50, 9, 'StyleCo', 'active', FALSE),
('Women\'s Summer Dress', 'Lightweight summer dress with floral pattern', 79.99, 'DRESS001', 25, 10, 'FashionPlus', 'active', TRUE),
('Men\'s Running Shoes', 'Comfortable running shoes with cushioning', 129.99, 'SHOES001', 30, 11, 'SportMax', 'active', FALSE),
('Women\'s Leather Boots', 'Classic leather boots for all seasons', 159.99, 'BOOTS001', 15, 12, 'LeatherCraft', 'active', TRUE),
('Travel Backpack', 'Durable backpack for travel and daily use', 89.99, 'BACKPACK001', 40, 13, 'TravelGear', 'active', FALSE),
('Baseball Cap', 'Classic baseball cap with adjustable strap', 24.99, 'CAP001', 100, 14, 'CapCo', 'active', FALSE);

-- Insert product images
INSERT INTO product_images (product_id, image_url, alt_text, is_primary) VALUES
(1, 'images/products/sofa1.jpg', 'Modern Sofa Set', TRUE),
(2, 'images/products/table1.jpg', 'Oak Dining Table', TRUE),
(3, 'images/products/tshirt1.jpg', 'Men\'s Cotton T-Shirt', TRUE),
(4, 'images/products/dress1.jpg', 'Women\'s Summer Dress', TRUE),
(5, 'images/products/shoes1.jpg', 'Men\'s Running Shoes', TRUE),
(6, 'images/products/boots1.jpg', 'Women\'s Leather Boots', TRUE),
(7, 'images/products/backpack1.jpg', 'Travel Backpack', TRUE),
(8, 'images/products/cap1.jpg', 'Baseball Cap', TRUE);
