<?php
// Shared server-side helpers for MTN MoMo and Airtel Money collections.
require_once __DIR__ . '/config.php';

function feePaymentProviders(): array {
    return [
        'MTN' => [
            'base_url' => rtrim(getenv('KHS_MTN_BASE_URL') ?: 'https://sandbox.momodeveloper.mtn.com', '/'),
            'subscription_key' => getenv('KHS_MTN_SUBSCRIPTION_KEY') ?: '',
            'api_user' => getenv('KHS_MTN_API_USER') ?: '',
            'api_key' => getenv('KHS_MTN_API_KEY') ?: '',
            'target_environment' => getenv('KHS_MTN_TARGET_ENV') ?: 'sandbox',
        ],
        'AIRTEL' => [
            'base_url' => rtrim(getenv('KHS_AIRTEL_BASE_URL') ?: 'https://openapiuat.airtel.africa', '/'),
            'client_id' => getenv('KHS_AIRTEL_CLIENT_ID') ?: '',
            'client_secret' => getenv('KHS_AIRTEL_CLIENT_SECRET') ?: '',
        ],
    ];
}

function feeProviderReadiness(): array {
    $config = feePaymentProviders();
    return [
        'MTN' => $config['MTN']['subscription_key'] !== ''
            && $config['MTN']['api_user'] !== '' && $config['MTN']['api_key'] !== '',
        'AIRTEL' => $config['AIRTEL']['client_id'] !== '' && $config['AIRTEL']['client_secret'] !== '',
    ];
}

function requirePaymentCsrf(): void {
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['payment_csrf'] ?? '';
    if (!is_string($sent) || $expected === '' || !hash_equals($expected, $sent)) {
        sendJson(['success' => false, 'message' => 'Your session expired. Refresh the fees page and try again.'], 403);
    }
}

function normalizeUgandaPhone(string $phone): ?string {
    $digits = preg_replace('/[\s().-]+/', '', trim($phone));
    if (!is_string($digits)) return null;
    if (str_starts_with($digits, '+')) $digits = substr($digits, 1);
    if (preg_match('/^0(7[0-9]{8})$/', $digits, $match)) return '256' . $match[1];
    if (preg_match('/^256(7[0-9]{8})$/', $digits, $match)) return '256' . $match[1];
    if (preg_match('/^(7[0-9]{8})$/', $digits, $match)) return '256' . $match[1];
    return null;
}

function newPaymentUuid(): string {
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-'
        . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
}

function paymentHttp(string $url, string $method, array $headers, ?array $body = null): array {
    $curl = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
    }
    curl_setopt_array($curl, $options);
    $raw = curl_exec($curl);
    $error = curl_error($curl);
    $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($raw === false) {
        return ['http_code' => $httpCode, 'json' => [], 'transport_error' => $error];
    }
    $decoded = json_decode($raw, true);
    return ['http_code' => $httpCode, 'json' => is_array($decoded) ? $decoded : [], 'transport_error' => ''];
}

function paymentBearerToken(string $provider): string {
    $config = feePaymentProviders();
    if ($provider === 'MTN') {
        $mtn = $config['MTN'];
        $response = paymentHttp(
            $mtn['base_url'] . '/collection/token/',
            'POST',
            [
                'Authorization: Basic ' . base64_encode($mtn['api_user'] . ':' . $mtn['api_key']),
                'Ocp-Apim-Subscription-Key: ' . $mtn['subscription_key'],
                'Content-Length: 0',
            ]
        );
    } else {
        $airtel = $config['AIRTEL'];
        $response = paymentHttp(
            $airtel['base_url'] . '/auth/oauth2/token',
            'POST',
            ['Content-Type: application/json', 'Accept: application/json'],
            [
                'client_id' => $airtel['client_id'],
                'client_secret' => $airtel['client_secret'],
                'grant_type' => 'client_credentials',
            ]
        );
    }
    $token = $response['json']['access_token'] ?? '';
    if ($response['transport_error'] !== '' || $response['http_code'] < 200 || $response['http_code'] >= 300 || !is_string($token) || $token === '') {
        throw new RuntimeException('Provider authentication failed.');
    }
    return $token;
}

