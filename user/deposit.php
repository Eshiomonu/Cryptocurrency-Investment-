<?php
$page_title = 'Fund Account / Deposit';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

$wallets = $pdo->query("SELECT * FROM wallet_addresses WHERE is_active=1 ORDER BY sort_order")->fetchAll();
$method_styles = [
    'bitcoin'  => ['₿','#f59e0b','Bitcoin (BTC)','Send BTC to the address below'],
    'ethereum' => ['Ξ','#60a5fa','Ethereum (ETH)','Send ETH to the address below'],
    'paypal'   => ['P','#003087','PayPal','Send payment to the email below'],
    'zelle'    => ['Z','#6d1ed4','Zelle','Send payment to the info below'],
    'cashapp'  => ['$','#00d632','CashApp','Send to the $Cashtag below'],
];
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<div style="max-width:700px;">
  <div style="margin-bottom:24px;">
    <h3 style="font-family:'Outfit',sans-serif;font-size:18px;font-weight:700;margin-bottom:4px;">Fund Your Account</h3>
    <p style="color:var(--text-muted);font-size:14px;">To fund your account directly (without selecting a plan), choose a payment method below and send your deposit. Then go to <a href="<?= SITE_URL ?>/user/plans.php">Investment Plans</a> to start investing.</p>
  </div>

  <div style="background:rgba(245,158,11,0.07);border:1px solid rgba(245,158,11,0.2);border-radius:var(--radius);padding:16px 20px;margin-bottom:24px;">
    <div style="display:flex;gap:10px;align-items:flex-start;">
      <i class="bi bi-info-circle-fill" style="color:#f59e0b;font-size:18px;flex-shrink:0;margin-top:2px;"></i>
      <div>
        <div style="font-size:14px;font-weight:600;color:#fbbf24;margin-bottom:4px;">How to Invest</div>
        <div style="font-size:13px;color:#94a3b8;line-height:1.6;">
          To subscribe to an investment plan, go to <strong>Investment Plans</strong>, select a plan, choose your payment method, make the payment to the displayed address, upload proof, and submit. Your investment will be activated after admin review.
        </div>
      </div>
    </div>
  </div>

  <!-- Payment method tabs -->
  <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-bottom:24px;">
    <?php foreach($wallets as $w):
      $ms = $method_styles[$w['method']] ?? ['?','#666','Method',''];
    ?>
    <div class="pay-method" data-method="<?= $w['method'] ?>" style="flex-direction:column;text-align:center;padding:14px 10px;">
      <div style="width:38px;height:38px;border-radius:10px;background:<?= $ms[1] ?>18;color:<?= $ms[1] ?>;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:18px;margin:0 auto 6px;">
        <?= $ms[0] ?>
      </div>
      <div style="font-size:12px;font-weight:600;"><?= $ms[2] ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Wallet info panels -->
  <?php foreach($wallets as $w):
    $ms = $method_styles[$w['method']] ?? ['?','#666','Method',''];
  ?>
  <div class="wallet-info" data-method="<?= $w['method'] ?>" style="display:none;">
    <div class="card" style="border-color:<?= $ms[1] ?>30;">
      <div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;">
        <div style="width:48px;height:48px;border-radius:12px;background:<?= $ms[1] ?>18;color:<?= $ms[1] ?>;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:22px;">
          <?= $ms[0] ?>
        </div>
        <div>
          <div style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;"><?= $ms[2] ?></div>
          <div style="font-size:13px;color:var(--text-muted);"><?= $ms[3] ?></div>
        </div>
      </div>
      <div style="font-size:12px;color:var(--text-muted);margin-bottom:8px;text-transform:uppercase;font-weight:700;letter-spacing:.5px;">Payment Address</div>
      <div class="copy-group" style="margin-bottom:16px;">
        <input type="text" value="<?= htmlspecialchars($w['address']) ?>" readonly>
        <button type="button" class="copy-btn" data-copy="<?= htmlspecialchars($w['address']) ?>">
          <i class="bi bi-copy"></i>
        </button>
      </div>
      <div style="background:rgba(245,158,11,0.07);border:1px solid rgba(245,158,11,0.2);border-radius:8px;padding:12px 16px;font-size:13px;color:#fbbf24;">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <strong>Important:</strong> After making your payment, go to <a href="<?= SITE_URL ?>/user/plans.php" style="color:var(--accent);">Investment Plans</a>, select a plan and submit your payment proof.
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <div style="text-align:center;margin-top:24px;">
    <a href="<?= SITE_URL ?>/user/plans.php" class="btn btn-primary btn-lg">
      <i class="bi bi-layers-fill"></i> Browse Investment Plans
    </a>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
