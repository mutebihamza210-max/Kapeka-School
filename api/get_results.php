<?php
// api/get_results.php
require_once __DIR__ . '/config.php';
requireLogin();

$reg = $_SESSION['student_reg'];

$stmt = $pdo->prepare("SELECT subject, marks, grade, teacher_comment 
                       FROM results 
                       WHERE reg_number = ? 
                       ORDER BY id");
$stmt->execute([$reg]);
$results = $stmt->fetchAll();

// Calculate totals
$totalMarks = 0;
$subjectCount = count($results);
foreach ($results as $r) {
    $totalMarks += (int)$r['marks'];
}

$average = $subjectCount > 0 ? round($totalMarks / $subjectCount, 1) : 0;

sendJson([
    'success' => true,
    'results' => $results,
    'summary' => [
        'total_marks' => $totalMarks,
        'max_marks' => $subjectCount * 100,
        'average' => $average
    ]
]);
?>