<?php
// ============================================================
// BITTWIZE - Core Configuration
// ============================================================

// --- EDIT THESE ---
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'Wonderful1@gg');
define('DB_NAME', 'bittwize_db');
define('SITE_URL', 'http://localhost/bittwize');
// ------------------

define('SITE_NAME', 'Bittwize');
define('SITE_VERSION', '1.0.0');
define('UPLOAD_PATH', rtrim(str_replace('\\', '/', dirname(__DIR__)), '/') . '/uploads/');
define('UPLOAD_URL',  SITE_URL . '/uploads/');

// MUST be first: start output buffering before ANYTHING else
// This guarantees header() works even after HTML output
ob_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session (ob_start must come before this too)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    ob_end_clean();
    die('<div style="font-family:sans-serif;max-width:600px;margin:60px auto;padding:30px;background:#1a1a2e;color:#e2e8f0;border-radius:12px;border:1px solid #ef4444;">
        <h2 style="color:#ef4444;margin:0 0 12px;">&#x26A0; Database Connection Failed</h2>
        <p style="color:#94a3b8;margin-bottom:16px;">Could not connect to MySQL. Check <code>includes/config.php</code>.</p>
        <pre style="background:#0d0d1a;padding:14px;border-radius:8px;font-size:13px;color:#f87171;overflow:auto;">' . htmlspecialchars($e->getMessage()) . '</pre>
        <p style="font-size:13px;color:#64748b;">1. Start XAMPP MySQL &nbsp; 2. Create database <b>bittwize_db</b> &nbsp; 3. Import bittwize.sql &nbsp; 4. Check DB_PASS</p>
    </div>');
}

// ============================================================
// HELPER FUNCTIONS
// ============================================================

function get_setting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT `$key` FROM settings WHERE id = 1");
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? ($row[$key] ?? $default) : $default;
    } catch (Exception $e) { return $default; }
}

function format_currency($amount, $symbol = '$') {
    return $symbol . number_format((float)$amount, 2);
}

function format_date($date) {
    if (!$date) return '—';
    return date('M d, Y', strtotime($date));
}

function format_datetime($dt) {
    if (!$dt) return '—';
    return date('M d, Y H:i', strtotime($dt));
}

function generate_ref($prefix = 'BTW') {
    return strtoupper($prefix . date('ymd') . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 6));
}

function generate_referral_code($length = 8) {
    return strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $length));
}

function sanitize($input) {
    return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    // Flush output buffer first, then send header
    if (ob_get_level()) { ob_end_clean(); }
    if (!headers_sent()) {
        header("Location: $url");
        exit;
    }
    // Fallback: JS redirect if headers already sent (should not happen with ob_start)
    echo '<script>window.location.href=' . json_encode($url) . ';</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url) . '"></noscript>';
    exit;
}

function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function is_admin_logged_in() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function require_login() {
    if (!is_logged_in()) {
        redirect(SITE_URL . '/login.php');
    }
}

function require_admin() {
    if (!is_admin_logged_in()) {
        redirect(SITE_URL . '/admin/login.php');
    }
}

function get_user($id = null) {
    global $pdo;
    $id = $id ?? ($_SESSION['user_id'] ?? 0);
    if (!$id) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function get_admin($id = null) {
    global $pdo;
    $id = $id ?? ($_SESSION['admin_id'] ?? 0);
    if (!$id) return null;
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function set_flash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $msg];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function log_activity($action, $desc = '', $user_id = null, $admin_id = null) {
    global $pdo;
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $pdo->prepare("INSERT INTO activity_log (user_id, admin_id, action, description, ip_address, user_agent) VALUES (?,?,?,?,?,?)")
            ->execute([$user_id, $admin_id, $action, $desc, $ip, $ua]);
    } catch (Exception $e) {}
}

function add_notification($user_id, $title, $message, $type = 'info', $link = '') {
    global $pdo;
    try {
        $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?,?,?,?,?)")
            ->execute([$user_id, $title, $message, $type, $link]);
    } catch (Exception $e) {}
}

function get_unread_notifications($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetch()['cnt'];
}

function get_unread_messages($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM messages WHERE user_id = ? AND sender = 'admin' AND is_read = 0");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetch()['cnt'];
}

