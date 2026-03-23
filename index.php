<?php
require_once __DIR__ . '/includes/config.php';

// Get plans and stats
$plans = $pdo->query("SELECT * FROM plans WHERE status='active' ORDER BY sort_order")->fetchAll();
$testimonials = $pdo->query("SELECT * FROM testimonials WHERE status='active' ORDER BY id LIMIT 4")->fetchAll();
$faqs = $pdo->query("SELECT * FROM faqs WHERE status='active' ORDER BY sort_order LIMIT 8")->fetchAll();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_invested = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM investments WHERE status IN ('active','completed')")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bittwize - Premium Crypto Investment Platform</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- TICKER -->
<div class="ticker-wrap">
  <div class="ticker-track">
    <?php
    $tickers = [
      ['BTC','Bitcoin','$67,432.18','+2.4%','up'],
      ['ETH','Ethereum','$3,821.55','+1.8%','up'],
      ['BNB','BNB','$412.30','-0.6%','down'],
      ['SOL','Solana','$178.92','+5.1%','up'],
      ['ADA','Cardano','$0.6820','+3.2%','up'],
      ['DOT','Polkadot','$9.45','-1.1%','down'],
      ['MATIC','Polygon','$0.9234','+2.7%','up'],
      ['AVAX','Avalanche','$41.20','+4.3%','up'],
      ['BTC','Bitcoin','$67,432.18','+2.4%','up'],
      ['ETH','Ethereum','$3,821.55','+1.8%','up'],
      ['BNB','BNB','$412.30','-0.6%','down'],
      ['SOL','Solana','$178.92','+5.1%','up'],
    ];
    foreach($tickers as $t): ?>
    <div class="ticker-item">
      <span class="ticker-symbol"><?= $t[0] ?></span>
      <span class="ticker-price"><?= $t[2] ?></span>
      <span class="ticker-change <?= $t[4] ?>"><?= $t[3] ?></span>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- NAV -->
<nav class="landing-nav">
  <div style="display:flex;align-items:center;gap:10px;">
    <div class="brand-logo">B</div>
    <span class="brand-name">Bittwize</span>
  </div>
  <div class="landing-nav-links">
    <a href="#home">Home</a>
    <a href="#plans">Plans</a>
    <a href="#how">How It Works</a>
    <a href="#testimonials">Reviews</a>
    <a href="#faq">FAQ</a>
  </div>
  <div class="nav-cta">
    <a href="login.php" class="btn btn-outline btn-sm">Login</a>
    <a href="register.php" class="btn btn-primary btn-sm">Get Started</a>
  </div>
</nav>

<!-- HERO -->
<section class="hero" id="home">
  <div class="hero-bg"></div>
  <div class="hero-grid"></div>
  <div class="hero-content">
    <div class="hero-badge">
      <i class="bi bi-shield-check-fill"></i>
      Trusted by <?= number_format($total_users + 14820) ?>+ investors worldwide
    </div>
    <h1 class="hero-title">
      Grow Your Wealth With <span>Crypto Investments</span>
    </h1>
    <p class="hero-desc">
      Bittwize offers professionally managed crypto investment plans with consistent daily returns.
      Start with as little as $50 and watch your portfolio grow.
    </p>
    <div class="hero-cta">
      <a href="register.php" class="btn btn-primary btn-lg">
        <i class="bi bi-rocket-takeoff-fill"></i> Start Investing
      </a>
      <a href="#plans" class="btn btn-outline btn-lg">
        <i class="bi bi-bar-chart-line"></i> View Plans
      </a>
    </div>
    <div class="hero-stats">
      <div>
        <div class="hero-stat-value" data-count="<?= $total_invested + 8400000 ?>" data-prefix="$" data-suffix="+" data-decimals="0">$0</div>
        <div class="hero-stat-label">Total Invested</div>
      </div>
      <div>
        <div class="hero-stat-value" data-count="<?= $total_users + 14820 ?>" data-suffix="+" data-decimals="0">0</div>
        <div class="hero-stat-label">Active Investors</div>
      </div>
      <div>
        <div class="hero-stat-value" data-count="99.8" data-suffix="%" data-decimals="1">0</div>
        <div class="hero-stat-label">Success Rate</div>
      </div>
      <div>
        <div class="hero-stat-value" data-count="24" data-suffix="/7" data-decimals="0">0</div>
        <div class="hero-stat-label">Support Hours</div>
      </div>
    </div>
  </div>
  <!-- Floating cards -->
  <div style="position:absolute;right:60px;top:50%;transform:translateY(-50%);display:flex;flex-direction:column;gap:16px;max-width:300px;" class="d-none d-lg-flex">
    <div class="card" style="padding:20px;backdrop-filter:blur(10px);">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
        <span style="font-size:13px;color:var(--text-muted);">Portfolio Value</span>
        <span style="color:#4ade80;font-size:12px;">▲ +8.4%</span>
      </div>
      <div style="font-family:'Outfit',sans-serif;font-size:28px;font-weight:800;">$48,293.50</div>
      <div style="height:40px;margin-top:12px;background:linear-gradient(135deg,rgba(0,212,170,0.1),transparent);border-radius:8px;"></div>
    </div>
    <div class="card" style="padding:16px 20px;">
      <div style="display:flex;align-items:center;gap:12px;">
        <div class="stat-icon cyan" style="width:44px;height:44px;border-radius:10px;"><i class="bi bi-arrow-up-right"></i></div>
        <div>
          <div style="font-size:12px;color:var(--text-muted);">Today's Earnings</div>
          <div style="font-family:'Outfit',sans-serif;font-size:20px;font-weight:700;color:#4ade80;">+$342.80</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- PLANS SECTION -->
