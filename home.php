<?php
session_start();
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NestDecor - Home</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<!-- HERO -->
<section class="hero">
    
        <div class="hero-text">
            <h1>Design Your Dream Living Space</h1>
            <p>Stylish furniture and decor to elevate your home.</p>
            <div class="hero-buttons">
                <a href="products.php" class="btn btn-primary">Shop Now</a>
                <!-- <a href="products.php?category=Decoration" class="btn btn-outline">Shop Now</a> -->
            </div>
        </div>
    
</section>

<!-- CATEGORIES
<section class="categories-section">
    <div class="section-heading">
        <span class="label">Browse by Type</span>
        <h2>Top Category</h2>
    </div>
    <div class="categories-grid">
        <a href="products.php?category=Chairs+and+Tables"           class="cat-card"><div class="cat-icon"><i class="fas fa-chair"></i></div><p>Chairs and Tables</p></a>
        <a href="products.php?category=Sofa+Set"        class="cat-card"><div class="cat-icon"><i class="fas fa-couch"></i></div><p>Sofa Set</p></a>
        <a href="products.php?category=Decoration"      class="cat-card"><div class="cat-icon"><i class="fas fa-star"></i></div><p>Decoration</p></a>
        <a href="products.php?category=Kitchenware" class="cat-card"><div class="cat-icon"><i class="fa-solid fa-kitchen-set"></i></div><p>Kitchenware</p></a>
        <a href="products.php?category=Work+Desk"       class="cat-card"><div class="cat-icon"><i class="fas fa-desktop"></i></div><p>Work Desk</p></a>
    </div>
</section> -->

<!-- TRENDING PRODUCTS -->
<section class="products-section">
    <div class="products-inner">
        <div class="section-heading">
            <span class="label" style="font-size: 1rem;">Browse our Items</span>
            <h2>Trending Products</h2>
        </div>

        <div class="filter-tabs">
            <button class="filter-tab active" onclick="filterProducts('all', this)">All</button>
            <button class="filter-tab" onclick="filterProducts('Chairs and Tables', this)">Chairs and Tables</button>
            <button class="filter-tab" onclick="filterProducts('Sofa Set', this)">Sofa Set</button>
            <button class="filter-tab" onclick="filterProducts('Decoration', this)">Decoration</button>
            <button class="filter-tab" onclick="filterProducts('Kitchenware', this)">Kitchenware</button>
            <button class="filter-tab" onclick="filterProducts('Work Desk', this)">Work Desk</button>
        </div>

        <div class="products-grid" id="productsGrid">
        <?php
        $result = mysqli_query($conn, "SELECT * FROM products ORDER BY created_at DESC LIMIT 8");
        while ($p = mysqli_fetch_assoc($result)):
        ?>
        <div class="product-card" data-category="<?= htmlspecialchars($p['category']) ?>">
            <a href="product_detail.php?id=<?= $p['id'] ?>" class="product-img-link">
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
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a href="product_detail.php?id=<?= $p['id'] ?>" class="btn btn-outline" style="flex:1; text-align:center; padding:7px;">View</a>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form method="POST" action="cart_action.php" style="flex:1;">
                            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="redirect" value="home.php">
                            <button type="submit" class="btn btn-primary" style="width:100%; padding:7px;">Add</button>
                        </form>
                    <?php else: ?>
                        <a href="index.php" class="btn btn-primary" style="flex:1; text-align:center; padding:7px;">Buy</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        </div>

        <div style="text-align:center; margin-top:28px;">
            <a href="products.php" class="btn btn-outline">View All Products</a>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>

<script>
function filterProducts(cat, btn) {
    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.product-card').forEach(card => {
        card.style.display = (cat === 'all' || card.dataset.category === cat) ? 'block' : 'none';
    });
}
</script>
</body>
</html>
