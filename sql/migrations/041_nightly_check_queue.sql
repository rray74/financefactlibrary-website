-- 041_nightly_check_queue.sql
--
-- Supports the nightly check queue page (/admin/checks.php) and a nightly number that can be changed without
-- editing a config file. Two small tables. Nothing existing is changed.
--
-- app_settings: a general key and value store for settings Richard changes from the admin pages. The first
-- one is nightly_check_per_run, the number of pages the 05:30 check takes each night (0 pauses it).
--
-- subject_check_handled: records that the findings of a page's latest check have been dealt with (the text
-- was fixed, or the findings were looked at and no change was needed). handled_hash is the fingerprint of the
-- page text at that moment. The nightly check treats a page whose text still matches handled_hash as current,
-- so a fix made in response to a check no longer puts the page back in the queue. It is rechecked only when
-- its text is changed by someone else, a source page changes, or its last check is 90 days old.
-- check_checked_at is the checked_at of the result this record answers, so a newer check supersedes it.

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subject_check_handled (
    subject_id INT NOT NULL PRIMARY KEY,
    handled_hash CHAR(64) NOT NULL,
    check_checked_at DATETIME NOT NULL,
    outcome VARCHAR(20) NOT NULL DEFAULT 'fixed',
    note VARCHAR(500) NULL,
    handled_by VARCHAR(50) NOT NULL DEFAULT 'claude-code',
    handled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_check_handled_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
