# Canada content map (plan)

Status: **plan only, first written on 25 November 2026.** Nothing is built: no figures, page text, CSVs, migrations or code exist for
Canada, and the server and database were not touched. The tables hold **no figure values**: a value goes into a CSV only after it has
been read off its official page on the day the CSV is built (`core.md`). Where a page's kind of figure is named, it is a label, not a value.

Everything about sources was read from the Mac on 25 November 2026 with `scripts/read-source.php` (VPN state unknown, no search summaries
used). Addresses are either **read** (the fetcher returned the page) or **to find** (a guess that returned nothing, or a page whose figure
is not in the text the fetcher sees). Written in the shape of `nz-content-map.md`, which is the template.

Target: about 15 to 20 pages at launch, imported as hidden drafts, then `is_active = 1` on the `CA` row and a drip. This plan proposes **20**.

## What already exists in code for Canada

| Where | What is already there |
|---|---|
| `includes/placeholders.php`, `COUNTRY_TAX_YEARS` | `'CA' => month 1, day 1, style 'single'`. Calendar tax year, `{tax_year}` shows **2026**. Needs no change |
| `includes/functions.php`, `COUNTRY_WORDING` | `CA`: short "Canada", adjective "Canadian", sources "the Canada Revenue Agency, Employment and Social Development Canada and the Bank of Canada" |
| `includes/text-checks.php`, `COUNTRY_TEXT_RULES` | `CA` entry added 30 Nov 2026 (approved): em dash, ordinal dates, day-first dates, ".00" on whole dollars, British "-ise" spellings |
| `jurisdictions` row, sources, allowlist | **Nothing yet.** No `CA` row, no Canadian domain in `FACT_SOURCE_ALLOWLIST`. Next free migration: **035** |
| Homepage, About, legal pages | Already mention Canada |

## Can the site read them? (tested 25 November 2026, Mac)

| Site | Result | Notes |
|---|---|---|
| `canada.ca` (CRA, ESDC, Service Canada, FCAC all sit here) | **Read** | Many pages are short because tables load from links: the federal tax rates page gave 1,894 characters with no bracket figures. The EI, CPP, OAS, TFSA and FHSA pages did state figures |
| `bankofcanada.ca` | **Read** (10,652 characters on the policy interest rate page) | Whether it states the rate as text is still to confirm. No Cloudflare block, unlike the Reserve Bank of NZ |
| `cdic.ca` | **Read** the home page | The home page does not state the protected amount. Find the "what's covered" page |
| `cmhc-schl.gc.ca` | **Read** the home page | Find the page that states the minimum down payment rules |
| `ontario.ca` | **Read** (minimum wage page states the current rate, the student rate and the previous three years) | Province pages need their own domains |
| `fin.gc.ca` | Not read (command lost in the batch) | Retest if the legislation or budget notes are needed |

Server read test (`check-source-access.php --country=CA`) is **not run**: it needs the allowlist and source rows first, and the server run needs Richard's OK.
Pattern to expect from NZ: IRD-type sites read, central-bank and housing-agency sites may refuse. Here none refused on the Mac.

## Things that differ from the UK, Australia and New Zealand

1. **Provinces and territories.** Ten provinces and three territories set their own income tax (on top of the federal tax), minimum wage, leave rules,
   land transfer taxes and more. This is the biggest design decision (Decision A).
2. **Quebec is separate.** Quebec runs its own pension (QPP rather than CPP), parental plan (QPIP) and tax return (Revenu Québec). Every CPP and EI
   page needs a line saying Quebec differs, and the sources must be read for that wording, not assumed.
3. **Two official languages.** Pages are written in English only. Source names keep the English form the site uses.
4. **The GST/HST credit no longer exists under that name.** The CRA page says it was renamed the **Canada Groceries and Essentials Benefit (CGEB)** as of July 2026,
   and payments now include provincial and territorial amounts. This is the dated-change page of the set (page 19). Write only what the CRA says.
5. **GST is federal, HST is provincial-blended, PST and QST are provincial.** One GST/HST page covers the federal rate and says which provinces use which tax. The CRA page
   `charge-collect-which-rate.html` (read) carries the rate-by-province table.
