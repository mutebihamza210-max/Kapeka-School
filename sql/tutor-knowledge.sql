-- Import this file into the existing Kapeeka High School database to add
-- the school tutor's editable knowledge base.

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