function startProviderCollection(array $payment): array {
    $config = feePaymentProviders();
    $provider = $payment['provider'];
    $token = paymentBearerToken($provider);
    $amount = number_format((float)$payment['amount'], 0, '.', '');
    $reference = $payment['reference'];
    if ($provider === 'MTN') {
        $mtn = $config['MTN'];
        return paymentHttp(
            $mtn['base_url'] . '/collection/v1_0/requesttopay',
            'POST',
            [
                'Authorization: Bearer ' . $token,
                'X-Reference-Id: ' . $reference,
                'X-Target-Environment: ' . $mtn['target_environment'],
                'Ocp-Apim-Subscription-Key: ' . $mtn['subscription_key'],
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            [
                'amount' => $amount,
                'currency' => 'UGX',
                'externalId' => $reference,
                'payer' => ['partyIdType' => 'MSISDN', 'partyId' => $payment['phone']],
                'payerMessage' => 'Kapeeka school fees',
                'payeeNote' => 'School fee payment ' . $reference,
            ]
        );
    }

    $airtel = $config['AIRTEL'];
    return paymentHttp(
        $airtel['base_url'] . '/merchant/v1/payments/',
        'POST',
        [
            'Authorization: Bearer ' . $token,
            'X-Country: UG',
            'X-Currency: UGX',
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        [
            'reference' => $reference,
            'subscriber' => ['country' => 'UG', 'currency' => 'UGX', 'msisdn' => $payment['phone']],
            'transaction' => ['amount' => $amount, 'country' => 'UG', 'currency' => 'UGX', 'id' => $reference],
        ]
    );
}

function fetchProviderPaymentStatus(array $payment): array {
    $config = feePaymentProviders();
    $provider = $payment['provider'];
    $token = paymentBearerToken($provider);
    if ($provider === 'MTN') {
        $mtn = $config['MTN'];
        return paymentHttp(
            $mtn['base_url'] . '/collection/v1_0/requesttopay/' . rawurlencode($payment['reference']),
            'GET',
            [
                'Authorization: Bearer ' . $token,
                'X-Target-Environment: ' . $mtn['target_environment'],
                'Ocp-Apim-Subscription-Key: ' . $mtn['subscription_key'],
                'Accept: application/json',
            ]
        );
    }
    $airtel = $config['AIRTEL'];
    return paymentHttp(
        $airtel['base_url'] . '/standard/v1/payments/' . rawurlencode($payment['reference']),
        'GET',
        [
            'Authorization: Bearer ' . $token,
            'X-Country: UG',
            'X-Currency: UGX',
            'Accept: application/json',
        ]
    );
}

function providerPaymentResult(array $payment, array $response): array {
    if ($response['transport_error'] !== '' || $response['http_code'] < 200 || $response['http_code'] >= 300) {
        return ['status' => 'PENDING', 'provider_id' => null];
    }
    $transaction = $payment['provider'] === 'AIRTEL'
        ? ($response['json']['data']['transaction'] ?? [])
        : $response['json'];
    if (!is_array($transaction)) $transaction = [];
    $rawStatus = strtoupper((string)($transaction['status'] ?? ''));
    $status = 'PENDING';
    if (in_array($rawStatus, ['SUCCESSFUL', 'SUCCESS', 'TS'], true)) $status = 'SUCCESSFUL';
    if (in_array($rawStatus, ['FAILED', 'FAILURE', 'TF'], true)) $status = 'FAILED';

    $reportedAmount = $transaction['amount'] ?? null;
    $reportedCurrency = strtoupper((string)($transaction['currency'] ?? $transaction['transaction_currency'] ?? ''));
    if ($status === 'SUCCESSFUL' && $reportedAmount !== null
        && abs((float)$reportedAmount - (float)$payment['amount']) > 0.009) {
        $status = 'PENDING';
    }
    if ($status === 'SUCCESSFUL' && $reportedCurrency !== '' && $reportedCurrency !== 'UGX') {
        $status = 'PENDING';
    }
    $providerId = $transaction['financialTransactionId']
        ?? $transaction['airtel_money_id']
        ?? $payment['reference'];
    return ['status' => $status, 'provider_id' => substr((string)$providerId, 0, 100)];
}
