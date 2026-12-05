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

CREATE TABLE IF NOT EXISTS fee_payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference CHAR(36) NOT NULL,
    reg_number VARCHAR(30) NOT NULL,
    provider ENUM('MTN', 'AIRTEL') NOT NULL,
    phone VARCHAR(15) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('PENDING', 'SUCCESSFUL', 'FAILED') NOT NULL DEFAULT 'PENDING',
    provider_transaction_id VARCHAR(100) DEFAULT NULL,
    status_message VARCHAR(255) DEFAULT NULL,
    last_checked_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_fee_payments_reference (reference),
    INDEX idx_fee_payments_student_status (reg_number, status),
    INDEX idx_fee_payments_created_at (created_at),
    CONSTRAINT fk_fee_payments_student FOREIGN KEY (reg_number)
        REFERENCES students(reg_number) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- School tutor knowledge base and starter school information.

CREATE TABLE IF NOT EXISTS school_knowledge (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topic VARCHAR(80) NOT NULL,
    question VARCHAR(255) NOT NULL,
    answer TEXT NOT NULL,
    keywords VARCHAR(500) NOT NULL DEFAULT '',
    source_label VARCHAR(100) NOT NULL DEFAULT 'School website',
    source_url VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_school_knowledge_topic (topic),
    FULLTEXT KEY ft_school_knowledge (topic, question, answer, keywords)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO school_knowledge
    (topic, question, answer, keywords, source_label, source_url)
VALUES
    ('school_overview', 'What services does Kapeeka High School provide?',
     'Kapeeka High School provides admissions information and student services through this website. Students can sign in to view their fees, examination timetable, and academic results.',
     'Kapeeka High School school overview services student portal website', 'About the school', 'about.html'),
    ('academic_programmes', 'Which classes, programmes, or subject combinations does the school offer?',
     'The school website confirms that applications are accepted for Senior One through Senior Six. It does not list current subject combinations, academic streams, vocational options, or a detailed curriculum. Please contact the admissions office for the current approved programme information.',
     'program programs programme programmes curriculum course courses subjects combinations stream streams academics senior one two three four five six S1 S2 S3 S4 S5 S6', 'Admissions information', 'admissions.html'),
    ('admissions_process', 'How do I apply for admission?',
     'Complete the online application form with the learner and parent or guardian details. The school will review the application and follow up using the contact information provided. You can start at application.html.',
     'admission admissions apply application application form enrol enrollment enroll join register placement', 'Admissions', 'admissions.html'),
    ('admissions_documents', 'Which documents are required for an application?',
     'The admissions office confirms which supporting documents to submit. Prepare the learner''s previous school records in case they are requested, and contact the school to confirm the current requirements.',
     'documents document requirements records previous school supporting papers birth certificate report card', 'Admissions', 'admissions.html'),
    ('admissions_classes', 'Which classes can I apply for?',
     'The online admissions information accepts applications for Senior One through Senior Six. Confirm current class availability with the school before reporting.',
     'class classes senior one senior two senior three senior four senior five senior six S1 S2 S3 S4 S5 S6 year form grade', 'Admissions', 'admissions.html'),
    ('school_fees', 'How much are the school fees?',
     'Current fee amounts are not published on the school website. Please contact the school to confirm the current fees before reporting. Students with portal accounts can sign in to view fee items and balances recorded for their account.',
     'fee fees tuition cost costs payment payments balance money charges price school fees', 'Admissions and student portal', 'admissions.html'),
    ('student_portal', 'What can students do in the student portal?',
     'Students can sign in to view the fee items and balance, examination timetable assigned to their class, and academic results available to their account.',
     'student portal login sign in account fees fee balance results marks grades timetable examination exam', 'Student portal', 'portal.html'),
    ('school_contact', 'How can I contact Kapeeka High School?',
     'You can call +256 774 571 337, +256 775 323 025, or +256 701 837 888; email kapeekahighschool2027@gmail.com; or use the contact form on this website. The postal address shown is P.O. Box 171032, Luwero.',
     'contact phone telephone call email address postal location office school WhatsApp', 'Contact', 'contact.html'),
    ('campus_visit', 'How do I arrange a school visit?',
     'Contact the school to arrange a campus visit and confirm current visit times and requirements.',
     'visit campus visiting tour directions come see school requirements time', 'Campus visits', 'visit-school.html')
ON DUPLICATE KEY UPDATE
    question = VALUES(question),
    answer = VALUES(answer),
    keywords = VALUES(keywords),
    source_label = VALUES(source_label),
    source_url = VALUES(source_url),
    is_active = 1;

-- Staff directory records are entered after the school approves the details.
CREATE TABLE IF NOT EXISTS staff_directory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    email VARCHAR(254) DEFAULT NULL,
    subject VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_staff_directory_name (full_name),
    INDEX idx_staff_directory_subject (subject)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
