<?php
$page_title = 'Dashboard';
require_once __DIR__ . '/layout_top.php';

// ── Data queries ─────────────────────────────────────────────
$active_stmt = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(amount),0) as total, COALESCE(SUM(roi_earned),0) as earned FROM investments WHERE user_id=? AND status IN ('active','in_progress')");
$active_stmt->execute([$user['id']]);
$active_data = $active_stmt->fetch();

$pending_stmt = $pdo->prepare("SELECT COUNT(*) FROM investments WHERE user_id=? AND status='pending'");
$pending_stmt->execute([$user['id']]);
$pending_count = $pending_stmt->fetchColumn();

$wd_stmt = $pdo->prepare("SELECT COALESCE(SUM(net_amount),0) FROM withdrawals WHERE user_id=? AND status='completed'");
$wd_stmt->execute([$user['id']]);
$withdrawn = (float)$wd_stmt->fetchColumn();

$settings     = $pdo->query("SELECT * FROM settings WHERE id=1")->fetch();
$withdrawable = max(0, (float)$user['balance']);

$ri_stmt = $pdo->prepare("SELECT i.*, p.name as plan_name, p.color, p.icon FROM investments i JOIN plans p ON i.plan_id=p.id WHERE i.user_id=? ORDER BY i.created_at DESC LIMIT 5");
$ri_stmt->execute([$user['id']]);
$investments = $ri_stmt->fetchAll();

$testimonials = $pdo->query("SELECT * FROM testimonials WHERE status='active' ORDER BY id LIMIT 3")->fetchAll();

$recent_investors = $pdo->query("SELECT u.fullname, u.country, i.amount, p.name as plan_name, p.color, i.created_at FROM investments i JOIN users u ON i.user_id=u.id JOIN plans p ON i.plan_id=p.id WHERE i.status IN ('active','in_progress','completed') ORDER BY i.created_at DESC LIMIT 8")->fetchAll();

$notif_stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
$notif_stmt->execute([$user['id']]);
$notifs = $notif_stmt->fetchAll();

$inv_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM investments WHERE user_id=?");
$inv_count_stmt->execute([$user['id']]);
$inv_count = (int)$inv_count_stmt->fetchColumn();
$is_new    = (strtotime($user['created_at']) > strtotime('-24 hours'));

// Admin-configurable card labels
$cl = [
    'withdraw'   => $settings['card_withdraw_label']   ?? 'Withdrawable Balance',
    'balance'    => $settings['card_balance_label']    ?? 'Available Balance',
    'invested'   => $settings['card_invested_label']   ?? 'Active Investments',
    'earnings'   => $settings['card_earnings_label']   ?? 'Total Earnings',
    'withdrawn'  => $settings['card_withdrawn_label']  ?? 'Total Withdrawn',
    'bonus'      => $settings['card_bonus_label']      ?? 'Bonus Balance',
    'pending'    => $settings['card_pending_label']    ?? 'Pending Plans',
    'commission' => $settings['card_commission_label'] ?? 'ROI Collected',
];

$flash = get_flash();
?>

<style>
/* ── 2-per-row card grid ── */
.dash-cards {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  margin-bottom: 24px;
}
@media(max-width:600px){ .dash-cards { grid-template-columns: 1fr; } }

/* ── Stat card overrides ── */
.dash-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 22px 24px;
  display: flex;
  align-items: center;
  gap: 18px;
  position: relative;
  overflow: hidden;
  transition: .25s;
}
.dash-card::after {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 3px;
  background: var(--card-accent, var(--accent));
  border-radius: 16px 16px 0 0;
}
.dash-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 32px rgba(0,0,0,.35);
  border-color: var(--card-accent, rgba(0,212,170,.3));
}
.dash-card-icon {
  width: 52px; height: 52px;
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 22px;
  flex-shrink: 0;
}
.dash-card-value {
  font-family: 'Outfit', sans-serif;
  font-size: 26px;
  font-weight: 800;
  line-height: 1.1;
  letter-spacing: -0.5px;
}
.dash-card-label {
  font-size: 12px;
  color: var(--text-muted);
  font-weight: 500;
  margin-top: 2px;
}
.dash-card-sub {
  font-size: 11px;
  margin-top: 5px;
  display: flex;
  align-items: center;
  gap: 4px;
}

