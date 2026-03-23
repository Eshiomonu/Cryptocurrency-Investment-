<?php
require_once __DIR__ . '/includes/config.php';
if (is_logged_in()) redirect(SITE_URL . '/user/dashboard.php');

$flash = get_flash();
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT id, fullname FROM users WHERE email=?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            // Generate a simple reset token (in production use a proper token + email)
            $token = bin2hex(random_bytes(32));
            // Store token (use a real tokens table in production)
            // For demo, we just show the reset link
            $reset_link = SITE_URL . '/reset-password.php?token=' . $token . '&email=' . urlencode($email);
            $success = "Password reset instructions sent to <strong>$email</strong>. <br><small style='color:var(--text-muted);'>(Demo: <a href='$reset_link'>Click here to reset</a>)</small>";
        } else {
            // Security: don't reveal if email exists
            $success = "If that email is registered, you'll receive reset instructions shortly.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - Bittwize</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-brand">
      <a href="index.php" style="display:inline-flex;align-items:center;gap:10px;text-decoration:none;justify-content:center;">
        <div class="brand-logo">B</div>
        <span class="brand-name" style="font-size:24px;">Bittwize</span>
      </a>
      <h2 class="auth-title" style="margin-top:20px;">Reset Password</h2>
      <p class="auth-desc">Enter your email to receive reset instructions</p>
    </div>
    <?php if($error): ?>
      <div class="alert alert-error auto-close"><i class="bi bi-x-circle-fill"></i> <?= $error ?></div>
    <?php endif; ?>
    <?php if($success): ?>
      <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?= $success ?></div>
    <?php else: ?>
    <form method="POST" data-submit-btn="reset-btn">
      <div class="form-group">
        <label>Registered Email</label>
        <div class="input-group">
          <i class="bi bi-envelope input-group-icon"></i>
          <input type="email" name="email" class="form-control" placeholder="your@email.com" required autofocus>
        </div>
      </div>
      <button type="submit" id="reset-btn" class="btn btn-primary btn-block btn-lg">
        <i class="bi bi-send-fill"></i> Send Reset Link
      </button>
    </form>
    <?php endif; ?>
    <div class="auth-footer" style="margin-top:20px;">
      Remember your password? <a href="login.php">Sign In</a>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
