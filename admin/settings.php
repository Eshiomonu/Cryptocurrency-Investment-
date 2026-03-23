<?php
$page_title = 'Platform Settings';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = ['site_name','site_email','site_phone','site_address','currency','currency_symbol','referral_bonus','withdrawal_fee','min_deposit','max_deposit','btc_address','eth_address','paypal_email','zelle_info','cashapp_tag'];
    $updates = [];
    $params  = [];
    foreach ($fields as $f) {
        if (isset($_POST[$f])) {
            $updates[] = "$f = ?";
            $params[]  = sanitize($_POST[$f]);
        }
    }
    $maintenance = isset($_POST['maintenance_mode']) ? 1 : 0;
    $updates[] = "maintenance_mode = ?";
    $params[]  = $maintenance;

    if ($updates) {
        $sql = "UPDATE settings SET " . implode(', ', $updates) . " WHERE id=1";
        $pdo->prepare($sql)->execute($params);
        // Also update wallet addresses
        $methods = ['bitcoin','ethereum','paypal','zelle','cashapp'];
        foreach ($methods as $m) {
            if (isset($_POST['wallet_'.$m])) {
                $pdo->prepare("UPDATE wallet_addresses SET address=? WHERE method=?")
                    ->execute([sanitize($_POST['wallet_'.$m]), $m]);
            }
        }
        log_activity('admin_settings', 'Updated platform settings', null, $admin['id']);
        set_flash('success', 'Settings saved successfully.');
    }
    redirect(SITE_URL.'/admin/settings.php');
}

$s = $pdo->query("SELECT * FROM settings WHERE id=1")->fetch();
$wallets = $pdo->query("SELECT * FROM wallet_addresses ORDER BY sort_order")->fetchAll();
$wallets_indexed = [];
foreach ($wallets as $w) $wallets_indexed[$w['method']] = $w;
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<form method="POST">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start;">

  <!-- General Settings -->
  <div style="display:flex;flex-direction:column;gap:24px;">
    <div class="card">
      <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;">
        <i class="bi bi-gear-fill" style="color:var(--accent);"></i> General Settings
      </h3>
      <div class="form-group">
        <label>Site Name</label>
        <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars($s['site_name']) ?>">
      </div>
      <div class="form-group">
        <label>Support Email</label>
        <input type="email" name="site_email" class="form-control" value="<?= htmlspecialchars($s['site_email']) ?>">
      </div>
      <div class="form-group">
        <label>Phone Number</label>
        <input type="text" name="site_phone" class="form-control" value="<?= htmlspecialchars($s['site_phone']) ?>">
      </div>
      <div class="form-group">
        <label>Address</label>
        <textarea name="site_address" class="form-control" rows="2"><?= htmlspecialchars($s['site_address']) ?></textarea>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label>Currency Name</label>
          <input type="text" name="currency" class="form-control" value="<?= htmlspecialchars($s['currency']) ?>">
        </div>
        <div class="form-group">
          <label>Currency Symbol</label>
          <input type="text" name="currency_symbol" class="form-control" value="<?= htmlspecialchars($s['currency_symbol']) ?>">
        </div>
      </div>
      <div class="form-group">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;text-transform:none;letter-spacing:0;font-size:14px;">
          <input type="checkbox" name="maintenance_mode" style="width:18px;height:18px;accent-color:#ef4444;" <?= $s['maintenance_mode']?'checked':'' ?>>
          <span><strong style="color:#ef4444;">Maintenance Mode</strong> — Disables user access to the platform</span>
        </label>
      </div>
    </div>

    <!-- Fee Settings -->
    <div class="card">
      <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;">
        <i class="bi bi-percent" style="color:var(--gold);"></i> Fees & Limits
      </h3>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label>Global Referral Bonus %</label>
          <input type="number" name="referral_bonus" class="form-control" step="0.01" value="<?= $s['referral_bonus'] ?>">
          <div class="form-text">Default bonus for referrals</div>
        </div>
        <div class="form-group">
          <label>Withdrawal Fee %</label>
          <input type="number" name="withdrawal_fee" class="form-control" step="0.01" value="<?= $s['withdrawal_fee'] ?>">
          <div class="form-text">Applied to all withdrawals</div>
        </div>
        <div class="form-group">
          <label>Min Deposit ($)</label>
          <input type="number" name="min_deposit" class="form-control" step="0.01" value="<?= $s['min_deposit'] ?>">
        </div>
        <div class="form-group">
          <label>Max Deposit ($)</label>
          <input type="number" name="max_deposit" class="form-control" step="0.01" value="<?= $s['max_deposit'] ?>">
        </div>
      </div>
    </div>
  </div>

  <!-- Payment Settings -->
  <div style="display:flex;flex-direction:column;gap:24px;">
    <div class="card">
      <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;">
        <i class="bi bi-wallet2" style="color:#60a5fa;"></i> Payment Wallet Addresses
      </h3>
      <?php
      $payment_configs = [
        'bitcoin'  => ['₿','#f59e0b','Bitcoin (BTC) Address','wallet_bitcoin'],
        'ethereum' => ['Ξ','#60a5fa','Ethereum (ETH) Address','wallet_ethereum'],
        'paypal'   => ['P','#003087','PayPal Email','wallet_paypal'],
        'zelle'    => ['Z','#6d1ed4','Zelle Phone/Email','wallet_zelle'],
        'cashapp'  => ['$','#00d632','CashApp $Tag','wallet_cashapp'],
      ];
      foreach ($payment_configs as $method => $cfg): ?>
      <div class="form-group">
        <label style="display:flex;align-items:center;gap:8px;">
          <span style="width:26px;height:26px;border-radius:6px;background:<?= $cfg[1] ?>18;color:<?= $cfg[1] ?>;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;">
            <?= $cfg[0] ?>
          </span>
          <?= $cfg[2] ?>
        </label>
        <input type="text" name="<?= $cfg[3] ?>" class="form-control" value="<?= htmlspecialchars($wallets_indexed[$method]['address'] ?? '') ?>" placeholder="Enter <?= $cfg[2] ?>">
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Admin credentials section -->
    <div class="card">
      <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:8px;">
        <i class="bi bi-shield-lock-fill" style="color:#ef4444;"></i> Admin Account
      </h3>
      <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">To change admin credentials, visit the profile page.</p>
      <a href="<?= SITE_URL ?>/admin/profile.php" class="btn btn-outline btn-sm">
        <i class="bi bi-person-fill"></i> Edit Admin Profile
      </a>
    </div>
  </div>
