<?php
$page_title = 'Reports & Analytics';
require_once __DIR__ . '/layout_top.php';

// Summary numbers
$total_users       = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$new_users_month   = $pdo->query("SELECT COUNT(*) FROM users WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
$total_invested    = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM investments WHERE status IN ('active','in_progress','completed')")->fetchColumn();
$total_roi_paid    = $pdo->query("SELECT COALESCE(SUM(roi_earned),0) FROM investments")->fetchColumn();
$total_withdrawn   = $pdo->query("SELECT COALESCE(SUM(net_amount),0) FROM withdrawals WHERE status='completed'")->fetchColumn();
$pending_inv_total = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM investments WHERE status='pending'")->fetchColumn();
$active_inv_count  = $pdo->query("SELECT COUNT(*) FROM investments WHERE status IN ('active','in_progress')")->fetchColumn();

// Monthly data (last 12 months)
$monthly = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $label = date('M y', strtotime("-$i months"));
    $inv_s = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM investments WHERE DATE_FORMAT(created_at,'%Y-%m')=?");
    $inv_s->execute([$month]);
    $wd_s = $pdo->prepare("SELECT COALESCE(SUM(net_amount),0) FROM withdrawals WHERE DATE_FORMAT(created_at,'%Y-%m')=? AND status='completed'");
    $wd_s->execute([$month]);
    $u_s = $pdo->prepare("SELECT COUNT(*) FROM users WHERE DATE_FORMAT(created_at,'%Y-%m')=?");
    $u_s->execute([$month]);
    $monthly[] = ['label'=>$label,'investments'=>(float)$inv_s->fetchColumn(),'withdrawals'=>(float)$wd_s->fetchColumn(),'users'=>(int)$u_s->fetchColumn()];
}

// Plan distribution
$plan_dist = $pdo->query("SELECT p.name, p.color, COUNT(i.id) as cnt, COALESCE(SUM(i.amount),0) as total FROM plans p LEFT JOIN investments i ON i.plan_id=p.id GROUP BY p.id ORDER BY total DESC")->fetchAll();

// Top investors
$top_investors = $pdo->query("SELECT u.fullname, u.email, u.total_invested, u.total_earnings, u.balance FROM users u ORDER BY u.total_invested DESC LIMIT 10")->fetchAll();
?>

<!-- Summary stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:20px;margin-bottom:28px;">
  <?php $summary = [
    ['Total Users', number_format($total_users), 'blue', 'people-fill', "+$new_users_month this month"],
    ['Funds Invested', '$'.number_format($total_invested), 'cyan', 'graph-up-arrow', "$active_inv_count active"],
    ['ROI Paid Out', '$'.number_format($total_roi_paid), 'green', 'cash-coin', 'All time'],
    ['Withdrawals', '$'.number_format($total_withdrawn), 'purple', 'arrow-up-circle', 'Completed'],
    ['Pending Funds', '$'.number_format($pending_inv_total), 'gold', 'hourglass-split', 'Awaiting approval'],
  ];
  foreach($summary as $s): ?>
  <div class="stat-card">
    <div class="stat-icon <?= $s[2] ?>"><i class="bi bi-<?= $s[3] ?>"></i></div>
    <div>
      <div class="stat-value"><?= $s[1] ?></div>
      <div class="stat-label"><?= $s[0] ?></div>
      <div class="stat-change up" style="font-size:11px;"><?= $s[4] ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Charts row -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;margin-bottom:24px;">
  <!-- Investment chart (simple CSS bar chart) -->
  <div class="card">
    <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;">Monthly Investment Volume (Last 12 Months)</h3>
    <?php
    $max_val = max(array_column($monthly, 'investments') ?: [1]);
    ?>
    <div style="display:flex;align-items:flex-end;gap:8px;height:160px;margin-bottom:12px;">
      <?php foreach($monthly as $m): ?>
      <?php $h = $max_val > 0 ? round(($m['investments']/$max_val)*100) : 0; ?>
      <div style="flex:1;display:flex;flex-direction:column;align-items:center;height:100%;justify-content:flex-end;gap:4px;">
        <div style="font-size:10px;color:var(--accent);font-weight:700;"><?= $m['investments']>0?'$'.number_format($m['investments']/1000,1).'k':'' ?></div>
        <div style="width:100%;background:linear-gradient(180deg,var(--accent),var(--accent2));border-radius:4px 4px 0 0;height:<?= $h ?>%;min-height:<?= $m['investments']>0?'4px':'0' ?>;transition:.5s;"></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="display:flex;gap:8px;">
      <?php foreach($monthly as $m): ?>
        <div style="flex:1;text-align:center;font-size:10px;color:var(--text-muted);"><?= $m['label'] ?></div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Plan distribution -->
  <div class="card">
    <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;">Plan Distribution</h3>
    <?php
    $total_all = array_sum(array_column($plan_dist,'total')) ?: 1;
    foreach($plan_dist as $pd):
      $pct = round(($pd['total']/$total_all)*100);
    ?>
    <div style="margin-bottom:14px;">
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
        <span style="font-weight:600;"><?= htmlspecialchars($pd['name']) ?></span>
        <span style="color:<?= $pd['color'] ?>;font-weight:700;"><?= $pct ?>%</span>
      </div>
      <div class="progress-bar-wrap" style="height:6px;">
        <div class="progress-bar-fill" style="width:<?= $pct ?>%;background:<?= $pd['color'] ?>;"></div>
      </div>
      <div style="font-size:11px;color:var(--text-muted);margin-top:3px;"><?= $pd['cnt'] ?> investments · $<?= number_format($pd['total'],0) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Top Investors -->
<div class="card" style="padding:0;overflow:hidden;">
  <div style="padding:20px 24px;border-bottom:1px solid var(--border);">
    <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;">Top Investors</h3>
  </div>
  <div class="table-wrap" style="border:none;border-radius:0;">
    <table class="btw-table">
      <thead><tr><th>#</th><th>Investor</th><th>Total Invested</th><th>Total Earnings</th><th>Balance</th></tr></thead>
      <tbody>
        <?php foreach($top_investors as $i => $inv): ?>
        <tr>
          <td>
            <?php if($i < 3): ?>
              <span style="font-size:18px;"><?= ['🥇','🥈','🥉'][$i] ?></span>
            <?php else: ?>
              <span style="font-size:13px;color:var(--text-muted);"><?= $i+1 ?></span>
            <?php endif; ?>
          </td>
          <td>
            <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($inv['fullname']) ?></div>
            <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($inv['email']) ?></div>
          </td>
          <td style="font-weight:700;color:var(--accent);">$<?= number_format($inv['total_invested'],2) ?></td>
          <td style="color:#4ade80;font-weight:700;">$<?= number_format($inv['total_earnings'],2) ?></td>
          <td style="font-weight:600;">$<?= number_format($inv['balance'],2) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