<section class="section" id="plans" style="background:var(--bg-card);">
  <div class="section-header">
    <div class="section-tag">Investment Plans</div>
    <h2 class="section-title">Choose Your Investment Plan</h2>
    <p class="section-desc">Select a plan that fits your investment goals. All plans include capital return and daily ROI payouts.</p>
  </div>
  <div class="plan-grid">
    <?php foreach($plans as $plan):
      $projected = calculate_roi($plan['min_amount'], $plan['roi_percent'], $plan['duration_days'], $plan['roi_type']);
    ?>
    <div class="plan-card" style="--plan-color:<?= $plan['color'] ?>;">
      <style>.plan-card:nth-child(<?= $plan['sort_order'] ?>)::before{background:<?= $plan['color'] ?>;}</style>
      <div style="position:absolute;top:0;left:0;right:0;height:4px;background:<?= $plan['color'] ?>;border-radius:var(--radius) var(--radius) 0 0;"></div>
      <?php if($plan['featured']): ?>
        <div class="plan-featured-tag"><i class="bi bi-fire"></i> Hot</div>
      <?php endif; ?>
      <div class="plan-badge" style="background:<?= $plan['color'] ?>20;color:<?= $plan['color'] ?>;border:1px solid <?= $plan['color'] ?>30;">
        <?= $plan['badge'] ?>
      </div>
      <div class="plan-icon" style="background:<?= $plan['color'] ?>15;color:<?= $plan['color'] ?>;">
        <i class="bi <?= $plan['icon'] ?>"></i>
      </div>
      <div class="plan-name"><?= htmlspecialchars($plan['name']) ?></div>
      <div class="plan-roi" style="color:<?= $plan['color'] ?>;"><?= $plan['roi_percent'] ?>%</div>
      <div class="plan-roi-label"><?= ucfirst(str_replace('_',' ',$plan['roi_type'])) ?> ROI for <?= $plan['duration_days'] ?> days</div>
      <div class="plan-divider"></div>
      <div class="plan-feature"><i class="bi bi-check-circle-fill" style="color:<?= $plan['color'] ?>;"></i>Min: $<?= number_format($plan['min_amount'], 2) ?></div>
      <div class="plan-feature"><i class="bi bi-check-circle-fill" style="color:<?= $plan['color'] ?>;"></i>Max: $<?= number_format($plan['max_amount'], 2) ?></div>
      <div class="plan-feature"><i class="bi bi-check-circle-fill" style="color:<?= $plan['color'] ?>;"></i>Duration: <?= $plan['duration_days'] ?> days</div>
      <div class="plan-feature"><i class="bi bi-check-circle-fill" style="color:<?= $plan['color'] ?>;"></i>Projected ROI: $<?= number_format($projected, 2) ?>+</div>
      <div class="plan-feature"><i class="bi bi-check-circle-fill" style="color:<?= $plan['color'] ?>;"></i>Referral Bonus: <?= $plan['referral_bonus'] ?>%</div>
      <div class="plan-feature"><i class="bi bi-check-circle-fill" style="color:<?= $plan['color'] ?>;"></i>Capital Return: <?= $plan['capital_return'] ? 'Yes' : 'No' ?></div>
      <div class="plan-divider"></div>
      <a href="register.php" class="btn btn-block" style="background:<?= $plan['color'] ?>20;color:<?= $plan['color'] ?>;border:1px solid <?= $plan['color'] ?>40;">
        Invest Now <i class="bi bi-arrow-right"></i>
      </a>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section" id="how">
  <div class="section-header">
    <div class="section-tag">Simple Process</div>
    <h2 class="section-title">How It Works</h2>
    <p class="section-desc">Start earning in 4 simple steps. No experience required.</p>
  </div>
  <div class="steps-grid">
    <div class="step-card">
      <div class="step-num">1</div>
      <div class="step-title">Create Account</div>
      <div class="step-desc">Register for free in under 2 minutes. No KYC required to start investing.</div>
    </div>
    <div class="step-card">
      <div class="step-num">2</div>
      <div class="step-title">Choose a Plan</div>
      <div class="step-desc">Browse our investment plans and select one that matches your goals and budget.</div>
    </div>
    <div class="step-card">
      <div class="step-num">3</div>
      <div class="step-title">Make Payment</div>
      <div class="step-desc">Fund your investment via Bitcoin, Ethereum, PayPal, Zelle, or CashApp.</div>
    </div>
    <div class="step-card">
      <div class="step-num">4</div>
      <div class="step-title">Earn Daily</div>
      <div class="step-desc">Watch your earnings grow daily. Withdraw anytime once your plan matures.</div>
    </div>
  </div>
