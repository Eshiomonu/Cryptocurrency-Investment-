-- ============================================================
-- BITTWIZE UPGRADE SCRIPT v1 → v2
-- Run this in phpMyAdmin → SQL tab IF you already installed v1
-- Skip this if doing a fresh install (use bittwize.sql instead)
-- ============================================================

-- 1. Add hourly ROI type to plans table
ALTER TABLE `plans` MODIFY `roi_type` ENUM('hourly','daily','weekly','monthly','total') DEFAULT 'daily';

-- 2. Add dashboard card label columns to settings
ALTER TABLE `settings`
  ADD COLUMN IF NOT EXISTS `card_balance_label`    VARCHAR(100) DEFAULT 'Available Balance'    AFTER `cashapp_tag`,
  ADD COLUMN IF NOT EXISTS `card_withdraw_label`   VARCHAR(100) DEFAULT 'Withdrawable Balance' AFTER `card_balance_label`,
  ADD COLUMN IF NOT EXISTS `card_invested_label`   VARCHAR(100) DEFAULT 'Active Investments'   AFTER `card_withdraw_label`,
  ADD COLUMN IF NOT EXISTS `card_earnings_label`   VARCHAR(100) DEFAULT 'Total Earnings'       AFTER `card_invested_label`,
  ADD COLUMN IF NOT EXISTS `card_withdrawn_label`  VARCHAR(100) DEFAULT 'Total Withdrawn'      AFTER `card_earnings_label`,
  ADD COLUMN IF NOT EXISTS `card_bonus_label`      VARCHAR(100) DEFAULT 'Bonus Balance'        AFTER `card_withdrawn_label`,
  ADD COLUMN IF NOT EXISTS `card_pending_label`    VARCHAR(100) DEFAULT 'Pending Plans'        AFTER `card_bonus_label`,
  ADD COLUMN IF NOT EXISTS `card_commission_label` VARCHAR(100) DEFAULT 'ROI Collected'        AFTER `card_pending_label`;

-- 3. Verify columns were added
SELECT
  COLUMN_NAME,
  COLUMN_DEFAULT
FROM
  INFORMATION_SCHEMA.COLUMNS
WHERE
  TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'settings'
  AND COLUMN_NAME LIKE 'card_%';

-- ============================================================
-- UPGRADE COMPLETE
-- ============================================================
