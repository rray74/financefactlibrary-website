# Ireland content map

Status: **Ireland is switched on (3 December 2026, migration 048) with one page written: Minimum Wage, imported on the server, stamped reviewed and pinned in the global drip. The other launch pages are not written. Several decisions below are still open.**
Ireland here means the Republic of Ireland. The plan proposes **17 launch pages** (18 are listed, with page 14, SEAI grants, held back because the server cannot read the site) and a second wave, in the shape of
`nz-content-map.md` (the template). The tables hold **no figure values**: a value goes into a CSV only after it has been read off its
official source page on the day the CSV is built (`core.md`, `scripts/read-source.php`). Where a page's *kind* of figure is named, it is a label.

How the sources were found: addresses came from web search results and were then **tested with `scripts/check-source-access.php`
from the Mac on 3 December 2026** (VPN state unknown, not yet run from the server). "Read" below means the fetcher got a real page back,
not that the figure was checked. Search summaries also quoted figures and dates. They are **not recorded here**, but the
"dated wording" notes below are leads taken from them, **unverified until the page itself is read**.

## What already exists in code for Ireland

| Where | What is there |
|---|---|
| `includes/placeholders.php`, `COUNTRY_TAX_YEARS` | `IE`: month 1, day 1, style `single` (added 3 Dec 2026) |
| `includes/functions.php`, `COUNTRY_WORDING` | `IE`: short "Ireland", adjective "Irish", sources "Revenue, the Department of Social Protection and the European Central Bank" |
| `includes/text-checks.php`, `COUNTRY_TEXT_RULES` | `IE`: six provisional rules (see `docs/house-style/ie.md`) |
| `jurisdictions` row and sources | Migration 045 (row), 046 and 047 (29 source rows), 048 (launch, `is_active = 1`) |
| `FACT_SOURCE_ALLOWLIST` | `workplacerelations.ie` only. `revenue.ie`, `gov.ie`, `citizensinformation.ie`, `ecb.europa.eu`, `centralbank.ie` and `firsthomescheme.ie` are not on it yet (code change, ask first) |
| Slugs | Generic slugs are taken by other countries (`minimum-wage`, `annual-leave`, `income-tax-rates`, `capital-gains-tax` and others appear in earlier CSVs), so Ireland needs a `-ireland` suffix on generic subjects |

## To do

`[x]` done, `[ ]` still to do. Last updated 3 December 2026 (after the launch).

- [x] Test the main official sites from the Mac (3 December): Revenue, Citizens Information, gov.ie, Central Bank of Ireland, SEAI, the
      Workplace Relations Commission, First Home Scheme, ECB and RTB all read.
- [x] Read all 22 source pages in migration 046 with `read-source.php` (3 December, from the Mac): see "What the source pages state" below.
- [x] **Missing pages found and tested (3 December, Mac and server):** seven read from both and are in migration 047 (Revenue rate bands and credits, Revenue USC rates, gov.ie PRSI Class A rates, First Home Scheme price ceilings, WRC public holidays, WRC minimum wage, a Central Bank compensation schemes page). The WRC minimum wage poster, the 2026 PRSI guide PDF and an older WRC address could not be used.
- [ ] **Richard approves or edits this plan** (page list, the decisions below).
- [x] Re-run `check-source-access.php` on the server over SSH (3 December, read-only): **23 of 26 read. Not readable from the server: the 2026 rates-of-payment PDF on `assets.gov.ie` and `myfuturefund.ie` (both "almost empty", the same as from the Mac), and `seai.ie` (HTTP 403 on every variant, though it read from the Mac).** Every Revenue, Citizens Information, gov.ie service page, Central Bank, ECB, First Home Scheme, WRC and RTB address read from the server too.
- [x] Allowlist change: `workplacerelations.ie` only, added 3 December (commit `335f9a5`). The other domains wait for Richard's decision, see "The source allowlist".
- [x] Migrations 045 (jurisdiction row, hidden), 046 and 047 (source rows), applied on MAMP and the server.
- [x] `COUNTRY_TAX_YEARS`, `COUNTRY_WORDING` and `COUNTRY_TEXT_RULES` entries, and `docs/house-style/ie.md` (provisional).
- [x] Slugs checked while building page 15 (`minimum-wage-ireland` was free).
- [x] Reference page built: page 15, minimum wage (see the build log).
- [x] **Ireland switched on** (3 December, migration 048) with one page, on Richard's instruction.
- [ ] Write the remaining 16 launch pages in the order under "Order of work".

## Decisions waiting

