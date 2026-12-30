<?php
session_start();
require_once 'db.php';

$sent = false;
$error = '';

if (isset($_POST['send'])) {
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $message = trim($_POST['message']);

    if (!$name || !$email || !$message) {
        $error = "Please fill in all fields.";
    } else {
        // In a real project you would send an email here.
        // For now just show success message.
        $sent = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - NestDecor</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .contact-wrap {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 28px;
        }
        .contact-info {
            background: var(--section-bg);
            border-radius: var(--radius);
            padding: 32px;
            border: 1px solid var(--border);
        }
        .contact-info h3 {
            font-family: var(--font-heading);
            font-size: 1.4rem;
            margin-bottom: 20px;
        }
        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 20px;
        }
        .contact-item .icon {
            width: 40px; height: 40px;
            background: var(--primary);
            color: #fff;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .contact-item h4 { font-size: 0.85rem; font-weight: 700; margin-bottom: 2px; }
        .contact-item p  { font-size: 0.82rem; color: var(--text-mid); }

        .contact-form {
            background: var(--white);
            border-radius: var(--radius);
            padding: 32px;
            border: 1px solid var(--border);
        }
        .contact-form h3 {
            font-family: var(--font-heading);
            font-size: 1.4rem;
            margin-bottom: 20px;
        }

        @media (max-width: 650px) {
            .contact-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="contact-wrap">

    <div style="margin-bottom:24px;">
        <h2 style="font-family:var(--font-heading); font-size:1.8rem;">Contact Us</h2>
        <p style="color:var(--text-mid); margin-top:4px; font-size:0.9rem;">We would love to hear from you. Send us a message!</p>
    </div>

    <div class="contact-grid">

        <!-- Contact Info -->
        <div class="contact-info">
            <h3>Get in Touch</h3>

            <div class="contact-item">
                <div class="icon"><i class="fas fa-map-marker-alt"></i></div>
                <div>
                    <h4>Address</h4>
                    <p>Kathmandu, Nepal</p>
                </div>
            </div>

            <div class="contact-item">
                <div class="icon"><i class="fas fa-phone"></i></div>
                <div>
                    <h4>Phone</h4>
                    <p>+977 9800000000</p>
                </div>
            </div>

            <div class="contact-item">
                <div class="icon"><i class="fas fa-envelope"></i></div>
                <div>
                    <h4>Email</h4>
                    <p>hello@nestdecor.com</p>
                </div>
            </div>

            <div class="contact-item">
                <div class="icon"><i class="fas fa-clock"></i></div>
                <div>
                    <h4>Business Hours</h4>
                    <p>Sun – Fri: 10am – 6pm</p>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="contact-form">
            <h3>Send a Message</h3>

            <?php if ($sent): ?>
                <div class="alert alert-success">
                    ✅ Message sent! We will get back to you soon.
                </div>
            <?php else: ?>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Your Name</label>
                        <input type="text" name="name" placeholder="Full name" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="you@email.com" required>
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <textarea name="message" rows="5"
                            style="width:100%; padding:10px 13px; border:2px solid var(--border); border-radius:7px; font-family:var(--font-body); font-size:0.88rem; outline:none; resize:vertical; background:var(--bg);"
                            placeholder="Write your message here..." required></textarea>
                    </div>
                    <button type="submit" name="send" class="btn btn-primary" style="width:100%; padding:12px;">
                        <i class="fas fa-paper-plane" style="margin-right:6px;"></i> Send Message
                    </button>
                </form>

            <?php endif; ?>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>

</body>
</html>
