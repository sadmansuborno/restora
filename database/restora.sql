-- Restora database: 8 tables + sample data.
-- Import it in phpMyAdmin (http://localhost/phpmyadmin -> Import).
-- All sample accounts have the password: 123456

-- Start fresh each time it is imported
DROP DATABASE IF EXISTS restora;

CREATE DATABASE restora CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE restora;

-- 1. users (role = customer, manager or admin)
CREATE TABLE users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    phone         VARCHAR(20)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('customer', 'manager', 'admin') NOT NULL DEFAULT 'customer',
    is_blocked    TINYINT(1)   NOT NULL DEFAULT 0,    -- 1 = admin blocked this user (FR-17)
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. restaurants (owner_id = the manager, pending until approved, FR-16)
CREATE TABLE restaurants (
    restaurant_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id      INT NOT NULL,
    name          VARCHAR(100) NOT NULL,
    area          VARCHAR(50)  NOT NULL,              -- e.g. Dhanmondi, Gulshan
    address       VARCHAR(255) NOT NULL,
    cuisine       VARCHAR(50)  NOT NULL,
    opening_time  TIME NOT NULL,
    closing_time  TIME NOT NULL,
    status        ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (owner_id) REFERENCES users(user_id)
);

-- 3. restaurant_tables (tables inside each restaurant)
CREATE TABLE restaurant_tables (
    table_id      INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    table_number  INT NOT NULL,
    capacity      INT NOT NULL,                       -- how many people can sit
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id)
);

-- 4. menu_items
CREATE TABLE menu_items (
    item_id       INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    name          VARCHAR(100) NOT NULL,
    category      VARCHAR(50)  NOT NULL,              -- e.g. Starter, Main, Drinks
    price         DECIMAL(8,2) NOT NULL,              -- price in BDT (Taka)
    is_available  TINYINT(1)   NOT NULL DEFAULT 1,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id)
);

-- 5. bookings (UNIQUE rule stops double booking, NFR-5)
CREATE TABLE bookings (
    booking_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    table_id     INT NOT NULL,
    booking_date DATE NOT NULL,
    time_slot    VARCHAR(20) NOT NULL,                -- e.g. "7:00 PM - 8:00 PM"
    party_size   INT NOT NULL,
    status       ENUM('pending', 'confirmed', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (user_id)  REFERENCES users(user_id),
    FOREIGN KEY (table_id) REFERENCES restaurant_tables(table_id),
    UNIQUE (table_id, booking_date, time_slot)
);

-- 6. orders (booking_id is NULL for takeaway)
CREATE TABLE orders (
    order_id      INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    restaurant_id INT NOT NULL,
    booking_id    INT NULL,
    order_type    ENUM('preorder', 'takeaway') NOT NULL,
    total_amount  DECIMAL(10,2) NOT NULL DEFAULT 0,
    status        ENUM('pending', 'preparing', 'ready', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)       REFERENCES users(user_id),
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id),
    FOREIGN KEY (booking_id)    REFERENCES bookings(booking_id)
);

-- 7. order_items (unit_price = price at the time of ordering)
CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,
    item_id       INT NOT NULL,
    quantity      INT NOT NULL,
    unit_price    DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (item_id)  REFERENCES menu_items(item_id)
);

-- 8. payments
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT NOT NULL,
    method     ENUM('cash', 'bkash') NOT NULL,
    amount     DECIMAL(10,2) NOT NULL,
    status     ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
    paid_at    DATETIME NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
);


-- ===== Sample data =====

-- Users (password hash of "123456")
INSERT INTO users (name, email, phone, password_hash, role, is_blocked) VALUES
('Rahim Ahmed',    'customer@restora.com', '01711000001', '$2y$10$cpcNjksGuLbjhsfZqGae5.7Ea/0dEVQzHn8gxSKR6GdIi/IJoXhhy', 'customer', 0),
('Karim Hossain',  'manager@restora.com',  '01711000002', '$2y$10$cpcNjksGuLbjhsfZqGae5.7Ea/0dEVQzHn8gxSKR6GdIi/IJoXhhy', 'manager',  0),
('Admin Restora',  'admin@restora.com',    '01711000003', '$2y$10$cpcNjksGuLbjhsfZqGae5.7Ea/0dEVQzHn8gxSKR6GdIi/IJoXhhy', 'admin',    0),
('Nusrat Jahan',   'nusrat@restora.com',   '01711000004', '$2y$10$cpcNjksGuLbjhsfZqGae5.7Ea/0dEVQzHn8gxSKR6GdIi/IJoXhhy', 'manager',  0),
('Blocked User',   'blocked@restora.com',  '01711000005', '$2y$10$cpcNjksGuLbjhsfZqGae5.7Ea/0dEVQzHn8gxSKR6GdIi/IJoXhhy', 'customer', 1);

-- Restaurants (owner 2 = Karim, owner 4 = Nusrat)
INSERT INTO restaurants (owner_id, name, area, address, cuisine, opening_time, closing_time, status) VALUES
(2, 'Kacchi Bhai',      'Dhanmondi', 'Road 27, Dhanmondi, Dhaka',     'Bangladeshi', '11:00:00', '23:00:00', 'approved'),
(2, 'Spice Garden',     'Gulshan',   'Gulshan Avenue, Dhaka',          'Indian',      '12:00:00', '23:00:00', 'approved'),
(4, 'Takeout Burgers',  'Banani',    'Road 11, Banani, Dhaka',         'Fast Food',   '10:00:00', '22:00:00', 'approved'),
(4, 'Sushi Tokyo',      'Uttara',    'Sector 7, Uttara, Dhaka',        'Japanese',    '13:00:00', '22:30:00', 'pending');

-- Tables for each restaurant
INSERT INTO restaurant_tables (restaurant_id, table_number, capacity) VALUES
(1, 1, 2), (1, 2, 4), (1, 3, 6),
(2, 1, 2), (2, 2, 4),
(3, 1, 4), (3, 2, 4),
(4, 1, 2);

-- Menu items
INSERT INTO menu_items (restaurant_id, name, category, price) VALUES
(1, 'Mutton Kacchi',   'Main',    450.00),
(1, 'Chicken Roast',   'Main',    220.00),
(1, 'Borhani',         'Drinks',   80.00),
(2, 'Butter Chicken',  'Main',    520.00),
(2, 'Garlic Naan',     'Bread',    90.00),
(3, 'Beef Burger',     'Main',    350.00),
(3, 'French Fries',    'Sides',   150.00),
(4, 'Salmon Sushi',    'Main',    950.00);

-- Bookings (future dates, so they show as upcoming)
INSERT INTO bookings (user_id, table_id, booking_date, time_slot, party_size, status) VALUES
(1, 2, '2026-12-20', '7:00 PM - 8:00 PM', 4, 'confirmed'),
(1, 4, '2026-12-24', '8:00 PM - 9:00 PM', 2, 'pending');

-- One pre-order linked to the first booking, and one takeaway order
INSERT INTO orders (user_id, restaurant_id, booking_id, order_type, total_amount, status) VALUES
(1, 1, 1,    'preorder', 980.00, 'pending'),
(1, 3, NULL, 'takeaway', 500.00, 'completed');

INSERT INTO order_items (order_id, item_id, quantity, unit_price) VALUES
(1, 1, 2, 450.00),
(1, 3, 1,  80.00),
(2, 6, 1, 350.00),
(2, 7, 1, 150.00);

INSERT INTO payments (order_id, method, amount, status, paid_at) VALUES
(1, 'cash',  980.00, 'unpaid', NULL),
(2, 'bkash', 500.00, 'paid',   '2026-12-01 14:30:00');
