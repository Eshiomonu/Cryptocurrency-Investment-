<?php
$page_title = 'Manage Users';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

// ── Handle status actions ────────────────────────────────────
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id     = (int)$_GET['id'];
    $action = $_GET['action'];
    $umap   = ['activate'=>'active','suspend'=>'suspended','ban'=>'banned'];
    $new_status = $umap[$action] ?? null;
    if ($new_status) {
        $pdo->prepare("UPDATE users SET status=? WHERE id=?")->execute([$new_status, $id]);
        add_notification($id, 'Account Update', "Your account status has been updated to: $new_status.", $new_status==='active'?'success':'warning');
        set_flash('success', "User #$id status changed to $new_status.");
    }
    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
        set_flash('success', "User #$id deleted.");
    }
    redirect(SITE_URL.'/admin/users.php');
}

// ── Handle full financial adjustment (NEW) ───────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_finances'])) {
    $uid   = (int)$_POST['user_id'];
    $note  = sanitize($_POST['note'] ?? 'Admin adjustment');

    // Fields that can be set directly (SET to exact value) or adjusted (+/-)
    $direct_fields = [
        'balance'        => 'balance',
        'bonus_balance'  => 'bonus_balance',
        'total_earnings' => 'total_earnings',
        'total_invested' => 'total_invested',
        'total_withdrawn'=> 'total_withdrawn',
    ];

    // Also handle ROI on active investments
    $roi_adjust = isset($_POST['roi_adjust']) ? (float)$_POST['roi_adjust'] : null;
    $roi_type   = sanitize($_POST['roi_adjust_type'] ?? 'add'); // add or set

    $updates = [];
    $params  = [];

    foreach ($direct_fields as $post_key => $db_col) {
        if (isset($_POST[$post_key]) && $_POST[$post_key] !== '') {
            $val  = (float)$_POST[$post_key];
            $mode = sanitize($_POST[$post_key . '_mode'] ?? 'set');
            if ($mode === 'add') {
                $updates[] = "`$db_col` = `$db_col` + ?";
            } elseif ($mode === 'deduct') {
                $updates[] = "`$db_col` = GREATEST(0, `$db_col` - ?)";
            } else { // set
                $updates[] = "`$db_col` = ?";
            }
            $params[] = abs($val);
        }
    }

    if (!empty($updates)) {
        $params[] = $uid;
        $pdo->prepare("UPDATE users SET " . implode(', ', $updates) . " WHERE id=?")
            ->execute($params);
    }

    // Adjust ROI on investments
    if ($roi_adjust !== null && $roi_adjust > 0) {
        if ($roi_type === 'set') {
            $pdo->prepare("UPDATE investments SET roi_earned=? WHERE user_id=? AND status IN ('active','in_progress')")
                ->execute([$roi_adjust, $uid]);
        } else {
            $pdo->prepare("UPDATE investments SET roi_earned=roi_earned+? WHERE user_id=? AND status IN ('active','in_progress')")
                ->execute([$roi_adjust, $uid]);
        }
    }

    // Log transaction for balance changes
    $ref = generate_ref('ADJ');
    $pdo->prepare("INSERT INTO transactions (user_id, type, amount, fee, net_amount, description, reference, status) VALUES (?,?,?,?,?,?,?,?)")
        ->execute([$uid, 'adjustment', 0, 0, 0, "Admin financial adjustment: $note", $ref, 'completed']);

    add_notification($uid, 'Account Updated', "Your account financials have been updated by admin. $note", 'info');
    log_activity('admin_finance_adj', "Financial adjustment for user #$uid — $note", null, $admin['id']);
    set_flash('success', "Financial data for user #$uid updated successfully.");
    redirect(SITE_URL.'/admin/users.php');
}

