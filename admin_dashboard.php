<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = mysqli_connect('localhost', 'root', '', 'nestdecor');
if (!$conn) die("DB Error: " . mysqli_connect_error());

if (!isset($_SESSION['admin_id'])) { header("Location: adminindex.php"); exit(); }

$tab = $_GET['tab'] ?? 'orders';
$msg = '';

// ---- ADD PRODUCT (with image upload) ----
if (isset($_POST['add_product'])) {
    $name  = trim($_POST['name']);
    $desc  = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $cat   = $_POST['category'];
    $img_path = '';

    // Handle image upload
    if (!empty($_FILES['image']['name'])) {
        $upload_dir = 'images/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        $ext       = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed   = ['jpg','jpeg','png','webp','gif'];

        if (!in_array($ext, $allowed)) {
            $msg = 'error|Only JPG, PNG, WEBP or GIF images are allowed.';
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $msg = 'error|Image must be smaller than 5MB.';
        } else {
            $filename  = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['image']['name']);
            $dest      = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $img_path = $filename;
            } else {
                $msg = 'error|Image upload failed. Check folder permissions.';
            }
        }
    }

    if (!$msg && $name && $price > 0) {
        $ins = mysqli_prepare($conn, "INSERT INTO products (name, description, price, category, image) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, "ssdss", $name, $desc, $price, $cat, $img_path);
        mysqli_stmt_execute($ins);
        $msg = 'success|Product added successfully!';
    } elseif (!$msg) {
        $msg = 'error|Please enter a product name and price.';
    }
    $tab = 'products';
}

// ---- DELETE PRODUCT ----
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pid = (int)$_GET['delete'];
    // Also delete image file if exists
    $pr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image FROM products WHERE id=$pid"));
    if ($pr && !empty($pr['image']) && file_exists("images/" . $pr['image'])) {
        unlink("images/" . $pr['image']);
    }
    mysqli_query($conn, "DELETE FROM products WHERE id=$pid");
    $msg = 'success|Product deleted.';
    $tab = 'products';
}

// ---- UPDATE ORDER STATUS ----
if (isset($_POST['update_status'])) {
    $oid    = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $upd    = mysqli_prepare($conn, "UPDATE orders SET status=? WHERE id=?");
    mysqli_stmt_bind_param($upd, "si", $status, $oid);
    mysqli_stmt_execute($upd);
    $msg = 'success|Order status updated.';
    $tab = 'orders';
}

// Stats
$total_products = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM products"))['c'];
$total_orders   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM orders"))['c'];
$total_users    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users"))['c'];
$total_revenue  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as s FROM orders o WHERE o.status <> 'cancelled'
    AND (NOT EXISTS (SELECT 1 FROM payments p WHERE p.order_id = o.id)
         OR EXISTS (SELECT 1 FROM payments p WHERE p.order_id = o.id AND p.status = 'completed'))"))['s'] ?? 0;

