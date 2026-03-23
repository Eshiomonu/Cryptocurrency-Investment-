<?php
$page_title = 'Manage Investments';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

$all_statuses = ['pending','active','in_progress','completed','cancelled','suspended','rejected'];

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id     = (int)$_GET['id'];
    $action = $_GET['action'];

    $inv_stmt = $pdo->prepare("SELECT * FROM investments WHERE id=?");
    $inv_stmt->execute([$id]);
    $inv = $inv_stmt->fetch();

    if ($inv) {
        $status_map = ['approve'=>'active','activate'=>'active','progress'=>'in_progress','complete'=>'completed','cancel'=>'cancelled','suspend'=>'suspended','reject'=>'rejected'];
        $new_status = isset($status_map[$action]) ? $status_map[$action] : null;

        if ($new_status) {
            $updates = ['status' => $new_status];
            $extra = '';
            if ($new_status === 'active') {
                $start = date('Y-m-d');
                $end   = date('Y-m-d', strtotime("+{$inv['duration_days']} days"));
                $pdo->prepare("UPDATE investments SET status=?, start_date=?, end_date=?, approved_by=?, approved_at=NOW() WHERE id=?")
                    ->execute([$new_status, $start, $end, $admin['id'], $id]);

                // Credit referral bonus if applicable
                $user_stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
                $user_stmt->execute([$inv['user_id']]);
                $inv_user = $user_stmt->fetch();

                $plan_stmt = $pdo->prepare("SELECT * FROM plans WHERE id=?");
                $plan_stmt->execute([$inv['plan_id']]);
                $plan = $plan_stmt->fetch();

                if ($inv_user['referred_by'] && $plan['referral_bonus'] > 0) {
                    $bonus = round($inv['amount'] * ($plan['referral_bonus'] / 100), 2);
                    $pdo->prepare("UPDATE users SET bonus_balance=bonus_balance+?, balance=balance+? WHERE id=?")->execute([$bonus, $bonus, $inv_user['referred_by']]);
                    $ref = generate_ref('REF');
                    $pdo->prepare("INSERT INTO transactions (user_id, investment_id, type, amount, fee, net_amount, description, reference, status) VALUES (?,?,?,?,?,?,?,?,?)")
                        ->execute([$inv_user['referred_by'], $id, 'referral_bonus', $bonus, 0, $bonus, "Referral bonus from {$inv_user['fullname']}", $ref, 'completed']);
                    add_notification($inv_user['referred_by'], 'Referral Bonus!', "You earned a \$$bonus referral bonus.", 'success');
                }
                add_notification($inv['user_id'], 'Investment Activated!', "Your investment has been activated. ROI starts today.", 'investment');
            } elseif ($new_status === 'completed') {
                $pdo->prepare("UPDATE investments SET status=? WHERE id=?")->execute([$new_status, $id]);
                // Return capital if applicable
                $ps = $pdo->prepare("SELECT * FROM plans WHERE id=?");
                $ps->execute([$inv['plan_id']]);
                $plan = $ps->fetch();
                if ($plan && $plan['capital_return']) {
                    $return_amt = $inv['amount'] + $inv['roi_earned'];
                    $pdo->prepare("UPDATE users SET balance=balance+?, total_earnings=total_earnings+? WHERE id=?")->execute([$return_amt, $inv['roi_earned'], $inv['user_id']]);
                    $pdo->prepare("UPDATE investments SET capital_returned=1 WHERE id=?")->execute([$id]);
                    $ref = generate_ref('CPL');
                    $pdo->prepare("INSERT INTO transactions (user_id, investment_id, type, amount, fee, net_amount, description, reference, status) VALUES (?,?,?,?,?,?,?,?,?)")
                        ->execute([$inv['user_id'], $id, 'refund', $return_amt, 0, $return_amt, "Capital + ROI return on plan completion", $ref, 'completed']);
                    add_notification($inv['user_id'], 'Investment Completed!', "Your investment has matured. \$$return_amt credited to your balance.", 'success');
                }
            } else {
                $pdo->prepare("UPDATE investments SET status=? WHERE id=?")->execute([$new_status, $id]);
                add_notification($inv['user_id'], 'Investment Update', "Your investment status has been updated to: $new_status.", 'info');
            }

            log_activity('admin_update_investment', "Changed investment #$id to $new_status", null, $admin['id']);
            set_flash('success', "Investment #$id updated to " . ucfirst($new_status) . ".");
        }
    }
    redirect(SITE_URL.'/admin/investments.php');
}

