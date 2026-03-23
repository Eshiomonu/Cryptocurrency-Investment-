<?php
$page_title = 'My Profile';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullname = sanitize($_POST['fullname']);
        $phone    = sanitize($_POST['phone']);
        $country  = sanitize($_POST['country']);
        $address  = sanitize($_POST['address']);

        $avatar_path = $user['avatar'];
        if (!empty($_FILES['avatar']['name'])) {
            $new_avatar = upload_file($_FILES['avatar'], 'proofs');
            if ($new_avatar) $avatar_path = $new_avatar;
        }
        $pdo->prepare("UPDATE users SET fullname=?, phone=?, country=?, address=?, avatar=? WHERE id=?")
            ->execute([$fullname, $phone, $country, $address, $avatar_path, $user['id']]);
        $_SESSION['user_name'] = $fullname;
        set_flash('success', 'Profile updated successfully.');

    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'];
        $new     = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        if (!password_verify($current, $user['password'])) {
            set_flash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            set_flash('error', 'New password must be at least 8 characters.');
        } elseif ($new !== $confirm) {
            set_flash('error', 'New passwords do not match.');
        } else {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            set_flash('success', 'Password changed successfully.');
        }
    }
    redirect(SITE_URL.'/user/profile.php');
}
$user = get_user();

$countries = ["Afghanistan","Albania","Algeria","Andorra","Angola","Argentina","Armenia","Australia","Austria","Azerbaijan","Bahamas","Bahrain","Bangladesh","Belgium","Brazil","Canada","Chile","China","Colombia","Croatia","Cyprus","Czech Republic","Denmark","Egypt","Ethiopia","Finland","France","Germany","Ghana","Greece","Hungary","India","Indonesia","Iran","Ireland","Israel","Italy","Jamaica","Japan","Jordan","Kenya","South Korea","Malaysia","Mexico","Netherlands","New Zealand","Nigeria","Norway","Pakistan","Philippines","Poland","Portugal","Romania","Russia","Saudi Arabia","Singapore","South Africa","Spain","Sri Lanka","Sweden","Switzerland","Turkey","Ukraine","United Arab Emirates","United Kingdom","United States","Vietnam","Zimbabwe"];
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-<?= $flash['type']==='success'?'check-circle':'x-circle' ?>-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:280px 1fr;gap:24px;align-items:start;">
  <!-- Profile card -->
  <div class="card" style="text-align:center;">
    <div style="position:relative;display:inline-block;margin-bottom:16px;">
      <div class="user-avatar" style="width:90px;height:90px;font-size:32px;margin:0 auto;">
        <?php if($user['avatar']): ?>
          <img src="<?= UPLOAD_URL . $user['avatar'] ?>" alt="">
        <?php else: ?>
          <?= strtoupper(substr($user['fullname'],0,1)) ?>
        <?php endif; ?>
      </div>
    </div>
    <h3 style="font-family:'Outfit',sans-serif;font-size:18px;font-weight:700;"><?= htmlspecialchars($user['fullname']) ?></h3>
    <div style="font-size:13px;color:var(--text-muted);margin-bottom:4px;">@<?= htmlspecialchars($user['username']) ?></div>
    <div style="font-size:13px;color:var(--text-muted);margin-bottom:20px;"><?= htmlspecialchars($user['email']) ?></div>

    <div style="display:flex;flex-direction:column;gap:10px;">
      <?php $stats = [
        ['Total Invested', '$'.number_format($user['total_invested'],2), '#60a5fa'],
        ['Total Earnings', '$'.number_format($user['total_earnings'],2), '#4ade80'],
        ['Balance', '$'.number_format($user['balance'],2), 'var(--accent)'],
        ['Member Since', format_date($user['created_at']), '#94a3b8'],
      ];
      foreach($stats as $stat): ?>
      <div style="background:rgba(255,255,255,0.03);border-radius:8px;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;">
        <span style="font-size:12px;color:var(--text-muted);"><?= $stat[0] ?></span>
        <span style="font-size:13px;font-weight:700;color:<?= $stat[2] ?>;"><?= $stat[1] ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <div style="margin-top:20px;padding:12px;background:rgba(255,255,255,0.03);border-radius:10px;">
      <div style="font-size:11px;color:var(--text-muted);margin-bottom:4px;">Referral Code</div>
      <div style="font-family:monospace;font-size:15px;font-weight:700;color:var(--accent);"><?= $user['referral_code'] ?></div>
    </div>
  </div>

  <!-- Edit forms -->
  <div style="display:flex;flex-direction:column;gap:24px;">
    <!-- Profile info -->
    <div class="card">
      <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;">
        <i class="bi bi-person-fill" style="color:var(--accent);"></i> Edit Profile
      </h3>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="update_profile">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="fullname" class="form-control" value="<?= htmlspecialchars($user['fullname']) ?>" required>
          </div>
          <div class="form-group">
            <label>Phone</label>
            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']??'') ?>">
          </div>
          <div class="form-group">
            <label>Country</label>
            <select name="country" class="form-control">
              <option value="">Select country</option>
              <?php foreach($countries as $c): ?>
                <option value="<?= $c ?>" <?= $user['country']===$c?'selected':'' ?>><?= $c ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Profile Photo</label>
            <input type="file" name="avatar" class="form-control" accept="image/*">
          </div>
        </div>
        <div class="form-group">
          <label>Address</label>
          <textarea name="address" class="form-control" rows="2" placeholder="Your address..."><?= htmlspecialchars($user['address']??'') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check2"></i> Save Profile
        </button>
      </form>
    </div>

    <!-- Change password -->
    <div class="card">
      <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;">
        <i class="bi bi-lock-fill" style="color:#f59e0b;"></i> Change Password
      </h3>
      <form method="POST">
        <input type="hidden" name="action" value="change_password">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
          <div class="form-group">
            <label>Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" class="form-control" placeholder="Min 8 chars" required>
          </div>
          <div class="form-group">
            <label>Confirm New</label>
            <input type="password" name="confirm_password" class="form-control" required>
          </div>
        </div>
        <button type="submit" class="btn btn-warning">
          <i class="bi bi-shield-lock-fill"></i> Update Password
        </button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
