<?php
// api/config.php

// Start session for login tracking
session_start();

// ===============================
// DATABASE CREDENTIALS
// ===============================
// CHANGE THESE when you deploy to your real hosting!
$DB_HOST = 'localhost';
$DB_NAME = 'emw_school_portal';
$DB_USER = 'root';        // Default XAMPP user. Change on live hosting.
$DB_PASS = '';            // Default XAMPP password is empty. Change on live hosting.

// ===============================
// CONNECT TO DATABASE (PDO)
// ===============================
try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// ===============================
// HELPER: Require Login
// ===============================
function requireLogin() {
    if (!isset($_SESSION['student_reg'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit;
    }
}

// ===============================
// HELPER: Send JSON Response
// ===============================
function sendJson($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
?>