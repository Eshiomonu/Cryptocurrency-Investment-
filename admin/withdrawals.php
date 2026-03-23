<?php
$page_title = 'Manage Withdrawals';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

$all_statuses = ['pending','active','in_progress','completed','failed','cancelled','suspended'];

// Handle quick action
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id     = (int)$_GET['id'];
    $action = $_GET['action'];
    $wdmap = ['complete'=>'completed','process'=>'in_progress','fail'=>'failed','cancel'=>'cancelled','suspend'=>'suspended'];
    $new_status = isset($wdmap[$action]) ? $wdmap[$action] : null;
    if ($new_status) {
        $pdo->prepare("UPDATE withdrawals SET status=?, processed_by=?, processed_at=NOW() WHERE id=?")->execute([$new_status, $admin['id'], $id]);
        $wd = $pdo->prepare("SELECT * FROM withdrawals WHERE id=?");
        $wd->execute([$id]);
        $wd = $wd->fetch();

        if ($new_status === 'completed' && $wd) {
            // Update transaction status
            $pdo->prepare("UPDATE transactions SET status='completed' WHERE user_id=? AND type='withdrawal' AND status='pending' ORDER BY created_at DESC LIMIT 1")->execute([$wd['user_id']]);
            add_notification($wd['user_id'], 'Withdrawal Completed!', "Your withdrawal of \${$wd['net_amount']} has been processed successfully.", 'success');
        } elseif ($new_status === 'failed' && $wd) {
            // Refund balance
            $pdo->prepare("UPDATE users SET balance=balance+? WHERE id=?")->execute([$wd['amount'], $wd['user_id']]);
            add_notification($wd['user_id'], 'Withdrawal Failed', "Your withdrawal of \${$wd['amount']} failed and has been refunded to your balance.", 'error');
        } elseif ($wd) {
            add_notification($wd['user_id'], 'Withdrawal Update', "Your withdrawal status changed to: $new_status.", 'info');
        }
        log_activity('admin_withdrawal', "Changed withdrawal #$id to $new_status", null, $admin['id']);
        set_flash('success', "Withdrawal #$id updated to $new_status.");
    }
    redirect(SITE_URL.'/admin/withdrawals.php');
}

// Handle POST status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_wd'])) {
    $id         = (int)$_POST['wd_id'];
    $new_status = sanitize($_POST['new_status']);
    $note       = sanitize($_POST['admin_note']??'');
    $txn_hash   = sanitize($_POST['txn_hash']??'');
    if (in_array($new_status, $all_statuses)) {
        $pdo->prepare("UPDATE withdrawals SET status=?, admin_note=?, txn_hash=?, processed_by=?, processed_at=NOW() WHERE id=?")
            ->execute([$new_status, $note, $txn_hash, $admin['id'], $id]);
        set_flash('success', "Withdrawal #$id updated.");
    }
    redirect(SITE_URL.'/admin/withdrawals.php');
}

$page   = max(1,(int)($_GET['page']??1));
$per    = 15; $off = ($page-1)*$per;
$sf     = sanitize($_GET['status']??'');
$search = sanitize($_GET['search']??'');

$where  = "WHERE 1=1";
$params = [];
if ($sf)     { $where .= " AND w.status=?"; $params[] = $sf; }
if ($search) { $where .= " AND (u.fullname LIKE ? OR u.email LIKE ?)"; $params = array_merge($params,["%$search%","%$search%"]); }

$total = $pdo->prepare("SELECT COUNT(*) FROM withdrawals w JOIN users u ON w.user_id=u.id $where");
$total->execute($params);
$total_rows  = $total->fetchColumn();
$total_pages = ceil($total_rows/$per);

$stmt = $pdo->prepare("SELECT w.*, u.fullname, u.email FROM withdrawals w JOIN users u ON w.user_id=u.id $where ORDER BY w.created_at DESC LIMIT $per OFFSET $off");
$stmt->execute($params);
$withdrawals = $stmt->fetchAll();
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<!-- Filters -->
<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;align-items:center;">
  <form style="display:flex;gap:8px;flex:1;min-width:200px;" method="GET">
    <div class="input-group" style="flex:1;">
      <i class="bi bi-search input-group-icon"></i>
      <input type="text" name="search" class="form-control" placeholder="Search user..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <?php if($sf): ?><input type="hidden" name="status" value="<?= $sf ?>"><?php endif; ?>
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
  </form>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="?" class="btn btn-sm <?= !$sf?'btn-primary':'btn-outline' ?>">All</a>
    <?php foreach($all_statuses as $s): ?>
      <a href="?status=<?= $s ?>" class="btn btn-sm <?= $sf===$s?'btn-primary':'btn-outline' ?>"><?= ucwords(str_replace('_',' ',$s)) ?></a>
    <?php endforeach; ?>
  </div>
