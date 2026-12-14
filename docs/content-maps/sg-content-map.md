# Singapore content map

Status: **plan approved by Richard on 5 December 2026 (Singapore as the next country, and `gov.sg` on the code allowlist). He did not answer the other decisions one by one, so the foundation follows the plan's recommendations and is marked provisional. The foundation is built and hidden: house style, code settings, `S$` unit, flag, allowlist, and migrations 054 (the `SG` country row, `is_active` 0) and 055 (20 source rows). No page is written yet.**
The plan lists **20 pages** (18 can be built from the sources read so far and are proposed as the launch set; 2 are held back, see their rows) and a second wave, in the
shape of `za-content-map.md` and `ie-content-map.md` (the templates). The tables hold **no figure values**: a value goes into a CSV only after it has been read off its official
source page on the day the CSV is built (`core.md`, `scripts/read-source.php`). Where a page's *kind* of figure is named, it is a label.

Why Singapore: it was proposed on 4 December 2026 as the next country after South Africa. English is the main language of government and business, the sources are clear,
static government pages that read from both machines, it is one jurisdiction with no regional layer, and its readers search high-value topics (CPF, income tax, property stamp
duties, HDB grants). The audience is smaller than South Africa's. The traffic and ranking reasons are judgements, not search-volume data. Check Search Console for the existing
pages before committing if the choice is still open.

How the sources were found: addresses came from web search results and from a first test on 4 December 2026 (the IRAS, CPF and Ministry of Manpower pages). They were then
**tested with `scripts/check-source-access.php` from the Mac and from the server the same day** and read with `read-source.php` for the kinds of figure they state. "Read"
below means the fetcher got a real page back. It does not mean a figure was checked. Search summaries also quoted figures. They are **not recorded here**, and several are
**unverified until the page itself is read**.

## What already exists in code for Singapore

| Where | What is there |
|---|---|
| `includes/placeholders.php`, `COUNTRY_TAX_YEARS` | `SG`: month 1, day 1, style `single` (the year of the income, as the US, Canada and Ireland). Added 5 December 2026. Each tax page names the Year of Assessment in its first sentence |
| `includes/functions.php`, `COUNTRY_WORDING` | `SG`: short "Singapore", adjective "Singapore", sources "IRAS, the CPF Board and the Ministry of Manpower" |
| `includes/text-checks.php`, `COUNTRY_TEXT_RULES` | `SG`: eight provisional rules (em dash, ordinal dates, comma between month and year, double quotes, whole dollars with ".00", "SGD" or "Singapore dollars" before a figure, a bare `$` before a figure, a space as the thousands separator). Tested on fourteen cases |
| Currency unit | `S$` added to the money units in `formatFactValue()` and the fact type detector (values show as S$20,000) |
| `jurisdictions` row and sources | Migration 054 (the row, hidden) and 055 (20 source rows), applied on MAMP |
| `FACT_SOURCE_ALLOWLIST` | `gov.sg` (which admits `iras.gov.sg`, `cpf.gov.sg`, `mom.gov.sg`, `mof.gov.sg`, `hdb.gov.sg` and `govbenefits.gov.sg`). `sdic.org.sg` was added on 5 December 2026 |
| Flag | `public/assets/img/flags/sg.svg` (circle-flags, MIT), noted in `public/assets/fonts/LICENSES.txt` and `docs/design-style.md` |
| House style | `docs/house-style/sg.md` (draft, listed in `core.md`) |
| Slugs | Generic slugs are taken by other countries, so Singapore needs a `-singapore` suffix on generic subjects |

## To do

`[x]` done, `[ ]` still to do. Last updated 5 December 2026 (after approval).

- [x] Test the main official sites from the Mac and the server (4 December): IRAS, the CPF Board, the Ministry of Manpower, the Ministry of Finance, the government benefits site and
      SDIC all read, from both machines. **16 of 20 addresses in the second round read from both. Not readable from either machine: three CPF "service/article" pages (the Enhanced
      Retirement Sum, the Basic Retirement Sum and the monthly payouts pages) and the HDB flat and grant eligibility page.**
- [x] Read the key pages with `read-source.php` (4 December): see "What the source pages state" below.
- [x] **Richard approved Singapore as the next country and `gov.sg` on the allowlist (5 December).** The other decisions follow the plan's recommendations, provisionally.
- [x] Allowlist change: `gov.sg` only (5 December).
- [x] Migrations 054 (jurisdiction row, hidden) and 055 (20 source rows), applied on MAMP. **Not yet on the server (waits for the push).** The launch migration comes later (next free number 056).
- [x] `COUNTRY_TAX_YEARS`, `COUNTRY_WORDING` and `COUNTRY_TEXT_RULES` entries, the `S$` unit, `docs/house-style/sg.md`, the `sg.svg` flag and the line in `core.md`'s style list.
- [ ] Run the slug collision query (below) on MAMP.
- [x] The 17 launch pages are written, imported on MAMP and on the server, and committed one per page (5 December). See the build log.
- [ ] **Launch:** `is_active = 1` on the `SG` row (a migration, next free number 056), once Richard says.
- [ ] Deposit insurance (needs `sdic.org.sg`), and the rate and HDB pages if readable sources are found.

