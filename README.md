# Bittwize — Crypto Investment Platform
### Vanilla PHP + MySQL | Final Year Project

---

## 📋 TABLE OF CONTENTS

1. [Project Overview](#overview)
2. [Features](#features)
3. [Folder Structure](#structure)
4. [Installation Guide](#installation)
5. [Admin Credentials](#credentials)
6. [Page Reference](#pages)
7. [ROI Cron Job](#cron)
8. [Customization Guide](#customization)
9. [Database Schema Summary](#database)
10. [Security Notes](#security)

---

## 1. Project Overview <a name="overview"></a>

**Bittwize** is a full-featured crypto investment web application built entirely with:
- **Backend:** Vanilla PHP 7.4+ (no frameworks)
- **Database:** MySQL 5.7+ / MariaDB 10+
- **Frontend:** Vanilla HTML/CSS/JS (dark luxury theme)
- **Icons:** Bootstrap Icons CDN
- **Fonts:** Google Fonts (Syne + DM Sans)

The platform allows users to register, select investment plans, submit payments via multiple crypto/fiat methods, and track their ROI. Administrators have full control over all users, investments, withdrawals, plans, fees, and settings.

---

## 2. Features <a name="features"></a>

### 👤 USER FEATURES
| Feature | Description |
|---|---|
| Registration | With optional referral code support |
| Login / Logout | Session-based authentication |
| Dashboard | Balance, stats, active investments, notifications |
| Investment Plans | Browse all available plans with ROI calculator |
| Invest Flow | Select plan → choose payment method → upload proof |
| My Investments | Full list with status tracking and progress bar |
| Deposit Page | View payment addresses for all methods |
| Withdraw | Request withdrawals with fee preview |
| Transactions | Full history filtered by type |
| Referrals | Referral link, code, and earnings tracking |
| Messages | Support ticket system with admin replies |
| Notifications | Real-time notification inbox |
| Profile | Edit info, upload avatar, change password |
| Settings | Notification preferences, security info |

### 🛡️ ADMIN FEATURES
| Feature | Description |
|---|---|
| Dashboard | Full stats + pending queues |
| Investment Management | Approve, reject, activate, progress, complete, suspend investments |
| Status Control | 7 statuses: pending, active, in_progress, completed, cancelled, suspended, rejected |
| Plan CRUD | Create/edit/delete investment plans with all fees |
| Fee Management | ROI %, referral bonus %, commission rate, withdrawal fee, early exit fee |
| User CRUD | Add, edit, activate, suspend, ban, delete users |
| Balance Adjustment | Credit/debit user balances manually with reason |
| Withdrawal Management | Process, complete, fail, suspend withdrawals |
| Refund Handling | Auto-refund on failed withdrawal |
| Messages | Support inbox with per-thread conversation view |
| Reports | Monthly charts, plan distribution, top investors |
| Settings | All site settings, payment wallets, fees |
| Wallet Addresses | CRUD for all 5 payment methods |
| Activity Log | Full audit trail of all actions |

### 💳 PAYMENT METHODS
- Bitcoin (BTC)
- Ethereum (ETH)
- PayPal
- Zelle
- CashApp

---

## 3. Folder Structure <a name="structure"></a>

```
bittwize/
├── index.php               # Public landing page
├── login.php               # User login
├── register.php            # User registration
├── logout.php              # Logout (user + admin)
├── forgot-password.php     # Password reset
├── bittwize.sql            # Full database dump
│
├── includes/
│   └── config.php          # DB connection + all helper functions
│
├── user/
│   ├── layout_top.php      # User dashboard header/sidebar
│   ├── layout_bottom.php   # User dashboard footer
│   ├── dashboard.php       # User home
│   ├── plans.php           # Browse + invest in plans
│   ├── investments.php     # My investments list
│   ├── deposit.php         # Fund account info
│   ├── withdraw.php        # Withdrawal request
│   ├── transactions.php    # Transaction history
│   ├── referrals.php       # Referral program
│   ├── messages.php        # Support messages
│   ├── notifications.php   # Notification inbox
│   ├── profile.php         # Edit profile + change password
│   └── settings.php        # Account settings
│
├── admin/
│   ├── layout_top.php      # Admin sidebar/topbar
│   ├── layout_bottom.php   # Admin footer
│   ├── login.php           # Admin login
│   ├── dashboard.php       # Admin home
│   ├── investments.php     # Manage investments (full status control)
│   ├── plans.php           # Plan CRUD + fee management
│   ├── users.php           # User CRUD + balance adjustment
│   ├── withdrawals.php     # Withdrawal processing
│   ├── transactions.php    # All transactions
│   ├── messages.php        # Support inbox
│   ├── reports.php         # Analytics + charts
│   ├── settings.php        # Platform settings
│   ├── wallets.php         # Payment wallet CRUD
│   └── profile.php         # Admin profile
│
├── assets/
│   ├── css/style.css       # Full stylesheet
│   └── js/main.js          # JavaScript utilities
│
├── cron/
│   └── daily_roi.php       # Daily ROI payout script
│
├── logs/                   # Log files (auto-created by cron)
└── uploads/
    └── proofs/             # Payment proof uploads
```

---

## 4. Installation Guide <a name="installation"></a>

### Requirements
- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10+
- Apache/Nginx with mod_rewrite
- PHP extensions: PDO, PDO_MySQL, fileinfo, GD

### Step-by-Step Setup

**Step 1: Copy Files**
```bash
# Copy the bittwize folder to your web root
cp -r bittwize/ /var/www/html/
# Or for XAMPP/WAMP
cp -r bittwize/ C:/xampp/htdocs/
```

**Step 2: Create Database**
```sql
-- In phpMyAdmin or MySQL CLI:
CREATE DATABASE bittwize_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**Step 3: Import SQL**
```bash
mysql -u root -p bittwize_db < bittwize.sql
# Or use phpMyAdmin: Import → select bittwize.sql
```

**Step 4: Configure Database**
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');    // Your DB host
define('DB_USER', 'root');         // Your DB username
define('DB_PASS', '');             // Your DB password
define('DB_NAME', 'bittwize_db');  // Database name

define('SITE_URL', 'http://localhost/bittwize');  // ← CHANGE THIS
```

**Step 5: Set Permissions**
```bash
chmod 755 uploads/
chmod 755 uploads/proofs/
chmod 755 logs/
# On Linux:
chown -R www-data:www-data uploads/ logs/
```

**Step 6: Create logs directory**
```bash
mkdir -p bittwize/logs
```

**Step 7: Visit your site**
```
http://localhost/bittwize/          ← Public homepage
http://localhost/bittwize/login.php ← User login
http://localhost/bittwize/admin/login.php ← Admin panel
```

---

## 5. Admin Credentials <a name="credentials"></a>

```
URL:      http://localhost/bittwize/admin/login.php
Email:    admin@bittwize.com
Password: password
```

> ⚠️ **IMPORTANT:** Change the admin password immediately after first login!
> Go to Admin Panel → Profile → Change Password

---

## 6. Page Reference <a name="pages"></a>

### Public Pages
| URL | Description |
|---|---|
| `/` | Landing page with plans, testimonials, FAQ |
| `/login.php` | User login |
| `/register.php` | User registration |
| `/forgot-password.php` | Password reset |

### User Dashboard (`/user/`)
| URL | Description |
|---|---|
| `/user/dashboard.php` | Main dashboard |
| `/user/plans.php` | Browse & invest in plans |
| `/user/investments.php` | View all investments |
| `/user/deposit.php` | Deposit info |
| `/user/withdraw.php` | Withdrawal requests |
| `/user/transactions.php` | Transaction history |
| `/user/referrals.php` | Referral program |
| `/user/messages.php` | Support messages |
| `/user/notifications.php` | Notifications |
| `/user/profile.php` | Edit profile |
| `/user/settings.php` | Settings |

### Admin Panel (`/admin/`)
| URL | Description |
|---|---|
| `/admin/login.php` | Admin login |
| `/admin/dashboard.php` | Admin overview |
| `/admin/investments.php` | Manage investments |
| `/admin/plans.php` | Plan CRUD |
| `/admin/users.php` | User management |
| `/admin/withdrawals.php` | Process withdrawals |
| `/admin/transactions.php` | All transactions |
| `/admin/messages.php` | Support messages |
| `/admin/reports.php` | Analytics |
| `/admin/settings.php` | Platform settings |
| `/admin/wallets.php` | Payment wallets |

---

## 7. ROI Cron Job <a name="cron"></a>

The daily ROI script credits returns to all active investments automatically.

**Setup cron job (Linux):**
```bash
crontab -e

# Add this line to run at midnight every day:
0 0 * * * php /var/www/html/bittwize/cron/daily_roi.php >> /var/www/html/bittwize/logs/roi_cron.log 2>&1
```

**Manual test run:**
```bash
php /path/to/bittwize/cron/daily_roi.php
```

**What the cron does:**
1. Finds all `active` / `in_progress` investments
2. Calculates daily ROI based on plan type (daily/weekly/monthly/total)
3. Credits ROI to user balance
4. Creates ROI transaction record
5. Sends notification to user
6. Checks for expired investments → marks as `completed`
7. Returns capital + total ROI on completion (if capital_return = yes)
8. Logs all activity to `logs/roi_cron.log`

---

## 8. Customization Guide <a name="customization"></a>

### Change Site Name & Logo
Edit `includes/config.php`:
```php
// Site name is controlled from Admin Panel → Settings
// Or directly in database: UPDATE settings SET site_name='YourName'
```

### Change Color Theme
Edit `assets/css/style.css` — update CSS variables at top:
```css
:root {
  --accent:  #00d4aa;   /* Primary green */
  --accent2: #0066ff;   /* Blue */
  --accent3: #7c3aed;   /* Purple */
  --gold:    #f59e0b;   /* Gold/warning */
}
```

### Add a New Investment Plan
1. Go to Admin Panel → Manage Plans → Create New Plan
2. Or insert directly into `plans` table

### Add a New Payment Method
1. Go to Admin Panel → Wallet Addresses → Add New
2. Add the icon/color in `assets/js/main.js` `pay-method` section

### Email Notifications
Configure SMTP in Admin Panel → Settings → SMTP fields.
(You'll need to implement PHP Mailer in `includes/config.php` using the SMTP settings.)

---

## 9. Database Schema Summary <a name="database"></a>

| Table | Description |
|---|---|
| `settings` | Platform configuration (fees, wallets, SMTP, etc.) |
| `admins` | Admin accounts with roles |
| `users` | User accounts with balances |
| `plans` | Investment plans with all fee structures |
| `investments` | User investment records with status |
| `transactions` | Full financial transaction log |
| `withdrawals` | Withdrawal requests and status |
| `messages` | Support ticket threads |
| `notifications` | In-app notifications per user |
| `testimonials` | Public testimonials on landing page |
| `faqs` | FAQ items |
| `activity_log` | Audit trail for all user/admin actions |
| `wallet_addresses` | Payment method addresses |

---

## 10. Security Notes <a name="security"></a>

### Already Implemented
- ✅ PDO prepared statements (SQL injection prevention)
- ✅ `password_hash()` / `password_verify()` for all passwords
- ✅ `htmlspecialchars()` for all output (XSS prevention)
- ✅ Session-based authentication with role separation
- ✅ File upload validation (type + size)
- ✅ Input sanitization on all POST fields
- ✅ Activity logging for all admin actions

### Recommended for Production
- 🔒 Enable HTTPS/SSL (required for financial apps)
- 🔒 Move `includes/config.php` outside web root
- 🔒 Add CSRF tokens to all forms
- 🔒 Implement rate limiting on login pages
- 🔒 Add 2FA for admin login
- 🔒 Set proper file permissions (uploads: 755, PHP: 644)
- 🔒 Disable PHP error display (`display_errors = Off`)
- 🔒 Add `.htaccess` to protect sensitive directories
- 🔒 Implement email verification for new registrations
- 🔒 Add Google reCAPTCHA to login/register forms

---

## Support

For questions about this project, check the code comments throughout the files. Each PHP file is well-documented with section headers and inline comments.

---

*Built with ❤️ for academic purposes | Bittwize © 2024*