// Handle bulk status update via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id         = (int)$_POST['inv_id'];
    $new_status = sanitize($_POST['new_status']);
    $note       = sanitize($_POST['admin_note'] ?? '');
    if (in_array($new_status, $all_statuses)) {
        $pdo->prepare("UPDATE investments SET status=?, admin_note=? WHERE id=?")->execute([$new_status, $note, $id]);
        add_notification($pdo->query("SELECT user_id FROM investments WHERE id=$id")->fetchColumn(), 'Investment Status Update', "Your investment status changed to: $new_status. Note: $note", 'info');
        set_flash('success', "Investment #$id status updated to $new_status.");
    }
    redirect(SITE_URL.'/admin/investments.php');
}

// Filters
$status_filter = sanitize($_GET['status'] ?? '');
$search        = sanitize($_GET['search'] ?? '');
$page          = max(1, (int)($_GET['page'] ?? 1));
$per           = 15;
$off           = ($page - 1) * $per;

$where = "WHERE 1=1";
$params = [];
if ($status_filter) { $where .= " AND i.status=?"; $params[] = $status_filter; }
if ($search) { $where .= " AND (u.fullname LIKE ? OR u.email LIKE ? OR p.name LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }

$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM investments i JOIN users u ON i.user_id=u.id JOIN plans p ON i.plan_id=p.id $where");
$total_stmt->execute($params);
$total_rows  = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $per);

$stmt = $pdo->prepare("SELECT i.*, u.fullname, u.email, p.name as plan_name, p.color, p.icon FROM investments i JOIN users u ON i.user_id=u.id JOIN plans p ON i.plan_id=p.id $where ORDER BY i.created_at DESC LIMIT $per OFFSET $off");
$stmt->execute($params);
$investments = $stmt->fetchAll();
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<!-- Filters -->
<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;align-items:center;">
  <form style="display:flex;gap:8px;flex:1;min-width:260px;" method="GET">
    <div class="input-group" style="flex:1;">
      <i class="bi bi-search input-group-icon"></i>
      <input type="text" name="search" class="form-control" placeholder="Search user, plan..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <?php if($status_filter): ?><input type="hidden" name="status" value="<?= $status_filter ?>"><?php endif; ?>
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
  </form>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="?" class="btn btn-sm <?= !$status_filter?'btn-primary':'btn-outline' ?>">All</a>
    <?php foreach($all_statuses as $s): ?>
      <a href="?status=<?= $s ?><?= $search?"&search=$search":'' ?>" class="btn btn-sm <?= $status_filter===$s?'btn-primary':'btn-outline' ?>">
        <?= ucwords(str_replace('_',' ',$s)) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>
<div style="font-size:13px;color:var(--text-muted);margin-bottom:16px;"><?= $total_rows ?> investment<?= $total_rows!=1?'s':'' ?> found</div>

