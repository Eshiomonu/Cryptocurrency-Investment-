<?php
require_once __DIR__ . '/../includes/config.php';
if (is_admin_logged_in()) redirect(SITE_URL . '/admin/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_role'] = $admin['role'];
        $pdo->prepare("UPDATE admins SET last_login=NOW() WHERE id=?")->execute([$admin['id']]);
        log_activity('admin_login', 'Admin logged in', null, $admin['id']);
        redirect(SITE_URL . '/admin/dashboard.php');
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Bittwize</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
/* Self-contained styles — no external font dependency */
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
  background: #080c14;
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px 16px;
  background-image:
    radial-gradient(ellipse 70% 50% at 20% 80%, rgba(124,58,237,0.08) 0%, transparent 60%),
    radial-gradient(ellipse 60% 60% at 80% 20%, rgba(0,212,170,0.06) 0%, transparent 60%);
}
.card {
  background: #0d1422;
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 20px;
  padding: 44px 40px;
  width: 100%;
  max-width: 440px;
  box-shadow: 0 40px 80px rgba(0,0,0,0.5);
}
.brand {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin-bottom: 10px;
}
.logo {
  width: 40px; height: 40px;
  border-radius: 11px;
  background: linear-gradient(135deg, #ef4444, #dc2626);
  display: flex; align-items: center; justify-content: center;
  font-size: 18px; font-weight: 900; color: #fff;
}
.brand-name {
  font-size: 22px;
  font-weight: 900;
  letter-spacing: -0.5px;
  background: linear-gradient(135deg, #ef4444, #f97316);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.admin-badge {
  display: flex; align-items: center; justify-content: center; gap: 6px;
  background: rgba(239,68,68,0.1);
  border: 1px solid rgba(239,68,68,0.2);
  color: #f87171;
  padding: 5px 14px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  margin: 12px auto 20px;
  width: fit-content;
}
h2 {
  font-size: 24px;
  font-weight: 800;
  color: #e2e8f0;
  text-align: center;
  margin-bottom: 6px;
}
.subtitle {
  font-size: 14px;
  color: #64748b;
  text-align: center;
  margin-bottom: 28px;
}
.alert-error {
  background: rgba(239,68,68,0.1);
  border: 1px solid rgba(239,68,68,0.3);
  border-left: 4px solid #ef4444;
  color: #f87171;
  padding: 12px 16px;
  border-radius: 10px;
  font-size: 14px;
  margin-bottom: 18px;
  display: flex;
  align-items: center;
  gap: 8px;
}
.form-group { margin-bottom: 18px; }
label {
  display: block;
  font-size: 11px;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  margin-bottom: 8px;
}
.input-wrap {
  position: relative;
}
.input-wrap i {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: #64748b;
  font-size: 16px;
  pointer-events: none;
}
.input-wrap .eye {
  left: auto;
  right: 14px;
  cursor: pointer;
  pointer-events: all;
}
input[type="email"],
input[type="password"],
input[type="text"] {
  width: 100%;
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 10px;
  color: #e2e8f0;
  padding: 12px 16px 12px 44px;
  font-size: 14px;
  font-family: inherit;
  outline: none;
  transition: .2s;
}
input:focus {
  border-color: #ef4444;
  background: rgba(239,68,68,0.03);
  box-shadow: 0 0 0 3px rgba(239,68,68,0.1);
}
input::placeholder { color: #475569; }
.btn {
  width: 100%;
  padding: 14px;
  background: linear-gradient(135deg, #ef4444, #dc2626);
  color: #fff;
  border: none;
  border-radius: 10px;
  font-size: 15px;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: .25s;
  margin-top: 4px;
  box-shadow: 0 4px 20px rgba(239,68,68,0.3);
}
.btn:hover { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(239,68,68,0.4); }
.btn:active { transform: translateY(0); }
.hint {
  background: rgba(245,158,11,0.08);
  border: 1px solid rgba(245,158,11,0.15);
  border-radius: 8px;
  padding: 12px 14px;
  font-size: 12px;
  color: #fbbf24;
  margin-top: 18px;
  text-align: center;
}
.back-link {
  text-align: center;
  margin-top: 20px;
  font-size: 13px;
  color: #64748b;
}
.back-link a { color: #94a3b8; text-decoration: none; }
.back-link a:hover { color: #e2e8f0; }
.spinner {
  display: inline-block; width: 16px; height: 16px;
  border: 2px solid rgba(255,255,255,.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin .6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
</style>
</head>
<body>
<div class="card">
  <div class="brand">
    <div class="logo">B</div>
    <span class="brand-name">Bittwize</span>
  </div>
  <div class="admin-badge"><i class="bi bi-shield-lock-fill"></i> Admin Control Panel</div>
  <h2>Administrator Login</h2>
  <p class="subtitle">Authorized personnel only</p>

  <?php if($error): ?>
    <div class="alert-error"><i class="bi bi-x-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" onsubmit="handleSubmit(this)">
    <div class="form-group">
      <label>Admin Email</label>
      <div class="input-wrap">
        <i class="bi bi-envelope"></i>
        <input type="email" name="email" placeholder="admin@bittwize.com" required autofocus
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group">
      <label>Password</label>
      <div class="input-wrap">
        <i class="bi bi-lock"></i>
        <input type="password" id="pwd" name="password" placeholder="Your password" required>
        <i class="bi bi-eye eye" id="eye-icon" onclick="togglePwd()"></i>
      </div>
    </div>
    <button type="submit" id="login-btn">
      <i class="bi bi-shield-fill-check"></i> Access Admin Panel
    </button>
  </form>

  <div class="hint">
    <i class="bi bi-info-circle"></i>
    Default: <strong>admin@bittwize.com</strong> / <strong>password</strong> — Change after login!
  </div>

  <div class="back-link">
    <a href="<?= SITE_URL ?>/login.php">← Back to User Login</a>
  </div>
</div>

<script>
function togglePwd() {
  const f = document.getElementById('pwd');
  const e = document.getElementById('eye-icon');
  if (f.type === 'password') {
    f.type = 'text';
    e.className = 'bi bi-eye-slash eye';
  } else {
    f.type = 'password';
    e.className = 'bi bi-eye eye';
  }
}
function handleSubmit(form) {
  const btn = document.getElementById('login-btn');
  btn.innerHTML = '<span class="spinner"></span> Verifying...';
  btn.disabled = true;
}
</script>
</body>
</html>
