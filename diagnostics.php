<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Bittwize - Server Diagnostics</title>
<style>
body{font-family:monospace;background:#080c14;color:#e2e8f0;padding:30px;max-width:800px;margin:0 auto;}
h1{color:#00d4aa;font-size:22px;margin-bottom:20px;}
h2{color:#60a5fa;font-size:15px;margin:24px 0 10px;border-bottom:1px solid #1e293b;padding-bottom:6px;}
.row{display:flex;justify-content:space-between;padding:7px 12px;border-radius:6px;margin-bottom:4px;font-size:13px;}
.row:nth-child(odd){background:rgba(255,255,255,.03);}
.pass{color:#4ade80;font-weight:700;}
.fail{color:#ef4444;font-weight:700;}
.warn{color:#f59e0b;font-weight:700;}
.val{color:#94a3b8;}
code{background:#1e293b;padding:2px 8px;border-radius:4px;color:#00d4aa;font-size:12px;}
.section{background:#0d1422;border:1px solid #1e293b;border-radius:10px;padding:16px;margin-bottom:20px;}
.del-note{background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.3);border-radius:8px;padding:12px;font-size:13px;color:#f87171;margin-top:20px;}
</style>
</head>
<body>
<h1>⚙️ Bittwize Server Diagnostics</h1>
<p style="color:#64748b;font-size:13px;margin-bottom:24px;">Run this to diagnose your server configuration. Delete this file after fixing issues.</p>

<?php
// ─── PHP Version ───
$php_ok = version_compare(PHP_VERSION, '7.4.0', '>=');
?>
<div class="section">
  <h2>PHP</h2>
  <div class="row"><span>PHP Version</span><span class="<?= $php_ok ? 'pass' : 'fail' ?>"><?= PHP_VERSION ?> <?= $php_ok ? '✓' : '✗ Need 7.4+' ?></span></div>
  <div class="row"><span>display_errors</span><span class="val"><?= ini_get('display_errors') ?></span></div>
  <div class="row"><span>error_reporting</span><span class="val"><?= ini_get('error_reporting') ?></span></div>
  <div class="row"><span>upload_max_filesize</span><span class="val"><?= ini_get('upload_max_filesize') ?></span></div>
  <div class="row"><span>post_max_size</span><span class="val"><?= ini_get('post_max_size') ?></span></div>
  <div class="row"><span>max_execution_time</span><span class="val"><?= ini_get('max_execution_time') ?>s</span></div>
  <div class="row"><span>session.save_path</span><span class="val"><?= session_save_path() ?: 'default' ?></span></div>
</div>

<div class="section">
  <h2>Required PHP Extensions</h2>
  <?php $exts = ['pdo'=>'PDO','pdo_mysql'=>'PDO MySQL','json'=>'JSON','gd'=>'GD (images)','mbstring'=>'Multibyte String','fileinfo'=>'FileInfo','openssl'=>'OpenSSL'];
  foreach($exts as $ext => $label): $ok = extension_loaded($ext); ?>
  <div class="row"><span><?= $label ?></span><span class="<?= $ok ? 'pass' : 'fail' ?>"><?= $ok ? '✓ Loaded' : '✗ MISSING' ?></span></div>
  <?php endforeach; ?>
</div>

<div class="section">
  <h2>Directory Permissions</h2>
  <?php
  $root = __DIR__;
  $dirs = [
    'uploads/'        => $root . '/uploads',
    'uploads/proofs/' => $root . '/uploads/proofs',
    'includes/'       => $root . '/includes',
    'logs/'           => $root . '/logs',
    'assets/css/'     => $root . '/assets/css',
    'assets/js/'      => $root . '/assets/js',
  ];
  foreach($dirs as $label => $path): ?>
  <div class="row">
    <span><code><?= $label ?></code></span>
    <?php if (!file_exists($path)): ?>
      <span class="fail">✗ Does not exist</span>
    <?php elseif (is_writable($path)): ?>
      <span class="pass">✓ Writable</span>
    <?php else: ?>
      <span class="warn">⚠ Not writable</span>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<div class="section">
  <h2>Database Connection Test</h2>
  <?php
  $cfg_file = $root . '/includes/config.php';
  if (file_exists($cfg_file)) {
      // Try to extract credentials
      $cfg_content = file_get_contents($cfg_file);
      preg_match("/DB_HOST.*?'(.+?)'/", $cfg_content, $h);
      preg_match("/DB_USER.*?'(.+?)'/", $cfg_content, $u);
      preg_match("/DB_PASS.*?'(.*?)'/", $cfg_content, $p);
      preg_match("/DB_NAME.*?'(.+?)'/", $cfg_content, $n);
      $host = $h[1] ?? 'localhost'; $user = $u[1] ?? 'root';
      $pass = $p[1] ?? '';          $name = $n[1] ?? 'bittwize_db';
      echo "<div class='row'><span>config.php</span><span class='pass'>✓ Found</span></div>";
      echo "<div class='row'><span>DB_HOST</span><span class='val'>$host</span></div>";
      echo "<div class='row'><span>DB_USER</span><span class='val'>$user</span></div>";
      echo "<div class='row'><span>DB_NAME</span><span class='val'>$name</span></div>";
      try {
          $t = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
          $ver = $t->query("SELECT VERSION()")->fetchColumn();
          echo "<div class='row'><span>Connection</span><span class='pass'>✓ Connected — MySQL $ver</span></div>";
          $tables = $t->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
          echo "<div class='row'><span>Tables found</span><span class='val'>".count($tables)." (".implode(', ',$tables).")</span></div>";
      } catch (PDOException $e) {
          echo "<div class='row'><span>Connection</span><span class='fail'>✗ ".$e->getMessage()."</span></div>";
      }
  } else {
      echo "<div class='row'><span>config.php</span><span class='fail'>✗ Not found — run install.php first</span></div>";
  }
  ?>
</div>

<div class="section">
  <h2>Apache / Server</h2>
  <div class="row"><span>Server Software</span><span class="val"><?= htmlspecialchars($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') ?></span></div>
  <div class="row"><span>Document Root</span><span class="val"><?= htmlspecialchars($_SERVER['DOCUMENT_ROOT'] ?? '') ?></span></div>
  <div class="row"><span>Script Path</span><span class="val"><?= htmlspecialchars(__FILE__) ?></span></div>
  <?php
  $mod_rewrite = false;
  if (function_exists('apache_get_modules')) {
      $mod_rewrite = in_array('mod_rewrite', apache_get_modules());
  }
  ?>
  <div class="row"><span>mod_rewrite</span><span class="<?= $mod_rewrite ? 'pass' : 'warn' ?>"><?= $mod_rewrite ? '✓ Enabled' : '? Cannot detect — check httpd.conf' ?></span></div>
  <?php if (isset($_SERVER['HTTP_HOST'])): ?>
  <div class="row"><span>Detected SITE_URL</span>
    <?php $proto = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']==='on') ? 'https' : 'http';
          $guessed = $proto.'://'.$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['SCRIPT_NAME']),'//'); ?>
    <span class="val"><?= htmlspecialchars($guessed) ?></span>
  </div>
  <?php endif; ?>
</div>

<div class="section">
  <h2>Session Test</h2>
  <?php
  if (session_status() === PHP_SESSION_NONE) session_start();
  $_SESSION['diag_test'] = 'ok';
  $s_ok = ($_SESSION['diag_test'] === 'ok');
  ?>
  <div class="row"><span>Sessions working</span><span class="<?= $s_ok ? 'pass' : 'fail' ?>"><?= $s_ok ? '✓ OK' : '✗ FAILED' ?></span></div>
  <div class="row"><span>Session ID</span><span class="val"><?= substr(session_id(),0,16).'...' ?></span></div>
  <div class="row"><span>Session save path writable</span>
    <?php $sp = session_save_path() ?: sys_get_temp_dir(); $sp_ok = is_writable($sp); ?>
    <span class="<?= $sp_ok ? 'pass' : 'fail' ?>"><?= $sp_ok ? '✓ '.$sp : '✗ Not writable: '.$sp ?></span>
  </div>
</div>

<div class="section">
  <h2>Quick Fixes</h2>
  <div style="font-size:13px;color:#94a3b8;line-height:1.9;">
    <strong style="color:#f59e0b;">500 Internal Server Error?</strong><br>
    1. Enable errors: add <code>ini_set('display_errors',1);</code> at top of index.php<br>
    2. Check Apache error log: <code>C:\xampp\apache\logs\error.log</code><br>
    3. Ensure AllowOverride is set to All in httpd.conf<br>
    <br>
    <strong style="color:#f59e0b;">Database not connecting?</strong><br>
    1. Open phpMyAdmin: <code>http://localhost/phpmyadmin</code><br>
    2. Create database: <code>bittwize_db</code><br>
    3. Import <code>bittwize.sql</code><br>
    4. Edit <code>includes/config.php</code> with your credentials<br>
    <br>
    <strong style="color:#f59e0b;">Uploads not working?</strong><br>
    Windows: Right-click <code>uploads/</code> → Properties → Security → Add write permission for IUSR<br>
    Linux: <code>chmod 755 uploads/ uploads/proofs/</code>
  </div>
</div>

<div class="del-note">
  ⚠️ <strong>Security Notice:</strong> Delete <code>diagnostics.php</code> after resolving issues.
  This file exposes server configuration details.
</div>
</body>
</html>