</div>

  <!-- Card Labels Section -->
  <div class="card" style="margin-top:24px;">
    <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:6px;">
      <i class="bi bi-card-list" style="color:var(--accent);"></i> Dashboard Card Labels
    </h3>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:18px;">Customize the label text shown on user dashboard stat cards. Changes reflect immediately for all users.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
      <?php
      $card_fields = [
        'card_withdraw_label'   => ['bi-cash-stack','Withdrawable Balance Card','var(--accent)'],
        'card_balance_label'    => ['bi-wallet2','Available Balance Card','#60a5fa'],
        'card_invested_label'   => ['bi-graph-up-arrow','Active Investments Card','#a78bfa'],
        'card_earnings_label'   => ['bi-cash-coin','Total Earnings Card','#4ade80'],
        'card_withdrawn_label'  => ['bi-arrow-up-circle','Total Withdrawn Card','#f59e0b'],
        'card_bonus_label'      => ['bi-gift-fill','Bonus Balance Card','#ec4899'],
        'card_pending_label'    => ['bi-hourglass-split','Pending Plans Card','#f59e0b'],
        'card_commission_label' => ['bi-percent','ROI/Commission Card','#60a5fa'],
      ];
      foreach($card_fields as $field => [$icon, $placeholder, $color]): ?>
      <div class="form-group" style="margin-bottom:0;">
        <label style="display:flex;align-items:center;gap:6px;">
          <i class="bi bi-<?= $icon ?>" style="color:<?= $color ?>;"></i>
          <?= $placeholder ?>
        </label>
        <input type="text" name="<?= $field ?>" class="form-control"
               value="<?= htmlspecialchars($s[$field] ?? '') ?>"
               placeholder="<?= $placeholder ?>">
      </div>
      <?php endforeach; ?>
    </div>
  </div>

<div style="margin-top:24px;text-align:right;">
  <button type="submit" class="btn btn-primary btn-lg">
    <i class="bi bi-check2-circle"></i> Save All Settings
  </button>
</div>
</form>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
