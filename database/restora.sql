-- Restora database: 8 tables from the ER diagram + 1 notifications table + sample data.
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
    slot_length   INT  NOT NULL DEFAULT 60,           -- minutes in one booking slot (FR-12)
    status        ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (owner_id) REFERENCES users(user_id)
);

-- 3. restaurant_tables (tables inside each restaurant)
CREATE TABLE restaurant_tables (
    table_id      INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    table_number  INT NOT NULL,
    capacity      INT NOT NULL,                       -- how many people can sit
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id),
    UNIQUE (restaurant_id, table_number)              -- no two "Table 1" in one restaurant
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
-- How the UNIQUE rule works:
--   is_active = 1    for pending and confirmed bookings
--   is_active = NULL for cancelled and rejected bookings
-- MySQL never counts two NULLs as "the same", so a cancelled booking
-- does not block the slot, but two active bookings for the same table,
-- date and slot are refused by the database.
CREATE TABLE bookings (
    booking_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    table_id     INT NOT NULL,
    booking_date DATE NOT NULL,
    time_slot    VARCHAR(20) NOT NULL,                -- e.g. "7:00 PM - 8:00 PM"
    party_size   INT NOT NULL,
    status       ENUM('pending', 'confirmed', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    is_active    TINYINT(1) NULL DEFAULT 1,           -- 1 = holds the table, NULL = cancelled/rejected
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(user_id),
    FOREIGN KEY (table_id) REFERENCES restaurant_tables(table_id),
    UNIQUE (table_id, booking_date, time_slot, is_active)
);

-- 6. orders (booking_id is NULL for takeaway)
-- UNIQUE booking_id: a booking can have only one pre-order (1 : 0..1).
-- Takeaway orders all have NULL, and NULLs never clash.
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
    FOREIGN KEY (booking_id)    REFERENCES bookings(booking_id),
    UNIQUE (booking_id)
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

-- 8. payments (one per order, 1 : 1)
CREATE TABLE payments (
    payment_id     INT AUTO_INCREMENT PRIMARY KEY,
    order_id       INT NOT NULL UNIQUE,
    method         ENUM('cash', 'bkash') NOT NULL,
    amount         DECIMAL(10,2) NOT NULL,
    status         ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
    transaction_id VARCHAR(30) NULL,                  -- bKash TrxID (sandbox), NULL for cash
    paid_at        DATETIME NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
);

-- 9. notifications (in-website messages, saved by the Observer classes)
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,                     -- who should see it
    message         VARCHAR(255) NOT NULL,
    link            VARCHAR(100) NOT NULL DEFAULT '', -- page to open, e.g. my_bookings.php
    is_read         TINYINT(1) NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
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

INSERT INTO payments (order_id, method, amount, status, transaction_id, paid_at) VALUES
(1, 'cash',  980.00, 'unpaid', NULL,         NULL),
(2, 'bkash', 500.00, 'paid',   '9BK4XT27QA', '2026-12-01 14:30:00');

-- A few notifications so the bell is not empty
INSERT INTO notifications (user_id, message, link, is_read) VALUES
(1, 'Kacchi Bhai confirmed your booking for 20/12/2026, 7:00 PM - 8:00 PM.', 'my_bookings.php', 0),
(2, 'Rahim Ahmed booked Table 1 at Spice Garden for 24/12/2026, 8:00 PM - 9:00 PM.', 'manage_bookings.php', 0);
