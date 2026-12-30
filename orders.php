<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$user_id = (int)$_SESSION['user_id'];

// Only this user's orders, newest first
$q = mysqli_prepare($conn, "SELECT id, total_amount, status, created_at FROM orders WHERE user_id=? ORDER BY id DESC");
mysqli_stmt_bind_param($q, "i", $user_id);
mysqli_stmt_execute($q);
$orders = mysqli_fetch_all(mysqli_stmt_get_result($q), MYSQLI_ASSOC);

$iq = mysqli_prepare($conn, "SELECT oi.quantity, oi.price, p.name, p.image FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id=?");
// A completed payment wins; otherwise take the latest attempt
$pq = mysqli_prepare($conn, "SELECT gateway, status, txn_id FROM payments WHERE order_id=? ORDER BY status='completed' DESC, id DESC LIMIT 1");

$gateways = ['esewa' => 'eSewa', 'khalti' => 'Khalti', 'paypal' => 'PayPal'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - NestDecor</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .order-card { background:var(--white); border:1px solid var(--border); border-radius:var(--radius); margin-bottom:18px; overflow:hidden; }
        .order-head, .order-foot { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding:14px 18px; }
        .order-head { border-bottom:1px solid var(--border); }
        .order-foot { border-top:1px solid var(--border); font-size:0.85rem; }
        .order-date { color:var(--text-light); font-size:0.8rem; }
        .order-status { padding:4px 12px; border-radius:20px; font-size:0.75rem; font-weight:700; text-transform:capitalize; background:#fff4d6; color:#7a5500; }
        .st-processing, .st-shipped { background:#e8f0fe; color:#1a4fa0; }
        .st-delivered, .st-completed { background:#e6f6ea; color:#1e7e34; }
        .st-cancelled { background:#ffeaea; color:#b42318; }
        .order-line { display:flex; align-items:center; gap:14px; padding:12px 18px; font-size:0.88rem; }
        .order-line img { width:56px; height:56px; object-fit:cover; border-radius:6px; }
        .order-line .name { flex:1; font-weight:600; }
        .order-line small { display:block; font-weight:400; color:var(--text-light); }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="page-wrap">
    <h2>My Orders</h2>

    <?php if (!$orders): ?>
        <div style="text-align:center; padding:60px 20px; background:var(--white); border-radius:var(--radius); border:1px solid var(--border);">
            <h3 style="font-family:var(--font-heading); margin-bottom:8px;">No orders yet</h3>
            <p style="color:var(--text-light); margin-bottom:20px;">Your orders will appear here.</p>
            <a href="products.php" class="btn btn-primary">Start Shopping</a>
        </div>
    <?php endif; ?>

    <?php foreach ($orders as $o):
        $oid = (int)$o['id'];
        mysqli_stmt_bind_param($iq, "i", $oid);
        mysqli_stmt_execute($iq);
        $lines = mysqli_fetch_all(mysqli_stmt_get_result($iq), MYSQLI_ASSOC);
        mysqli_stmt_bind_param($pq, "i", $oid);
        mysqli_stmt_execute($pq);
        $pay  = mysqli_fetch_assoc(mysqli_stmt_get_result($pq));
        $name = $pay ? ($gateways[$pay['gateway']] ?? $pay['gateway']) : '';
    ?>
    <div class="order-card">
        <div class="order-head">
            <div>
                <strong>Order #<?= $oid ?></strong>
                <div class="order-date"><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></div>
            </div>
            <span class="order-status st-<?= htmlspecialchars(strtolower($o['status'])) ?>"><?= htmlspecialchars($o['status']) ?></span>
        </div>

        <?php foreach ($lines as $l): ?>
        <div class="order-line">
            <?php if (!empty($l['image']) && file_exists("images/" . $l['image'])): ?>
                <img src="images/<?= htmlspecialchars($l['image']) ?>" alt="">
            <?php endif; ?>
            <div class="name">
                <?= htmlspecialchars($l['name']) ?>
                <small>Qty <?= (int)$l['quantity'] ?> &times; Rs. <?= number_format($l['price'], 2) ?></small>
            </div>
            <div>Rs. <?= number_format($l['price'] * $l['quantity'], 2) ?></div>
        </div>
        <?php endforeach; ?>

        <div class="order-foot">
            <div>
                <?php if (!$pay): ?>
                    No online payment
                <?php elseif ($pay['status'] === 'completed'): ?>
                    Paid with <?= htmlspecialchars($name) ?><?= $pay['txn_id'] ? ' (Ref: ' . htmlspecialchars($pay['txn_id']) . ')' : '' ?>
                <?php else: ?>
                    <?= htmlspecialchars($name) ?> payment not completed
                    <?php if ($o['status'] === 'pending'): ?>
                        &middot; <a href="payment.php?order_id=<?= $oid ?>&amp;method=<?= urlencode($pay['gateway']) ?>">Pay now</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <strong>Total: Rs. <?= number_format($o['total_amount'], 2) ?></strong>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include 'footer.php'; ?>

</body>
</html>
