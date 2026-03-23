-- ============================================================
-- BITTWIZE CRYPTO INVESTMENT PLATFORM - Database Schema v2.0
-- 
-- HOW TO IMPORT IN phpMyAdmin:
-- 1. Go to http://localhost/phpmyadmin
-- 2. Click "New" (left sidebar)
-- 3. Database name: bittwize_db
-- 4. Collation: utf8mb4_unicode_ci -> Click Create
-- 5. Click bittwize_db -> Import tab -> Choose file -> Go
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

DROP TABLE IF EXISTS `wallet_addresses`;
DROP TABLE IF EXISTS `activity_log`;
DROP TABLE IF EXISTS `faqs`;
DROP TABLE IF EXISTS `testimonials`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `withdrawals`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `investments`;
DROP TABLE IF EXISTS `plans`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `settings`;

CREATE TABLE `settings` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `site_name` VARCHAR(100) DEFAULT 'Bittwize',
  `site_email` VARCHAR(150) DEFAULT 'support@bittwize.com',
  `site_phone` VARCHAR(50) DEFAULT '+1 (800) 000-0000',
  `site_address` TEXT,
  `currency` VARCHAR(10) DEFAULT 'USD',
  `currency_symbol` VARCHAR(5) DEFAULT '$',
  `referral_bonus` DECIMAL(10,2) DEFAULT 5.00,
  `withdrawal_fee` DECIMAL(10,2) DEFAULT 2.00,
  `min_deposit` DECIMAL(15,2) DEFAULT 50.00,
  `max_deposit` DECIMAL(15,2) DEFAULT 1000000.00,
  `maintenance_mode` TINYINT(1) DEFAULT 0,
  `logo` VARCHAR(255) DEFAULT '',
  `favicon` VARCHAR(255) DEFAULT '',
  `smtp_host` VARCHAR(150) DEFAULT '',
  `smtp_port` INT DEFAULT 587,
  `smtp_user` VARCHAR(150) DEFAULT '',
  `smtp_pass` VARCHAR(255) DEFAULT '',
  `smtp_from` VARCHAR(150) DEFAULT '',
  `btc_address` VARCHAR(255) DEFAULT '1A1zP1eP5QGefi2DMPTfTL5SLmv7Divf6',
  `eth_address` VARCHAR(255) DEFAULT '0x742d35Cc6634C0532925a3b8D4C9B9F7eE4E6F9',
  `paypal_email` VARCHAR(150) DEFAULT 'payments@bittwize.com',
  `zelle_info` VARCHAR(255) DEFAULT 'payments@bittwize.com',
  `cashapp_tag` VARCHAR(100) DEFAULT '$BittwizePay',
  `card_balance_label` VARCHAR(100) DEFAULT 'Available Balance',
  `card_withdraw_label` VARCHAR(100) DEFAULT 'Withdrawable Balance',
  `card_invested_label` VARCHAR(100) DEFAULT 'Active Investments',
  `card_earnings_label` VARCHAR(100) DEFAULT 'Total Earnings',
  `card_withdrawn_label` VARCHAR(100) DEFAULT 'Total Withdrawn',
  `card_bonus_label` VARCHAR(100) DEFAULT 'Bonus Balance',
  `card_pending_label` VARCHAR(100) DEFAULT 'Pending Plans',
  `card_commission_label` VARCHAR(100) DEFAULT 'ROI Collected',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`id`,`site_name`,`site_address`) VALUES (1,'Bittwize','123 Finance Street, NY');

