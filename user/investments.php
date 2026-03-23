<?php
$page_title = 'My Investments';
require_once __DIR__ . '/layout_top.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$per  = 10;
$off  = ($page - 1) * $per;
$filter = sanitize($_GET['status'] ?? '');

$where = "WHERE i.user_id = ?";
$params = [$user['id']];
if ($filter) { $where .= " AND i.status = ?"; $params[] = $filter; }

$total = $pdo->prepare("SELECT COUNT(*) FROM investments i $where");
$total->execute($params);
$total_rows = $total->fetchColumn();
$total_pages = ceil($total_rows / $per);

$stmt = $pdo->prepare("SELECT i.*, p.name as plan_name, p.color, p.icon, p.roi_type FROM investments i JOIN plans p ON i.plan_id=p.id $where ORDER BY i.created_at DESC LIMIT $per OFFSET $off");
$stmt->execute($params);
$investments = $stmt->fetchAll();

$flash = get_flash();
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
  <div>
    <h3 style="font-family:'Outfit',sans-serif;font-size:18px;font-weight:700;">My Investment Portfolio</h3>
    <p style="color:var(--text-muted);font-size:14px;"><?= $total_rows ?> total investment<?= $total_rows!=1?'s':'' ?></p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <?php foreach(['','pending','active','in_progress','completed','cancelled'] as $s): ?>
    <a href="?status=<?= $s ?>" class="btn btn-sm <?= $filter===$s?'btn-primary':'btn-outline' ?>">
      <?= $s ? ucwords(str_replace('_',' ',$s)) : 'All' ?>
    </a>
    <?php endforeach; ?>
    <a href="<?= SITE_URL ?>/user/plans.php" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-circle"></i> New Investment
    </a>
  </div>
</div>

