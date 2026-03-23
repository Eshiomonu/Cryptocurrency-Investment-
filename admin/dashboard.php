<?php
$page_title = 'Admin Dashboard';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

// Summary stats
$total_users     = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$active_users    = $pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();
$total_inv       = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM investments WHERE status IN ('active','in_progress','completed')")->fetchColumn();
$total_earnings  = $pdo->query("SELECT COALESCE(SUM(roi_earned),0) FROM investments")->fetchColumn();
$total_withdrawn = $pdo->query("SELECT COALESCE(SUM(net_amount),0) FROM withdrawals WHERE status='completed'")->fetchColumn();
$active_plans    = $pdo->query("SELECT COUNT(*) FROM investments WHERE status IN ('active','in_progress')")->fetchColumn();

$pending_investments = $pdo->query("SELECT i.*, u.fullname, u.email, p.name as plan_name, p.color FROM investments i JOIN users u ON i.user_id=u.id JOIN plans p ON i.plan_id=p.id WHERE i.status='pending' ORDER BY i.created_at DESC LIMIT 8")->fetchAll();
$pending_withdrawals = $pdo->query("SELECT w.*, u.fullname, u.email FROM withdrawals w JOIN users u ON w.user_id=u.id WHERE w.status='pending' ORDER BY w.created_at DESC LIMIT 8")->fetchAll();

// Monthly investments (last 6 months)
$monthly_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $label = date('M', strtotime("-$i months"));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM investments WHERE DATE_FORMAT(created_at,'%Y-%m')=?");
    $stmt->execute([$month]);
    $monthly_data[] = ['label' => $label, 'value' => (float)$stmt->fetchColumn()];
}
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<!-- STAT CARDS -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:28px;">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
    <div>
      <div class="stat-value"><?= number_format($total_users) ?></div>
      <div class="stat-label">Total Users</div>
      <div class="stat-change up"><i class="bi bi-person-check"></i> <?= $active_users ?> active</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon cyan"><i class="bi bi-graph-up-arrow"></i></div>
    <div>
      <div class="stat-value">$<?= number_format($total_inv) ?></div>
      <div class="stat-label">Total Invested</div>
      <div class="stat-change up"><i class="bi bi-activity"></i> <?= $active_plans ?> running</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="bi bi-cash-coin"></i></div>
    <div>
      <div class="stat-value">$<?= number_format($total_earnings) ?></div>
      <div class="stat-label">ROI Paid Out</div>
      <div class="stat-change up"><i class="bi bi-trending-up"></i> All time</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple"><i class="bi bi-arrow-up-circle"></i></div>
    <div>
      <div class="stat-value">$<?= number_format($total_withdrawn) ?></div>
      <div class="stat-label">Total Withdrawn</div>
      <div class="stat-change" style="color:var(--text-muted);"><i class="bi bi-check2-all"></i> Completed</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon gold"><i class="bi bi-hourglass-split"></i></div>
    <div>
      <div class="stat-value"><?= $pending_inv ?></div>
      <div class="stat-label">Pending Investments</div>
      <div class="stat-change" style="color:var(--gold);"><i class="bi bi-clock"></i> Need approval</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon pink"><i class="bi bi-wallet2"></i></div>
    <div>
      <div class="stat-value"><?= $pending_wd ?></div>
      <div class="stat-label">Pending Withdrawals</div>
      <div class="stat-change" style="color:var(--gold);"><i class="bi bi-clock"></i> Need processing</div>
    </div>
  </div>
</div>

<!-- Quick actions bar -->
<div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius);padding:16px 24px;margin-bottom:28px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
  <span style="font-size:13px;color:var(--text-muted);font-weight:600;">Quick Actions:</span>
  <a href="<?= SITE_URL ?>/admin/investments.php?status=pending" class="btn btn-warning btn-sm"><i class="bi bi-graph-up-arrow"></i> Review Investments (<?= $pending_inv ?>)</a>
  <a href="<?= SITE_URL ?>/admin/withdrawals.php?status=pending" class="btn btn-sm" style="background:rgba(167,139,250,0.15);color:#a78bfa;border:1px solid rgba(167,139,250,0.3);"><i class="bi bi-arrow-up-circle"></i> Process Withdrawals (<?= $pending_wd ?>)</a>
  <a href="<?= SITE_URL ?>/admin/users.php" class="btn btn-outline btn-sm"><i class="bi bi-person-plus"></i> Manage Users</a>
  <a href="<?= SITE_URL ?>/admin/plans.php" class="btn btn-outline btn-sm"><i class="bi bi-layers"></i> Edit Plans</a>
  <a href="<?= SITE_URL ?>/admin/settings.php" class="btn btn-outline btn-sm"><i class="bi bi-gear"></i> Settings</a>
</div>