function get_status_badge($status) {
    $badges = [
        'pending'     => ['color' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.15)',  'label' => 'Pending'],
        'active'      => ['color' => '#4ade80', 'bg' => 'rgba(74,222,128,0.15)',  'label' => 'Active'],
        'in_progress' => ['color' => '#60a5fa', 'bg' => 'rgba(96,165,250,0.15)',  'label' => 'In Progress'],
        'completed'   => ['color' => '#a78bfa', 'bg' => 'rgba(167,139,250,0.15)', 'label' => 'Completed'],
        'inactive'    => ['color' => '#94a3b8', 'bg' => 'rgba(148,163,184,0.15)', 'label' => 'Inactive'],
        'suspended'   => ['color' => '#fb923c', 'bg' => 'rgba(251,146,60,0.15)',  'label' => 'Suspended'],
        'cancelled'   => ['color' => '#f87171', 'bg' => 'rgba(248,113,113,0.15)', 'label' => 'Cancelled'],
        'rejected'    => ['color' => '#ef4444', 'bg' => 'rgba(239,68,68,0.15)',   'label' => 'Rejected'],
        'failed'      => ['color' => '#ef4444', 'bg' => 'rgba(239,68,68,0.15)',   'label' => 'Failed'],
        'reversed'    => ['color' => '#ec4899', 'bg' => 'rgba(236,72,153,0.15)',  'label' => 'Reversed'],
    ];
    $b = $badges[$status] ?? ['color' => '#94a3b8', 'bg' => 'rgba(148,163,184,0.15)', 'label' => ucfirst(str_replace('_',' ',$status))];
    return "<span style='color:{$b['color']};background:{$b['bg']};padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;white-space:nowrap;'>{$b['label']}</span>";
}

function upload_file($file, $subfolder = 'proofs') {
    $allowed = ['jpg','jpeg','png','gif','pdf'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false;
    $dir = UPLOAD_PATH . $subfolder . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $filename = uniqid('btw_') . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        return $subfolder . '/' . $filename;
    }
    return false;
}

function get_payment_icon($method) {
    $icons = ['bitcoin'=>'₿','ethereum'=>'Ξ','paypal'=>'P','zelle'=>'Z','cashapp'=>'$'];
    return $icons[$method] ?? '💳';
}

function calculate_roi($amount, $roi_percent, $duration_days, $roi_type) {
    switch ($roi_type) {
        case 'hourly':  return $amount * ($roi_percent / 100) * ($duration_days * 24);
        case 'daily':   return $amount * ($roi_percent / 100) * $duration_days;
        case 'weekly':  return $amount * ($roi_percent / 100) * ($duration_days / 7);
        case 'monthly': return $amount * ($roi_percent / 100) * ($duration_days / 30);
        case 'total':   return $amount * ($roi_percent / 100);
    }
    return 0;
}

// ============================================================
// EMAIL FUNCTION
// ============================================================
function send_email($to, $to_name, $subject, $body_html) {
    global $pdo;
    try {
        $settings = $pdo->query("SELECT site_name, site_email, site_phone FROM settings WHERE id=1")->fetch();
    } catch (Exception $e) {
        $settings = ['site_name'=>'Bittwize','site_email'=>'support@bittwize.com','site_phone'=>'+1 (800) 000-0000'];
    }
    $from_name  = $settings['site_name'] ?? 'Bittwize';
    $from_email = $settings['site_email'] ?? 'support@bittwize.com';

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$from_name} <{$from_email}>\r\n";
    $headers .= "Reply-To: {$from_email}\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

    $full_html = '<!DOCTYPE html><html><head><meta charset="UTF-8">
    <style>
      body{font-family:"Plus Jakarta Sans",Arial,sans-serif;background:#f4f6fa;margin:0;padding:0;}
      .wrap{max-width:600px;margin:30px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08);}
      .header{background:linear-gradient(135deg,#00d4aa,#0066ff);padding:36px 40px;text-align:center;}
      .logo{font-size:28px;font-weight:900;color:#fff;letter-spacing:-1px;}
      .body{padding:36px 40px;color:#1e293b;}
      h2{font-size:22px;font-weight:700;margin:0 0 16px;color:#0f172a;}
      p{font-size:15px;line-height:1.7;color:#475569;margin:0 0 14px;}
      .box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:20px 24px;margin:20px 0;}
      .box-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #e2e8f0;font-size:14px;}
      .box-row:last-child{border:none;}
      .label{color:#64748b;}.value{font-weight:700;color:#0f172a;}
      .btn{display:inline-block;background:linear-gradient(135deg,#00d4aa,#0066ff);color:#fff;padding:14px 32px;border-radius:10px;text-decoration:none;font-weight:700;font-size:15px;margin:8px 0;}
      .footer{background:#f8fafc;padding:24px 40px;text-align:center;border-top:1px solid #e2e8f0;}
      .footer p{font-size:13px;color:#94a3b8;margin:4px 0;}
      .accent{color:#00d4aa;font-weight:700;}
      .warning{background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:14px 18px;font-size:13px;color:#92400e;margin:16px 0;}
    </style></head><body>
    <div class="wrap">
      <div class="header"><div class="logo">Bittwize</div></div>
      <div class="body">' . $body_html . '</div>
      <div class="footer">
        <p>&copy; ' . date('Y') . ' <strong>' . htmlspecialchars($from_name) . '</strong>. All rights reserved.</p>
        <p>Questions? <a href="mailto:' . htmlspecialchars($from_email) . '" style="color:#00d4aa;">' . htmlspecialchars($from_email) . '</a> &nbsp;·&nbsp; ' . htmlspecialchars($settings['site_phone'] ?? '') . '</p>
        <p style="font-size:11px;">This is an automated message. Please do not reply directly to this email.</p>
      </div>
    </div></body></html>';

    return @mail($to, $subject, $full_html, $headers);
}
