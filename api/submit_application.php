<?php
require_once __DIR__ . '/config.php';
requirePost();
$input = readJsonInput();

$studentName = trim((string)($input['studentName'] ?? ''));
$dateOfBirth = trim((string)($input['dob'] ?? ''));
$gender = trim((string)($input['gender'] ?? ''));
$classApplyingFor = trim((string)($input['classEntry'] ?? ''));
$previousSchool = trim((string)($input['previousSchool'] ?? ''));
$parentName = trim((string)($input['parentName'] ?? ''));
$parentPhone = trim((string)($input['phone'] ?? ''));
$parentEmail = trim((string)($input['email'] ?? ''));
$address = trim((string)($input['address'] ?? ''));
$medicalNotes = trim((string)($input['medical'] ?? ''));

if ($studentName === '' || $dateOfBirth === '' || $gender === '' || $classApplyingFor === '' ||
    $parentName === '' || $parentPhone === '' || $address === '') {
    sendJson(['success' => false, 'message' => 'Please complete all required fields.'], 422);
}
if (!in_array($gender, ['male', 'female'], true)) {
    sendJson(['success' => false, 'message' => 'Please choose a valid gender.'], 422);
}
$date = DateTime::createFromFormat('!Y-m-d', $dateOfBirth);
if (!$date || $date->format('Y-m-d') !== $dateOfBirth) {
    sendJson(['success' => false, 'message' => 'Please enter a valid date of birth.'], 422);
}
if ($parentEmail !== '' && !filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
    sendJson(['success' => false, 'message' => 'Please enter a valid email address.'], 422);
}
if (strlen($studentName) > 150 || strlen($parentName) > 150 || strlen($parentPhone) > 30 ||
    strlen($parentEmail) > 254 || strlen($classApplyingFor) > 30 || strlen($previousSchool) > 150 ||
    strlen($address) > 255) {
    sendJson(['success' => false, 'message' => 'One or more fields are too long.'], 422);
}

$stmt = $pdo->prepare(
    'INSERT INTO applications
     (student_name, date_of_birth, gender, class_applying_for, previous_school,
      parent_name, parent_phone, parent_email, residential_address, medical_notes)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $studentName,
    $dateOfBirth,
    $gender,
    $classApplyingFor,
    $previousSchool !== '' ? $previousSchool : null,
    $parentName,
    $parentPhone,
    $parentEmail !== '' ? $parentEmail : null,
    $address,
    $medicalNotes !== '' ? $medicalNotes : null
]);
sendJson(['success' => true, 'message' => 'Your application has been submitted.'], 201);