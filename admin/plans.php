<?php
$page_title = 'Manage Plans';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("UPDATE plans SET status='inactive' WHERE id=?")->execute([$id]);
    set_flash('success', 'Plan deactivated.'); redirect(SITE_URL.'/admin/plans.php');
}

// Handle toggle status
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $pdo->prepare("UPDATE plans SET status=IF(status='active','inactive','active') WHERE id=?")->execute([$id]);
    set_flash('success', 'Plan status toggled.'); redirect(SITE_URL.'/admin/plans.php');
}

// Handle create / update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id             = (int)($_POST['plan_id'] ?? 0);
    $name           = sanitize($_POST['name'] ?? '');
    $description    = sanitize($_POST['description'] ?? '');
    $min_amount     = (float)$_POST['min_amount'];
    $max_amount     = (float)$_POST['max_amount'];
    $roi_percent    = (float)$_POST['roi_percent'];
    $roi_type       = sanitize($_POST['roi_type'] ?? 'daily');
    $duration_days  = (int)$_POST['duration_days'];
    $capital_return = isset($_POST['capital_return']) ? 1 : 0;
    $referral_bonus = (float)$_POST['referral_bonus'];
    $commission_rate= (float)$_POST['commission_rate'];
    $withdrawal_fee = (float)$_POST['withdrawal_fee'];
    $early_exit_fee = (float)$_POST['early_exit_fee'];
    $color          = sanitize($_POST['color'] ?? '#00d4aa');
    $icon           = sanitize($_POST['icon'] ?? 'bi-gem');
    $badge          = sanitize($_POST['badge'] ?? 'Standard');
    $featured       = isset($_POST['featured']) ? 1 : 0;
    $status         = sanitize($_POST['status'] ?? 'active');
    $sort_order     = (int)$_POST['sort_order'];

    if ($id) {
        $pdo->prepare("UPDATE plans SET name=?,description=?,min_amount=?,max_amount=?,roi_percent=?,roi_type=?,duration_days=?,capital_return=?,referral_bonus=?,commission_rate=?,withdrawal_fee=?,early_exit_fee=?,color=?,icon=?,badge=?,featured=?,status=?,sort_order=? WHERE id=?")
            ->execute([$name,$description,$min_amount,$max_amount,$roi_percent,$roi_type,$duration_days,$capital_return,$referral_bonus,$commission_rate,$withdrawal_fee,$early_exit_fee,$color,$icon,$badge,$featured,$status,$sort_order,$id]);
        set_flash('success', "Plan '$name' updated successfully.");
    } else {
        $pdo->prepare("INSERT INTO plans (name,description,min_amount,max_amount,roi_percent,roi_type,duration_days,capital_return,referral_bonus,commission_rate,withdrawal_fee,early_exit_fee,color,icon,badge,featured,status,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$name,$description,$min_amount,$max_amount,$roi_percent,$roi_type,$duration_days,$capital_return,$referral_bonus,$commission_rate,$withdrawal_fee,$early_exit_fee,$color,$icon,$badge,$featured,$status,$sort_order]);
        set_flash('success', "Plan '$name' created successfully.");
    }
    log_activity('admin_plan', ($id?'Updated':'Created')." plan: $name", null, $admin['id']);
    redirect(SITE_URL.'/admin/plans.php');
}

