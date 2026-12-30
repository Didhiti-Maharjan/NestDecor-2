<?php
session_start();
require_once 'db.php';

/* ===== SETTINGS ===== */
// true = practise with fake_gateway.php (no money, no internet). false = the real sandboxes.
const FAKE_GATEWAY     = false;

const ESEWA_PRODUCT_CODE = 'EPAYTEST';
const ESEWA_SECRET       = '8gBm/:&EnhH.1/q';   // eSewa public test key
const ESEWA_FORM_URL     = 'https://rc-epay.esewa.com.np/api/epay/main/v2/form';
const ESEWA_STATUS_URL   = 'https://rc.esewa.com.np/api/epay/transaction/status/';

const KHALTI_SECRET      = 'PASTE_YOUR_KHALTI_TEST_SECRET_KEY';
const KHALTI_API         = 'https://dev.khalti.com/api/v2/epayment/';

const PAYPAL_CLIENT_ID = 'BAA-j9-eX38ukbAhYzpAABjShcclBirHb7jaTYwTiflMtNm4W6ytW5kiVnNWFZticLCWIi438PrQnxgQWU';
const PAYPAL_SECRET    = 'EA1VYoPFieVueDGoQqcyftrcxm__0htNGASI-Oncoj-8YUb_333ZNf0wBqte2EbqLNbVaYie-DbkNaTe';
const PAYPAL_API       = 'https://api-m.sandbox.paypal.com';
const NPR_PER_USD      = 149.00;   // PayPal cannot charge NPR, so we charge USD

/* ===== HELPERS ===== */
function site_url() {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . str_replace(' ', '%20', $dir);
}

function show_message($text, $order_id = 0) {
    echo '<!DOCTYPE html><meta charset="UTF-8"><title>Payment - NestDecor</title>';
    echo '<div style="font-family:sans-serif;max-width:480px;margin:80px auto;text-align:center">';
    echo '<h2>Payment</h2><p>' . htmlspecialchars($text) . '</p>';
    if ($order_id) {
        $base = site_url() . '/payment.php?order_id=' . (int)$order_id . '&method=';
        echo '<p><a href="' . $base . 'esewa">Retry with eSewa</a> | <a href="' . $base . 'khalti">Retry with Khalti</a> | <a href="' . $base . 'paypal">Retry with PayPal</a></p>';
    }
    echo '<p><a href="' . site_url() . '/cart.php">Back to cart</a></p></div>';
    exit();
}

function to_usd($npr) {
    return number_format($npr / NPR_PER_USD, 2, '.', '');
}

function curl_json($url, $body, $headers, $userpwd = null) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers]);
    if ($userpwd) curl_setopt($ch, CURLOPT_USERPWD, $userpwd);
    $res = curl_exec($ch);
    $data = $res === false ? ['message' => curl_error($ch)] : json_decode($res, true);
    return is_array($data) ? $data : [];
}

function paypal_call($path, $body) {
    $auth = curl_json(PAYPAL_API . '/v1/oauth2/token', 'grant_type=client_credentials',
        ['Accept: application/json'], PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET);
    if (empty($auth['access_token'])) {
        return ['message' => $auth['error_description'] ?? $auth['message'] ?? 'PayPal login failed'];
    }
    return curl_json(PAYPAL_API . $path, $body,
        ['Authorization: Bearer ' . $auth['access_token'], 'Content-Type: application/json']);
}

function http_get_json($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30]);
    $res = curl_exec($ch);
    $data = $res === false ? null : json_decode($res, true);
    return is_array($data) ? $data : [];
}

function esewa_sign($message) {
    return base64_encode(hash_hmac('sha256', $message, ESEWA_SECRET, true));
}

function khalti_call($endpoint, $body) {
    return curl_json(KHALTI_API . $endpoint, json_encode($body),
        ['Authorization: Key ' . KHALTI_SECRET, 'Content-Type: application/json']);
}

function save_payment($conn, $order_id, $gateway, $ref, $amount) {
    $s = mysqli_prepare($conn, "INSERT INTO payments (order_id, gateway, ref, amount) VALUES (?,?,?,?)");
    mysqli_stmt_bind_param($s, "issd", $order_id, $gateway, $ref, $amount);
    mysqli_stmt_execute($s);
}

function find_payment($conn, $gateway, $ref) {
    $s = mysqli_prepare($conn, "SELECT p.*, o.user_id FROM payments p JOIN orders o ON o.id = p.order_id WHERE p.gateway=? AND p.ref=?");
    mysqli_stmt_bind_param($s, "ss", $gateway, $ref);
    mysqli_stmt_execute($s);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($s));
}