## Decisions (go-ahead and allowlist approved by Richard on 5 December 2026, the rest provisionally following the recommendations)

1. **Decided: Singapore is the next country, with the 18 buildable pages as the launch set.** **Is Singapore the next country, and how many pages at launch?** The plan proposes the 18 buildable pages. The drip now runs 3 a day across all countries, so a new country joins the
   same queue (`docs/drip-rules.md`).
2. **Decided: `gov.sg` now (done), `sdic.org.sg` when page 13 is built.** **Domains on the allowlist.** Every Singapore government agency site (`iras.gov.sg`, `cpf.gov.sg`, `mom.gov.sg`, `mof.gov.sg`, `hdb.gov.sg`, `govbenefits.gov.sg`) is a subdomain of
   `gov.sg`, so **allowing `gov.sg` once admits them all**, as `gov.ie` and `gov.za` do. `sdic.org.sg` (the Singapore Deposit Insurance Corporation, a statutory body) is separate.
   **Recommend `gov.sg` now, and `sdic.org.sg` when page 13 is built.**
3. **Provisionally the calendar year of the income, in the single style (done).** **Tax year style.** The rates and reliefs are labelled by Year of Assessment (for example "YA 2027"), which is the year after the income was earned. Options: write the year of the
   income (2026) with `COUNTRY_TAX_YEARS` set to a calendar year in the single style, and say "Year of Assessment 2027, for income earned in 2026" on first mention; or write the
   YA as the page's year. **Recommend the calendar year of income in the single style, with the YA named in the first sentence of each tax page**, so `{tax_year}` agrees with the
   other calendar-year countries.
4. **Provisionally `S$` with a comma, British spelling (done).** **Writing amounts.** The sources write "$20000" for Singapore dollars. Options: `S$` (the Singapore convention in international writing, and it separates these pages from the
   other dollar countries), or `$`. **Recommend `S$` in front of the numerals, with a comma, no cents on whole dollars, and the small code change above.** Spelling follows British English.
5. **Names.** Use the official name for each thing: the Inland Revenue Authority of Singapore (IRAS), the Central Provident Fund (CPF) and the CPF Board, Medisave, the Housing & Development
   Board (HDB), the Ministry of Manpower (MOM), the Supplementary Retirement Scheme (SRS), the Goods and Services Tax (GST), Buyer's Stamp Duty (BSD), Additional Buyer's Stamp Duty
   (ABSD), Seller's Stamp Duty (SSD), the Basic, Full and Enhanced Retirement Sums, CPF LIFE, the Silver Support Scheme, Government-Paid Maternity and Paternity Leave. Say "Singapore
   Citizen" and "Permanent Resident" as the sources do, with capitals.
6. **Category names.** Proposed: Tax; Savings & Investments; Pensions & Retirement; Mortgages & Property; Work & Benefits.
7. **Rate page.** CPF interest rates (page 19) are held back as a possible rate page. See its row. Singapore has no policy interest rate (the Monetary Authority of Singapore uses the
   exchange rate), so there is no central bank rate page.
8. **Regions.** Singapore has no states or provinces, so no sub-region rows are needed. Where a figure differs by flat type or area, the page says so.
9. **Drip pace.** Start the Singapore drip alongside the others, or hold until the second waves finish.

## The 20 pages listed (18 buildable, 2 held back)

Each row: the page, why it is in, the kinds of figure planned, the source address, whether it read, and when it changes.
Prefer the agency page over a news article. Where a news item or a parliamentary reply is the only source, say so in the card note.