/* ── Count-up number animation ── */
@keyframes countUp {
  from { opacity:0; transform: translateY(8px); }
  to   { opacity:1; transform: translateY(0); }
}
.count-up { animation: countUp .4s ease forwards; }
</style>

<?php if($flash): ?>
<div class="alert alert-<?= $flash['type'] ?> auto-close">
  <i class="bi bi-<?= $flash['type']==='success'?'check-circle':'x-circle' ?>-fill"></i>
  <?= htmlspecialchars($flash['message']) ?>
</div>
<?php endif; ?>

<!-- ── WELCOME / CONGRATULATIONS ───────────────────────────── -->
<?php if($is_new || $inv_count === 0): ?>
<div style="background:linear-gradient(135deg,rgba(0,212,170,0.1),rgba(0,102,255,0.07),rgba(124,58,237,0.05));border:1px solid rgba(0,212,170,0.18);border-radius:var(--radius);padding:28px 32px;margin-bottom:22px;position:relative;overflow:hidden;">
  <div style="position:absolute;right:-10px;top:-10px;font-size:100px;opacity:.04;pointer-events:none;user-select:none;">🎉</div>
  <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px;">
    <div>
      <div style="font-size:11px;font-weight:700;color:var(--accent);text-transform:uppercase;letter-spacing:1.2px;margin-bottom:8px;">🎉 Congratulations &amp; Welcome!</div>
      <h2 style="font-family:'Outfit',sans-serif;font-size:20px;font-weight:800;margin-bottom:8px;line-height:1.3;">
        Your account is ready, <?= htmlspecialchars(explode(' ',$user['fullname'])[0]) ?>!
      </h2>
      <p style="font-size:13px;color:var(--text-muted);max-width:500px;line-height:1.7;margin:0;">
        Join <?= number_format($pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() + 14820) ?>+ investors earning daily returns.
        <?php if($inv_count === 0): ?>
          <strong style="color:var(--accent);">Start investing today!</strong>
        <?php endif; ?>
      </p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-self:center;">
      <a href="<?= SITE_URL ?>/user/plans.php" class="btn btn-primary"><i class="bi bi-rocket-takeoff-fill"></i> Invest Now</a>
      <a href="<?= SITE_URL ?>/user/referrals.php" class="btn btn-outline btn-sm" style="align-self:center;"><i class="bi bi-gift-fill" style="color:#f59e0b;"></i> Refer &amp; Earn</a>
    </div>
  </div>
</div>
<?php else: ?>
<div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:18px 26px;margin-bottom:22px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
  <div>
    <div style="font-family:'Outfit',sans-serif;font-size:18px;font-weight:700;">
      Good <?= (date('H')<12)?'Morning':(date('H')<17?'Afternoon':'Evening') ?>, <?= htmlspecialchars(explode(' ',$user['fullname'])[0]) ?>! 👋
    </div>
    <div style="font-size:12px;color:var(--text-muted);margin-top:2px;"><?= date('l, F j, Y') ?></div>
  </div>
  <a href="<?= SITE_URL ?>/user/plans.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle-fill"></i> New Investment</a>
</div>
<?php endif; ?>