6. **Registered plans are a core subject**, with no UK or AU equivalent in one set: TFSA, RRSP, FHSA, Home Buyers' Plan. Annual limits change each 1 January.
7. **Money.** Canada and the US both write "$". Proposed: bare "$" on Canadian pages, as AU and NZ do; the currency code is `CAD`. **Decision B.**
8. **Spelling and dates.** Canadian English: -our (colour), -ize or -ise (government uses both; Decision C), centre, licence (noun) and license (verb). Government dates read
   "January 1, 2027". Decide whether to follow that or the AU/NZ style "1 January 2027" (Decision C).
9. **Tax year is the calendar year**, so `{tax_year}` shows 2026 and most figures change on 1 January. The EI page already lists a 2027 row (read 25 November), so a card for a
   future year will exist on some pages: leave the year out of the title in that case, as on the NZ pages.
10. **Rate page:** the Bank of Canada policy interest rate (page 9), with the rate-page rules (no rate in any field, no rising or falling, title names the subject).
    The Bank publishes its decision dates on its own site: read them live, never from memory.

## To do

Kept up to date as the work goes. Last updated 25 November 2026.

- [x] Plan written and sources tested (25 November).
- [x] **Decisions A to F settled (25 November, Richard: "go with your recommendations").**
- [x] Slug check on the local database: 0 collisions (25 November).
- [x] `FACT_SOURCE_ALLOWLIST`: `canada.ca`, `bankofcanada.ca`, `cdic.ca`, `cmhc-schl.gc.ca` added (`includes/fact-writer.php`, not yet committed).
- [x] Migrations 035 (CA row, inactive, 13 regions) and 036 (16 source rows) written and applied on MAMP. `check-source-access.php --country=CA` from the Mac: 16 of 16 read. Not yet committed or on the server.
- [x] `docs/house-style/ca.md` written.
- [x] `check-source-access.php` on the server (25 November, with Richard's OK, by `--url` because the rows are not there yet): 16 of 16 read.
- [ ] Find the pages marked "to find" (basic personal amount, GST/HST registration threshold, RRSP limit and Home Buyers' Plan pages, capital gains, mortgage down payment, federal minimum wage, CGEB amounts) and add their source rows in a later migration (037 or later).
- [x] Commit and deploy 035 and 036, then build page 20 (Minimum wage) as the reference page (done 25 November).
- [x] All 20 pages built and on the server (25 to 26 November); launched 26 November 2026 (see the build log).
- [x] Canada glossary: 50 terms live on the server (7 December 2026, see the build log).

## Decisions (all settled 25 November 2026 as recommended)

- **A.** Provinces: 13 sub-jurisdiction rows (done, migration 035). Federal pages first, provincial pages in the second wave.
- **B.** Money: bare "$".
- **C.** Canadian English with -ize, and dates as "January 1, 2027".
- **D.** Allowlist: `canada.ca`, `bankofcanada.ca`, `cdic.ca`, `cmhc-schl.gc.ca` (done). A province's domain is added when its page is built.
- **E.** Categories: Tax; Savings & Investments; Retirement & Pensions; Mortgages & Property; Work & Benefits.
- **F.** Drip: run Canada alongside Australia and New Zealand.

The original options are kept below for the record.

### Decisions as first put (Richard)

- **A. Provinces.** Options: (1) federal pages only at launch, with one-sentence "your province may differ" lines; (2) add 13 sub-jurisdiction rows (`CA-ON` and so on, as AU got eight and NZ
  sixteen) and give minimum wage and land transfer tax a province each, starting with Ontario, British Columbia, Alberta and Quebec. **Recommended: add the 13 rows, build federal pages first, and add provincial pages in the second wave.**
- **B. Money:** bare "$" (recommended) or "CA$".
- **C. Spelling and dates:** Canadian English with -ize/-ise settled, and "January 1, 2027" (government style) or "1 January 2027".
- **D. Allowlist.** `canada.ca` covers CRA, ESDC and Service Canada but also every other federal page. Unlike `gov.au` it is one national government, and each card source is checked page by page, so I recommend adding `canada.ca` itself. Also needed: `bankofcanada.ca`, `cdic.ca`, `cmhc-schl.gc.ca`, and a province's own domain (`ontario.ca`) if a provincial page is built. **Allowlist is a code change: ask first.**
- **E. Category names:** Tax; Savings & Investments; Retirement & Pensions; Mortgages & Property; Work & Benefits (the proposal below).
- **F. Drip:** AU runs 3 a week until early January and NZ 3 a week for about six weeks. Run Canada alongside, or start after NZ finishes?

## The launch set: 20 pages proposed

Fact keys would start `ca_`. Slugs are proposed; the collision check settles them. **Read** says what was seen on 25 November: OK, or what is still to find.

### Tax (5 pages)

| # | Page and slug | Why | Planned figures | Source (read 25 Nov) | Read | Changes when |
|---|---|---|---|---|---|---|
| 1 | **Federal income tax rates** `income-tax-rates-canada` | The anchor tax page, tests the calendar year | Federal brackets and rates | `canada.ca/.../canadian-income-tax-rates-individuals-current-previous-years.html` links to the figures: the fetcher saw no brackets, so **find the linked page that states them** | To find | 1 January (indexed) or on a law change |
| 2 | **Basic personal amount** `basic-personal-amount-canada` | The tax-free amount, like AU's threshold | The federal amount, and the maximum and minimum if the page states a range | `canada.ca/.../line-30000-basic-personal-amount.html` (read; read it in full for the figure) | OK, figure to confirm | 1 January |
| 3 | **GST/HST** `gst-hst-canada` | Federal rate plus the province table | GST rate, HST rates by province, small supplier threshold | `canada.ca/.../charge-collect-which-rate.html` (read, states the GST rate and a PST example). The registration threshold page address guessed wrongly: **find it from the CRA's GST/HST registration page** | OK, threshold to find | When the law changes |
| 4 | **Capital gains tax** `capital-gains-tax-canada` | The Canadian counterpart of the UK and US pages. **Dated-change page:** inclusion rate rules were proposed to change and the change was later cancelled (my recollection, unverified) | Inclusion rate, any lifetime exemption | CRA capital gains pages (to find) | To find | Law changes. Write only what the page says |
| 5 | **Canada Pension Plan contributions** `cpp-contributions` | Deductions through payroll, tests two tiers (CPP and CPP2) and the Quebec note | Contribution rate, maximum pensionable earnings, basic exemption, maximum employee contribution, CPP2 rate and ceiling | `canada.ca/.../cpp-contribution-rates-maximums-exemptions.html` (read, yearly table) and the CPP2 page linked from it | OK | 1 January |

### Savings and investments (5 pages)

| # | Page and slug | Why | Planned figures | Source | Read | Changes when |
|---|---|---|---|---|---|---|
| 6 | **TFSA** `tfsa-contribution-limit` | The flagship Canadian savings account | Annual dollar limit by year | `canada.ca/.../tax-free-savings-account.html` (read, the contribution-room guide) and `.../mp-rrsp-dpsp-tfsa-limits-ympe.html` (read: has a TFSA limit table by year, 2026 shown) | OK | 1 January |
| 7 | **RRSP contribution limit** `rrsp-contribution-limit` | The tax-deferred retirement account | Dollar limit, 18% earned income rule | Same CRA limits table (read). The RRSP page address I guessed (`rrsp-fhsa-limit.html`) returned nothing: **find it from the RRSP overview** | OK for the dollar limit | 1 January |
| 8 | **First Home Savings Account (FHSA)** `first-home-savings-account` | The homebuyer account | Annual limit, lifetime limit, participation room first year | `canada.ca/.../first-home-savings-account.html` (read, states the first-year room; the other limits are on linked pages) | OK, rest to find | Rarely |
| 9 | **Bank of Canada policy interest rate** `bank-of-canada-policy-rate` | **The rate page** | Policy rate (1) | `bankofcanada.ca/core-functions/monetary-policy/key-interest-rate/` (read, 10,652 characters; the rate may be in a table the fetcher flattens, **confirm it shows as text**) | OK, figure to confirm | Scheduled announcement dates. Read the calendar live |
| 10 | **CDIC deposit insurance** `cdic-deposit-insurance` | Like FSCS and the Financial Claims Scheme | Protected amount per category per member institution | CDIC "what's covered" page (the home page read but does not state it): **find it** | To find | Rarely |

### Retirement and pensions (3 pages)

| # | Page and slug | Why | Planned figures | Source | Read | Changes when |
|---|---|---|---|---|---|---|
| 11 | **Old Age Security** `old-age-security` | The basic public pension | Eligibility age, maximum monthly amounts by age band, the income recovery threshold | `canada.ca/en/services/benefits/publicpensions/cpp/old-age-security/payments.html` (read: lists maximum monthly amounts for 65 to 74 and 75 and over, with income limits) and `.../benefit-amount.html` (read) | OK | Quarterly (OAS is indexed in January, April, July and October) |
| 12 | **Guaranteed Income Supplement** `guaranteed-income-supplement` | The income-tested top-up | Maximum monthly amounts by situation, income limits | Same payments page (read) | OK | Quarterly |
| 13 | **CPP retirement pension amount** `cpp-retirement-pension` | Pairs with page 5 | Maximum monthly amount at 65, average amount, age adjustments (60 and 70) | `canada.ca/en/services/benefits/publicpensions/cpp/cpp-benefit/amount.html` (read, 7,078 characters) | OK, to read in full | 1 January |

### Mortgages and property (2 pages)

| # | Page and slug | Why | Planned figures | Source | Read | Changes when |
|---|---|---|---|---|---|---|
| 14 | **Home Buyers' Plan** `home-buyers-plan` | Withdrawing from an RRSP to buy a home | Withdrawal limit, repayment period | The CRA page (the address I tried failed): **find it from the RRSP page** | To find | Rarely |
| 15 | **Minimum down payment and mortgage insurance** `minimum-down-payment-canada` | Canada's rule that a smaller down payment needs insured mortgages | Minimum down payment tiers, the price ceiling for insured mortgages | CMHC or FCAC page (**find it**: the CMHC home page read but states no figures). A dated-change risk (rules were revised in recent years) | To find | When rules change |

### Work and benefits (5 pages)

| # | Page and slug | Why | Planned figures | Source | Read | Changes when |
|---|---|---|---|---|---|---|
| 16 | **Employment Insurance premiums** `ei-premiums` | The payroll deduction page, with a **2027 row already published** | Rate, maximum insurable earnings, maximum premiums | `canada.ca/.../ei-premium-rates-maximums.html` (read: the table lists years including 2027 and 2026) | OK | 1 January |
| 17 | **EI regular benefits** `ei-regular-benefits` | Like Jobseeker pages | Benefit rate as a share of earnings, maximum weekly amount, maximum weeks | `canada.ca/en/services/benefits/ei/ei-regular-benefit/benefit-amount.html` (read: states a share of earnings and the 45-week maximum) | OK | 1 January |
| 18 | **Canada Child Benefit** `canada-child-benefit` | The family payment | Maximum amounts per child by age, income thresholds | `canada.ca/.../canada-child-benefit-overview.html` (read; **no dollar figures on the overview**). Its sub-page "how much you can get" is linked: find the figures page | To find | Payment year runs July to June |
| 19 | **Canada Groceries and Essentials Benefit** `canada-groceries-and-essentials-benefit` | **Dated-change page**: the GST/HST credit became this in July 2026 | Amounts and income thresholds as the CRA states them | The CRA's CGEB pages (the old credit page, read, says it was renamed and points to them). **Find the CGEB amounts page** | To find | Payment year runs July to June |
| 20 | **Minimum wage** `minimum-wage-canada` (**the reference page**) | Simple, one source. Tests the provincial layer | Federal minimum wage (for federally regulated workers), then one province's general and student rates | Federal page (to find) and, if provinces are in, `ontario.ca/document/your-guide-employment-standards-act-0/minimum-wage` (read: current rate, student rate, previous three years, with the October 1 change date) | OK for Ontario | Federal April 1 (my recollection), Ontario October 1: read each page for the date |

Ranking if 20 is too many: drop 15 (minimum down payment) and 4 (capital gains) first. Both depend on pages not yet found and carry dated-change risk.

## What each page exercises

| Pipeline part | Pages |
|---|---|
| Reference page that settles `ca.md` | 20 |
| Rate page (checked every 42 days or less) | 9 |
| Quebec note (a rule that differs in Quebec) | 5, 13, 16, 18 |
| Provincial layer | 3 (HST table), 20 (minimum wage) |
| Figures that change on 1 January (`previous_value`, `effective_from`) | 1, 2, 5, 6, 7, 13, 16, 17 |
| Indexed quarterly (card sources are stable pages) | 11, 12 |
| Dated change or renamed benefit | 4, 15, 19 |
| Same subject in two countries (slug suffix `-canada`) | 1, 3, 4, 5 (CPP is unique), 20 |
| Shared card | 6 and 8 (TFSA, FHSA with the RRSP room), 5 and 13 (CPP) |

## Slugs

Subject slugs are unique across countries. Slugs above carry `-canada` where UK, AU, NZ or the US will want the same subject. A repository search found no Canada slug in any CSV; **run
this on the local database before importing anything** and rename any row it returns:

```
SELECT slug, status FROM subjects WHERE slug IN (
  'income-tax-rates-canada','basic-personal-amount-canada','gst-hst-canada','capital-gains-tax-canada',
  'cpp-contributions','tfsa-contribution-limit','rrsp-contribution-limit','first-home-savings-account',
  'bank-of-canada-policy-rate','cdic-deposit-insurance','old-age-security','guaranteed-income-supplement',
  'cpp-retirement-pension','home-buyers-plan','minimum-down-payment-canada','ei-premiums',
  'ei-regular-benefits','canada-child-benefit','canada-groceries-and-essentials-benefit','minimum-wage-canada');
```

Public addresses will be `/ca/<category>/<subcategory>/<slug>/`. Take the real address from the sitemap.

## The jurisdiction row (migration 035, check the folder first)

| Column | Value |
|---|---|
| `code`, `name`, `url_prefix` | `CA`, Canada, `ca` |
| `currency_code`, `locale` | `CAD`, `en-CA` |
| `tax_year_start_month`, `tax_year_start_day` | 1, 1 (agrees with `COUNTRY_TAX_YEARS`) |
| `is_active` | **0** until launch (a later migration sets it to 1, as `034_new_zealand_launch.sql` did) |
| Sub-regions (Decision A) | 13 rows: `CA-AB`, `CA-BC`, `CA-MB`, `CA-NB`, `CA-NL`, `CA-NS`, `CA-NT`, `CA-NU`, `CA-ON`, `CA-PE`, `CA-QC`, `CA-SK`, `CA-YT` |

No semicolons in migration comments or text. Source rows (migration 036, modelled on 033) carry `publisher` set to the body's full name (Canada Revenue Agency, Employment and Social Development Canada, Service Canada, Bank of Canada, Canada Deposit Insurance Corporation, Canada Mortgage and Housing Corporation).

## Order of work

1. Richard settles Decisions A to F and approves the page list. Run the slug check.
2. Allowlist change (approval first) and migrations 035 and 036 (jurisdiction row, sources). Test on MAMP.
3. Write `docs/house-style/ca.md` from `nz.md` (points above: spelling, dates, money, Quebec line, province rule, official names).
4. Run `check-source-access.php --country=CA` on the Mac, and on the server after asking.
5. **Page 20 first (reference page)**: card audit, sources read live, CSV as a hidden draft, text, claims table, review. Add its "Reference page" section to `ca.md`.
6. Then batches of about four:
   - Batch A (tax): 1, 2, 3, 5
   - Batch B (registered plans): 6, 7, 8, then 14
   - Batch C (public pensions): 11, 12, 13, 16
   - Batch D (benefits): 17, 18, 19
   - Batch E (rate, protection, dated): 9, 10, 4, 15
7. Preflight on the server, set `is_active = 1` (a launch migration), check `/ca/` answers 200, queue the drip with
   `php scripts/run-jobs.php --enqueue=drip_country --payload='{"country":"CA","per_week":3}' --unique=drip_country:CA`. Keep one `run-jobs.php` row in hPanel.

## Lessons from the UK, Australian and NZ builds, applied to Canada

| Lesson | What it means for Canada |
|---|---|
| Card audit first | Every card checked against its source before text. No card note without a source |
| Read sources before drafting | The 25 November reading only confirmed the kind of figure. Each page is read in full again on its build day |
| Allowlist before reference sources | Add every needed domain in one change (Decision D) |
| Renamed or moved pages | **Already seen:** the GST/HST credit is now the CGEB, and its old page is a pointer. Re-find each address from the page's own links |
| Never take a figure from a search summary | None was used. Capital gains and the rule changes marked "my recollection" must be read from the CRA |
| Dated wording to track | Capital gains, CGEB, mortgage insurance rules, any "from January 1" wording. Each goes in the key dates in `docs/TODO.md` when built |
| Rate-page rules | Page 9 only. No rate in any field, no placeholder, nothing about rising or falling, title names the subject |
| Short pages beat padded ones | CRA and Service Canada pages are short and formulaic: restructure sentences, do not swap words, and rerun the near-copy check |
| Check the VPN before blaming a site | Retest any failure with the VPN on before drawing conclusions |
| `{tax_year}` fills from the latest card | A page with a 2027 card (EI) leaves the year out of its title |

## Second wave (the drip, not in the launch set)

Update 3 December 2026: the federal pages in this list were written that day (see the first row of the build log). What remains is below: provincial pages, QPP and QPIP, the stress test, the dividend tax credit and the age amount.

| Page | Why it waits |
|---|---|
| Provincial minimum wages (one page per province, or one table) | Needs Decision A and a source per province |
| Provincial land transfer tax (Ontario, British Columbia, Quebec) | Province domains |
| Provincial income tax rates | Province domains, and Quebec's separate return |
| Canada Student Loans | Source to find |
| Registered Disability Savings Plan, RESP and the Canada Education Savings Grant | CRA and ESDC pages |
| Quebec Pension Plan, QPIP | Retraite Québec and Revenu Québec sites, not tested |
| Tax on dividends and the dividend tax credit | CRA |
| Statutory holidays and annual vacation (federal and by province) | Needs Decision A |
| Parental benefits (EI maternity, parental) | ESDC pages |
| Mortgage stress test (minimum qualifying rate) | OSFI or Department of Finance |
| Canada Workers Benefit, Canada Disability Benefit | CRA, ESDC |

## Build log

| Page | Status |
|---|---|
| Canada glossary batch 4, 50 terms, 24 December 2026 | `data/imports/glossary-ca-2026-12-batch4.csv` (`fa6ceaa`), imported on the server with `--reviewed`; Canada has 101 terms. Capital gains and loss terms, RDSP and TFSA terms, EI benefit terms and mortgage terms, all read live from canada.ca (CRA, Service Canada, FCAC). 50 qualify for their own page and wait for `drip_glossary`. Copy audit clean after one Canada Child Benefit rewrite; related pages added to nine terms; live check-site 512 pages, 0 failures. Detail in `docs/TODO-done.md` |
| Canada glossary, 50 terms, 7 December 2026 | Two batches of 25 terms in `data/imports/archive/glossary-ca-2026-12-batch1.csv` and `batch2.csv`, each read live from canada.ca, cdic.ca, cmhc-schl.gc.ca or bankofcanada.ca (no new allowlist domain). Committed `254b2c8`, `b8d713c`, `ade241a`, `56bf3d3` and `2366252`, imported on the server with `--reviewed`, live check-site 278 pages (the one failure is `/sg/`, not from this work). 49 terms qualify for their own page and wait for `drip_glossary`; Policy interest rate is an A-Z entry only. Left out: Quebec Pension Plan, QPIP and Revenu Québec (need a Quebec domain on the allowlist, ask first) and refundable or non-refundable tax credit (no official definition found). The federal pay terms (minimum wage, general holidays, annual vacation, overtime, bereavement leave) cover federally regulated workplaces only. bankofcanada.ca returned 403 after about three quick reads and recovered later. List and detail in `docs/TODO.md`, rules in `docs/house-style/glossary.md` |
| Second wave: 30 federal pages, 3 December 2026 | `ca-21` to `ca-50` (subjects 193 to 222 on MAMP), all hidden drafts. Registered accounts: Canada Education Savings Grant, Canada Learning Bond, RDSP. Retirement: CPP survivor's pension, CPP disability benefit, CPP death benefit, Allowance, Allowance for the Survivor, RRIF minimum withdrawal. Work and benefits: EI maternity and parental, EI sickness, EI caregiving, Canada Workers Benefit, Canada Disability Benefit, Canadian Dental Care Plan, Canada Student Loans and Grants, and in pay and leave Federal Annual Vacation, General Holidays, Hours of Work and Overtime, Medical Leave and Bereavement Leave. Tax: Disability Tax Credit, Medical Expense Tax Credit, Child Care Expenses Deduction, Canada Employment Amount, Pension Income Amount, Tax Filing Deadline, Principal Residence Exemption, Lifetime Capital Gains Exemption. Mortgages: Home Buyers' Amount. Every figure was read live from canada.ca (no search summary used for a figure). All 423 claims in `docs/claims-tables/ca-claims-tables-2026-12-03.md` were checked against the page text by program. Not built: dividend tax credit (no rates stated on the CRA page) and age amount (page would not load). Not yet on the server. No new allowlist domain needed |
| Launch, 26 November 2026 | Preflight on the server: `CA 0`, 20 draft subjects (ids 98 to 117), all four text fields and a published card on each, worker running, no failed jobs. Migration `037_canada_launch.sql` (`is_active = 1` on the CA row) tested on MAMP (`/ca/` 200, draft page 404, no Canada URLs in the sitemap), pushed as `b5217db` and applied by the auto-deploy. `/ca/` answers 200 on the live site. Drip queued as job #3 (`drip_country:CA`, 3 a week). First page published by running the worker once by hand at 23:11 UTC: Federal Minimum Wage (`/ca/work-and-benefits/pay-and-leave/minimum-wage-canada/`, 200, in the sitemap, title and meta description fill correctly, no placeholder left unfilled); an unpublished draft answers 404. Next slot about 29 November 07:11, then Income Tax Rates and so on in id order (Capital Gains Tax is 19th) |
| Batch E: Bank of Canada policy interest rate, CDIC deposit insurance, Capital gains tax, Minimum down payment, 26 November 2026 | `ca-17` to `ca-20` (subjects 114 to 117). New subcategories `savings-and-investments` / `interest-rates` and `deposit-protection`, `tax` / `capital-gains`, `mortgages-and-property` / `buying-a-home`. 14 cards. The Bank of Canada page is the rate page (`ca_boc_rate` checked every 42 days; text has no rate or direction; the announcement schedule to December 2027 is read live). CDIC: $100,000 per category per member institution; Budget 2026 proposals (CDIC news, 25 November 2026) are described as not yet in force. Capital gains: card is the CRA's stated 2025 inclusion rate (50%); 2026 rests on the CRA's January 2025 notice and Finance Canada's 15 September 2026 release proposing to cancel the increase; no lifetime exemption figure. Minimum down payment: FCAC table and CMHC cap of $1.5 million; the FCAC page's line about $1 million is left out because it contradicts its own table. 11 reference sources. Texts 414 to 467 words, 0 close copies. Committed one page at a time, not yet on the server. **That makes 20 Canada pages built (subjects 98 to 117), all planned launch pages** |
| Batch D: EI regular benefits, Canada child benefit, Canada Groceries and Essentials Benefit, 25 November 2026 | `ca-14` to `ca-16` (subjects 111 to 113), new subcategory `work-and-benefits` / `benefits`. 28 cards: EI regular benefits from Service Canada ($729 weekly maximum, 55%, 14 to 45 weeks, 420 to 700 hours, $25,921 family supplement limit); the CCB from the CRA indexation page (2026 column, effective July 1, 2026) because the CRA's own CCB pages (updated 2025-11-19) still show the July 2025 to June 2026 year, so no payment dates are in the text; the CGEB maximums, base amounts, phase-in and phase-out thresholds and six income cut-offs, with the 2025-26 values as previous. 4 reference sources (two each for the CCB and the CGEB). Texts 412 to 509 words, 0 close copies. Committed one page at a time, not yet on the server. Not built: the temporary EI measures page, CGEB payment dates, CCB shared custody |
| Batch C: Old Age Security, Guaranteed Income Supplement, CPP retirement pension, EI premiums, 25 November 2026 | `ca-10` to `ca-13` (subjects 107 to 110). OAS, GIS and CPP in new category `retirement-and-pensions` (subcategories `old-age-security`, `canada-pension-plan`); EI premiums in `tax` / `payroll-deductions` beside CPP contributions. 20 cards read live from Service Canada and the CRA: OAS maximums and income limits for October to December 2026 (quarterly, so no `tax_year`), the OAS recovery tax threshold (`tax_year` 2025, so the text uses `{tax_year}` for it), GIS maximums and four income limits, the CPP maximum and average at 65, and the 2026 federal and Quebec EI premiums with 2025 as previous. The same Service Canada page resolves under `.../publicpensions/cpp/old-age-security/` and `.../publicpensions/old-age-security/`, so migration 036's form was reused for cards. 8 reference sources. Texts 391 to 448 words, 0 close copies. Committed one page at a time, not yet on the server. Not built: Allowance and Allowance for the Survivor amounts, the 2027 EI row |
| Batch B: TFSA, RRSP, FHSA, Home Buyers' Plan, 25 November 2026 | `ca-06` to `ca-09` (subjects 103 to 106). TFSA, RRSP and FHSA in new category `savings-and-investments` / `registered-accounts`, Home Buyers' Plan in new category `mortgages-and-property` / `first-home-buyers`. 9 cards read live from the CRA (TFSA $7,000 limit; RRSP $33,810 limit with 18% share and $2,000 excess buffer; FHSA $8,000 first-year room and $40,000 lifetime limit; HBP $60,000 limit, 15-year repayment and the 5-year temporary relief for first withdrawals from 2022 to 2028). The RRSP and HBP addresses sit under `.../topics/rrsps-related-plans/` (plural), found by search and then read in full. 14 reference sources (all CRA). Texts 448 to 569 words, 0 close copies. Committed one page at a time (`8e65da2`, `ed3fddb`, `c35135c`, `a772bce`), not yet on the server. Not built: cumulative TFSA room table, FHSA carry-forward cap (not stated plainly), the 2027 RRSP limit |
| Batch A: Federal income tax rates, Basic personal amount, GST and HST, CPP contributions, 25 November 2026 | `ca-02` to `ca-05` (subjects 99 to 102), category `tax`, subcategories `income-tax`, `gst-hst`, `payroll-deductions`. Income tax: five 2026 federal bands and rates from the CRA current-year page, 2025 values as previous (the first-band rate fell from 15% to 14% on July 1, 2025, so the 2025 value is 14.5%); provincial rates are on the same page and left for the second wave. Basic personal amount: maximum and minimum from the CRA indexation page (the line 30000 page is still on tax year 2025, so it is a reference source only), with the two band limits shared from the income tax page. GST and HST: 5%, 13%, 14% and 15% from the place-of-supply page, $30,000 small supplier limit from the registration page. CPP: 2026 CPP and CPP2 limits (the CPP table also lists a 2027 row at 5.75%, not built on, to retest in January). Texts 262 to 407 words, 0 close copies. Committed one page at a time (`673bb0d`, `c68104d`, `7a2a4c0`, `a1eac1c`), not yet imported on the server |
| 20 Federal minimum wage (reference page), 25 November 2026 | `data/imports/ca-01-minimum-wage.csv`: three cards read live from Service Canada's 'Pay and minimum wage, deductions, and wage recovery' page (federal rate effective April 1, 2026 with the April 1, 2025 rate as the previous value, and the room and board deductions of 50c a meal and 60c a day). Three reference sources: the March 24, 2026 news release (indexing rule), 'Who is covered' and the Part III industry list. Text 559 words, 0 close copies. Province rates left to the second wave (Decision A). Page subject 98 on MAMP, hidden draft. Approved by Richard and committed; not yet imported on the server. Key date: 1 April 2027 |
| Groundwork, 25 November 2026 | Decisions A to F settled. Allowlist, migrations 035 and 036 and `ca.md` done on the Mac (see To do). Pages found since the plan: federal brackets are on `.../tax-rates-brackets/current-year.html` (states the bands as text), the Bank of Canada page shows its rate history as text, CDIC's `/depositors/whats-covered/` states the per-category limit, the CGEB page is `.../canada-groceries-essentials-benefit.html`, and the CCB amounts are on `.../canada-child-benefit-we-calculate-your-ccb.html`. Source rows added for those that state a figure. Basic personal amount still has no page that states it |
| Planning, 25 November 2026 | Plan written. About 30 addresses tested from the Mac. The Canada.ca, Bank of Canada, CDIC, CMHC and Ontario sites read; none refused. The GST/HST credit page says it was renamed the Canada Groceries and Essentials Benefit in July 2026. The federal tax rates page and the CCB overview read but state no figures (linked pages to find). No figure entered anywhere. A fault found in `scripts/read-source.php` (see TODO) |
