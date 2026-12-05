<?php
require_once __DIR__ . '/mobile_money.php';
requirePost();
requireLogin();
requirePaymentCsrf();
$input = readJsonInput();
$referenceInput = $input['reference'] ?? '';
$reference = is_string($referenceInput) ? trim($referenceInput) : '';
if (!preg_match('/^[0-9a-f-]{36}$/i', $reference)) sendJson(['success' => false, 'message' => 'Invalid payment reference.'], 400);

$stmt = $pdo->prepare('SELECT * FROM fee_payments WHERE reference = ? AND reg_number = ? LIMIT 1');
$stmt->execute([$reference, $_SESSION['student_reg']]);
$payment = $stmt->fetch();
if (!$payment) sendJson(['success' => false, 'message' => 'Payment record not found for this student.'], 404);

if ($payment['status'] === 'PENDING') {
    try {
        $response = fetchProviderPaymentStatus($payment);
        if ($response['transport_error'] !== '' || $response['http_code'] < 200 || $response['http_code'] >= 300) {
            sendJson(['success' => true, 'status' => 'PENDING', 'message' => 'The provider has not confirmed this payment yet. Approve the prompt on your phone, then check again.']);
        }
        $result = providerPaymentResult($payment, $response);
        if ($result['status'] !== 'PENDING') {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT status FROM fee_payments WHERE id = ? FOR UPDATE');
            $lock->execute([$payment['id']]);
            $currentStatus = $lock->fetchColumn();
            if ($currentStatus === 'PENDING') {
                $update = $pdo->prepare('UPDATE fee_payments SET status = ?, provider_transaction_id = ?, status_message = ?, last_checked_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                $message = $result['status'] === 'SUCCESSFUL' ? 'Confirmed by payment provider' : 'Payment declined or cancelled by provider';
                $update->execute([$result['status'], $result['provider_id'], $message, $payment['id']]);
            }
            $pdo->commit();
        } else {
            $checked = $pdo->prepare('UPDATE fee_payments SET last_checked_at = CURRENT_TIMESTAMP WHERE id = ? AND status = \'PENDING\'');
            $checked->execute([$payment['id']]);
        }
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($payment['provider'] . ' payment status lookup failed.');
        sendJson(['success' => false, 'message' => 'Could not check with the provider. Try again shortly.'], 502);
    }
    $stmt->execute([$reference, $_SESSION['student_reg']]);
    $payment = $stmt->fetch();
}

$status = $payment['status'];
$message = $status === 'SUCCESSFUL'
    ? 'Payment confirmed. Your fee balance has been updated.'
    : ($status === 'FAILED' ? 'The provider reports that this payment did not complete.' : 'Payment is still awaiting confirmation.');
sendJson(['success' => true, 'status' => $status, 'message' => $message]);
