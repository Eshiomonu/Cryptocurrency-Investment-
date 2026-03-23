<?php
require_once __DIR__ . '/includes/config.php';
if (is_logged_in()) redirect(SITE_URL . '/user/dashboard.php');

$error = $success = '';
$ref_code = $_GET['ref'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname  = sanitize($_POST['fullname'] ?? '');
    $username  = sanitize($_POST['username'] ?? '');
    $email     = strtolower(trim($_POST['email'] ?? ''));
    $phone     = sanitize($_POST['phone'] ?? '');
    $country   = sanitize($_POST['country'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $ref       = sanitize($_POST['referral_code'] ?? '');

    if (!$fullname || !$username || !$email || !$password) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check duplicate
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email=? OR username=?");
        $stmt->execute([$email, $username]);
        if ($stmt->fetch()) {
            $error = 'Email or username already taken.';
        } else {
            $referred_by = null;
            if ($ref) {
                $stmt2 = $pdo->prepare("SELECT id FROM users WHERE referral_code=?");
                $stmt2->execute([$ref]);
                $referrer = $stmt2->fetch();
                if ($referrer) $referred_by = $referrer['id'];
            }
            $hash    = password_hash($password, PASSWORD_DEFAULT);
            $my_code = generate_referral_code();
            $ip      = $_SERVER['REMOTE_ADDR'] ?? '';

            $stmt = $pdo->prepare("INSERT INTO users (fullname, username, email, phone, country, password, referral_code, referred_by, ip_address) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$fullname, $username, $email, $phone, $country, $hash, $my_code, $referred_by, $ip]);
            $new_id = $pdo->lastInsertId();

            // Notify user
            add_notification($new_id, 'Welcome to Bittwize!', 'Your account has been created. Browse our investment plans to get started.', 'success');
            log_activity('register', "New user: $username", $new_id);

            set_flash('success', 'Account created successfully! You can now log in.');
            redirect(SITE_URL . '/login.php');
        }
    }
}

$countries = ["Afghanistan","Albania","Algeria","Andorra","Angola","Antigua and Barbuda","Argentina","Armenia","Australia","Austria","Azerbaijan","Bahamas","Bahrain","Bangladesh","Barbados","Belarus","Belgium","Belize","Benin","Bhutan","Bolivia","Bosnia and Herzegovina","Botswana","Brazil","Brunei","Bulgaria","Burkina Faso","Burundi","Cabo Verde","Cambodia","Cameroon","Canada","Central African Republic","Chad","Chile","China","Colombia","Comoros","Congo","Costa Rica","Croatia","Cuba","Cyprus","Czech Republic","Denmark","Djibouti","Dominica","Dominican Republic","Ecuador","Egypt","El Salvador","Equatorial Guinea","Eritrea","Estonia","Ethiopia","Fiji","Finland","France","Gabon","Gambia","Georgia","Germany","Ghana","Greece","Grenada","Guatemala","Guinea","Guinea-Bissau","Guyana","Haiti","Honduras","Hungary","Iceland","India","Indonesia","Iran","Iraq","Ireland","Israel","Italy","Jamaica","Japan","Jordan","Kazakhstan","Kenya","Kiribati","Kuwait","Kyrgyzstan","Laos","Latvia","Lebanon","Lesotho","Liberia","Libya","Liechtenstein","Lithuania","Luxembourg","Madagascar","Malawi","Malaysia","Maldives","Mali","Malta","Marshall Islands","Mauritania","Mauritius","Mexico","Micronesia","Moldova","Monaco","Mongolia","Montenegro","Morocco","Mozambique","Myanmar","Namibia","Nauru","Nepal","Netherlands","New Zealand","Nicaragua","Niger","Nigeria","North Korea","North Macedonia","Norway","Oman","Pakistan","Palau","Panama","Papua New Guinea","Paraguay","Peru","Philippines","Poland","Portugal","Qatar","Romania","Russia","Rwanda","Saint Kitts and Nevis","Saint Lucia","Saint Vincent and the Grenadines","Samoa","San Marino","Sao Tome and Principe","Saudi Arabia","Senegal","Serbia","Seychelles","Sierra Leone","Singapore","Slovakia","Slovenia","Solomon Islands","Somalia","South Africa","South Korea","South Sudan","Spain","Sri Lanka","Sudan","Suriname","Sweden","Switzerland","Syria","Taiwan","Tajikistan","Tanzania","Thailand","Timor-Leste","Togo","Tonga","Trinidad and Tobago","Tunisia","Turkey","Turkmenistan","Tuvalu","Uganda","Ukraine","United Arab Emirates","United Kingdom","United States","Uruguay","Uzbekistan","Vanuatu","Venezuela","Vietnam","Yemen","Zambia","Zimbabwe"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - Bittwize</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card" style="max-width:560px;">
    <div class="auth-brand">
      <a href="index.php" style="display:inline-flex;align-items:center;gap:10px;text-decoration:none;justify-content:center;">
        <div class="brand-logo">B</div>
        <span class="brand-name" style="font-size:24px;">Bittwize</span>
      </a>
      <h2 class="auth-title" style="margin-top:20px;">Create Your Account</h2>
      <p class="auth-desc">Join thousands of investors earning daily returns</p>
    </div>

    <?php if($error): ?>
      <div class="alert alert-error auto-close"><i class="bi bi-x-circle-fill"></i><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" data-submit-btn="submit-btn">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-group">
          <label>Full Name *</label>
          <div class="input-group">
            <i class="bi bi-person input-group-icon"></i>
            <input type="text" name="fullname" class="form-control" placeholder="John Doe" required value="<?= htmlspecialchars($_POST['fullname']??'') ?>">
          </div>
        </div>
        <div class="form-group">
          <label>Username *</label>
          <div class="input-group">
            <i class="bi bi-at input-group-icon"></i>
            <input type="text" name="username" class="form-control" placeholder="johndoe" required value="<?= htmlspecialchars($_POST['username']??'') ?>">
          </div>
        </div>
      </div>
      <div class="form-group">
        <label>Email Address *</label>
        <div class="input-group">
          <i class="bi bi-envelope input-group-icon"></i>
          <input type="email" name="email" class="form-control" placeholder="john@example.com" required value="<?= htmlspecialchars($_POST['email']??'') ?>">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-group">
          <label>Phone Number</label>
          <div class="input-group">
            <i class="bi bi-telephone input-group-icon"></i>
            <input type="tel" name="phone" class="form-control" placeholder="+1 234 567 890" value="<?= htmlspecialchars($_POST['phone']??'') ?>">
          </div>
        </div>
        <div class="form-group">
          <label>Country</label>
          <select name="country" class="form-control">
            <option value="">Select Country</option>
            <?php foreach($countries as $c): ?>
              <option value="<?= $c ?>" <?= (($_POST['country']??'')===$c)?'selected':'' ?>><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-group">
          <label>Password *</label>
          <div class="input-group">
            <i class="bi bi-lock input-group-icon"></i>
            <input type="password" id="pwd" name="password" class="form-control" placeholder="Min 8 characters" required>
            <span class="input-group-append" onclick="togglePwd('pwd')"><i class="bi bi-eye" id="eye-pwd"></i></span>
          </div>
        </div>
        <div class="form-group">
          <label>Confirm Password *</label>
          <div class="input-group">
            <i class="bi bi-lock-fill input-group-icon"></i>
            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
          </div>
        </div>
      </div>
      <div class="form-group">
        <label>Referral Code (Optional)</label>
        <div class="input-group">
          <i class="bi bi-gift input-group-icon"></i>
          <input type="text" name="referral_code" class="form-control" placeholder="Enter referral code" value="<?= htmlspecialchars($ref_code ?: ($_POST['referral_code']??'')) ?>">
        </div>
      </div>
      <div class="form-group" style="display:flex;align-items:flex-start;gap:10px;">
        <input type="checkbox" id="terms" required style="margin-top:3px;width:16px;height:16px;accent-color:var(--accent);">
        <label for="terms" style="text-transform:none;letter-spacing:0;font-size:13px;color:var(--text-muted);margin:0;">
          I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
        </label>
      </div>
      <button type="submit" id="submit-btn" class="btn btn-primary btn-block btn-lg">
        <i class="bi bi-person-plus-fill"></i> Create Account
      </button>
    </form>
    <div class="auth-footer">Already have an account? <a href="login.php">Sign In</a></div>
  </div>
</div>
<script src="assets/js/main.js"></script>
<script>
function togglePwd(id) {
  const f = document.getElementById(id);
  f.type = f.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
