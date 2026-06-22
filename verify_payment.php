<?php
/* ============================================================
 *  verify_payment.php
 *  Verifies a Paystack transaction server-side using the
 *  SECRET key, then records the donation. Returns JSON.
 * ============================================================ */
require_once __DIR__ . '/config/config.php';
header('Content-Type: application/json');

function respond($status, $message, $extra = []) {
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond('error', 'Invalid request method.');
}

// Accept JSON body
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = $_POST;

$reference = trim($input['reference'] ?? '');
$name      = trim($input['name'] ?? '');
$email     = trim($input['email'] ?? '');
$phone     = trim($input['phone'] ?? '');
$note      = trim($input['message'] ?? '');

if ($reference === '') {
    respond('error', 'Missing transaction reference.');
}

$secret = setting($pdo, 'paystack_secret', '');
if (!$secret || strpos($secret, 'sk_') !== 0) {
    respond('error', 'Paystack secret key is not configured.');
}

// Prevent duplicates
$dup = $pdo->prepare('SELECT id FROM donations WHERE reference = ?');
$dup->execute([$reference]);
if ($dup->fetch()) {
    respond('success', 'Payment already recorded. Thank you!');
}

// ---- Call Paystack verify endpoint ----
$url = 'https://api.paystack.co/transaction/verify/' . rawurlencode($reference);

$result = null;
if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $secret, 'Cache-Control: no-cache'],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $result = curl_exec($ch);
    $err    = curl_error($ch);
    curl_close($ch);
    if ($result === false) {
        respond('error', 'Could not reach Paystack: ' . $err);
    }
} else {
    // Fallback to file_get_contents
    $ctx = stream_context_create(['http' => [
        'method'  => 'GET',
        'header'  => "Authorization: Bearer {$secret}\r\n",
        'timeout' => 30,
    ]]);
    $result = @file_get_contents($url, false, $ctx);
    if ($result === false) {
        respond('error', 'Could not reach Paystack (cURL not enabled).');
    }
}

$data = json_decode($result, true);
if (!isset($data['status']) || $data['status'] !== true) {
    respond('error', 'Verification failed: ' . ($data['message'] ?? 'unknown error'));
}

$tx = $data['data'] ?? [];
if (($tx['status'] ?? '') !== 'success') {
    respond('error', 'Payment was not successful (status: ' . ($tx['status'] ?? 'unknown') . ').');
}

// amount comes back in the lowest currency unit (kobo/pesewas)
$amount   = (float)($tx['amount'] ?? 0) / 100;
$currency = $tx['currency'] ?? setting($pdo, 'currency', 'GHS');
$payEmail = $tx['customer']['email'] ?? $email;

// Record it
$ins = $pdo->prepare(
    'INSERT INTO donations (name, email, phone, amount, currency, reference, message, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$ins->execute([
    mb_substr($name, 0, 150),
    mb_substr($payEmail, 0, 190),
    mb_substr($phone, 0, 40),
    $amount,
    $currency,
    $reference,
    mb_substr($note, 0, 255),
    'success',
]);

respond('success', 'Payment verified and recorded.', [
    'amount'   => $amount,
    'currency' => $currency,
]);