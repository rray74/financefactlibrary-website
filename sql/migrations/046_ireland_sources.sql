-- 046_ireland_sources.sql
--
-- The official-source allowlist rows for the Irish pages, the same job as migrations 023 (Australia) and
-- 033 (New Zealand). Each row is a page on an official Irish site that the planned launch pages' figures
-- would cite. Rows are marked allowlisted, which is what lets the daily source check read a page and what
-- the AI proposer's allowlist gate looks for. Run after 045, which creates the Ireland country row these
-- rows use. Plan: docs/content-maps/ie-content-map.md.
--
-- WHAT WAS CHECKED, AND WHAT WAS NOT. Every address below answered with real page text when
-- scripts/check-source-access.php fetched it on 3 December 2026, from the Mac and from the Hostinger server.
-- That test proves the fetcher can read the page. It does NOT prove the page states the figure a card
-- needs. Unlike migrations 023 and 033, the pages have not yet been read with scripts/read-source.php for
-- their figures, so before a CSV cites one, read it and confirm it states what the plan says. Several Irish
-- government pages carry the previous year's rates, so check each page's own date.
--
-- LEFT OUT ON PURPOSE, because the fetcher could not read them on 3 December 2026 and a source the site
-- cannot read is refused by the importers. Add them in a later migration only once they can be read:
--   assets.gov.ie, the 2026 Rates of Payment booklet (a PDF that came back almost empty)
--   myfuturefund.ie (page text came back almost empty)
--   seai.ie (HTTP 403 from the server, though it read from the Mac)
-- rtb.ie read but no specific page was found, and no launch page needs it, so it is not here either.
--
-- TWO DECISIONS ARE STILL OPEN IN THE CONTENT MAP. The rows for gov.ie and Citizens Information sit here so
-- the pages can be read and checked in private. Richard has not yet decided whether gov.ie as a whole goes
-- on FACT_SOURCE_ALLOWLIST in includes/fact-writer.php, and has not yet decided how much weight Citizens
-- Information carries. Until he does, Citizens Information rows are marked secondary (it summarises other
-- departments), and the code allowlist is unchanged, so no importer will accept a NEW source on those
-- domains. These rows are inert until a figure cites them.
--
-- WHEN YOU BUILD A CSV, copy the URL from here exactly into source_url. Fact rows are linked to a source by
-- that URL, and a differently written URL would make a second, non-allowlisted source.
--
-- publisher is the name shown on a figure's card, so it is the full name of the body. licence is left empty
-- because the reuse terms of each site were not checked. Only figures are taken, never the wording of a page.
--
-- No semicolons appear inside the comments or text in this file, so it is safe for any runner that splits a
-- migration into statements on semicolons.

INSERT INTO `sources` (`jurisdiction_id`, `publisher`, `title`, `url`, `source_type`, `is_allowlisted`)
VALUES
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Revenue', 'How your income tax is calculated', 'https://www.revenue.ie/en/jobs-and-pensions/calculating-your-income-tax/how-income-tax-is-calculated.aspx', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Revenue', 'Universal Social Charge', 'https://www.revenue.ie/en/jobs-and-pensions/usc/index.aspx', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Revenue', 'How to calculate CGT', 'https://www.revenue.ie/en/gains-gifts-and-inheritance/transfering-an-asset/how-to-calculate-cgt.aspx', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Revenue', 'Local Property Tax: valuation bands and rates', 'https://www.revenue.ie/en/property/local-property-tax/valuing-your-property/valuation-bands-rates.aspx', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Revenue', 'Help to Buy: how much can you claim', 'https://www.revenue.ie/en/property/help-to-buy-incentive/how-much-can-you-claim.aspx', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Revenue', 'Rent Tax Credit', 'https://www.revenue.ie/en/personal-tax-credits-reliefs-and-exemptions/land-and-property/rent-credit/index.aspx', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Department of Social Protection', 'State Pension (Contributory)', 'https://www.gov.ie/en/service/e6f908-state-pension-contributory/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Department of Social Protection', 'Maternity Benefit', 'https://www.gov.ie/en/department-of-social-protection/services/maternity-benefit/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Department of Social Protection', 'Jobseeker''s Benefit', 'https://www.gov.ie/en/service/1221b0-jobseekers-benefit/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Central Bank of Ireland', 'Deposit Guarantee Scheme', 'https://www.centralbank.ie/consumer-hub/deposit-guarantee-scheme', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'European Central Bank', 'Key ECB interest rates', 'https://www.ecb.europa.eu/stats/policy_and_exchange_rates/key_ecb_interest_rates/html/index.en.html', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'First Home Scheme', 'First Home Scheme: eligibility', 'https://www.firsthomescheme.ie/about-the-scheme/eligibility/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Workplace Relations Commission', 'Annual leave', 'https://www.workplacerelations.ie/en/what_you_should_know/leave/annual-leave/', 'primary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Citizens Information', 'Introduction to income tax credits and reliefs', 'https://www.citizensinformation.ie/en/money-and-tax/tax/income-tax-credits-and-reliefs/introduction-to-income-tax-credits-and-reliefs/', 'secondary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Citizens Information', 'Universal Social Charge (USC)', 'https://www.citizensinformation.ie/en/money-and-tax/tax/income-tax/universal-social-charge/', 'secondary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Citizens Information', 'Paying social insurance (PRSI)', 'https://www.citizensinformation.ie/en/social-welfare/irish-social-welfare-system/social-insurance-prsi/paying-social-insurance/', 'secondary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Citizens Information', 'State Pension (Contributory)', 'https://www.citizensinformation.ie/en/social-welfare/older-and-retired-people/state-pension-contributory/', 'secondary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Citizens Information', 'Auto-enrolment pension', 'https://www.citizensinformation.ie/en/money-and-tax/personal-finance/pensions/auto-enrolment/', 'secondary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Citizens Information', 'Minimum wage', 'https://www.citizensinformation.ie/en/employment/employment-rights-and-conditions/pay-and-employment/minimum-wage/', 'secondary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Citizens Information', 'Annual leave', 'https://www.citizensinformation.ie/en/employment/employment-rights-and-conditions/leave-and-holidays/annual-leave/', 'secondary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Citizens Information', 'Maternity Benefit', 'https://www.citizensinformation.ie/en/social-welfare/families-and-children/maternity-benefit/', 'secondary', 1),
  ((SELECT `id` FROM `jurisdictions` WHERE `code` = 'IE'), 'Citizens Information', 'Jobseeker''s Pay-Related Benefit', 'https://www.citizensinformation.ie/en/social-welfare/unemployed-people/jobseekers-pay-related-benefit/', 'secondary', 1);
