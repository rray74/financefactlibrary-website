-- 052_south_africa_launch.sql
--
-- The South Africa launch. Switches the ZA country on: is_active goes from 0 to 1, so /za/ and its landing
-- page go live and the sitemap lists the country once it has a published page. Migration 050 created the row
-- hidden on purpose. Richard gave the go-ahead on 4 December 2026, after the 20 launch pages (subject ids 287
-- to 306) were written and imported as hidden drafts (plan and log: docs/content-maps/za-content-map.md).
-- The pages stay drafts and are published one at a time by the global drip (drip_global), which only waited
-- while is_active was 0. No page is pinned, so the drip orders them with the others by its usual rules.
-- This is a one-line data change and is safe to run once, and running it again changes nothing.
-- Only the ZA top-level row is touched.
--
-- No semicolons appear inside the comments or text in this file, so it is safe for any runner that splits a
-- migration into statements on semicolons.

UPDATE `jurisdictions` SET `is_active` = 1 WHERE `code` = 'ZA' AND `parent_id` IS NULL;
