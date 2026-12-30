<?php
session_start();
require_once 'db.php';

$search   = isset($_GET['search'])   ? trim($_GET['search'])   : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';

$where = []; $params = []; $types = '';
if ($search)   { $where[] = "(name LIKE ? OR description LIKE ?)"; $like = "%$search%"; $params[] = $like; $params[] = $like; $types .= 'ss'; }
if ($category) { $where[] = "category = ?"; $params[] = $category; $types .= 's'; }

$sql = "SELECT * FROM products" . ($where ? " WHERE " . implode(" AND ", $where) : "") . " ORDER BY created_at DESC";
if ($params) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}

$cats = mysqli_query($conn, "SELECT DISTINCT category FROM products ORDER BY category");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop - NestDecor</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<?php if (isset($_GET['added'])): ?>
<div style="background:#eaf7ef; color:var(--success); text-align:center; padding:11px; font-weight:700; font-size:0.88rem; border-bottom:1px solid #b3e6c5;">
    ✅ Added to cart! <a href="cart.php" style="color:var(--success); text-decoration:underline;">View Cart</a>
</div>
<?php endif; ?>

<div class="products-page">

    <div class="products-page-top">
        <h2><?= $category ? htmlspecialchars($category) : ($search ? 'Results for "'.$search.'"' : 'All Products') ?></h2>
        <form method="GET" action="products.php" class="search-form">
            <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
            <?php if ($category): ?><input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>"><?php endif; ?>
            <button type="submit" class="btn btn-primary" style="padding:9px 16px;"><i class="fas fa-search"></i></button>
        </form>
    </div>

    <!-- Category tabs -->
    <div class="filter-tabs" style="justify-content:flex-start; margin-bottom:24px;">
        <a href="products.php" class="filter-tab <?= !$category?'active':'' ?>">All</a>
        <?php while ($c = mysqli_fetch_assoc($cats)): ?>
            <a href="products.php?category=<?= urlencode($c['category']) ?>"
               class="filter-tab <?= $category===$c['category']?'active':'' ?>">
               <?= htmlspecialchars($c['category']) ?>
            </a>
        <?php endwhile; ?>
    </div>

    <?php if (mysqli_num_rows($result) === 0): ?>
        <div style="text-align:center; padding:60px; color:var(--text-light);">
            <div style="font-size:3.5rem; margin-bottom:14px;">🔍</div>
            <h3 style="font-family:var(--font-heading);">No products found</h3>
            <p style="margin-top:8px;"><a href="products.php" style="color:var(--primary);">Browse all products</a></p>
        </div>
    <?php else: ?>
        <div class="products-grid">
        <?php while ($p = mysqli_fetch_assoc($result)): ?>
            <div class="product-card">
                <a href="product_detail.php?id=<?= $p['id'] ?>">
                    <div class="product-img">
                        <?php if (!empty($p['image']) && file_exists("images/" . $p['image'])): ?>
                            <img src="images/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                        <?php else: ?>
                            🛋️
                        <?php endif; ?>
                    </div>
                </a>
                <div class="product-info">
                    <div class="cat-tag"><?= htmlspecialchars($p['category']) ?></div>
                    <h3><a href="product_detail.php?id=<?= $p['id'] ?>" style="color:inherit;"><?= htmlspecialchars($p['name']) ?></a></h3>
                    <div class="price">Rs. <?= number_format($p['price'], 2) ?></div>
                    <a href="product_detail.php?id=<?= $p['id'] ?>" class="btn btn-outline" style="width:100%; text-align:center; padding:8px; font-size:0.82rem; margin-top:10px; display:block;">View Details</a>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>

</body>
</html>
