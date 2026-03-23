<?php
$page_title = 'Withdraw Funds';
require_once __DIR__ . '/layout_top.php';

$settings     = $pdo->query("SELECT * FROM settings WHERE id=1")->fetch();
$show_success = false;
$success_data = [];
$flash        = get_flash();

// Handle withdrawal form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)($_POST['amount'] ?? 0);
    $method = sanitize($_POST['method'] ?? '');
    $wallet = sanitize($_POST['wallet_address'] ?? '');
    $fee    = round($amount * ((float)$settings['withdrawal_fee'] / 100), 2);
    $net    = $amount - $fee;

    if ($amount < 10) {
        $flash = ['type'=>'error','message'=>'Minimum withdrawal amount is $10.'];
    } elseif ($amount > (float)$user['balance']) {
        $flash = ['type'=>'error','message'=>'Insufficient balance. Available: $' . number_format($user['balance'], 2)];
    } elseif (!$method || !$wallet) {
        $flash = ['type'=>'error','message'=>'Please select a payment method and enter your wallet/account address.'];
    } else {
        $ref = generate_ref('WD');

        // Insert withdrawal record
        $pdo->prepare("INSERT INTO withdrawals (user_id, amount, fee, net_amount, method, wallet_address) VALUES (?,?,?,?,?,?)")
            ->execute([$user['id'], $amount, $fee, $net, $method, $wallet]);
        $wd_id = $pdo->lastInsertId();

        // Insert transaction record
        $pdo->prepare("INSERT INTO transactions (user_id, type, amount, fee, net_amount, description, reference, payment_method, status) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$user['id'], 'withdrawal', $amount, $fee, $net, "Withdrawal via $method", $ref, $method, 'pending']);

        // Deduct from balance
        $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?")->execute([$amount, $user['id']]);

        // In-app notification
        add_notification(
            $user['id'],
            'Withdrawal Initiated!',
            "Your withdrawal of $" . number_format($amount, 2) . " via " . ucfirst($method) . " has been submitted. Check your email for details.",
            'withdrawal'
        );
        log_activity('withdraw', "Initiated \$$amount via $method", $user['id']);

        // ── SEND EMAIL ──────────────────────────────────────────
        $site_name  = $settings['site_name']  ?? 'Bittwize';
        $site_email = $settings['site_email'] ?? 'support@bittwize.com';
        $site_phone = $settings['site_phone'] ?? '+1 (800) 000-0000';
        $method_labels = [
            'bitcoin'  => 'Bitcoin (BTC)',
            'ethereum' => 'Ethereum (ETH)',
            'paypal'   => 'PayPal',
            'zelle'    => 'Zelle',
            'cashapp'  => 'CashApp',
        ];
        $method_label = $method_labels[$method] ?? ucfirst($method);

        $email_body = '
        <h2>Withdrawal Request Initiated</h2>
        <p>Dear <strong>' . htmlspecialchars($user['fullname']) . '</strong>,</p>
        <p>Your withdrawal request has been successfully submitted. Here are the details:</p>

        <div class="box">
          <div class="box-row">
            <span class="label">Reference ID</span>
            <span class="value">' . htmlspecialchars($ref) . '</span>
          </div>
          <div class="box-row">
            <span class="label">Withdrawal Amount</span>
            <span class="value">$' . number_format($amount, 2) . '</span>
          </div>
          <div class="box-row">
            <span class="label">Processing Fee (' . $settings['withdrawal_fee'] . '%)</span>
            <span class="value">-$' . number_format($fee, 2) . '</span>
          </div>
          <div class="box-row">
            <span class="label">Amount You Will Receive</span>
            <span class="value accent">$' . number_format($net, 2) . '</span>
          </div>
          <div class="box-row">
            <span class="label">Payment Method</span>
            <span class="value">' . htmlspecialchars($method_label) . '</span>
          </div>
          <div class="box-row">
            <span class="label">Destination Address</span>
            <span class="value" style="word-break:break-all;">' . htmlspecialchars($wallet) . '</span>
          </div>
          <div class="box-row">
            <span class="label">Status</span>
            <span class="value" style="color:#f59e0b;">Pending Review</span>
          </div>
        </div>

        <div class="warning">
          <strong>⚠️ Action Required to Complete Your Withdrawal</strong><br><br>
          To finalize and process your withdrawal, you must contact our customer support team:
          <br><br>
          📧 Email: <a href="mailto:' . htmlspecialchars($site_email) . '" style="color:#92400e;">' . htmlspecialchars($site_email) . '</a><br>
          📞 Phone: <strong>' . htmlspecialchars($site_phone) . '</strong><br><br>
          Please quote your <strong>Reference ID: ' . htmlspecialchars($ref) . '</strong> when contacting support.
          Withdrawals are processed within <strong>24–48 business hours</strong> after verification.
        </div>

        <p style="text-align:center;">
          <a href="' . SITE_URL . '/user/withdraw.php" class="btn">View Withdrawal Status</a>
        </p>

        <p>If you did not initiate this withdrawal, please contact us immediately at
        <a href="mailto:' . htmlspecialchars($site_email) . '" style="color:#00d4aa;">' . htmlspecialchars($site_email) . '</a>
        or call <strong>' . htmlspecialchars($site_phone) . '</strong>.</p>';

        send_email($user['email'], $user['fullname'], "Withdrawal Request — $" . number_format($amount, 2) . " via $method_label", $email_body);
        // ── END EMAIL ───────────────────────────────────────────

        // Refresh user data
        $user = get_user();

        // Show success modal
        $show_success = true;
        $success_data = [
            'amount'  => $amount,
            'net'     => $net,
            'fee'     => $fee,
            'method'  => $method_label,
            'wallet'  => $wallet,
            'ref'     => $ref,
            'email'   => $user['email'],
            'phone'   => $site_phone,
            'support' => $site_email,
        ];
    }
}