### Tax (7 pages)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 1 | **Income tax rates** `income-tax-rates-singapore` | Anchor tax page | The resident bands (a band width and a rate for each) and the top rate | `https://www.iras.gov.sg/taxes/individual-income-tax/basics-of-individual-income-tax/tax-residency-and-tax-rates/individual-income-tax-rates` | OK. **Labelled "From YA 2024 onwards", so it has not changed for several years** | Each Budget. **Dated wording** |
| 2 | **Personal income tax reliefs** `tax-reliefs-singapore` | The reliefs, not allowances, decide the tax | Earned Income Relief by age, the CPF cash top-up relief maximum, the overall relief cap | `https://www.iras.gov.sg/taxes/individual-income-tax/basics-of-individual-income-tax/tax-reliefs-rebates-and-deductions/tax-reliefs/earned-income-relief` and the CPF cash top-up relief page in the same section | Both OK. **The personal income tax rebate was not found. Look again before writing "no rebate"** | Each Budget |
| 3 | **Goods and Services Tax (GST)** `gst-singapore` | The consumption tax | The prevailing rate and the dates of the earlier rates | `https://www.iras.gov.sg/taxes/goods-services-tax-(gst)/basics-of-gst/current-gst-rates` | OK | Budget |
| 4 | **Property tax** `property-tax-singapore` | Yearly tax on homes with owner-occupier and other rates | The owner-occupier annual value bands and rates, the non-owner-occupier rates | `https://www.iras.gov.sg/taxes/property-tax/property-owners/property-tax-rates` | OK. **The tables did not come out of the page text in the first read: find them before building** | Budget |
| 5 | **Buyer's Stamp Duty (BSD)** `buyers-stamp-duty-singapore` | The tax on every property purchase | The bands and rates for residential property, the top rate | `https://www.iras.gov.sg/taxes/stamp-duty/for-property/buying-or-acquiring-property/buyer's-stamp-duty-(bsd)` | OK | Budget. **Dated wording** |
| 6 | **Additional Buyer's Stamp Duty (ABSD)** `additional-buyers-stamp-duty-singapore` | A large cost for second homes and for foreigners | Rates by buyer type and by number of residential properties | `https://www.iras.gov.sg/taxes/stamp-duty/for-property/buying-or-acquiring-property/additional-buyer's-stamp-duty-(absd)` | OK | When the Government changes it. **Dated wording** |
| 7 | **Seller's Stamp Duty (SSD)** `sellers-stamp-duty-singapore` | A charge on selling a home soon after buying it | The holding period and the rate for each year of it | `https://www.iras.gov.sg/taxes/stamp-duty/for-property/selling-or-disposing-property/seller's-stamp-duty-(ssd)-for-residential-property` | OK. **The page keeps a table for each earlier period, so use only the table for sales of homes bought on or after 4 July 2025** | When the Government changes it |

Subcategories: Income tax (1, 2), Consumption tax (3), Property taxes (4, 5, 6, 7).

### Savings and investments (1 page buildable, 1 held)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 13 | **Deposit insurance** `deposit-insurance-singapore` | What a bank failure protects | The insured amount per depositor for each scheme member | `https://www.sdic.org.sg/` | OK. **A home page: look for a deeper page that states the coverage and the separate cover for client accounts. Needs `sdic.org.sg`** | When the limit changes |
| 19 | **CPF interest rates** `cpf-interest-rates-singapore` (**held back**) | The rates people ask about | The rate on each account and the extra interest | `https://www.cpf.gov.sg/member/growing-your-savings/earning-higher-returns/earning-attractive-interest` | OK. **The Ordinary Account rate is reviewed every quarter and the page names the quarter, so this is a rate page: no rate typed or placeholder in any field, nothing on rising or falling, and the 42-day check (core.md, section 2)** | Quarterly |

### Pensions and retirement (4 pages)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 8 | **CPF contribution rates** `cpf-contribution-rates-singapore` | The payroll charge for every employee | Employee, employer and total rates by age group, the monthly wage ceiling | `https://www.cpf.gov.sg/employer/employer-obligations/how-much-cpf-contributions-to-pay` | OK. **The rate table is on the page. The wage ceiling was not found in the text: find the page that states it** | 1 January. **Dated wording** |
| 9 | **CPF retirement sums** `cpf-retirement-sums-singapore` | The target amounts at 55 | The Basic, Full and Enhanced Retirement Sums, and the estimated monthly payouts | `https://www.cpf.gov.sg/member/infohub/educational-resources/what-is-the-cpf-retirement-sum` | OK. **The dedicated CPF pages for each sum did not read. The Enhanced Retirement Sum rises each year, and the Basic and Full sums depend on the year a member turns 55: say so on the page. The year labels must be read from the page** | 1 January. **Dated wording** |
| 10 | **Supplementary Retirement Scheme (SRS)** `supplementary-retirement-scheme-singapore` | A tax-relief retirement account | The yearly contribution caps for citizens and for foreigners, the share of withdrawals that is taxable | `https://www.iras.gov.sg/taxes/individual-income-tax/basics-of-individual-income-tax/special-tax-schemes/srs-contributions` and `https://www.mof.gov.sg/news-resources/supplementary-retirement-scheme/` | Both OK. **The caps did not come out of the text in the first read: find them** | When the Government changes it |
| 11 | **Silver Support Scheme** `silver-support-scheme-singapore` | Quarterly cash for lower-income seniors | The payment range, the CPF limit at 55, the household income limit per person, the age | `https://www.mom.gov.sg/employment-practices/silver-support-scheme` | OK | When the Government changes it. **Dated wording** |

