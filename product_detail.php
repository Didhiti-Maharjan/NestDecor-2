<?php
session_start();
require_once 'db.php';

// Get product ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { header("Location: products.php"); exit(); }

// Fetch product
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$p = mysqli_fetch_assoc($result);

if (!$p) { header("Location: products.php"); exit(); }

// Fetch related products (same category, different product)
$rel = mysqli_prepare($conn, "SELECT * FROM products WHERE category = ? AND id != ? LIMIT 4");
mysqli_stmt_bind_param($rel, "si", $p['category'], $id);
mysqli_stmt_execute($rel);
$related = mysqli_stmt_get_result($rel);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($p['name']) ?> - NestDecor</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .detail-wrap {
            max-width: 1000px;
            margin: 36px auto;
            padding: 0 20px;
        }
        .breadcrumb {
            font-size: 0.82rem;
            color: var(--text-light);
            margin-bottom: 20px;
        }
        .breadcrumb a { color: var(--primary); }
        .breadcrumb span { margin: 0 6px; }

        .detail-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 36px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            margin-bottom: 40px;
        }
        .detail-img {
            background: var(--section-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 360px;
            font-size: 6rem;
        }
        .detail-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            min-height: 360px;
        }
        .detail-info {
            padding: 32px 28px 32px 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .detail-info .cat-tag {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--primary);
            margin-bottom: 8px;
        }
        .detail-info h1 {
            font-family: var(--font-heading);
            font-size: 1.8rem;
            color: var(--text-dark);
            margin-bottom: 12px;
            line-height: 1.25;
        }
        .detail-info .price {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 16px;
        }
        .detail-info .desc {
            font-size: 0.9rem;
            color: var(--text-mid);
            line-height: 1.7;
            margin-bottom: 24px;
            border-top: 1px solid var(--border);
            padding-top: 16px;
        }
        .detail-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .detail-actions .btn {
            flex: 1;
            text-align: center;
            padding: 12px;
            font-size: 0.92rem;
        }
        .detail-meta {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            font-size: 0.82rem;
            color: var(--text-light);
        }
        .detail-meta span { color: var(--text-dark); font-weight: 700; }

        .related-section h3 {
            font-family: var(--font-heading);
            font-size: 1.4rem;
            margin-bottom: 20px;
            color: var(--text-dark);
        }

        @media (max-width: 700px) {
            .detail-layout { grid-template-columns: 1fr; }
            .detail-info { padding: 20px; }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<?php if (isset($_GET['added'])): ?>
<div style="background:#eaf7ef; color:var(--success); text-align:center; padding:11px; font-weight:700; font-size:0.88rem; border-bottom:1px solid #b3e6c5;">
    ✅ Added to cart! <a href="cart.php" style="color:var(--success); text-decoration:underline;">View Cart</a>
</div>
<?php endif; ?>

<div class="detail-wrap">

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="home.php">Home</a>
        <span>›</span>
        <a href="products.php">Shop</a>
        <span>›</span>
        <a href="products.php?category=<?= urlencode($p['category']) ?>"><?= htmlspecialchars($p['category']) ?></a>
        <span>›</span>
        <?= htmlspecialchars($p['name']) ?>
    </div>

    <!-- Product Detail -->
    <div class="detail-layout">

        <!-- Image -->
        <div class="detail-img">
            <?php if (!empty($p['image']) && file_exists("images/" . $p['image'])): ?>
                <img src="images/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
            <?php else: ?>
                🛋️
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="detail-info">
            <div class="cat-tag"><?= htmlspecialchars($p['category']) ?></div>
            <h1><?= htmlspecialchars($p['name']) ?></h1>
            <div class="price">Rs. <?= number_format($p['price'], 2) ?></div>

            <div class="desc">
                <?= !empty($p['description']) ? nl2br(htmlspecialchars($p['description'])) : 'No description available for this product.' ?>
            </div>

            <!-- Action Buttons -->
            <div class="detail-actions">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <form method="POST" action="cart_action.php" style="flex:1; display:flex; flex-direction:column; gap:10px;">
                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="redirect" value="product_detail.php?id=<?= $p['id'] ?>&added=1">
                        <div style="display:flex; align-items:center; gap:12px; border:1px solid var(--border); border-radius:6px; padding:8px 14px; width:fit-content;">
                            <label style="font-size:0.85rem; font-weight:700; color:var(--text-mid);">Quantity</label>
                            <button type="button" onclick="changeQty(-1)" style="width:30px; height:30px; border:1px solid var(--border); border-radius:4px; background:var(--section-bg); cursor:pointer; font-size:1.1rem; font-weight:700;">−</button>
                            <input type="number" id="qty-input" name="quantity" value="1" min="1" max="99" style="width:40px; text-align:center; border:none; font-size:1rem; font-weight:700; background:transparent;">
                            <button type="button" onclick="changeQty(1)" style="width:30px; height:30px; border:1px solid var(--border); border-radius:4px; background:var(--section-bg); cursor:pointer; font-size:1.1rem; font-weight:700;">+</button>
                        </div>
                        <div style="display:flex; gap:10px;">
                            <button type="submit" class="btn btn-primary" style="flex:1; padding:12px;">Add to Cart</button>
                            <a href="cart.php" class="btn btn-outline" style="flex:1; text-align:center; padding:12px;">View Cart</a>
                        </div>
                    </form>
                <?php else: ?>
                    <a href="index.php" class="btn btn-primary">Login to Buy</a>
                    <a href="products.php" class="btn btn-outline">Back to Shop</a>
                <?php endif; ?>
            </div>

            <!-- Meta Info -->
            <div class="detail-meta">
                <p>Category: <span><?= htmlspecialchars($p['category']) ?></span></p>
                <p style="margin-top:6px;">Free delivery on orders above Rs. 29,900</p>
            </div>
        </div>

    </div>

    <!-- Related Products -->
    <?php if (mysqli_num_rows($related) > 0): ?>
    <div class="related-section">
        <h3>You Might Also Like</h3>
        <div class="products-grid">
        <?php while ($r = mysqli_fetch_assoc($related)): ?>
            <div class="product-card">
                <a href="product_detail.php?id=<?= $r['id'] ?>">
                    <div class="product-img">
                        <?php if (!empty($r['image']) && file_exists("images/" . $r['image'])): ?>
                            <img src="images/<?= htmlspecialchars($r['image']) ?>" alt="<?= htmlspecialchars($r['name']) ?>">
                        <?php else: ?>
                            🛋️
                        <?php endif; ?>
                    </div>
                </a>
                <div class="product-info">
                    <div class="cat-tag"><?= htmlspecialchars($r['category']) ?></div>
                    <h3><a href="product_detail.php?id=<?= $r['id'] ?>" style="color:inherit;"><?= htmlspecialchars($r['name']) ?></a></h3>
                    <div class="price">Rs. <?= number_format($r['price'], 2) ?></div>
                    <a href="product_detail.php?id=<?= $r['id'] ?>" class="btn btn-outline" style="width:100%; text-align:center; padding:8px; font-size:0.82rem;">View Details</a>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include 'footer.php'; ?>

<script>
function changeQty(delta) {
    const input = document.getElementById('qty-input');
    let val = parseInt(input.value) + delta;
    if (val < 1) val = 1;
    if (val > 99) val = 99;
    input.value = val;
}
</script>
</body>
</html>