// ── Handle add user ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $fullname = sanitize($_POST['fullname']);
    $username = sanitize($_POST['username']);
    $email    = strtolower(trim($_POST['email']));
    $password = $_POST['password'];
    $phone    = sanitize($_POST['phone'] ?? '');
    $country  = sanitize($_POST['country'] ?? '');
    $balance  = (float)($_POST['balance'] ?? 0);
    $status   = sanitize($_POST['status'] ?? 'active');

    $check = $pdo->prepare("SELECT id FROM users WHERE email=? OR username=?");
    $check->execute([$email, $username]);
    if ($check->fetch()) {
        set_flash('error', 'Email or username already exists.');
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $code = generate_referral_code();
        $pdo->prepare("INSERT INTO users (fullname,username,email,phone,country,password,balance,referral_code,status) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$fullname,$username,$email,$phone,$country,$hash,$balance,$code,$status]);
        set_flash('success', "User '$fullname' created successfully.");
    }
    redirect(SITE_URL.'/admin/users.php');
}

// ── List / search ─────────────────────────────────────────────
$page    = max(1, (int)($_GET['page'] ?? 1));
$per     = 15;
$off     = ($page - 1) * $per;
$search  = sanitize($_GET['search'] ?? '');
$sfilter = sanitize($_GET['status'] ?? '');

