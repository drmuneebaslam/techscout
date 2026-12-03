-- Migration: 2026_12_03_000003_author_tips_txid_and_ref_separation.sql
-- Purpose: Separate internal platform reference_no (TIP-CRYPTO-...) from donor-supplied on-chain blockchain txid in author_tips, backfill legacy records from message, and add search indexes.

SET @has_txid := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'author_tips' AND COLUMN_NAME = 'txid');
SET @sql_txid := IF(@has_txid = 0, 'ALTER TABLE author_tips ADD COLUMN txid VARCHAR(191) NULL AFTER reference_no', 'SELECT 1');
PREPARE stmt_txid FROM @sql_txid;
EXECUTE stmt_txid;
DEALLOCATE PREPARE stmt_txid;

SET @has_curr := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'author_tips' AND COLUMN_NAME = 'currency');
SET @sql_curr := IF(@has_curr = 0, 'ALTER TABLE author_tips ADD COLUMN currency VARCHAR(20) NULL AFTER txid', 'SELECT 1');
PREPARE stmt_curr FROM @sql_curr;
EXECUTE stmt_curr;
DEALLOCATE PREPARE stmt_curr;

SET @has_wallet := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'author_tips' AND COLUMN_NAME = 'sender_wallet');
SET @sql_wallet := IF(@has_wallet = 0, 'ALTER TABLE author_tips ADD COLUMN sender_wallet VARCHAR(191) NULL AFTER tipper_email', 'SELECT 1');
PREPARE stmt_wallet FROM @sql_wallet;
EXECUTE stmt_wallet;
DEALLOCATE PREPARE stmt_wallet;

SET @has_target := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'author_tips' AND COLUMN_NAME = 'target_url');
SET @sql_target := IF(@has_target = 0, 'ALTER TABLE author_tips ADD COLUMN target_url VARCHAR(255) NULL AFTER sender_wallet', 'SELECT 1');
PREPARE stmt_target FROM @sql_target;
EXECUTE stmt_target;
DEALLOCATE PREPARE stmt_target;

-- Backfill donor on-chain TXID parsed from message (e.g. "Currency: USDT | TXID: 0x... | Target: ...")
UPDATE author_tips
SET txid = TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(message, 'TXID:', -1), '|', 1))
WHERE (txid IS NULL OR txid = '')
  AND message LIKE '%TXID:%';

-- Backfill currency parsed from message or payment_method
UPDATE author_tips
SET currency = UPPER(TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(message, 'Currency:', -1), '|', 1)))
WHERE (currency IS NULL OR currency = '')
  AND message LIKE '%Currency:%';

UPDATE author_tips
SET currency = UPPER(REPLACE(payment_method, 'crypto_', ''))
WHERE (currency IS NULL OR currency = '')
  AND payment_method LIKE 'crypto_%';

-- Backfill target_url parsed from message
UPDATE author_tips
SET target_url = TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(message, 'Target:', -1), '|', 1))
WHERE (target_url IS NULL OR target_url = '')
  AND message LIKE '%Target:%';

-- Normalize any legacy empty-string statuses to 'pending'
UPDATE author_tips
SET status = 'pending'
WHERE status = '' OR status IS NULL;

-- Ensure indexes on reference_no and txid for fast admin filtering/search
SET @has_idx_ref := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'author_tips' AND INDEX_NAME = 'idx_author_tips_reference_no');
SET @sql_idx_ref := IF(@has_idx_ref = 0, 'ALTER TABLE author_tips ADD INDEX idx_author_tips_reference_no (reference_no)', 'SELECT 1');
PREPARE stmt_idx_ref FROM @sql_idx_ref;
EXECUTE stmt_idx_ref;
DEALLOCATE PREPARE stmt_idx_ref;

SET @has_idx_txid := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'author_tips' AND INDEX_NAME = 'idx_author_tips_txid');
SET @sql_idx_txid := IF(@has_idx_txid = 0, 'ALTER TABLE author_tips ADD INDEX idx_author_tips_txid (txid)', 'SELECT 1');
PREPARE stmt_idx_txid FROM @sql_idx_txid;
EXECUTE stmt_idx_txid;
DEALLOCATE PREPARE stmt_idx_txid;
