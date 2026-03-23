<?php
require_once __DIR__ . '/../includes/config.php';
require_admin();
$admin = get_admin();
$current_page = basename($_SERVER['PHP_SELF']);

// Admin stats for sidebar
$pending_inv = $pdo->query("SELECT COUNT(*) FROM investments WHERE status='pending'")->fetchColumn();
$pending_wd  = $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
$unread_msgs = $pdo->query("SELECT COUNT(*) FROM messages WHERE sender='user' AND is_read=0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<title><?= $page_title ?? 'Admin' ?> - Bittwize Admin</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
<style>
  .sidebar-brand .brand-name::after { content: ' Admin'; font-size:12px; opacity:.6; }
  body { --bg-sidebar: #060a12; }
</style>
</head>
<body>
<div class="dashboard-wrap">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="brand-logo" style="background:linear-gradient(135deg,#ef4444,#dc2626);">A</div>
      <span class="brand-name">Bittwize</span>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">Overview</div>
      <a href="<?= SITE_URL ?>/admin/dashboard.php" class="nav-item <?= $current_page==='dashboard.php'?'active':'' ?>">
        <i class="bi bi-grid-1x2-fill"></i> Dashboard
      </a>
      <div class="nav-section">Investments</div>
      <a href="<?= SITE_URL ?>/admin/investments.php" class="nav-item <?= $current_page==='investments.php'?'active':'' ?>">
        <i class="bi bi-graph-up-arrow"></i> Investments
        <?php if($pending_inv > 0): ?><span class="nav-badge"><?= $pending_inv ?></span><?php endif; ?>
      </a>
      <a href="<?= SITE_URL ?>/admin/plans.php" class="nav-item <?= $current_page==='plans.php'?'active':'' ?>">
        <i class="bi bi-layers-fill"></i> Manage Plans
      </a>
      <div class="nav-section">Finance</div>
      <a href="<?= SITE_URL ?>/admin/withdrawals.php" class="nav-item <?= $current_page==='withdrawals.php'?'active':'' ?>">
        <i class="bi bi-arrow-up-circle-fill"></i> Withdrawals
        <?php if($pending_wd > 0): ?><span class="nav-badge"><?= $pending_wd ?></span><?php endif; ?>
      </a>
      <a href="<?= SITE_URL ?>/admin/transactions.php" class="nav-item <?= $current_page==='transactions.php'?'active':'' ?>">
        <i class="bi bi-receipt"></i> Transactions
      </a>
      <div class="nav-section">Users</div>
      <a href="<?= SITE_URL ?>/admin/users.php" class="nav-item <?= $current_page==='users.php'?'active':'' ?>">
        <i class="bi bi-people-fill"></i> Users
      </a>
      <a href="<?= SITE_URL ?>/admin/messages.php" class="nav-item <?= $current_page==='messages.php'?'active':'' ?>">
        <i class="bi bi-chat-dots-fill"></i> Messages
        <?php if($unread_msgs > 0): ?><span class="nav-badge"><?= $unread_msgs ?></span><?php endif; ?>
      </a>
      <div class="nav-section">System</div>
      <a href="<?= SITE_URL ?>/admin/settings.php" class="nav-item <?= $current_page==='settings.php'?'active':'' ?>">
        <i class="bi bi-gear-fill"></i> Settings
      </a>
      <a href="<?= SITE_URL ?>/admin/wallets.php" class="nav-item <?= $current_page==='wallets.php'?'active':'' ?>">
        <i class="bi bi-wallet2"></i> Wallet Addresses
      </a>
      <a href="<?= SITE_URL ?>/admin/reports.php" class="nav-item <?= $current_page==='reports.php'?'active':'' ?>">
        <i class="bi bi-bar-chart-fill"></i> Reports
      </a>
      <a href="<?= SITE_URL ?>/logout.php?admin=1" class="nav-item" style="color:#f87171;" data-confirm="Logout from admin panel?">
        <i class="bi bi-box-arrow-left"></i> Logout
      </a>
    </nav>
    <div class="sidebar-user">
      <div class="user-avatar" style="background:linear-gradient(135deg,#ef4444,#dc2626);">
        <?= strtoupper(substr($admin['name'],0,1)) ?>
      </div>
      <div>
        <div class="user-name"><?= htmlspecialchars($admin['name']) ?></div>
        <div class="user-role" style="color:#f87171;"><?= ucwords(str_replace('_',' ',$admin['role'])) ?></div>
      </div>
    </div>
  </aside>

  <div class="main-content">
    <div class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
        <div class="page-title"><?= $page_title ?? 'Admin Dashboard' ?></div>
      </div>
      <div class="topbar-right">
        <a href="<?= SITE_URL ?>/admin/investments.php?status=pending" class="topbar-icon-btn" title="Pending Investments">
          <i class="bi bi-graph-up-arrow"></i>
          <?php if($pending_inv > 0): ?><span class="badge"><?= $pending_inv ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/withdrawals.php?status=pending" class="topbar-icon-btn" title="Pending Withdrawals">
          <i class="bi bi-arrow-up-circle"></i>
          <?php if($pending_wd > 0): ?><span class="badge"><?= $pending_wd ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/messages.php" class="topbar-icon-btn" title="Unread Messages">
          <i class="bi bi-chat-dots"></i>
          <?php if($unread_msgs > 0): ?><span class="badge"><?= $unread_msgs ?></span><?php endif; ?>
        </a>
        <div style="text-align:right;">
          <div style="font-size:11px;color:var(--text-muted);"><?= date('D, M d Y') ?></div>
          <div style="font-size:12px;color:#f87171;font-weight:600;"><?= ucwords(str_replace('_',' ',$admin['role'])) ?></div>
        </div>
      </div>
    </div>
    <div class="page-body">
