<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = mysqli_connect('localhost', 'root', '', 'nestdecor');
if (!$conn) {
    die("<p style='color:red;padding:20px;font-family:sans-serif;'>DB Error: " . mysqli_connect_error() . "</p>");
}

if (isset($_SESSION['admin_id'])) { header("Location: admin_dashboard.php"); exit(); }

$error = '';

if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = mysqli_prepare($conn, "SELECT * FROM admins WHERE email = ? AND password = ?");
    mysqli_stmt_bind_param($stmt, "ss", $email, $password);
    mysqli_stmt_execute($stmt);
    $admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($admin) {
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_user'] = $admin['email'];
        header("Location: admin_dashboard.php");
        exit();
    } else {
        $error = "Wrong email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - NestDecor</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-box">

        <div class="auth-top">
            <div class="logo">Nest<span>Decor</span></div>
            <p>Admin Panel</p>
        </div>

        <div class="auth-body">

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="Admin email" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Admin password" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary full-btn">Login</button>
            </form>

            <div style="text-align:center; margin-top:14px; font-size:0.82rem;">
                <a href="index.php" style="color:var(--primary);">← Back to Store</a>
            </div>

        </div>
    </div>
</div>
</body>
</html>