// Refresh user
$user = get_user();

// Recent withdrawals
$recent_stmt = $pdo->prepare("SELECT * FROM withdrawals WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
$recent_stmt->execute([$user['id']]);
$withdrawals = $recent_stmt->fetchAll();

$fee_rate = (float)($settings['withdrawal_fee'] ?? 2);
?>

<?php if($flash && !$show_success): ?>
<div class="alert alert-<?= $flash['type'] ?> auto-close">
  <i class="bi bi-<?= $flash['type']==='success'?'check-circle':'x-circle' ?>-fill"></i>
  <?= htmlspecialchars($flash['message']) ?>
</div>
<?php endif; ?>

<!-- ═══════════════════════════════════
     WITHDRAWAL SUCCESS MODAL
     ═══════════════════════════════════ -->
<?php if($show_success): ?>
<div class="modal-overlay show" id="successModal">
  <div class="modal-box" style="max-width:540px;text-align:center;">

    <!-- Animated success icon -->
    <div style="padding:36px 36px 0;">
      <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,rgba(0,212,170,0.15),rgba(0,102,255,0.1));border:2px solid rgba(0,212,170,0.3);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;animation:pulse 2s infinite;">
        <i class="bi bi-check-circle-fill" style="font-size:36px;color:var(--accent);"></i>
      </div>
      <h2 style="font-family:'Outfit',sans-serif;font-size:22px;font-weight:800;margin-bottom:8px;">
        🎉 Withdrawal Initiated!
      </h2>
      <p style="font-size:14px;color:var(--text-muted);line-height:1.6;margin-bottom:24px;">
        Congratulations! Your withdrawal request of
        <strong style="color:var(--accent);">$<?= number_format($success_data['amount'], 2) ?></strong>
        has been successfully submitted. You'll receive
        <strong style="color:#4ade80;">$<?= number_format($success_data['net'], 2) ?></strong> after the <?= $settings['withdrawal_fee'] ?>% processing fee.
      </p>
    </div>

    <!-- Details box -->
    <div style="margin:0 36px;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:12px;padding:18px;text-align:left;">
      <?php $rows = [
        ['bi-hash','Reference ID', $success_data['ref']],
        ['bi-credit-card','Payment Method', $success_data['method']],
        ['bi-wallet2','To Address', mb_strlen($success_data['wallet']) > 28 ? mb_substr($success_data['wallet'],0,22).'...' : $success_data['wallet']],
        ['bi-clock-history','Processing Time', '24–48 business hours'],
        ['bi-envelope','Confirmation sent to', $success_data['email']],
      ];
      foreach($rows as $row): ?>
      <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.04);">
        <i class="bi bi-<?= $row[0] ?>" style="color:var(--accent);font-size:14px;width:18px;flex-shrink:0;"></i>
        <span style="font-size:12px;color:var(--text-muted);min-width:130px;"><?= $row[1] ?></span>
        <span style="font-size:13px;font-weight:600;word-break:break-all;"><?= htmlspecialchars($row[2]) ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Contact notice -->
    <div style="margin:18px 36px 0;background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.2);border-radius:10px;padding:16px;text-align:left;">
      <div style="font-size:13px;font-weight:700;color:#fbbf24;margin-bottom:8px;">
        <i class="bi bi-exclamation-triangle-fill"></i> Action Required
      </div>
      <div style="font-size:13px;color:#94a3b8;line-height:1.65;">
        To complete your withdrawal, please contact our support team and quote your reference ID:
        <br><br>
        <div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:4px;">
          <a href="mailto:<?= htmlspecialchars($success_data['support']) ?>" style="color:#60a5fa;font-weight:600;font-size:13px;">
            <i class="bi bi-envelope-fill"></i> <?= htmlspecialchars($success_data['support']) ?>
          </a>
          <span style="color:#4ade80;font-weight:600;font-size:13px;">
            <i class="bi bi-telephone-fill"></i> <?= htmlspecialchars($success_data['phone']) ?>
          </span>
        </div>
      </div>
    </div>

    <!-- Email notice -->
    <div style="margin:14px 36px 0;background:rgba(96,165,250,0.06);border:1px solid rgba(96,165,250,0.15);border-radius:10px;padding:12px 16px;display:flex;align-items:center;gap:10px;text-align:left;">
      <i class="bi bi-envelope-check-fill" style="color:#60a5fa;font-size:18px;flex-shrink:0;"></i>
      <div style="font-size:13px;color:#93c5fd;line-height:1.5;">
        A confirmation email with full details has been sent to
        <strong><?= htmlspecialchars($success_data['email']) ?></strong>.
        Please check your inbox (and spam folder).
      </div>
    </div>

    <!-- Action buttons -->
    <div style="padding:24px 36px 32px;display:flex;gap:10px;">
      <a href="<?= SITE_URL ?>/user/withdraw.php" class="btn btn-outline btn-block">
        <i class="bi bi-arrow-left"></i> Back to Withdraw
      </a>
      <a href="<?= SITE_URL ?>/user/dashboard.php" class="btn btn-primary btn-block">
        <i class="bi bi-house-fill"></i> Dashboard
      </a>
    </div>
  </div>