// Payment verified: record it, move the order to "processing", empty those cart items
function complete_payment($conn, $p, $txn_id) {
    if ($p['status'] !== 'completed') {
        $s = mysqli_prepare($conn, "UPDATE payments SET status='completed', txn_id=? WHERE id=?");
        mysqli_stmt_bind_param($s, "si", $txn_id, $p['id']);
        mysqli_stmt_execute($s);

        $s = mysqli_prepare($conn, "UPDATE orders SET status='processing' WHERE id=? AND status='pending'");
        mysqli_stmt_bind_param($s, "i", $p['order_id']);
        mysqli_stmt_execute($s);

        $s = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id=? AND product_id IN (SELECT product_id FROM order_items WHERE order_id=?)");
        mysqli_stmt_bind_param($s, "ii", $p['user_id'], $p['order_id']);
        mysqli_stmt_execute($s);
    }
    header("Location: " . site_url() . "/cart.php?ordered=1");
    exit();
}

$route = trim($_SERVER['PATH_INFO'] ?? '', '/');

/* ===== eSewa returns here ===== */
if ($route === 'esewa_success') {
    $data = json_decode(base64_decode(str_replace(' ', '+', $_GET['data'] ?? '')), true);
    if (!is_array($data) || empty($data['signed_field_names']) || empty($data['signature'])) {
        show_message('Invalid response from eSewa.');
    }
    $parts = [];
    foreach (explode(',', $data['signed_field_names']) as $f) {
        $v = $data[$f] ?? '';
        if (is_float($v) && floor($v) == $v) $v = number_format($v, 1, '.', '');
        $parts[] = "$f=$v";
    }
    if (!hash_equals(esewa_sign(implode(',', $parts)), $data['signature'])) {
        show_message('Signature check failed. Payment not accepted.');
    }
    $p = find_payment($conn, 'esewa', $data['transaction_uuid'] ?? '');
    if (!$p) show_message('Payment record not found.');

    if (FAKE_GATEWAY) complete_payment($conn, $p, 'DEMO' . $p['id']);

    $check = http_get_json(ESEWA_STATUS_URL . '?' . http_build_query([
        'product_code' => ESEWA_PRODUCT_CODE, 'total_amount' => (float)$p['amount'], 'transaction_uuid' => $p['ref']]));
    if (($check['status'] ?? '') === 'COMPLETE' && abs((float)($check['total_amount'] ?? 0) - (float)$p['amount']) < 0.01) {
        complete_payment($conn, $p, $check['ref_id'] ?? '');
    }
    show_message('eSewa has not confirmed this payment. If money was deducted, do not pay again.');
}

if ($route === 'esewa_failure') {
    show_message('eSewa payment was not completed.', (int)($_GET['order_id'] ?? 0));
}

/* ===== Khalti returns here ===== */
if ($route === 'khalti_return') {
    $p = find_payment($conn, 'khalti', $_GET['pidx'] ?? '');
    if (!$p) show_message('Payment record not found.');

    if (FAKE_GATEWAY) {
        if (($_GET['status'] ?? '') === 'Completed') complete_payment($conn, $p, 'DEMO' . $p['id']);
        show_message('Payment was not completed.', $p['order_id']);
    }
    $check = khalti_call('lookup/', ['pidx' => $p['ref']]);
    if (($check['status'] ?? '') === 'Completed' && (int)($check['total_amount'] ?? 0) === (int)round($p['amount'] * 100)) {
        complete_payment($conn, $p, $check['transaction_id'] ?? '');
    }
    show_message('Khalti payment status: ' . ($check['status'] ?? 'could not be verified') . '.', $p['order_id']);
}

/* ===== 1. PayPal returns here after the buyer approves ===== */
if ($route === 'paypal_return') {
    $token = $_GET['token'] ?? $_GET['pidx'] ?? '';   // pidx = practice mode
    $p = find_payment($conn, 'paypal', $token);
    if (!$p) show_message('Payment record not found.');
    if ($p['status'] === 'completed') complete_payment($conn, $p, $p['txn_id']);

    if (FAKE_GATEWAY) {
        if (($_GET['status'] ?? '') === 'Completed') complete_payment($conn, $p, 'DEMO' . $p['id']);
        show_message('Payment was not completed.', $p['order_id']);
    }

    // The money is only taken when we "capture" the approved order
    $res = paypal_call('/v2/checkout/orders/' . rawurlencode($token) . '/capture', '{}');
    $cap = $res['purchase_units'][0]['payments']['captures'][0] ?? [];
    if (($cap['status'] ?? '') === 'COMPLETED'
        && ($cap['amount']['currency_code'] ?? '') === 'USD'
        && ($cap['amount']['value'] ?? '') === to_usd($p['amount'])) {
        complete_payment($conn, $p, $cap['id']);
    }
    show_message('PayPal did not confirm this payment. ' . ($res['message'] ?? ''), $p['order_id']);
}

/* ===== 2. Buyer pressed cancel ===== */
if ($route === 'paypal_cancel') {
    show_message('PayPal payment was cancelled.', (int)($_GET['order_id'] ?? 0));
}