<div style="display:grid;grid-template-columns:1.2fr 1fr;gap:24px;margin-bottom:28px;">
  <!-- Pending Investments -->
  <div class="card" style="padding:0;overflow:hidden;">
    <div style="padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
      <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;">
        <i class="bi bi-hourglass-split" style="color:var(--gold);"></i> Pending Investments
      </h3>
      <a href="<?= SITE_URL ?>/admin/investments.php?status=pending" style="font-size:13px;color:var(--accent);">View All →</a>
    </div>
    <?php if(empty($pending_investments)): ?>
      <div style="padding:32px;text-align:center;color:var(--text-muted);font-size:14px;">
        <i class="bi bi-check2-circle" style="font-size:32px;color:#4ade80;display:block;margin-bottom:8px;"></i>
        All investments reviewed!
      </div>
    <?php else: ?>
      <?php foreach($pending_investments as $inv): ?>
      <div style="padding:14px 24px;border-bottom:1px solid rgba(255,255,255,.03);display:flex;align-items:center;gap:12px;">
        <div style="width:38px;height:38px;border-radius:10px;background:<?= $inv['color'] ?>18;color:<?= $inv['color'] ?>;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;">
          <i class="bi bi-graph-up-arrow"></i>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($inv['fullname']) ?></div>
          <div style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($inv['plan_name']) ?> · <?= format_date($inv['created_at']) ?></div>
        </div>
        <div style="text-align:right;">
          <div style="font-weight:700;font-size:14px;color:var(--accent);">$<?= number_format($inv['amount'],2) ?></div>
          <a href="<?= SITE_URL ?>/admin/investments.php?action=approve&id=<?= $inv['id'] ?>" class="btn btn-success btn-sm" style="padding:3px 10px;font-size:11px;" onclick="return confirm('Approve this investment?')">
            <i class="bi bi-check2"></i> Approve
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Pending Withdrawals -->
  <div class="card" style="padding:0;overflow:hidden;">
    <div style="padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
      <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;">
        <i class="bi bi-arrow-up-circle-fill" style="color:#a78bfa;"></i> Pending Withdrawals
      </h3>
      <a href="<?= SITE_URL ?>/admin/withdrawals.php?status=pending" style="font-size:13px;color:var(--accent);">View All →</a>
    </div>
    <?php if(empty($pending_withdrawals)): ?>
      <div style="padding:32px;text-align:center;color:var(--text-muted);font-size:14px;">
        <i class="bi bi-check2-circle" style="font-size:32px;color:#4ade80;display:block;margin-bottom:8px;"></i>
        No pending withdrawals!
      </div>
    <?php else: ?>
      <?php foreach($pending_withdrawals as $w): ?>
      <div style="padding:14px 24px;border-bottom:1px solid rgba(255,255,255,.03);display:flex;align-items:center;gap:12px;">
        <div class="user-avatar" style="width:36px;height:36px;font-size:13px;">
          <?= strtoupper(substr($w['fullname'],0,1)) ?>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($w['fullname']) ?></div>
          <div style="font-size:12px;color:var(--text-muted);text-transform:capitalize;"><?= $w['method'] ?> · <?= format_date($w['created_at']) ?></div>
        </div>
        <div style="text-align:right;">
          <div style="font-weight:700;font-size:14px;color:#a78bfa;">$<?= number_format($w['amount'],2) ?></div>
          <a href="<?= SITE_URL ?>/admin/withdrawals.php?action=complete&id=<?= $w['id'] ?>" class="btn btn-success btn-sm" style="padding:3px 10px;font-size:11px;" onclick="return confirm('Mark this withdrawal as completed?')">
            <i class="bi bi-check2"></i> Process
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Recent activity log -->
<div class="card" style="padding:0;overflow:hidden;">
  <div style="padding:20px 24px;border-bottom:1px solid var(--border);">
    <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;">Recent Activity Log</h3>
  </div>
  <div class="table-wrap" style="border:none;border-radius:0;">
    <table class="btw-table">
      <thead><tr><th>User/Admin</th><th>Action</th><th>Description</th><th>IP</th><th>Time</th></tr></thead>
      <tbody>
        <?php
        $logs = $pdo->query("SELECT l.*, u.fullname as uname, a.name as aname FROM activity_log l LEFT JOIN users u ON l.user_id=u.id LEFT JOIN admins a ON l.admin_id=a.id ORDER BY l.created_at DESC LIMIT 15")->fetchAll();
        foreach($logs as $log): ?>
        <tr>
          <td>
            <?php if($log['aname']): ?>
              <span style="color:#f87171;font-size:12px;"><i class="bi bi-shield-fill"></i> <?= htmlspecialchars($log['aname']) ?></span>
            <?php elseif($log['uname']): ?>
              <span style="font-size:13px;"><?= htmlspecialchars($log['uname']) ?></span>
            <?php else: ?><span style="color:var(--text-muted);">System</span><?php endif; ?>
          </td>
          <td><code style="font-size:12px;background:rgba(255,255,255,0.05);padding:2px 8px;border-radius:4px;"><?= htmlspecialchars($log['action']) ?></code></td>
          <td style="font-size:13px;color:var(--text-muted);"><?= htmlspecialchars(substr($log['description'],0,60)) ?></td>
          <td style="font-size:12px;color:var(--text-muted);font-family:monospace;"><?= $log['ip_address'] ?></td>
          <td style="font-size:12px;color:var(--text-muted);"><?= format_datetime($log['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
