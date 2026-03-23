<?php
// User layout helper
require_once __DIR__ . '/../includes/config.php';
require_login();
$user = get_user();
$unread_notif = get_unread_notifications($user['id']);
$unread_msgs  = get_unread_messages($user['id']);
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<title><?= $page_title ?? 'Dashboard' ?> - Bittwize</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="dashboard-wrap">
  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="brand-logo">B</div>
      <span class="brand-name">Bittwize</span>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">Main</div>
      <a href="<?= SITE_URL ?>/user/dashboard.php" class="nav-item <?= $current_page==='dashboard.php'?'active':'' ?>">
        <i class="bi bi-grid-1x2-fill"></i> Dashboard
      </a>
      <a href="<?= SITE_URL ?>/user/plans.php" class="nav-item <?= $current_page==='plans.php'?'active':'' ?>">
        <i class="bi bi-layers-fill"></i> Investment Plans
      </a>
      <a href="<?= SITE_URL ?>/user/investments.php" class="nav-item <?= $current_page==='investments.php'?'active':'' ?>">
        <i class="bi bi-graph-up-arrow"></i> My Investments
      </a>
      <div class="nav-section">Finance</div>
      <a href="<?= SITE_URL ?>/user/deposit.php" class="nav-item <?= $current_page==='deposit.php'?'active':'' ?>">
        <i class="bi bi-wallet2"></i> Deposit / Fund
      </a>
      <a href="<?= SITE_URL ?>/user/withdraw.php" class="nav-item <?= $current_page==='withdraw.php'?'active':'' ?>">
        <i class="bi bi-arrow-up-circle-fill"></i> Withdraw
      </a>
      <a href="<?= SITE_URL ?>/user/transactions.php" class="nav-item <?= $current_page==='transactions.php'?'active':'' ?>">
        <i class="bi bi-receipt"></i> Transactions
      </a>
      <div class="nav-section">Account</div>
      <a href="<?= SITE_URL ?>/user/referrals.php" class="nav-item <?= $current_page==='referrals.php'?'active':'' ?>">
        <i class="bi bi-people-fill"></i> Referrals
      </a>
      <a href="<?= SITE_URL ?>/user/messages.php" class="nav-item <?= $current_page==='messages.php'?'active':'' ?>">
        <i class="bi bi-chat-dots-fill"></i> Messages
        <?php if($unread_msgs > 0): ?><span class="nav-badge"><?= $unread_msgs ?></span><?php endif; ?>
      </a>
      <a href="<?= SITE_URL ?>/user/notifications.php" class="nav-item <?= $current_page==='notifications.php'?'active':'' ?>">
        <i class="bi bi-bell-fill"></i> Notifications
        <?php if($unread_notif > 0): ?><span class="nav-badge"><?= $unread_notif ?></span><?php endif; ?>
      </a>
      <a href="<?= SITE_URL ?>/user/profile.php" class="nav-item <?= $current_page==='profile.php'?'active':'' ?>">
        <i class="bi bi-person-fill"></i> Profile
      </a>
      <a href="<?= SITE_URL ?>/user/settings.php" class="nav-item <?= $current_page==='settings.php'?'active':'' ?>">
        <i class="bi bi-gear-fill"></i> Settings
      </a>
      <a href="<?= SITE_URL ?>/logout.php" class="nav-item" style="color:#f87171;" data-confirm="Are you sure you want to logout?">
        <i class="bi bi-box-arrow-left"></i> Logout
      </a>
    </nav>
    <div class="sidebar-user">
      <div class="user-avatar">
        <?php if($user['avatar']): ?>
          <img src="<?= UPLOAD_URL . $user['avatar'] ?>" alt="">
        <?php else: ?>
          <?= strtoupper(substr($user['fullname'], 0, 1)) ?>
        <?php endif; ?>
      </div>
      <div>
        <div class="user-name"><?= htmlspecialchars($user['fullname']) ?></div>
        <div class="user-role" style="color:var(--accent);">Investor</div>
      </div>
    </div>
  </aside>

  <!-- MAIN CONTENT -->
  <div class="main-content">
    <!-- TOPBAR -->
    <div class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
        <div class="page-title"><?= $page_title ?? 'Dashboard' ?></div>
      </div>
      <div class="topbar-right">
        <div style="text-align:right;display:none;" class="d-md-block">
          <div style="font-size:12px;color:var(--text-muted);">Portfolio Balance</div>
          <div style="font-family:'Outfit',sans-serif;font-size:18px;font-weight:700;color:var(--accent);">$<?= number_format($user['balance'] + $user['bonus_balance'], 2) ?></div>
        </div>
        <a href="<?= SITE_URL ?>/user/notifications.php" class="topbar-icon-btn">
          <i class="bi bi-bell"></i>
          <?php if($unread_notif > 0): ?><span class="badge"><?= $unread_notif ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/user/messages.php" class="topbar-icon-btn">
          <i class="bi bi-chat-dots"></i>
          <?php if($unread_msgs > 0): ?><span class="badge"><?= $unread_msgs ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/user/profile.php" class="user-avatar" style="text-decoration:none;">
          <?php if($user['avatar']): ?>
            <img src="<?= UPLOAD_URL . $user['avatar'] ?>" alt="">
          <?php else: ?>
            <?= strtoupper(substr($user['fullname'], 0, 1)) ?>
          <?php endif; ?>
        </a>
      </div>
    </div>
    <div class="page-body">
