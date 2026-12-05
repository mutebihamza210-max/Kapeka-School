<?php
require_once __DIR__ . '/config.php';
requirePost();
requireLogin();
$input = readJsonInput();

$type = trim((string)($input['type'] ?? ''));
$query = trim((string)($input['query'] ?? ''));
$queryLength = function_exists('mb_strlen')
    ? mb_strlen($query, 'UTF-8')
    : preg_match_all('/./us', $query);

if (!in_array($type, ['staff', 'students'], true)) {
    sendJson(['success' => false, 'message' => 'Choose staff or students to search.'], 422);
}
if ($queryLength === false || $queryLength < 2 || $queryLength > 80 || strlen($query) > 320) {
    sendJson(['success' => false, 'message' => 'Enter at least 2 characters and no more than 80.'], 422);
}

$now = time();
$recentRequests = array_values(array_filter(
    $_SESSION['directory_requests'] ?? [],
    static fn($timestamp) => is_int($timestamp) && $timestamp > $now - 600
));
if (count($recentRequests) >= 30) {
    sendJson(['success' => false, 'message' => 'Please wait a few minutes before searching again.'], 429);
}
$recentRequests[] = $now;
$_SESSION['directory_requests'] = $recentRequests;

$escapedQuery = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query);
$like = '%' . $escapedQuery . '%';

try {
    if ($type === 'staff') {
        $stmt = $pdo->prepare(
            "SELECT full_name, phone, email, subject
             FROM staff_directory
             WHERE is_active = 1
               AND (full_name LIKE ? ESCAPE '!' OR subject LIKE ? ESCAPE '!')
             ORDER BY full_name
             LIMIT 25"
        );
        $stmt->execute([$like, $like]);
        $results = array_map(static function($staff) {
            $email = filter_var((string)($staff['email'] ?? ''), FILTER_VALIDATE_EMAIL)
                ? (string)$staff['email']
                : null;
            $phone = preg_match('/^[0-9+(). -]{7,30}$/D', (string)($staff['phone'] ?? ''))
                ? (string)$staff['phone']
                : null;

            return [
                'name' => (string)$staff['full_name'],
                'subject' => (string)$staff['subject'],
                'email' => $email,
                'phone' => $phone
            ];
        }, $stmt->fetchAll());
    } else {
        $stmt = $pdo->prepare(
            "SELECT full_name, class_name
             FROM students
             WHERE full_name LIKE ? ESCAPE '!' OR class_name LIKE ? ESCAPE '!'
             ORDER BY full_name
             LIMIT 25"
        );
        $stmt->execute([$like, $like]);
        $results = array_map(static fn($student) => [
            'name' => (string)$student['full_name'],
            'class_name' => (string)$student['class_name']
        ], $stmt->fetchAll());
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    if ($type === 'staff') {
        sendJson(['success' => false, 'message' => 'The staff directory is not installed yet. Ask the school administrator to import sql/staff-directory.sql.'], 503);
    }
    sendJson(['success' => false, 'message' => 'Student search is temporarily unavailable. Please try again later.'], 503);
}

sendJson(['success' => true, 'type' => $type, 'results' => $results]);