<div class="table-wrap">
  <table class="btw-table">
    <thead><tr>
      <th>#</th><th>User</th><th>Plan</th><th>Amount</th><th>ROI %</th><th>ROI Earned</th>
      <th>Method</th><th>Duration</th><th>Status</th><th>Date</th><th>Actions</th>
    </tr></thead>
    <tbody>
      <?php if(empty($investments)): ?>
        <tr><td colspan="11" style="text-align:center;padding:40px;color:var(--text-muted);">No investments found.</td></tr>
      <?php else: ?>
      <?php foreach($investments as $inv): ?>
      <tr>
        <td style="font-family:monospace;font-size:12px;color:var(--text-muted);">#<?= str_pad($inv['id'],6,'0',STR_PAD_LEFT) ?></td>
        <td>
          <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($inv['fullname']) ?></div>
          <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($inv['email']) ?></div>
        </td>
        <td>
          <div style="display:flex;align-items:center;gap:8px;">
            <div style="width:28px;height:28px;border-radius:7px;background:<?= $inv['color'] ?>18;color:<?= $inv['color'] ?>;display:flex;align-items:center;justify-content:center;font-size:13px;">
              <i class="bi <?= $inv['icon'] ?>"></i>
            </div>
            <span style="font-size:13px;font-weight:600;"><?= htmlspecialchars($inv['plan_name']) ?></span>
          </div>
        </td>
        <td style="font-weight:700;color:var(--accent);">$<?= number_format($inv['amount'],2) ?></td>
        <td style="font-weight:600;color:<?= $inv['color'] ?>;"><?= $inv['roi_percent'] ?>%</td>
        <td style="color:#4ade80;font-weight:600;">$<?= number_format($inv['roi_earned'],2) ?></td>
        <td style="text-transform:capitalize;font-size:13px;"><?= $inv['payment_method'] ?></td>
        <td style="font-size:13px;"><?= $inv['duration_days'] ?>d
          <?php if($inv['end_date']): ?>
          <div style="font-size:11px;color:var(--text-muted);">ends <?= format_date($inv['end_date']) ?></div>
          <?php endif; ?>
        </td>
        <td><?= get_status_badge($inv['status']) ?></td>
        <td style="font-size:12px;color:var(--text-muted);"><?= format_date($inv['created_at']) ?></td>
        <td>
          <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <!-- Quick action buttons based on current status -->
            <?php if($inv['status'] === 'pending'): ?>
              <a href="?action=approve&id=<?= $inv['id'] ?>" class="btn btn-success btn-sm" onclick="return confirm('Approve and activate?')"><i class="bi bi-check2"></i> Approve</a>
              <a href="?action=reject&id=<?= $inv['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject this investment?')"><i class="bi bi-x"></i> Reject</a>
            <?php elseif($inv['status'] === 'active'): ?>
              <a href="?action=progress&id=<?= $inv['id'] ?>" class="btn btn-sm" style="background:rgba(96,165,250,0.15);color:#60a5fa;border:1px solid rgba(96,165,250,0.3);" onclick="return confirm('Mark as In Progress?')"><i class="bi bi-activity"></i> Progress</a>
              <a href="?action=complete&id=<?= $inv['id'] ?>" class="btn btn-sm" style="background:rgba(167,139,250,0.15);color:#a78bfa;border:1px solid rgba(167,139,250,0.3);" onclick="return confirm('Mark as completed?')"><i class="bi bi-flag"></i> Complete</a>
            <?php elseif($inv['status'] === 'in_progress'): ?>
              <a href="?action=complete&id=<?= $inv['id'] ?>" class="btn btn-sm" style="background:rgba(167,139,250,0.15);color:#a78bfa;border:1px solid rgba(167,139,250,0.3);" onclick="return confirm('Mark as completed and return capital?')"><i class="bi bi-flag-fill"></i> Complete</a>
            <?php endif; ?>
            <!-- Always show edit/detail button -->
            <button class="btn btn-outline btn-sm" onclick="openStatusModal(<?= $inv['id'] ?>, '<?= $inv['status'] ?>')">
              <i class="bi bi-pencil"></i>
            </button>
            <?php if($inv['payment_proof']): ?>
              <a href="<?= UPLOAD_URL . $inv['payment_proof'] ?>" target="_blank" class="btn btn-outline btn-sm"><i class="bi bi-image"></i></a>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Pagination -->
<?php if($total_pages > 1): ?>
<div class="pagination">
  <a href="?page=<?= $page-1 ?>&status=<?= $status_filter ?>&search=<?= $search ?>" class="page-link <?= $page<=1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i></a>
  <?php for($i=1;$i<=$total_pages;$i++): ?>
    <a href="?page=<?= $i ?>&status=<?= $status_filter ?>&search=<?= $search ?>" class="page-link <?= $i==$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <a href="?page=<?= $page+1 ?>&status=<?= $status_filter ?>&search=<?= $search ?>" class="page-link <?= $page>=$total_pages?'disabled':'' ?>"><i class="bi bi-chevron-right"></i></a>
</div>
<?php endif; ?>

<!-- Status Update Modal -->
<div class="modal-overlay" id="statusModal">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title">Update Investment Status</div>
      <button class="modal-close" onclick="closeModal('statusModal')"><i class="bi bi-x"></i></button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="update_status" value="1">
        <input type="hidden" name="inv_id" id="modal-inv-id">
        <div class="form-group">
          <label>New Status</label>
          <select name="new_status" id="modal-new-status" class="form-control" required>
            <?php foreach($all_statuses as $s): ?>
              <option value="<?= $s ?>"><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Admin Note (optional)</label>
          <textarea name="admin_note" class="form-control" rows="3" placeholder="Leave a note for the user..."></textarea>
        </div>
        <div class="modal-footer" style="padding:0;margin-top:8px;justify-content:flex-end;">
          <button type="button" class="btn btn-outline" onclick="closeModal('statusModal')">Cancel</button>
          <button type="submit" class="btn btn-primary">Update Status</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extra_js = "<script>
function openStatusModal(id, currentStatus) {
  document.getElementById('modal-inv-id').value = id;
  document.getElementById('modal-new-status').value = currentStatus;
  openModal('statusModal');
}
</script>";
require_once __DIR__ . '/layout_bottom.php';
?>
