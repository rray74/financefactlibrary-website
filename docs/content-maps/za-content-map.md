# South Africa content map

Status: **plan approved by Richard on 4 December 2026 (all of its recommendations). The foundation is built and hidden: house style, code settings, flag, allowlist, and migrations 050 (the `ZA` country row, `is_active` 0) and 051 (13 source rows). No page is written yet.**
The plan lists **19 pages** (17 can be built from the sources read so far and are proposed as the launch set; 2 are held back, see their rows) and a second wave, in the shape of
`ie-content-map.md` (the template). The tables hold **no figure values**: a value goes into a CSV only after it has been read off its
official source page on the day the CSV is built (`core.md`, `scripts/read-source.php`). Where a page's *kind* of figure is named, it is a label.

Why South Africa: it was chosen on 4 December 2026 as the next country after Ireland. It has English as an official language and the
language of government and business, a large population, steady demand for tax tables, minimum wage and grant figures, and a yearly
cycle (the Budget in February, tax year from 1 March, grants and transfer duty from 1 April) that suits a site built on dated figures.
Singapore was the other candidate (easier to build, smaller audience) and stays a later option. The traffic and ranking reasons are
judgements, not search-volume data. Check Search Console for the existing pages first if the choice is still open.

How the sources were found: addresses came from web search results and were then **tested with `scripts/check-source-access.php`
from the Mac and from the server on 4 December 2026**. "Read" below means the fetcher got a real page back and that the page was read
with `read-source.php` for the kinds of figure it states. It does not mean a figure was checked. Search summaries also quoted figures.
They are **not recorded here**, and several are **unverified until the page itself is read**.

## What already exists in code for South Africa

| Where | What is there |
|---|---|
| `includes/placeholders.php`, `COUNTRY_TAX_YEARS` | `ZA`: month 3, day 1, style `slash` (2026/27). Added 4 December 2026. SARS names the year by the year it ends in, so a page says both the first time |
| `includes/functions.php`, `COUNTRY_WORDING` | `ZA`: short "South Africa", adjective "South African", sources "SARS, the Department of Employment and Labour and SASSA" |
| `includes/text-checks.php`, `COUNTRY_TEXT_RULES` | `ZA`: seven provisional rules (em dash, ordinal dates, comma between month and year, double quotes, whole rand with ".00", "ZAR" or "rand" before a figure, a space as the thousands separator). Tested on twelve cases |
| `jurisdictions` row and sources | Migration 050 (the row, hidden) and 051 (13 source rows), applied on MAMP |
| `FACT_SOURCE_ALLOWLIST` | `sars.gov.za` and `gov.za` (which admits `labour.gov.za`, `dsd.gov.za` and `sanews.gov.za`). `nhfc.co.za` and `resbank.co.za` are not on it |
| Flag | `public/assets/img/flags/za.svg` (circle-flags, MIT), noted in `public/assets/fonts/LICENSES.txt` and `docs/design-style.md` |
| House style | `docs/house-style/za.md` (draft, listed in `core.md`) |
| Slugs | Generic slugs are taken by other countries, so South Africa needs a `-south-africa` suffix on generic subjects |

## To do

`[x]` done, `[ ]` still to do. Last updated 4 December 2026 (after approval).

- [x] Test the main official sites from the Mac and the server (4 December): SARS, the South African government portal (`gov.za`, with
      `sanews.gov.za`), the Department of Social Development and the National Housing Finance Corporation all read, from both machines.