$msg_type = $msg_text = '';
if ($msg) { [$msg_type, $msg_text] = explode('|', $msg, 2); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - NestDecor</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .img-preview { width:80px; height:80px; object-fit:cover; border-radius:8px; border:1px solid var(--border); }
        .img-placeholder { width:80px; height:80px; background:var(--section-bg); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:1.8rem; border:1px solid var(--border); }
        .order-items-list { font-size:0.78rem; color:var(--text-mid); margin-top:4px; }
        .order-items-list span { display:inline-block; background:var(--section-bg); border-radius:4px; padding:2px 7px; margin:2px 2px 0 0; }
        .upload-area { border:2px dashed var(--border); border-radius:8px; padding:20px; text-align:center; cursor:pointer; transition:border-color 0.2s; background:var(--bg); }
        .upload-area:hover { border-color:var(--primary); }
        .upload-area input[type=file] { display:none; }
        .upload-area label { cursor:pointer; display:block; }
        #img-preview-box { margin-top:12px; display:none; }
        #img-preview-box img { max-height:120px; border-radius:8px; border:1px solid var(--border); }
    </style>
</head>
<body>
<div class="admin-page">

    <!-- Header -->
    <div class="admin-header">
        <div class="logo">Nest<span>Decor</span> <span style="font-size:0.72rem; font-family:var(--font-body); color:var(--text-light); font-weight:700; letter-spacing:1px; margin-left:6px;">ADMIN</span></div>
        <div class="admin-header-right">
            <span><i class="fas fa-user-shield" style="color:var(--primary); margin-right:5px;"></i><?= htmlspecialchars($_SESSION['admin_user']) ?></span>
            <a href="home.php"><i class="fas fa-store" style="margin-right:4px;"></i>View Store</a>
            <a href="admin_logout.php"><i class="fas fa-sign-out-alt" style="margin-right:4px;"></i>Logout</a>
        </div>
    </div>

    <!-- Tabs -->
    <div class="admin-tabs">
        <a href="?tab=orders"   class="admin-tab-btn <?= $tab==='orders'   ?'active':'' ?>"><i class="fas fa-shopping-bag" style="margin-right:6px;"></i>Orders</a>
        <a href="?tab=products" class="admin-tab-btn <?= $tab==='products' ?'active':'' ?>"><i class="fas fa-box" style="margin-right:6px;"></i>Products</a>
        <a href="?tab=add"      class="admin-tab-btn <?= $tab==='add'      ?'active':'' ?>"><i class="fas fa-plus" style="margin-right:6px;"></i>Add Product</a>
    </div>

    <div class="admin-body">

        <?php if ($msg_text): ?>
            <div class="alert alert-<?= $msg_type==='success'?'success':'error' ?>" style="margin-bottom:20px;">
                <?= $msg_type==='success'?'✅':'❌' ?> <?= htmlspecialchars($msg_text) ?>
            </div>
        <?php endif; ?>

        <!-- ===== ORDERS TAB ===== -->
        <?php if ($tab === 'orders'): ?>
        <div class="admin-card">
            <div class="admin-card-header"><h3>All Orders</h3></div>
            <?php
            $orders = mysqli_query($conn, "
                SELECT o.id, o.total_amount, o.status, o.created_at, u.fullname, u.email
                FROM orders o JOIN users u ON o.user_id = u.id
                ORDER BY o.created_at DESC
            ");
            ?>
            <?php if (mysqli_num_rows($orders) === 0): ?>
                <div style="padding:40px; text-align:center; color:var(--text-light);">
                    <div style="font-size:3rem; margin-bottom:10px;">📦</div>
                    <p>No orders yet.</p>
                </div>
            <?php else: ?>
            <table class="simple-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Items Ordered</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Update</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($o = mysqli_fetch_assoc($orders)):
                    $oi_q = mysqli_prepare($conn, "
                        SELECT p.name, oi.quantity
                        FROM order_items oi JOIN products p ON oi.product_id = p.id
                        WHERE oi.order_id = ?
                    ");
                    mysqli_stmt_bind_param($oi_q, "i", $o['id']);
                    mysqli_stmt_execute($oi_q);
                    $oi_res = mysqli_stmt_get_result($oi_q);
                    $item_labels = [];
                    while ($oi = mysqli_fetch_assoc($oi_res)) {
                        $item_labels[] = htmlspecialchars($oi['name']) . ' x' . $oi['quantity'];
                    }
                ?>
                <tr>
                    <td>#<?= $o['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($o['fullname']) ?></strong><br>
                        <small style="color:var(--text-light);"><?= htmlspecialchars($o['email']) ?></small>
                    </td>
                    <td>
                        <?php foreach ($item_labels as $lbl): ?>
                            <span style="display:inline-block; background:var(--section-bg); border-radius:4px; padding:2px 8px; margin:2px 2px 0 0; font-size:0.78rem; color:var(--text-mid);"><?= $lbl ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td>Rs. <?= number_format($o['total_amount'], 2) ?></td>
                    <td>
                        <?php
                        // Latest payment for this order; a completed one wins
                        $oid = (int)$o['id'];
                        $pay = mysqli_fetch_assoc(mysqli_query($conn, "SELECT gateway, status, txn_id FROM payments WHERE order_id=$oid ORDER BY status='completed' DESC, id DESC LIMIT 1"));
                        if (!$pay): ?>
                            Cash on Delivery
                        <?php else: ?>
                            <strong><?= ['esewa' => 'eSewa', 'khalti' => 'Khalti', 'paypal' => 'PayPal'][$pay['gateway']] ?? 'Online' ?></strong><br>
                            <small><?= $pay['status'] === 'completed' ? 'Paid: ' . htmlspecialchars($pay['txn_id']) : 'Not paid' ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= $o['status']==='delivered'?'badge-success':($o['status']==='cancelled'?'badge-danger':'badge-warning') ?>">
                            <?= ucfirst($o['status']) ?>
                        </span>
                    </td>
                    <td><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                    <td>
                        <form method="POST" style="display:flex; gap:6px; align-items:center;">
                            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                            <select name="status" style="padding:5px 8px; border:1px solid var(--border); border-radius:6px; font-size:0.78rem; background:var(--bg);">
                                <option value="pending"    <?= $o['status']==='pending'   ?'selected':'' ?>>Pending</option>
                                <option value="processing" <?= $o['status']==='processing'?'selected':'' ?>>Processing</option>
                                <option value="delivered"  <?= $o['status']==='delivered' ?'selected':'' ?>>Delivered</option>
                                <option value="cancelled"  <?= $o['status']==='cancelled' ?'selected':'' ?>>Cancelled</option>
                            </select>
                            <button type="submit" name="update_status" class="btn btn-primary" style="padding:5px 12px; font-size:0.78rem;">Save</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- ===== PRODUCTS TAB ===== -->
        <?php elseif ($tab === 'products'): ?>
        <div class="admin-card">
            <div class="admin-card-header">
                <h3>All Products (<?= $total_products ?>)</h3>
                <a href="?tab=add" class="btn btn-primary" style="padding:7px 16px; font-size:0.82rem;">+ Add New</a>
            </div>
            <table class="simple-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $prods = mysqli_query($conn, "SELECT * FROM products ORDER BY created_at DESC");
                while ($p = mysqli_fetch_assoc($prods)):
                ?>
                <tr>
                    <td>
                        <?php if (!empty($p['image']) && file_exists("images/" . $p['image'])): ?>
                            <img src="images/<?= htmlspecialchars($p['image']) ?>" class="img-preview" alt="">
                        <?php else: ?>
                            <div class="img-placeholder">🛋️</div>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= htmlspecialchars($p['name']) ?></strong><br>
                        <small style="color:var(--text-light);"><?= htmlspecialchars(substr($p['description'],0,50)) ?>...</small>
                    </td>
                    <td><span class="badge badge-warning"><?= htmlspecialchars($p['category']) ?></span></td>
                    <td>Rs. <?= number_format($p['price'], 2) ?></td>
                    <td>
                        <a href="?tab=products&delete=<?= $p['id'] ?>"
                           class="btn btn-danger"
                           style="padding:5px 12px; font-size:0.78rem;"
                           onclick="return confirm('Delete this product?')">
                           🗑 Delete
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- ===== ADD PRODUCT TAB ===== -->
        <?php elseif ($tab === 'add'): ?>
        <div class="admin-card">
            <div class="admin-card-header"><h3>Add New Product</h3></div>
            <div class="add-form">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Product Name *</label>
                        <input type="text" name="name" placeholder="e.g. Wooden Chair" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="3" placeholder="Brief product description..."></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Price (Rs.) *</label>
                            <input type="number" name="price" step="0.01" min="0" placeholder="0.00" required>
                        </div>
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category">
                                <option value="Chairs and Tables">Chairs and Tables</option>
                                <option value="Sofa Set">Sofa Set</option>
                                <option value="Decoration">Decoration</option>
                                <option value="Kitchenware">Kitchenware</option>
                                <option value="Work Desk">Work Desk</option>
                            </select>
                        </div>
                    </div>

                    <!-- Image Upload -->
                    <div class="form-group">
                        <label>Product Image</label>
                        <div class="upload-area" onclick="document.getElementById('imgInput').click()">
                            <label>
                                <div style="font-size:2rem; margin-bottom:8px;">📷</div>
                                <div style="font-weight:700; color:var(--primary); font-size:0.88rem;">Click to upload image</div>
                                <div style="font-size:0.78rem; color:var(--text-light); margin-top:4px;">JPG, PNG, WEBP — max 5MB</div>
                            </label>
                            <input type="file" id="imgInput" name="image" accept="image/*" onchange="previewImage(this)">
                        </div>
                        <div id="img-preview-box">
                            <img id="img-preview" src="" alt="Preview">
                            <p style="font-size:0.78rem; color:var(--text-light); margin-top:6px;">Image preview</p>
                        </div>
                    </div>

                    <button type="submit" name="add_product" class="btn btn-primary" style="padding:11px 28px;">
                        + Add Product
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('img-preview').src = e.target.result;
            document.getElementById('img-preview-box').style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>
