<?php
require_once __DIR__ . '/mobile_money.php';
requirePost();
requireLogin();
requirePaymentCsrf();
$input = readJsonInput();

$providerInput = $input['provider'] ?? '';
$provider = is_string($providerInput) ? strtoupper(trim($providerInput)) : '';
$amountInput = $input['amount'] ?? null;
$amount = (is_string($amountInput) || is_int($amountInput) || is_float($amountInput)) && is_numeric($amountInput)
    ? (float)$amountInput
    : false;
$phoneInput = $input['phone'] ?? '';
$phone = is_string($phoneInput) ? normalizeUgandaPhone($phoneInput) : null;
$ready = feeProviderReadiness();
if (!in_array($provider, ['MTN', 'AIRTEL'], true)) sendJson(['success' => false, 'message' => 'Choose MTN Mobile Money or Airtel Money.'], 400);
if (!$ready[$provider]) sendJson(['success' => false, 'message' => $provider . ' Mobile Money is not configured by the school yet.'], 503);
if ($amount === false || $amount <= 0 || floor((float)$amount) !== (float)$amount || $amount > 50000000) {
    sendJson(['success' => false, 'message' => 'Enter a whole-number amount in UGX.'], 400);
}
if ($phone === null) sendJson(['success' => false, 'message' => 'Enter a valid Uganda mobile number, such as 0772 123 456.'], 400);

$reg = $_SESSION['student_reg'];
$reference = newPaymentUuid();
$paymentId = null;
try {
    $pdo->beginTransaction();
    $student = $pdo->prepare('SELECT reg_number FROM students WHERE reg_number = ? FOR UPDATE');
    $student->execute([$reg]);
    if (!$student->fetch()) {
        $pdo->rollBack();
        sendJson(['success' => false, 'message' => 'Student account was not found. Sign in again.'], 401);
    }
    $totals = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total, COALESCE(SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END), 0) AS paid FROM fees WHERE reg_number = ?");
    $totals->execute([$reg]);
    $feeSummary = $totals->fetch();
    $payments = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN status = 'SUCCESSFUL' THEN amount ELSE 0 END), 0) AS collected, COALESCE(SUM(CASE WHEN status = 'PENDING' THEN amount ELSE 0 END), 0) AS reserved FROM fee_payments WHERE reg_number = ?");
    $payments->execute([$reg]);
    $paymentSummary = $payments->fetch();
    $balance = max(0, (float)$feeSummary['total'] - (float)$feeSummary['paid'] - (float)$paymentSummary['collected']);
    $available = max(0, $balance - (float)$paymentSummary['reserved']);
    if ($amount > $available) {
        $pdo->rollBack();
        sendJson(['success' => false, 'message' => 'The amount is higher than the available balance of UGX ' . number_format($available) . '. Refresh the fees page and try again.'], 400);
    }
    $insert = $pdo->prepare("INSERT INTO fee_payments (reference, reg_number, provider, phone, amount, status) VALUES (?, ?, ?, ?, ?, 'PENDING')");
    $insert->execute([$reference, $reg, $provider, $phone, $amount]);
    $paymentId = (int)$pdo->lastInsertId();
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Could not create school fee payment record: ' . $error->getMessage());
    sendJson(['success' => false, 'message' => 'Could not start the payment. Please refresh and try again.'], 500);
}

$payment = ['id' => $paymentId, 'reference' => $reference, 'reg_number' => $reg, 'provider' => $provider, 'phone' => $phone, 'amount' => $amount];
$requestMessage = 'Payment request created. Approve it on the selected mobile money phone. Your balance changes after the provider confirms payment.';
try {
    $response = startProviderCollection($payment);
    if ($response['transport_error'] !== '') {
        error_log($provider . ' payment request could not be confirmed over the network.');
        $requestMessage = 'The provider response is delayed. Check this payment status below before trying again.';
    } elseif ($response['http_code'] >= 400 && $response['http_code'] < 500) {
        $failed = $pdo->prepare("UPDATE fee_payments SET status = 'FAILED', status_message = 'Provider rejected the request', updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'PENDING'");
        $failed->execute([$paymentId]);
        sendJson(['success' => true, 'status' => 'FAILED', 'reference' => $reference, 'message' => 'The provider rejected this request. Check the phone number and try again.']);
    } elseif ($response['http_code'] >= 500) {
        $requestMessage = 'The provider response is delayed. Check this payment status below before trying again.';
    } elseif (is_array($response['json']['status'] ?? null)
        && ($response['json']['status']['success'] ?? null) === false) {
        $failed = $pdo->prepare("UPDATE fee_payments SET status = 'FAILED', status_message = 'Provider rejected the request', updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'PENDING'");
        $failed->execute([$paymentId]);
        sendJson(['success' => true, 'status' => 'FAILED', 'reference' => $reference, 'message' => 'The provider rejected this request. Check the phone number and try again.']);
    }
} catch (Throwable $error) {
    // Authentication failed before a collection request was sent, so this attempt cannot have charged the student.
    error_log($provider . ' payment authentication failed.');
    $failed = $pdo->prepare("UPDATE fee_payments SET status = 'FAILED', status_message = 'Provider setup or authentication failed', updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'PENDING'");
    $failed->execute([$paymentId]);
    sendJson(['success' => false, 'message' => $provider . ' Mobile Money could not be reached. The school administrator should check its provider setup.'], 502);
}

sendJson([
    'success' => true,
    'status' => 'PENDING',
    'reference' => $reference,
    'message' => $requestMessage,
]);
