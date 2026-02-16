-- Elderly Care Management System Database Schema
-- Created for MySQL

CREATE DATABASE IF NOT EXISTS elderly_care_system;
USE elderly_care_system;

-- Users table (for all user types: elderly, family, caregivers)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    user_type ENUM('elderly', 'family', 'caregiver') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Elderly profiles table
CREATE TABLE elderly_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date_of_birth DATE,
    emergency_contact VARCHAR(100),
    emergency_phone VARCHAR(20),
    medical_conditions TEXT,
    allergies TEXT,
    address TEXT,
    location_lat DECIMAL(10, 8),
    location_lng DECIMAL(11, 8),
    family_member_id INT,
    caregiver_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (family_member_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (caregiver_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Medications table
CREATE TABLE medications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    medication_name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50),
    frequency VARCHAR(50),
    time_slots JSON, -- Store array of times like ["08:00", "14:00", "20:00"]
    start_date DATE,
    end_date DATE,
    instructions TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly_profiles(id) ON DELETE CASCADE
);

-- Medication logs table
CREATE TABLE medication_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    elderly_id INT NOT NULL,
    taken_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('taken', 'missed', 'skipped') DEFAULT 'taken',
    notes TEXT,
    confirmed_by ENUM('elderly', 'caregiver', 'family') DEFAULT 'elderly',
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (elderly_id) REFERENCES elderly_profiles(id) ON DELETE CASCADE
);

-- Vital signs table
CREATE TABLE vital_signs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    blood_pressure_systolic INT,
    blood_pressure_diastolic INT,
    heart_rate INT,
    blood_sugar DECIMAL(5,2),
    temperature DECIMAL(4,2),
    weight DECIMAL(5,2),
    recorded_by INT NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (elderly_id) REFERENCES elderly_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Tasks table
CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    caregiver_id INT NOT NULL,
    task_type ENUM('medication', 'meal', 'vitals', 'exercise', 'appointment', 'other') NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    scheduled_date DATE NOT NULL,
    scheduled_time TIME,
    status ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    completed_at TIMESTAMP NULL,
    completed_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (caregiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (completed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Alerts table
CREATE TABLE alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    alert_type ENUM('medication_missed', 'emergency_sos', 'vitals_abnormal', 'task_overdue') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    status ENUM('active', 'acknowledged', 'resolved') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    acknowledged_at TIMESTAMP NULL,
    acknowledged_by INT,
    resolved_at TIMESTAMP NULL,
    resolved_by INT,
    FOREIGN KEY (elderly_id) REFERENCES elderly_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (acknowledged_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Messages table for communication
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    elderly_id INT,
    subject VARCHAR(200),
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (elderly_id) REFERENCES elderly_profiles(id) ON DELETE SET NULL
);

-- Emergency contacts table
CREATE TABLE emergency_contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    elderly_id INT NOT NULL,
    contact_name VARCHAR(100) NOT NULL,
    relationship VARCHAR(50),
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (elderly_id) REFERENCES elderly_profiles(id) ON DELETE CASCADE
);

-- Insert sample data
INSERT INTO users (username, password, email, full_name, phone, user_type) VALUES
('elderly1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'elderly1@example.com', 'John Smith', '555-0101', 'elderly'),
('family1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'family1@example.com', 'Jane Smith', '555-0102', 'family'),
('caregiver1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'caregiver1@example.com', 'Dr. Sarah Johnson', '555-0103', 'caregiver');

-- Insert elderly profile
INSERT INTO elderly_profiles (user_id, date_of_birth, emergency_contact, emergency_phone, medical_conditions, allergies, address, family_member_id, caregiver_id) VALUES
(1, '1940-05-15', 'Jane Smith', '555-0102', 'Diabetes, Hypertension', 'Penicillin', '123 Main St, City, State', 2, 3);

-- Insert medications
INSERT INTO medications (elderly_id, medication_name, dosage, frequency, time_slots, start_date, instructions) VALUES
(1, 'Metformin', '500mg', 'Twice daily', '["08:00", "20:00"]', '2024-01-01', 'Take with food'),
(1, 'Lisinopril', '10mg', 'Once daily', '["08:00"]', '2024-01-01', 'Take in the morning');

-- Insert emergency contacts
INSERT INTO emergency_contacts (elderly_id, contact_name, relationship, phone, email, is_primary) VALUES
(1, 'Jane Smith', 'Daughter', '555-0102', 'family1@example.com', TRUE),
(1, 'Dr. Sarah Johnson', 'Primary Caregiver', '555-0103', 'caregiver1@example.com', FALSE);

-- Insert sample tasks
INSERT INTO tasks (elderly_id, caregiver_id, task_type, title, description, scheduled_date, scheduled_time, status) VALUES
(1, 3, 'medication', 'Morning Medication', 'Administer Metformin and Lisinopril', CURDATE(), '08:00:00', 'pending'),
(1, 3, 'vitals', 'Blood Pressure Check', 'Check and record blood pressure', CURDATE(), '09:00:00', 'pending'),
(1, 3, 'meal', 'Lunch Preparation', 'Prepare and serve lunch', CURDATE(), '12:00:00', 'pending');
