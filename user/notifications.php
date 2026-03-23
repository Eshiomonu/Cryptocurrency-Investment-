<?php
$page_title = 'Notifications';
require_once __DIR__ . '/layout_top.php';

// Mark all as read
$pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$user['id']]);

$notifs = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$user['id']]);
$notifications = $notifs->fetchAll();

$type_colors = ['success'=>'#4ade80','warning'=>'#f59e0b','error'=>'#ef4444','info'=>'#60a5fa','investment'=>'var(--accent)','withdrawal'=>'#a78bfa','deposit'=>'#60a5fa'];
$type_icons  = ['success'=>'check-circle-fill','warning'=>'exclamation-triangle-fill','error'=>'x-circle-fill','info'=>'info-circle-fill','investment'=>'graph-up-arrow','withdrawal'=>'arrow-up-circle-fill','deposit'=>'wallet2'];
?>

<div style="max-width:800px;">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
    <h3 style="font-family:'Outfit',sans-serif;font-size:18px;font-weight:700;">All Notifications</h3>
    <span style="font-size:13px;color:var(--text-muted);"><?= count($notifications) ?> notifications</span>
  </div>

  <?php if(empty($notifications)): ?>
    <div class="card" style="text-align:center;padding:60px;">
      <i class="bi bi-bell" style="font-size:48px;opacity:.2;display:block;margin-bottom:16px;"></i>
      <p style="color:var(--text-muted);">No notifications yet.</p>
    </div>
  <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:10px;">
      <?php foreach($notifications as $n):
        $c = $type_colors[$n['type']] ?? '#60a5fa';
        $i = $type_icons[$n['type']] ?? 'bell-fill';
      ?>
      <div style="background:var(--bg-card);border:1px solid var(--border);border-left:3px solid <?= $c ?>;border-radius:var(--radius);padding:16px 20px;display:flex;align-items:flex-start;gap:14px;">
        <div style="width:38px;height:38px;border-radius:10px;background:<?= $c ?>18;color:<?= $c ?>;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;">
          <i class="bi bi-<?= $i ?>"></i>
        </div>
        <div style="flex:1;">
          <div style="font-weight:600;font-size:14px;margin-bottom:4px;"><?= htmlspecialchars($n['title']) ?></div>
          <div style="font-size:13px;color:var(--text-muted);line-height:1.6;"><?= htmlspecialchars($n['message']) ?></div>
        </div>
        <div style="font-size:11px;color:var(--text-muted);white-space:nowrap;margin-top:2px;"><?= format_datetime($n['created_at']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
