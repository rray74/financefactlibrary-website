-- 043_ai_usage_log.sql
--
-- Our own record of AI spend, so the daily cost figures no longer depend on screenshots of the Claude Console
-- (an individual Console account cannot create an Admin API key, so Anthropic's cost API is not open to us).
--
-- ai_usage_log: one row per successful AI call, written by callClaude() in includes/ai-proposer.php through
--   includes/ai-usage-log.php. Tokens are stored, not dollars, so a change of price never rewrites history; the
--   cost is worked out when reported, from AI_PRICES. called_at is UTC, to match the Console's days.
--   key_purpose is the AI_KEY_PURPOSE of the script ('sources', 'multicountry') or 'default' (the pages key on
--   the server). script is the file that made the call.
--
-- ai_balance_readings: the Console's prepaid balance as read by a person (on /admin/costs.php), so the page can
--   show the balance estimated from the last reading minus what the log says has been spent since.

CREATE TABLE IF NOT EXISTS ai_usage_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    called_at DATETIME NOT NULL,
    key_purpose VARCHAR(30) NOT NULL DEFAULT 'default',
    model VARCHAR(80) NOT NULL,
    input_tokens INT UNSIGNED NOT NULL DEFAULT 0,
    output_tokens INT UNSIGNED NOT NULL DEFAULT 0,
    cache_read_tokens INT UNSIGNED NOT NULL DEFAULT 0,
    cache_write_tokens INT UNSIGNED NOT NULL DEFAULT 0,
    script VARCHAR(80) NOT NULL DEFAULT '',
    KEY idx_ai_usage_called_at (called_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ai_balance_readings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    read_at DATETIME NOT NULL,
    balance_usd DECIMAL(8,2) NOT NULL,
    note VARCHAR(255) NOT NULL DEFAULT '',
    KEY idx_ai_balance_read_at (read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
