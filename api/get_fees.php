<?php
// api/get_fees.php
require_once __DIR__ . '/config.php';
requireLogin();

$reg = $_SESSION['student_reg'];

$stmt = $pdo->prepare("SELECT item_description, amount, status FROM fees WHERE reg_number = ? ORDER BY id");
$stmt->execute([$reg]);
$fees = $stmt->fetchAll();

// Calculate totals
$total = 0;
$paid = 0;
foreach ($fees as $f) {
    $total += (float)$f['amount'];
    if ($f['status'] === 'Paid') {
        $paid += (float)$f['amount'];
    }
}

sendJson([
    'success' => true,
    'fees' => $fees,
    'summary' => [
        'total' => $total,
        'paid' => $paid,
        'balance' => $total - $paid
    ]
]);
?>