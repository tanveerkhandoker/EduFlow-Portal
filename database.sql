DROP DATABASE IF EXISTS eduflow_university;
CREATE DATABASE eduflow_university;
USE eduflow_university;

-- 1. Users Table (Supports Admin, Teacher, and Student roles + SMTP Verification)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_code VARCHAR(30) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL,
    otp_code VARCHAR(10) DEFAULT NULL,
    is_verified TINYINT(1) DEFAULT 0
);

-- 2. Courses Table (Editable by Admin, Choosable by Students)
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    course_title VARCHAR(100) NOT NULL,
    department VARCHAR(50) NOT NULL,
    credits INT NOT NULL,
    instructor_name VARCHAR(100) NOT NULL
);

-- 3. Study Materials Table (Added/Edited by Teachers & Admins)
CREATE TABLE materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    uploaded_by VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- 4. Student Course Enrollments & Payment Invoices Table
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    fee_amount INT DEFAULT 0,
    payment_method VARCHAR(50) DEFAULT 'bKash',
    transaction_id VARCHAR(100) DEFAULT '',
    payment_status VARCHAR(20) DEFAULT 'Paid',
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (student_id, course_id),
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Pre-verified Default Accounts (Password for all is: 1234)
INSERT INTO users (user_code, full_name, email, password, role, is_verified) VALUES
('admin', 'System Administrator', 'admin@uttara.ac.bd', '1234', 'admin', 1),
('T-101', 'Md. Harun-Ar-Rashid', 'harashid@uttara.ac.bd', '1234', 'teacher', 1),
('2243081129', 'Tanveer Khandoker', 'tanveer@uttara.ac.bd', '1234', 'student', 1);

-- Sample University Courses
INSERT INTO courses (course_code, course_title, department, credits, instructor_name) VALUES
('CSEC-422', 'Web Programming', 'CSE', 3, 'Md. Harun-Ar-Rashid'),
('CSE-311', 'Database Management Systems', 'CSE', 3, 'Dr. Sarah Rahman'),
('CSE-405', 'Artificial Intelligence', 'CSE', 3, 'Prof. Kamal Uddin');

-- Sample Course Materials
INSERT INTO materials (course_id, title, description, uploaded_by) VALUES
(1, 'Lecture 01: PHP OOP & Sessions', 'Complete slides and code examples for Constructors, Destructors, and Session handling.', 'Md. Harun-Ar-Rashid'),
(1, 'Lab Sheet: SMTP Mail & AJAX', 'Configuring SMTP TLS sockets in PHP for OTP verification.', 'Md. Harun-Ar-Rashid');