<!-- ── 8 STAT CARDS — 2 PER ROW ─────────────────────────────── -->
<div class="dash-cards">

  <!-- 1. Withdrawable Balance -->
  <div class="dash-card" style="--card-accent:var(--accent);">
    <div class="dash-card-icon" style="background:rgba(0,212,170,0.12);color:var(--accent);">
      <i class="bi bi-cash-stack"></i>
    </div>
    <div style="flex:1;min-width:0;">
      <div class="dash-card-value" style="color:var(--accent);">
        $<span class="count-num" data-val="<?= $withdrawable ?>" data-dec="2">0.00</span>
      </div>
      <div class="dash-card-label"><?= htmlspecialchars($cl['withdraw']) ?></div>
      <div class="dash-card-sub" style="color:#4ade80;">
        <a href="<?= SITE_URL ?>/user/withdraw.php" style="color:#4ade80;display:flex;align-items:center;gap:3px;">
          <i class="bi bi-arrow-up-circle-fill"></i> Withdraw now
        </a>
      </div>
    </div>
  </div>

  <!-- 2. Available Balance -->
  <div class="dash-card" style="--card-accent:#60a5fa;">
    <div class="dash-card-icon" style="background:rgba(96,165,250,0.12);color:#60a5fa;">
      <i class="bi bi-wallet2"></i>
    </div>
    <div style="flex:1;min-width:0;">
      <div class="dash-card-value" style="color:#60a5fa;">
        $<span class="count-num" data-val="<?= $user['balance'] ?>" data-dec="2">0.00</span>
      </div>
      <div class="dash-card-label"><?= htmlspecialchars($cl['balance']) ?></div>
      <div class="dash-card-sub" style="color:var(--text-muted);">
        <i class="bi bi-check-circle-fill" style="color:#4ade80;"></i> Available
      </div>
    </div>
  </div>

  <!-- 3. Active Investments -->
  <div class="dash-card" style="--card-accent:#a78bfa;">
    <div class="dash-card-icon" style="background:rgba(167,139,250,0.12);color:#a78bfa;">
      <i class="bi bi-graph-up-arrow"></i>
    </div>
    <div style="flex:1;min-width:0;">
      <div class="dash-card-value" style="color:#a78bfa;">
        $<span class="count-num" data-val="<?= $active_data['total'] ?>" data-dec="2">0.00</span>
      </div>
      <div class="dash-card-label"><?= htmlspecialchars($cl['invested']) ?></div>
      <div class="dash-card-sub" style="color:var(--text-muted);">
        <i class="bi bi-activity" style="color:#a78bfa;"></i> <?= $active_data['cnt'] ?> plan<?= $active_data['cnt']!=1?'s':'' ?> running
      </div>
    </div>
  </div>

  <!-- 4. Total Earnings -->
  <div class="dash-card" style="--card-accent:#4ade80;">
    <div class="dash-card-icon" style="background:rgba(74,222,128,0.12);color:#4ade80;">
      <i class="bi bi-cash-coin"></i>
    </div>
    <div style="flex:1;min-width:0;">
      <div class="dash-card-value" style="color:#4ade80;">
        $<span class="count-num" data-val="<?= $user['total_earnings'] ?>" data-dec="2">0.00</span>
      </div>
      <div class="dash-card-label"><?= htmlspecialchars($cl['earnings']) ?></div>
      <div class="dash-card-sub" style="color:var(--text-muted);">
        <i class="bi bi-trending-up" style="color:#4ade80;"></i> All-time ROI
      </div>
    </div>
  </div>

  <!-- 5. Total Withdrawn -->
  <div class="dash-card" style="--card-accent:#f59e0b;">
    <div class="dash-card-icon" style="background:rgba(245,158,11,0.12);color:#f59e0b;">
      <i class="bi bi-arrow-up-circle-fill"></i>
    </div>
    <div style="flex:1;min-width:0;">
      <div class="dash-card-value" style="color:#f59e0b;">
        $<span class="count-num" data-val="<?= $withdrawn ?>" data-dec="2">0.00</span>
      </div>
      <div class="dash-card-label"><?= htmlspecialchars($cl['withdrawn']) ?></div>
      <div class="dash-card-sub" style="color:var(--text-muted);">
        <i class="bi bi-check2-all" style="color:#f59e0b;"></i> Paid out
      </div>
    </div>
  </div>

  <!-- 6. Bonus Balance -->
  <div class="dash-card" style="--card-accent:#ec4899;">
    <div class="dash-card-icon" style="background:rgba(236,72,153,0.12);color:#ec4899;">
      <i class="bi bi-gift-fill"></i>
    </div>
    <div style="flex:1;min-width:0;">
      <div class="dash-card-value" style="color:#ec4899;">
        $<span class="count-num" data-val="<?= $user['bonus_balance'] ?>" data-dec="2">0.00</span>
      </div>
      <div class="dash-card-label"><?= htmlspecialchars($cl['bonus']) ?></div>
      <div class="dash-card-sub" style="color:var(--text-muted);">
        <i class="bi bi-star-fill" style="color:#ec4899;"></i>
        <a href="<?= SITE_URL ?>/user/referrals.php" style="color:#ec4899;">Refer friends</a>
      </div>
    </div>
  </div>

  <!-- 7. Pending Plans -->
  <div class="dash-card" style="--card-accent:#fb923c;">
    <div class="dash-card-icon" style="background:rgba(251,146,60,0.12);color:#fb923c;">
      <i class="bi bi-hourglass-split"></i>
    </div>
    <div style="flex:1;min-width:0;">
      <div class="dash-card-value" style="color:#fb923c;">
        <span class="count-num" data-val="<?= $pending_count ?>" data-dec="0">0</span>
      </div>
      <div class="dash-card-label"><?= htmlspecialchars($cl['pending']) ?></div>
      <div class="dash-card-sub" style="color:#fb923c;">
        <i class="bi bi-clock-fill"></i> Awaiting approval
      </div>
    </div>
  </div>

  <!-- 8. ROI Collected -->
  <div class="dash-card" style="--card-accent:#38bdf8;">
    <div class="dash-card-icon" style="background:rgba(56,189,248,0.12);color:#38bdf8;">
      <i class="bi bi-percent"></i>
    </div>
    <div style="flex:1;min-width:0;">
      <div class="dash-card-value" style="color:#38bdf8;">
        $<span class="count-num" data-val="<?= $active_data['earned'] ?>" data-dec="2">0.00</span>
      </div>
      <div class="dash-card-label"><?= htmlspecialchars($cl['commission']) ?></div>
      <div class="dash-card-sub" style="color:var(--text-muted);">
        <i class="bi bi-graph-up" style="color:#38bdf8;"></i> From active plans
      </div>
    </div>
  </div>

