<?php
$page_title = 'Support Messages';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

// Mark all messages as read
$pdo->query("UPDATE messages SET is_read=1 WHERE sender='user' AND is_read=0");

// Handle reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $uid     = (int)$_POST['user_id'];
    $parent  = (int)$_POST['parent_id'];
    $subject = sanitize($_POST['subject'] ?? '');
    $msg     = trim($_POST['message'] ?? '');
    if ($msg) {
        $pdo->prepare("INSERT INTO messages (user_id, admin_id, subject, message, sender, parent_id) VALUES (?,?,?,?,?,?)")
            ->execute([$uid, $admin['id'], $subject, $msg, 'admin', $parent ?: null]);
        add_notification($uid, 'Support Reply', "Admin replied to your message: $subject", 'info');
        set_flash('success', 'Reply sent.');
    }
    redirect(SITE_URL.'/admin/messages.php');
}

// Get all threads grouped by user
$threads = $pdo->query("SELECT m.*, u.fullname, u.email FROM messages m JOIN users u ON m.user_id=u.id WHERE m.parent_id IS NULL ORDER BY m.created_at DESC")->fetchAll();

$selected_id = (int)($_GET['thread'] ?? 0);
$selected_thread = null;
$thread_replies  = [];
if ($selected_id) {
    $ts = $pdo->prepare("SELECT m.*, u.fullname, u.email FROM messages m JOIN users u ON m.user_id=u.id WHERE m.id=?");
    $ts->execute([$selected_id]);
    $selected_thread = $ts->fetch();
    $rs = $pdo->prepare("SELECT * FROM messages WHERE parent_id=? ORDER BY created_at ASC");
    $rs->execute([$selected_id]);
    $thread_replies = $rs->fetchAll();
}
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:320px 1fr;gap:0;border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;min-height:600px;">
  <!-- Thread list -->
  <div style="border-right:1px solid var(--border);overflow-y:auto;max-height:700px;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-family:'Outfit',sans-serif;font-size:14px;font-weight:700;">
      All Tickets (<?= count($threads) ?>)
    </div>
    <?php if(empty($threads)): ?>
      <div style="padding:40px;text-align:center;color:var(--text-muted);font-size:14px;">No messages yet.</div>
    <?php else: ?>
      <?php foreach($threads as $t): ?>
        <a href="?thread=<?= $t['id'] ?>" style="display:block;padding:14px 20px;border-bottom:1px solid rgba(255,255,255,.03);text-decoration:none;<?= $selected_id===$t['id']?'background:rgba(0,212,170,0.06);border-left:3px solid var(--accent);':'border-left:3px solid transparent;' ?>">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
            <div class="user-avatar" style="width:28px;height:28px;font-size:11px;flex-shrink:0;">
              <?= strtoupper(substr($t['fullname'],0,1)) ?>
            </div>
            <div style="font-weight:600;font-size:13px;color:var(--text);"><?= htmlspecialchars($t['fullname']) ?></div>
            <?php
            $rep_count = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE parent_id=?");
            $rep_count->execute([$t['id']]);
            $rc = $rep_count->fetchColumn();
            ?>
            <?php if(!$t['is_read'] && $t['sender']==='user'): ?><span style="width:7px;height:7px;border-radius:50%;background:var(--accent);flex-shrink:0;"></span><?php endif; ?>
          </div>
          <div style="font-size:12px;font-weight:600;color:<?= $selected_id===$t['id']?'var(--accent)':'var(--text)' ?>;margin-bottom:4px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
            <?= htmlspecialchars($t['subject']) ?>
          </div>
          <div style="font-size:11px;color:var(--text-muted);display:flex;justify-content:space-between;">
            <span><?= $rc+1 ?> msg<?= ($rc+1)!=1?'s':'' ?></span>
            <span><?= format_date($t['created_at']) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Conversation view -->
  <div style="display:flex;flex-direction:column;">
    <?php if($selected_thread): ?>
      <div style="padding:16px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
        <div>
          <div style="font-family:'Outfit',sans-serif;font-size:15px;font-weight:700;"><?= htmlspecialchars($selected_thread['subject']) ?></div>
          <div style="font-size:12px;color:var(--text-muted);">From: <?= htmlspecialchars($selected_thread['fullname']) ?> &lt;<?= htmlspecialchars($selected_thread['email']) ?>&gt;</div>
        </div>
        <span style="font-size:12px;color:var(--text-muted);"><?= format_datetime($selected_thread['created_at']) ?></span>
      </div>
      <div style="flex:1;overflow-y:auto;padding:20px 24px;display:flex;flex-direction:column;gap:14px;max-height:520px;">
        <!-- Original -->
        <div style="display:flex;flex-direction:column;gap:4px;align-items:flex-start;max-width:80%;">
          <div style="font-size:11px;font-weight:600;color:var(--accent);">👤 <?= htmlspecialchars($selected_thread['fullname']) ?></div>
          <div style="background:rgba(255,255,255,0.05);border:1px solid var(--border);border-radius:0 12px 12px 12px;padding:12px 16px;font-size:14px;line-height:1.6;">
            <?= nl2br(htmlspecialchars($selected_thread['message'])) ?>
          </div>
          <div style="font-size:11px;color:var(--text-muted);"><?= format_datetime($selected_thread['created_at']) ?></div>
        </div>
        <!-- Replies -->
        <?php foreach($thread_replies as $r): ?>
        <div style="display:flex;flex-direction:column;gap:4px;align-items:<?= $r['sender']==='admin'?'flex-end':'flex-start' ?>;max-width:80%;<?= $r['sender']==='admin'?'align-self:flex-end':'' ?>">
          <div style="font-size:11px;font-weight:600;color:<?= $r['sender']==='admin'?'#f87171':'var(--accent)' ?>;">
            <?= $r['sender']==='admin' ? '🛡️ Support Team' : '👤 '.htmlspecialchars($selected_thread['fullname']) ?>
          </div>
          <div style="background:<?= $r['sender']==='admin'?'rgba(239,68,68,0.08)':'rgba(255,255,255,0.05)' ?>;border:1px solid <?= $r['sender']==='admin'?'rgba(239,68,68,0.2)':'var(--border)' ?>;border-radius:<?= $r['sender']==='admin'?'12px 0 12px 12px':'0 12px 12px 12px' ?>;padding:12px 16px;font-size:14px;line-height:1.6;">
            <?= nl2br(htmlspecialchars($r['message'])) ?>
          </div>
          <div style="font-size:11px;color:var(--text-muted);"><?= format_datetime($r['created_at']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <!-- Reply box -->
      <div style="padding:16px 24px;border-top:1px solid var(--border);">
        <form method="POST">
          <input type="hidden" name="reply" value="1">
          <input type="hidden" name="user_id" value="<?= $selected_thread['user_id'] ?>">
          <input type="hidden" name="parent_id" value="<?= $selected_thread['id'] ?>">
          <input type="hidden" name="subject" value="Re: <?= htmlspecialchars($selected_thread['subject']) ?>">
          <div style="display:flex;gap:10px;">
            <textarea name="message" class="form-control" rows="2" placeholder="Type your reply..." required style="resize:none;"></textarea>
            <button type="submit" class="btn btn-primary" style="align-self:flex-end;padding:10px 16px;">
              <i class="bi bi-send-fill"></i>
            </button>
          </div>
        </form>
      </div>
    <?php else: ?>
      <div style="flex:1;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:12px;color:var(--text-muted);padding:60px;">
        <i class="bi bi-chat-dots" style="font-size:48px;opacity:.2;"></i>
        <p>Select a conversation to view</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
