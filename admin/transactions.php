<?php
$page_title = 'All Transactions';
require_once __DIR__ . '/layout_top.php';

$page   = max(1,(int)($_GET['page']??1));
$per    = 20; $off = ($page-1)*$per;
$filter = sanitize($_GET['type']??'');
$search = sanitize($_GET['search']??'');

$where  = "WHERE 1=1";
$params = [];
if ($filter) { $where .= " AND t.type=?"; $params[] = $filter; }
if ($search) { $where .= " AND (u.fullname LIKE ? OR u.email LIKE ? OR t.reference LIKE ?)"; $params = array_merge($params,["%$search%","%$search%","%$search%"]); }

$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM transactions t JOIN users u ON t.user_id=u.id $where");
$total_stmt->execute($params);
$total_rows  = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows/$per);

$stmt = $pdo->prepare("SELECT t.*, u.fullname, u.email FROM transactions t JOIN users u ON t.user_id=u.id $where ORDER BY t.created_at DESC LIMIT $per OFFSET $off");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$type_colors = ['deposit'=>'#60a5fa','withdrawal'=>'#a78bfa','roi'=>'#4ade80','referral_bonus'=>'#f59e0b','commission'=>'var(--accent)','refund'=>'#ec4899','adjustment'=>'#94a3b8'];
?>

<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;align-items:center;">
  <form style="display:flex;gap:8px;flex:1;min-width:200px;" method="GET">
    <div class="input-group" style="flex:1;">
      <i class="bi bi-search input-group-icon"></i>
      <input type="text" name="search" class="form-control" placeholder="Search user, ref..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <?php if($filter): ?><input type="hidden" name="type" value="<?= $filter ?>"><?php endif; ?>
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
  </form>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="?" class="btn btn-sm <?= !$filter?'btn-primary':'btn-outline' ?>">All</a>
    <?php foreach(['deposit','withdrawal','roi','referral_bonus','refund','adjustment'] as $t): ?>
      <a href="?type=<?= $t ?>" class="btn btn-sm <?= $filter===$t?'btn-primary':'btn-outline' ?>"><?= ucwords(str_replace('_',' ',$t)) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div style="font-size:13px;color:var(--text-muted);margin-bottom:16px;"><?= $total_rows ?> transactions</div>

<div class="table-wrap">
  <table class="btw-table">
    <thead><tr>
      <th>Type</th><th>User</th><th>Reference</th><th>Amount</th><th>Fee</th><th>Net</th><th>Method</th><th>Status</th><th>Date</th>
    </tr></thead>
    <tbody>
      <?php if(empty($transactions)): ?>
        <tr><td colspan="9" style="text-align:center;padding:32px;color:var(--text-muted);">No transactions.</td></tr>
      <?php else: ?>
      <?php foreach($transactions as $t):
        $c = $type_colors[$t['type']] ?? '#94a3b8';
      ?>
      <tr>
        <td>
          <span style="font-size:12px;font-weight:600;color:<?= $c ?>;background:<?= $c ?>18;padding:3px 10px;border-radius:20px;text-transform:capitalize;white-space:nowrap;">
            <?= str_replace('_',' ',$t['type']) ?>
          </span>
        </td>
        <td>
          <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($t['fullname']) ?></div>
          <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($t['email']) ?></div>
        </td>
        <td><code style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($t['reference']??'—') ?></code></td>
        <td style="font-weight:700;">$<?= number_format($t['amount'],2) ?></td>
        <td style="color:#f59e0b;"><?= $t['fee']>0?'$'.number_format($t['fee'],2):'—' ?></td>
        <td style="font-weight:700;color:<?= $t['net_amount']>=0?'#4ade80':'#f87171' ?>;">
          <?= $t['net_amount']>=0?'+':'' ?>$<?= number_format($t['net_amount'],2) ?>
        </td>
        <td style="font-size:12px;text-transform:capitalize;"><?= $t['payment_method']?: '—' ?></td>
        <td><?= get_status_badge($t['status']) ?></td>
        <td style="font-size:12px;color:var(--text-muted);"><?= format_date($t['created_at']) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if($total_pages > 1): ?>
<div class="pagination">
  <a href="?page=<?= $page-1 ?>&type=<?= $filter ?>&search=<?= $search ?>" class="page-link <?= $page<=1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i></a>
  <?php for($i=1;$i<=$total_pages;$i++): ?>
    <a href="?page=<?= $i ?>&type=<?= $filter ?>&search=<?= $search ?>" class="page-link <?= $i==$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <a href="?page=<?= $page+1 ?>&type=<?= $filter ?>&search=<?= $search ?>" class="page-link <?= $page>=$total_pages?'disabled':'' ?>"><i class="bi bi-chevron-right"></i></a>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