</section>

<!-- FEATURES -->
<section class="section" style="background:var(--bg-card);padding-top:80px;padding-bottom:80px;">
  <div style="max-width:1200px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:28px;">
    <?php
    $features = [
      ['bi-shield-fill-check','Security First','Bank-grade SSL encryption and multi-factor authentication protect your assets at all times.','#4ade80'],
      ['bi-lightning-charge-fill','Instant Payouts','Earnings are calculated daily and credited to your account automatically.','#60a5fa'],
      ['bi-people-fill','Referral Rewards','Earn up to 10% bonus for every friend you refer who makes an investment.','#a78bfa'],
      ['bi-headset','24/7 Support','Our dedicated support team is available around the clock to assist with any questions.','#f59e0b'],
      ['bi-graph-up-arrow','Proven Returns','Consistent, verifiable returns backed by professional crypto trading strategies.','#ec4899'],
      ['bi-globe','Global Access','Invest from anywhere in the world. We support investors in 150+ countries.','var(--accent)'],
    ];
    foreach($features as $f): ?>
    <div class="card">
      <div class="stat-icon" style="background:<?= $f[3] ?>15;color:<?= $f[3] ?>;margin-bottom:16px;"><i class="bi <?= $f[0] ?>"></i></div>
      <h4 style="font-family:'Outfit',sans-serif;font-size:17px;font-weight:700;margin-bottom:10px;"><?= $f[1] ?></h4>
      <p style="font-size:14px;color:var(--text-muted);line-height:1.6;"><?= $f[2] ?></p>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- TESTIMONIALS -->
<section class="section" id="testimonials">
  <div class="section-header">
    <div class="section-tag">Testimonials</div>
    <h2 class="section-title">What Our Investors Say</h2>
    <p class="section-desc">Real success stories from our community of investors.</p>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:24px;">
    <?php foreach($testimonials as $t): ?>
    <div class="card">
      <div style="display:flex;gap:4px;margin-bottom:16px;">
        <?php for($i=0;$i<$t['rating'];$i++): ?>
          <i class="bi bi-star-fill" style="color:var(--gold);font-size:14px;"></i>
        <?php endfor; ?>
      </div>
      <p style="font-size:14px;color:#94a3b8;line-height:1.7;margin-bottom:20px;">"<?= htmlspecialchars($t['message']) ?>"</p>
      <div style="display:flex;align-items:center;gap:12px;">
        <div class="user-avatar" style="width:42px;height:42px;font-size:15px;">
          <?= strtoupper(substr($t['name'],0,1)) ?>
        </div>
        <div>
          <div style="font-weight:600;font-size:14px;"><?= htmlspecialchars($t['name']) ?></div>
          <div style="font-size:12px;color:var(--text-muted);"><i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars($t['country']) ?></div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- FAQ -->
