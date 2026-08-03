-- ============================================
-- CRM Pro - Database Schema
-- Run this in phpMyAdmin or MySQL CLI
-- ============================================

CREATE DATABASE IF NOT EXISTS crm_pro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE crm_pro;

-- ============================================
-- USERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- CUSTOMERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150),
    phone VARCHAR(20),
    company VARCHAR(150),
    status ENUM('lead', 'active', 'inactive') DEFAULT 'lead',
    assigned_to INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================
-- TASKS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    status ENUM('pending', 'in_progress', 'done') DEFAULT 'pending',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    assigned_to INT,
    customer_id INT,
    due_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);

-- ============================================
-- NOTES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- INVOICES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(20) NOT NULL UNIQUE,
    customer_id INT NOT NULL,
    created_by INT NOT NULL,
    items JSON NOT NULL,
    subtotal DECIMAL(10,2) DEFAULT 0.00,
    tax DECIMAL(5,2) DEFAULT 18.00,
    total DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('draft', 'sent', 'paid') DEFAULT 'draft',
    due_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- SEED DATA
-- ============================================

-- Default Admin: admin@crmPro.com / admin123
INSERT INTO users (name, email, password, role) VALUES
('Super Admin', 'admin@crmpro.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('John Doe', 'john@crmpro.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Jane Smith', 'jane@crmpro.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');
-- NOTE: Default password for all users = "password"

INSERT INTO customers (name, email, phone, company, status, assigned_to) VALUES
('Alice Cooper', 'alice@techcorp.com', '+1-555-0101', 'TechCorp Ltd', 'active', 2),
('Bob Martin', 'bob@designhub.com', '+1-555-0102', 'DesignHub Inc', 'lead', 2),
('Carol White', 'carol@financeplus.com', '+1-555-0103', 'FinancePlus', 'active', 3),
('David Lee', 'david@startupx.com', '+1-555-0104', 'StartupX', 'inactive', 3),
('Eva Green', 'eva@mediaco.com', '+1-555-0105', 'MediaCo', 'lead', 2);

INSERT INTO tasks (title, description, status, priority, assigned_to, customer_id, due_date) VALUES
('Follow up call', 'Call Alice about Q3 proposal', 'pending', 'high', 2, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY)),
('Send proposal', 'Prepare and send pricing proposal to Bob', 'in_progress', 'medium', 2, 2, DATE_ADD(CURDATE(), INTERVAL 7 DAY)),
('Contract review', 'Review and sign Carol contract', 'done', 'high', 3, 3, CURDATE()),
('Demo scheduled', 'Product demo for David', 'pending', 'low', 3, 4, DATE_ADD(CURDATE(), INTERVAL 5 DAY)),
('Onboarding call', 'Welcome call with Eva', 'pending', 'medium', 2, 5, DATE_ADD(CURDATE(), INTERVAL 2 DAY));

INSERT INTO notes (customer_id, user_id, content) VALUES
(1, 2, 'Interested in enterprise plan. Follow up next week.'),
(2, 2, 'Needs custom design package. Price sensitive.'),
(3, 3, 'Contract signed. Kick-off meeting scheduled.');
