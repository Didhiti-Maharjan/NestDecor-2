<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];

$q = mysqli_prepare($conn, "SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.image, p.category FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ? ORDER BY c.id DESC");
mysqli_stmt_bind_param($q, "i", $user_id);
mysqli_stmt_execute($q);
$result = mysqli_stmt_get_result($q);

$items = []; $subtotal = 0;
while ($row = mysqli_fetch_assoc($result)) {
    $row['item_total'] = $row['price'] * $row['quantity'];
    $subtotal += $row['item_total'];
    $items[] = $row;
}
$shipping = $subtotal >= 29900 ? 0 : 200;
$total    = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart - NestDecor</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="page-wrap">
    <h2>My Cart</h2>

    <?php if (isset($_GET['ordered'])): ?>
        <div class="alert alert-success" style="margin-bottom:20px;">
            🎉 Order placed! Thank you for shopping with NestDecor.
            <a href="orders.php">View my orders</a>
        </div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <div style="text-align:center; padding:70px; background:var(--white); border-radius:var(--radius); border:1px solid var(--border);">
            <div style="font-size:4rem; margin-bottom:14px;">🛒</div>
            <h3 style="font-family:var(--font-heading); margin-bottom:8px;">Your cart is empty</h3>
            <p style="color:var(--text-light); margin-bottom:20px;">Add some items to get started!</p>
            <a href="products.php" class="btn btn-primary">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">

            <!-- Cart Items -->
            <div class="cart-box">
                <?php foreach ($items as $item): ?>
                <div class="cart-item">
                    <div class="cart-item-img">
                        <?php if (!empty($item['image']) && file_exists("images/" . $item['image'])): ?>
                            <img src="images/<?= htmlspecialchars($item['image']) ?>" alt="">
                        <?php else: ?>
                            🛋️
                        <?php endif; ?>
                    </div>
                    <div class="cart-item-info">
                        <h4><?= htmlspecialchars($item['name']) ?></h4>
                        <div class="price">Rs. <?= number_format($item['price'], 2) ?></div>
                    </div>
                    <form method="POST" action="cart_action.php" class="qty-ctrl">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                        <button type="submit" name="quantity" value="<?= $item['quantity'] - 1 ?>">−</button>
                        <span><?= $item['quantity'] ?></span>
                        <button type="submit" name="quantity" value="<?= $item['quantity'] + 1 ?>">+</button>
                    </form>
                    <div style="min-width:70px; text-align:right; font-weight:700;">Rs. <?= number_format($item['item_total'], 2) ?></div>
                    <a href="cart_action.php?action=remove&cart_id=<?= $item['cart_id'] ?>" class="remove-btn">
                        <i class="fas fa-trash-alt"></i>
                    </a>
                </div>
                <?php endforeach; ?>
                <div style="padding:14px 16px; border-top:1px solid var(--border);">
                    <a href="products.php" style="color:var(--primary); font-weight:700; font-size:0.85rem;">
                        ← Continue Shopping
                    </a>
                </div>
            </div>

            <!-- Summary -->
            <div class="summary-box">
                <h3>Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>Rs. <?= number_format($subtotal, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span><?= $shipping === 0 ? '<span style="color:var(--success)">Free</span>' : 'Rs. '.number_format($shipping,2) ?></span>
                </div>
                <?php if ($shipping > 0): ?>
                <p style="font-size:0.78rem; color:var(--text-light); margin-bottom:10px;">
                    Add Rs. <?= number_format(29900-$subtotal,2) ?> more for free shipping!
                </p>
                <?php endif; ?>
                <div class="summary-row total">
                    <span>Total</span>
                    <span>Rs. <?= number_format($total, 2) ?></span>
                </div>
                <form method="POST" action="checkout.php" style="margin-top:18px;">
                    <button type="submit" class="btn btn-primary" style="width:100%; padding:13px; font-size:0.95rem;">
                        Proceed to Checkout
                    </button>
                </form>
                <p style="text-align:center; font-size:0.75rem; color:var(--text-light); margin-top:10px;">
                    🔒 Secure checkout
                </p>
            </div>

        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
</body>
</html>
