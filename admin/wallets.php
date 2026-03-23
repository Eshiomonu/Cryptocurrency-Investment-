<?php
$page_title = 'Wallet Addresses';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = (int)($_POST['wallet_id'] ?? 0);
    $method  = sanitize($_POST['method']);
    $label   = sanitize($_POST['label']);
    $address = sanitize($_POST['address']);
    $active  = isset($_POST['is_active']) ? 1 : 0;
    $sort    = (int)$_POST['sort_order'];

    if ($id) {
        $pdo->prepare("UPDATE wallet_addresses SET method=?,label=?,address=?,is_active=?,sort_order=? WHERE id=?")
            ->execute([$method,$label,$address,$active,$sort,$id]);
        set_flash('success','Wallet address updated.');
    } else {
        $pdo->prepare("INSERT INTO wallet_addresses (method,label,address,is_active,sort_order) VALUES (?,?,?,?,?)")
            ->execute([$method,$label,$address,$active,$sort]);
        set_flash('success','Wallet address added.');
    }
    redirect(SITE_URL.'/admin/wallets.php');
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM wallet_addresses WHERE id=?")->execute([(int)$_GET['delete']]);
    set_flash('success','Wallet address removed.'); redirect(SITE_URL.'/admin/wallets.php');
}

$wallets = $pdo->query("SELECT * FROM wallet_addresses ORDER BY sort_order")->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM wallet_addresses WHERE id=?");
    $es->execute([(int)$_GET['edit']]);
    $edit = $es->fetch();
}

$method_styles = [
    'bitcoin'  => ['₿','#f59e0b'],
    'ethereum' => ['Ξ','#60a5fa'],
    'paypal'   => ['P','#003087'],
    'zelle'    => ['Z','#6d1ed4'],
    'cashapp'  => ['$','#00d632'],
];
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
  <!-- Form -->
  <div class="card">
    <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:20px;">
      <?= $edit ? 'Edit Wallet Address' : 'Add New Wallet Address' ?>
    </h3>
    <form method="POST">
      <?php if($edit): ?><input type="hidden" name="wallet_id" value="<?= $edit['id'] ?>"><?php endif; ?>
      <?php $w = $edit ?? []; ?>
      <div class="form-group">
        <label>Payment Method</label>
        <select name="method" class="form-control" required>
          <?php foreach(['bitcoin','ethereum','paypal','zelle','cashapp'] as $m): ?>
            <option value="<?= $m ?>" <?= ($w['method']??'')===$m?'selected':'' ?>><?= ucfirst($m) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Label</label>
        <input type="text" name="label" class="form-control" placeholder="e.g. Bitcoin (BTC)" value="<?= htmlspecialchars($w['label']??'') ?>" required>
      </div>
      <div class="form-group">
        <label>Address / Email / Tag</label>
        <input type="text" name="address" class="form-control" placeholder="Wallet address or email" value="<?= htmlspecialchars($w['address']??'') ?>" required>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label>Sort Order</label>
          <input type="number" name="sort_order" class="form-control" value="<?= $w['sort_order']??0 ?>">
        </div>
        <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:4px;">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;text-transform:none;letter-spacing:0;font-size:14px;">
            <input type="checkbox" name="is_active" style="width:16px;height:16px;accent-color:var(--accent);" <?= ($w['is_active']??1)?'checked':'' ?>>
            Active
          </label>
        </div>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary"><?= $edit?'Update':'Add' ?> Wallet</button>
        <?php if($edit): ?><a href="?" class="btn btn-outline">Cancel</a><?php endif; ?>
      </div>
    </form>
  </div>

  <!-- List -->
  <div>
    <h3 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:700;margin-bottom:16px;">Configured Wallets</h3>
    <div style="display:flex;flex-direction:column;gap:10px;">
      <?php foreach($wallets as $wlt):
        $ms = $method_styles[$wlt['method']] ?? ['?','#666'];
      ?>
      <div class="card" style="padding:16px 20px;display:flex;align-items:center;gap:14px;border-left:3px solid <?= $wlt['is_active']?$ms[1]:'var(--border)' ?>;">
        <div style="width:44px;height:44px;border-radius:12px;background:<?= $ms[1] ?>18;color:<?= $ms[1] ?>;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:18px;flex-shrink:0;">
          <?= $ms[0] ?>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-weight:700;font-size:14px;"><?= htmlspecialchars($wlt['label']) ?></div>
          <div style="font-size:12px;font-family:monospace;color:var(--text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($wlt['address']) ?></div>
          <div style="font-size:11px;margin-top:2px;">
            <?= $wlt['is_active'] ? '<span style="color:#4ade80;">● Active</span>' : '<span style="color:#f87171;">● Inactive</span>' ?>
          </div>
        </div>
        <div style="display:flex;gap:6px;flex-shrink:0;">
          <a href="?edit=<?= $wlt['id'] ?>" class="btn btn-outline btn-sm"><i class="bi bi-pencil"></i></a>
          <a href="?delete=<?= $wlt['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this wallet?')"><i class="bi bi-trash"></i></a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
