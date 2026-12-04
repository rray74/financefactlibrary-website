-- 050_south_africa_jurisdiction.sql
--
-- Adds South Africa as a country, hidden. It has the same shape as Ireland (migration 045): one country, no
-- sub-regions. It is the first step of building the South African pages (plan: docs/content-maps/za-content-map.md,
-- house style: docs/house-style/za.md). Richard approved the plan's recommendations on 4 December 2026.
--
-- SOUTH AFRICA IS HIDDEN. is_active is 0, so the public site does not list it and /za/ does not exist yet.
-- Nothing is shown to visitors until the country is launched, which is a single change: set is_active to
-- 1 on the ZA row (no other row needs touching). Until then, pages and figures can be imported and
-- checked in private.
--
-- THE COUNTRY ROW
--   code                   ZA (the value used in jurisdiction_code in CSV files)
--   url_prefix             za (public addresses will start /za/)
--   currency_code, locale  ZAR, en-ZA
--   tax_year_start_*       month 3, day 1. The South African tax year runs from 1 March to the last day of
--                          February. The code that works out {tax_year} and tax-year-end dates reads the same
--                          dates from COUNTRY_TAX_YEARS in includes/placeholders.php (ZA is 3 and 1, written
--                          as 2026/27), so the two must agree.
--
-- NO SUB-REGIONS. Income tax, grants and the other national figures are the same in every province, so no
-- sub-region rows are added. If a figure later needs to be marked for a province or municipality (municipal
-- property rates are the likely case and are out of scope for now), add the codes in a later migration.
--
-- No semicolons appear inside the comments or text in this file, so it is safe for any runner that splits a
-- migration into statements on semicolons.

INSERT INTO `jurisdictions`
  (`parent_id`, `code`, `name`, `url_prefix`, `currency_code`, `locale`, `tax_year_start_month`, `tax_year_start_day`, `is_active`)
VALUES
  (NULL, 'ZA', 'South Africa', 'za', 'ZAR', 'en-ZA', 3, 1, 0);
