# Articles: plan (7 Dec 2026)

Status: planning only. Nothing built. Earlier decisions (2 Dec 2026) are in `docs/TODO.md`, section "Articles: supporting pages".

## Decisions (Richard, 7 Dec 2026)

1. **What an article is:** a guide or an explainer that goes further into a topic than a fact page can. **No news** (too big a commitment).
2. **Length and voice:** about 600 to 1,200 words is the starting guess, but **SEO is the main factor**: the length, title and structure follow what the searcher's query needs and what the pages ranking for it do. Plain, no advice wording, every figure a live `{fact:key}` placeholder, every claim on a cited official page.
3. **Links:** an article can link to **several** fact pages (many-to-many).
4. **Release:** articles get **their own drip**, like the glossary (a separate setting and job, so they never slow the fact-page drip).
5. **Batches:** **5 articles at a time per country**, starting with the UK.

## Choosing a topic (SEO first)

An article is written only when all of these hold:
- A real query exists. Evidence, in order of strength: a query in `search_console_queries` already showing a page of ours at a weak position or with no good landing page; a question a fact page's own queries keep raising; a clear search intent that no fact page answers (how-to, "can I", "what happens if", comparisons, "how is X worked out").
- A fact page cannot answer it without bloating (otherwise improve the fact page).
- An official page can support every claim.
- It belongs to one country and links to two or more of that country's fact pages (and the reverse: fact pages list it under "Further reading").

Each topic proposal states: the target query, the intent (how-to, explainer, comparison, worked example), why a fact page can't do it, the official sources, the fact pages it links to, and a length based on the competing results. We read the search results first (free) rather than assume a word count.

## Build (when the topics are settled)

- Migration 057 (check the folder first): `jurisdiction_id` (required), `meta_title`, `meta_description`, `reviewed_at`, `released_at` on `article_templates`; `subject_articles` link table (subject, article, sort order).
- Public: `/uk/guides/<slug>/` (route to settle; replaces the dormant `/article/<slug>`), per-country index, sitemap entries, canonical, JSON-LD (`Article`), noindex removed only for released articles. "Further reading" block on fact pages (only when a page has some). Design changes update `docs/design-style.md`, then `npm run build:css`.
- Importer: `scripts/import-articles.php`, mirroring `import-page-text.php` (dry run first, text checks, source allowlist, figure placeholders resolve to existing facts).
- Drip: `drip_articles` job like `drip_glossary` (`app_settings` pace, default 1 a day, section on `/admin/drip.php`, queue by demand then oldest).
- Nightly check: articles that quote figures join the check queue (`docs/nightly-checks.md`).
- House style: `docs/house-style/articles.md` (voice, structure, headings, intro, "last checked" line, no advice).
- Glossary links: auto-linking applies to article text; `glossary-links.php` extends to articles later.

## Per-article routine

Propose topics (Richard approves) → read the sources live and the top search results → draft CSV → import on MAMP → triage and near-copy check → Richard reviews → one commit per article → server dry run → import → stamp reviewed → live `check-site`.

## First batch: UK (5), approved by Richard 7 Dec 2026

Chosen from Search Console (7 Nov to 4 Dec 2026, 28 days, 22 clicks site-wide, so these are demand signals, not proof) and a check of the top results for each query cluster. Rate queries (2-year fixed mortgage, savings rates) are left to the live rate pages: comparison sites dominate them. Lengths are starting guesses from intent; competitor word counts were not measured.

| # | Working title | Target query | Intent | Official sources | Links to | Length |
|---|---|---|---|---|---|---|
| 1 | How tax on savings interest works | do I have to pay tax on my savings | Explainer, worked examples | GOV.UK tax-free savings, Personal Savings Allowance, starting rate | Savings tax, Cash ISA allowance, Income tax, Personal Allowance | 1,000 to 1,300 |
| 2 | PIP or Attendance Allowance: which one applies | difference between PIP and Attendance Allowance | Comparison, side-by-side table | GOV.UK PIP, Attendance Allowance | PIP and Attendance Allowance, Carer's Allowance | 600 to 800 |
| 3 | How student loan repayments are worked out | student loan repayment threshold, when does repayment start | Explainer | GOV.UK repaying your student loan | Student loan thresholds, Income tax, National Insurance | 800 to 1,000 |
| 4 | Renting in England: holding deposits and tenancy deposits | holding fee for rental, how much is a rental deposit | How-to and explainer, England only | GOV.UK Tenant Fees Act guidance, deposit protection | Tenancy deposits | 800 to 1,000 |
| 5 | How Premium Bonds work: limits, draws and prizes | how many premium bonds can you buy, when are premium bonds drawn | Explainer | NS&I (nsandi.com) | Premium Bonds | 700 to 900 |

Reserve: Carer's Allowance (earnings limit, carer premium, underlying entitlement).

