<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$root = __DIR__;

$checks = [
    'PHP 7.4+' => [version_compare(PHP_VERSION, '7.4.0', '>='), PHP_VERSION],
    'PDO Extension' => [extension_loaded('pdo'), 'Required'],
    'PDO MySQL' => [extension_loaded('pdo_mysql'), 'Required'],
    'uploads/ writable' => [is_writable($root.'/uploads'), 'chmod 755 uploads/'],
    'uploads/proofs/ writable' => [is_writable($root.'/uploads/proofs'), 'chmod 755 uploads/proofs/'],
    'includes/ writable' => [is_writable($root.'/includes'), 'chmod 755 includes/'],
];
$all_pass = !in_array(false, array_column($checks, 0));
$errors = [];
$installed = false;

$proto = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dir   = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
$guessed_url = $proto . '://' . $host . $dir;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $all_pass) {
    $db_host   = trim($_POST['db_host'] ?? 'localhost');
    $db_port   = trim($_POST['db_port'] ?? '3306');
    $db_user   = trim($_POST['db_user'] ?? 'root');
    $db_pass   = $_POST['db_pass'] ?? '';
    $db_name   = trim($_POST['db_name'] ?? 'bittwize_db');
    $site_url  = rtrim(trim($_POST['site_url'] ?? $guessed_url), '/');
    $adm_email = trim($_POST['admin_email'] ?? 'admin@bittwize.com');
    $adm_pass  = $_POST['admin_pass'] ?? 'password';
    if (!$adm_pass) $adm_pass = 'password';

    try {
        $pdo = new PDO("mysql:host={$db_host};port={$db_port};charset=utf8mb4", $db_user, $db_pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$db_name}`");
        $sql_raw = file_get_contents($root . '/bittwize.sql');
        $sql_clean = preg_replace('/--[^\n]*\n/', "\n", $sql_raw);
        $stmts = array_filter(array_map('trim', explode(";\n", $sql_clean)), function($s) { return strlen($s) > 5; });
        foreach ($stmts as $s) { try { $pdo->exec($s . ';'); } catch (Exception $e) {} }
        if (!empty($adm_email)) {
            $hash = password_hash($adm_pass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE admins SET email=?, password=? WHERE id=1")->execute([$adm_email, $hash]);
        }
        // Write config
        $esc_db_pass = str_replace("'", "\\'", $db_pass);
        $esc_url = str_replace("'", "\\'", $site_url);
        $config = file_get_contents($root . '/includes/config.php');
        $config = preg_replace("/define\('DB_HOST',\s*'.*?'\)/", "define('DB_HOST', '{$db_host}')", $config);
        $config = preg_replace("/define\('DB_USER',\s*'.*?'\)/", "define('DB_USER', '{$db_user}')", $config);
        $config = preg_replace("/define\('DB_PASS',\s*'.*?'\)/", "define('DB_PASS', '{$esc_db_pass}')", $config);
        $config = preg_replace("/define\('DB_NAME',\s*'.*?'\)/", "define('DB_NAME', '{$db_name}')", $config);
        $config = preg_replace("/define\('SITE_URL',\s*'.*?'\)/", "define('SITE_URL', '{$esc_url}')", $config);
        // Turn off debug errors in production config
        $config = str_replace("ini_set('display_errors', 1);", "ini_set('display_errors', 0);", $config);
        $config = str_replace("error_reporting(E_ALL);", "error_reporting(0);", $config);
        file_put_contents($root . '/includes/config.php', $config);
        if (!is_dir($root . '/logs')) mkdir($root . '/logs', 0755, true);
        file_put_contents($root . '/logs/installed.lock', date('Y-m-d H:i:s'));
        $installed = true;
        $installed_url = $site_url;
        $installed_email = $adm_email;
    } catch (PDOException $e) {
        $errors[] = 'Database Error: ' . $e->getMessage();
    } catch (Exception $e) {
        $errors[] = 'Error: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bittwize Installer</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap');
*{box-sizing:border-box;margin:0;padding:0}body{font-family:'Plus Jakarta Sans',sans-serif;background:#080c14;color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:30px 20px;}
.card{background:#0d1422;border:1px solid rgba(255,255,255,.08);border-radius:20px;padding:40px;width:100%;max-width:680px;box-shadow:0 40px 80px rgba(0,0,0,.5);}
h1{font-family:'Outfit',sans-serif;font-size:26px;font-weight:800;margin-bottom:4px;}
.sub{color:#64748b;font-size:14px;margin-bottom:24px;}
.brand{display:flex;align-items:center;gap:10px;margin-bottom:22px;}
.logo{width:40px;height:40px;border-radius:11px;background:linear-gradient(135deg,#00d4aa,#0066ff);display:flex;align-items:center;justify-content:center;font-family:'Outfit',sans-serif;font-weight:800;font-size:19px;color:#fff;}
.brand-name{font-family:'Outfit',sans-serif;font-size:21px;font-weight:800;background:linear-gradient(135deg,#00d4aa,#0066ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
label{display:block;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.6px;margin-bottom:7px;}
input{width:100%;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:10px;color:#e2e8f0;padding:11px 16px;font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;outline:none;transition:.2s;}
input:focus{border-color:#00d4aa;box-shadow:0 0 0 3px rgba(0,212,170,.1);}
input::placeholder{color:#475569;}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.fg{margin-bottom:16px;}
.btn{display:inline-flex;align-items:center;gap:8px;padding:12px 28px;border-radius:10px;font-family:'Plus Jakarta Sans',sans-serif;font-size:15px;font-weight:700;border:none;cursor:pointer;transition:.25s;width:100%;justify-content:center;margin-top:4px;}
.btn-p{background:linear-gradient(135deg,#00d4aa,#0066ff);color:#fff;box-shadow:0 4px 20px rgba(0,212,170,.25);}
.btn-p:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(0,212,170,.4);}
.btn-o{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);color:#e2e8f0;text-decoration:none;}
.st{font-size:12px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.6px;margin:20px 0 12px;display:flex;align-items:center;gap:7px;}
.st i{font-size:14px;}
.al{padding:12px 16px;border-radius:10px;border-left:4px solid;font-size:13px;margin-bottom:14px;display:flex;align-items:flex-start;gap:9px;line-height:1.5;}
.al i{font-size:15px;margin-top:2px;flex-shrink:0;}
.al-s{background:rgba(74,222,128,.08);border-color:#4ade80;color:#4ade80;}
.al-e{background:rgba(239,68,68,.08);border-color:#ef4444;color:#f87171;}
.al-i{background:rgba(96,165,250,.08);border-color:#60a5fa;color:#93c5fd;}
.cr{display:flex;align-items:center;justify-content:space-between;padding:8px 13px;background:rgba(255,255,255,.03);border-radius:8px;margin-bottom:6px;font-size:13px;}
.pass{color:#4ade80;font-weight:700;}.fail{color:#ef4444;font-weight:700;}
.div{height:1px;background:rgba(255,255,255,.06);margin:20px 0;}
code{background:#1e293b;padding:2px 8px;border-radius:4px;color:#00d4aa;font-size:12px;}
.success-icon{font-size:52px;color:#4ade80;display:block;text-align:center;margin-bottom:14px;}
.cbox{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:10px;padding:14px;margin:14px 0;}
.cbox-row{display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid rgba(255,255,255,.04);font-size:13px;}
.cbox-row:last-child{border:none;}
</style>
</head>
<body>
<div class="card">
  <div class="brand"><div class="logo">B</div><span class="brand-name">Bittwize</span></div>

<?php if ($installed): ?>
  <i class="bi bi-check-circle-fill success-icon"></i>
  <h1 style="text-align:center;margin-bottom:6px;">Installation Complete!</h1>
  <p class="sub" style="text-align:center;">Your platform is ready. Log in to get started.</p>
  <div class="cbox">
    <div class="cbox-row"><span style="color:#64748b;">Admin URL</span><code><?= htmlspecialchars(($installed_url ?? '').'/admin/login.php') ?></code></div>
    <div class="cbox-row"><span style="color:#64748b;">Email</span><strong><?= htmlspecialchars($installed_email ?? 'admin@bittwize.com') ?></strong></div>
    <div class="cbox-row"><span style="color:#64748b;">Password</span><strong>As configured (or "password" if left blank)</strong></div>
  </div>
  <div style="display:flex;gap:10px;margin-top:4px;">
    <a href="<?= htmlspecialchars(($installed_url??'').'/admin/login.php') ?>" class="btn btn-p"><i class="bi bi-shield-lock-fill"></i> Admin Panel</a>
    <a href="<?= htmlspecialchars(($installed_url??'').'/') ?>" class="btn btn-o"><i class="bi bi-house-fill"></i> View Site</a>
  </div>
  <div class="al al-i" style="margin-top:18px;">
    <i class="bi bi-trash3-fill"></i>
    <span>Security: <strong>Delete <code>install.php</code> and <code>diagnostics.php</code></strong> from your server now!</span>
  </div>

<?php else: ?>
  <h1>Installation Setup</h1>
  <p class="sub">Configure your Bittwize platform. Takes under 2 minutes.</p>

  <?php foreach ($errors as $err): ?>
    <div class="al al-e"><i class="bi bi-x-circle-fill"></i><?= htmlspecialchars($err) ?></div>
  <?php endforeach; ?>

  <div class="st"><i class="bi bi-check2-all" style="color:#4ade80;"></i>System Requirements</div>
  <?php foreach ($checks as $label => [$pass, $hint]): ?>
  <div class="cr"><span><?= $label ?></span><span class="<?= $pass ? 'pass' : 'fail' ?>"><?= $pass ? '✓ OK' : '✗ '.$hint ?></span></div>
  <?php endforeach; ?>

  <?php if (!$all_pass): ?>
    <div class="al al-e" style="margin-top:12px;">
      <i class="bi bi-folder-x"></i>
      <div><strong>Fix the failed checks above, then refresh.</strong><br>
      Windows: Right-click folder → Properties → Security → add Write for Everyone (local dev only)<br>
      Linux: <code>chmod -R 755 uploads/ includes/ logs/</code></div>
    </div>
  <?php else: ?>
  <div class="div"></div>
  <form method="POST">
    <div class="st"><i class="bi bi-database-fill" style="color:#60a5fa;"></i>Database</div>
    <div class="grid">
      <div class="fg"><label>Host</label><input name="db_host" value="<?= htmlspecialchars($_POST['db_host']??'localhost') ?>" required></div>
      <div class="fg"><label>Port</label><input name="db_port" value="<?= htmlspecialchars($_POST['db_port']??'3306') ?>"></div>
      <div class="fg"><label>Username</label><input name="db_user" value="<?= htmlspecialchars($_POST['db_user']??'root') ?>" required></div>
      <div class="fg"><label>Password</label><input type="password" name="db_pass" placeholder="Blank = XAMPP default"></div>
    </div>
    <div class="fg"><label>Database Name</label><input name="db_name" value="<?= htmlspecialchars($_POST['db_name']??'bittwize_db') ?>" required placeholder="bittwize_db"></div>

    <div class="st" style="margin-top:6px;"><i class="bi bi-globe2" style="color:#00d4aa;"></i>Site URL</div>
    <div class="fg">
      <label>Full URL (no trailing slash)</label>
      <input type="url" name="site_url" value="<?= htmlspecialchars($_POST['site_url']??$guessed_url) ?>" required>
      <div style="font-size:12px;color:#475569;margin-top:5px;">Detected: <code><?= htmlspecialchars($guessed_url) ?></code></div>
    </div>

    <div class="st" style="margin-top:6px;"><i class="bi bi-person-fill-lock" style="color:#f87171;"></i>Admin Account</div>
    <div class="grid">
      <div class="fg"><label>Email</label><input type="email" name="admin_email" value="<?= htmlspecialchars($_POST['admin_email']??'admin@bittwize.com') ?>"></div>
      <div class="fg"><label>Password</label><input type="password" name="admin_pass" placeholder="Strong password (required)"></div>
    </div>
    <div class="al al-i" style="margin-bottom:16px;">
      <i class="bi bi-info-circle-fill"></i>
      Leave blank to use defaults: <strong>admin@bittwize.com / password</strong>
    </div>
    <button type="submit" class="btn btn-p"><i class="bi bi-rocket-takeoff-fill"></i>Install Bittwize</button>
  </form>
  <?php endif; ?>
<?php endif; ?>

  <div class="div"></div>
  <div style="font-size:12px;color:#1e293b;text-align:center;">Bittwize v1.0 &nbsp;·&nbsp; Delete install.php after setup</div>
</div>
</body>
</html>
