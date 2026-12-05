<?php
require_once __DIR__ . '/config.php';
requirePost();
$input = readJsonInput();

$name = trim((string)($input['name'] ?? ''));
$email = trim((string)($input['email'] ?? ''));
$subject = trim((string)($input['subject'] ?? ''));
$message = trim((string)($input['message'] ?? ''));

if ($name === '' || $email === '' || $subject === '' || $message === '') {
    sendJson(['success' => false, 'message' => 'Please complete all required fields.'], 422);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJson(['success' => false, 'message' => 'Please enter a valid email address.'], 422);
}
if (strlen($name) > 150 || strlen($email) > 254 || strlen($subject) > 200 || strlen($message) > 10000) {
    sendJson(['success' => false, 'message' => 'One or more fields are too long.'], 422);
}

$stmt = $pdo->prepare(
    'INSERT INTO contact_messages (sender_name, sender_email, subject, message)
     VALUES (?, ?, ?, ?)'
);
$stmt->execute([$name, $email, $subject, $message]);
sendJson(['success' => true, 'message' => 'Your message has been sent.'], 201);