Subcategories: CPF (8, 9), Other retirement schemes (10), Support for seniors (11).

### Mortgages and property (1 page held)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 20 | **HDB housing grants** `hdb-housing-grants-singapore` (**held back**) | The biggest first-home subsidies | The grant amounts, the household income ceiling | the HDB flat and grant eligibility page | **BLOCKED.** The HDB page answers but the fetcher cannot read it from either machine. The older HDB addresses tested earlier also failed. Find a readable page (for example a CPF Board page on the housing grants) or drop to the second wave | Government announcements |

The stamp duties (5, 6, 7) and property tax (4) are in the Tax category because their sources are IRAS. Move them to Mortgages & Property if Richard prefers.

### Work and benefits (6 pages)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 14 | **Public holidays** `public-holidays-singapore` (**the reference page**) | Fixed list, one source, no regional layer: settles `sg.md` first | The number of public holidays and the dates for the year | `https://www.mom.gov.sg/employment-practices/public-holidays` | OK. **The page lists 2025 and 2026 dates. Check it shows the next year before the page is built** | Each year |
| 12 | **Annual leave and sick leave** `annual-leave-and-sick-leave-singapore` | Fixed in law (the Employment Act) | Days of annual leave in the first year and the yearly increase, the sick leave days for outpatient and hospital care | `https://www.mom.gov.sg/employment-practices/leave/annual-leave/eligibility-and-entitlement` and `https://www.mom.gov.sg/employment-practices/leave/sick-leave/eligibility-and-entitlement` | Both OK from the Mac (**not yet tested from the server**). **The annual leave table uses example dates from 2013 to 2016: read it as the rule, not as figures for a year** | Fixed in law, under review |
| 15 | **Maternity leave** `maternity-leave-singapore` | Government-paid leave | The weeks of Government-Paid Maternity Leave and of Employment Act leave, the service needed | `https://www.mom.gov.sg/employment-practices/leave/maternity-leave/eligibility-and-entitlement` | OK | When the Government changes it |
| 16 | **Paternity leave and shared parental leave** `paternity-leave-singapore` | Newer leave rules for fathers and couples | The weeks of paternity leave and of shared parental leave, the dates the rules started | `https://www.mom.gov.sg/employment-practices/leave/paternity-leave` and the shared parental leave page (**address to test**) | Paternity OK. **The page gives the entitlement by the child's date of birth. Dated wording** | When the Government changes it |
| 17 | **Childcare leave** `childcare-leave-singapore` | Paid days for parents | The days for a citizen child and for a non-citizen child | `https://www.mom.gov.sg/employment-practices/leave/childcare-leave/eligibility-and-entitlement` | OK | When the Government changes it |
| 18 | **Employment Pass qualifying salary** `employment-pass-singapore` | A high-interest topic for people moving to Singapore | The minimum monthly salary and the scoring threshold | `https://www.mom.gov.sg/passes-and-permits/employment-pass/eligibility` | OK. **The page says there are updates and holds the salary on a section that did not come out of the text: find it** | When MOM changes it. **Dated wording** |

Subcategories: Public holidays (14), Leave (12, 15, 16, 17), Work passes (18).

Singapore has **no national minimum wage** (the Government uses the Progressive Wage Model for certain jobs). Do not write a minimum wage page, and say so on the leave or pay pages if it comes up.

## What the source pages state (read 4 December 2026)

Kinds of figure only. "Date" is what the page itself says, which is not always right.