/* ===== 4. Start a payment: payment.php?order_id=5&method=esewa ===== */
if (!isset($_SESSION['user_id'])) { header("Location: " . site_url() . "/index.php"); exit(); }

$user_id  = (int)$_SESSION['user_id'];
$order_id = (int)($_GET['order_id'] ?? 0);
$method   = $_GET['method'] ?? '';

$s = mysqli_prepare($conn, "SELECT total_amount FROM orders WHERE id=? AND user_id=? AND status='pending'");
mysqli_stmt_bind_param($s, "ii", $order_id, $user_id);
mysqli_stmt_execute($s);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
if (!$order) show_message('Order not found or already paid.');
$amount = (float)$order['total_amount'];

if ($method === 'esewa') {
    $uuid = $order_id . '-' . date('ymdHis') . '-' . bin2hex(random_bytes(3));
    save_payment($conn, $order_id, 'esewa', $uuid, $amount);
    $fields = [
        'amount' => $amount, 'tax_amount' => 0, 'product_service_charge' => 0, 'product_delivery_charge' => 0,
        'total_amount'       => $amount,
        'transaction_uuid'   => $uuid,
        'product_code'       => ESEWA_PRODUCT_CODE,
        'success_url'        => site_url() . '/payment.php/esewa_success',
        'failure_url'        => site_url() . '/payment.php/esewa_failure?order_id=' . $order_id,
        'signed_field_names' => 'total_amount,transaction_uuid,product_code',
        'signature'          => esewa_sign("total_amount=$amount,transaction_uuid=$uuid,product_code=" . ESEWA_PRODUCT_CODE),
    ];
    echo '<!DOCTYPE html><meta charset="UTF-8"><p>Redirecting to eSewa...</p>';
    echo '<form id="f" method="POST" action="' . (FAKE_GATEWAY ? site_url() . '/fake_gateway.php' : ESEWA_FORM_URL) . '">';
    foreach ($fields as $name => $value) {
        echo '<input type="hidden" name="' . $name . '" value="' . htmlspecialchars($value) . '">';
    }
    echo '<button type="submit">Continue to eSewa</button></form>';
    echo '<script>document.getElementById("f").submit();</script>';
    exit();
}

if ($method === 'khalti') {
    $return = site_url() . '/payment.php/khalti_return';
    if (FAKE_GATEWAY) {
        $pidx = 'FAKE-' . bin2hex(random_bytes(8));
        $url  = site_url() . '/fake_gateway.php?' . http_build_query(['pidx' => $pidx, 'amount' => $amount, 'return_url' => $return]);
    } else {
        $res = khalti_call('initiate/', [
            'return_url'          => $return,
            'website_url'         => site_url() . '/',
            'amount'              => (int)round($amount * 100),
            'purchase_order_id'   => (string)$order_id,
            'purchase_order_name' => 'NestDecor Order #' . $order_id,
        ]);
        if (empty($res['pidx']) || empty($res['payment_url'])) {
            show_message('Could not start Khalti: ' . ($res['detail'] ?? $res['message'] ?? 'check your secret key'), $order_id);
        }
        $pidx = $res['pidx'];
        $url  = $res['payment_url'];
    }
    save_payment($conn, $order_id, 'khalti', $pidx, $amount);
    header("Location: " . $url);
    exit();
}

if ($method !== 'paypal') show_message('Unknown payment method.', $order_id);

$return = site_url() . '/payment.php/paypal_return';
$cancel = site_url() . '/payment.php/paypal_cancel?order_id=' . $order_id;

if (FAKE_GATEWAY) {
    $ref = 'FAKE-' . bin2hex(random_bytes(8));
    $url = site_url() . '/fake_gateway.php?' . http_build_query([
        'pidx' => $ref, 'amount' => $amount, 'return_url' => $return]);
} else {
    $res = paypal_call('/v2/checkout/orders', json_encode([
        'intent' => 'CAPTURE',
        'purchase_units' => [[
            'reference_id' => (string)$order_id,
            'description'  => 'NestDecor Order #' . $order_id,
            'amount'       => ['currency_code' => 'USD', 'value' => to_usd($amount)],
        ]],
        'application_context' => ['return_url' => $return, 'cancel_url' => $cancel, 'user_action' => 'PAY_NOW'],
    ]));
    $ref = $res['id'] ?? '';
    $url = '';
    foreach ($res['links'] ?? [] as $link) {
        if ($link['rel'] === 'approve' || $link['rel'] === 'payer-action') $url = $link['href'];
    }
    if (!$ref || !$url) show_message('Could not start PayPal: ' . ($res['message'] ?? 'unknown error'), $order_id);
}

save_payment($conn, $order_id, 'paypal', $ref, $amount);
header("Location: " . $url);
exit();
