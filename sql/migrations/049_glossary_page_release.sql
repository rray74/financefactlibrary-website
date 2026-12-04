-- 049_glossary_page_release.sql
--
-- Glossary term pages are released slowly, like fact pages (decided 4 Dec 2026). A term can still appear on the
-- A-Z page the day it is imported (up to 50 terms a day is fine), but its own page (/xx/glossary/<term>/), its sitemap
-- entry and the auto-link to it wait until the glossary drip releases it. Before this, a term with a body, a source and
-- two published related pages or terms got its own page at once, and about 95 term pages went live in two days.
--
-- page_released_at   NULL = the term's own page is held back (the term shows on the A-Z page only);
--                    a date = the page was released then. Set only by the drip_glossary job
--                    (includes/job-handlers/drip-glossary.php). The importer never sets it.
--
-- The UPDATE leaves every term that exists today as it is (decided 4 Dec 2026: pages already live stay live): they are
-- stamped as released now, so nothing disappears. Terms imported after this migration start held back. The
-- migration runner applies each file once (the local database is MySQL 5.7, which has no ADD COLUMN IF NOT EXISTS).

ALTER TABLE glossary_terms ADD COLUMN page_released_at DATETIME NULL AFTER reviewed_at;

UPDATE glossary_terms SET page_released_at = NOW() WHERE page_released_at IS NULL;
