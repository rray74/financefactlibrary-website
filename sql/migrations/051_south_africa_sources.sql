-- 051_south_africa_sources.sql
--
-- The official-source allowlist rows for the South African pages, the same job as migrations 046 and 047
-- (Ireland). Each row is a page on an official South African site that the planned launch pages' figures would cite.
-- Rows are marked allowlisted, which is what lets the daily source check read a page and what the AI proposer's
-- allowlist gate looks for. Run after 050, which creates the South Africa country row these rows use.
-- Plan: docs/content-maps/za-content-map.md.
--
-- WHAT WAS CHECKED. Every address below answered with real page text when scripts/check-source-access.php
-- fetched it on 4 December 2026, from the Mac and from the Hostinger server, and each was then read with
-- scripts/read-source.php for the kinds of figure it states (the content map, section "What the source pages
-- state"). That is not the same as checking a figure. Before a CSV cites one of these pages, read it again on the
-- day the CSV is built. Several South African government pages carry notes from earlier years, so check each
-- page's content, not its label.
--
-- LEFT OUT ON PURPOSE.
--   The SARS Budget 2026 tax guide (a PDF) and the Department of Employment and Labour's minimum wage flyer (a
--   PDF) came back almost empty from the Mac, and a source the site cannot read is refused by the importers.
--   nhfc.co.za (the first-home subsidy) and resbank.co.za (the policy rate) are not on the code allowlist yet.
--   The Labour Department's annual leave guide page is a stub that links to a PDF.
--   Add them in a later migration only once they can be read and their domains are approved.
--
-- THE CODE ALLOWLIST. includes/fact-writer.php lists sars.gov.za and gov.za (Richard approved both on 4 December
-- 2026). gov.za admits every department and its subdomains, so dsd.gov.za is covered by it.
--
-- WHEN YOU BUILD A CSV, copy the URL from here exactly into source_url. Fact rows are linked to a source by that
-- URL, and a differently written URL would make a second source.
--
-- publisher is the name shown on a figure's card, so it is the full name of the body. licence is left empty
-- because the reuse terms of each site were not checked. Only figures are taken, never the wording of a page.
--
-- No semicolons appear inside the comments or text in this file, so it is safe for any runner that splits a
-- migration into statements on semicolons.

INSERT INTO `sources` (`jurisdiction_id`, `publisher`, `title`, `url`, `source_type`, `is_allowlisted`)
VALUES
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Revenue Service', 'Rates of tax for individuals', 'https://www.sars.gov.za/tax-rates/income-tax/rates-of-tax-for-individuals/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Revenue Service', 'Transfer duty', 'https://www.sars.gov.za/tax-rates/transfer-duty/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Revenue Service', 'Value-added tax', 'https://www.sars.gov.za/tax-rates/value-added-tax/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Revenue Service', 'Other taxes', 'https://www.sars.gov.za/tax-rates/other-taxes/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Revenue Service', 'Capital gains tax', 'https://www.sars.gov.za/types-of-tax/capital-gains-tax/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Revenue Service', 'Tax free investments', 'https://www.sars.gov.za/types-of-tax/personal-income-tax/tax-free-investments/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Revenue Service', 'Unemployment Insurance Fund', 'https://www.sars.gov.za/types-of-tax/unemployment-insurance-fund/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Revenue Service', 'Unemployment Insurance Fund ceiling earnings', 'https://www.sars.gov.za/latest-news/unemployment-insurance-fund-ceiling-earnings/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Revenue Service', 'Budget 2026 frequently asked questions', 'https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Revenue Service', 'Two-pot retirement system', 'https://www.sars.gov.za/two-pot-retirement-system/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'Department of Employment and Labour', 'National Minimum Wage increase for 2026', 'https://www.gov.za/news/media-statements/minister-nomakhosazana-meth-increases-statutory-national-minimum-wage-r3023', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'South African Government', 'Old age pension (Older Persons Grant)', 'https://www.gov.za/services/services-residents/social-benefits/old-age-pension', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'ZA'), 'Department of Social Development', 'SASSA confirms 2026/27 social grant payment schedule and increases', 'https://www.dsd.gov.za/index.php/latest-news/21-latest-news/680-SASSA-confirms-2026-2027-social-grant-payment-schedule-and-increases', 'primary', 1);
