-- ============================================
-- HOSTEL BOOKING SYSTEM - DATABASE SCHEMA
-- ============================================
-- Student Project - College Assignment
-- Simple Room Booking Management System
-- ============================================

-- Create database
CREATE DATABASE IF NOT EXISTS hostel_booking;
USE hostel_booking;

-- ============================================
-- TABLE 1: users (Login System)
-- ============================================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'student') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE 2: rooms (Room Information)
-- ============================================
CREATE TABLE rooms (
    room_id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) NOT NULL UNIQUE,
    room_type ENUM('Single', 'Double', 'Triple', 'Dorm', 'Suite') NOT NULL,
    capacity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE 3: occupants (Guest/Student Details)
-- Added: current_room_id to show assigned room
-- ============================================
CREATE TABLE occupants (
    occupant_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(15),
    address TEXT,
    current_room_id INT DEFAULT NULL,
    check_in_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (current_room_id) REFERENCES rooms(room_id) ON DELETE SET NULL
);

-- ============================================
-- TABLE 4: bookings (Booking Records)
-- ============================================
CREATE TABLE bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    occupant_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE,
    FOREIGN KEY (occupant_id) REFERENCES occupants(occupant_id) ON DELETE CASCADE
);

-- ============================================
-- INSERT SAMPLE DATA
-- ============================================

-- Sample Users (Password: password123)
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@hostel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'admin'),
('student1', 'student1@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Rajesh Kumar', 'student'),
('student2', 'student2@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Priya Sharma', 'student');

-- Sample Rooms
INSERT INTO rooms (room_number, room_type, capacity, price, status) VALUES
('A101', 'Single', 1, 1500.00, 'available'),
('A102', 'Single', 1, 1500.00, 'available'),
('A103', 'Double', 2, 2500.00, 'available'),
('A104', 'Double', 2, 2500.00, 'available'),
('B201', 'Triple', 3, 3500.00, 'available'),
('B202', 'Triple', 3, 3500.00, 'available'),
('B203', 'Dorm', 6, 5000.00, 'available'),
('C301', 'Suite', 4, 6000.00, 'available'),
('C302', 'Suite', 4, 6000.00, 'maintenance');

-- Sample Occupants (some with assigned rooms, some without)
INSERT INTO occupants (full_name, email, phone, address, current_room_id, check_in_date) VALUES
('Amit Verma', 'amit.verma@example.com', '9876543210', '123 MG Road, Delhi', 1, '2026-02-01'),
('Sneha Patel', 'sneha.patel@example.com', '9876543211', '456 Park Street, Mumbai', 4, '2026-02-05'),
('Rahul Singh', 'rahul.singh@example.com', '9876543212', '789 Lake View, Bangalore', NULL, NULL),
('Pooja Gupta', 'pooja.gupta@example.com', '9876543213', '321 Main Street, Pune', NULL, NULL),
('Vikram Rao', 'vikram.rao@example.com', '9876543214', '654 Hill Road, Chennai', NULL, NULL);

-- Update room status for occupied rooms
UPDATE rooms SET status = 'occupied' WHERE room_id IN (1, 4);

-- Sample Bookings (linked to occupants with rooms)
INSERT INTO bookings (room_id, occupant_id, check_in, check_out, status) VALUES
(1, 1, '2026-02-01', '2026-02-28', 'confirmed'),
(4, 2, '2026-02-05', '2026-03-05', 'confirmed'),
(3, 3, '2026-02-10', '2026-02-20', 'pending'),
(5, 4, '2026-02-15', '2026-03-15', 'pending');

-- ============================================
-- USEFUL VIEWS FOR EASY QUERIES
-- ============================================

-- View: Occupied Rooms with Occupant Details
CREATE OR REPLACE VIEW occupied_rooms AS
SELECT 
    r.room_number,
    r.room_type,
    o.full_name,
    o.email,
    o.phone,
    o.check_in_date
FROM rooms r
JOIN occupants o ON r.room_id = o.current_room_id
WHERE r.status = 'occupied'
ORDER BY r.room_number;

-- View: Available Rooms
CREATE OR REPLACE VIEW available_rooms AS
SELECT 
    room_id,
    room_number,
    room_type,
    capacity,
    price
FROM rooms
WHERE status = 'available'
ORDER BY room_number;

-- ============================================
-- DEFAULT LOGIN CREDENTIALS
-- ============================================
-- Username: admin
-- Password: password123
--
-- Username: student1  
-- Password: password123
--
-- IMPORTANT: Change passwords after first login!
-- ============================================
