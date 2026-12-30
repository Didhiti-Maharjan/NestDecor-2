<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) { header("Location: home.php"); exit(); }

$error = $success = '';
$active = 'login';

// LOGIN
if (isset($_POST['login'])) {
    $active = 'login';
    $email  = trim($_POST['email']);
    $pass   = $_POST['password'];

    if (!$email || !$pass) {
        $error = "Please fill in all fields.";
    } else {
        $s = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($s, "s", $email);
        mysqli_stmt_execute($s);
        $r = mysqli_stmt_get_result($s);
        $u = mysqli_fetch_assoc($r);

        if ($u && $u['password'] === $pass) {
            $_SESSION['user_id']   = $u['id'];
            $_SESSION['user_name'] = $u['fullname'];
            header("Location: home.php"); exit();
        } else {
            $error = "Wrong email or password.";
        }
    }
}

// SIGNUP
if (isset($_POST['signup'])) {
    $active   = 'signup';
    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $pass     = $_POST['password'];
    $confirm  = $_POST['confirm'];

    if (!$fullname || !$email || !$pass || !$confirm) {
        $error = "Please fill in all fields.";
    } elseif ($pass !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $chk = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($chk, "s", $email);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);

        if (mysqli_stmt_num_rows($chk) > 0) {
            $error = "Email already registered. Please login.";
        } else {
            $ins = mysqli_prepare($conn, "INSERT INTO users (fullname, email, password) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($ins, "sss", $fullname, $email, $pass);
            if (mysqli_stmt_execute($ins)) {
                $success = "Account created! You can now login.";
                $active  = 'login';
            } else {
                $error = "Something went wrong. Try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NestDecor - Login</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-box">

        <div class="auth-top">
            <div class="logo">Nest<span>Decor</span></div>
            <p>Your home, beautifully decorated</p>
        </div>

        <div class="auth-tabs">
            <button class="auth-tab <?= $active==='login' ?'active':'' ?>" onclick="showTab('login')">Login</button>
            <button class="auth-tab <?= $active==='signup'?'active':'' ?>" onclick="showTab('signup')">Sign Up</button>
        </div>

        <div class="auth-body">

            <?php if ($error):   ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

            <!-- Login Form -->
            <div id="tab-login" style="display:<?= $active==='login'?'block':'none' ?>">
                <form method="POST">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="you@email.com" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Your password" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary full-btn">Login</button>
                </form>
                <div class="auth-switch">No account? <a href="#" onclick="showTab('signup')">Sign Up</a></div>
            </div>

            <!-- Signup Form -->
            <div id="tab-signup" style="display:<?= $active==='signup'?'block':'none' ?>">
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" placeholder="Your full name" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="you@email.com" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Choose a password" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm" placeholder="Repeat password" required>
                    </div>
                    <button type="submit" name="signup" class="btn btn-primary full-btn">Create Account</button>
                </form>
                <div class="auth-switch">Have an account? <a href="#" onclick="showTab('login')">Login</a></div>
            </div>

        </div>

        <div style="text-align:center; padding:12px; border-top:1px solid var(--border); font-size:0.78rem; color:var(--text-light);">
            Admin? <a href="adminindex.php" style="color:var(--primary); font-weight:700;">Admin Login</a>
        </div>

    </div>
</div>

<script>
function showTab(tab) {
    document.getElementById('tab-login').style.display  = tab==='login'  ? 'block' : 'none';
    document.getElementById('tab-signup').style.display = tab==='signup' ? 'block' : 'none';
    document.querySelectorAll('.auth-tab').forEach((el,i)=>{
        el.classList.toggle('active', (i===0&&tab==='login')||(i===1&&tab==='signup'));
    });
}
</script>
</body>
</html>
