<?php
$page_title = 'Referral Program';
require_once __DIR__ . '/layout_top.php';

$ref_link = SITE_URL . '/register.php?ref=' . $user['referral_code'];

$referred = $pdo->prepare("SELECT u.fullname, u.email, u.created_at, u.total_invested, (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.user_id=? AND t.type='referral_bonus' AND t.description LIKE CONCAT('%',u.fullname,'%')) as bonus FROM users u WHERE u.referred_by=? ORDER BY u.created_at DESC");
$referred->execute([$user['id'], $user['id']]);
$referrals = $referred->fetchAll();

$total_bonus = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type='referral_bonus'");
$total_bonus->execute([$user['id']]);
$total_bonus_earned = $total_bonus->fetchColumn();
?>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:28px;">
  <div class="stat-card">
    <div class="stat-icon gold"><i class="bi bi-people-fill"></i></div>
    <div>
      <div class="stat-value"><?= count($referrals) ?></div>
      <div class="stat-label">Total Referrals</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="bi bi-gift-fill"></i></div>
    <div>
      <div class="stat-value">$<?= number_format($total_bonus_earned,2) ?></div>
      <div class="stat-label">Total Bonus Earned</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon cyan"><i class="bi bi-wallet2"></i></div>
    <div>
      <div class="stat-value">$<?= number_format($user['bonus_balance'],2) ?></div>
      <div class="stat-label">Bonus Balance</div>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1.4fr;gap:24px;align-items:start;">
  <!-- Referral link -->
  <div class="card">
    <div style="text-align:center;margin-bottom:24px;">
      <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 16px;">🎁</div>
      <h3 style="font-family:'Outfit',sans-serif;font-size:20px;font-weight:800;margin-bottom:8px;">Share & Earn</h3>
      <p style="font-size:14px;color:var(--text-muted);">Earn referral bonuses when your friends invest. Bonus percentage depends on the plan they choose.</p>
    </div>

    <div class="form-group">
      <label>Your Referral Code</label>
      <div class="copy-group">
        <input type="text" value="<?= htmlspecialchars($user['referral_code']) ?>" readonly>
        <button type="button" class="copy-btn" data-copy="<?= htmlspecialchars($user['referral_code']) ?>">
          <i class="bi bi-copy"></i>
        </button>
      </div>
    </div>

    <div class="form-group">
      <label>Your Referral Link</label>
      <div class="copy-group">
        <input type="text" value="<?= htmlspecialchars($ref_link) ?>" readonly>
        <button type="button" class="copy-btn" data-copy="<?= htmlspecialchars($ref_link) ?>">
          <i class="bi bi-copy"></i>
        </button>
      </div>
    </div>

    <div style="background:rgba(0,212,170,0.06);border:1px solid rgba(0,212,170,0.15);border-radius:10px;padding:16px;margin-top:8px;">
      <div style="font-size:13px;font-weight:700;margin-bottom:10px;color:var(--accent);">Referral Bonus Rates</div>
      <?php
      $plans = $pdo->query("SELECT name, referral_bonus, color FROM plans WHERE status='active' ORDER BY sort_order")->fetchAll();
      foreach($plans as $p): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
        <span style="font-size:13px;"><?= htmlspecialchars($p['name']) ?></span>
        <span style="font-size:13px;font-weight:700;color:<?= $p['color'] ?>;"><?= $p['referral_bonus'] ?>%</span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Referrals list -->
  <div>
    <h3 style="font-family:'Outfit',sans-serif;font-size:17px;font-weight:700;margin-bottom:16px;">Your Referrals (<?= count($referrals) ?>)</h3>
    <?php if(empty($referrals)): ?>
      <div class="card" style="text-align:center;padding:40px;">
        <i class="bi bi-people" style="font-size:40px;opacity:.2;display:block;margin-bottom:12px;"></i>
        <p style="color:var(--text-muted);font-size:14px;">No referrals yet. Share your link to earn bonuses!</p>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="btw-table">
        <thead><tr><th>User</th><th>Joined</th><th>Invested</th></tr></thead>
        <tbody>
          <?php foreach($referrals as $r): ?>
          <tr>
            <td>
              <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($r['fullname']) ?></div>
              <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($r['email']) ?></div>
            </td>
            <td style="font-size:13px;color:var(--text-muted);"><?= format_date($r['created_at']) ?></td>
            <td style="font-weight:700;color:var(--accent);">$<?= number_format($r['total_invested'],2) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