</div>
<!-- end stat cards -->

<!-- ── INVESTMENTS + QUICK ACTIONS ──────────────────────────── -->
<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:18px;margin-bottom:22px;">
  <div class="card" style="padding:0;overflow:hidden;">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
      <h3 style="font-family:'Outfit',sans-serif;font-size:14px;font-weight:700;">My Investments</h3>
      <a href="<?= SITE_URL ?>/user/investments.php" style="font-size:12px;color:var(--accent);">View All →</a>
    </div>
    <?php if(empty($investments)): ?>
    <div style="padding:36px;text-align:center;color:var(--text-muted);">
      <i class="bi bi-graph-up" style="font-size:32px;display:block;margin-bottom:10px;opacity:.2;"></i>
      <div style="font-size:13px;margin-bottom:12px;">No investments yet.</div>
      <a href="<?= SITE_URL ?>/user/plans.php" class="btn btn-primary btn-sm">Browse Plans</a>
    </div>
    <?php else: ?>
    <?php foreach($investments as $inv): ?>
    <div style="padding:12px 22px;border-bottom:1px solid rgba(255,255,255,.03);display:flex;align-items:center;gap:12px;">
      <div style="width:36px;height:36px;border-radius:10px;background:<?= $inv['color'] ?>18;color:<?= $inv['color'] ?>;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;">
        <i class="bi <?= $inv['icon'] ?>"></i>
      </div>
      <div style="flex:1;min-width:0;">
        <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($inv['plan_name']) ?></div>
        <div style="font-size:11px;color:var(--text-muted);"><?= format_date($inv['created_at']) ?></div>
      </div>
      <div style="text-align:right;flex-shrink:0;">
        <div style="font-weight:700;font-size:13px;">$<?= number_format($inv['amount'],2) ?></div>
        <?= get_status_badge($inv['status']) ?>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div style="display:flex;flex-direction:column;gap:14px;">
    <div class="card">
      <h3 style="font-family:'Outfit',sans-serif;font-size:14px;font-weight:700;margin-bottom:12px;">Quick Actions</h3>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
        <?php $qa = [
          [SITE_URL.'/user/plans.php','bi-plus-circle','New Plan','var(--accent)'],
          [SITE_URL.'/user/deposit.php','bi-wallet2','Deposit','#60a5fa'],
          [SITE_URL.'/user/withdraw.php','bi-arrow-up-circle','Withdraw','#4ade80'],
          [SITE_URL.'/user/referrals.php','bi-gift-fill','Referrals','#f59e0b'],
          [SITE_URL.'/user/messages.php','bi-chat-dots-fill','Support','#a78bfa'],
          [SITE_URL.'/user/transactions.php','bi-receipt','History','#94a3b8'],
        ];
        foreach($qa as $q): ?>
        <a href="<?= $q[0] ?>" class="btn btn-outline" style="flex-direction:column;height:60px;gap:3px;font-size:11px;">
          <i class="bi <?= $q[1] ?>" style="font-size:17px;color:<?= $q[3] ?>;"></i><?= $q[2] ?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card" style="padding:0;overflow:hidden;flex:1;">
      <div style="padding:13px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
        <h3 style="font-family:'Outfit',sans-serif;font-size:14px;font-weight:700;">Notifications</h3>
        <a href="<?= SITE_URL ?>/user/notifications.php" style="font-size:11px;color:var(--accent);">All →</a>
      </div>
      <?php if(empty($notifs)): ?>
      <div style="padding:20px;text-align:center;color:var(--text-muted);font-size:12px;">No notifications yet</div>
      <?php else: ?>
      <?php
      $nc=['success'=>'#4ade80','warning'=>'#f59e0b','error'=>'#ef4444','info'=>'#60a5fa','investment'=>'var(--accent)','withdrawal'=>'#a78bfa','deposit'=>'#60a5fa'];
      $ni=['success'=>'check-circle-fill','warning'=>'exclamation-triangle-fill','error'=>'x-circle-fill','info'=>'info-circle-fill','investment'=>'graph-up-arrow','withdrawal'=>'arrow-up-circle-fill','deposit'=>'wallet2'];
      foreach($notifs as $n): $c=$nc[$n['type']]??'#60a5fa'; $ic=$ni[$n['type']]??'bell-fill'; ?>
      <div style="padding:10px 16px;border-bottom:1px solid rgba(255,255,255,.03);display:flex;gap:9px;align-items:flex-start;">
        <i class="bi bi-<?= $ic ?>" style="color:<?= $c ?>;font-size:13px;margin-top:2px;flex-shrink:0;"></i>
        <div>
          <div style="font-size:12px;font-weight:600;"><?= htmlspecialchars($n['title']) ?></div>
          <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars(mb_substr($n['message'],0,55)) ?>...</div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ── RECENT INVESTORS ────────────────────────────────────── -->