1. **Is this the next country after the US, Canada and New Zealand, and how many pages at launch?** The plan proposes 17. The drip runs 2 a day across all countries, so a new country joins the same queue (`docs/drip-rules.md`).
2. **`gov.ie` on the allowlist.** `gov.ie` is the single portal for every department, so allowing it admits all of them, like `govt.nz` for New Zealand. The Department of Social Protection pages and the rates booklet live there, and the booklet is on the `assets.gov.ie` subdomain. Options: allow `gov.ie` as a whole, or allow only `assets.gov.ie` plus `citizensinformation.ie` for rates and accept slightly weaker sourcing. **Recommend allowing `gov.ie`.** It is one government's own portal, and the alternative leaves welfare pages resting on a secondary summary.
3. **Citizens Information as a primary source.** It is a statutory body (the Citizens Information Board) and reads cleanly, but it summarises other departments. Rule proposed: use it for rules and rates only when Revenue or gov.ie cannot be read, and read the primary page too whenever both exist.
4. **Spelling and style.** Irish English follows British spelling. Proposed: as the UK file, "€" written bare as the sources do, dates as "1 January 2027". Irish-language names (Revenue's "Coimisinéirí Ioncaim", "Dáil", "Oireachtas") only where an official page uses them.
5. **Ireland and Northern Ireland.** The UK pages already cover Northern Ireland. Every Irish page must say "Ireland" or "the Republic of Ireland" at first use and never "Irish" for Northern Ireland topics. Decide whether each page carries a one-line note pointing to the UK page for Northern Ireland.
6. **Category names.** Proposed: Tax; Savings & Investments; Pensions & Retirement; Mortgages & Property; Work & Benefits. (Categories belong to one country, so Ireland can name its own.)
7. **Rate page.** The ECB key interest rate (page 8). Ireland has no national central-bank rate of its own, because monetary policy is the ECB's. Decide if it is a launch page: it needs the 42-day check, the no-rising-or-falling rule, and the ECB's meeting calendar read live.
8. **Drip pace.** Start the Irish drip alongside the others or hold until New Zealand and the US second waves finish?

## The launch set: 17 pages proposed (18 listed; page 14 is held back, see its row)

Fact keys would start `ie_`. Slugs are proposed. **Read** is the result of the 3 December test from the Mac. **Dated wording** marks a page
where search summaries suggested a recent or announced change (the Budget for 2027, announced in October 2026, and measures said to start on
7 October 2026 or 1 January 2027). **Treat all of that as a lead, not a fact**: read the live page and write only what it states.

### Tax (6 pages)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 1 | **Income tax rates and bands** `income-tax-rates-and-bands-ireland` | Anchor tax page | Standard and higher rates, standard rate cut-off point for a single person and for couples | `https://www.revenue.ie/en/jobs-and-pensions/calculating-your-income-tax/how-income-tax-is-calculated.aspx` | OK | Each Budget, normally 1 January. **Dated wording.** |
| 2 | **Income tax credits** `income-tax-credits-ireland` | Credits, not allowances, are how Irish tax works. Personal, employee and earned income credits, and others | Credit amounts | `https://www.citizensinformation.ie/en/money-and-tax/tax/income-tax-credits-and-reliefs/introduction-to-income-tax-credits-and-reliefs/` plus a Revenue credits page (**address to find**) | CI OK, Revenue page not yet found | Each Budget. **Dated wording** |
| 3 | **Universal Social Charge (USC)** `universal-social-charge` | An Irish-only tax with its own bands | USC rates and the band limits | `https://www.revenue.ie/en/jobs-and-pensions/usc/index.aspx` (tested earlier) and `https://www.citizensinformation.ie/en/money-and-tax/tax/income-tax/universal-social-charge/` | OK | Each Budget. **Dated wording** |
| 4 | **PRSI contribution rates** `prsi-contribution-rates` | Social insurance, the UK National Insurance equivalent | Class A employee and employer rates, the weekly earnings thresholds | `https://www.citizensinformation.ie/en/social-welfare/irish-social-welfare-system/social-insurance-prsi/paying-social-insurance/`; the Department of Social Protection's PRSI guide is a PDF on `assets.gov.ie` (**address to confirm and test**) | CI OK, PDF not tested | Rates change on dates inside the year, not only 1 January. **Dated wording** |
| 5 | **Capital gains tax** `capital-gains-tax-ireland` | The rate and the yearly exemption | CGT rate, annual exempt amount | `https://www.revenue.ie/en/gains-gifts-and-inheritance/transfering-an-asset/how-to-calculate-cgt.aspx` | OK | Budget. **Dated wording: a rate change from 7 October 2026 was reported, with the old rate still applying before it. Write both only if the page states them** |
| 6 | **Local Property Tax** `local-property-tax` | A yearly tax on homes with valuation bands | Valuation bands, the rate | `https://www.revenue.ie/en/property/local-property-tax/valuing-your-property/valuation-bands-rates.aspx` | OK | Revenue revalues on a multi-year cycle. **Check which cycle the page states** (the archived pages for earlier cycles stay online) |

Subcategories: Income tax (1, 2, 3), Social insurance (4), Capital taxes (5, 6).

### Savings and investments (2 pages)

| # | Page and slug | Why it is in | Planned figures | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 7 | **Deposit Guarantee Scheme** `deposit-guarantee-scheme-ireland` | Like UK FSCS and AU Financial Claims Scheme | Protected amount per person per institution | `https://www.centralbank.ie/consumer-hub/deposit-guarantee-scheme` | OK | Rarely |
| 8 | **ECB key interest rates** `ecb-interest-rates` (**the rate page**) | Euro-area policy rate that drives Irish mortgages and savings. Decision 7 | ECB main refinancing rate, deposit facility rate | `https://www.ecb.europa.eu/stats/policy_and_exchange_rates/key_ecb_interest_rates/html/index.en.html` | OK | At the ECB's scheduled meetings (read the calendar live). Rate-page rules apply: no rate in any field, no rate placeholder, nothing about rising or falling |

Subcategory: Savings and interest rates (7, 8). A DIRT (deposit interest tax) page is second wave.

### Pensions and retirement (2 pages)

| # | Page and slug | Why it is in | Planned figures | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 9 | **State Pension (Contributory)** `state-pension-contributory` | The public pension, like UK State Pension and AU Age Pension | Pension age, maximum weekly rate, the contributions needed, rate for a qualified adult | `https://www.citizensinformation.ie/en/social-welfare/older-and-retired-people/state-pension-contributory/` and `https://www.gov.ie/en/service/e6f908-state-pension-contributory/` | Both OK. **The rates booklet PDF came back empty, so the weekly rate has to come from a readable page.** **Trap: search showed one gov.ie rates page still carrying the previous year's maximum**, so never take a rate from a page without its date | Each January (Budget). **Dated wording: 2027 rate is announced, not paid** |
| 10 | **Auto-enrolment (MyFutureFund)** `myfuturefund-auto-enrolment` | New workplace pension, like UK auto-enrolment and AU super guarantee | Employee, employer and State contribution rates by year of membership, earnings band, eligible ages | `https://www.citizensinformation.ie/en/money-and-tax/personal-finance/pensions/auto-enrolment/` (OK). The scheme's own site `myfuturefund.ie` came back **almost empty** (JavaScript), so look for the same figures on a gov.ie page | CI OK, own site unreadable | **Search summaries showed two official sources disagreeing on the year each rate is reached. Read the page and the gov.ie handbook and state only what both agree on** |

Subcategories: State pension (9), Workplace pensions (10).

### Mortgages and property (4 pages)

| # | Page and slug | Why it is in | Planned figures | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 11 | **Help to Buy** `help-to-buy-ireland` | A refund of tax paid, for first-time buyers of new homes | Maximum refund, percentage of the price, property value limit, end date | `https://www.revenue.ie/en/property/help-to-buy-incentive/how-much-can-you-claim.aspx` | OK | **Dated wording: a higher cap from 7 October 2026 was reported, with the earlier cap still covering earlier dates. The page may carry both. Search also showed a Revenue statistics page still quoting the original scheme.** Prefer the "how much can you claim" page |
| 12 | **First Home Scheme** `first-home-scheme` | Shared equity: the State and banks take a share for a first home | Maximum share funded, the lower share when combined with Help to Buy, price ceilings by area | `https://www.firsthomescheme.ie/about-the-scheme/eligibility/` | OK. **Where the ceiling table sits is not known, and ceilings were said to be reviewed during 2025. Read it live. It has many cards (one per area), so check the card count** | When the ceilings are reviewed |
| 13 | **Rent Tax Credit** `rent-tax-credit` | Irish-only credit for renters | Maximum credit for an individual and for a couple, the years it covers | `https://www.revenue.ie/en/personal-tax-credits-reliefs-and-exemptions/land-and-property/rent-credit/index.aspx` | OK | Budget. **Dated wording: a higher credit for 2027 was reported as announced, not yet law** |
| 14 | **SEAI home energy grants** `home-energy-grants-ireland` | Government grants for insulation and heat pumps. Not a tax page, but the highest-intent home topic | Grant amounts by measure | `https://www.seai.ie/grants/home-energy-grants/` (read from the Mac, **but HTTP 403 from the server on 3 December, so it cannot be a card source**) | **BLOCKED from the server.** Drop to the second wave unless another SEAI page or a gov.ie page reads | When SEAI revises grants. Drop first if the page is only a list of links |

Subcategories: First home buyers (11, 12), Renting (13), Energy grants (14).

### Work and benefits (4 pages)

| # | Page and slug | Why it is in | Planned figures | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 15 | **Minimum wage** `minimum-wage-ireland` (**the reference page**) | One source, no regional layer: settles `ie.md` first | Adult rate, the rates for under-20s as percentages and amounts | `https://www.citizensinformation.ie/en/employment/employment-rights-and-conditions/pay-and-employment/minimum-wage/` and the WRC poster on `workplacerelations.ie` (**poster address to test**) | CI OK | 1 January. **Dated wording: a 2027 rise was reported as recommended and then announced, but needing legislation. Write only the rate in force** |
| 16 | **Annual leave and public holidays** `annual-leave-ireland` | Fixed in law | Statutory weeks, calculation thresholds, number of public holidays | `https://www.workplacerelations.ie/en/what_you_should_know/leave/annual-leave/` and `https://www.citizensinformation.ie/en/employment/employment-rights-and-conditions/leave-and-holidays/annual-leave/` | Both OK. **Search showed one WRC guide giving a different public-holiday count from Citizens Information. Read both and check the legislation if they disagree** | Rarely |
| 17 | **Maternity Benefit** `maternity-benefit-ireland` | Like UK statutory maternity pay and AU Parental Leave Pay | Weeks paid, standard weekly rate, the PRSI contribution test | `https://www.gov.ie/en/department-of-social-protection/services/maternity-benefit/` and `https://www.citizensinformation.ie/en/social-welfare/families-and-children/maternity-benefit/` | Both OK. **Search showed older gov.ie pages carrying older rates** | January. **Dated wording: a 2027 rise was announced, not yet paid** |
| 18 | **Jobseeker's Benefit** `jobseekers-benefit-ireland` | The unemployment payment, including the newer pay-related benefit | Weekly maximum rate, duration by contributions, pay-related bands and durations | `https://www.gov.ie/en/service/1221b0-jobseekers-benefit/` and `https://www.citizensinformation.ie/en/social-welfare/unemployed-people/jobseekers-pay-related-benefit/` | Both OK. **Search showed an old gov.ie page and an old Citizens Information page with the previous rate. Two schemes sit side by side, so decide whether this is one page or two** | January. **Dated wording** |

Subcategories: Pay and leave (15, 16, 17), Government payments (18).

Rough count: about 60 to 80 figures, depending on pages 12 and 14. **Page 14 (SEAI grants) is blocked from the server: move it to the second wave unless it can be sourced elsewhere, which leaves 17 launch pages. If that is still too many, drop 8 (ECB rate) next.**

## What the source pages state (read 3 December 2026)

All 22 pages in migration 046 were read on 3 December 2026 with `scripts/read-source.php`, from the Mac. This section records what
each page states **in kind** and what is wrong or missing. **It holds no figure values**: values were seen, but they go into a CSV only
after the page is read again on the day the CSV is built. "Date" is the page's own date label, and that label is not always right.

| Page (publisher) | Kinds of figure it states | Date label |
|---|---|---|
| Revenue, how income tax is calculated | The two rates. A worked example for one year with the rate band and credits. **The rate band chart is a different page** | none |
| Revenue, USC overview | The income threshold below which no USC is due. **The rates are on a different page** | 12 Dec 2025 |
| Revenue, how to calculate CGT | The main rate and the other rates, the personal exemption, and a history table of earlier rates | none |
| Revenue, LPT valuation bands | All 19 bands and their basic charges, the rule above the top band, the local adjustment for every council (stated for the following year) | 27 Oct 2026 |
| Revenue, Help to Buy: how much can you claim | The maximum for each of the three periods, the 10% test, the income tax and DIRT test | labelled 1 Jan 2026 |
| Revenue, Rent Tax Credit | Maximum credit for a single person and for a jointly assessed couple, for the years the credit runs | labelled 1 Jan 2026 |
| gov.ie, State Pension (Contributory) | Maximum personal rate, qualified adult rates, contributions needed, the age | 5 Nov 2026 |
| gov.ie, Maternity Benefit | The weekly rate, the number of weeks, the PRSI test | 7 Oct 2026 |
| gov.ie, Jobseeker's Benefit | The full weekly rate, reduced rates by average earnings, the adult increase, duration in months | 7 Oct 2026 |
| Central Bank, Deposit Guarantee Scheme | The protected amount per person per institution | none |
| ECB, key interest rates | The three key rates and the date each last changed. **Rate page: never type or placeholder the values** | none |
| First Home Scheme, eligibility | The maximum share (and the lower share with Help to Buy), the minimum deposit, the borrowing multiple, the minimum equity share. **Price ceilings are on a different page** | none |
| WRC, annual leave | Statutory weeks and the three calculation methods with their hour thresholds. **Public holidays are on a different page** | none |
| Citizens Information, tax credits | A table of credit amounts for two years, and the announced changes for the next year | none |
| Citizens Information, USC | The rates and band limits for the year, the exemption threshold, and an announced change for the next year | none |
| Citizens Information, PRSI | The Class A employee rate and its start date, the weekly threshold, the tapered credit, and the employer threshold | none |
| Citizens Information, State Pension (Contributory) | The same maximum as gov.ie, the deferral rates at later ages, the yearly average bands, and an announced change | none |
| Citizens Information, auto-enrolment | The contribution table by year of membership, the earnings test, the ages, and the cap on contributions | none |
| Citizens Information, minimum wage | The adult rate with its start date, the rates for under-20s and under-18s, and an announced change for the next year | none |
| Citizens Information, annual leave | The three methods. No public holidays on this page | none |
| Citizens Information, Maternity Benefit | The standard rate and an announced change | none |
| Citizens Information, Jobseeker's Pay-Related Benefit | The percentage and cap for each stage, the durations by contributions, the minimum payment | none |

### What this means for the plan

1. **Announced changes are not in force.** Citizens Information carries the Budget for 2027's increases to credits, the minimum wage, the State
   Pension, Maternity Benefit and the USC bands, all described as starting in January 2027. Cards hold only the figure in force today. Add each
   announced change to the key dates in `docs/TODO.md` for the January refresh (as Australia's 1 January 2027 refresh is).
2. **Revenue's date labels cannot be trusted.** The Help to Buy page is labelled as published on 1 January 2026 but already states the change
   that began on 7 October 2026. Check the content of a page, never its label, and record the date the page was read in the card note.
3. **The pages that read are not always the pages that hold the figure.** See the next list.
4. **No conflict was found between gov.ie and Citizens Information on the pages read.** The out-of-date figures that a web search suggested did
   not appear on these 22 pages, but they exist elsewhere on the same sites, so a source address must be chosen page by page.
5. **Rate page:** the ECB page states the rates, but page 8 must not type them, and a placeholder is not allowed on a rate page (core.md, section 2).
6. **Reference page:** minimum wage (page 15) reads cleanly from Citizens Information, but the WRC poster, which would be the primary source,
   has not been tested.

### Figures not on the pages we have: found (3 December 2026)

Each missing page below was found, read from the Mac and the server, and added in migration 047. Reading a page now does not replace
reading it again on the day a CSV is built.

| Page in the plan | Page found (migration 047) | What it states |
|---|---|---|
| 1 Income tax rates and bands, 2 Income tax credits | Revenue, "Tax rates, bands and reliefs" (`https://www.revenue.ie/en/personal-tax-credits-reliefs-and-exemptions/tax-relief-charts/index.aspx`) | Rate bands for each personal circumstance and the credits, for 2022 to 2026, with a note that the Budget for 2027 was announced on 6 October 2026. **It also settles the earlier conflict**: a single-person band quoted from Revenue's Ready Reckoner is the announced 2027 band, not the one in force |
| 3 USC | Revenue, "Standard rates and thresholds of USC" (`https://www.revenue.ie/en/jobs-and-pensions/usc/standard-rates-thresholds.aspx`) | The USC bands for 2022 to 2026, **written as band widths** (first, next, next, balance), not cumulative limits. Citizens Information writes the cumulative limits, so a card must say which it holds |
| 4 PRSI | gov.ie, "PRSI Class A rates" (`https://www.gov.ie/en/department-of-social-protection/publications/prsi-class-a-rates/`) | Class A rates and weekly bands before and after 1 October 2026, for employee and employer. Updated 10 June 2026 |
| 12 First Home Scheme | `firsthomescheme.ie`, "Property price ceilings" (`https://www.firsthomescheme.ie/about-the-scheme/property-price-ceilings/`) | A ceiling for each local authority for houses, apartments and self-builds, grouped by amount, with the line that ceilings are reviewed regularly. **No date on the page.** Many cards, so check the card count. Whether the ceilings need county sub-region codes is open (migration 045 added none) |
| 16 Annual leave | WRC, "Public holidays" (`https://www.workplacerelations.ie/en/what_you_should_know/public-holidays`) | The ten public holidays and the 2026 dates, the employer's four options, the part-time rule. **It settles the nine versus ten conflict**: the page lists ten |
| 15 Minimum wage | WRC, "National minimum wage" (`https://www.workplacerelations.ie/what_you_should_know/hours-and-wages/national-minimum-wage/`) | The adult rate and the age-based rates with their percentages. Updated 2 January 2026. Now a primary source for the reference page |
| 7 Deposit Guarantee Scheme | Central Bank, "What compensation schemes protect consumers of authorised firms" (`https://www.centralbank.ie/consumer-hub/explainers/what-compensation-schemes-protect-consumers-of-authorised-firms`) | The protected amount per person per institution. **No date on this page either**, so the card note records the date it was read |

Not usable: the WRC minimum wage poster and the 2026 PRSI contribution rates guide (both PDFs read as almost empty), and an older WRC
minimum wage address (HTTP 404). Revenue's "what is a tax rate band" page reads but states no figures.

Still open from the list above: page 4's PRSI figures now have a primary source, and page 15's reference page can cite the WRC. Nothing else
from the original gap list is outstanding. The Citizens Information rows from migration 046 stay as a cross-check, not a primary source.

## Second wave (not in the launch set)

DIRT and exit tax, Stamp duty, Capital Acquisitions Tax (gift and inheritance thresholds), Child Benefit, Parent's Leave and Parent's Benefit, Illness Benefit, Pension tax relief and the PRSA limits, Mortgage lending rules (the Central Bank's loan-to-income limits), RTB rent increase rules (`https://www.rtb.ie/` reads, a specific page was not found), the Fuel Allowance and other energy payments. All unresearched.

## Things that differ from the UK and the other countries

1. **Calendar tax year.** No change to the `{tax_year}` logic: `'IE' => ['month' => 1, 'day' => 1, 'style' => 'single']`.
2. **Euro.** Currency `EUR`, locale `en-IE`. The fetcher must handle the "€" sign and thousands commas as the other countries do.
3. **Credits, not allowances.** Irish income tax is calculated as tax at 20% and 40% less credits, with no personal allowance. House style should say credits and never "allowance".
4. **Three charges on pay.** Income tax, USC and PRSI. Each has its own page, and no page may call USC or PRSI "tax" without saying which. (They are not all in one pay line in the sources.)
5. **No national rate, no regional layer.** There are no states or provinces. Local property tax has a local-authority adjustment, which the page must handle in words only if its source states it.
6. **Budget timing.** The Budget is in October and most measures start on 1 January, but some start on the day of the Budget or on other dates. **Almost every page in this plan has a "dated wording" risk right now**, since the Budget for 2027 was announced a few weeks before this was written. Build every page against live pages and note exact start dates, and expect a January refresh like Australia's 1 January 2027 one (`docs/TODO.md` key dates).
7. **Stale official pages are common.** Search showed old gov.ie rate pages and one Revenue statistics page still carrying earlier figures. The live-read rule exists for exactly this: read the dated page, and when two official pages disagree, record both in the card note and ask.
8. **Not readable, from the Mac or the server (tested 3 December).** The `assets.gov.ie` booklet PDF (2026 rates of payment) and `myfuturefund.ie` return almost no text, and `seai.ie` returns HTTP 403 from the server. None can be a card source until another way is found.

## Slugs

Subject slugs are unique across all countries. Rule used: a plain descriptive slug, with `-ireland` added where the subject is generic.
Run this on the local database before importing anything. Any row it returns needs a different Irish slug:

```
SELECT slug, status FROM subjects WHERE slug IN (
  'income-tax-rates-and-bands-ireland','income-tax-credits-ireland','universal-social-charge',
  'prsi-contribution-rates','capital-gains-tax-ireland','local-property-tax',
  'deposit-guarantee-scheme-ireland','ecb-interest-rates','state-pension-contributory',
  'myfuturefund-auto-enrolment','help-to-buy-ireland','first-home-scheme','rent-tax-credit',
  'home-energy-grants-ireland','minimum-wage-ireland','annual-leave-ireland',
  'maternity-benefit-ireland','jobseekers-benefit-ireland');
```

Public addresses would be `/ie/<category>/<subcategory>/<slug>/`. Take the real address from the sitemap, never from the slug.

## The jurisdiction row

A migration (**045**, done), modelled on `022_australia_jurisdiction.sql`. No semicolons in comments or text.

| Column | Value |
|---|---|
| `code` | `IE` |
| `name` | Ireland |
| `url_prefix` | `ie` |
| `currency_code`, `locale` | `EUR`, `en-IE` |
| `tax_year_start_month`, `tax_year_start_day` | 1, 1 (must agree with `COUNTRY_TAX_YEARS`) |
| `is_active` | 0 at first (045), set to **1** on 3 December 2026 (048) |
| Sub-regions | None |

## The source allowlist

`FACT_SOURCE_ALLOWLIST` in `includes/fact-writer.php` is a code change and **needs Richard's approval before any edit**. It must come before any reference source.

| Domain | Needed for | Status |
|---|---|---|
| `revenue.ie` | Pages 1, 3, 5, 6, 11, 13 (and 2) | **Needed.** Reads from the Mac |
| `citizensinformation.ie` | Pages 2, 3, 4, 9, 10, 15, 16, 17, 18 | **Needed** (decision 3). Reads |
| `gov.ie` (and `assets.gov.ie`) | Pages 9, 17, 18, PRSI guide, rates booklet | **Needed** (decision 2). Pages read, booklet PDF empty |
| `centralbank.ie` | Page 7 | **Needed.** Reads |
| `ecb.europa.eu` | Page 8 | **Needed if page 8 stays.** Reads |
| `firsthomescheme.ie` | Page 12 | **Needed.** Reads |
| `workplacerelations.ie` | Pages 15, 16 | **Needed.** Reads |
| `seai.ie` | Page 14 | **Not usable yet**: HTTP 403 from the server (reads from the Mac) |
| `rtb.ie` | Second wave | Not needed at launch. Home page reads |
| `myfuturefund.ie` | Page 10 | **Not usable yet**: page text comes back empty from the Mac and the server |

## Order of work

1. Richard approves the plan and the decisions above.
2. Re-run `check-source-access.php` on the server (needs Richard's OK).
3. Allowlist change, migration, `COUNTRY_TAX_YEARS` and `COUNTRY_WORDING` entries, `ie.md` house style.
4. Build page 15 (minimum wage) first as the reference page, then the tax pages, then the rest. One commit per page, as the other countries.
5. Import as hidden drafts on MAMP, triage, review, then the server. Launch with `is_active = 1` on the `IE` row and the global drip.

## Build log

**3 December 2026**
- Migrations 045 to 048 written and applied on MAMP and the server (country row hidden, 29 source rows, launch). Commits `6da323a`, `4a82295`, `89fc54b` and `738aa1b`.
- Code: `COUNTRY_WORDING`, `COUNTRY_TAX_YEARS`, `COUNTRY_TEXT_RULES` for `IE`; `ie.md` house style; `workplacerelations.ie` (and, later that day, `revenue.ie` and `gov.ie`) on the allowlist.
- **Page 15, Minimum Wage (`minimum-wage-ireland`, subject 253).** Four rates read live from the WRC page (adult, under 20, under 19, under 18, effective 1 January 2026), about 690 words, four sections. Page text triage clean except fixed-in-law percentages. Previewed and approved by Richard on MAMP, committed in `335f9a5`, imported on the server (facts: 4 created, page text filled), stamped reviewed ("was: never"). Pinned in the global drip.
- **Launch with one page, on Richard's instruction.** `is_active = 1` on the `IE` row (migration 048, `738aa1b`). Preflight on MAMP: `/ie/` 200, draft page 404, no Irish URLs in the sitemap. Live: `/ie/` 200, the page 404 until the drip publishes it. It is fourth in the queue behind three pinned NZ and US pages, due about 5 December 2026 at 10:45 UTC.
- **Five tax pages (3 December, evening)**, all Revenue sources read live that day, `revenue.ie` added to the allowlist (`490b538`): Income Tax Rates and Bands (subject 254, 7 cards), Income Tax Credits (255, 9 cards), Universal Social Charge (256, 12 cards), Capital Gains Tax (257, 6 cards) and Local Property Tax (258, 11 cards). Category Tax, subcategories Income Tax and Capital Taxes. Slugs `income-tax-rates-and-bands-ireland`, `income-tax-credits-ireland`, `universal-social-charge`, `capital-gains-tax-ireland` and `local-property-tax`. Text 267 to 476 words each. Several rewording passes cleared the near-copy check. Triage leaves only typed fixed-in-law figures (52, 12 and 70). Previewed and approved by Richard on MAMP, committed one page per commit (`08a0a04`, `a45caa7`, `2fa491f`, `746bddb`, `4d78e71`), imported on the server (facts then page text), stamped reviewed ("was: never"). Queued in the drip behind the pinned pages, due 5 to 9 December. Extra Revenue pages used: Employee Tax Credit, Earned Income Credit, USC reduced and other rates. Home Carer Tax Credit and Single Person Child Carer Credit are listed from the chart only, because their own pages were not found.
- **Three more pages (3 December, later)**: Help to Buy (subject 259, 6 cards), Rent Tax Credit (260, 3 cards) and Annual Leave and Public Holidays (261, 8 cards). The first two are in a new category, Mortgages & Property (subcategories First Home Buyers and Renting). Annual leave is under Work & Benefits, Pay and Leave. Slugs `help-to-buy-ireland`, `rent-tax-credit` and `annual-leave-ireland`. Sources, all read live that day: Revenue's Help to Buy how-much and who-can-claim pages (overview and before-you-apply for the text), Revenue's Rent Tax Credit pages (how much, qualifying conditions, how to claim), the WRC annual leave and public holidays pages. Text 465, 488 and 580 words. Help to Buy uses the cap that began on 7 October 2026 (the earlier cap is the card's previous value). The word 'new' trips triage, so the text says 'newly built'. The Rent Tax Credit page does not state the extra conditions for a main home, a second home or a child's home. The public holiday dates for 2026 are not typed. Triage leaves only fixed dates (31, and 13, 17, 25, 26). Previewed and approved by Richard, committed one page per commit (`dca5c5f`, `2d7f3be`, `2a746b1`), imported on the server and stamped reviewed ("was: never"). Drip: due 2 February 2027 (annual leave), 3 February (Help to Buy) and 20 February (Rent Tax Credit), because the drip ranks them behind pages with search demand.
- **Four gov.ie pages (3 December, later still)**, after Richard approved `gov.ie` for the code allowlist (`9a3db04`): PRSI Contribution Rates (subject 262, 8 cards; Tax, Social Insurance), State Pension (Contributory) (263, 8 cards; new category Pensions & Retirement, State Pension), Maternity Benefit (264, 5 cards; Work & Benefits, Pay and Leave) and Jobseeker's Benefit (265, 20 cards; Work & Benefits, new subcategory Government Payments). All figures read live from gov.ie: the PRSI Class A rates page, the State Pension and Maternity Benefit service pages, and the Jobseeker's Benefit and Jobseeker's Pay-Related Benefit pages. The PRSI cards hold the rates from 1 October 2026, with the earlier rates as previous values. The Jobseeker's page covers both the Pay-Related Benefit (people fully unemployed after 28 March 2025) and Jobseeker's Benefit (part-time and similar workers), and leaves out the child rates and the self-employed benefit. A web search said the Jobseeker's Benefit rate was 244 on one gov.ie page, but both gov.ie addresses read live showed 254, so the search summary was wrong. Citizens Information is not on the allowlist, so it was not used. Text 290 to 450 words. Several reword passes cleared the near-copy check, except that the last PRSI check could not complete because gov.ie answered HTTP 405. Previewed and approved by Richard, committed one page per commit (`a457b28`, `f1f9cd3`, `2602739`, `47b4756`), imported on the server and stamped reviewed ("was: never"). Drip: due 19 December (PRSI) to 31 January 2027 (State Pension). The drip slots had moved to 8 hours apart by then.
- Not done: the other 4 launch pages (Deposit Guarantee Scheme needs `centralbank.ie`, the ECB rate page needs `ecb.europa.eu`, the First Home Scheme needs `firsthomescheme.ie`, and the MyFutureFund and SEAI pages cannot be read), the open decisions, the AI check on the thirteen written pages (not run, costs money) and the nightly check for Ireland.

**4 December 2026 (17 more pages, built in three batches on MAMP, committed locally, not yet pushed, deployed or imported on the server)**
- Batch 1: Deposit Interest Retention Tax (DIRT), Stamp Duty, Capital Acquisitions Tax, VAT Rates, Child Benefit, Illness Benefit. Batch 2: Carer's Allowance, Disability Allowance, Fuel Allowance, Working Family Payment, Rent-a-Room Relief, Pension Tax Relief. Batch 3: Health Expenses Relief, Statutory Sick Leave, Redundancy Payments, Parent's Benefit, Paternity Benefit. Files are `ie-14` to `ie-30` (cards), `page-text-IE-<slug>-2026-12-04.csv` and `reference-sources-ie-*-2026-12.csv` in `data/imports/`.
- All sources were on the existing allowlist (`revenue.ie`, `gov.ie`, `workplacerelations.ie`), all read live on 4 December. New subcategories: Tax (Savings Tax, Gifts and Inheritance, VAT, Rental Income, Tax Reliefs), Mortgages & Property (Buying Property), Pensions & Retirement (Workplace Pensions), Work & Benefits (Families and Children, Disability and Caring, Household Supports, Ending a Job).
- Triage: near-copy check clean on all 17 apart from fixed dates and form numbers. Not run: the AI check and the nightly check for Ireland. Not stamped reviewed (Richard reviews them live).
- Known source quirks: the VAT percentages come from Revenue's table of historical rates (latest row 1 January 2025) because the per-rate pages state no percentage. The WRC Statutory Sick Leave page was last updated 9 April 2025, so the number of days is cited to the gov.ie Illness Benefit page. The Paternity Benefit page words its application deadline two ways, so the text leaves it out. Every figure in force until the Budget for 2027 starts is the figure the page states now. The January 2027 refresh list needs these 17 added.
- Still not built from the launch plan: Deposit Guarantee Scheme, ECB key interest rates, First Home Scheme (domains not on the allowlist), MyFutureFund and SEAI grants (sources unreadable).

**4 December 2026 (the last four launch pages, after Richard allowed the other domains)**
- `centralbank.ie`, `ecb.europa.eu`, `firsthomescheme.ie` and `citizensinformation.ie` added to `FACT_SOURCE_ALLOWLIST` (`includes/fact-writer.php`). Pages: Deposit Guarantee Scheme (`deposit-guarantee-scheme-ireland`, 1 card), ECB Key Interest Rates (`ecb-interest-rates`, the rate page: 3 cards checked every 42 days, no rate in any text field), First Home Scheme (`first-home-scheme`, 16 cards including 8 price ceiling cards grouped by amount) and MyFutureFund Auto-Enrolment (`myfuturefund-auto-enrolment`, 16 cards). Files `ie-31` to `ie-34`. Triage clean apart from fixed ages.
- Quirks: the Deposit Guarantee Scheme rests on two thin Central Bank pages (the scheme's own site `depositguarantee.ie` is richer but not on the allowlist). gov.ie states the auto-enrolment earnings test as 'more than' in one place and 'or more' in another, so the text gives the figure without the comparison; the contribution rates come from Citizens Information, with the ages and the pay threshold cross-checked on gov.ie. The rates booklet and `myfuturefund.ie` are still unreadable, but not needed.
- Still not built: SEAI home energy grants (`seai.ie` returns HTTP 403 from the server). That is the last launch page in the plan.

**7 December 2026 (20 more pages, four batches of five, on MAMP, committed one page per commit, not yet pushed, deployed or imported on the server)**
- Batch 1 (gov.ie benefits, `ie-35` to `ie-39`): State Pension (Non-Contributory), Invalidity Pension, One-Parent Family Payment, Domiciliary Care Allowance, Bereaved Partner's (Contributory) Pension. Batch 2 (Revenue tax, `ie-40` to `ie-44`): Remote Working Relief, Principal Private Residence Relief, Retirement Relief, Revised Entrepreneur Relief, Tax on Social Welfare Payments. Batch 3 (`ie-45` to `ie-49`): Back to School Clothing and Footwear Allowance, Household Benefits Package, Jobseeker's Allowance, Parental Leave (WRC), Central Bank Mortgage Measures. Batch 4 (`ie-50` to `ie-54`): Charitable Donation Relief, Blind Pension, Carer's Benefit, Adoptive Benefit, Maternity Leave (WRC for the weeks, Citizens Information for the detail). Ireland now has 54 pages written.
- Files: `ie-35` to `ie-54` (cards), `page-text-IE-<slug>-ireland-2026-12-07.csv`, and reference sources for State Pension (Non-Contributory), Remote Working Relief, Principal Private Residence Relief, Retirement Relief, Tax on Social Welfare Payments, Mortgage Measures and Maternity Leave. All sources were on the allowlist and read live on 7 December.
- New subcategory: Tax, Tax Reliefs already existed; Mortgage Measures uses Mortgages & Property, Buying Property (its description talks about tax, so reword it if it reads oddly). No new category.
- Triage: no program findings beyond fixed legal figures. The near-copy check is at 67% or below on every page, with a few lines of 60 to 66% that are official name lists or legal definitions.
- Gotchas: Carer's Benefit first used `ie_cb_*` keys, which are Child Benefit's. The import overwrote `ie_cb_rate` on MAMP before it was caught. Carer's Benefit keys are `ie_carb_*`. Always run a duplicate-key check over `ie-*.csv` before importing a batch. Carer's Benefit leaves out the earnings limit, because gov.ie words it as '€625 ... From July 2026, this will be €1000'. The Parental Leave page leaves out the 18-week figure for the two-period option, which the WRC page words ambiguously. The Revenue Retirement Relief and Principal Private Residence Relief pages carry worked examples at old rates, which were not used. The Mortgage Measures page leaves out the loan-to-value bridging exemption, because the FAQ text cut off before stating it.
- Not built from the second wave: RTB rent rules, SEAI grants (`seai.ie` blocked from the server), Employment Investment Incentive, Medical Card and other HSE pages (`hse.ie` is not on the allowlist).

