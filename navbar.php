<?php
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $cq = mysqli_prepare($conn, "SELECT SUM(quantity) as t FROM cart WHERE user_id = ?");
    mysqli_stmt_bind_param($cq, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($cq);
    $cr = mysqli_stmt_get_result($cq);
    $cd = mysqli_fetch_assoc($cr);
    $cart_count = $cd['t'] ?? 0;
}
$cur = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="nav-container">
        <a href="home.php" class="logo">Nest<span>Decor</span></a>
        <ul class="nav-links">
            <li><a href="home.php"     class="<?= $cur==='home.php'     ?'active':'' ?>">Home</a></li>
            <li><a href="products.php" class="<?= $cur==='products.php' ?'active':'' ?>">Shop</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
            <li><a href="orders.php"   class="<?= $cur==='orders.php'   ?'active':'' ?>">My Orders</a></li>
            <?php endif; ?>
            <li><a href="contact.php"  class="<?= $cur==='contact.php'  ?'active':'' ?>">Contact</a></li>
        </ul>
        <div class="nav-icons">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="cart.php">
                    <i class="fas fa-shopping-cart"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?= $cart_count ?></span>
                    <?php endif; ?>
                </a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i></a>
                <span class="nav-user">Hi, <?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?></span>
            <?php else: ?>
                <a href="index.php"><i class="fas fa-user"></i></a>
                <a href="cart.php"><i class="fas fa-shopping-cart"></i></a>
            <?php endif; ?>
        </div>
    </div>
</nav>