CREATE TABLE `admins` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('super_admin','admin') DEFAULT 'admin',
  `avatar` VARCHAR(255) DEFAULT '',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admins` (`id`,`name`,`email`,`password`,`role`) VALUES
(1,'Super Admin','admin@bittwize.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','super_admin');

CREATE TABLE `users` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `fullname` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) DEFAULT '',
  `password` VARCHAR(255) NOT NULL,
  `avatar` VARCHAR(255) DEFAULT '',
  `country` VARCHAR(100) DEFAULT '',
  `address` TEXT,
  `referral_code` VARCHAR(20) DEFAULT NULL,
  `referred_by` INT DEFAULT NULL,
  `balance` DECIMAL(15,2) DEFAULT 0.00,
  `bonus_balance` DECIMAL(15,2) DEFAULT 0.00,
  `total_invested` DECIMAL(15,2) DEFAULT 0.00,
  `total_earnings` DECIMAL(15,2) DEFAULT 0.00,
  `total_withdrawn` DECIMAL(15,2) DEFAULT 0.00,
  `status` ENUM('active','suspended','banned','pending') DEFAULT 'active',
  `email_verified` TINYINT(1) DEFAULT 1,
  `kyc_status` ENUM('unverified','pending','verified','rejected') DEFAULT 'unverified',
  `kyc_doc` VARCHAR(255) DEFAULT '',
  `last_login` DATETIME DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_user_username` (`username`),
  UNIQUE KEY `uq_user_email` (`email`),
  UNIQUE KEY `uq_user_refcode` (`referral_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `plans` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `min_amount` DECIMAL(15,2) NOT NULL DEFAULT 100.00,
  `max_amount` DECIMAL(15,2) NOT NULL DEFAULT 10000.00,
  `roi_percent` DECIMAL(10,4) NOT NULL DEFAULT 5.00,
  `roi_type` ENUM('hourly','daily','weekly','monthly','total') DEFAULT 'daily',
  `duration_days` INT NOT NULL DEFAULT 30,
  `capital_return` TINYINT(1) DEFAULT 1,
  `referral_bonus` DECIMAL(10,2) DEFAULT 0.00,
  `commission_rate` DECIMAL(10,4) DEFAULT 0.00,
  `withdrawal_fee` DECIMAL(10,4) DEFAULT 0.00,
  `early_exit_fee` DECIMAL(10,4) DEFAULT 5.00,
  `color` VARCHAR(20) DEFAULT '#6c63ff',
  `icon` VARCHAR(50) DEFAULT 'bi-gem',
  `badge` VARCHAR(50) DEFAULT 'Starter',
  `featured` TINYINT(1) DEFAULT 0,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `plans` (`id`,`name`,`description`,`min_amount`,`max_amount`,`roi_percent`,`roi_type`,`duration_days`,`capital_return`,`referral_bonus`,`commission_rate`,`color`,`icon`,`badge`,`featured`,`status`,`sort_order`) VALUES
(1,'Starter Pack','Perfect for beginners entering crypto investment. Low risk, steady returns.',50.00,999.00,2.50,'daily',15,1,2.00,1.50,'#4ade80','bi-rocket-takeoff','Beginner',0,'active',1),
(2,'Growth Plan','Balanced investment with moderate returns. Ideal for growing your portfolio.',1000.00,4999.00,5.00,'daily',21,1,3.00,2.00,'#60a5fa','bi-graph-up-arrow','Popular',1,'active',2),
(3,'Professional','High-performance plan for serious investors seeking maximum ROI.',5000.00,19999.00,8.50,'daily',30,1,5.00,2.50,'#a78bfa','bi-shield-check','Pro',0,'active',3),
(4,'Elite Crypto','Premium plan with top-tier returns. For seasoned crypto investors.',20000.00,100000.00,15.00,'daily',60,1,8.00,3.00,'#f59e0b','bi-star-fill','Elite',0,'active',4),
(5,'VIP Diamond','Exclusive VIP package with highest yields and dedicated account manager.',100000.00,1000000.00,25.00,'daily',90,1,10.00,3.50,'#ec4899','bi-gem','VIP',0,'active',5);

CREATE TABLE `investments` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `plan_id` INT NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `roi_earned` DECIMAL(15,2) DEFAULT 0.00,
  `roi_percent` DECIMAL(10,4) NOT NULL,
  `roi_type` VARCHAR(20) NOT NULL,
  `duration_days` INT NOT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `status` ENUM('pending','active','in_progress','completed','cancelled','suspended','rejected') DEFAULT 'pending',
  `payment_method` ENUM('bitcoin','ethereum','paypal','zelle','cashapp') NOT NULL,
  `payment_proof` VARCHAR(255) DEFAULT '',
  `payment_address` VARCHAR(255) DEFAULT '',
  `txn_hash` VARCHAR(255) DEFAULT '',
  `admin_note` TEXT,
  `approved_by` INT DEFAULT NULL,
  `approved_at` DATETIME DEFAULT NULL,
  `last_roi_date` DATE DEFAULT NULL,
  `capital_returned` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_inv_user` (`user_id`),
  KEY `idx_inv_plan` (`plan_id`),
  KEY `idx_inv_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transactions` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `investment_id` INT DEFAULT NULL,
  `type` ENUM('deposit','withdrawal','roi','referral_bonus','commission','refund','adjustment','transfer') NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `fee` DECIMAL(15,2) DEFAULT 0.00,
  `net_amount` DECIMAL(15,2) NOT NULL,
  `description` TEXT,
  `reference` VARCHAR(100) DEFAULT NULL,
  `payment_method` VARCHAR(50) DEFAULT '',
  `payment_details` TEXT,
  `status` ENUM('pending','active','in_progress','completed','failed','cancelled','suspended','reversed') DEFAULT 'pending',
  `admin_note` TEXT,
  `processed_by` INT DEFAULT NULL,
  `processed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_txn_ref` (`reference`),
  KEY `idx_txn_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `withdrawals` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `fee` DECIMAL(15,2) DEFAULT 0.00,
  `net_amount` DECIMAL(15,2) NOT NULL,
  `method` ENUM('bitcoin','ethereum','paypal','zelle','cashapp') NOT NULL,
  `wallet_address` VARCHAR(255) DEFAULT '',
  `status` ENUM('pending','active','in_progress','completed','failed','cancelled','suspended') DEFAULT 'pending',
  `admin_note` TEXT,
  `processed_by` INT DEFAULT NULL,
  `processed_at` DATETIME DEFAULT NULL,
  `txn_hash` VARCHAR(255) DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_wd_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `messages` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `admin_id` INT DEFAULT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `sender` ENUM('user','admin') NOT NULL,
  `parent_id` INT DEFAULT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `attachment` VARCHAR(255) DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_msg_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT DEFAULT NULL,
  `admin_id` INT DEFAULT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info','success','warning','error','investment','withdrawal','deposit') DEFAULT 'info',
  `is_read` TINYINT(1) DEFAULT 0,
  `link` VARCHAR(255) DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_notif_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `testimonials` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `country` VARCHAR(100) DEFAULT '',
  `avatar` VARCHAR(255) DEFAULT '',
  `message` TEXT NOT NULL,
  `rating` INT DEFAULT 5,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `testimonials` (`name`,`country`,`message`,`rating`) VALUES
('Marcus Johnson','United States','Bittwize has completely transformed my investment strategy. The daily ROI on the Growth Plan is consistent and the platform is incredibly easy to use.',5),
('Sophia Chen','Singapore','I was skeptical at first, but after 3 months with the Professional plan, my portfolio has grown by 180%. Highly recommend to any serious investor!',5),
('Emmanuel Okafor','Nigeria','The withdrawal process is seamless and fast. Got my earnings within 24 hours. Bittwize is the most reliable crypto investment platform I have used.',5),
('Laura Martinez','Spain','The Elite Crypto plan is simply amazing. My account manager is always available and the returns are exceptional. Best investment decision I have ever made.',5);

CREATE TABLE `faqs` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `question` TEXT NOT NULL,
  `answer` TEXT NOT NULL,
  `category` VARCHAR(50) DEFAULT 'general',
  `sort_order` INT DEFAULT 0,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `faqs` (`question`,`answer`,`category`,`sort_order`) VALUES
('How do I start investing with Bittwize?','Simply register an account, choose an investment plan that suits your budget, make a deposit using any of our supported payment methods, and your investment will be activated after confirmation.','general',1),
('How long does it take to activate my investment?','Investments are typically activated within 1-24 hours after payment confirmation. You will receive a notification once your plan is active.','investment',2),
('What payment methods do you accept?','We accept Bitcoin (BTC), Ethereum (ETH), PayPal, Zelle, and CashApp. All transactions are secured and verified by our team.','payment',3),
('How do I withdraw my earnings?','Navigate to your dashboard, click Withdraw, enter your amount and wallet address, and submit. Withdrawals are processed within 24-48 hours.','withdrawal',4),
('Is my investment capital returned after the plan ends?','Yes! All our plans include capital return at the end of the investment duration. Your principal plus all earned ROI will be credited to your balance.','investment',5),
('Do you have a referral program?','Yes! Earn bonus commissions by referring friends. Each plan has a different referral bonus percentage credited instantly when your referral makes a deposit.','general',6);

CREATE TABLE `activity_log` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT DEFAULT NULL,
  `admin_id` INT DEFAULT NULL,
  `action` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `ip_address` VARCHAR(45) DEFAULT '',
  `user_agent` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_log_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `wallet_addresses` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `method` ENUM('bitcoin','ethereum','paypal','zelle','cashapp') NOT NULL,
  `label` VARCHAR(100) NOT NULL,
  `address` VARCHAR(500) NOT NULL,
  `qr_code` VARCHAR(255) DEFAULT '',
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `wallet_addresses` (`method`,`label`,`address`,`is_active`,`sort_order`) VALUES
('bitcoin','Bitcoin (BTC)','1A1zP1eP5QGefi2DMPTfTL5SLmv7Divf6',1,1),
('ethereum','Ethereum (ETH)','0x742d35Cc6634C0532925a3b8D4C9B9F7eE4E6F9',1,2),
('paypal','PayPal','payments@bittwize.com',1,3),
('zelle','Zelle','payments@bittwize.com',1,4),
('cashapp','CashApp','$BittwizePay',1,5);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- UPGRADE SCRIPT (run this if you already had tables before)
-- Only needed if upgrading from v1 — safe to skip on fresh install
-- ============================================================
-- ALTER TABLE `plans` MODIFY `roi_type` ENUM('hourly','daily','weekly','monthly','total') DEFAULT 'daily';
-- ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `card_balance_label` VARCHAR(100) DEFAULT 'Available Balance';
-- ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `card_withdraw_label` VARCHAR(100) DEFAULT 'Withdrawable Balance';
-- ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `card_invested_label` VARCHAR(100) DEFAULT 'Active Investments';
-- ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `card_earnings_label` VARCHAR(100) DEFAULT 'Total Earnings';
-- ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `card_withdrawn_label` VARCHAR(100) DEFAULT 'Total Withdrawn';
-- ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `card_bonus_label` VARCHAR(100) DEFAULT 'Bonus Balance';
-- ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `card_pending_label` VARCHAR(100) DEFAULT 'Pending Plans';
-- ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `card_commission_label` VARCHAR(100) DEFAULT 'ROI Collected';
-- (Uncomment the lines above and run them in phpMyAdmin SQL tab if upgrading)