</div>
<div style="font-size:13px;color:var(--text-muted);margin-bottom:16px;"><?= $total_rows ?> withdrawal<?= $total_rows!=1?'s':'' ?></div>

<div class="table-wrap">
  <table class="btw-table">
    <thead><tr>
      <th>#</th><th>User</th><th>Amount</th><th>Fee</th><th>Net</th><th>Method</th><th>Wallet/Account</th><th>Status</th><th>Date</th><th>Actions</th>
    </tr></thead>
    <tbody>
      <?php if(empty($withdrawals)): ?>
        <tr><td colspan="10" style="text-align:center;padding:40px;color:var(--text-muted);">No withdrawals found.</td></tr>
      <?php else: ?>
      <?php foreach($withdrawals as $w): ?>
      <tr>
        <td style="font-family:monospace;font-size:12px;color:var(--text-muted);">#<?= str_pad($w['id'],6,'0',STR_PAD_LEFT) ?></td>
        <td>
          <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($w['fullname']) ?></div>
          <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($w['email']) ?></div>
        </td>
        <td style="font-weight:700;font-size:14px;">$<?= number_format($w['amount'],2) ?></td>
        <td style="color:#f59e0b;">$<?= number_format($w['fee'],2) ?></td>
        <td style="color:#4ade80;font-weight:700;">$<?= number_format($w['net_amount'],2) ?></td>
        <td style="text-transform:capitalize;font-size:13px;"><?= $w['method'] ?></td>
        <td>
          <div style="font-size:12px;font-family:monospace;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($w['wallet_address']) ?>">
            <?= htmlspecialchars($w['wallet_address']) ?>
          </div>
        </td>
        <td><?= get_status_badge($w['status']) ?></td>
        <td style="font-size:12px;color:var(--text-muted);"><?= format_date($w['created_at']) ?></td>
        <td>
          <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <?php if($w['status'] === 'pending'): ?>
              <a href="?action=process&id=<?= $w['id'] ?>" class="btn btn-sm" style="background:rgba(96,165,250,0.15);color:#60a5fa;border:1px solid rgba(96,165,250,0.3);" onclick="return confirm('Mark as In Progress?')"><i class="bi bi-activity"></i></a>
              <a href="?action=complete&id=<?= $w['id'] ?>" class="btn btn-success btn-sm" onclick="return confirm('Mark as completed?')"><i class="bi bi-check2"></i></a>
              <a href="?action=fail&id=<?= $w['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Mark as failed and refund balance?')"><i class="bi bi-x"></i></a>
            <?php elseif($w['status'] === 'in_progress'): ?>
              <a href="?action=complete&id=<?= $w['id'] ?>" class="btn btn-success btn-sm" onclick="return confirm('Mark as completed?')"><i class="bi bi-check2-all"></i> Done</a>
            <?php endif; ?>
            <button class="btn btn-outline btn-sm" onclick="openWdModal(<?= $w['id'] ?>, '<?= $w['status'] ?>')"><i class="bi bi-pencil"></i></button>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if($total_pages > 1): ?>
<div class="pagination">
  <a href="?page=<?= $page-1 ?>&status=<?= $sf ?>" class="page-link <?= $page<=1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i></a>
  <?php for($i=1;$i<=$total_pages;$i++): ?>
    <a href="?page=<?= $i ?>&status=<?= $sf ?>" class="page-link <?= $i==$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <a href="?page=<?= $page+1 ?>&status=<?= $sf ?>" class="page-link <?= $page>=$total_pages?'disabled':'' ?>"><i class="bi bi-chevron-right"></i></a>
</div>
<?php endif; ?>

<!-- Edit Modal -->
<div class="modal-overlay" id="wdModal">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title">Update Withdrawal</div>
      <button class="modal-close" onclick="closeModal('wdModal')"><i class="bi bi-x"></i></button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="update_wd" value="1">
        <input type="hidden" name="wd_id" id="wd-id">
        <div class="form-group">
          <label>New Status</label>
          <select name="new_status" id="wd-status" class="form-control">
            <?php foreach($all_statuses as $s): ?>
              <option value="<?= $s ?>"><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Transaction Hash (optional)</label>
          <input type="text" name="txn_hash" class="form-control" placeholder="Proof of payment hash">
        </div>
        <div class="form-group">
          <label>Admin Note</label>
          <textarea name="admin_note" class="form-control" rows="3" placeholder="Note for the user..."></textarea>
        </div>
        <div class="modal-footer" style="padding:0;margin-top:8px;">
          <button type="button" class="btn btn-outline" onclick="closeModal('wdModal')">Cancel</button>
          <button type="submit" class="btn btn-primary">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extra_js = "<script>
function openWdModal(id, status) {
  document.getElementById('wd-id').value = id;
  document.getElementById('wd-status').value = status;
  openModal('wdModal');
}
</script>";
require_once __DIR__ . '/layout_bottom.php';
?>