</div>
<style>
@keyframes pulse {
  0%,100% { box-shadow: 0 0 0 0 rgba(0,212,170,0.3); }
  50%      { box-shadow: 0 0 0 12px rgba(0,212,170,0); }
}
</style>
<?php endif; ?>

<!-- ═══════════════════════════════════
     MAIN CONTENT
     ═══════════════════════════════════ -->
<div style="display:grid;grid-template-columns:1fr 1.4fr;gap:24px;align-items:start;">

  <!-- Left: Balance + Form -->
  <div style="display:flex;flex-direction:column;gap:16px;">

    <!-- Balance display -->
    <div style="background:linear-gradient(135deg,rgba(0,212,170,0.08),rgba(0,102,255,0.05));border:1px solid rgba(0,212,170,0.15);border-radius:var(--radius);padding:24px;">
      <div style="font-size:12px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px;">Available Balance</div>
      <div style="font-family:'Outfit',sans-serif;font-size:34px;font-weight:800;color:var(--accent);">
        $<?= number_format($user['balance'], 2) ?>
      </div>
      <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">
        Processing fee: <strong style="color:#f59e0b;"><?= $fee_rate ?>%</strong> deducted from your withdrawal
      </div>
    </div>

    <!-- Withdrawal form -->
    <div class="card">
      <h3 style="font-family:'Outfit',sans-serif;font-size:17px;font-weight:700;margin-bottom:20px;">
        <i class="bi bi-arrow-up-circle-fill" style="color:var(--accent);margin-right:6px;"></i>Request Withdrawal
      </h3>
      <form method="POST">
        <div class="form-group">
          <label>Amount (USD)</label>
          <div class="input-group">
            <i class="bi bi-currency-dollar input-group-icon"></i>
            <input type="number" name="amount" id="wd-amount" class="form-control"
                   step="0.01" min="10" max="<?= $user['balance'] ?>"
                   placeholder="Min $10" required oninput="calcFee(this.value)">
          </div>
          <div class="form-text">Max withdrawable: $<?= number_format($user['balance'], 2) ?></div>
        </div>

        <!-- Fee preview -->
        <div id="fee-preview" style="display:none;background:rgba(245,158,11,0.07);border:1px solid rgba(245,158,11,0.2);border-radius:8px;padding:13px 16px;margin-bottom:16px;font-size:13px;">
          <div style="display:flex;justify-content:space-between;margin-bottom:5px;">
            <span style="color:var(--text-muted);">Processing Fee (<?= $fee_rate ?>%):</span>
            <span id="fee-amt" style="color:#f59e0b;font-weight:700;"></span>
          </div>
          <div style="display:flex;justify-content:space-between;padding-top:5px;border-top:1px solid rgba(245,158,11,0.15);">
            <span style="color:var(--text-muted);">You will receive:</span>
            <span id="net-amt" style="color:#4ade80;font-weight:800;font-size:15px;"></span>
          </div>
        </div>

        <div class="form-group">
          <label>Payment Method</label>
          <select name="method" class="form-control" required>
            <option value="">— Select method —</option>
            <option value="bitcoin">Bitcoin (BTC)</option>
            <option value="ethereum">Ethereum (ETH)</option>
            <option value="paypal">PayPal</option>
            <option value="zelle">Zelle</option>
            <option value="cashapp">CashApp</option>
          </select>
        </div>

        <div class="form-group">
          <label>Wallet Address / Account Info</label>
          <div class="input-group">
            <i class="bi bi-wallet2 input-group-icon"></i>
            <input type="text" name="wallet_address" class="form-control"
                   placeholder="Your BTC/ETH address, email, or $tag" required>
          </div>
          <div class="form-text">Enter the destination for your withdrawal</div>
        </div>

        <div style="background:rgba(96,165,250,0.06);border:1px solid rgba(96,165,250,0.15);border-radius:8px;padding:12px 14px;margin-bottom:18px;font-size:12px;color:#93c5fd;line-height:1.6;">
          <i class="bi bi-info-circle-fill"></i>
          After submitting, you will need to contact our support team to complete the process. A confirmation email will be sent to you.
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="padding:14px;">
          <i class="bi bi-arrow-up-circle-fill"></i> Submit Withdrawal Request
        </button>
      </form>
    </div>
  </div>

  <!-- Right: Withdrawal History -->
  <div>
    <h3 style="font-family:'Outfit',sans-serif;font-size:17px;font-weight:700;margin-bottom:16px;">Withdrawal History</h3>
    <?php if(empty($withdrawals)): ?>
    <div class="card" style="text-align:center;padding:48px;color:var(--text-muted);">
      <i class="bi bi-arrow-up-circle" style="font-size:40px;display:block;margin-bottom:12px;opacity:.25;"></i>
      No withdrawals yet.
    </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="btw-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Amount</th>
            <th>Fee</th>
            <th>Net Received</th>
            <th>Method</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($withdrawals as $w): ?>
          <tr>
            <td style="font-size:12px;"><?= format_date($w['created_at']) ?></td>
            <td style="font-weight:700;">$<?= number_format($w['amount'],2) ?></td>
            <td style="color:#f59e0b;font-size:13px;">$<?= number_format($w['fee'],2) ?></td>
            <td style="color:#4ade80;font-weight:700;">$<?= number_format($w['net_amount'],2) ?></td>
            <td style="text-transform:capitalize;font-size:13px;"><?= htmlspecialchars($w['method']) ?></td>
            <td><?= get_status_badge($w['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php
$extra_js = '<script>
var feeRate = ' . (float)$fee_rate . ';
function calcFee(val) {
  var amount = parseFloat(val) || 0;
  if (amount > 0) {
    var fee = amount * (feeRate / 100);
    var net = amount - fee;
    document.getElementById("fee-amt").textContent = "-$" + fee.toFixed(2);
    document.getElementById("net-amt").textContent = "$" + net.toFixed(2);
    document.getElementById("fee-preview").style.display = "block";
  } else {
    document.getElementById("fee-preview").style.display = "none";
  }
}
</script>';
require_once __DIR__ . '/layout_bottom.php';
?>
