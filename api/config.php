<?php
// api/config.php
if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['httponly' => true, 'secure' => $isHttps, 'samesite' => 'Lax']);
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

function sendJson(mixed $data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function readJsonInput() {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) sendJson(['success' => false, 'message' => 'Invalid JSON request body'], 400);
    return $input;
}
function requirePost() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        sendJson(['success' => false, 'message' => 'Use a POST request'], 405);
    }
}
function requireLogin() {
    if (!isset($_SESSION['student_reg'])) sendJson(['success' => false, 'message' => 'Not logged in'], 401);
}

$DB_HOST = getenv('KHS_DB_HOST') ?: 'localhost';
$DB_NAME = getenv('KHS_DB_NAME') ?: 'kapeeka_high_school_portal';
$DB_USER = getenv('KHS_DB_USER') ?: 'root';
$DB_PASS = getenv('KHS_DB_PASS');
if ($DB_PASS === false) $DB_PASS = '';

// Empty-password root access is for local XAMPP only.
$requestHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$requestHost = preg_replace('/:\\d+$/', '', $requestHost);
$isLocalDevelopment = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);
if (!$isLocalDevelopment && ($DB_USER === 'root' || $DB_PASS === '')) {
    sendJson(['success' => false, 'message' => 'Configure a dedicated database user and password for this server.'], 500);
}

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
    error_log($e->getMessage());
    sendJson(['success' => false, 'message' => 'Database connection failed. Check the KHS database settings.'], 500);
}