Rules for drafting these: read every figure live from the official page (search summaries disagreed on the Carer's Allowance earnings limit and the student loan thresholds, so none is used). Every figure is a `{fact:key}` placeholder pointing at an existing published fact; add missing facts by CSV first. A claim in one search source that tax rates on savings income rise in April 2027 is unverified: check GOV.UK before it goes in, and probably leave it out. Tenancy deposits: England only, say so. Premium Bonds: no dated claims.

## First batch: Australia (5), approved by Richard 8 Dec 2026

Topics came from the published AU pages (7 of 45 on 8 Dec) and faint Search Console signals (AU queries had 0 clicks and under 20 impressions each). All five are written, approved, pushed and imported on the server with `--reviewed` on 8 Dec 2026. Source rule: the AU sources allowed are ato.gov.au, servicesaustralia.gov.au and fairwork.gov.au (and the other national bodies in `FACT_SOURCE_ALLOWLIST`); moneysmart.gov.au and dss.gov.au are not allowed.

| # | Article (slug) | CSV | Links to (P published, D draft on 8 Dec) | State |
|---|---|---|---|---|
| 1 | Medicare levy vs Medicare levy surcharge (`medicare-levy-vs-medicare-levy-surcharge`) | `articles-au-medicare-levy-vs-surcharge-2026-12.csv` | Medicare levy P, Medicare levy surcharge P, Income tax rates P | Queued, first in line |
| 2 | Tax-free threshold: second job, changing jobs and part of the year (`tax-free-threshold-second-job-or-part-year`) | `articles-au-tax-free-threshold-second-job-2026-12.csv` | Tax-free threshold P, Income tax rates P, Medicare levy P | Queued |
| 3 | How HELP repayments are worked out (`how-help-repayments-are-worked-out`) | `articles-au-help-repayments-worked-out-2026-12.csv` | HELP loan repayments P, Income tax rates P, Medicare levy P | Queued |
| 4 | Minimum wage and casual loading (`minimum-wage-and-casual-loading`) | `articles-au-minimum-wage-casual-loading-2026-12.csv` | Minimum wage P, Casual employment D, Annual leave D | Held: only 1 published page; releases once Casual employment or Annual leave is out |
| 5 | How the Age Pension income and assets tests work (`how-the-age-pension-income-and-assets-tests-work`) | `articles-au-age-pension-income-assets-tests-2026-12.csv` | Age Pension P, Age Pension income and assets tests D, Pensioner Concession Card D | Held: same reason |

Added fact: `au_casual_loading_nmw` (25% casual loading for award and agreement free casuals, Fair Work Ombudsman minimum wages fact sheet), owned by the Casual Employment page (`au-casual-loading-nmw-2026-12.csv`).

Things learned:
- **Unsourceable claims are left out.** The Age Pension article does not say that the lower of the two tests decides the rate, or that the home is not counted: no readable allowed page states either (Services Australia's asset types pages are hub pages or HTTP errors, its PDFs can't be read, DSS and MoneySmart don't say it). Add them if a readable official page turns up.
- **ATO and Services Australia pages are unstable.** They returned an "unavailable" notice or HTTP 403 or 0 for stretches on 8 Dec, from the Mac and the server. Retry, or use the address a card already cites (the old `/jobs-and-employment-types/tax-free-threshold/...` path worked when the newer one did not).
- **Don't re-use the ATO's or Fair Work's wording for a rule**: the near-copy check scores 60 to 70% on sentences that restate a rule. Restate in different order, and don't type dollar results that depend on a changing rate.
- `scripts/export-page-text.php` writes a dated CSV into `data/imports/` even when only reading a page: delete it afterwards.
- Reserves: how marginal tax rates work (overlaps Income tax rates); First Home Super Saver Scheme vs 5% Deposit Scheme; super contribution caps and carry-forward.

## First batch: New Zealand (5), approved by Richard 10 Dec 2026

Topics came from the NZ page set (no NZ Search Console signal yet). Written 10 Dec 2026, imported on MAMP first (article ids 11 to 15); since reviewed and imported on the server (server database checked 29 Dec 2026). All sources read live from the Mac. NZ sources allowed: ird.govt.nz, employment.govt.nz, workandincome.govt.nz, tenancy.govt.nz. Release: needs two linked fact pages published, so most will wait on the global drip (7 of 50 NZ pages were published on 10 Dec).

| # | Article (slug) | CSV | Links to (all drafts locally; check the server) | MAMP id |
|---|---|---|---|---|
| 1 | How KiwiSaver contributions work (`how-kiwisaver-contributions-work`) | `articles-nz-how-kiwisaver-contributions-work-2026-12.csv` | KiwiSaver contributions, Government contribution, Savings suspension | 11 |
| 2 | Can you take money out of KiwiSaver? (`when-you-can-take-money-out-of-kiwisaver`) | `articles-nz-kiwisaver-withdrawals-2026-12.csv` | First home, Withdrawal at 65, Hardship, Moving overseas | 12 |
| 3 | Renting in New Zealand: bonds, rent increases and ending a tenancy (`renting-in-nz-bonds-rent-increases-and-ending-a-tenancy`) | `articles-nz-renting-bonds-rent-ending-tenancy-2026-12.csv` | Tenancy bonds and rent increases, Ending a tenancy, Healthy homes, Boarding houses | 14 |
| 4 | Tax on rental property in New Zealand (`tax-on-rental-property-in-new-zealand`) | `articles-nz-tax-on-rental-property-2026-12.csv` | Rental income tax, Rental property interest deductions, Bright-line test | 15 |
| 5 | Redundancy, notice and trial periods (`redundancy-notice-and-trial-periods-new-zealand`) | `articles-nz-redundancy-notice-trial-periods-2026-12.csv` | Redundancy and notice periods, Trial periods, Annual holidays | 13 |

Things learned:
- A cents fact renders as "25 c" (value 25, unit c), so the government contribution rate is described as "a set amount for every dollar" instead of placing `{fact:nz_ksgc_rate}` in a sentence. A years fact renders "65 years": write "when you are {fact:nz_ks_age} old".
- The dating-word warning for "new" fires on link addresses such as `trial-periods-new-zealand`; it is harmless.
- Near-copy: bullet lists copied from an official list score 85 to 97%; turn them into a reordered sentence. Rule restatements stay at 60 to 67%.
- The 3% temporary rate reduction: IRD says the employee's rate falls to 3% and the employer may choose to lower theirs to match; read it twice before writing.

## First batch: Canada (5), approved by Richard 10 Dec 2026

Topics came from the Canadian page set (no Canadian Search Console signal worth using). Written 10 Dec 2026, imported on MAMP first (article ids 16 to 20); since reviewed and imported on the server (server database checked 29 Dec 2026). Every source read live from the Mac on canada.ca (allowlisted as a whole). Federal rules only; Quebec and provincial differences are named only where a source says them. No new facts were needed. The "Unlocks article" drip rule (10 Dec 2026) brings the linked pages forward once the articles are reviewed and imported on the server.

| # | Article (slug) | CSV | Links to | MAMP id |
|---|---|---|---|---|
| 1 | TFSA vs RRSP: how the two accounts differ (`tfsa-vs-rrsp-differences`) | `articles-ca-tfsa-vs-rrsp-2026-12.csv` | TFSA, RRSP, FHSA | 20 |
| 2 | First-time home buyer programs in Canada (`first-time-home-buyer-programs-canada`) | `articles-ca-first-time-home-buyer-programs-2026-12.csv` | FHSA, Home Buyers' Plan, Home Buyers' Amount, Minimum down payment | 18 |
| 3 | How Employment Insurance works (`how-employment-insurance-works`) | `articles-ca-how-ei-works-2026-12.csv` | EI regular, EI sickness, EI maternity and parental, EI premiums | 19 |
| 4 | CPP, OAS and GIS: how the three retirement payments fit together (`cpp-oas-and-gis-how-they-fit-together`) | `articles-ca-cpp-oas-gis-2026-12.csv` | CPP retirement pension, OAS, GIS | 17 |
| 5 | Capital gains when you sell property in Canada (`capital-gains-when-you-sell-property-canada`) | `articles-ca-capital-gains-selling-property-2026-12.csv` | Capital Gains Tax, Principal Residence Exemption, Lifetime Capital Gains Exemption | 16 |

Things learned:
- canada.ca pages carry a long menu before the text: read them with `--find` or skip to "You are here". Some canada.ca addresses return "HTTP 0 ... INTERNAL_ERROR" for a moment; retry. Guessed addresses fail the same way as real ones, so take addresses from the cards' reference sources.
- A cents fact renders "25 c" and a years fact "65 years"; write around them (as in the NZ batch).
- Typed legal figures (CPP and OAS ages, FHSA age limits) show as one notice. The CPP early and late percentages are left out of the text (set by law, not a card).
- The lifetime capital gains exemption figure is stated in the CRA guide "under proposed changes": the article says so. The capital gains inclusion rate is a card ({fact:ca_cg_incl}); the article says nothing about proposals to change it.
- Near-copy: official lists and one-line rules score 75 to 95% until reordered; paraphrase each rule rather than keeping its order.

## First batch: United States (5), approved by Richard 10 Dec 2026

Topics came from the US page set (no US Search Console signal used). Written 10 Dec 2026, imported on MAMP first (article ids 21 to 25); since reviewed and imported on the server (server database checked 29 Dec 2026). Sources read live from the Mac: irs.gov, ssa.gov, medicare.gov and cms.gov (all allowlisted). Federal rules only. No new facts were needed. Most US figures carry `tax_year` 2027, so `{tax_year}` in these articles shows 2027.

| # | Article (slug) | CSV | Links to | MAMP id |
|---|---|---|---|---|
| 1 | Traditional vs Roth IRA: how the two accounts differ (`traditional-vs-roth-ira-differences`) | `articles-us-traditional-vs-roth-ira-2026-12.csv` | IRA contribution limits, Required minimum distributions, Early retirement withdrawal penalty | 24 |
| 2 | When to claim Social Security (`when-to-claim-social-security-retirement-age-and-earnings-test`) | `articles-us-when-to-claim-social-security-2026-12.csv` | Retirement age, Earnings test, COLA, Taxation of benefits | 25 |
| 3 | Medicare enrollment: when to sign up and what late enrollment costs (`medicare-enrollment-when-to-sign-up-and-late-penalties`) | `articles-us-medicare-enrollment-and-late-penalties-2026-12.csv` | Enrollment periods, Late enrollment penalties, Part B premium, Part D costs | 21 |
| 4 | Self-employment tax and estimated payments (`self-employment-tax-and-estimated-tax-payments`) | `articles-us-self-employment-tax-and-estimated-payments-2026-12.csv` | Self-employment tax, Estimated tax payments, Late filing and payment penalties, QBI deduction | 22 |
| 5 | Selling your home: the capital gains exclusion and the NIIT (`selling-your-home-capital-gains-exclusion-and-niit`) | `articles-us-selling-a-home-taxes-2026-12.csv` | Home sale gain exclusion, Capital gains tax, Net investment income tax | 23 |

Things learned:
- Several IRS pages (Traditional and Roth IRAs, Roth comparison chart, IRA deduction limits) still show 2023 and 2024 figures and age 72 for required distributions: use the "Retirement topics" pages and the newsroom limits release, and never take a limit from the older pages. IRS pages carry a very long menu; the text starts after "Search Home".
- The IRS capital gains topic gives the 0%, 15% and 20% thresholds for 2025: the article leaves the thresholds out and points to the Capital Gains Tax page.
- The IRS estimated tax page does not list the four due dates in the text the fetcher sees, so the article names no dates.
- Years facts render "62 years", so write "when you are {fact:us_ss_earliest_age} old"; a months fact renders "7 months" (write "a period of {fact:...}").
- The Medicare Part D out-of-pocket limit fact was left out because the page it cites names 2026 while other figures are 2027.

## First batch: Ireland (5), approved by Richard 10 Dec 2026

Topics came from the Irish page set (no Irish Search Console signal used). Written 10 Dec 2026, imported on MAMP first (article ids 26 to 30); since reviewed and imported on the server (server database checked 29 Dec 2026). Sources read live from the Mac: revenue.ie, gov.ie, citizensinformation.ie, workplacerelations.ie, firsthomescheme.ie and centralbank.ie (all allowlisted). No new facts were needed. Irish style: single quotation marks, no serial comma, euro sign before the figure. Budget 2027 (announced 6 October 2026) measures that are not yet in force are not used.

| # | Article (slug) | CSV | Links to | MAMP id |
|---|---|---|---|---|
| 1 | How income tax, USC and PRSI come off your pay (`income-tax-usc-and-prsi-on-your-pay`) | `articles-ie-income-tax-usc-prsi-2026-12.csv` | Income tax rates and bands, Income tax credits, USC, PRSI contribution rates | 28 |
| 2 | Buying your first home in Ireland (`buying-your-first-home-in-ireland-schemes-and-mortgage-rules`) | `articles-ie-first-home-schemes-2026-12.csv` | First Home Scheme, Help to Buy, Mortgage measures, Stamp duty | 27 |
| 3 | Capital gains tax when you sell property in Ireland (`capital-gains-tax-when-you-sell-property-in-ireland`) | `articles-ie-capital-gains-tax-property-2026-12.csv` | Capital gains tax, PPR relief, Retirement relief, Revised entrepreneur relief | 26 |
| 4 | Maternity, paternity and parent's leave and benefit (`maternity-paternity-and-parents-leave-and-benefit-in-ireland`) | `articles-ie-maternity-paternity-parents-leave-2026-12.csv` | Maternity leave, Maternity Benefit, Paternity Benefit, Parent's Benefit, Parental leave | 29 |
| 5 | The State Pension in Ireland: contributory vs non-contributory (`state-pension-in-ireland-contributory-vs-non-contributory`) | `articles-ie-state-pension-2026-12.csv` | State Pension (Contributory), State Pension (Non-Contributory), MyFutureFund, Pension tax relief | 30 |

Things learned:
- Revenue pages put a long cookie notice before the text (it starts after "Search Home"); WRC pages put a very long menu first (use `--find`); gov.ie pages start after "Learn more about Budget 2027 measures". Guessing a Revenue address returns a 404 page that still reads as text: take addresses from the page's own links (a PHP curl one-liner prints them).
- The CGT rate and the Help to Buy cap changed on 7 October 2026; the text says the rate depends on the disposal date rather than typing earlier rates.
- A years fact renders "66 years": write "{fact:...} old or over", never "age {fact:...}".

## First batch: South Africa (5), approved by Richard 10 Dec 2026

Topics came from the South African page set (no South African Search Console signal used). Written 10 Dec 2026, imported on MAMP first (article ids 31 to 35); since reviewed and imported on the server (server database checked 29 Dec 2026). Sources read live from the Mac: sars.gov.za, gov.za and its departments (labour.gov.za, dsd.gov.za), the only two allowlisted domains. No new facts were needed. South African style: single quotation marks, no serial comma, rand sign before the figure. `{tax_year}` shows 2026/27.

| # | Article (slug) | CSV | Links to | MAMP id |
|---|---|---|---|---|
| 1 | How income tax is worked out: rates, rebates and thresholds (`how-income-tax-is-worked-out-rates-rebates-and-thresholds`) | `articles-za-income-tax-rebates-thresholds-2026-12.csv` | Income tax rates, Tax rebates and thresholds, Medical tax credits, Interest exemption | 31 |
| 2 | How retirement fund savings are taxed: the deduction, two-pot withdrawals and lump sums (`how-retirement-fund-savings-are-taxed-deduction-two-pot-and-lump-sums`) | `articles-za-retirement-fund-tax-two-pot-2026-12.csv` | Two-pot retirement system, Retirement lump sum tax, Retirement fund deduction | 32 |
| 3 | Social grants in South Africa: which grant is for whom (`social-grants-in-south-africa-which-grant-is-for-whom`) | `articles-za-social-grants-2026-12.csv` | Child Support Grant, Older Persons Grant, Disability Grant, Social Grants | 33 |
| 4 | UIF contributions and benefits (`uif-contributions-and-benefits-what-you-pay-and-what-you-can-claim`) | `articles-za-uif-2026-12.csv` | UIF contributions, unemployment, maternity, illness, adoption and dependants benefits | 34 |
| 5 | Leave rights: annual, sick, family responsibility and maternity (`leave-rights-in-south-africa-annual-sick-family-responsibility-and-maternity`) | `articles-za-leave-rights-2026-12.csv` | Annual leave, Sick leave, Family responsibility leave, Maternity leave | 35 |

Things learned:
- The two-pot article covers the tax side only. How contributions are split between the pots, the minimum withdrawal and the vested pot are not stated on any readable `sars.gov.za` or `gov.za` page (the SARS two-pot page is mostly FAQ for taxpayers and fund administrators), so they are left out. Add them if a readable allowed page turns up.
- gov.za pages sometimes time out for the near-copy check (30 second limit): rerun the dry run.
- A fact whose value includes the unit ("21 days", "6 months", "4 months") must not be followed by the unit again: write "at least {fact:za_al_days} of annual leave", not "{fact} consecutive days".
- If MAMP's database is not running, the dev database is under MAMP PRO's `db/mysql57`, not MAMP's own `db`: start MAMP PRO, not MAMP.

## First batch: Singapore (5), approved by Richard 10 Dec 2026

Topics came from the Singapore page set (no Singapore Search Console signal used). Written 10 Dec 2026, imported on MAMP first (article ids 36 to 40); since reviewed and imported on the server (server database checked 29 Dec 2026). Sources read live from the Mac: cpf.gov.sg, iras.gov.sg and mom.gov.sg (all under the one allowlisted domain `gov.sg`). No new facts were needed. Singapore style: single quotation marks, no serial comma, S$ before the figure. Only 1 of 43 Singapore pages was published on 10 Dec, so these rely on the "unlocks article" drip rule.

| # | Article (slug) | CSV | Links to | MAMP id |
|---|---|---|---|---|
| 1 | How CPF contributions work: rates, wage ceilings and top-ups (`how-cpf-contributions-work-rates-ceilings-and-top-ups`) | `articles-sg-cpf-contributions-2026-12.csv` | CPF contribution rates, CPF wage ceilings, CPF top-ups and tax relief, CPF matching grants | 36 |
| 2 | Retirement in Singapore: retirement sums, CPF LIFE and Silver Support (`retirement-in-singapore-retirement-sums-cpf-life-and-silver-support`) | `articles-sg-retirement-2026-12.csv` | CPF retirement sums, CPF LIFE, Silver Support Scheme, Retirement and re-employment age | 37 |
| 3 | Buying and selling property: BSD, ABSD, SSD and property tax (`buying-and-selling-property-in-singapore-bsd-absd-ssd-and-property-tax`) | `articles-sg-property-duties-2026-12.csv` | Buyer's Stamp Duty, ABSD, Seller's Stamp Duty, Property tax | 38 |
| 4 | Leave for parents: maternity, paternity, shared parental, childcare and adoption (`leave-for-parents-in-singapore-maternity-paternity-shared-parental-childcare-and-adoption`) | `articles-sg-parental-leave-2026-12.csv` | Maternity leave, Paternity and shared parental leave, Childcare leave, Adoption leave, Unpaid infant care leave | 39 |
| 5 | Singapore income tax: rates, reliefs, tax residency and filing (`singapore-income-tax-rates-reliefs-tax-residency-and-filing`) | `articles-sg-income-tax-2026-12.csv` | Income tax rates, Personal income tax reliefs, Tax residency, Filing an income tax return | 40 |

Things learned:
- CPF announced (21 May 2026) a rise in the contribution rates for senior employees from 1 January 2027, and MOM has the retirement and re-employment ages rising to 65 and 70 from 1 January 2029. Neither is in force, so neither is written (house style). Add both to the key dates; the CPF rates need a card refresh on 1 January 2027, and the CPF article's table with it.
- IRAS, CPF and MOM pages open with a very long menu. IRAS text starts after "Share:", CPF after "One moment please.". Use `--find`, or a helper that skips to those markers.
- The Singapore tax article does not say the Year of Assessment by number (the house style asks for both years in the first sentence); it says the figures are for income earned in {tax_year} and assessed the following year. Add the year number when the next batch of cards is refreshed, or make it a placeholder.
- A claim that Singapore has no capital gains tax was left out: no IRAS page read said it in words.
- A "second band" fact is the top of the band, not its width: write "up to S$30,000", never "next S$30,000" (the same trap as the other bracket pages).

## Second batch: UK (10), written 14 Dec 2026

Asked for by Richard as "10 articles for the UK". Topics chosen from the published UK pages and the Search Console signals (ISA allowance queries, inheritance tax allowance, self-employed National Insurance, Stamp Duty). All sources read live from the Mac on gov.uk (GOV.UK multi-page guides sometimes return the overview for a sub-page address: add `/print` to read the whole guide). Imported on MAMP first (ids 41 to 50); since reviewed and imported on the server (server database checked 29 Dec 2026). No new facts were needed. CSVs are `data/imports/articles-uk-<name>-2026-12.csv`.

| MAMP id | Article (slug) | CSV name | Links to |
|---|---|---|---|
| 41 | How ISA allowances work across different ISAs (`how-isa-allowances-work`) | `isa-rules` | Cash ISA, Lifetime ISA, Junior ISA |
| 42 | Inheritance tax allowance and the home allowance (`inheritance-tax-allowances-nil-rate-band-and-home`) | `iht-allowances` | IHT thresholds, IHT gifts |
| 43 | Self-employed tax and National Insurance (`self-employed-tax-and-national-insurance-explained`) | `self-employed` | Self-employed NI, Trading and property allowances, Making Tax Digital |
| 44 | How Stamp Duty is worked out in England (`how-stamp-duty-is-worked-out-in-england`) | `sdlt` | SDLT rates, Buying your first home |
| 45 | Tax on shares: dividends and capital gains (`tax-on-shares-dividends-and-capital-gains`) | `shares-tax` | Dividend tax, CGT rates, Cash ISA |
| 46 | How working affects Universal Credit (`how-working-affects-universal-credit`) | `uc-earnings` | Universal Credit rates, Carer's Allowance |
| 47 | High Income Child Benefit Charge (`high-income-child-benefit-charge-explained`) | `hicbc` | Child Benefit, Personal Allowance, Pension tax relief |
| 48 | How pension tax relief works (`how-pension-tax-relief-works`) | `pension-relief` | Pension tax relief, Annual allowance, Auto-enrolment |
| 49 | How a pension is taxed when you take money from it (`taking-money-from-a-pension-tax-free-lump-sum-and-tax-on-the-rest`) | `pension-access` | Tax-free lump sum, Minimum pension age, Annual allowance |
| 50 | National Insurance years and the State Pension (`how-national-insurance-years-build-your-state-pension`) | `state-pension-years` | State Pension amount, State Pension age, Employee NI |

Things to re-check later:
- The ISA article's section "A lower cash ISA limit is due for people under 65" (from 6 April 2027): re-read after April 2027.
- The pension access article says the minimum pension age is due to be 57 from 6 April 2028 (re-read after that date).
- Typed legal figures with no card: small pot lump sum, trivial commutation limit, the age 75 test, the 40,000 higher-rate SDLT property value, 36 months, 183 days, payments on account (the 1,000 limit, 80%), the 4-year loss deadline. All stated by the source page on 14 Dec 2026.
- The Universal Credit savings step (4.35 per 250) is deliberately not typed: no card.
- The IHT residence allowance source page was last updated by HMRC in 2019; the rule (taper at 2 million, direct descendants) was confirmed there, the amounts come from cards.

## Second batch: Australia (10), written 16 Dec 2026

Asked for by Richard as "10 AUS articles". Topics chosen from the AU fact pages that had no article (the first batch covered the tax, HELP, minimum wage and Age Pension tests). All sources read live from the Mac (ato.gov.au, fairwork.gov.au, servicesaustralia.gov.au, firsthomebuyers.gov.au). Imported on MAMP first (ids 51 to 60); since reviewed and imported on the server (server database checked 29 Dec 2026). No new facts were needed. CSVs are `data/imports/articles-au-<name>-2026-12.csv`.

| MAMP id | Article (slug) | CSV name | Links to |
|---|---|---|---|
| 58 | Concessional and non-concessional super contributions (`concessional-and-non-concessional-super-contributions`) | `super-caps-concessional-non-concessional` | Super Contribution Caps, Division 293 Tax, Super Contribution Age Limits |
| 55 | FHSS or 5% Deposit Scheme (`first-home-super-saver-scheme-vs-5-percent-deposit-scheme`) | `fhss-vs-5-percent-deposit` | First Home Super Saver Scheme, 5% Deposit Scheme |
| 52 | Capital gains tax when you sell a property (`capital-gains-tax-when-you-sell-property-australia`) | `cgt-selling-property` | Main Residence Exemption, Capital Gains Tax Discount |
| 57 | Redundancy pay and notice of termination (`redundancy-pay-and-notice-of-termination-australia`) | `redundancy-and-notice` | Redundancy Pay, Notice of Termination, Annual Leave |
| 56 | Annual, sick and carer's leave (`annual-leave-sick-leave-and-carers-leave-in-australia`) | `leave-entitlements` | Annual Leave, Personal and Carer's Leave, Casual Employment |
| 51 | Carer Payment or Carer Allowance (`carer-payment-or-carer-allowance-which-applies`) | `carer-payment-vs-allowance` | Carer Payment, Carer Allowance |
| 59 | How super withdrawals are taxed by age (`how-super-withdrawals-are-taxed-by-age`) | `taking-super` | Tax on Super Lump Sums, Preservation Age, Super Pension Minimum Payments |
| 54 | Super co-contribution or LISTO (`super-co-contribution-or-low-income-super-tax-offset`) | `cocontribution-vs-listo` | Super Co-Contribution, LISTO, Super Contribution Caps |
| 60 | Youth Allowance or Austudy (`youth-allowance-or-austudy-which-payment-for-students`) | `youth-allowance-vs-austudy` | Youth Allowance, Austudy |
| 53 | How Child Care Subsidy works (`how-child-care-subsidy-works-income-hours-and-fees`) | `child-care-subsidy` | Child Care Subsidy, Family Tax Benefit |

Things to know:
- The ATO "Tax on super benefits" and "Super co-contribution" and LISTO pages are dated August 2023; the low rate cap text on the first is out of date, so the super withdrawal article takes the cap from the card ({fact:au_lump_low_cap}, matching the "Payments from super" page dated 16 Sep 2026) and says nothing else about it.
- The CGT article mentions the 1 July 2027 reform in one section, as the ATO's reform page words it, and says the main residence exemption is not changing. Re-read it after 1 July 2027.
- Carer Allowance is indexed on 1 January and Centrelink payments on 20 March and 20 September; all figures are placeholders.
- Typed legal figures with no card: 6 of the first 12 months and 20% FHSS tax (FHSS article), 12 months and 8 May 2012 (CGT), the $20 and $10 minimums (top-ups), the ages 16 and 17 (student payments).
- Unsourced points left out: whether FHSS and the 5% Deposit Scheme can be combined, FHSS price limits, how a student payment interacts with Rent Assistance.

## Second batch: New Zealand (10), written 21 Dec 2026

Asked for by Richard as "10 NZ articles". Topics chosen from the NZ fact pages the first batch did not use (tax on pay, pensions, family payments, benefits, leave, contractors, investments). All sources read live from the Mac (ird.govt.nz, workandincome.govt.nz, employment.govt.nz). Imported on MAMP (ids 61 to 70). Richard approved them on 21 Dec 2026; one commit each, pushed, and imported on the server with `--reviewed` the same day (all 10 new, 0 errors). They release through the existing `drip_articles` job, one a day, behind any articles already queued. No new facts were needed. CSVs are `data/imports/articles-nz-<name>-2026-12.csv`. Near-copy check run on all ten after rewriting: nothing at 70% or above.

| MAMP id | Article (slug) | CSV name | Links to |
|---|---|---|---|
| 61 | How PAYE works: rates, tax codes and the ACC levy (`how-paye-works-in-new-zealand-rates-tax-codes-and-acc-levy`) | `how-paye-works` | Income tax rates, Tax codes, ACC Earners' Levy, Independent earner tax credit |
| 62 | NZ Super and Veteran's Pension (`nz-super-and-veterans-pension-who-qualifies-and-how-they-are-paid`) | `nz-super-and-veterans-pension` | New Zealand Superannuation, Veteran's Pension, Winter Energy Payment |
| 63 | Paid parental leave: who qualifies and how much (`paid-parental-leave-in-new-zealand-who-qualifies-and-how-much-is-paid`) | `paid-parental-leave-who-qualifies` | Paid parental leave, Best Start, Working for Families |
| 64 | How Working for Families credits are worked out (`how-working-for-families-tax-credits-are-worked-out-and-reduced`) | `working-for-families-how-credits-work` | Working for Families, Best Start |
| 65 | Jobseeker Support, Sole Parent Support or Supported Living Payment (`jobseeker-support-sole-parent-support-or-supported-living-payment-which-applies`) | `which-main-benefit` | Jobseeker Support, Sole Parent Support, Supported Living Payment |
| 66 | Extra help: Accommodation Supplement, TAS, Disability Allowance (`extra-help-from-work-and-income-accommodation-supplement-tas-and-disability-allowance`) | `extra-help-with-costs` | Accommodation Supplement, Temporary Additional Support, Disability Allowance, Winter Energy Payment |
| 67 | How much leave employees get (`how-much-leave-employees-get-in-new-zealand-annual-sick-bereavement-and-family-violence`) | `how-much-leave` | Annual holidays, Sick and bereavement leave, Family violence leave, Public holidays |
| 68 | Minimum wage, rest breaks and public holiday pay (`minimum-wage-rest-breaks-and-public-holiday-pay-in-new-zealand`) | `wage-breaks-public-holidays` | Minimum Wage, Rest and meal breaks, Public holidays |
| 69 | Tax for contractors and the self-employed (`tax-for-contractors-and-the-self-employed-in-new-zealand-provisional-tax-schedular-payments-and-gst`) | `contractor-self-employed-tax` | Provisional tax, Schedular payments, GST |
| 70 | How investment income is taxed (`how-investment-income-is-taxed-in-new-zealand-interest-dividends-pies-and-overseas-shares`) | `investment-income-tax` | RWT on interest, Dividends and imputation credits, PIE tax rates, Foreign investment funds |

Things to know:
- Dated wording to re-read: the Working for Families article says Best Start works differently for a child born on or after 1 April 2026 and before it (the source still says so; it lapses as those children pass their first birthday). The in-work tax credit amount is a card; the IRD page says the higher amount returns to a lower one after 31 March 2027, so check the card then. The Accommodation Supplement homeowner changes and the 2028 Employment Leave Act (replaces the Holidays Act in August 2028) are deliberately left out as not in force.
- Typed legal figures with no card: the NZ Super residence years by birth date (10 to 20), 5 years from age 50, the 26-week and 10-hour work record for paid parental leave, the 20 and 30 weekly hours for the minimum family tax credit, the 26-week Jobseeker re-apply, the Jobseeker ages 18 and 20, the 12 public holidays and 4 over Christmas, minimum wage credits (40 and 60) and ages (16, 19, 20), the 6-month and 10-hour qualifying tests for sick, bereavement and family violence leave.
- Unsourced points left out: the exact provisional tax due dates and AIM wording (no page read gives them), the Accommodation Supplement entry thresholds, how the ACC levy is collected from the self-employed, a "no capital gains" statement.
- A cents fact renders "28 c", a years fact "65 years" and a days or weeks fact "10 days": the text is written around that, as in the first NZ batch.

## Second batch: Canada (10), written 24 Dec 2026

Asked for by Richard as "10 articles for canada". Topics chosen from the Canadian fact pages the first batch did not use (income tax, payroll deductions, family and low-income payments, RESPs, disability, leave, federal work rules, death benefits, RRSP/RRIF, OAS timing). Federal rules only; Quebec is named only where a source says so. All sources read live from the Mac on canada.ca. Imported on MAMP (ids 71 to 80). Richard approved all ten on 24 Dec 2026; one commit each, pushed, then a server dry run (10 new, 0 errors) and the real import with `--reviewed` the same day (10 new, 0 errors). The ids in the table are MAMP ids; the server ids were not recorded. They release through the existing `drip_articles` job (#7, already queued, so no new enqueue was needed), two a day behind the articles already queued. No new facts were needed. CSVs are `data/imports/articles-ca-<name>-2026-12.csv`. Near-copy check (free, reads the sources) run on all ten after rewriting: nothing at 70% or above except one short defined term ("non-refundable tax credit").

| MAMP id | Article (slug) | CSV name | Links to |
|---|---|---|---|
| 71 | CPP and EI deductions from your pay (`cpp-and-ei-deductions-from-your-pay-in-canada`) | `cpp-ei-deductions` | CPP Contributions, EI Premiums, Federal Income Tax Rates |
| 72 | Benefits after a death (`benefits-after-a-death-in-canada-cpp-death-benefit-survivors-pension-and-leave`) | `death-benefits` | CPP Death Benefit, CPP Survivor's Pension, Allowance for the Survivor, Federal Bereavement Leave |
| 73 | DTC, Canada Disability Benefit and RDSP (`disability-tax-credit-canada-disability-benefit-and-rdsp-how-they-connect`) | `disability-supports` | DTC, CDB, RDSP, CPP Disability Benefit |
| 74 | How the CCB, CGEB and CWB are worked out (`how-the-canada-child-benefit-cgeb-and-cwb-are-worked-out`) | `family-benefits` | CCB, CGEB, CWB |
| 75 | Overtime, vacation and holiday pay, federal (`overtime-vacation-and-holiday-pay-for-federally-regulated-employees`) | `federal-work-rules` | Federal Hours of Work and Overtime, Federal Annual Vacation, Federal General Holidays, Federal Minimum Wage |
| 76 | Income tax brackets and credits (`how-canadian-income-tax-brackets-and-credits-work`) | `income-tax-brackets` | Federal Income Tax Rates, Basic Personal Amount, Canada Employment Amount, Pension Income Amount |
| 77 | OAS start, delay and recovery tax (`when-to-start-old-age-security-delaying-the-75-increase-and-the-recovery-tax`) | `oas-timing` | OAS, GIS, Allowance (OAS) |
| 78 | RESP grants: CESG and CLB (`resp-grants-in-canada-cesg-and-the-canada-learning-bond`) | `resp-grants` | CESG, CLB, Canada Student Loans and Grants |
| 79 | RRSP at 71: RRIF, annuity or withdrawals (`what-happens-to-your-rrsp-at-71-rrif-annuity-or-withdrawals`) | `rrsp-at-71` | RRSP Contribution Limit, RRIF Minimum Withdrawal, Pension Income Amount |
| 80 | Time off when sick or caring (`time-off-work-when-you-are-sick-or-caring-for-someone-in-canada`) | `sick-or-caring` | Federal Medical Leave, EI Sickness Benefits, EI Caregiving Benefits |

Things to know:
- Typed legal figures with no card (they show as one notice per article): the CPP and EI age limits (18 to 69, 65 to 69 election), the EI employer multiple (1.4), the 40% earnings drop and 52-week window for EI sickness and caregiving, the first 3 paid medical-leave days, the OAS 7.2% a year, 36% by 70, 10% at 75, 40-year residence and 11-month retroactive limits, the RDSP $3 repaid for each $1 withdrawn, the CPP survivor and disability contribution tests (4 of 6 years, 3 of 6 with 25 years), the CPP death benefit's 60-day executor window, the RRIF factor formula for age 70 and under (1 over 90 minus age), the CESG 16 and 17 contribution tests, shared-custody 40% and 60% for the CCB, the vacation and holiday rules (3-month, 12-month, 10-month, 30-day, one-twentieth, 4-week).
- Dated wording to re-read: the CPP death benefit text says "for a death on or after January 1, 2025" (the top-up start); the CPP2 line says it has applied since January 1, 2024. CWB, DTC, CEA and pension-income cards are for the 2025 tax year, the CCB and CDB for July 2026 to June 2027.
- Left out as unsourced: the OAS recovery tax rate (the pages read give only the threshold), the CPP early and late percentages, how income tax is withheld from pay, the QPP rules.
- Cards that render a unit (a years, weeks or days fact) are written around so the unit is not repeated.
- The CCB reduction percentages by number of children are not cards and are not typed: the text says the percentage rises with the number of children.

## Second batch: United States (10), written 28 Dec 2026

Asked for by Richard as "10 new articles for us". Topics chosen from the US fact pages the first batch did not use; no Search Console or search-result check was made. Federal rules only. Sources read live from the Mac (irs.gov, ssa.gov, dol.gov). Imported on MAMP (ids 81 to 90). Richard approved all ten on 28 Dec 2026; one commit each, pushed, and imported on the server with `--reviewed` the same day (10 new, 0 errors; server ids also 81 to 90). They release through `drip_articles` (#7). No new facts were needed. CSVs are `data/imports/archive/articles-us-<slug>-2026-12.csv`. Near-copy check run on all ten after rewriting: no warnings.

| MAMP id | Slug | Links to |
|---|---|---|
| 81 | `401k-ira-and-simple-ira-contribution-limits` | 401(k), IRA, SIMPLE IRA limits |
| 82 | `early-retirement-withdrawals-and-required-minimum-distributions` | Early withdrawal tax, RMDs |
| 83 | `how-federal-tax-brackets-work` | Income tax rates, Standard deduction, Capital gains tax |
| 84 | `is-social-security-taxable` | Taxation of benefits, Tips/overtime/senior deductions |
| 85 | `minimum-wage-and-overtime-rules` | Federal minimum wage, Overtime pay |
| 86 | `ssdi-vs-ssi-differences` | SSDI (SGA), SSI |
| 87 | `standard-deduction-or-itemized-deductions` | Standard deduction, Mortgage interest, Medical expenses, Charity |
| 88 | `tax-breaks-for-college-costs` | Education credits, Student loan interest |
| 89 | `tax-credits-for-families-with-children` | Child Tax Credit, EITC, Care credit |
| 90 | `tax-extension-and-late-penalties` | Filing extensions, Late penalties |

Things to know:
- The Saver's Credit is left out: the IRS release of 12 Nov 2026 gives its 2027 income limits for contributions made to ABLE accounts after 31 Dec 2026, so the US Saver's Credit page needs checking.
- Typed legal figures with no card: bracket rates 10% to 37%, age 59 and a half, 55, SIMPLE IRA 25% in the first two years, 6% excess IRA tax, 50% and 85% taxable shares, ages for the credits, youth wage age 20 and 90 days, 2025 to 2028 for the deductions.

## Second batch: Ireland (10), written 28 Dec 2026

Asked for by Richard as "10 articles for Ireland". Topics chosen from the Irish fact pages the first batch did not use; no Search Console or search-result check was made. Sources read live from the Mac (revenue.ie, gov.ie, workplacerelations.ie, centralbank.ie). Imported on MAMP (ids 91 to 100). Richard approved all ten on 28 Dec 2026; one commit each, pushed, then a server dry run (10 new, 0 errors) and the real import with `--reviewed` the same day (10 new, 0 errors; server ids also 91 to 100). They release through `drip_articles` (#7). No new facts were needed. About 400 to 580 words each.

| MAMP id | Slug | CSV (`data/imports/archive/articles-ie-<name>-2026-12.csv`) | Links to |
|---|---|---|---|
| 91 | `claiming-tax-back-health-remote-working-and-donations` | `claiming-tax-back` | Health expenses, Remote working, Charitable donations |
| 92 | `payments-for-families-with-children-in-ireland` | `family-payments` | Child Benefit, Working Family Payment, One-Parent Family Payment, Back to school allowance |
| 93 | `gift-and-inheritance-tax-in-ireland` | `gift-and-inheritance-tax` | Capital Acquisitions Tax, Capital gains tax |
| 94 | `sick-pay-illness-benefit-and-invalidity-pension` | `off-work-sick` | Statutory sick leave, Illness Benefit, Invalidity Pension |
| 95 | `minimum-wage-holidays-and-public-holidays-in-ireland` | `pay-and-holiday-rights` | Minimum wage, Annual leave |
| 96 | `carers-allowance-carers-benefit-and-domiciliary-care` | `payments-for-carers` | Carer's Allowance, Carer's Benefit, Domiciliary Care Allowance |
| 97 | `redundancy-pay-notice-and-jobseekers-payments` | `redundancy-rights` | Redundancy payments, Jobseeker's Benefit |
| 98 | `rent-tax-credit-and-rent-a-room-relief` | `renting-tax-relief` | Rent Tax Credit, Rent-a-Room Relief |
| 99 | `tax-on-savings-interest-and-deposit-protection` | `savings-tax-and-protection` | DIRT, Deposit Guarantee Scheme |
| 100 | `which-jobseekers-payment-applies-in-ireland` | `which-jobseekers-payment` | Jobseeker's Benefit, Jobseeker's Allowance |

Things to know:
- The minimum wage cards hold the 2026 rates; the WRC page already lists the rates from 1 January 2027, so update the cards then.
- gov.ie refused (HTTP 405) or slowed requests after many reads close together. The last near-copy check ran against copies saved the same day (`FF_TEST_FETCH_DIR`).
- The Carer's Benefit earnings limit is left out (no card), as are Budget 2027 measures not in force.
- Typed legal dates and ages with no card: 5 December 1991 and the CAT filing dates, 28 March 2025, ages 18 to 30 in the family and jobseeker texts, 30 September, the minimum wage age shares, Forms 11, 12, DE1 and DE2.

## Second batch: South Africa (10), written 28 Dec 2026

Asked for by Richard as "next 10 articles for SA". Topics chosen from the South African fact pages that had no guide; no Search Console or search-result check was made. Sources read live from the Mac (sars.gov.za, gov.za, labour.gov.za). Imported on MAMP (ids 101 to 110). Richard approved all ten on 28 Dec 2026; one commit each, pushed, then a server dry run (10 new, 0 errors) and the real import with `--reviewed` the same day (server ids also 101 to 110). They release through `drip_articles` (#7). No new facts were needed. About 325 to 490 words each.

| MAMP id | CSV (`data/imports/archive/articles-za-<name>-2026-12.csv`) | Links to |
|---|---|---|
| 101 | `tax-return` | Who must submit, Filing dates, Auto-assessment |
| 102 | `child-grants` | Child Support, Foster Child, Care Dependency grants |
| 103 | `estate-duty-and-donations-tax` | Estate duty and donations tax, Capital gains tax |
| 104 | `pay-rules` | Minimum wage, Deductions from pay, Public holidays |
| 105 | `second-income` | Income from two sources, Provisional tax |
| 106 | `small-business-tax` | Turnover tax, Company and SBC tax, VAT |
| 107 | `tax-on-property` | Transfer duty, Rental income, Capital gains tax |
| 108 | `tax-on-savings-and-shares` | Interest exemption, Dividends tax, STT, Tax-free account |
| 109 | `travel-and-home-office` | Travel and subsistence, Home office |
| 110 | `travelling-abroad` | Duty-free allowances, Air passenger tax |

Things to know:
- The tax return guide names the 2026 filing season; update it when the next season's dates are out.
- SARS's home office page still gives the primary residence exclusion as R2 million (the Budget 2026 figure is R3 million): the guide states no amount.
- Near-copy: duty-free limit lists scored 75 to 90% until put in a table; a dates table scored 100% until written as sentences.

## Second batch: Singapore (10), written 28 Dec 2026

Asked for by Richard as "10 articles next", after the Singapore glossary. Topics chosen from the Singapore fact pages that had no guide; no Search Console or search-result check was made. Sources read live from the Mac (iras.gov.sg, cpf.gov.sg, mom.gov.sg, mof.gov.sg). Richard approved all ten on 28 Dec 2026; one commit each, pushed, then a server dry run (10 new, 0 errors) and the real import with `--reviewed` the same day (server ids also 111 to 120). They release through `drip_articles` (#7). No new facts were needed. About 320 to 510 words each.

| Id | Guide | CSV (`data/imports/archive/articles-sg-<name>-2026-12.csv`) | Links to |
|---|---|---|---|
| 111 | Family tax reliefs | `family-tax-reliefs` | Qualifying Child Relief, Working Mother's Child Relief, Parent, Spouse, Reliefs |
| 112 | SRS or CPF cash top-ups | `srs-or-cpf-top-up` | SRS, CPF top-ups, Matching grants, Reliefs |
| 113 | Tax on rental property | `tax-on-rental-property` | Rental income tax, Property tax |
| 114 | Corporate tax and start-up exemption | `corporate-tax` | Corporate income tax, GST registration |
| 115 | GST registration | `gst-registration` | GST registration, GST |
| 116 | CareShield Life and MediSave | `long-term-care` | CareShield Life, MediSave Care, Using MediSave |
| 117 | Annual and sick leave, public holidays | `leave-and-holidays` | Annual and sick leave, Part-time leave, Public holidays |
| 118 | Notice and retrenchment | `notice-and-retrenchment` | Notice period, Retrenchment, Paying salary |
| 119 | Employment Pass or S Pass | `ep-or-s-pass` | Employment Pass, S Pass |
| 120 | Pay day, overtime and rest days | `pay-overtime-rest-days` | Overtime and rest days, Paying salary |

Things to know:
- On 1 January 2027 the S Pass minimum salaries rise: the guide takes its figures from the `sg_sp_*` cards, so the card update in the Singapore key dates covers it.
- The corporate tax guide names the Year of Assessment 2026 rebate and cash grant: re-read it when the YA 2027 measures are out.
- The long-term care guide gives the CareShield Life payout for a 2026 claim by someone born in 1980 (card `sg_csl_payout`).

## Third batch: UK (10), written 29 Dec 2026

Asked for by Richard as part of "10 new articles for each country", one country at a time. Topics chosen from UK pages with no guide and the server's Search Console queries (Junior ISA, shared ownership and Bank Rate were the largest clusters), with a search-result check of what people ask. Sources read live from the Mac (gov.uk, gov.scot, gov.wales, bankofengland.co.uk, fca.org.uk); revenue.scot answered HTTP 429, so the Scottish article rests on gov.scot only and leaves out filing deadlines. Imported on MAMP first (ids 121 to 130); Richard approved all ten on 29 Dec 2026; one commit each, pushed, then a server dry run (10 new, 0 errors) and the real import with `--reviewed` the same day (server ids also 121 to 130). Live `check-site.php` 578 pages, 0 failures, 0 warnings. They release through `drip_articles` (#7). No new facts were needed. CSVs are `data/imports/articles-uk-<name>-2026-12.csv`.

| MAMP id | Article (slug) | CSV name |
|---|---|---|
| 121 | How does a Junior ISA work? (`how-a-junior-isa-works`) | `junior-isa` |
| 122 | How does shared ownership work? (`how-shared-ownership-works-in-england`) | `shared-ownership` |
| 123 | How does Bank Rate affect your mortgage and savings? (`how-bank-rate-affects-mortgages-and-savings`) | `bank-rate` |
| 124 | Buying a home in Scotland or Wales (`buying-a-home-in-scotland-or-wales-property-tax`) | `lbtt-ltt` |
| 125 | Is your money protected if a bank fails? (`is-my-money-protected-if-a-bank-fails`) | `fscs` |
| 126 | When do you have to register for VAT? (`when-do-you-have-to-register-for-vat`) | `vat-registration` |
| 127 | Who can claim Marriage Allowance? (`who-can-claim-marriage-allowance`) | `marriage-allowance` |
| 128 | How do maternity and paternity pay work? (`statutory-maternity-and-paternity-pay-explained`) | `maternity-paternity` |
| 129 | Redundancy (`redundancy-pay-and-notice-explained`) | `redundancy` |
| 130 | How does Statutory Sick Pay work? (`how-statutory-sick-pay-works`) | `sick-pay` |

Things to re-check later:
- Typed figures with no card, mostly in the shared ownership article: share sizes (10%, 25%, 75%, staircasing 10%, 5%, 1%, the 80% limit), household income limits (80,000 and 90,000 in London), 5% to 10% deposit, rent limit 3% and the usual 2.75%. Elsewhere: ages 16 and 18 (Junior ISA), the VAT and notice-period day counts, redundancy's 30,000 tax-free figure.
- Marriage Allowance backdating "to 6 April 2022" moves on each April: re-read after 6 April 2027.

## Third batch: Australia (10), written 29 Dec 2026

Second of the eight countries in Richard's "10 new articles for each country". Topics chosen from AU pages with no guide and the server's Search Console queries. Sources read live from the Mac (servicesaustralia.gov.au, ato.gov.au). The ATO's retirement lump sum or pension page showed an outage notice, its employer super pages answered HTTP 403, and the Parental Leave Pay work and income test pages would not load, so the drafts say only what the readable pages state. Imported on MAMP first (ids 131 to 140); Richard approved all ten on 29 Dec 2026; one commit each, pushed, then a server dry run (10 new, 0 errors) and the real import with `--reviewed` the same day (server ids also 131 to 140). Live `check-site.php` 578 pages with one failure, the UK Universal Credit rates page (HTTP 0), which answered 200 on three retries. They release through `drip_articles` (#7). No new facts were needed. CSVs are `data/imports/articles-au-<name>-2026-12.csv`.

| MAMP id | Article (slug) | CSV name |
|---|---|---|
| 131 | Who can get JobSeeker Payment? (`who-can-get-jobseeker-payment`) | `jobseeker-payment` |
| 132 | How is Rent Assistance worked out? (`how-rent-assistance-is-worked-out`) | `rent-assistance` |
| 133 | How does Parental Leave Pay work? (`how-parental-leave-pay-works`) | `parental-leave-pay` |
| 134 | Who can get the Disability Support Pension? (`who-can-get-disability-support-pension`) | `disability-support-pension` |
| 135 | Who gets a Pensioner Concession Card? (`who-gets-a-pensioner-concession-card`) | `pensioner-concession-card` |
| 136 | How much must you take from a super pension? (`account-based-pension-minimum-withdrawals`) | `super-pension-drawdown` |
| 137 | How much super does your employer pay? (`how-much-super-should-your-employer-pay`) | `super-guarantee` |
| 138 | How do downsizer contributions work? (`how-downsizer-contributions-work`) | `downsizer-contribution` |
| 139 | When do you have to register for GST? (`when-must-you-register-for-gst`) | `gst-registration` |
| 140 | How does the instant asset write-off work? (`how-the-instant-asset-write-off-works`) | `instant-asset-write-off` |

Things to re-check later:
- Typed figures with no card, among them: JobSeeker assets and hours wording (9 months, 15 hours, 12 fortnights), Disability Support Pension ages, points and hours, the small business pool rates (15% and 30%), GST's 11 month windows, the 20 September 1985 date.

## Third batch: New Zealand (10), written 29 Dec 2026

Part of Richard's request for 10 more articles for each country. Topics are ones the first two NZ batches did not take as their own. All sources read live from the Mac on 29 Dec 2026 (ird.govt.nz, workandincome.govt.nz, tenancy.govt.nz). Imported on MAMP (ids 141 to 150). Richard approved all ten on 29 Dec 2026; one commit each. Pushed and imported on the server with `--reviewed` the same day (server ids 141 to 150, all 10 new, 0 errors); the live site check ran clean (579 pages). The first deploy run hit the SSH timeout and passed on a re-run. No new facts were needed. CSVs are `data/imports/articles-nz-<name>-2026-12.csv`.

| MAMP id | Article | CSV name | Links to |
|---|---|---|---|
| 141 | How to claim donation tax credits | `donation-tax-credits` | Donation tax credits, Income tax rates |
| 142 | Am I a New Zealand tax resident? | `tax-residency` | Tax residency, Foreign investment funds |
| 143 | Student loan interest if you move overseas | `student-loan-overseas` | Student loan interest and fees, Tax residency |
| 144 | How child support is worked out | `child-support` | Child support, Working for Families |
| 145 | Are work perks taxed? Fringe benefit tax | `work-perks-fbt` | Fringe benefit tax, Income tax rates |
| 146 | Tax code for a second job | `secondary-tax` | Tax codes, Income tax rates |
| 147 | When you get a tax refund or a bill | `tax-refunds` | Tax codes, Independent earner tax credit, Provisional tax |
| 148 | When you have to register for GST | `gst-registration` | GST, Provisional tax |
| 149 | What changes when you turn 65 | `turning-65` | NZ Super, KiwiSaver withdrawal at 65, Government contribution |
| 150 | What the healthy homes standards require | `healthy-homes` | Healthy homes standards, Tenancy bonds and rent increases |

Things to know:
- The articles run about 310 to 460 words, under the house style's usual 600 to 1,200.
- Typed legal figures with no card: the $5 minimum donation; the 18-month visitor period and 10 years for the temporary exemption; the student loan 32, 184, 152 and 183 days, the 12-month suspension and $20 balance; child support ages, hours and payment dates; FBT return dates; the $200 income for an IR3 and the 7 February and 7 April due dates; NZ Super residence years; fan diameters.
- Re-check: child support, student loan and GST figures at 1 April 2027. The child support rates and Best Start wording are set yearly.

## Third batch: Canada (10), written 29 Dec 2026

Part of Richard's request for 10 more articles for each country. Topics are ones the first two Canada batches did not take as their own. All sources read live from the Mac on 29 Dec 2026 (canada.ca, cdic.ca, cmhc-schl.gc.ca). Imported on MAMP (ids 151 to 160). Richard approved all ten on 29 Dec 2026; one commit each. Pushed and imported on the server with `--reviewed` the same day (server ids 151 to 160, all 10 new, 0 errors); the live site check ran clean (579 pages). No new facts were needed. CSVs are `data/imports/articles-ca-<name>-2026-12.csv`.

| MAMP id | Article | CSV name | Links to |
|---|---|---|---|
| 151 | Who qualifies for the Canadian Dental Care Plan | `dental-care-plan` | Canadian Dental Care Plan, Medical Expense Tax Credit |
| 152 | Tax deadlines and late filing | `tax-filing-deadline` | Tax filing deadline, Federal income tax rates |
| 153 | Child care expenses deduction | `child-care-expenses` | Child care expenses deduction, Canada Child Benefit |
| 154 | Claiming medical expenses | `medical-expenses` | Medical expense tax credit, Disability tax credit |
| 155 | CDIC deposit insurance | `cdic-coverage` | CDIC deposit insurance, TFSA limit |
| 156 | When to register for GST/HST | `gst-hst-registration` | GST/HST, Tax filing deadline |
| 157 | When to start CPP | `when-to-start-cpp` | CPP retirement pension, Old Age Security |
| 158 | EI maternity and parental leave | `ei-maternity-parental` | EI maternity and parental benefits, Canada Child Benefit |
| 159 | How much down payment you need | `down-payment` | Minimum down payment, Home Buyers' Plan |
| 160 | Lifetime capital gains exemption | `lifetime-capital-gains` | Lifetime capital gains exemption, Capital gains tax |

Things to know:
- The articles run about 260 to 390 words, under the house style's usual 600 to 1,200.
- Typed legal figures with no card: child care limits ($8,000, $5,000, $11,000, two-thirds of earned income, from CRA folio S1-F3-C1); CPP early and late percentages (0.6% and 0.7% a month, 36% and 42%) and the 11-month backdating; the April 30, June 15 and March 1 dates; GST/HST 29 and 30 days; EI 40% earnings drop and 4-week application point; the December 11, 2023 dental date.
- Re-check: the CPP maximum and average cards are behind the Service Canada page, which on 29 Dec 2026 already showed $1,578.42 (January 2027) and $871.84 (October 2026). Already in the TODO key dates for January 2027. The EI weekly maximums are for claims starting in 2026.
- The FCAC down payment page still says insurance isn't available from $1 million, which conflicts with its own table and CMHC's $1.5 million. The article follows the card (CMHC) and leaves the $1 million line out.

## Third batch: United States (10), written 29 Dec 2026

Part of Richard's request for 10 more articles for each country. Topics are ones the earlier US batches did not take as their own. Sources read live from the Mac on 29 Dec 2026 (irs.gov, fdic.gov, cms.gov, medicare.gov, dol.gov, fhfa.gov). Imported on MAMP (ids 161 to 170). Richard approved all ten on 29 Dec 2026; one commit each. Pushed and imported on the server with `--reviewed` the same day (server ids 161 to 170, all 10 new, 0 errors); the live site check ran clean (580 pages). No new facts were needed. CSVs are `data/imports/articles-us-<name>-2026-12.csv`.

| MAMP id | Article | CSV name | Links to |
|---|---|---|---|
| 161 | Is your money FDIC insured | `fdic-insurance` | FDIC deposit insurance, IRA limits |
| 162 | Who can contribute to an HSA | `hsa` | HSA limits, Medical expense deduction |
| 163 | Saver's Match and Saver's Credit | `savers-match` | Saver's Match and Credit, IRA limits |
| 164 | Tax on gifts and estates | `estate-gift-tax` | Estate and gift tax, Capital gains tax |
| 165 | How much Medicare costs | `medicare-costs` | Part B premium, Part D costs, late penalties |
| 166 | US tax for citizens abroad | `foreign-earned-income` | Foreign earned income exclusion, Self-employment tax |
| 167 | Home office and mileage deductions | `home-office-mileage` | Home office deduction, Standard mileage rates |
| 168 | What is FICA tax | `fica` | FICA payroll tax, Self-employment tax |
| 169 | How FMLA leave works | `fmla-leave` | Family and Medical Leave Act, Overtime pay |
| 170 | What is a conforming loan | `conforming-loan` | Conforming loan limits, Mortgage interest deduction |

Things to know:
- The articles run about 230 to 340 words, under the house style's usual 600 to 1,200.
- Typed legal figures with no card: HSA extra $1,000 from 55 and the 20% additional tax; more than 5 trust beneficiaries; Medicare 40 and 30 to 39 quarters and day 61; FEIE 12 months; FMLA 75 miles and 20 workweeks; conforming ceiling 150%.
- Re-check: the mileage card (76 cents) is the rate for 1 July to 31 December 2026. The 2027 rate was not published when read, and article 167 does not date the figure. Already in the TODO key dates.

## Third batch: Ireland (10), written 29 Dec 2026

Part of Richard's request for 10 more articles for each country. Topics are ones the earlier Irish batches did not take as their own. Sources read live from the Mac on 29 Dec 2026 (revenue.ie, gov.ie, citizensinformation.ie). Imported on MAMP (ids 171 to 180). Richard approved all ten on 29 Dec 2026; one commit each. Pushed and imported on the server with `--reviewed` the same day (server ids 171 to 180, all 10 new, 0 errors); the live site check ran clean (580 pages). No new facts were needed. CSVs are `data/imports/articles-ie-<name>-2026-12.csv`.

| MAMP id | Article | CSV name | Links to |
|---|---|---|---|
| 171 | How Local Property Tax is worked out | `local-property-tax` | Local Property Tax, Stamp duty |
| 172 | How MyFutureFund auto-enrolment works | `myfuturefund` | MyFutureFund, Pension tax relief |
| 173 | Tax relief on pension contributions | `pension-tax-relief` | Pension tax relief, MyFutureFund |
| 174 | Stamp duty when you buy a home | `stamp-duty` | Stamp duty, Local Property Tax |
| 175 | VAT rates | `vat-rates` | VAT rates, Income tax credits |
| 176 | Help with energy bills | `fuel-and-household-benefits` | Fuel Allowance, Household Benefits Package |
| 177 | Disability Allowance and Blind Pension | `disability-blind-pension` | Disability Allowance, Blind Pension |
| 178 | Are welfare payments taxable | `welfare-tax` | Tax on social welfare payments, Income tax credits |
| 179 | Bereaved Partner's (Contributory) Pension | `bereaved-partner` | Bereaved Partner's Pension, Tax on social welfare payments |
| 180 | CGT reliefs on selling a business | `business-cgt-reliefs` | Retirement relief, Revised entrepreneur relief, Capital gains tax |

Things to know:
- The articles run about 240 to 330 words, under the house style's usual 600 to 1,200.
- Typed figures with no card: LPT band 2 top (315,000) and the 1 November 2025 valuation date; MyFutureFund 5,000 over 13 weeks and opt-in ages 18 to 66; VAT children under 11, 30 days to register and 31 December 2030; bereaved partner yearly averages (39, 48, 36 to 47, 24 to 35, 24), cohabitation years and 21 July 2025; CGT retirement relief ages 55 to 69.
- The VAT article leaves out the goods and services turnover thresholds: no card, and the Revenue page read did not show them.
- Re-check: the tax on social welfare payments page lists a Revenue reference source that now returns "page not found" (`dsp-payments-declaration-required.aspx`).

## Third batch: South Africa (10), written 29 Dec 2026

Part of Richard's request for 10 more articles for each country. Topics are ones the earlier South African batches did not take as their own. Sources read live from the Mac on 29 Dec 2026 (sars.gov.za, gov.za, sanews.gov.za). Imported on MAMP (ids 181 to 190). Richard approved all ten on 29 Dec 2026; one commit each. Pushed and imported on the server with `--reviewed` the same day (server ids 181 to 190, all 10 new, 0 errors); the live site check ran clean (580 pages). No new facts were needed. CSVs are `data/imports/articles-za-<name>-2026-12.csv`.

| MAMP id | Article | CSV name | Links to |
|---|---|---|---|
| 181 | How medical tax credits work | `medical-tax-credits` | Medical tax credits, Tax and disability |
| 182 | How SARS auto-assessment works | `auto-assessment` | Auto-assessment, Filing dates |
| 183 | Tax relief for disability costs | `tax-disability` | Tax and disability, Medical tax credits |
| 184 | Do content creators pay tax | `content-creators` | Content creators, Turnover tax, Provisional tax |
| 185 | Withholding tax for non-residents | `non-resident-withholding` | Withholding taxes, Dividends tax |
| 186 | Social Relief of Distress | `social-relief` | Social Relief of Distress, Social grants |
| 187 | Grant-in-Aid | `grant-in-aid` | Grant-in-Aid, Social grants |
| 188 | Tax-free savings accounts | `tfsa` | TFSA, Interest exemption |
| 189 | Transfer duty | `transfer-duty` | Transfer duty, Capital gains tax |
| 190 | How provisional tax works | `provisional-tax` | Provisional tax, Income tax rates |

Things to know:
- The articles run about 220 to 280 words, under the house style's usual 600 to 1,200.
- Typed figures with no card: 15% interest withholding; 12 months (royalty and VAT tests); ITR-DD 10 years; 90-day appeal; 10% transfer duty interest; 31 August.
- **Grant cards fixed 29 Dec 2026** (17 cards: income and asset limits from National Treasury's 2026 estimates, Foster Child Grant R1,300 from 1 October 2026). Five still cite the Treasury PDF, which the source checks can't read (Care Dependency income limits, Older Persons married income and single asset limits, Disability married asset limit), and `import-articles.php --near-copy` stops with an error on the two articles that use them. Several gov.za grant pages have typos, so don't copy from them without a second source. Imported on the server the same day, with the Social Grants page and both articles stamped reviewed.

## Third batch: Singapore (10), written 29 Dec 2026

Part of Richard's request for 10 more articles for each country, and the last of the eight batches. Topics are ones the earlier Singapore batches did not take as their own. Sources read live from the Mac on 29 Dec 2026 (sdic.org.sg, iras.gov.sg, cpf.gov.sg, govbenefits.gov.sg, myskillsfuture.gov.sg, mom.gov.sg). Imported on MAMP (ids 191 to 200). Richard approved all ten on 29 Dec 2026; one commit each. Pushed and imported on the server with `--reviewed` the same day (server ids 191 to 200, all 10 new, 0 errors); the live site check ran clean (580 pages). No new facts were needed. CSVs are `data/imports/articles-sg-<name>-2026-12.csv`.

| MAMP id | Article | CSV name | Links to |
|---|---|---|---|
| 191 | Is your money insured in a Singapore bank? | `deposit-insurance` | deposit-insurance-singapore, cpf-retirement-sums-singapore |
| 192 | What happens if you file your income tax return late? | `late-filing` | late-filing-penalties-singapore, income-tax-filing-singapore |
| 193 | How do the CPF matching grants work? | `cpf-matching` | cpf-matching-grants-singapore, cpf-top-ups-tax-relief-singapore |
| 194 | Who gets the GST Voucher, and how much is it? | `gst-voucher` | gst-voucher-singapore, gst-singapore |
| 195 | How does the Workfare Income Supplement work? | `workfare` | workfare-income-supplement-singapore, gst-voucher-singapore |
| 196 | How much SkillsFuture Credit do you get? | `skillsfuture` | skillsfuture-credit-singapore, workfare-income-supplement-singapore |
| 197 | What can you claim for a work injury in Singapore? | `work-injury` | work-injury-compensation-singapore, annual-leave-and-sick-leave-singapore |
| 198 | What must cleaners be paid under the Progressive Wage Model? | `cleaner-wages` | progressive-wage-model-cleaning-singapore, paying-salary-singapore |
| 199 | What leave do part-time employees get in Singapore? | `part-time-leave` | part-time-employee-leave-singapore, annual-leave-and-sick-leave-singapore |
| 200 | What is the retirement age in Singapore? | `retirement-age` | retirement-and-re-employment-age-singapore, cpf-retirement-sums-singapore |

Things to know:
- The articles run about 180 to 265 words, under the house style's usual 600 to 1,200. SkillsFuture is the shortest.
- Typed figures with no card: 12 months (Workfare income average); 30 days (cleaners); 20 and 44 (part-time leave working); 62, 63, 65 and 70 (retirement ages for earlier birth dates and from 2029).
- Baby Bonus was left out: a new SG Child Support Package announced at the 2026 National Day Rally is due to replace it, so CPF matching grants took its place. The Baby Bonus fact page may need attention.
- Dated figures: cleaner wage floors are for 1 July 2026 to 30 June 2027; the GST Voucher amounts are the 2026 payout.

## Reviewing an article

An imported article has no public page until the drip releases it, and the drip only releases a reviewed one. To read it first, log in to the admin and open `/admin/preview-guide.php?id=<article id>` (noindex, with a banner). The id is in the importer output / `article_templates`. After approval: `import-articles.php --reviewed`, deploy, enqueue the drip once.

## Build order (approved)

1. House style (`docs/house-style/articles.md`): done 7 Dec. 2. Migration 057 and the article page and routes: done 7 Dec 2026 (MAMP only). 3. `import-articles.php`: done 7 Dec 2026 (MAMP only). 4. Further reading block on fact pages and 5. `drip_articles` job and admin section: done 7 Dec 2026 (MAMP only). Not yet: the nightly check queue for articles, and glossary-links for articles. 4. "Further reading" block on fact pages. 5. `drip_articles` job and admin section. 6. Draft article 1 only once 1 to 3 work, so the format is settled before the rest.
