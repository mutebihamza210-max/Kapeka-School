<?php
// api/get_fees.php
require_once __DIR__ . '/config.php';
requireLogin();

$reg = $_SESSION['student_reg'];

$stmt = $pdo->prepare("SELECT item_description, amount, status FROM fees WHERE reg_number = ? ORDER BY id");
$stmt->execute([$reg]);
$fees = $stmt->fetchAll();

// Include provider-confirmed payments in the balance. Pending provider requests
// reserve funds briefly to avoid starting multiple requests for the same balance.
$total = 0;
$paid = 0;
foreach ($fees as $f) {
    $total += (float)$f['amount'];
    if ($f['status'] === 'Paid') {
        $paid += (float)$f['amount'];
    }
}
$paymentsStmt = $pdo->prepare("SELECT reference, provider, phone, amount, status, created_at FROM fee_payments WHERE reg_number = ? ORDER BY created_at DESC LIMIT 10");
$paymentsStmt->execute([$reg]);
$payments = $paymentsStmt->fetchAll();
$paymentTotalsStmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN status = 'SUCCESSFUL' THEN amount ELSE 0 END), 0) AS collected, COALESCE(SUM(CASE WHEN status = 'PENDING' THEN amount ELSE 0 END), 0) AS reserved FROM fee_payments WHERE reg_number = ?");
$paymentTotalsStmt->execute([$reg]);
$paymentTotals = $paymentTotalsStmt->fetch();
$paid += (float)$paymentTotals['collected'];
$balance = max(0, $total - $paid);
if (!isset($_SESSION['payment_csrf'])) $_SESSION['payment_csrf'] = bin2hex(random_bytes(32));

require_once __DIR__ . '/mobile_money.php';

sendJson([
    'success' => true,
    'fees' => $fees,
    'payments' => $payments,
    'csrf_token' => $_SESSION['payment_csrf'],
    'payment_providers' => feeProviderReadiness(),
    'summary' => [
        'total' => $total,
        'paid' => $paid,
        'balance' => $balance,
        'available_to_pay' => max(0, $balance - (float)$paymentTotals['reserved'])
    ]
]);
?>
