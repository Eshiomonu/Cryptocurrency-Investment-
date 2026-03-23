<?php
$page_title = 'Messages';
require_once __DIR__ . '/layout_top.php';
$flash = get_flash();

// Mark messages as read
$pdo->prepare("UPDATE messages SET is_read=1 WHERE user_id=? AND sender='admin'")->execute([$user['id']]);

// Handle new message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = sanitize($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $parent  = (int)($_POST['parent_id'] ?? 0);
    if ($subject && $message) {
        $pdo->prepare("INSERT INTO messages (user_id, subject, message, sender, parent_id) VALUES (?,?,?,?,?)")
            ->execute([$user['id'], $subject, $message, 'user', $parent ?: null]);
        set_flash('success', 'Message sent successfully. We will reply shortly.');
        redirect(SITE_URL.'/user/messages.php');
    }
}

$messages = $pdo->prepare("SELECT * FROM messages WHERE user_id=? AND parent_id IS NULL ORDER BY created_at DESC");
$messages->execute([$user['id']]);
$threads = $messages->fetchAll();
?>

<?php if($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?> auto-close"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1.5fr;gap:24px;align-items:start;">
  <!-- New Message -->
  <div class="card">
    <h3 style="font-family:'Outfit',sans-serif;font-size:17px;font-weight:700;margin-bottom:20px;">
      <i class="bi bi-plus-circle" style="color:var(--accent);"></i> New Message
    </h3>
    <form method="POST">
      <div class="form-group">
        <label>Subject</label>
        <div class="input-group">
          <i class="bi bi-chat-dots input-group-icon"></i>
          <input type="text" name="subject" class="form-control" placeholder="Message subject" required>
        </div>
      </div>
      <div class="form-group">
        <label>Message</label>
        <textarea name="message" class="form-control" rows="6" placeholder="Describe your issue or inquiry..." required></textarea>
      </div>
      <button type="submit" class="btn btn-primary btn-block">
        <i class="bi bi-send-fill"></i> Send Message
      </button>
    </form>
  </div>

  <!-- Message Threads -->
  <div>
    <h3 style="font-family:'Outfit',sans-serif;font-size:17px;font-weight:700;margin-bottom:16px;">Message History</h3>
    <?php if(empty($threads)): ?>
      <div class="card" style="text-align:center;padding:40px;color:var(--text-muted);">
        <i class="bi bi-chat-dots" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
        No messages yet. Send us a message if you need help!
      </div>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:12px;">
        <?php foreach($threads as $t):
          $replies = $pdo->prepare("SELECT * FROM messages WHERE parent_id=? ORDER BY created_at ASC");
          $replies->execute([$t['id']]);
          $replies = $replies->fetchAll();
          $has_unread = !$t['is_read'] && $t['sender']==='admin';
        ?>
        <div class="card" style="padding:0;overflow:hidden;">
          <div style="padding:16px 20px;border-bottom:1px solid var(--border);cursor:pointer;display:flex;align-items:center;justify-content:space-between;<?= $has_unread?'background:rgba(0,212,170,0.04)':'' ?>"
               onclick="this.nextElementSibling.style.display=this.nextElementSibling.style.display==='block'?'none':'block'">
            <div style="display:flex;align-items:center;gap:10px;">
              <?php if($has_unread): ?><span style="width:8px;height:8px;border-radius:50%;background:var(--accent);flex-shrink:0;"></span><?php endif; ?>
              <div>
                <div style="font-weight:600;font-size:14px;"><?= htmlspecialchars($t['subject']) ?></div>
                <div style="font-size:12px;color:var(--text-muted);"><?= format_datetime($t['created_at']) ?> · <?= count($replies)+1 ?> message<?= (count($replies)+1)!=1?'s':'' ?></div>
              </div>
            </div>
            <i class="bi bi-chevron-down" style="color:var(--text-muted);"></i>
          </div>
          <div style="display:none;padding:16px 20px;">
            <!-- Original message -->
            <div style="margin-bottom:12px;">
              <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                <span style="font-size:12px;font-weight:600;color:var(--accent);">You</span>
                <span style="font-size:11px;color:var(--text-muted);"><?= format_datetime($t['created_at']) ?></span>
              </div>
              <div style="background:rgba(0,212,170,0.06);border-radius:10px;padding:12px;font-size:14px;line-height:1.6;">
                <?= nl2br(htmlspecialchars($t['message'])) ?>
              </div>
            </div>
            <!-- Replies -->
            <?php foreach($replies as $r): ?>
            <div style="margin-bottom:12px;<?= $r['sender']==='admin'?'padding-left:16px;':'padding-right:16px;' ?>">
              <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                <span style="font-size:12px;font-weight:600;color:<?= $r['sender']==='admin'?'#60a5fa':'var(--accent)' ?>;">
                  <?= $r['sender']==='admin'?'<i class="bi bi-shield-fill"></i> Support Team':'You' ?>
                </span>
                <span style="font-size:11px;color:var(--text-muted);"><?= format_datetime($r['created_at']) ?></span>
              </div>
              <div style="background:<?= $r['sender']==='admin'?'rgba(96,165,250,0.08)':'rgba(0,212,170,0.06)' ?>;border-radius:10px;padding:12px;font-size:14px;line-height:1.6;">
                <?= nl2br(htmlspecialchars($r['message'])) ?>
              </div>
            </div>
            <?php endforeach; ?>
            <!-- Reply form -->
            <form method="POST" style="margin-top:12px;border-top:1px solid var(--border);padding-top:12px;">
              <input type="hidden" name="subject" value="Re: <?= htmlspecialchars($t['subject']) ?>">
              <input type="hidden" name="parent_id" value="<?= $t['id'] ?>">
              <div style="display:flex;gap:8px;">
                <textarea name="message" class="form-control" rows="2" placeholder="Type a reply..." required style="resize:none;"></textarea>
                <button type="submit" class="btn btn-primary" style="align-self:flex-end;"><i class="bi bi-send-fill"></i></button>
              </div>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