| Page (publisher) | Kinds of figure it states | Date label |
|---|---|---|
| IRAS, individual income tax rates | The resident rates from YA 2024 onwards, with the tax payable at each band, the top rate | none |
| IRAS, Earned Income Relief | The relief by age band, capped at earned income | for YA 2026 |
| IRAS, CPF cash top-up relief | The maximum for self and for family, the overall relief cap, the end of relief for matched top-ups | for YA 2026 |
| IRAS, SRS contributions | The overall relief cap and the contribution rules. The SRS caps are on this page or the MOF page | for YA 2026 |
| IRAS, property tax rates | The owner-occupier progressive scale, a flat rate for other properties. **Tables not read from the text** | 2027 bill mentioned |
| IRAS, Seller's Stamp Duty | A table of rates for each of several periods, the latest from 4 July 2025 | the 3 July 2025 announcement |
| IRAS, GST | The prevailing rate and a history of earlier rates | none |
| CPF Board, contribution rates | The rates by age group for employee and employer from 1 January 2026 | 2026 |
| CPF Board, interest rates | The Ordinary Account rate for the quarter and the extra interest | 1 October 2026 to 31 December 2026 |
| CPF Board, retirement sums | The three retirement sums and estimated payouts for those turning 55 in 2026 | 2026 |
| MOM, public holidays | A list of holidays with dates for 2025 and 2026 | none |
| MOM, annual leave and sick leave | The entitlement by year of service, outpatient and hospitalisation days, pro-rating | none |
| MOM, maternity, paternity and childcare leave | The weeks or days of each, the conditions, the dates rules started | none |
| MOM, Employment Pass | The scheme's criteria. The salary figure is not in the text read | updates on 3 November 2026 |
| MOM, Silver Support Scheme | The payment amounts, the CPF limit at 55, the household income limit, the age | none |
| MOF, Supplementary Retirement Scheme | How the scheme works and the relief cap | 15 April 2026 |
| Government benefits site, Budget 2026 measures | One-off payments (a cost-of-living payment, a CPF top-up, U-Save, CDC Vouchers) with eligibility | 19 November 2026 |
| SDIC | The amount insured per depositor for each member, in Singapore dollars | none |

### What this means for the plan

1. **Several pages read fully, a few figure tables did not.** The property tax scales, the SRS caps, the CPF wage ceiling and the Employment Pass salary are all on pages that read, but
   the figures did not come out of the text in the first pass. Read each page again with `--find=` and the figure's label before it goes in a CSV.
2. **The CPF Board's own article pages and the HDB page cannot be read.** The CPF "infohub" page on the retirement sums reads and states the figures, so page 9 rests on that. The HDB grants
   page is held back until a readable page is found.
3. **Many rules changed in 2025 and 2026**: SSD was raised on 4 July 2025, paternity leave and shared parental leave changed, and annual leave is under review. Check each page's content,
   never its label, and record the date the page was read in the card note.
4. **The next Budget lands in about three months.** Budget 2027 is expected in February 2027. Reliefs and rebates follow it. Add the dated wording to the key dates in `docs/TODO.md` when
   each page is built.
5. **The tax year in the sources is the Year of Assessment.** A reader looking for "2026 tax rates" may mean the income year or the YA, so every tax page names both.

## Things that differ from the UK and the other countries

- **The Year of Assessment is the year after the income.** Tax on 2026 income is "YA 2027".
- **The CPF is the main retirement and housing savings system**, with three accounts that earn different interest and each member's contributions split between them. It is a payroll charge and
  a savings pot at the same time. Never call a CPF contribution a tax.
- **Reliefs, not allowances or credits.** Singapore reduces taxable income with reliefs and then applies the rates, and there is an overall cap on the total of reliefs claimed.
- **No capital gains tax, no inheritance tax and no minimum wage.** Do not write pages on them, but mention it in one sentence where a reader might look for them.
- **Currency is the Singapore dollar**, `S$` in front of the number, a comma for thousands.
- **Property stamp duties are large and depend on who buys.** BSD, ABSD and SSD get a page each because each decides a purchase.

## Slugs

Subject slugs are unique across all countries. Rule used: a plain descriptive slug, with `-singapore` added where the subject is generic.
Run this on the local database before importing anything. Any row it returns needs a different Singapore slug:

```
SELECT slug, status FROM subjects WHERE slug IN (
  'income-tax-rates-singapore','tax-reliefs-singapore','gst-singapore','property-tax-singapore',
  'buyers-stamp-duty-singapore','additional-buyers-stamp-duty-singapore','sellers-stamp-duty-singapore',
  'cpf-contribution-rates-singapore','cpf-retirement-sums-singapore','supplementary-retirement-scheme-singapore',
  'silver-support-scheme-singapore','deposit-insurance-singapore','cpf-interest-rates-singapore',
  'public-holidays-singapore','annual-leave-and-sick-leave-singapore','maternity-leave-singapore',
  'paternity-leave-singapore','childcare-leave-singapore','employment-pass-singapore','hdb-housing-grants-singapore');
```

Public addresses would be `/sg/<category>/<subcategory>/<slug>/`. Take the real address from the sitemap, never from the slug.

## The jurisdiction row

A migration (next free number, check the folder first), modelled on `050_south_africa_jurisdiction.sql` and `052_south_africa_launch.sql`. No semicolons in comments or text.

| Column | Value |
|---|---|
| `code` | `SG` |
| `name` | Singapore |
| `url_prefix` | `sg` |
| `currency_code`, `locale` | `SGD`, `en-SG` |
| `tax_year_start_month`, `tax_year_start_day` | 1, 1 (must agree with `COUNTRY_TAX_YEARS`) |
| `is_active` | **0** until launch |
| Sub-regions | None |