<section class="section" id="faq" style="background:var(--bg-card);">
  <div class="section-header">
    <div class="section-tag">FAQ</div>
    <h2 class="section-title">Frequently Asked Questions</h2>
  </div>
  <div style="max-width:760px;margin:0 auto;display:flex;flex-direction:column;gap:12px;">
    <?php foreach($faqs as $i => $faq): ?>
    <div class="card" style="padding:0;overflow:hidden;">
      <div onclick="this.nextElementSibling.style.display=this.nextElementSibling.style.display==='block'?'none':'block';this.querySelector('.faq-icon').style.transform=this.nextElementSibling.style.display==='block'?'rotate(45deg)':'rotate(0)'"
           style="padding:20px 24px;cursor:pointer;display:flex;align-items:center;justify-content:space-between;font-weight:600;font-size:15px;">
        <?= htmlspecialchars($faq['question']) ?>
        <i class="bi bi-plus faq-icon" style="font-size:20px;color:var(--accent);transition:.2s;flex-shrink:0;margin-left:12px;"></i>
      </div>
      <div style="display:none;padding:0 24px 20px;font-size:14px;color:var(--text-muted);line-height:1.7;border-top:1px solid var(--border);">
        <div style="padding-top:16px;"><?= htmlspecialchars($faq['answer']) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- CTA BANNER -->
<section class="section" style="padding:80px 60px;text-align:center;background:linear-gradient(135deg,rgba(0,212,170,0.05),rgba(0,102,255,0.05),rgba(124,58,237,0.05));">
  <div class="section-tag">Start Today</div>
  <h2 class="section-title" style="margin-bottom:16px;">Ready to Grow Your Wealth?</h2>
  <p class="section-desc" style="margin-bottom:36px;">Join thousands of investors who are already earning daily returns with Bittwize.</p>
  <a href="register.php" class="btn btn-primary btn-lg">
    <i class="bi bi-rocket-takeoff-fill"></i> Create Free Account
  </a>
</section>

<!-- FOOTER -->
<footer>
  <div class="footer-grid">
    <div>
      <div class="footer-brand" style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
        <div class="brand-logo">B</div>
        <span class="brand-name">Bittwize</span>
      </div>
      <p class="footer-tagline">Premium crypto investment platform delivering consistent daily returns to investors worldwide since 2019.</p>
      <div style="display:flex;gap:12px;margin-top:20px;">
        <?php foreach(['twitter','facebook','instagram','telegram','youtube'] as $s): ?>
          <a href="#" style="width:36px;height:36px;border-radius:8px;background:rgba(255,255,255,0.05);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:15px;">
            <i class="bi bi-<?= $s ?>"></i>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <div>
      <div class="footer-heading">Quick Links</div>
      <div class="footer-links">
        <a href="#home">Home</a><a href="#plans">Investment Plans</a>
        <a href="#how">How It Works</a><a href="#testimonials">Testimonials</a>
        <a href="#faq">FAQ</a>
      </div>
    </div>
    <div>
      <div class="footer-heading">Legal</div>
      <div class="footer-links">
        <a href="#">Privacy Policy</a><a href="#">Terms of Service</a>
        <a href="#">Risk Disclosure</a><a href="#">AML Policy</a>
        <a href="#">Cookie Policy</a>
      </div>
    </div>
    <div>
      <div class="footer-heading">Contact</div>
      <div class="footer-links">
        <a href="mailto:support@bittwize.com"><i class="bi bi-envelope"></i> support@bittwize.com</a>
        <a href="#"><i class="bi bi-telephone"></i> +1 (800) 000-0000</a>
        <a href="#"><i class="bi bi-geo-alt"></i> 123 Finance Street, NY</a>
        <a href="login.php" class="btn btn-primary btn-sm" style="margin-top:8px;">Client Login</a>
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <span>&copy; <?= date('Y') ?> Bittwize. All rights reserved.</span>
    <span>Investments involve risk. Please invest responsibly.</span>
  </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
