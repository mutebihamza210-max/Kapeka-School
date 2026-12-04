<?php
// api/login.php
require_once 'config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['success' => false, 'message' => 'Invalid request method']);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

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

// Success! Store in session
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