<?php if(empty($investments)): ?>
  <div class="card" style="text-align:center;padding:60px;">
    <i class="bi bi-graph-up" style="font-size:48px;color:var(--text-muted);opacity:.3;display:block;margin-bottom:16px;"></i>
    <h4 style="font-family:'Outfit',sans-serif;margin-bottom:8px;">No Investments Found</h4>
    <p style="color:var(--text-muted);font-size:14px;margin-bottom:20px;">Start your investment journey today.</p>
    <a href="<?= SITE_URL ?>/user/plans.php" class="btn btn-primary">Browse Plans</a>
  </div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:16px;">
  <?php foreach($investments as $inv):
    $progress = 0;
    if ($inv['start_date'] && $inv['end_date']) {
      $total_days = max(1, (strtotime($inv['end_date']) - strtotime($inv['start_date'])) / 86400);
      $elapsed    = max(0, min($total_days, (time() - strtotime($inv['start_date'])) / 86400));
      $progress   = round(($elapsed / $total_days) * 100);
    }
    $projected = calculate_roi($inv['amount'], $inv['roi_percent'], $inv['duration_days'], $inv['roi_type']);
  ?>
  <div class="card" style="padding:0;overflow:hidden;">
    <div style="padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <div style="display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:12px;background:<?= $inv['color'] ?>18;color:<?= $inv['color'] ?>;display:flex;align-items:center;justify-content:center;font-size:20px;">
          <i class="bi <?= $inv['icon'] ?>"></i>
        </div>
        <div>
          <div style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;"><?= htmlspecialchars($inv['plan_name']) ?></div>
          <div style="font-size:12px;color:var(--text-muted);">ID: #<?= str_pad($inv['id'],6,'0',STR_PAD_LEFT) ?> · <?= format_datetime($inv['created_at']) ?></div>
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
        <?= get_status_badge($inv['status']) ?>
        <button class="btn btn-outline btn-sm" onclick="openModal('detail-<?= $inv['id'] ?>')">
          <i class="bi bi-eye"></i> Details
        </button>
      </div>
    </div>
    <div style="padding:20px 24px;display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:20px;">
      <div>
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">Amount Invested</div>
        <div style="font-family:'Outfit',sans-serif;font-size:20px;font-weight:700;">$<?= number_format($inv['amount'],2) ?></div>
      </div>
      <div>
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">ROI Rate</div>
        <div style="font-size:18px;font-weight:700;color:<?= $inv['color'] ?>;"><?= $inv['roi_percent'] ?>% <span style="font-size:13px;font-weight:400;color:var(--text-muted);"><?= $inv['roi_type'] ?></span></div>
      </div>
      <div>
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">ROI Earned</div>
        <div style="font-size:18px;font-weight:700;color:#4ade80;">$<?= number_format($inv['roi_earned'],2) ?></div>
      </div>
      <div>
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">Projected Total ROI</div>
        <div style="font-size:18px;font-weight:700;color:var(--accent);">$<?= number_format($projected,2) ?></div>
      </div>
      <div>
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">Payment Method</div>
        <div style="font-size:15px;font-weight:600;text-transform:capitalize;"><?= $inv['payment_method'] ?></div>
      </div>
      <div>
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px;">Duration</div>
        <div style="font-size:15px;font-weight:600;"><?= $inv['duration_days'] ?> days</div>
      </div>
    </div>
    <?php if(in_array($inv['status'],['active','in_progress'])): ?>
    <div style="padding:0 24px 20px;">
      <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--text-muted);margin-bottom:8px;">
        <span>Progress: <?= $progress ?>%</span>
        <span><?= $inv['start_date'] ? format_date($inv['start_date']) : 'N/A' ?> → <?= $inv['end_date'] ? format_date($inv['end_date']) : 'N/A' ?></span>
      </div>
      <div class="progress-bar-wrap">
        <div class="progress-bar-fill" style="width:<?= $progress ?>%;background:<?= $inv['color'] ?>;"></div>
      </div>
    </div>
    <?php endif; ?>
    <?php if($inv['admin_note']): ?>
    <div style="padding:12px 24px 16px;border-top:1px solid var(--border);">
      <div style="background:rgba(96,165,250,0.08);border:1px solid rgba(96,165,250,0.15);border-radius:8px;padding:10px 14px;font-size:13px;color:#93c5fd;">
        <i class="bi bi-info-circle-fill"></i> <strong>Admin Note:</strong> <?= htmlspecialchars($inv['admin_note']) ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Detail Modal -->
  <div class="modal-overlay" id="detail-<?= $inv['id'] ?>">
    <div class="modal-box">
      <div class="modal-header">
        <div class="modal-title"><?= htmlspecialchars($inv['plan_name']) ?> Details</div>
        <button class="modal-close" onclick="closeModal('detail-<?= $inv['id'] ?>')"><i class="bi bi-x"></i></button>
      </div>
      <div class="modal-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <?php $details = [
            ['Investment ID', '#'.str_pad($inv['id'],6,'0',STR_PAD_LEFT)],
            ['Status', get_status_badge($inv['status'])],
            ['Amount', '$'.number_format($inv['amount'],2)],
            ['ROI Rate', $inv['roi_percent'].'% '.$inv['roi_type']],
            ['Duration', $inv['duration_days'].' days'],
            ['ROI Earned', '$'.number_format($inv['roi_earned'],2)],
            ['Payment Method', ucfirst($inv['payment_method'])],
            ['Start Date', $inv['start_date'] ? format_date($inv['start_date']) : 'Pending'],
            ['End Date', $inv['end_date'] ? format_date($inv['end_date']) : 'Pending'],
            ['Submitted', format_datetime($inv['created_at'])],
          ];
          foreach($details as $d): ?>
          <div style="background:rgba(255,255,255,0.03);border-radius:8px;padding:12px;">
            <div style="font-size:11px;color:var(--text-muted);margin-bottom:4px;text-transform:uppercase;"><?= $d[0] ?></div>
            <div style="font-size:14px;font-weight:600;"><?= $d[1] ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php if($inv['txn_hash']): ?>
        <div style="margin-top:12px;background:rgba(255,255,255,0.03);border-radius:8px;padding:12px;">
          <div style="font-size:11px;color:var(--text-muted);margin-bottom:4px;text-transform:uppercase;">Transaction Hash</div>
          <div style="font-size:13px;word-break:break-all;font-family:monospace;"><?= htmlspecialchars($inv['txn_hash']) ?></div>
        </div>
        <?php endif; ?>
        <?php if($inv['payment_proof']): ?>
        <div style="margin-top:12px;">
          <a href="<?= UPLOAD_URL . $inv['payment_proof'] ?>" target="_blank" class="btn btn-outline btn-sm">
            <i class="bi bi-image"></i> View Payment Proof
          </a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Pagination -->
<?php if($total_pages > 1): ?>
<div class="pagination">
  <a href="?page=<?= $page-1 ?>&status=<?= $filter ?>" class="page-link <?= $page<=1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i></a>
  <?php for($i=1;$i<=$total_pages;$i++): ?>
    <a href="?page=<?= $i ?>&status=<?= $filter ?>" class="page-link <?= $i==$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <a href="?page=<?= $page+1 ?>&status=<?= $filter ?>" class="page-link <?= $page>=$total_pages?'disabled':'' ?>"><i class="bi bi-chevron-right"></i></a>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
