-- 054_singapore_jurisdiction.sql
--
-- Adds Singapore as a country, hidden. It has the same shape as Ireland and South Africa (migrations 045 and 050): one
-- country, no sub-regions. It is the first step of building the Singapore pages (plan: docs/content-maps/sg-content-map.md,
-- house style: docs/house-style/sg.md). Richard approved Singapore as the next country on 5 December 2026.
--
-- SINGAPORE IS HIDDEN. is_active is 0, so the public site does not list it and /sg/ does not exist yet.
-- Nothing is shown to visitors until the country is launched, which is a single change: set is_active to
-- 1 on the SG row (no other row needs touching). Until then, pages and figures can be imported and
-- checked in private.
--
-- THE COUNTRY ROW
--   code                   SG (the value used in jurisdiction_code in CSV files)
--   url_prefix             sg (public addresses will start /sg/)
--   currency_code, locale  SGD, en-SG
--   tax_year_start_*       month 1, day 1. Singapore taxes income by calendar year and assesses the tax in the next year
--                          (the Year of Assessment). The code that works out {tax_year} reads the same dates from
--                          COUNTRY_TAX_YEARS in includes/placeholders.php (SG is 1 and 1, written as a single year,
--                          the year of the income), so the two must agree.
--
-- NO SUB-REGIONS. Singapore has no states or provinces and no regional tax, so no sub-region rows are added.
--
-- No semicolons appear inside the comments or text in this file, so it is safe for any runner that splits a
-- migration into statements on semicolons.

INSERT INTO `jurisdictions`
  (`parent_id`, `code`, `name`, `url_prefix`, `currency_code`, `locale`, `tax_year_start_month`, `tax_year_start_day`, `is_active`)
VALUES
  (NULL, 'SG', 'Singapore', 'sg', 'SGD', 'en-SG', 1, 1, 0);
