<?php
$page_title = 'Account Settings';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Currently just a redirect placeholder
    set_flash('success', 'Settings saved.');
    redirect(SITE_URL.'/user/settings.php');
}
?>
<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<div style="max-width:700px;">
  <div class="card" style="margin-bottom:20px;">
    <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:16px;"><i class="bi bi-bell-fill" style="color:var(--accent);"></i> Notification Preferences</h3>
    <div style="display:flex;flex-direction:column;gap:14px;">
      <?php $prefs = [
        ['Investment Updates','Get notified when your investment status changes'],
        ['ROI Payouts','Get notified when daily ROI is credited'],
        ['Withdrawal Updates','Get notified on withdrawal status changes'],
        ['Referral Bonuses','Get notified when you earn a referral bonus'],
        ['Admin Messages','Get notified when admin replies to your messages'],
        ['Promotional Offers','Receive news about new plans and promotions'],
      ];
      foreach($prefs as $p): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border);">
        <div>
          <div style="font-size:14px;font-weight:600;"><?= $p[0] ?></div>
          <div style="font-size:12px;color:var(--text-muted);"><?= $p[1] ?></div>
        </div>
        <label style="position:relative;display:inline-block;width:44px;height:24px;cursor:pointer;">
          <input type="checkbox" checked style="opacity:0;width:0;height:0;">
          <span style="position:absolute;inset:0;background:var(--accent);border-radius:24px;transition:.3s;"></span>
          <span style="position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.3s;"></span>
        </label>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card" style="margin-bottom:20px;">
    <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:16px;"><i class="bi bi-shield-lock-fill" style="color:#f59e0b;"></i> Security</h3>
    <div style="display:flex;flex-direction:column;gap:12px;">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:14px;background:rgba(255,255,255,0.03);border-radius:10px;">
        <div>
          <div style="font-size:14px;font-weight:600;">Change Password</div>
          <div style="font-size:12px;color:var(--text-muted);">Update your account password</div>
        </div>
        <a href="<?= SITE_URL ?>/user/profile.php" class="btn btn-outline btn-sm"><i class="bi bi-lock"></i> Change</a>
      </div>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:14px;background:rgba(255,255,255,0.03);border-radius:10px;">
        <div>
          <div style="font-size:14px;font-weight:600;">Active Sessions</div>
          <div style="font-size:12px;color:var(--text-muted);">Last login: <?= $user['last_login'] ? format_datetime($user['last_login']) : 'N/A' ?> from <?= htmlspecialchars($user['ip_address']??'Unknown') ?></div>
        </div>
        <a href="<?= SITE_URL ?>/logout.php" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-left"></i> Logout</a>
      </div>
    </div>
  </div>

  <div class="card">
    <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:16px;"><i class="bi bi-info-circle-fill" style="color:#60a5fa;"></i> Account Information</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
      <?php $info = [
        ['User ID', '#'.str_pad($user['id'],6,'0',STR_PAD_LEFT)],
        ['Username', '@'.$user['username']],
        ['Email', $user['email']],
        ['Referral Code', $user['referral_code']],
        ['Account Status', ucfirst($user['status'])],
        ['Member Since', format_date($user['created_at'])],
      ];
      foreach($info as $i): ?>
      <div style="background:rgba(255,255,255,0.03);border-radius:8px;padding:12px 16px;">
        <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;"><?= $i[0] ?></div>
        <div style="font-size:14px;font-weight:600;"><?= htmlspecialchars($i[1]) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/layout_bottom.php'; ?>