$plans = $pdo->query("SELECT * FROM plans ORDER BY sort_order")->fetchAll();
$edit_plan = null;
if (isset($_GET['edit'])) {
    $ep = $pdo->prepare("SELECT * FROM plans WHERE id=?");
    $ep->execute([(int)$_GET['edit']]);
    $edit_plan = $ep->fetch();
}
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1.2fr;gap:24px;align-items:start;">
  <!-- Plan Form -->
  <div class="card">
    <h3 style="font-family:'Outfit',sans-serif;font-size:17px;font-weight:700;margin-bottom:20px;">
      <i class="bi bi-<?= $edit_plan?'pencil-fill':'plus-circle-fill' ?>" style="color:var(--accent);"></i>
      <?= $edit_plan ? 'Edit Plan: '.htmlspecialchars($edit_plan['name']) : 'Create New Plan' ?>
    </h3>
    <form method="POST">
      <?php if($edit_plan): ?><input type="hidden" name="plan_id" value="<?= $edit_plan['id'] ?>"><?php endif; ?>
      <?php $p = $edit_plan ?? []; ?>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label>Plan Name *</label>
          <input type="text" name="name" class="form-control" placeholder="e.g. Gold Plan" required value="<?= htmlspecialchars($p['name']??'') ?>">
        </div>
        <div class="form-group">
          <label>Badge Label</label>
          <input type="text" name="badge" class="form-control" placeholder="e.g. Popular" value="<?= htmlspecialchars($p['badge']??'') ?>">
        </div>
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea name="description" class="form-control" rows="2" placeholder="Plan description..."><?= htmlspecialchars($p['description']??'') ?></textarea>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label>Min Amount ($) *</label>
          <input type="number" name="min_amount" class="form-control" step="0.01" placeholder="100" required value="<?= $p['min_amount']??'' ?>">
        </div>
        <div class="form-group">
          <label>Max Amount ($) *</label>
          <input type="number" name="max_amount" class="form-control" step="0.01" placeholder="10000" required value="<?= $p['max_amount']??'' ?>">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
        <div class="form-group">
          <label>ROI % *</label>
          <input type="number" name="roi_percent" class="form-control" step="0.01" placeholder="5.00" required value="<?= $p['roi_percent']??'' ?>">
        </div>
        <div class="form-group">
          <label>ROI Type</label>
          <select name="roi_type" class="form-control">
            <?php foreach(['hourly','daily','weekly','monthly','total'] as $rt): ?>
              <option value="<?= $rt ?>" <?= ($p['roi_type']??'daily')===$rt?'selected':'' ?>><?= ucfirst($rt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Duration (days) *</label>
          <input type="number" name="duration_days" class="form-control" placeholder="30" required value="<?= $p['duration_days']??'' ?>">
        </div>
      </div>

      <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:10px;padding:16px;margin-bottom:16px;">
        <div style="font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:12px;">
          <i class="bi bi-percent" style="color:var(--gold);"></i> Fees & Commissions
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group" style="margin-bottom:0;">
            <label>Referral Bonus %</label>
            <input type="number" name="referral_bonus" class="form-control" step="0.01" placeholder="5.00" value="<?= $p['referral_bonus']??0 ?>">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label>Commission Rate %</label>
            <input type="number" name="commission_rate" class="form-control" step="0.01" placeholder="2.00" value="<?= $p['commission_rate']??0 ?>">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label>Withdrawal Fee %</label>
            <input type="number" name="withdrawal_fee" class="form-control" step="0.01" placeholder="2.00" value="<?= $p['withdrawal_fee']??0 ?>">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label>Early Exit Fee %</label>
            <input type="number" name="early_exit_fee" class="form-control" step="0.01" placeholder="5.00" value="<?= $p['early_exit_fee']??0 ?>">
          </div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
        <div class="form-group">
          <label>Color</label>
          <div style="display:flex;gap:8px;align-items:center;">
            <input type="color" name="color" id="color-pick" value="<?= $p['color']??'#00d4aa' ?>" style="width:44px;height:40px;border-radius:8px;border:1px solid var(--border);background:transparent;cursor:pointer;padding:2px;">
            <input type="text" id="color-text" value="<?= $p['color']??'#00d4aa' ?>" class="form-control" style="font-family:monospace;" oninput="document.getElementById('color-pick').value=this.value">
          </div>
        </div>
        <div class="form-group">
          <label>Icon (Bootstrap Icon)</label>
          <input type="text" name="icon" class="form-control" placeholder="bi-gem" value="<?= htmlspecialchars($p['icon']??'bi-gem') ?>">
        </div>
        <div class="form-group">
          <label>Sort Order</label>
          <input type="number" name="sort_order" class="form-control" placeholder="1" value="<?= $p['sort_order']??0 ?>">
        </div>
      </div>

      <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px;">
        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:14px;cursor:pointer;">
          <input type="checkbox" name="capital_return" style="width:16px;height:16px;accent-color:var(--accent);" <?= ($p['capital_return']??1)?'checked':'' ?>>
          Return Capital at End
        </label>
        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:14px;cursor:pointer;">
          <input type="checkbox" name="featured" style="width:16px;height:16px;accent-color:var(--gold);" <?= ($p['featured']??0)?'checked':'' ?>>
          Featured / Hot
        </label>
      </div>

      <div class="form-group">
        <label>Status</label>
        <select name="status" class="form-control">
          <option value="active" <?= ($p['status']??'')==='active'?'selected':'' ?>>Active</option>
          <option value="inactive" <?= ($p['status']??'')==='inactive'?'selected':'' ?>>Inactive</option>
        </select>
      </div>

      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary flex-1">
          <i class="bi bi-<?= $edit_plan?'check2':'plus-circle' ?>"></i>
          <?= $edit_plan ? 'Update Plan' : 'Create Plan' ?>
        </button>
        <?php if($edit_plan): ?>
          <a href="<?= SITE_URL ?>/admin/plans.php" class="btn btn-outline">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Plans list -->
  <div>
    <h3 style="font-family:'Outfit',sans-serif;font-size:17px;font-weight:700;margin-bottom:16px;">All Plans (<?= count($plans) ?>)</h3>
    <div style="display:flex;flex-direction:column;gap:12px;">
      <?php foreach($plans as $plan):
        $inv_count = $pdo->prepare("SELECT COUNT(*) FROM investments WHERE plan_id=?");
        $inv_count->execute([$plan['id']]);
        $count = $inv_count->fetchColumn();
      ?>
      <div class="card" style="padding:0;overflow:hidden;border-left:4px solid <?= $plan['color'] ?>;">
        <div style="padding:16px 20px;">
          <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
            <div style="display:flex;align-items:center;gap:12px;">
              <div style="width:44px;height:44px;border-radius:12px;background:<?= $plan['color'] ?>18;color:<?= $plan['color'] ?>;display:flex;align-items:center;justify-content:center;font-size:20px;">
                <i class="bi <?= $plan['icon'] ?>"></i>
              </div>
              <div>
                <div style="font-family:'Outfit',sans-serif;font-size:15px;font-weight:700;"><?= htmlspecialchars($plan['name']) ?></div>
                <div style="font-size:12px;color:var(--text-muted);"><?= $count ?> investments · $<?= number_format($plan['min_amount']) ?>–$<?= number_format($plan['max_amount']) ?></div>
              </div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
              <?= get_status_badge($plan['status']) ?>
              <a href="?edit=<?= $plan['id'] ?>" class="btn btn-outline btn-sm"><i class="bi bi-pencil"></i></a>
              <a href="?toggle=<?= $plan['id'] ?>" class="btn btn-warning btn-sm" onclick="return confirm('Toggle plan status?')"><i class="bi bi-toggle-on"></i></a>
            </div>
          </div>
          <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-top:14px;">
            <div style="text-align:center;background:rgba(255,255,255,0.03);border-radius:8px;padding:8px;">
              <div style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;color:<?= $plan['color'] ?>;"><?= $plan['roi_percent'] ?>%</div>
              <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;"><?= $plan['roi_type'] ?> ROI</div>
            </div>
            <div style="text-align:center;background:rgba(255,255,255,0.03);border-radius:8px;padding:8px;">
              <div style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;"><?= $plan['duration_days'] ?>d</div>
              <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;">Duration</div>
            </div>
            <div style="text-align:center;background:rgba(255,255,255,0.03);border-radius:8px;padding:8px;">
              <div style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;"><?= $plan['referral_bonus'] ?>%</div>
              <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;">Ref. Bonus</div>
            </div>
            <div style="text-align:center;background:rgba(255,255,255,0.03);border-radius:8px;padding:8px;">
              <div style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;"><?= $plan['commission_rate'] ?>%</div>
              <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;">Commission</div>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php
$extra_js = "<script>
document.getElementById('color-pick')?.addEventListener('input', function() {
  document.getElementById('color-text').value = this.value;
});
</script>";
require_once __DIR__ . '/layout_bottom.php';
?>
