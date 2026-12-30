-- NestDecor Database
-- Run this in phpMyAdmin

CREATE DATABASE IF NOT EXISTS nestdecor;
USE nestdecor;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category VARCHAR(100),
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    gateway VARCHAR(10) NOT NULL,
    ref VARCHAR(100) NOT NULL UNIQUE,     -- eSewa transaction_uuid or Khalti pidx
    amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'initiated',
    txn_id VARCHAR(100) DEFAULT NULL,     -- transaction code from the gateway
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);
-- Default admin (plain text password)
INSERT INTO admins (username, password) VALUES ('admin', 'admin123');

-- Sample products (prices in Rs.)
INSERT INTO products (name, description, price, category, image) VALUES
('Mirror',       'Homemade Wooden Walnut Mirror',      5000, 'Decoration',     'mirror.jpg'),
('Elegant Sofa',       'A comfortable sofa perfect for living rooms.',      60900, 'Sofa Set',     'Elegant Modern Velvet Sofa .jpg'),
('Wooden Coffee Table','Handcrafted wooden table with natural finish.',      39000, 'Chairs and Tables','coffee table.jpg'),
('Accent Chair',       'Modern accent chair with plush cushioning.',         15900, 'Chairs and Tables','accent char.jpg'),
('Pendant Light',      'Minimalist pendant light for cozy ambiance.',         8900.00, 'Decoration',  'flower pendant lights.jpg'),
('Jar Organizer',      'Wooden jar organizer for a modern kitchen.',         5000, 'Kitchenware',  'kitchenset.jpg'),
('Ceramic Dinnerware Set', 'LeRatio Ceramic Dinnerware Sets for 6,Poreclain Plates and Bowls Sets, Handmade', 10000, 'Kitchenware',  'ceramic dinnerware.jpg'),
('Work Desk',          'Spacious desk for your home office.',                35000, 'Work Desk',    'work desk.jpg'),
('Ceramic Vase',       'Handmade ceramic vase for elegant home styling.',     6000, 'Decoration',   'ceramic vase.jpg'),
('Ottoman Stool',      'Round upholstered stool, great as extra seating.',  15000, 'Chairs and Tables','ottoman stool.jpg'),
('Dining Table Set',   'Complete dining set with 4 chairs.',                90000, 'Kitchenware','dinning table.jpg');
