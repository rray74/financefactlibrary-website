-- 055_singapore_sources.sql
--
-- The official-source allowlist rows for the Singapore pages, the same job as migrations 046, 047 and 051. Each row is a page on an
-- official Singapore agency site that the planned launch pages' figures would cite. Rows are marked allowlisted, which is what lets the
-- daily source check read a page and what the AI proposer's allowlist gate looks for. Run after 054, which creates the Singapore country
-- row these rows use. Plan: docs/content-maps/sg-content-map.md.
--
-- WHAT WAS CHECKED. Every address below answered with real page text when scripts/check-source-access.php fetched it on 4 December 2026,
-- from the Mac and from the Hostinger server, except the two Ministry of Manpower leave pages (annual leave and sick leave eligibility),
-- which were read from the Mac only and must be tested from the server before a card cites them. Each was read with scripts/read-source.php
-- for the kinds of figure it states (the content map, section "What the source pages state"). That is not the same as checking a figure.
-- Before a CSV cites one of these pages, read it again on the day the CSV is built. Several tables did not come out of the page text in the
-- first read (the property tax scales, the SRS contribution caps, the CPF wage ceiling and the Employment Pass salary).
--
-- LEFT OUT ON PURPOSE.
--   The CPF Board's own article pages (the Enhanced and Basic Retirement Sums and the monthly payouts) and the HDB flat and grant eligibility page
--   came back unreadable from both machines, and a source the site cannot read is refused by the importers.
--   The CPF interest rates page is a rate page and is held back. The government benefits site and the SDIC home page are not listed:
--   sdic.org.sg is not on the code allowlist and the benefits page is second-wave material.
--
-- THE CODE ALLOWLIST. includes/fact-writer.php lists gov.sg (Richard approved it on 5 December 2026), which admits every Singapore government
-- agency site, among them iras.gov.sg, cpf.gov.sg, mom.gov.sg and mof.gov.sg.
--
-- WHEN YOU BUILD A CSV, copy the URL from here exactly into source_url. Fact rows are linked to a source by that URL, and a differently
-- written URL would make a second source. The three stamp duty addresses contain an apostrophe, written here as two apostrophes in the SQL.
--
-- publisher is the name shown on a figure's card, so it is the full name of the body. licence is left empty because the reuse terms of each
-- site were not checked. Only figures are taken, never the wording of a page.
--
-- No semicolons appear inside the comments or text in this file, so it is safe for any runner that splits a migration into statements on
-- semicolons.

INSERT INTO `sources` (`jurisdiction_id`, `publisher`, `title`, `url`, `source_type`, `is_allowlisted`)
VALUES
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Inland Revenue Authority of Singapore', 'Individual income tax rates', 'https://www.iras.gov.sg/taxes/individual-income-tax/basics-of-individual-income-tax/tax-residency-and-tax-rates/individual-income-tax-rates', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Inland Revenue Authority of Singapore', 'Earned Income Relief', 'https://www.iras.gov.sg/taxes/individual-income-tax/basics-of-individual-income-tax/tax-reliefs-rebates-and-deductions/tax-reliefs/earned-income-relief', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Inland Revenue Authority of Singapore', 'CPF cash top-up relief', 'https://www.iras.gov.sg/taxes/individual-income-tax/basics-of-individual-income-tax/tax-reliefs-rebates-and-deductions/tax-reliefs/central-provident-fund-(cpf)-cash-top-up-relief', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Inland Revenue Authority of Singapore', 'SRS contributions', 'https://www.iras.gov.sg/taxes/individual-income-tax/basics-of-individual-income-tax/special-tax-schemes/srs-contributions', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Inland Revenue Authority of Singapore', 'Property tax rates', 'https://www.iras.gov.sg/taxes/property-tax/property-owners/property-tax-rates', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Inland Revenue Authority of Singapore', 'Buyer''s Stamp Duty (BSD)', 'https://www.iras.gov.sg/taxes/stamp-duty/for-property/buying-or-acquiring-property/buyer''s-stamp-duty-(bsd)', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Inland Revenue Authority of Singapore', 'Additional Buyer''s Stamp Duty (ABSD)', 'https://www.iras.gov.sg/taxes/stamp-duty/for-property/buying-or-acquiring-property/additional-buyer''s-stamp-duty-(absd)', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Inland Revenue Authority of Singapore', 'Seller''s Stamp Duty (SSD) for residential property', 'https://www.iras.gov.sg/taxes/stamp-duty/for-property/selling-or-disposing-property/seller''s-stamp-duty-(ssd)-for-residential-property', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Inland Revenue Authority of Singapore', 'Prevailing GST rate', 'https://www.iras.gov.sg/taxes/goods-services-tax-(gst)/basics-of-gst/current-gst-rates', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Central Provident Fund Board', 'How much CPF contributions to pay', 'https://www.cpf.gov.sg/employer/employer-obligations/how-much-cpf-contributions-to-pay', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Central Provident Fund Board', 'What is the CPF retirement sum', 'https://www.cpf.gov.sg/member/infohub/educational-resources/what-is-the-cpf-retirement-sum', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Ministry of Finance', 'Supplementary Retirement Scheme', 'https://www.mof.gov.sg/news-resources/supplementary-retirement-scheme/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Ministry of Manpower', 'Public holidays', 'https://www.mom.gov.sg/employment-practices/public-holidays', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Ministry of Manpower', 'Annual leave eligibility and entitlement', 'https://www.mom.gov.sg/employment-practices/leave/annual-leave/eligibility-and-entitlement', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Ministry of Manpower', 'Sick leave eligibility and entitlement', 'https://www.mom.gov.sg/employment-practices/leave/sick-leave/eligibility-and-entitlement', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Ministry of Manpower', 'Maternity leave eligibility and entitlement', 'https://www.mom.gov.sg/employment-practices/leave/maternity-leave/eligibility-and-entitlement', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Ministry of Manpower', 'Paternity leave', 'https://www.mom.gov.sg/employment-practices/leave/paternity-leave', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Ministry of Manpower', 'Childcare leave eligibility and entitlement', 'https://www.mom.gov.sg/employment-practices/leave/childcare-leave/eligibility-and-entitlement', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Ministry of Manpower', 'Employment Pass eligibility', 'https://www.mom.gov.sg/passes-and-permits/employment-pass/eligibility', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'SG'), 'Ministry of Manpower', 'Silver Support Scheme', 'https://www.mom.gov.sg/employment-practices/silver-support-scheme', 'primary', 1);