## The source allowlist

| Domain | Used by | Status |
|---|---|---|
| `gov.sg` | Pages 1 to 12, 14 to 20 (IRAS, CPF Board, MOM, MOF, HDB and the government benefits site are all subdomains of it) | **Approved and added 5 December 2026.** Read from the Mac and the server. Admits every Singapore government agency, like `gov.ie` and `gov.za` |
| `sdic.org.sg` | Page 13 | **Ask only when page 13 is built** |

Source rows for the `sources` table would go in a migration, as for South Africa (051): one row per page used, `is_allowlisted` 1, `source_type` primary.

## Second wave (not in the launch set)

CPF LIFE and the monthly payouts, the CPF contribution allocation rates and the wage ceilings, Medisave, the CPF Housing Grants and the HDB loan rules (once a readable page is found), the
Government Paid-Leave portal pages, the GST Voucher and the Budget 2026 one-off payments, the Child Development Account and Baby Bonus, the Employment Pass and S Pass criteria in more detail,
the Progressive Wage Model, the Workfare Income Supplement, the Majulah Package and the Assurance Package, property tax reliefs, the Employment Act's overtime and rest day rules, and the
corporate tax rates. All need their source pages found and tested first.

## Order of work

1. ~~Richard approves the plan and the decisions above~~ (done 5 December).
2. ~~Allowlist change (`gov.sg`), the `SG` jurisdiction migration (hidden), source rows, then the `COUNTRY_TAX_YEARS`, `COUNTRY_WORDING` and `COUNTRY_TEXT_RULES` entries, the `S$` unit, the flag and `sg.md`~~ (done 5 December, on MAMP and in commits, not yet pushed).
3. Build page 14 (public holidays) first as the reference page, then the income tax pages (1, 2, 3), then the property pages and the rest. One commit per page, as the other countries.
4. Import as hidden drafts on MAMP, triage (with `--include-hidden`), then the server. Do not switch the country on until Richard says: the launch is `is_active = 1` on the `SG` row (a migration) and the
   global drip does the rest.
5. Put the February 2027 Budget refresh in the key dates in `docs/TODO.md` as soon as the first tax page is written.

## Build log

**5 December 2026**
- Plan approved by Richard (Singapore next, `gov.sg` on the allowlist). The remaining decisions follow the plan's recommendations, provisionally.
- `docs/house-style/sg.md` drafted and listed in `core.md`. `COUNTRY_TAX_YEARS`, `COUNTRY_WORDING` and `COUNTRY_TEXT_RULES` entries for `SG` added (the eight text rules tested on fourteen sentences). The `S$` unit added to the money units. `sg.svg` flag added. `gov.sg` added to `FACT_SOURCE_ALLOWLIST`, with a test that `sdic.org.sg` and look-alike domains are refused (every `gov.sg` subdomain is admitted by design).
- Migrations 054 (the `SG` row, hidden, `is_active` 0) and 055 (20 source rows) written and applied on MAMP. `/sg/` answers 404, as it should while hidden. The two Ministry of Manpower leave pages (annual leave and sick leave) still need a test from the server before a card cites them.
- Pushed (`5b169d5`), deployed, and migrations 054 and 055 applied on the server. The two Ministry of Manpower leave pages read from the server too.
- **17 launch pages written (5 December 2026, in three batches, hidden drafts, subjects 307 to 323).** Facts and page text imported on MAMP and on the server, one commit per page. Richard asked for the pages to be drafted without a preview step, so **no page is stamped reviewed** and no AI check was run. Every page passed the free triage (typed fixed figures and names of bodies are the only notes left) and every placeholder fills. The 17: Public Holidays, Annual Leave and Sick Leave, Maternity Leave, Paternity Leave and Shared Parental Leave, Childcare Leave, Income Tax Rates, Personal Income Tax Reliefs, GST, Property Tax, Buyer's Stamp Duty, Additional Buyer's Stamp Duty, Seller's Stamp Duty, CPF Contribution Rates, CPF Retirement Sums, Supplementary Retirement Scheme, Silver Support Scheme, Employment Pass Qualifying Salary. Slugs end in `-singapore`.
- **How the 17 differ from the 18 planned:** the deposit insurance page (page 13) was not built because `sdic.org.sg` is not on the allowlist (only `gov.sg` was approved). The CPF interest rates page (rate page) and the HDB grants page stay held back.
- **Source notes, for Richard to know when checking the live site:**
  - **Public holidays:** the page lists 2025, 2026 and 2027. Cards hold the 2026 and 2027 dates (date-type cards), and the count of 11 is counted from the list, since the page does not state it. `{tax_year}` therefore shows 2027 in the title.
  - **Income tax:** the table is labelled "From YA 2024 onwards". IRAS lists a Personal Income Tax Rebate for YA 2024 and YA 2025 only, and the page says so without claiming none exists now.
  - **Stamp duties:** Seller's Stamp Duty uses only the table for homes bought on or after 4 July 2025, and the older holding period is mentioned in words. For Buyer's Stamp Duty the page's table is ambiguous about the non-residential rate above the top band, but its text says the non-residential top rate is lower, so the page says non-residential property pays the earlier rate there.
  - **CPF rates:** the table covers citizens and Permanent Residents from the third year of PR status, for monthly wages above S$750. The wage ceilings were not found and are not stated. The CPF retirement sums are for members turning 55 in 2026.
  - **Employment Pass:** the cards hold the minimums in force. MOM's page also lists higher minimums for applications from 1 January 2027, which are mentioned without figures.
  - **Maternity and childcare leave:** MOM's pages say enhancements announced at the 2026 National Day Rally are coming, with details later. The text says so and gives no figures.
  - **Property tax:** the page gives the owner-occupier scale from 1 January 2025. The non-owner-occupier rates are on the same page and were left out.
  - **Annual leave:** MOM's worked examples use dates from 2013 to 2016, and the text says they illustrate the rule.
