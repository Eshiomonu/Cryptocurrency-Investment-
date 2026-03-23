<?php
require_once __DIR__ . '/includes/config.php';

$is_admin = isset($_GET['admin']) && $_GET['admin'];

if ($is_admin) {
    if (is_admin_logged_in()) {
        log_activity('admin_logout', 'Admin logged out', null, $_SESSION['admin_id']);
    }
    unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
    session_destroy();
    session_start();
    set_flash('success', 'You have been logged out from admin panel.');
    redirect(SITE_URL . '/admin/login.php');
} else {
    if (is_logged_in()) {
        log_activity('logout', 'User logged out', $_SESSION['user_id']);
    }
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['username']);
    session_destroy();
    session_start();
    set_flash('success', 'You have been logged out successfully.');
    redirect(SITE_URL . '/login.php');
}
