-- 042_drip_global.sql
--
-- Supports the single global drip (includes/drip-plan.php, includes/job-handlers/drip-global.php) and its admin
-- page (/admin/drip.php). Nothing existing is changed.
--
-- drip_priority: one row per draft page that has an instruction.
--   pinned_at   set = the page is pinned and jumps the queue (oldest pin first). NULL = not pinned.
--   needed_by   optional date the page should be live by (a tax-year change, a figure about to date).
--               Within 30 days of a slot it is treated as urgent, ahead of scored pages.
--   reason      short note shown on the timeline.
--
-- The pages-a-day setting lives in app_settings (created by migration 041) under 'drip_per_day'; it is seeded
-- here at 2 and can be changed on /admin/drip.php (0 pauses the drip).

CREATE TABLE IF NOT EXISTS drip_priority (
    subject_id INT NOT NULL PRIMARY KEY,
    pinned_at DATETIME NULL,
    needed_by DATE NULL,
    reason VARCHAR(255) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_drip_priority_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO app_settings (setting_key, setting_value) VALUES ('drip_per_day', '2')
ON DUPLICATE KEY UPDATE setting_key = setting_key;
