-- Create the database
CREATE DATABASE IF NOT EXISTS emps_school_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE emps_school_portal;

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
-- SAMPLE DATA (for testing)
-- ============================================

-- Student 1: Sarah Nakato (Password: sarah123)
INSERT INTO students (full_name, reg_number, password_hash, class_name, parent_phone) 
VALUES ('Sarah Nakato', 'EMW/2024/001', '$2y$10$8K1p/a0dL1LXMIgoEDFrwOfgqw7FqNKwB2CQPx8zCj.WvJbXm3C1a', 'P.6', '+256700000001');

-- Student 2: David Okello (Password: david123)
INSERT INTO students (full_name, reg_number, password_hash, class_name, parent_phone) 
VALUES ('David Okello', 'EMW/2024/002', '$2y$10$9L2q/b1eM2MYNJhpFEGsxPghrx8GrOLxC3DRQy9dDk.XwKcYn4D2b', 'P.5', '+256700000002');

-- Fees for Sarah
INSERT INTO fees (reg_number, term, item_description, amount, status) VALUES
('EMW/2024/001', 'Term 1', 'Tuition Fees', 550000.00, 'Paid'),
('EMW/2024/001', 'Term 1', 'Scholastic Materials (Books)', 80000.00, 'Paid'),
('EMW/2024/001', 'Term 1', 'Uniform & Sports Wear', 120000.00, 'Pending'),
('EMW/2024/001', 'Term 1', 'Lunch & Breakfast Program', 150000.00, 'Paid'),
('EMW/2024/001', 'Term 1', 'Swimming Lessons', 50000.00, 'Pending'),
('EMW/2024/001', 'Term 1', 'School Bus (Route A)', 100000.00, 'Paid');

-- Fees for David
INSERT INTO fees (reg_number, term, item_description, amount, status) VALUES
('EMW/2024/002', 'Term 1', 'Tuition Fees', 500000.00, 'Paid'),
('EMW/2024/002', 'Term 1', 'Lunch & Breakfast Program', 150000.00, 'Pending');

-- Exam Timetable for P.6
INSERT INTO exam_timetable (class_name, exam_date, exam_day, exam_time, subject, venue) VALUES
('P.6', '2024-04-15', 'Monday', '9:00 AM - 11:00 AM', 'English Language', 'Main Hall'),
('P.6', '2024-04-16', 'Tuesday', '9:00 AM - 11:00 AM', 'Mathematics', 'Main Hall'),
('P.6', '2024-04-17', 'Wednesday', '9:00 AM - 10:30 AM', 'Science', 'Main Hall'),
('P.6', '2024-04-18', 'Thursday', '9:00 AM - 10:30 AM', 'Social Studies', 'Main Hall'),
('P.6', '2024-04-19', 'Friday', '9:00 AM - 10:30 AM', 'Religious Education', 'Main Hall'),
('P.6', '2024-04-22', 'Monday', '9:00 AM - 10:00 AM', 'Music, Dance & Drama (Practical)', 'School Grounds');

-- Results for Sarah
INSERT INTO results (reg_number, term, subject, marks, grade, teacher_comment) VALUES
('EMW/2024/001', 'Term 1', 'English Language', 85, 'A', 'Excellent comprehension skills.'),
('EMW/2024/001', 'Term 1', 'Mathematics', 78, 'B', 'Good effort, needs more practice on fractions.'),
('EMW/2024/001', 'Term 1', 'Science', 82, 'A', 'Very curious and attentive in class.'),
('EMW/2024/001', 'Term 1', 'Social Studies', 74, 'B', 'Improving steadily. Keep reading.'),
('EMW/2024/001', 'Term 1', 'Religious Education', 88, 'A', 'Outstanding moral understanding.'),
('EMW/2024/001', 'Term 1', 'Music, Dance & Drama', 91, 'A', 'A born performer! Very confident.'),
('EMW/2024/001', 'Term 1', 'Swimming', 80, 'B', 'Great progress in water safety.');