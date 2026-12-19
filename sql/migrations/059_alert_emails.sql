-- 059_alert_emails.sql
--
-- A copy of every admin email the site sends (the 08:00 alert from scripts/send-alerts.php, the Bank Rate watch from
-- scripts/check-bank-rate.php, and test emails), written by sendAdminAlertEmail() in includes/alerts.php at the moment of sending.
-- Purpose: the /new-day routine reads today's alert from here instead of Richard pasting it from his inbox.
-- It records what the server handed to mail(); it cannot prove the message reached the inbox (accepted = whether mail() said yes).
-- Rows older than 90 days are deleted each time a new one is written. Nothing existing is changed.

CREATE TABLE IF NOT EXISTS alert_emails (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    recipients VARCHAR(500) NOT NULL DEFAULT '',
    subject VARCHAR(500) NOT NULL,
    body MEDIUMTEXT NOT NULL,
    -- 1 if mail() accepted the message, 0 if it refused it (the next run retries).
    accepted TINYINT(1) NOT NULL DEFAULT 0,
    INDEX idx_alert_emails_sent_at (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