$where  = "WHERE 1=1";
$params = [];
if ($search)  { $where .= " AND (fullname LIKE ? OR email LIKE ? OR username LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if ($sfilter) { $where .= " AND status=?"; $params[] = $sfilter; }

$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM users $where");
$total_stmt->execute($params);
$total_rows  = $total_stmt->fetchColumn();
$total_pages = ceil($total_rows / $per);

$stmt = $pdo->prepare("SELECT * FROM users $where ORDER BY created_at DESC LIMIT $per OFFSET $off");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close">
    <i class="bi bi-<?= $flash['type']==='success'?'check-circle':'x-circle' ?>-fill"></i>
    <?= htmlspecialchars($flash['message']) ?>
  </div>
<?php endif; ?>

<!-- Filter bar -->
<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;align-items:center;">
  <form style="display:flex;gap:8px;flex:1;min-width:240px;" method="GET">
    <div class="input-group" style="flex:1;">
      <i class="bi bi-search input-group-icon"></i>
      <input type="text" name="search" class="form-control" placeholder="Search name, email, username..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <?php if($sfilter): ?><input type="hidden" name="status" value="<?= $sfilter ?>"><?php endif; ?>
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
  </form>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="?" class="btn btn-sm <?= !$sfilter?'btn-primary':'btn-outline' ?>">All</a>
    <?php foreach(['active','suspended','banned','pending'] as $s): ?>
      <a href="?status=<?= $s ?><?= $search?"&search=".urlencode($search):'' ?>" class="btn btn-sm <?= $sfilter===$s?'btn-primary':'btn-outline' ?>"><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
  </div>
  <button class="btn btn-primary btn-sm" onclick="openModal('addUserModal')">
    <i class="bi bi-person-plus-fill"></i> Add User
  </button>
</div>

<div style="font-size:13px;color:var(--text-muted);margin-bottom:14px;"><?= number_format($total_rows) ?> user<?= $total_rows!=1?'s':'' ?> found</div>

<!-- Users table -->
<div class="table-wrap">
  <table class="btw-table">
    <thead>
      <tr>
        <th>#</th>
        <th>User</th>
        <th>Balance</th>
        <th>Earnings</th>
        <th>Invested</th>
        <th>Bonus</th>
        <th>Withdrawn</th>
        <th>Status</th>
        <th>Joined</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if(empty($users)): ?>
        <tr><td colspan="10" style="text-align:center;padding:40px;color:var(--text-muted);">No users found.</td></tr>
      <?php else: ?>
      <?php foreach($users as $u):
        $ref_count = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by=?");
        $ref_count->execute([$u['id']]);
        $refs = $ref_count->fetchColumn();
        $active_inv = $pdo->prepare("SELECT COUNT(*) FROM investments WHERE user_id=? AND status IN ('active','in_progress','pending')");
        $active_inv->execute([$u['id']]);
        $inv_cnt = $active_inv->fetchColumn();
      ?>
      <tr>
        <td style="font-family:monospace;font-size:11px;color:var(--text-muted);">#<?= str_pad($u['id'],5,'0',STR_PAD_LEFT) ?></td>
        <td>
          <div style="display:flex;align-items:center;gap:10px;">
            <div class="user-avatar" style="width:34px;height:34px;font-size:12px;">
              <?= strtoupper(substr($u['fullname'],0,1)) ?>
            </div>
            <div>
              <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($u['fullname']) ?></div>
              <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($u['email']) ?></div>
              <div style="font-size:10px;color:var(--text-muted);">@<?= htmlspecialchars($u['username']) ?> · <?= $refs ?> refs · <?= $inv_cnt ?> plans</div>
            </div>
          </div>
        </td>
        <td style="font-weight:700;color:var(--accent);">$<?= number_format($u['balance'],2) ?></td>
        <td style="color:#4ade80;font-weight:600;">$<?= number_format($u['total_earnings'],2) ?></td>
        <td style="font-weight:600;">$<?= number_format($u['total_invested'],2) ?></td>
        <td style="color:#ec4899;font-weight:600;">$<?= number_format($u['bonus_balance'],2) ?></td>
        <td style="color:#a78bfa;font-weight:600;">$<?= number_format($u['total_withdrawn'],2) ?></td>
        <td><?= get_status_badge($u['status']) ?></td>
        <td style="font-size:11px;color:var(--text-muted);"><?= format_date($u['created_at']) ?></td>
        <td>
          <div style="display:flex;gap:5px;flex-wrap:wrap;">
            <!-- Finance Adjust button -->
            <button class="btn btn-sm" style="background:rgba(0,212,170,0.12);color:var(--accent);border:1px solid rgba(0,212,170,0.25);"
                    onclick="openFinanceModal(<?= $u['id'] ?>, '<?= htmlspecialchars(addslashes($u['fullname'])) ?>', <?= $u['balance'] ?>, <?= $u['bonus_balance'] ?>, <?= $u['total_earnings'] ?>, <?= $u['total_invested'] ?>, <?= $u['total_withdrawn'] ?>)"
                    title="Adjust Financials">
              <i class="bi bi-sliders"></i>
            </button>
            <?php if($u['status'] !== 'active'): ?>
              <a href="?action=activate&id=<?= $u['id'] ?>" class="btn btn-success btn-sm" title="Activate"><i class="bi bi-check2"></i></a>
            <?php endif; ?>
            <?php if($u['status'] === 'active'): ?>
              <a href="?action=suspend&id=<?= $u['id'] ?><?= $search?"&search=".urlencode($search):'' ?>" class="btn btn-warning btn-sm"
                 onclick="return confirm('Suspend <?= htmlspecialchars(addslashes($u['fullname'])) ?>?')" title="Suspend">
                <i class="bi bi-pause-fill"></i>
              </a>
            <?php endif; ?>
            <?php if($u['status'] !== 'banned'): ?>
              <a href="?action=ban&id=<?= $u['id'] ?>" class="btn btn-danger btn-sm"
                 onclick="return confirm('Permanently ban this user?')" title="Ban">
                <i class="bi bi-ban"></i>
              </a>
            <?php endif; ?>
            <a href="?action=delete&id=<?= $u['id'] ?>" class="btn btn-danger btn-sm"
               onclick="return confirm('Delete user <?= htmlspecialchars(addslashes($u['fullname'])) ?> and ALL their data? This cannot be undone!')" title="Delete">
              <i class="bi bi-trash"></i>
            </a>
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
  <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= $sfilter ?>" class="page-link <?= $page<=1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i></a>
  <?php for($i=1;$i<=$total_pages;$i++): ?>
    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= $sfilter ?>" class="page-link <?= $i==$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= $sfilter ?>" class="page-link <?= $page>=$total_pages?'disabled':'' ?>"><i class="bi bi-chevron-right"></i></a>
</div>
<?php endif; ?>


<!-- ════════════════════════════════════════════════════════
     FINANCIAL ADJUSTMENT MODAL
     ════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="financeModal">
  <div class="modal-box" style="max-width:620px;">
    <div class="modal-header">
      <div class="modal-title">
        <i class="bi bi-sliders" style="color:var(--accent);"></i>
        Adjust Financials — <span id="fin-user-name" style="color:var(--accent);"></span>
      </div>
      <button class="modal-close" onclick="closeModal('financeModal')"><i class="bi bi-x"></i></button>
    </div>
    <div class="modal-body">

      <!-- Current values display -->
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:20px;" id="fin-current-vals">
      </div>

      <form method="POST">
        <input type="hidden" name="adjust_finances" value="1">
        <input type="hidden" name="user_id" id="fin-user-id">

        <div style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.6px;margin-bottom:12px;display:flex;align-items:center;gap:6px;">
          <i class="bi bi-pencil-fill" style="color:var(--accent);"></i> Set New Values (leave blank to skip)
        </div>

        <!-- Helper: mode selector + value input for each field -->
        <?php
        $fin_fields = [
          ['balance',         'bi-wallet2',        '#60a5fa',  'Balance',         'Main account balance'],
          ['bonus_balance',   'bi-gift-fill',      '#ec4899',  'Bonus Balance',   'Referral & bonus credits'],
          ['total_earnings',  'bi-cash-coin',      '#4ade80',  'Total Earnings',  'All-time ROI earnings'],
          ['total_invested',  'bi-graph-up-arrow', '#a78bfa',  'Total Invested',  'All-time invested amount'],
          ['total_withdrawn', 'bi-arrow-up-circle','#f59e0b',  'Total Withdrawn', 'All-time withdrawn amount'],
        ];
        ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;">
          <?php foreach($fin_fields as $ff): [$fkey,$ficon,$fcol,$flabel,$fdesc] = $ff; ?>
          <div style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:10px;padding:14px;">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
              <i class="bi bi-<?= $ficon ?>" style="color:<?= $fcol ?>;font-size:15px;"></i>
              <div>
                <div style="font-size:13px;font-weight:700;"><?= $flabel ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= $fdesc ?></div>
              </div>
            </div>
            <div style="display:flex;gap:6px;margin-bottom:8px;">
              <select name="<?= $fkey ?>_mode" class="form-control" style="flex:0 0 90px;padding:7px 8px;font-size:12px;">
                <option value="set">Set to</option>
                <option value="add">Add</option>
                <option value="deduct">Deduct</option>
              </select>
              <div class="input-group" style="flex:1;">
                <i class="bi bi-currency-dollar input-group-icon" style="font-size:13px;"></i>
                <input type="number" name="<?= $fkey ?>" class="form-control" style="padding:7px 7px 7px 32px;font-size:13px;"
                       step="0.01" min="0" placeholder="0.00">
              </div>
            </div>
          </div>
          <?php endforeach; ?>

          <!-- ROI on active investments -->
          <div style="background:rgba(0,212,170,0.04);border:1px solid rgba(0,212,170,0.15);border-radius:10px;padding:14px;">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
              <i class="bi bi-percent" style="color:var(--accent);font-size:15px;"></i>
              <div>
                <div style="font-size:13px;font-weight:700;">ROI Earned</div>
                <div style="font-size:11px;color:var(--text-muted);">Applied to active investments</div>
              </div>
            </div>
            <div style="display:flex;gap:6px;">
              <select name="roi_adjust_type" class="form-control" style="flex:0 0 90px;padding:7px 8px;font-size:12px;">
                <option value="add">Add</option>
                <option value="set">Set to</option>
              </select>
              <div class="input-group" style="flex:1;">
                <i class="bi bi-currency-dollar input-group-icon" style="font-size:13px;"></i>
                <input type="number" name="roi_adjust" class="form-control" style="padding:7px 7px 7px 32px;font-size:13px;"
                       step="0.01" min="0" placeholder="0.00">
              </div>
            </div>
          </div>
        </div>

        <div class="form-group">
          <label>Admin Note (shown in transaction log)</label>
          <div class="input-group">
            <i class="bi bi-chat-left-text input-group-icon"></i>
            <input type="text" name="note" class="form-control" placeholder="e.g. ROI bonus credit, manual correction...">
          </div>
        </div>

        <div style="background:rgba(245,158,11,0.07);border:1px solid rgba(245,158,11,0.2);border-radius:8px;padding:12px 14px;font-size:12px;color:#fbbf24;margin-bottom:16px;">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <strong>Note:</strong> "Set to" overwrites the existing value. "Add/Deduct" adjusts relative to current value. Leave a field blank to skip it.
        </div>

        <div style="display:flex;gap:10px;">
          <button type="button" class="btn btn-outline" onclick="closeModal('financeModal')" style="flex:1;">Cancel</button>
          <button type="submit" class="btn btn-primary" style="flex:2;">
            <i class="bi bi-check2-circle"></i> Apply Financial Adjustments
          </button>
        </div>
      </form>
    </div>
  </div>
</div>


<!-- ════════════════════════════════════════════════════════
     ADD USER MODAL
     ════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="addUserModal">
  <div class="modal-box" style="max-width:560px;">
    <div class="modal-header">
      <div class="modal-title"><i class="bi bi-person-plus-fill" style="color:var(--accent);"></i> Add New User</div>
      <button class="modal-close" onclick="closeModal('addUserModal')"><i class="bi bi-x"></i></button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="add_user" value="1">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group"><label>Full Name *</label><input type="text" name="fullname" class="form-control" required placeholder="John Doe"></div>
          <div class="form-group"><label>Username *</label><input type="text" name="username" class="form-control" required placeholder="johndoe"></div>
          <div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" required placeholder="john@email.com"></div>
          <div class="form-group"><label>Phone</label><input type="tel" name="phone" class="form-control" placeholder="+1 234 567 890"></div>
          <div class="form-group"><label>Country</label><input type="text" name="country" class="form-control" placeholder="United States"></div>
          <div class="form-group"><label>Starting Balance ($)</label><input type="number" name="balance" class="form-control" value="0" step="0.01" min="0"></div>
          <div class="form-group"><label>Password *</label><input type="password" name="password" class="form-control" required placeholder="Min 8 characters"></div>
          <div class="form-group"><label>Status</label>
            <select name="status" class="form-control">
              <option value="active">Active</option>
              <option value="suspended">Suspended</option>
              <option value="pending">Pending</option>
            </select>
          </div>
        </div>
        <div style="display:flex;gap:10px;margin-top:8px;">
          <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')" style="flex:1;">Cancel</button>
          <button type="submit" class="btn btn-primary" style="flex:2;"><i class="bi bi-person-plus"></i> Create User</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extra_js = '<script>
function openFinanceModal(uid, name, balance, bonus, earnings, invested, withdrawn) {
  document.getElementById("fin-user-id").value = uid;
  document.getElementById("fin-user-name").textContent = name;

  // Populate current values display
  var fields = [
    {label:"Balance",    val:balance,   col:"#60a5fa"},
    {label:"Bonus",      val:bonus,     col:"#ec4899"},
    {label:"Earnings",   val:earnings,  col:"#4ade80"},
    {label:"Invested",   val:invested,  col:"#a78bfa"},
    {label:"Withdrawn",  val:withdrawn, col:"#f59e0b"},
  ];
  var html = "";
  fields.forEach(function(f) {
    html += "<div style=\"background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:8px;padding:10px 12px;\">" +
      "<div style=\"font-size:11px;color:var(--text-muted);margin-bottom:3px;\">" + f.label + "</div>" +
      "<div style=\"font-size:15px;font-weight:700;color:" + f.col + ";\">$" + parseFloat(f.val).toFixed(2) + "</div>" +
      "</div>";
  });
  document.getElementById("fin-current-vals").innerHTML = html;
  openModal("financeModal");
}
</script>';
require_once __DIR__ . '/layout_bottom.php';
?>
