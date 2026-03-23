<?php
$page_title = 'Transactions';
require_once __DIR__ . '/layout_top.php';

$page   = max(1,(int)($_GET['page']??1));
$per    = 15; $off = ($page-1)*$per;
$filter = sanitize($_GET['type']??'');

$where  = "WHERE user_id=?";
$params = [$user['id']];
if ($filter) { $where .= " AND type=?"; $params[] = $filter; }

$total = $pdo->prepare("SELECT COUNT(*) FROM transactions $where");
$total->execute($params);
$total_rows  = $total->fetchColumn();
$total_pages = ceil($total_rows/$per);

$stmt = $pdo->prepare("SELECT * FROM transactions $where ORDER BY created_at DESC LIMIT $per OFFSET $off");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$type_colors = [
    'deposit'=>'#60a5fa','withdrawal'=>'#a78bfa','roi'=>'#4ade80',
    'referral_bonus'=>'#f59e0b','commission'=>'var(--accent)','refund'=>'#ec4899',
    'adjustment'=>'#94a3b8','transfer'=>'#fb923c'
];
$type_icons = [
    'deposit'=>'bi-arrow-down-circle','withdrawal'=>'bi-arrow-up-circle',
    'roi'=>'bi-graph-up','referral_bonus'=>'bi-gift','commission'=>'bi-percent',
    'refund'=>'bi-arrow-counterclockwise','adjustment'=>'bi-sliders','transfer'=>'bi-arrow-left-right'
];
?>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;align-items:center;justify-content:space-between;">
  <h3 style="font-family:'Outfit',sans-serif;font-size:18px;font-weight:700;">Transaction History</h3>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="?" class="btn btn-sm <?= !$filter?'btn-primary':'btn-outline' ?>">All</a>
    <?php foreach(['deposit','withdrawal','roi','referral_bonus','refund','adjustment'] as $t): ?>
      <a href="?type=<?= $t ?>" class="btn btn-sm <?= $filter===$t?'btn-primary':'btn-outline' ?>"><?= ucwords(str_replace('_',' ',$t)) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div style="font-size:13px;color:var(--text-muted);margin-bottom:16px;"><?= $total_rows ?> transaction<?= $total_rows!=1?'s':'' ?></div>

<?php if(empty($transactions)): ?>
  <div class="card" style="text-align:center;padding:60px;">
    <i class="bi bi-receipt" style="font-size:48px;opacity:.2;display:block;margin-bottom:16px;"></i>
    <p style="color:var(--text-muted);">No transactions yet.</p>
  </div>
<?php else: ?>
<div class="table-wrap">
  <table class="btw-table">
    <thead><tr>
      <th>Type</th><th>Reference</th><th>Amount</th><th>Fee</th><th>Net</th><th>Method</th><th>Description</th><th>Status</th><th>Date</th>
    </tr></thead>
    <tbody>
      <?php foreach($transactions as $t):
        $color = $type_colors[$t['type']] ?? '#94a3b8';
        $icon  = $type_icons[$t['type']] ?? 'bi-receipt';
        $is_credit = in_array($t['type'],['roi','referral_bonus','refund','adjustment']);
        // adjustments could be negative net
      ?>
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:8px;">
            <div style="width:32px;height:32px;border-radius:8px;background:<?= $color ?>18;color:<?= $color ?>;display:flex;align-items:center;justify-content:center;font-size:14px;">
              <i class="bi <?= $icon ?>"></i>
            </div>
            <span style="font-size:12px;font-weight:600;color:<?= $color ?>;text-transform:capitalize;"><?= str_replace('_',' ',$t['type']) ?></span>
          </div>
        </td>
        <td><code style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($t['reference']??'—') ?></code></td>
        <td style="font-weight:700;">$<?= number_format($t['amount'],2) ?></td>
        <td style="color:#f59e0b;"><?= $t['fee'] > 0 ? '$'.number_format($t['fee'],2) : '—' ?></td>
        <td style="font-weight:700;color:<?= $t['net_amount'] >= 0 ? '#4ade80' : '#f87171' ?>;">
          <?= $t['net_amount'] >= 0 ? '+' : '' ?>$<?= number_format($t['net_amount'],2) ?>
        </td>
        <td style="font-size:12px;text-transform:capitalize;"><?= $t['payment_method'] ?: '—' ?></td>
        <td style="font-size:12px;color:var(--text-muted);max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($t['description']??'') ?></td>
        <td><?= get_status_badge($t['status']) ?></td>
        <td style="font-size:12px;color:var(--text-muted);"><?= format_date($t['created_at']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Pagination -->
<?php if($total_pages > 1): ?>
<div class="pagination">
  <a href="?page=<?= $page-1 ?>&type=<?= $filter ?>" class="page-link <?= $page<=1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i></a>
  <?php for($i=1;$i<=$total_pages;$i++): ?>
    <a href="?page=<?= $i ?>&type=<?= $filter ?>" class="page-link <?= $i==$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <a href="?page=<?= $page+1 ?>&type=<?= $filter ?>" class="page-link <?= $page>=$total_pages?'disabled':'' ?>"><i class="bi bi-chevron-right"></i></a>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