- **Deposit insurance page added (5 December, later).** Richard approved `sdic.org.sg` for the code allowlist and gave the launch go-ahead. The page (`deposit-insurance-singapore`, subject 324, 3 cards) rests on the SDIC's calculation of compensation page, read from the Mac and the server. That makes **18 pages**.
- **Launched 5 December 2026**: migration 056 set `is_active = 1` on `SG`. No page is pinned. Check `/sg/` and the drip, and run the first-pages live check.
- Not done: CPF interest rates (rate page), HDB housing grants (page unreadable), the AI check on the 18 pages (costs money) and the nightly check for Singapore.

**9 December 2026: 25 more pages written (second wave, hidden drafts; committed one per page, pushed and imported on the server the same day)**
- Pages (slugs end `-singapore`, CSVs `data/imports/sg-19-*.csv` to `sg-43-*.csv` and `page-text-SG-<slug>-2026-12-09.csv`):
  - Tax: Corporate Income Tax, Tax Residency and Non-Resident Tax, Filing an Income Tax Return, Late or Non-Filing of Income Tax Returns, Tax on Rental Income, GST Registration.
  - Pensions and retirement: CPF LIFE, CPF Wage Ceilings, CPF Top-Ups and Tax Relief, CPF Matching Grants (MRSS and MMSS), MediSave Care, Using MediSave, Retirement and Re-employment Age.
  - Work and benefits: Adoption Leave, Unpaid Infant Care Leave, Leave for Part-Time Employees, Retrenchment Benefits and Notification, Notice Period, Overtime and Rest Days, When Salary Must Be Paid, Progressive Wage Model for Cleaners, S Pass Qualifying Salary, GST Voucher, Workfare Income Supplement, Baby Bonus and the Child Development Account.
  - New subcategories (created by the import): Business Tax, Tax Filing, Ending Employment, Working Hours, Pay, Government Support, Working in Later Life.
- Sources: IRAS, the CPF Board, MOM, govbenefits.gov.sg, madeforfamilies.gov.sg and life.gov.sg. No allowlist change was needed (all under `gov.sg`). Every page was read live with `read-source.php` from the Mac, imported on MAMP and cleared by the free triage with the near-copy check (only fixed numbers such as 12 months or 31 December are left as notes).
- `import-facts.php` shows a figure of 1 as "1 years" unless the card has a `value_display`, so single weeks, months and years use one (1 week, 1 month, 1 year).
- Source notes to know when checking:
  - **CPF Wage Ceilings:** the CPF page that states the current Ordinary Wage ceiling (the OW and AW ceiling FAQ articles) could not be read. The S$8,000 monthly ceiling from 1 January 2026 comes from CPF's own Budget 2023 news item announcing the staged rise. The S$102,000 annual ceiling and the Additional Wage rule are from the CPF "what constitutes wages" page. Check the ceiling against CPF before approval.
  - **Baby Bonus and Child Development Account:** both pages say the SG Child Support Package announced at the 2026 National Day Rally will replace the Baby Bonus and Large Families Schemes, with details still to come. The page says so and gives no figures for the new package. Rewrite when it starts.
  - **Adoption Leave, and the Maternity and Childcare Leave pages:** MOM says reimbursement will be enhanced (National Day Rally 2026), details to follow.
  - **S Pass:** MOM lists higher minimum salaries for applications from 1 January 2027. The cards hold the amounts in force and the text mentions the later column without figures, as on the Employment Pass page.
  - **Progressive Wage Model (cleaners):** the cards hold the wages for 1 July 2026 to 30 June 2027. They step up each 1 July.
  - **Corporate Income Tax:** the rebate, cash grant and cap are for the Year of Assessment 2026 only (IRAS marks them UPDATED). Budget 2027 may set a rebate for the Year of Assessment 2027.
  - **GST Voucher and Workfare:** the amounts are for the 2026 payout and Work Year 2025. The CPF Workfare page lists nothing for Work Year 2026 yet.
  - **MRSS and MMSS:** from a CPF article dated 27 January 2026 (the CPF scheme pages could not be matched). The matching grant cards are shared with the CPF Top-Ups page (`link_type` `also`).
