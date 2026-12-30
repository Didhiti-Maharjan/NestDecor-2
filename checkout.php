<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];

// Fetch cart
$q = mysqli_prepare($conn, "SELECT c.quantity, p.id as product_id, p.name, p.price, p.image FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ? ORDER BY c.id DESC");
mysqli_stmt_bind_param($q, "i", $user_id);
mysqli_stmt_execute($q);
$result = mysqli_stmt_get_result($q);

$items = []; $subtotal = 0;
while ($row = mysqli_fetch_assoc($result)) {
    $row['item_total'] = $row['price'] * $row['quantity'];
    $subtotal += $row['item_total'];
    $items[] = $row;
}

if (empty($items)) { header("Location: cart.php"); exit(); }

$shipping = $subtotal >= 29900 ? 0 : 200;
$total    = $subtotal + $shipping;

// Fetch user info to prefill
$u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT fullname, email FROM users WHERE id=$user_id"));

// Handle form submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $city      = trim($_POST['city'] ?? '');

    if (!$full_name) $errors[] = 'Full name is required.';
    if (!$phone)     $errors[] = 'Phone number is required.';
    if (!$address)   $errors[] = 'Delivery address is required.';
    if (!$city)      $errors[] = 'City is required.';

    if (empty($errors)) {
        // Place the order
        $ord = mysqli_prepare($conn, "INSERT INTO orders (user_id, total_amount, status) VALUES (?,?,'pending')");
        mysqli_stmt_bind_param($ord, "id", $user_id, $total);
        mysqli_stmt_execute($ord);
        $order_id = mysqli_insert_id($conn);

        foreach ($items as $r) {
            $oi = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?,?,?,?)");
            mysqli_stmt_bind_param($oi, "iiid", $order_id, $r['product_id'], $r['quantity'], $r['price']);
            mysqli_stmt_execute($oi);
        }

        $method = $_POST['payment_method'] ?? 'cod';

        if (in_array($method, ['esewa', 'khalti', 'paypal'])) {
            // Cart is kept until the payment is verified in payment.php
            header("Location: payment.php?order_id=$order_id&method=$method"); exit();
        }

        $clr = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id=?");
        mysqli_stmt_bind_param($clr, "i", $user_id);
        mysqli_stmt_execute($clr);

        header("Location: cart.php?ordered=1"); exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - NestDecor</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .checkout-wrap {
            max-width: 860px;
            margin: 36px auto;
            padding: 0 20px 60px;
        }
        .checkout-wrap h2 {
            font-family: var(--font-heading);
            font-size: 1.8rem;
            color: var(--text-dark);
            margin-bottom: 6px;
        }
        .checkout-wrap .sub-title {
            color: var(--text-light);
            font-size: 0.88rem;
            margin-bottom: 28px;
        }
        .checkout-grid {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 28px;
        }
        .checkout-form-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 28px;
        }
        .checkout-form-card h3 {
            font-family: var(--font-heading);
            font-size: 1.1rem;
            margin-bottom: 20px;
            color: var(--text-dark);
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--text-mid);
            margin-bottom: 6px;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px 13px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-family: var(--font-body);
            font-size: 0.88rem;
            background: var(--bg);
            color: var(--text-dark);
            transition: border-color 0.2s;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .cod-box {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 14px 16px;
            margin-top: 20px;
            margin-bottom: 6px;
        }
        .cod-box p {
            font-size: 0.88rem;
            color: #333333;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .cod-box small {
            font-size: 0.78rem;
            color: #333333;
        }
        .order-summary-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            position: sticky;
            top: 80px;
        }
        .order-summary-card h3 {
            font-family: var(--font-heading);
            font-size: 1.1rem;
            margin-bottom: 16px;
            color: var(--text-dark);
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 8px 0;
            border-bottom: 1px solid var(--border);
            font-size: 0.85rem;
        }
        .summary-item:last-of-type { border-bottom: none; }
        .summary-item .item-name { color: var(--text-dark); font-weight: 600; flex: 1; padding-right: 10px; }
        .summary-item .item-qty  { color: var(--text-light); font-size: 0.78rem; }
        .summary-item .item-price { color: var(--text-dark); font-weight: 700; white-space: nowrap; }
        .summary-totals { margin-top: 14px; padding-top: 14px; border-top: 2px solid var(--border); }
        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            padding: 5px 0;
            color: var(--text-mid);
        }
        .summary-row.total {
            font-weight: 700;
            font-size: 1rem;
            color: var(--text-dark);
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid var(--border);
        }
        .error-list {
            background: #ffeaea;
            border: 1px solid #f5c6c6;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            color: var(--danger);
        }
        @media (max-width: 700px) {
            .checkout-grid { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="checkout-wrap">
    <h2>Order Details</h2>
    <p class="sub-title">Please fill in your delivery and contact information to complete your order.</p>

    <?php if (!empty($errors)): ?>
        <div class="error-list">
            <?php foreach ($errors as $e): ?><div>• <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
    <div class="checkout-grid">

        <!-- Left: Form -->
        <div>
            <div class="checkout-form-card">
                <h3>Delivery Information</h3>

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? $u['fullname']) ?>" placeholder="Your full name" required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="e.g. 9800000000" required>
                </div>

                <div class="form-group">
                    <label>Delivery Address</label>
                    <textarea name="address" rows="2" placeholder="Street, Tole, Ward No." required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city" value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" placeholder="e.g. Kathmandu" required>
                    </div>
                    <div class="form-group">
                        <label>Landmark <span style="font-weight:400; color:var(--text-light);">(optional)</span></label>
                        <input type="text" name="landmark" value="<?= htmlspecialchars($_POST['landmark'] ?? '') ?>" placeholder="Nearby landmark">
                    </div>
                </div>

                <div class="cod-box">
                    <p>Payment Method</p>
                    <label style="display:block; margin:8px 0; cursor:pointer;">
                        <input type="radio" name="payment_method" value="cod" checked> Cash on Delivery
                    </label>
                    <label style="display:block; margin:8px 0; cursor:pointer;">
                        <input type="radio" name="payment_method" value="paypal"> PayPal
                    </label>
                    <label style="display:block; margin:8px 0; cursor:pointer;">
                        <input type="radio" name="payment_method" value="esewa"> eSewa
                    </label>
                    <label style="display:block; margin:8px 0; cursor:pointer;">
                        <input type="radio" name="payment_method" value="khalti"> Khalti
                    </label>
                </div>
            </div>

            <div style="margin-top:16px; display:flex; gap:12px;">
                <a href="cart.php" class="btn btn-outline" style="padding:12px 24px;">Back to Cart</a>
                <button type="submit" class="btn btn-primary" style="flex:1; padding:13px; font-size:0.95rem;">Confirm Order</button>
            </div>
        </div>

        <!-- Right: Order Summary -->
        <div class="order-summary-card">
            <h3>Your Order</h3>
            <?php foreach ($items as $item): ?>
            <div class="summary-item">
                <div>
                    <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="item-qty">x<?= $item['quantity'] ?></div>
                </div>
                <div class="item-price">Rs. <?= number_format($item['item_total'], 2) ?></div>
            </div>
            <?php endforeach; ?>
            <div class="summary-totals">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>Rs. <?= number_format($subtotal, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span><?= $shipping === 0 ? 'Free' : 'Rs. '.number_format($shipping,2) ?></span>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span>Rs. <?= number_format($total, 2) ?></span>
                </div>
            </div>
        </div>

    </div>
    </form>
</div>

<?php include 'footer.php'; ?>

</body>
</html>