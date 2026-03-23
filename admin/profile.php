<?php
$page_title = 'Admin Profile';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profile') {
        $name  = sanitize($_POST['name']);
        $email = strtolower(trim($_POST['email']));
        $pdo->prepare("UPDATE admins SET name=?, email=? WHERE id=?")->execute([$name, $email, $admin['id']]);
        $_SESSION['admin_name'] = $name;
        set_flash('success', 'Profile updated.');
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'];
        $new     = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        if (!password_verify($current, $admin['password'])) {
            set_flash('error', 'Current password incorrect.');
        } elseif (strlen($new) < 8) {
            set_flash('error', 'Password must be at least 8 characters.');
        } elseif ($new !== $confirm) {
            set_flash('error', 'New passwords do not match.');
        } else {
            $pdo->prepare("UPDATE admins SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            set_flash('success', 'Password changed successfully.');
        }
    }
    redirect(SITE_URL.'/admin/profile.php');
}
$admin = get_admin();
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:260px 1fr;gap:24px;align-items:start;max-width:900px;">
  <div class="card" style="text-align:center;">
    <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,#ef4444,#dc2626);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:800;color:#fff;font-family:'Outfit',sans-serif;margin:0 auto 16px;">
      <?= strtoupper(substr($admin['name'],0,1)) ?>
    </div>
    <h3 style="font-family:'Outfit',sans-serif;font-size:17px;font-weight:700;"><?= htmlspecialchars($admin['name']) ?></h3>
    <div style="font-size:13px;color:#f87171;margin-bottom:4px;"><?= ucwords(str_replace('_',' ',$admin['role'])) ?></div>
    <div style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($admin['email']) ?></div>
    <div style="margin-top:16px;padding:12px;background:rgba(239,68,68,0.06);border-radius:8px;">
      <div style="font-size:11px;color:var(--text-muted);">Last Login</div>
      <div style="font-size:13px;font-weight:600;"><?= $admin['last_login'] ? format_datetime($admin['last_login']) : 'N/A' ?></div>
    </div>
  </div>
  <div style="display:flex;flex-direction:column;gap:20px;">
    <div class="card">
      <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;"><i class="bi bi-person-fill" style="color:var(--accent);"></i> Edit Profile</h3>
      <form method="POST">
        <input type="hidden" name="action" value="update_profile">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group"><label>Full Name</label><input type="text" name="name" class="form-control" value="<?= htmlspecialchars($admin['name']) ?>" required></div>
          <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email']) ?>" required></div>
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Save Changes</button>
      </form>
    </div>
    <div class="card">
      <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;"><i class="bi bi-lock-fill" style="color:#f59e0b;"></i> Change Password</h3>
      <form method="POST">
        <input type="hidden" name="action" value="change_password">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
          <div class="form-group"><label>Current Password</label><input type="password" name="current_password" class="form-control" required></div>
          <div class="form-group"><label>New Password</label><input type="password" name="new_password" class="form-control" required></div>
          <div class="form-group"><label>Confirm New</label><input type="password" name="confirm_password" class="form-control" required></div>
        </div>
        <button type="submit" class="btn btn-warning"><i class="bi bi-shield-lock-fill"></i> Update Password</button>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/layout_bottom.php'; ?>