- Not built because no readable source: CPF allocation rates (a PDF with no text), the Ordinary Wage ceiling page, overtime and other pages that returned 404.
- AI check and fixes (9 Dec 2026): the check ran on all 25 pages on the server (cost on `/admin/checks.php`). 13 factual errors and overstatements found on 17 pages were fixed (CIT partial exemption, CPF top-up date, GST registration timing, Notice Period title, overtime pay periods, rental late-payment penalties, S Pass transition, MediSave Care description, Paying Salary endings, Progressive Wage Model claims, Baby Bonus citizenship deadlines) and appeal routes were added (GST Voucher, Workfare, Re-employment, GST registration, late filing, tax filing). Two cards were added to Retirement and Re-employment Age (lower Employment Assistance Payment, S$4,000 and S$8,500). A last round fixed Using MediSave ("and/or" spouse, "cash" and "separate scheme" removed) and S Pass, which took several rounds: "all sectors except financial services" instead of "most sectors"; the "mid-level skilled" heading replaced; then the 2027 section rewritten after MOM's eligibility page was re-read (9 Dec 2026): every minimum rises from 1 January 2027 for applications and from 1 January 2028 for renewals except financial services at 45 and above, which stays at S$5,650; the figures on the page apply to applications submitted before 1 January 2027 and renewals of passes expiring before 1 January 2028; "new" avoided because triage flags it as dated wording; MOM spelled out at first use. S Pass is final as of commit `24611af` (on the server). Its last AI check has 4 style notes only (the 2027 section describes a rule not yet in force, the 45-and-over section repeats the cards, two label headings), left for Richard's review. The re-checks then showed no contradicts-source or likely-wrong findings on those two. What remains on all pages is about 30 omission notes, 36 style notes, and repeated-figure and heading notes. These were left alone on purpose for Richard's review, because the checker finds new style points after every rewrite. Adoption Leave and Retrenchment still have open points (see the memory note or the checker).
- Not done: no page is stamped reviewed (wait for Richard's approval, then `mark-page-reviewed.php`, dry run first). The Paying Salary text was re-imported on MAMP once MySQL returned.

**14 December 2026: 7 more pages written (third wave, hidden drafts; committed one per page, pushed and imported on the server the same day)**
- Pages (slugs end `-singapore`, CSVs `data/imports/sg-44-*.csv` to `sg-50-*.csv` and `page-text-SG-<slug>-2026-12-14.csv`): Qualifying Child Relief, Working Mother's Child Relief, Parent Relief, Spouse Relief (Tax, Income Tax; IRAS), Work Injury Compensation (Work & Benefits, new subcategory Work Injury; MOM), SkillsFuture Credit (Work & Benefits, new subcategory Training and Skills; MySkillsFuture), CareShield Life (Pensions & Retirement, new subcategory Long-Term Care; CPF Board). 45 cards. Commits `a35636c` to `3df3790`.
- Every source was read live with `read-source.php` from the Mac. The free triage and near-copy check were cleared on MAMP after several rewrites. On the server three pages (Working Mother's Child Relief, SkillsFuture Credit, CareShield Life) show one note each, not yet looked at.
- Source notes: the IRAS relief pages test the conditions against 2025 for the Year of Assessment 2026, and the income limit for a child, spouse or dependant is S$8,000. The Parent Relief page's list of reliefs that cannot be claimed on the same dependant did not come through the reader, so the text gives only IRAS's spouse-relief example and the Grandparent Caregiver Relief exception. The CareShield Life payout card is the 2026 amount for a person born in 1980.
- Considered and not built: Course Fees Relief (IRAS says it was discontinued from the Year of Assessment 2026), the Majulah Package (MOM's page gives no Earn and Save Bonus amounts), self-employed MediSave (no rate table on the CPF page), MediShield Life (the CPF pages read give no premium figures), donations tax deduction (IRAS page address not found).
- Not done: no AI check, and no page is stamped reviewed (wait for Richard's approval, then `mark-page-reviewed.php`, dry run first).
