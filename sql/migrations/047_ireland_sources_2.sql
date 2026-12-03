-- 047_ireland_sources_2.sql
--
-- Seven more official-source rows for the Irish pages, found after migration 046 was written. Migration 046
-- added 22 pages, and reading them on 3 December 2026 showed that some figures the plan needs sit on other
-- pages (docs/content-maps/ie-content-map.md, section "Figures not on the pages we have"). These seven fill
-- those gaps. Run after 046.
--
-- WHAT WAS CHECKED. Every address below answered with real page text when scripts/check-source-access.php
-- fetched it on 3 December 2026, from the Mac and from the Hostinger server, and each was then read with
-- scripts/read-source.php. The pages state the kinds of figure the plan needs:
--   Revenue, tax rates, bands and reliefs        rate bands and tax credits for 2022 to 2026
--   Revenue, standard rates and thresholds of USC  USC bands, written as band widths, for 2022 to 2026
--   gov.ie, PRSI Class A rates                    Class A rates before and after 1 October 2026
--   First Home Scheme, property price ceilings    a ceiling for each local authority, for houses, apartments, self-builds
--   Workplace Relations Commission, public holidays  the list of public holidays and the employer's options
--   Workplace Relations Commission, national minimum wage  the adult rate and the age-based rates
--   Central Bank of Ireland, compensation schemes  the Deposit Guarantee Scheme limit
-- As with 046, reading a page now does not replace reading it again on the day a CSV is built. Two of these
-- pages (the price ceilings and the compensation schemes page) carry no date, so the card note must say
-- when the page was read.
--
-- LEFT OUT ON PURPOSE. The WRC minimum wage poster and the 2026 PRSI contribution rates guide are PDFs that
-- the fetcher read as almost empty, and an older WRC minimum wage address returns HTTP 404. Revenue's "what is
-- a tax rate band" page reads but states no figures.
--
-- The same two open decisions as 046 apply to the gov.ie row, which is inert until a figure cites it. The
-- code allowlist in includes/fact-writer.php is unchanged.
--
-- WHEN YOU BUILD A CSV, copy the URL from here exactly into source_url.
--
-- No semicolons appear inside the comments or text in this file, so it is safe for any runner that splits a
-- migration into statements on semicolons.

INSERT INTO `sources` (`jurisdiction_id`, `publisher`, `title`, `url`, `source_type`, `is_allowlisted`)
VALUES
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Revenue', 'Tax rates, bands and reliefs', 'https://www.revenue.ie/en/personal-tax-credits-reliefs-and-exemptions/tax-relief-charts/index.aspx', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Revenue', 'Standard rates and thresholds of USC', 'https://www.revenue.ie/en/jobs-and-pensions/usc/standard-rates-thresholds.aspx', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Department of Social Protection', 'PRSI Class A rates', 'https://www.gov.ie/en/department-of-social-protection/publications/prsi-class-a-rates/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'First Home Scheme', 'First Home Scheme: property price ceilings', 'https://www.firsthomescheme.ie/about-the-scheme/property-price-ceilings/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Workplace Relations Commission', 'Public holidays', 'https://www.workplacerelations.ie/en/what_you_should_know/public-holidays', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Workplace Relations Commission', 'National minimum wage', 'https://www.workplacerelations.ie/what_you_should_know/hours-and-wages/national-minimum-wage/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Central Bank of Ireland', 'What compensation schemes protect consumers of authorised firms', 'https://www.centralbank.ie/consumer-hub/explainers/what-compensation-schemes-protect-consumers-of-authorised-firms', 'primary', 1);
