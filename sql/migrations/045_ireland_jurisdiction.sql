-- 045_ireland_jurisdiction.sql
--
-- Adds Ireland (the Republic of Ireland) as a country, hidden. It has the same shape as Canada and the
-- United States (migrations 035 and 038), but with no sub-regions. It is the first step of building the
-- Irish pages (plan: docs/content-maps/ie-content-map.md, draft style: docs/house-style/ie.md, both still
-- awaiting Richard's approval).
--
-- IRELAND IS HIDDEN. is_active is 0, so the public site does not list it and /ie/ does not exist yet.
-- Nothing is shown to visitors until the country is launched, which is a single change: set is_active to
-- 1 on the IE row (no other row needs touching). Until then, pages and figures can be imported and
-- checked in private.
--
-- THE COUNTRY ROW
--   code                   IE (the value used in jurisdiction_code in CSV files)
--   url_prefix             ie (public addresses will start /ie/)
--   currency_code, locale  EUR, en-IE
--   tax_year_start_*       month 1, day 1. The Irish tax year is the calendar year. The code that works
--                          out {tax_year} and tax-year-end dates reads the same dates from
--                          COUNTRY_TAX_YEARS in includes/placeholders.php (IE is already 1 and 1, written
--                          as a single year), so the two must agree.
--
-- NO SUB-REGIONS. Ireland has no states or provinces and no regional income tax, so no sub-region rows are
-- added. If a figure later needs to be marked for a county or a local authority (the First Home Scheme price
-- ceilings are the likely case), add the codes in a later migration once the source table has been read.
--
-- No semicolons appear inside the comments or text in this file, so it is safe for any runner that splits a
-- migration into statements on semicolons.

INSERT INTO `jurisdictions`
  (`parent_id`, `code`, `name`, `url_prefix`, `currency_code`, `locale`, `tax_year_start_month`, `tax_year_start_day`, `is_active`)
VALUES
  (NULL, 'IE', 'Ireland', 'ie', 'EUR', 'en-IE', 1, 1, 0);