<?php if(!empty($recent_investors)): ?>
<div style="margin-bottom:22px;">
  <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
    <span style="width:8px;height:8px;border-radius:50%;background:#4ade80;box-shadow:0 0 6px #4ade80;display:inline-block;animation:pulse-dot 2s infinite;"></span>
    <h3 style="font-family:'Outfit',sans-serif;font-size:14px;font-weight:700;">Live Investment Activity</h3>
    <span style="font-size:11px;color:var(--text-muted);">Real-time</span>
  </div>
  <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));">
      <?php foreach($recent_investors as $ri):
        $parts = explode(' ', $ri['fullname']);
        $anon  = $parts[0].(isset($parts[1])?' '.substr($parts[1],0,1).'***':'');
        $mins  = max(1, round((time()-strtotime($ri['created_at']))/60));
        $ts    = $mins<60?$mins.'m ago':round($mins/60).'h ago';
      ?>
      <div style="padding:12px 16px;border-bottom:1px solid var(--border);border-right:1px solid var(--border);display:flex;align-items:center;gap:10px;">
        <div style="width:32px;height:32px;border-radius:50%;background:<?= $ri['color'] ?>18;color:<?= $ri['color'] ?>;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0;"><?= strtoupper(substr($ri['fullname'],0,1)) ?></div>
        <div style="flex:1;min-width:0;">
          <div style="font-size:12px;font-weight:600;"><?= htmlspecialchars($anon) ?> <span style="color:var(--text-muted);font-weight:400;font-size:11px;">· <?= htmlspecialchars($ri['country']?:'Global') ?></span></div>
          <div style="font-size:11px;color:var(--text-muted);">Invested in <span style="color:<?= $ri['color'] ?>;font-weight:600;"><?= htmlspecialchars($ri['plan_name']) ?></span></div>
        </div>
        <div style="text-align:right;flex-shrink:0;">
          <div style="font-size:13px;font-weight:700;color:var(--accent);">$<?= number_format($ri['amount'],0) ?></div>
          <div style="font-size:10px;color:var(--text-muted);"><?= $ts ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ── TESTIMONIALS ────────────────────────────────────────── -->
