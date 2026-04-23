-- Create database
CREATE DATABASE IF NOT EXISTS stock_db;
USE stock_db;

-- Create products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_code VARCHAR(50) UNIQUE NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    category VARCHAR(100),
    unit VARCHAR(20) DEFAULT 'pcs',
    current_stock INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create stock_in table
CREATE TABLE IF NOT EXISTS stock_in (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2),
    total_amount DECIMAL(10,2),
    supplier VARCHAR(255),
    invoice_no VARCHAR(100),
    remarks TEXT,
    transaction_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_date (transaction_date)
);

-- Create stock_out table
CREATE TABLE IF NOT EXISTS stock_out (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2),
    total_amount DECIMAL(10,2),
    customer_name VARCHAR(255),
    invoice_no VARCHAR(100),
    remarks TEXT,
    transaction_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_date (transaction_date)
);

-- Insert sample data
INSERT INTO products (product_code, product_name, category, unit, current_stock) VALUES
('P001', 'Laptop Dell XPS', 'Electronics', 'pcs', 50),
('P002', 'Wireless Mouse', 'Electronics', 'pcs', 200),
('P003', 'Keyboard Mechanical', 'Electronics', 'pcs', 150),
('P004', 'Monitor 24 inch', 'Electronics', 'pcs', 75),
('P005', 'USB Cable 2m', 'Accessories', 'pcs', 500);

-- Insert sample stock in
INSERT INTO stock_in (product_id, quantity, unit_price, total_amount, supplier, invoice_no, transaction_date) VALUES
(1, 20, 850.00, 17000.00, 'Tech Distributors', 'INV-2024-001', CURDATE()),
(2, 100, 15.00, 1500.00, 'Accessories Ltd', 'INV-2024-002', CURDATE());

-- Insert sample stock out
INSERT INTO stock_out (product_id, quantity, unit_price, total_amount, customer_name, invoice_no, transaction_date) VALUES
(1, 5, 900.00, 4500.00, 'ABC Company', 'SALE-2024-001', CURDATE()),
(2, 25, 20.00, 500.00, 'XYZ Retail', 'SALE-2024-002', CURDATE());

-- Update current stock based on initial transactions
UPDATE products SET current_stock = 50 WHERE id = 1;
UPDATE products SET current_stock = 200 WHERE id = 2;