<?php
// api/login.php
require_once __DIR__ . '/config.php';

requirePost();
$input = readJsonInput();

$name = trim($input['studentName'] ?? '');
$reg  = trim($input['regNumber'] ?? '');
$pass = $input['password'] ?? '';

// Validate
if (empty($name) || empty($reg) || empty($pass)) {
    sendJson(['success' => false, 'message' => 'All fields are required']);
}

// Look up student by reg number
$stmt = $pdo->prepare("SELECT * FROM students WHERE reg_number = ?");
$stmt->execute([$reg]);
$student = $stmt->fetch();

if (!$student) {
    sendJson(['success' => false, 'message' => 'Invalid registration number or password']);
}

// Check name matches (case-insensitive, allows extra spaces)
if (strcasecmp(trim($student['full_name']), $name) !== 0) {
    sendJson(['success' => false, 'message' => 'Student name does not match registration number']);
}

// Verify password
if (!password_verify($pass, $student['password_hash'])) {
    sendJson(['success' => false, 'message' => 'Invalid registration number or password']);
}

// Regenerate the session ID after authentication.
session_regenerate_id(true);
$_SESSION['student_reg'] = $student['reg_number'];
$_SESSION['student_name'] = $student['full_name'];
$_SESSION['student_class'] = $student['class_name'];

sendJson([
    'success' => true,
    'message' => 'Login successful',
    'student' => [
        'name' => $student['full_name'],
        'reg_number' => $student['reg_number'],
        'class_name' => $student['class_name']
    ]
]);
?>