- [x] Read the key pages with `read-source.php` (4 December): see "What the source pages state" below.
- [x] **Richard approved the plan and all its recommendations (4 December).**
- [x] Allowlist change: `sars.gov.za` and `gov.za` only (4 December).
- [x] Migrations 050 (jurisdiction row, hidden) and 051 (13 source rows), applied on MAMP. **Not yet on the server (waits for the push).** The launch migration comes later.
- [x] `COUNTRY_TAX_YEARS`, `COUNTRY_WORDING` and `COUNTRY_TEXT_RULES` entries, `docs/house-style/za.md`, the `za.svg` flag and the line in `core.md`'s style list.
- [ ] Run the slug collision query (below) on MAMP, before the first CSV.
- [x] The 20 launch pages are written, imported on MAMP and on the server, and committed one per page (4 December). See the build log.
- [ ] **Launch:** `is_active = 1` on the `ZA` row (a migration, next free number 052), once Richard has checked the pages. The drip then releases them.
- [ ] The first-home subsidy page (needs `nhfc.co.za`), and the rate and annual leave pages if readable sources are found.

## Decisions (all approved by Richard on 4 December 2026, following the recommendations)

1. **Decided: South Africa is the next country, with the 17 buildable pages as the launch set.** The drip now runs 3 a day across all countries, so a new country joins the same queue (`docs/drip-rules.md`). Launch (`is_active = 1`) waits for Richard's say. The drip now runs 3 a day across all countries, so a new country joins the same queue (`docs/drip-rules.md`).
2. **Decided: `sars.gov.za` and `gov.za` now (done), the other two later.** **Domains on the allowlist.** `sars.gov.za` is needed for every tax page. `gov.za` admits every South African government department (and `labour.gov.za`, `dsd.gov.za` and `sanews.gov.za` are subdomains of it), as `gov.ie` and `govt.nz` do. `nhfc.co.za` (the National Housing Finance Corporation, a state body) is needed only for the housing subsidy page. `resbank.co.za` is needed only for the held-back rate page. **Recommend `sars.gov.za` and `gov.za` now, and the other two only when their pages are built.**
3. **Decided: the slash style (2026/27).** **Tax year style.** Options: the slash style used for the UK (2026/27), or SARS's own end-year label (2027). The slash style is less ambiguous for readers. Either way, the first mention on a page says the dates ("the 2026/27 tax year, from 1 March 2026 to 28 February 2027"). **Recommend the slash style.** Some figures follow the government's financial year from 1 April (grants, transfer duty), so each page says which period its figures cover.
4. **Decided: comma, rand sign in front, no cents on whole rand, British spelling.** **Writing amounts.** SARS writes "R245 100" with a space between thousands. House style across the site is a comma ("R245,100"). **Recommend the comma, the rand sign straight in front, no cents on whole rand.** Spelling follows British English, as the UK and Ireland.
5. **Names.** Use the official name for each thing: South African Revenue Service (SARS), the Unemployment Insurance Fund (UIF), the South African Social Security Agency (SASSA), the Older Persons Grant (the government's page still calls it the old age pension), the National Minimum Wage, Transfer Duty, the Tax-Free Savings Account (TFSA). Afrikaans or other language names only where an official page uses them for the thing described.
6. **Category names.** Proposed: Tax; Savings & Investments; Pensions & Retirement; Mortgages & Property; Work & Benefits.
7. **Rate page.** The South African Reserve Bank policy rate (page 14) is held back. SARB's page does not state the current rate, and the prime lending rate is set by the banks, not the SARB. See its row.
8. **Provinces.** South African tax and benefits are national, so no sub-region rows are needed. Municipal rates on property are set by each municipality and are out of scope.
9. **Drip pace.** Start the South African drip alongside the others, or hold until the second waves finish.

## The 19 pages listed (17 buildable, 2 held back)

Each row: the page, why it is in, the kinds of figure planned, the source address, whether it read, and when it changes.
Prefer the SARS or government page over a news article. Where a news statement is the only source, say so in the card note.

### Tax (7 pages)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 1 | **Income tax rates** `income-tax-rates-south-africa` | Anchor tax page | The seven bracket thresholds and rates for the year | `https://www.sars.gov.za/tax-rates/income-tax/rates-of-tax-for-individuals/` | OK | Each Budget, from 1 March. **Dated wording** |
| 2 | **Tax rebates and thresholds** `tax-rebates-and-thresholds-south-africa` | The rebates (by age) decide when tax starts | Primary, secondary and tertiary rebates, the tax-free thresholds by age | the same SARS page | OK | Each Budget. **Dated wording** |
| 3 | **Medical tax credits** `medical-tax-credits-south-africa` | The yearly credit for medical scheme members, a high-interest topic | Monthly credit for the first two members and for each extra dependant, the additional medical expenses credit rates | `https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/` (the SARS medical credit rates page address is **to find**) | FAQ OK | Each Budget. **Dated wording** |
| 4 | **Capital gains tax** `capital-gains-tax-south-africa` | The rate people actually pay depends on an inclusion rate | Annual exclusion, the inclusion rates, the primary residence exclusion, the death-year exclusion | `https://www.sars.gov.za/types-of-tax/capital-gains-tax/` and the Budget 2026 FAQ page above | OK. **The figures may sit on sub-pages (Annual Exclusion, Inclusion rate, Primary Residence): find their addresses** | Each Budget |
| 5 | **Value-added tax (VAT)** `vat-south-africa` | The standard rate and the registration thresholds | Standard rate, compulsory and voluntary registration thresholds | `https://www.sars.gov.za/tax-rates/value-added-tax/` | OK. **The page carries older news about a proposed rate rise that was reversed: read its dates carefully** | Each Budget |
| 6 | **Estate duty and donations tax** `estate-duty-and-donations-tax-south-africa` | Two linked capital taxes, one page | Estate duty rates and the basic deduction, donations tax rates and the yearly exemption | `https://www.sars.gov.za/tax-rates/other-taxes/` (donations tax may be on its own page: **find it**) | OK for estate duty. **Donations figures not yet read** | Each Budget |
| 7 | **Interest exemption** `interest-exemption-south-africa` | Savers ask how much interest is tax-free | Yearly exempt interest for people under 65 and for those 65 and over | the Budget 2026 FAQ page above (SARS's Interest and Dividends rates page address is **to find**) | FAQ OK | Each Budget |

Subcategories: Income tax (1, 2, 3, 7), Capital and estate taxes (4, 6), Consumption taxes (5).

### Savings and investments (1 page)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 8 | **Tax-Free Savings Account** `tax-free-savings-account-south-africa` | The main tax-free savings product | Yearly and lifetime contribution limits, the penalty rate on excess | `https://www.sars.gov.za/types-of-tax/personal-income-tax/tax-free-investments/` | OK | Each Budget. **Dated wording** |

### Pensions and retirement (3 pages)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 9 | **Two-pot retirement system** `two-pot-retirement-system-south-africa` | The biggest recent change to retirement savings, with many people searching | How contributions split into the pots, the share that goes to savings, how withdrawals are taxed | `https://www.sars.gov.za/two-pot-retirement-system/` | OK. Long page with many questions, so check which figures it states | Legislation. **Dated wording** |
| 10 | **Retirement fund contributions: the tax deduction** `retirement-fund-deduction-south-africa` | How much of pay can go into a pension, provident or retirement annuity fund tax-free | The percentage of income, the yearly cap, the carry-forward rule | the Budget 2026 FAQ page above (a SARS guide address is **to find**) | FAQ OK | Each Budget |
| 11 | **Older Persons Grant** `older-persons-grant-south-africa` | The State old age grant, as for UK State Pension and AU Age Pension | Monthly amount (and the higher amount for those over 75), the income and asset limits, the qualifying age | `https://www.gov.za/services/services-residents/social-benefits/old-age-pension` and the Department of Social Development news statement on the 2026/27 increases | Both OK. **Amounts change each April; the service page and the news statement should agree: read both** | 1 April. **Dated wording** |

Subcategories: Retirement savings (9, 10), State grants (11).

### Mortgages and property (2 buildable, 1 held)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 12 | **Transfer duty** `transfer-duty-south-africa` | The tax every property buyer pays | The bands and rates, the amount below which no duty is paid | `https://www.sars.gov.za/tax-rates/transfer-duty/` | OK. **The page keeps old introductory text (it still says a Budget guide "will be published" on a past date) and a table for each year: use the current year's table only** | Each Budget, from 1 April |
| 13 | **First-home subsidy (FLISP)** `flisp-housing-subsidy-south-africa` | A State subsidy for first-time buyers | The lowest and highest subsidy, the income range it covers | `https://www.nhfc.co.za/frequently-asked-questions/` | OK. **The NHFC FAQ states a range, with the full table elsewhere. Some government pages show an older, lower range: use only the current NHFC figures and say which date they were read** | Whenever the programme is revised. **Needs the `nhfc.co.za` decision** |
| 14 | **SARB policy rate** `sarb-policy-rate` (**held back**) | The rate behind home loans | The policy rate and the date it last changed | `https://www.resbank.co.za/en/home/what-we-do/monetary-policy` | OK to read, **but the page does not state the current rate and describes the instrument only**. The Monetary Policy Committee statements, which do state it, were not tested | Six decisions a year. **Rate page: never type or placeholder the value, no rising or falling wording, 42-day check** |

Subcategories: Buying a home (12, 13), Interest rates (14).

### Work and benefits (4 buildable, 1 held)

| # | Page and slug | Why it is in | Planned figures (labels only) | Source address | Read | Changes when |
|---|---|---|---|---|---|---|
| 15 | **National minimum wage** `minimum-wage-south-africa` (**the reference page**) | Fixed hourly rate, one source, no regional layer: settles `za.md` first | The hourly rate, the date it took effect, the separate rate for the public works programme | `https://www.gov.za/news/media-statements/minister-nomakhosazana-meth-increases-statutory-national-minimum-wage-r3023` | OK. **A press statement, not an evergreen page. The Department's own flyer is a PDF the fetcher could not read from the Mac.** Use the statement as the source and say so in the card note | 1 March. **Dated wording** |
| 16 | **UIF contributions** `uif-contributions-south-africa` | A payroll deduction every employee sees | The employee and employer contribution rates, the monthly earnings ceiling, the highest contribution | `https://www.sars.gov.za/types-of-tax/unemployment-insurance-fund/` and `https://www.sars.gov.za/latest-news/unemployment-insurance-fund-ceiling-earnings/` | OK. **The ceiling news item is dated August 2021: read whether a newer ceiling exists before using it** | When the Minister changes the ceiling |
| 17 | **Social grants: Child Support Grant and others** `child-support-grant-south-africa` | The largest grant by recipients | Monthly amounts for each grant for the year | the Department of Social Development news statement (`https://www.dsd.gov.za/index.php/latest-news/21-latest-news/680-SASSA-confirms-2026-2027-social-grant-payment-schedule-and-increases`) and a gov.za service page for the grant (**to find**) | Statement OK. **Service page not yet found** | 1 April, and sometimes again in October. **Dated wording** |
| 18 | **UIF benefits: maternity and unemployment** `uif-benefits-south-africa` | What the fund pays, by contributions | Share of earnings paid, the longest payment period, the earnings ceiling | the SARS UIF page above (the Department of Employment and Labour's own pages are **to find**) | SARS page OK. **Benefits detail may be only in Labour Department PDFs, which came back empty from the Mac** | When the rules change |
| 19 | **Annual leave, sick leave and family leave** `annual-leave-south-africa` (**held back**) | Fixed in law (the Basic Conditions of Employment Act) | Days of annual leave, sick leave cycle, family responsibility leave, overtime limits | The Labour Department's guide page for annual leave is a **stub that links to a PDF**, and the Act itself is a PDF on `labour.gov.za` | **Not readable as a card source yet.** Find a readable page (a gov.za service page, for instance) before building | Fixed in law |

Subcategories: Pay and leave (15, 19), Government payments (16, 17, 18).

## What the source pages state (read 4 December 2026)

Kinds of figure only. The date is the page's own date label, which is not always right. "Date" below means what the page itself says.

| Page (publisher) | Kinds of figure it states | Date label |
|---|---|---|
| SARS, rates of tax for individuals | The seven brackets, the three rebates by age, the thresholds by age. Labelled "the 2027 tax year" with the dates | 25 February 2026 |
| SARS, transfer duty | A table of bands and rates for each year back to 2014 or so | Several, one per table. The intro text is out of date |
| SARS, VAT | The standard rate, the registration thresholds, and news items about a proposed rate rise that was reversed | News items dated 2025 and 2026 |
| SARS, tax-free investments | The yearly and lifetime limits and the penalty. Also what counts as a tax-free investment | 20 March 2026 news item |
| SARS, other taxes | Estate duty (rates and the basic deduction), securities transfer tax, the skills development levy, and the UIF rate, each with its own "no changes from last year" note | 25 February 2026 |
| SARS, capital gains tax | The overview and a list of sub-pages. The figures sit on the sub-pages | none |
| SARS, UIF | What the fund is and who pays | none |
| SARS, UIF ceiling earnings (news) | The monthly and yearly earnings ceiling and the highest contribution, **as at 2021** | 3 August 2021 |
| SARS, Budget 2026 FAQ | Medical credits, the interest exemption, the retirement deduction cap, the TFSA limits, the capital gains annual exclusion, VAT thresholds, among many others | 20 March 2026 |
| SARS, two-pot retirement system | How the system works and tax questions for individuals and funds | none |
| gov.za, minimum wage statement | The new hourly rate and the previous one, the date it is binding | 3 February 2026 |
| Department of Social Development, grant increases | The new amount for each grant from April and the payment dates | 2026 |
| gov.za, Older Persons Grant | The monthly amounts, the means test limits, the age, how it is paid | none |
| NHFC, FAQ | The housing subsidy range and the income band | none |
| SARB, monetary policy | How the policy rate is set and who sets it. **No current rate on the page** | none |

### What this means for the plan

1. **SARS pages carry stale notes.** The transfer duty page still has text promising a Budget guide on a past date, and one news item on the UIF ceiling is from 2021. Check a page's content, never its label, and record the date the page was read in the card note.
2. **Some figures live only in PDFs or on sub-pages.** The SARS Budget guide and the Labour Department's minimum wage flyer are PDFs the fetcher could not read from the Mac. The SARS Budget 2026 FAQ page reads and states many of the same figures, so it is the main source for the Budget figures.
3. **The next Budget lands in about three months.** The 2027 Budget is expected in February 2027, with most changes from 1 March (tax) and 1 April (grants, transfer duty). Pages launched now will need a full refresh. Add the dated wording to the key dates in `docs/TODO.md` when each page is built.
4. **Search summaries conflicted with the pages in places.** The pages themselves are the source. Examples to check when each page is built: the capital gains annual exclusion year labels, the donations tax exemption, and the housing subsidy range.
5. **Rate page:** the SARB page names who sets the rate but not the rate. Page 14 stays held back until a readable page that states it is found, and it must not type the value (core.md, section 2).

## Things that differ from the UK and the other countries

- **The tax year starts on 1 March** and SARS names it by the year it ends in. The grants and transfer duty follow 1 April.
- **Rebates, not allowances or credits.** South African income tax is worked out on the brackets, then reduced by rebates (which depend on age). Medical costs earn a separate credit.
- **Several flat payroll charges beyond income tax.** The UIF (shared by employee and employer) and the skills development levy (employer only) are separate from income tax. Never call them "income tax".
- **Capital gains tax works through an inclusion rate**, not a flat rate: only part of a gain is added to income. The page must explain that before quoting a rate.
- **Currency is the rand**, written R in front of the number. SARS uses a space as the thousands separator, our style a comma.
- **Eleven official languages**, but the sources used here are in English.

## Slugs

Subject slugs are unique across all countries. Rule used: a plain descriptive slug, with `-south-africa` added where the subject is generic.
Run this on the local database before importing anything. Any row it returns needs a different South African slug:

```
SELECT slug, status FROM subjects WHERE slug IN (
  'income-tax-rates-south-africa','tax-rebates-and-thresholds-south-africa','medical-tax-credits-south-africa',
  'capital-gains-tax-south-africa','vat-south-africa','estate-duty-and-donations-tax-south-africa',
  'interest-exemption-south-africa','tax-free-savings-account-south-africa','two-pot-retirement-system-south-africa',
  'retirement-fund-deduction-south-africa','older-persons-grant-south-africa','transfer-duty-south-africa',
  'flisp-housing-subsidy-south-africa','sarb-policy-rate','minimum-wage-south-africa',
  'uif-contributions-south-africa','child-support-grant-south-africa','uif-benefits-south-africa',
  'annual-leave-south-africa');
```

Public addresses would be `/za/<category>/<subcategory>/<slug>/`. Take the real address from the sitemap, never from the slug.

## The jurisdiction row

A migration (next free number, check the folder first), modelled on `045_ireland_jurisdiction.sql` and `048_ireland_launch.sql`. No semicolons in comments or text.

| Column | Value |
|---|---|
| `code` | `ZA` |
| `name` | South Africa |
| `url_prefix` | `za` |
| `currency_code`, `locale` | `ZAR`, `en-ZA` |
| `tax_year_start_month`, `tax_year_start_day` | 3, 1 (must agree with `COUNTRY_TAX_YEARS`) |
| `is_active` | **0** until launch |
| Sub-regions | None |

## The source allowlist

| Domain | Used by | Status |
|---|---|---|
| `sars.gov.za` | Pages 1 to 10, 12, 16, 18 | **Approved and added 4 December 2026.** Read from the Mac and the server |
| `gov.za` | Pages 11, 15, 17 (and, with its subdomains, `dsd.gov.za`, `labour.gov.za` and `sanews.gov.za`) | **Approved and added 4 December 2026.** Admits every department, like `gov.ie` and `govt.nz` |
| `nhfc.co.za` | Page 13 | **Ask only when page 13 is built** |
| `resbank.co.za` | Page 14 (held back) | **Ask only if the rate page goes ahead** |

Source rows for the `sources` table would go in a migration, as for Ireland (046 and 047): one row per page used, `is_allowlisted` 1, `source_type` primary for government pages.

## Second wave (not in the launch set)

Retirement lump sum benefits tax tables, the travelling allowance rate per kilometre, provisional tax, turnover tax for small businesses,
the skills development levy, securities transfer tax, the home office expenses rules, the tax-free threshold for rental income,
the War Veterans Grant and other grants (Disability, Foster Child, Care Dependency), public holidays, the Compensation Fund,
the National Credit Regulator's rules on home loan deposits (**the NCR page was not found: search again**), Section 12T and the
company and trust tax rates. All need their source pages found and tested first.

## Order of work

1. ~~Richard approves the plan and the decisions above~~ (done 4 December).
2. ~~Allowlist change (`sars.gov.za`, `gov.za`), the `ZA` jurisdiction migration (hidden), source rows, then the `COUNTRY_TAX_YEARS`, `COUNTRY_WORDING` and `COUNTRY_TEXT_RULES` entries, the flag and `za.md`~~ (done 4 December, on MAMP and in commits, not yet pushed).
3. Build page 15 (minimum wage) first as the reference page, then the tax pages (1, 2, 3), then the rest. One commit per page, as the other countries.
4. Import as hidden drafts on MAMP, triage (with `--include-hidden`), review in the admin preview, then the server. Do not switch the country on until Richard says: the launch is `is_active = 1` on the `ZA` row (a migration) and the global drip does the rest. Ireland launched with one page; the other countries launched with 15 to 20.
5. Put the February 2027 Budget refresh in the key dates in `docs/TODO.md` as soon as the first tax page is written.

## Build log

**4 December 2026**
- Plan approved by Richard, with all recommendations (South Africa next, 17 buildable pages as the launch set, `sars.gov.za` and `gov.za` on the allowlist, slash tax year, comma amounts, British spelling).
- `docs/house-style/za.md` drafted and listed in `core.md`. `COUNTRY_TAX_YEARS`, `COUNTRY_WORDING` and `COUNTRY_TEXT_RULES` entries for `ZA` added (the seven text rules tested on twelve sentences). `za.svg` flag added. `sars.gov.za` and `gov.za` added to `FACT_SOURCE_ALLOWLIST`, with a test that `nhfc.co.za`, `resbank.co.za` and look-alike domains are refused (a domain under `gov.za`, such as `labour.gov.za`, is admitted by design).
- Migrations 050 (the `ZA` row, hidden, `is_active` 0) and 051 (13 source rows) written and applied on MAMP. `/za/` answers 404, as it should while hidden.
- Pushed (`8de0ab9`), deployed, and migrations 050 and 051 applied on the server.
- Code: the rand (`R`) added as a currency unit in `formatFactValue()` and the fact type detector (`2e6c658`).
- **20 launch pages written (4 December 2026, in five batches of four, hidden drafts, subjects 287 to 306).** Facts and page text imported on MAMP and on the server, one commit per page. Richard waived the preview and approval step ("I will check on the live site"), so **no page is stamped reviewed** and no AI check was run. Every page passed the free triage (typed fixed figures and names of bodies are the only notes left), and every placeholder fills. The 20, in order: National Minimum Wage, Income Tax Rates, Tax Rebates and Thresholds, Medical Tax Credits, VAT, Capital Gains Tax, Transfer Duty, Tax-Free Savings Account, Two-Pot Retirement System, Retirement Fund Contributions (the tax deduction), Retirement Lump Sum Tax, Older Persons Grant, Social Grants, Estate Duty and Donations Tax, Interest Exemption, UIF Contributions (with the Skills Development Levy), Travel and Subsistence Allowances, Turnover Tax, Company and Small Business Corporation Tax, Bursary and Scholarship Tax Exemption. Slugs end in `-south-africa`.
- **How the 20 differ from the 17 planned:** the plan's 17 buildable pages are 15 of these plus the first-home subsidy (FLISP) page, which needs `nhfc.co.za` on the allowlist and was not built. The grants page became one page for all grants (`social-grants-south-africa`), and UIF benefits, the Reserve Bank rate page and the annual leave page were not built. Seven extra pages were taken from SARS's Budget 2026 FAQ: retirement lump sum tax, travel and subsistence allowances, turnover tax, company and small business tax, bursary exemption, social grants and the estate duty exemption figures.
- **Source notes and conflicts, for Richard to know when checking the live site:**
  - Most of the second half of the pages rest on SARS's single **Budget 2026 FAQ** page, because the SARS pages that would hold the same tables could not be found. Any change in that FAQ would affect many pages.
  - **VAT:** one paragraph on SARS's VAT page still says R1 million and R50,000 for the registration thresholds. A 25 February 2026 news item on the same page and the Budget FAQ give R2.3 million and R120,000 from 1 April 2026. The page follows the second and says so.
  - **Capital gains tax, primary residence exclusion:** SARS's primary residence page still shows the 2018/2019 amount (R2 million). The Budget FAQ gives R3 million, and the page uses it and says so. The FAQ's own text is garbled ("R3000 000").
  - **UIF ceiling:** the SARS UIF page gives R17,712 from 1 June 2021 and no later ceiling was found, so check it.
  - **Rebates and medical credits:** two pages say the rebates add together for older taxpayers. SARS's page does not state this, but the thresholds in its table equal the first bracket's rate applied to the rebates added together, so it is consistent.
  - **Income tax bracket limits:** the 2024, 2025 and 2026 limits are taken as equal because SARS's page marks 2025 and 2026 as "no changes", and the earlier limits are the card's previous values.
  - **Older Persons Grant:** the service page and the Social Development statement agree on the amounts.
- Not done: the first-home subsidy page, the SARB rate page and the annual leave page (see their rows), the AI check on the 20 pages (costs money), the nightly check for South Africa, and the launch (`is_active = 1`, a migration). The slug collision query was not needed, because every import succeeded.

**9 December 2026: 25 more pages written (second wave, hidden drafts, imported on MAMP only; not committed, pushed or imported on the server yet)**
- Pages (slug ends `-south-africa`): Tax: Provisional Tax, Securities Transfer Tax, Dividends Tax, Withholding Taxes on Royalties and Foreign Entertainers (`withholding-taxes-non-residents`), Tax on International Air Travel, Duty-Free Allowances for Travellers, Who Must Submit an Income Tax Return, Income from Two Sources, Tax Benefits for People with a Disability (`tax-and-disability`). Work and benefits: Annual Leave, Sick Leave, Family Responsibility Leave, Maternity Leave, Deductions from Pay, Public Holidays, UIF Unemployment Benefits, UIF Maternity Benefits, UIF Illness, Adoption and Dependants Benefits, Child Support Grant, Foster Child Grant, Care Dependency Grant, Disability Grant, Grant-in-Aid, Social Relief of Distress. Pensions: War Veterans Grant.
- Sources: SARS pages, the Department of Employment and Labour's 'Basic Guide' pages (readable, but last modified 2012 to 2014, so the card notes and text say so for maternity leave and UIF maternity benefits), and gov.za service pages. No allowlist change was needed. Grant amounts and some existing figures (UIF 1%, interest exemption, tax thresholds, medical credit rate) are shown on the new pages with `link_type` `also`, so each is still stored once.
- Not built because no readable source was found: sickness leave beyond the guide, overtime, notice and severance pay (the Basic Guide pages for them returned nothing, and the Act is a PDF the fetcher cannot read), the Employment Tax Incentive amounts (SARS's page links a guide only), fuel levy and excise rates (SARS pages conflict).
- Source conflicts to know: SARS's duty-free allowance guide gives R10,000 (a search summary gave R5,000, which is out of date). The Air Passenger Tax page describes the lower rate as for Southern African Customs Union countries, while SARS's rates table says Botswana, eSwatini, Lesotho and Namibia. The page follows the table.
- Open: the Constitutional Court's 2025 ruling on parental leave is not reflected, because the Department's maternity guide (2014) does not mention it. Check before the pages are approved. **Done 28 Dec 2026:** the maternity page, term and article now follow the ruling, from the judgment on SAFLII.

**14 December 2026: 5 more pages written (third wave, hidden drafts, imported on MAMP only; not committed, pushed or imported on the server yet)**
- Pages: Home Office Expenses, Tax on Rental Income, Tax for Influencers and Content Creators (`tax-for-content-creators-south-africa`), Income Tax Return Filing Dates, SARS Auto-Assessment. Files: `data/imports/za-46-*.csv` to `za-50-*.csv`, `page-text-ZA-<slug>-2026-12-14.csv`, `reference-sources-za-influencers-2026-12.csv`.
- Sources are SARS pages (home office, rental income, influencers, filing season). The creators page reuses the VAT and turnover tax cards (`link_type` also). Both filing pages carry dates for the 2026 filing season, so they need a refresh when SARS posts the next season's dates (about July 2027).
- Left out on purpose: the home office page's R2 million primary residence figure (the Budget FAQ gives R3 million, see the 4 December notes), and PDF-only topics (foreign employment income exemption, penalties, Employment Tax Incentive), which the fetcher cannot read.
