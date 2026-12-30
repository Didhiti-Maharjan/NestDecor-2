<?php
// DEMO mobile banking screen. Stands in for eSewa, Khalti and PayPal. No real money. Delete before going live.
session_start();

// Works only while FAKE_GATEWAY is true in payment.php
$settings = file_get_contents(__DIR__ . '/payment.php');
if (!preg_match('/^const FAKE_GATEWAY\s*=\s*true;/m', $settings)) die('Fake gateway is switched off.');

preg_match("/^const ESEWA_SECRET\s*=\s*'([^']+)'/m", $settings, $m);
$secret = $m[1];

const DEMO_MOBILE  = '9800000000';
const DEMO_PIN     = '1234';
const DEMO_BALANCE = 100000;

function go($url) { header("Location: $url"); exit(); }

/* ---- A new payment arriving from payment.php ---- */
if (isset($_POST['transaction_uuid'])) {            // eSewa
    $data = [
        'transaction_code'   => 'DEMO' . strtoupper(bin2hex(random_bytes(3))),
        'status'             => 'COMPLETE',
        'total_amount'       => $_POST['total_amount'],
        'transaction_uuid'   => $_POST['transaction_uuid'],
        'product_code'       => $_POST['product_code'],
        'signed_field_names' => 'transaction_code,status,total_amount,transaction_uuid,product_code,signed_field_names',
    ];
    $parts = [];
    foreach ($data as $k => $v) $parts[] = "$k=$v";
    $data['signature'] = base64_encode(hash_hmac('sha256', implode(',', $parts), $secret, true));
    $_SESSION['demo_pay'] = [
        'amount' => (float)$_POST['total_amount'], 'step' => 'login',
        'pay'    => $_POST['success_url'] . '?data=' . urlencode(base64_encode(json_encode($data))),
        'cancel' => $_POST['failure_url'],
    ];
    go('fake_gateway.php');
}
if (isset($_GET['pidx'])) {                         // Khalti and PayPal
    $back = $_GET['return_url'] . '?pidx=' . urlencode($_GET['pidx']);
    $_SESSION['demo_pay'] = [
        'amount' => (float)$_GET['amount'], 'step' => 'login',
        'pay'    => $back . '&status=Completed',
        'cancel' => $back . '&status=Cancelled',
    ];
    go('fake_gateway.php');
}

/* ---- Steps: login -> confirm -> otp ---- */
if (empty($_SESSION['demo_pay'])) die('No payment in progress. Start again from checkout.');
$p = &$_SESSION['demo_pay'];
$error = '';
$action = $_POST['action'] ?? '';

if ($action === 'cancel') { $url = $p['cancel']; unset($_SESSION['demo_pay']); go($url); }

if ($action === 'login' && $p['step'] === 'login') {
    if (($_POST['mobile'] ?? '') === DEMO_MOBILE && ($_POST['pin'] ?? '') === DEMO_PIN) $p['step'] = 'confirm';
    else $error = 'Wrong mobile number or PIN.';
} elseif ($action === 'confirm' && $p['step'] === 'confirm') {
    if ($p['amount'] > DEMO_BALANCE) $error = 'Insufficient balance.';
    else { $p['otp'] = (string)random_int(100000, 999999); $p['step'] = 'otp'; }
} elseif ($action === 'otp' && $p['step'] === 'otp') {
    if (($_POST['otp'] ?? '') === $p['otp']) { $url = $p['pay']; unset($_SESSION['demo_pay']); go($url); }
    $error = 'Wrong OTP. Try again.';
}
?>
<!DOCTYPE html>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PracticePay (Demo)</title>
<style>
body{font-family:sans-serif;background:#eef1f4;margin:0;padding:30px}
.phone{max-width:340px;margin:auto;background:#fff;border:8px solid #222;border-radius:32px;overflow:hidden}
.top{background:#1d4e89;color:#fff;text-align:center;padding:16px}
.body{padding:20px;text-align:center}
input,button{width:100%;box-sizing:border-box;padding:12px;margin:6px 0;border-radius:8px;border:1px solid #bbb;font-size:15px}
button{background:#1d4e89;color:#fff;border:0;cursor:pointer}
button.grey{background:#ddd;color:#222}
.hint{font-size:12px;color:#666}
.err{color:#b00020}
</style>
<div class="phone">
  <div class="top"><b>PracticePay</b><br><small>DEMO bank - no real money</small></div>
  <div class="body">
    <h2>Rs. <?= number_format($p['amount'], 2) ?></h2>
    <p>Pay to: NestDecor</p>
    <?php if ($error): ?><p class="err"><?= $error ?></p><?php endif; ?>
    <form method="POST">
    <?php if ($p['step'] === 'login'): ?>
      <input name="mobile" placeholder="Mobile number">
      <input name="pin" type="password" placeholder="PIN">
      <button name="action" value="login">Log in</button>
      <p class="hint">Demo number <?= DEMO_MOBILE ?>, PIN <?= DEMO_PIN ?></p>
    <?php elseif ($p['step'] === 'confirm'): ?>
      <p>Balance: Rs. <?= number_format(DEMO_BALANCE, 2) ?></p>
      <button name="action" value="confirm">Confirm payment</button>
    <?php else: ?>
      <p class="hint">Demo SMS: your OTP is <b><?= $p['otp'] ?></b></p>
      <input name="otp" placeholder="Enter 6-digit OTP" maxlength="6">
      <button name="action" value="otp">Verify and pay</button>
    <?php endif; ?>
      <button class="grey" name="action" value="cancel">Cancel</button>
    </form>
  </div>
</div>