<?php
$page_title = 'Investment Plans';
require_once __DIR__ . '/layout_top.php';

// Handle invest form
$flash = get_flash();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['invest'])) {
    $plan_id    = (int)$_POST['plan_id'];
    $amount     = (float)$_POST['amount'];
    $method     = sanitize($_POST['payment_method'] ?? '');
    $txn_hash   = sanitize($_POST['txn_hash'] ?? '');
    $allowed    = ['bitcoin','ethereum','paypal','zelle','cashapp'];

    $plan = $pdo->prepare("SELECT * FROM plans WHERE id=? AND status='active'")->execute([$plan_id]) ?
            $pdo->prepare("SELECT * FROM plans WHERE id=? AND status='active'") : null;
    $ps = $pdo->prepare("SELECT * FROM plans WHERE id=? AND status='active'");
    $ps->execute([$plan_id]);
    $plan = $ps->fetch();

    if (!$plan) { set_flash('error', 'Invalid plan.'); redirect(SITE_URL.'/user/plans.php'); }
    if (!in_array($method, $allowed)) { set_flash('error', 'Invalid payment method.'); redirect(SITE_URL.'/user/plans.php'); }
    if ($amount < $plan['min_amount']) { set_flash('error', "Minimum investment is \${$plan['min_amount']}."); redirect(SITE_URL.'/user/plans.php'); }
    if ($amount > $plan['max_amount']) { set_flash('error', "Maximum investment is \${$plan['max_amount']}."); redirect(SITE_URL.'/user/plans.php'); }

    $proof_path = '';
    if (!empty($_FILES['payment_proof']['name'])) {
        $proof_path = upload_file($_FILES['payment_proof'], 'proofs');
        if (!$proof_path) { set_flash('error', 'Invalid proof file. Use JPG, PNG, or PDF under 5MB.'); redirect(SITE_URL.'/user/plans.php'); }
    }

    // Get wallet address
    $wa = $pdo->prepare("SELECT address FROM wallet_addresses WHERE method=? AND is_active=1 LIMIT 1");
    $wa->execute([$method]);
    $wallet = $wa->fetchColumn();

    $ref = generate_ref('INV');
    $pdo->prepare("INSERT INTO investments (user_id, plan_id, amount, roi_percent, roi_type, duration_days, status, payment_method, payment_proof, payment_address, txn_hash) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
        ->execute([$user['id'], $plan_id, $amount, $plan['roi_percent'], $plan['roi_type'], $plan['duration_days'], 'pending', $method, $proof_path, $wallet, $txn_hash]);
    $inv_id = $pdo->lastInsertId();

    $pdo->prepare("INSERT INTO transactions (user_id, investment_id, type, amount, fee, net_amount, description, reference, payment_method, status) VALUES (?,?,?,?,?,?,?,?,?,?)")
        ->execute([$user['id'], $inv_id, 'deposit', $amount, 0, $amount, "Investment in {$plan['name']}", $ref, $method, 'pending']);

    add_notification($user['id'], 'Investment Submitted', "Your investment of \$$amount in {$plan['name']} has been submitted and is awaiting admin approval.", 'investment');
    log_activity('invest', "Submitted \$$amount in plan: {$plan['name']}", $user['id']);

    set_flash('success', 'Investment submitted successfully! It will be activated after admin review.');
    redirect(SITE_URL.'/user/investments.php');
}

$plans = $pdo->query("SELECT * FROM plans WHERE status='active' ORDER BY sort_order")->fetchAll();
$wallets = $pdo->query("SELECT * FROM wallet_addresses WHERE is_active=1 ORDER BY sort_order")->fetchAll();
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-<?= $flash['type']==='success'?'check-circle':'x-circle' ?>-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<div style="margin-bottom:24px;">
  <h3 style="font-family:'Outfit',sans-serif;font-size:18px;font-weight:700;margin-bottom:4px;">Choose an Investment Plan</h3>
  <p style="color:var(--text-muted);font-size:14px;">Select a plan, enter your amount, choose payment method, and submit proof of payment.</p>
</div>

<div class="plan-grid">
  <?php foreach($plans as $plan):
    $projected = calculate_roi($plan['min_amount'], $plan['roi_percent'], $plan['duration_days'], $plan['roi_type']);
  ?>
  <div class="plan-card">
    <div style="position:absolute;top:0;left:0;right:0;height:4px;background:<?= $plan['color'] ?>;border-radius:var(--radius) var(--radius) 0 0;"></div>
    <?php if($plan['featured']): ?>
      <div class="plan-featured-tag"><i class="bi bi-fire"></i> Hot</div>
    <?php endif; ?>
    <div class="plan-badge" style="background:<?= $plan['color'] ?>20;color:<?= $plan['color'] ?>;border:1px solid <?= $plan['color'] ?>30;"><?= $plan['badge'] ?></div>
    <div class="plan-icon" style="background:<?= $plan['color'] ?>18;color:<?= $plan['color'] ?>;"><i class="bi <?= $plan['icon'] ?>"></i></div>
    <div class="plan-name"><?= htmlspecialchars($plan['name']) ?></div>
    <div class="plan-roi" style="color:<?= $plan['color'] ?>;"><?= $plan['roi_percent'] ?>%</div>
    <div class="plan-roi-label"><?= ucfirst($plan['roi_type']) ?> ROI · <?= $plan['duration_days'] ?> days</div>
    <div class="plan-divider"></div>
    <div class="plan-feature"><i class="bi bi-check-circle-fill" style="color:<?= $plan['color'] ?>;"></i> $<?= number_format($plan['min_amount'],2) ?> – $<?= number_format($plan['max_amount'],2) ?></div>
    <div class="plan-feature"><i class="bi bi-check-circle-fill" style="color:<?= $plan['color'] ?>;"></i> Projected: +$<?= number_format($projected,2) ?></div>
    <div class="plan-feature"><i class="bi bi-check-circle-fill" style="color:<?= $plan['color'] ?>;"></i> Referral Bonus: <?= $plan['referral_bonus'] ?>%</div>
    <div class="plan-feature"><i class="bi bi-check-circle-fill" style="color:<?= $plan['color'] ?>;"></i> Capital Return: <?= $plan['capital_return']?'Yes':'No' ?></div>
    <div class="plan-divider"></div>
    <button class="btn btn-block" style="background:<?= $plan['color'] ?>20;color:<?= $plan['color'] ?>;border:1px solid <?= $plan['color'] ?>40;"
            onclick="openInvestModal(<?= $plan['id'] ?>, '<?= addslashes($plan['name']) ?>', <?= $plan['min_amount'] ?>, <?= $plan['max_amount'] ?>, '<?= $plan['color'] ?>')">
      <i class="bi bi-plus-circle"></i> Invest Now
    </button>
  </div>
  <?php endforeach; ?>
</div>

<!-- INVEST MODAL -->
<div class="modal-overlay" id="investModal">
  <div class="modal-box" style="max-width:560px;">
    <div class="modal-header">
      <div class="modal-title" id="modal-plan-title">Invest in Plan</div>
      <button class="modal-close" onclick="closeModal('investModal')"><i class="bi bi-x"></i></button>
    </div>
    <div class="modal-body">
      <form method="POST" enctype="multipart/form-data" data-submit-btn="invest-btn">
        <input type="hidden" name="invest" value="1">
        <input type="hidden" name="plan_id" id="modal-plan-id">
        <input type="hidden" name="payment_method" id="selected-method" required>

        <div class="form-group">
          <label>Investment Amount (USD)</label>
          <div class="input-group">
            <i class="bi bi-currency-dollar input-group-icon"></i>
            <input type="number" name="amount" id="modal-amount" class="form-control" step="0.01" placeholder="Enter amount" required>
          </div>
          <div class="form-text" id="modal-range">Range: $0 – $0</div>
        </div>

        <div class="form-group">
          <label>Select Payment Method</label>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:16px;">
            <?php
            $method_styles = [
              'bitcoin'  => ['₿','#f59e0b','Bitcoin'],
              'ethereum' => ['Ξ','#60a5fa','Ethereum'],
              'paypal'   => ['P','#003087','PayPal'],
              'zelle'    => ['Z','#6d1ed4','Zelle'],
              'cashapp'  => ['$','#00d632','CashApp'],
            ];
            foreach($wallets as $w):
              $ms = $method_styles[$w['method']] ?? ['?','#666',$w['method']];
            ?>
            <div class="pay-method" data-method="<?= $w['method'] ?>">
              <div style="text-align:center;width:100%;">
                <div style="width:36px;height:36px;border-radius:10px;background:<?= $ms[1] ?>18;color:<?= $ms[1] ?>;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:18px;margin:0 auto 6px;">
                  <?= $ms[0] ?>
                </div>
                <div style="font-size:12px;font-weight:600;"><?= $ms[2] ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <!-- Wallet addresses -->
          <?php foreach($wallets as $w):
            $ms = $method_styles[$w['method']] ?? ['?','#666',$w['method']];
          ?>
          <div class="wallet-info" data-method="<?= $w['method'] ?>" style="display:none;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:10px;padding:16px;margin-bottom:12px;">
            <div style="font-size:12px;color:var(--text-muted);margin-bottom:8px;">Send payment to this address:</div>
            <div class="copy-group" style="margin-bottom:10px;">
              <input type="text" value="<?= htmlspecialchars($w['address']) ?>" readonly>
              <button type="button" class="copy-btn" data-copy="<?= htmlspecialchars($w['address']) ?>">
                <i class="bi bi-copy"></i>
              </button>
            </div>
            <div style="font-size:12px;color:var(--gold);"><i class="bi bi-exclamation-triangle-fill"></i> After sending, paste the transaction hash/ID below and upload proof.</div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="form-group">
          <label>Transaction Hash / Reference ID</label>
          <div class="input-group">
            <i class="bi bi-hash input-group-icon"></i>
            <input type="text" name="txn_hash" class="form-control" placeholder="Paste transaction hash or reference">
          </div>
        </div>

        <div class="form-group">
          <label>Upload Payment Proof <span style="color:var(--text-muted);font-weight:400;">(JPG/PNG/PDF, max 5MB)</span></label>
          <input type="file" name="payment_proof" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf">
        </div>

        <div id="roi-preview" style="background:rgba(0,212,170,0.05);border:1px solid rgba(0,212,170,0.15);border-radius:10px;padding:16px;margin-bottom:20px;display:none;">
          <div style="font-size:13px;color:var(--text-muted);margin-bottom:8px;">Projected Returns</div>
          <div style="display:flex;justify-content:space-between;font-size:14px;">
            <span>Estimated ROI:</span><span id="est-roi" style="color:var(--accent);font-weight:700;"></span>
          </div>
        </div>

        <button type="submit" id="invest-btn" class="btn btn-primary btn-block btn-lg">
          <i class="bi bi-send-fill"></i> Submit Investment
        </button>
      </form>
    </div>
  </div>
</div>

<?php
$plans_json = json_encode(array_column($plans, null, 'id'));
$extra_js = "<script>
const PLANS = $plans_json;
function openInvestModal(planId, name, min, max, color) {
  document.getElementById('modal-plan-id').value = planId;
  document.getElementById('modal-plan-title').textContent = 'Invest in ' + name;
  document.getElementById('modal-amount').min = min;
  document.getElementById('modal-amount').max = max;
  document.getElementById('modal-range').textContent = 'Range: \$' + min.toFixed(2) + ' – \$' + max.toFixed(2);
  document.getElementById('selected-method').value = '';
  document.querySelectorAll('.pay-method').forEach(c=>c.classList.remove('selected'));
  document.querySelectorAll('.wallet-info').forEach(w=>w.style.display='none');
  openModal('investModal');
  // ROI preview on amount change
  document.getElementById('modal-amount').oninput = function() {
    const p = PLANS[planId]; if(!p) return;
    const amount = parseFloat(this.value)||0;
    let roi = 0;
    if(p.roi_type==='hourly') roi = amount*(p.roi_percent/100)*(p.duration_days*24);
    else if(p.roi_type==='daily') roi = amount*(p.roi_percent/100)*p.duration_days;
    else if(p.roi_type==='weekly') roi = amount*(p.roi_percent/100)*(p.duration_days/7);
    else if(p.roi_type==='monthly') roi = amount*(p.roi_percent/100)*(p.duration_days/30);
    else if(p.roi_type==='total') roi = amount*(p.roi_percent/100);
    if(amount>0){
      document.getElementById('roi-preview').style.display='block';
      document.getElementById('est-roi').textContent = '+\$'+roi.toFixed(2);
    } else { document.getElementById('roi-preview').style.display='none'; }
  };
}
</script>";
require_once __DIR__ . '/layout_bottom.php';
?>
