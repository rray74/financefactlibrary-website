-- 058_article_text_checks.sql
--
-- The nightly AI check for articles (guides): docs/nightly-checks.md, includes/article-checks.php.
-- Two small tables that mirror subject_text_checks (013) and subject_check_handled (041), keyed on the article.
-- Nothing existing is changed.
--
-- article_text_checks: the latest check of an article, one row per article (a recheck overwrites it). text_hash
-- fingerprints the text that was checked, so a later edit shows. sources lists the official pages read, with the
-- fingerprint check-sources.php stores, so the queue can tell when one has changed since.
--
-- article_check_handled: records that the findings of an article's latest check have been dealt with (the text was fixed,
-- or the findings were read and no change was needed). handled_hash is the fingerprint of the text at that moment, so a
-- fix made in answer to a check does not put the article straight back in the queue (the same idea as migration 041).

CREATE TABLE IF NOT EXISTS article_text_checks (
    article_id INT NOT NULL PRIMARY KEY,
    text_hash CHAR(64) NOT NULL,
    -- JSON list of {field, kind, quote, problem}. Empty list = no problems.
    findings MEDIUMTEXT NOT NULL,
    -- JSON list of {name, url, read, error, hash}: the source pages read.
    sources TEXT NOT NULL,
    -- Findings thrown away because they misquoted the text.
    dropped INT NOT NULL DEFAULT 0,
    model VARCHAR(100) NULL,
    checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_article_check_article FOREIGN KEY (article_id) REFERENCES article_templates (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS article_check_handled (
    article_id INT NOT NULL PRIMARY KEY,
    handled_hash CHAR(64) NOT NULL,
    check_checked_at DATETIME NOT NULL,
    outcome VARCHAR(20) NOT NULL DEFAULT 'fixed',
    note VARCHAR(500) NULL,
    handled_by VARCHAR(50) NOT NULL DEFAULT 'claude-code',
    handled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_article_handled_article FOREIGN KEY (article_id) REFERENCES article_templates (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
