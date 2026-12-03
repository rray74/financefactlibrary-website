-- 048_ireland_launch.sql
--
-- The Ireland launch. Switches the IE country on: is_active goes from 0 to 1, so /ie/ and its landing
-- page go live and the sitemap lists the country. Migration 045 created the row hidden on purpose.
-- Launched with one written page (Minimum Wage, pinned in the global drip) on Richard's instruction,
-- 3 December 2026, ahead of the usual 15 to 20 pages. The remaining pages are written later and released
-- by the global drip (drip_global), which only waited while is_active was 0.
-- This is a one-line data change and is safe to run once, and running it again changes nothing.
-- Only the IE top-level row is touched.

UPDATE `jurisdictions` SET `is_active` = 1 WHERE `code` = 'IE' AND `parent_id` IS NULL;
