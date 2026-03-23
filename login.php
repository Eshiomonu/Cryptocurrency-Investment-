<?php
require_once __DIR__ . '/includes/config.php';
if (is_logged_in()) redirect(SITE_URL . '/user/dashboard.php');

$flash = get_flash();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'banned') {
                $error = 'Your account has been permanently banned. Contact support.';
            } elseif ($user['status'] === 'suspended') {
                $error = 'Your account is temporarily suspended. Contact support for assistance.';
            } else {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['username']  = $user['username'];

                $pdo->prepare("UPDATE users SET last_login=NOW(), ip_address=? WHERE id=?")->execute([$_SERVER['REMOTE_ADDR'] ?? '', $user['id']]);
                log_activity('login', 'User logged in', $user['id']);
                redirect(SITE_URL . '/user/dashboard.php');
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Bittwize</title>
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
      <h2 class="auth-title" style="margin-top:20px;">Welcome Back</h2>
      <p class="auth-desc">Sign in to your investment account</p>
    </div>

    <?php if($flash): ?>
      <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>
    <?php if($error): ?>
      <div class="alert alert-error auto-close"><i class="bi bi-x-circle-fill"></i><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" data-submit-btn="login-btn">
      <div class="form-group">
        <label>Email Address</label>
        <div class="input-group">
          <i class="bi bi-envelope input-group-icon"></i>
          <input type="email" name="email" class="form-control" placeholder="your@email.com" required autofocus value="<?= htmlspecialchars($_POST['email']??'') ?>">
        </div>
      </div>
      <div class="form-group">
        <label style="display:flex;justify-content:space-between;">
          Password <a href="forgot-password.php" style="font-weight:400;text-transform:none;letter-spacing:0;">Forgot password?</a>
        </label>
        <div class="input-group">
          <i class="bi bi-lock input-group-icon"></i>
          <input type="password" id="pwd" name="password" class="form-control" placeholder="Your password" required>
          <span class="input-group-append" onclick="togglePwd()"><i class="bi bi-eye" id="eye-icon"></i></span>
        </div>
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:8px;">
        <input type="checkbox" id="remember" name="remember" style="width:16px;height:16px;accent-color:var(--accent);">
        <label for="remember" style="text-transform:none;letter-spacing:0;font-size:14px;color:var(--text-muted);margin:0;">Remember me for 30 days</label>
      </div>
      <button type="submit" id="login-btn" class="btn btn-primary btn-block btn-lg">
        <i class="bi bi-box-arrow-in-right"></i> Sign In
      </button>
    </form>
    <div class="auth-footer" style="margin-top:20px;">
      Don't have an account? <a href="register.php">Create one free</a>
    </div>
    <div style="margin-top:16px;padding:14px;background:rgba(0,212,170,0.05);border:1px solid rgba(0,212,170,0.1);border-radius:10px;text-align:center;">
      <div style="font-size:12px;color:var(--text-muted);margin-bottom:6px;">Admin Panel</div>
      <a href="<?= SITE_URL ?>/admin/login.php" style="font-size:13px;color:var(--accent);">
        <i class="bi bi-shield-lock-fill"></i> Admin Login →
      </a>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
<script>
function togglePwd() {
  const f = document.getElementById('pwd');
  const e = document.getElementById('eye-icon');
  if (f.type === 'password') {
    f.type = 'text'; e.className = 'bi bi-eye-slash';
  } else {
    f.type = 'password'; e.className = 'bi bi-eye';
  }
}
</script>
</body>
</html>