<?php if(!empty($testimonials)): ?>
<div>
  <h3 style="font-family:'Outfit',sans-serif;font-size:14px;font-weight:700;margin-bottom:12px;">
    <i class="bi bi-star-fill" style="color:var(--gold);margin-right:6px;"></i>What Our Investors Say
  </h3>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;">
    <?php foreach($testimonials as $t): ?>
    <div class="card" style="padding:18px;">
      <div style="display:flex;gap:3px;margin-bottom:10px;">
        <?php for($i=0;$i<($t['rating']??5);$i++): ?><i class="bi bi-star-fill" style="color:var(--gold);font-size:11px;"></i><?php endfor; ?>
      </div>
      <p style="font-size:13px;color:#94a3b8;line-height:1.65;margin-bottom:14px;">"<?= htmlspecialchars($t['message']) ?>"</p>
      <div style="display:flex;align-items:center;gap:9px;">
        <div style="width:32px;height:32px;border-radius:50%;background:var(--gradient);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;flex-shrink:0;"><?= strtoupper(substr($t['name'],0,1)) ?></div>
        <div>
          <div style="font-size:13px;font-weight:700;"><?= htmlspecialchars($t['name']) ?></div>
          <div style="font-size:11px;color:var(--text-muted);"><i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars($t['country']) ?></div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php
$extra_js = '
<style>
@keyframes pulse-dot { 0%,100%{box-shadow:0 0 0 0 rgba(74,222,128,.5)} 50%{box-shadow:0 0 0 6px rgba(74,222,128,0)} }
</style>
<script>
// ── Smooth count-up animation (0 → target) ──────────────────
document.addEventListener("DOMContentLoaded", function() {
  var els = document.querySelectorAll(".count-num");

  var observer = new IntersectionObserver(function(entries) {
    entries.forEach(function(entry) {
      if (entry.isIntersecting) {
        animateCount(entry.target);
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.3 });

  els.forEach(function(el) { observer.observe(el); });
});

function animateCount(el) {
  var target   = parseFloat(el.getAttribute("data-val")) || 0;
  var decimals = parseInt(el.getAttribute("data-dec") || "0");
  var duration = 1400;
  var start    = null;

  function easeOut(t) { return 1 - Math.pow(1 - t, 3); }

  function step(ts) {
    if (!start) start = ts;
    var progress = Math.min((ts - start) / duration, 1);
    var current  = target * easeOut(progress);
    el.textContent = decimals > 0
      ? current.toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, ",")
      : Math.round(current).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    if (progress < 1) requestAnimationFrame(step);
  }
  requestAnimationFrame(step);
}
</script>
';
require_once __DIR__ . '/layout_bottom.php';
?>
