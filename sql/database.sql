-- Create the database
CREATE DATABASE IF NOT EXISTS kapeeka_high_school_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kapeeka_high_school_portal;

-- ============================================
-- TABLE 1: Students
-- ============================================
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    reg_number VARCHAR(30) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    class_name VARCHAR(20) NOT NULL,
    parent_phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE 2: Fees
-- ============================================
CREATE TABLE fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reg_number VARCHAR(30) NOT NULL,
    term VARCHAR(20) NOT NULL,
    item_description VARCHAR(100) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('Paid', 'Pending') DEFAULT 'Pending',
    FOREIGN KEY (reg_number) REFERENCES students(reg_number) ON DELETE CASCADE
);

-- ============================================
-- TABLE 3: Exam Timetable
-- ============================================
CREATE TABLE exam_timetable (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(20) NOT NULL,
    exam_date DATE NOT NULL,
    exam_day VARCHAR(15) NOT NULL,
    exam_time VARCHAR(30) NOT NULL,
    subject VARCHAR(50) NOT NULL,
    venue VARCHAR(50) NOT NULL
);

-- ============================================
-- TABLE 4: Results
-- ============================================
CREATE TABLE results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reg_number VARCHAR(30) NOT NULL,
    term VARCHAR(20) NOT NULL,
    subject VARCHAR(50) NOT NULL,
    marks INT NOT NULL,
    grade VARCHAR(5) NOT NULL,
    teacher_comment VARCHAR(255),
    FOREIGN KEY (reg_number) REFERENCES students(reg_number) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_name VARCHAR(150) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female') NOT NULL,
    class_applying_for VARCHAR(30) NOT NULL,
    previous_school VARCHAR(150),
    parent_name VARCHAR(150) NOT NULL,
    parent_phone VARCHAR(30) NOT NULL,
    parent_email VARCHAR(254),
    residential_address VARCHAR(255) NOT NULL,
    medical_notes TEXT,
    status ENUM('Pending', 'Reviewing', 'Accepted', 'Declined') NOT NULL DEFAULT 'Pending',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_applications_submitted_at (submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_name VARCHAR(150) NOT NULL,
    sender_email VARCHAR(254) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('New', 'Read', 'Replied') NOT NULL DEFAULT 'New',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_messages_submitted_at (submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
