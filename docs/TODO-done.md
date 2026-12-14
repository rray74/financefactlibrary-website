# Finance Fact Library: record of completed work

*Moved out of `docs/TODO.md` section 3 on 11 Dec 2026 to keep the to-do list short. Newest first. New entries for finished work go at the top of this file.*

---

## 3. What has been completed

### Done in Claude Code, 14 Dec 2026: 50 more UK glossary terms, related pages for every country, two new terms
- **UK batch 4:** 50 terms (`51d3fa0`, fixed `4a07262`), each read from its GOV.UK page, imported on MAMP and the server, stamped reviewed. Candidates dropped because the official page does not define them: Savings Credit, qualifying earnings, net pay arrangement, drawdown, annuity, triple lock, work allowance, Council Tax Reduction.
- **Related pages, all countries:** `glossary-links.php` read in context; pages added: Canada 21, Australia 19, New Zealand 19, United States 42, South Africa 12, Singapore 9 (Ireland none). Commits `938acd3`, `d94a052`, `2e68079`, `682bf74`, `c379f30`.
- **Two new terms** (`d2e2eca`): Assured periodic tenancy (UK) and Prime rate (Canada), stamped reviewed. "Assured shorthold tenancy" was dropped because those tenancies ended on 1 May 2026.
- **Review dates:** all 452 terms reviewed on the server and on MAMP.
- **Lessons:** (1) rewriting a CSV in PHP with `foreach ($rows as &$r)` and then `foreach ($rows as $r)` overwrites the last row with the one before it (the UK batch 4 file lost its last term this way; the server dry run caught it because the term list differed from MAMP). Compare parsed content before and after any scripted CSV rewrite. (2) `import-glossary.php` prints "unchanged" for a related-page or review-date change, so check the database or `glossary-links.php`, not the importer line.

### Done in Claude Code, 11 Dec 2026: AI visibility score 71 to 86
`/llms.txt`, a Content-Signal line, Link headers, Markdown on `Accept: text/markdown`, a `/contact/` page with an encoded email link, home page `CollectionPage` schema and a WebMCP search tool, all live. Left on purpose: MCP Server Card, telephone and address, `sameAs`; the WebMCP check fails in Hostinger's own renderer (not the site). Full list, commits and gotchas: `docs/ai-visibility-2026-12-11.md`. Open: re-scan after a few days to see whether Hostinger's renderer credits the WebMCP tool; decide whether `ai-train=yes` in `public/robots.php` stays.

### Done in Claude Code, 25 to 29 Nov 2026 (latest): nightly check batches, card notes and loose ends

- **Nightly check batches read, checked against the sources and fixed, one commit per page.** 25 Nov: 24 findings on 5 pages (`67b826e` to `061cd76`). 26 Nov: 26 findings on 5 pages (`cade302`, `76b87db`, `eeb550b`, `a274bc3`, `8c079e8`). 27 Nov: 24 findings on 5 pages (`f53f94a`, `6197381`, `d7856b8`, `4890cbd`; Statutory Sick Pay left as it was). 28 Nov: 28 findings on 5 pages (`5acc26c`, `fe465dc`, `9eb28de`, `45270a8`, `001481f`). 29 Nov: 26 findings on 5 pages (`8900830`, `1dcd728`, `d64caef`, `35fc934`, `a2dcc6d`). 128 findings on 25 pages, none a wrong figure; about half to nine in ten needed a text change. Recorded in `docs/claude-code-drafting-test.md` and `docs/reference-sources-evaluation.md`. 5 pages remain in `data/nightly-check-sample.txt`, checked on 30 Nov (see the open list).
- **Card notes:** Student Loan Plan 2 and Plan 5 and the Junior ISA note were already fixed on the live site. The Bank Rate "several points above" sentence sits on `uk_base_rate_svr`, a retired card no page shows. The Welsh LTT "no separate first-time buyer relief" sentence was removed (`22bcd5c`).
- **Small items:** `read-source.php --find` no longer crashes near the end of a short page (`a25ec78`). Universal Credit Rates' meta description is 197 characters as typed, so the false "may have been cut off" warning is gone (`e50c9dd`; the check itself stays, it fires at exactly the limit on purpose). The editor's checklist carries the two nightly-check rules as its last step (`f02d4f2`).
- **Confirmed:** exactly one `run-jobs.php` cron row in hPanel (`*/5 * * * *`); the editor's red "AS TYPED" meta warning works; the first NZ drip run published ACC Earners' Levy on 27 Nov with no failures. The API balance is Richard's to top up when the Console emails a notice (no reminders). NZ pages are eligible for the nightly check once the sample ends, and the cron then drops `--pages-file`. NZ wording rules were added to `COUNTRY_TEXT_RULES` (`5ce7fef`). The two held NZ pages were retested on 27 Nov and are still held (see the open list).
- **Earlier done items cleared from the open list:** Tenancy Deposits cards updated (22 Nov; see the Tenancy note below); the Bank Rate alert is built and live (on a decision day it compares the Bank's page with `uk_base_rate` from 12:30 London time and emails an ACTION draft CSV, a "held" confirmation, or an unreadable warning at 17:00); Cash ISA card sources updated and the over-65s line restored from the HMRC policy paper of 17 Sept 2026 (21 and 22 Nov); the near-copy check is part of `triage-page-text.php` (22 Nov); all 53 UK pages, 15 Australian pages (13 drafts for the drip), and the last four Australian pages are written and on the server, with every UK page drafted in Claude Code (nightly drafting stays paused, `DRAFTS_PAUSED`); the Canada plan was written on 25 Nov (`docs/content-maps/ca-content-map.md`).

### Done in Claude Code, 24 Nov 2026: card notes, the first read of the nightly checks, and six accuracy fixes

- **Global drip live (30 Nov 2026):** one job, `drip_global` (job #5), replaced the four per-country drip jobs and publishes 2 pages a day from all countries in the order in `docs/drip-rules.md` (pinned, then needed-by within 30 days, then score). First release: Canada Basic Personal Amount, 30 Nov 22:40 UTC, live, no failures. Pages a day, pins and needed-by dates are set on `/admin/drip.php`. Where this file or the content maps say "job #2/#3/#4" or "3 a week" for NZ, Canada, the US or Australia, the global drip now applies. Open: set needed-by dates (Canada Capital Gains Tax, US 2027-figure pages); check the page layout at 320 to 1440px in both themes; tune the weights against real Search Console data after a few weeks.
- **Page counts on the server, 14 Dec 2026 (live query of `subjects`, `article_templates` and `glossary_terms`; the admin dashboard's "Content by country" table shows the same figures live):** fact pages, published / total: UK 53 / 53; Australia 10 / 49; New Zealand 11 / 50; Canada 6 / 50; US 6 / 50; Ireland 7 / 54; South Africa 4 / 50; Singapore 5 / 50. Total 102 / 406, so 304 drafts wait for the global drip. Glossary terms, published / total (all published): UK 101 / 101; Australia, New Zealand, US, Ireland, South Africa and Singapore 50 / 50 each; Canada 51 / 51; 452 in all. Term pages released / total: UK 51 / 101; Australia 50 / 50; New Zealand 15 / 50; Canada 9 / 51; Ireland 12 / 50; US 5 / 50; South Africa 5 / 50; Singapore 8 / 50; 155 / 452 in all. Articles released / written: UK 2 / 15; Australia, New Zealand, Canada, Ireland and South Africa 1 / 5 each; US and Singapore 0 / 5; 7 / 50 in all. Country lines elsewhere may be older than this line.
- **Country home `noindex` fix (9 Dec 2026, `8f0b4ba`, deployed, live `check-site` 300 pages, 0 failures):** `public/index.php` now marks a country home `noindex, nofollow` until the country has a published page, as `category.php` and `subcategory.php` already did. Before this, every newly switched-on country's home (`/ie/`, `/za/`, `/sg/`) was public, indexable and out of the sitemap until its first page published, so `check-site.php` failed it ("linked from a country home, not in the sitemap, and not marked noindex"). It indexes itself and joins the sitemap as soon as one page goes live, so later launches need no action. The 7 Dec Singapore `check-site` task above can now ignore this failure.
- **Drip checked:** the queue has one job, no failures, last release Medicare Levy; the next is due 24 Nov 14:40.
- **Three unsourced card notes fixed** (`ff19a99`, `data/imports/card-notes-fix-2026-11.csv`, imported on MAMP and the server): Junior ISA (dropped "doesn't count towards the parent's own ISA allowance": no official page says it), Student Loan Plan 2 (now "stays the same from 6 April 2027 to 5 April 2028") and Plan 5 ("first Plan 5 loans came into repayment from April 2026"). Three reference sources added (two Student Loans Company announcements, and the gov.wales Land Transaction Tax guide, which confirms "no first-time buyers' relief in Wales"). The Bank Rate SVR note had already been reworded. New key date below: Plan 5 threshold £26,025 from 6 April 2027.
- **Nightly check results read for the first time** (read-only, `subject_text_checks`): 32 pages have a result, all written the older way; none of the Claude Code pages has been checked yet (68 of 72 queued, 5 a night, so done by about 7 Dec). Richard chose to wait rather than pay for an early run. 26 of the 32 results were already stale (text changed since the check), so findings were tested against the live text. Of 105 findings, about 8 were real and still present; the rest were fixed, or style-only (52).
- **Six accuracy fixes** (one commit and push each, imported on the server, live-checked): Premium Bonds (`c4d9928`: which prizes need a claim form), Pension Tax Relief (`90547fc`: heading, and no charge for serious ill health or death), Carer's Allowance (`04d60e7`: EEA and Switzerland residence exception), Cash ISA Allowance (`8585f0a`: removed an unsourced "regulations come into force that day"), 2-Year Fixed Mortgage Rates (`6cfa9bb`: fees wording, early repayment fee, one unsourced sentence removed) and Cash Rate Target (`05558f2`, still a draft: the cash rate, not market rates, trades inside the band). Their review stamps still show the earlier date (the importer carries it across, and the stamp rule is never to overwrite a time).
- **Left open on purpose:** Premium Bonds child limit and the Council Tax Bands appeal route (no source found or read yet); the style findings.
- Lessons: a stored nightly result only counts if its text hash matches the live text (`textCheckHash`); the RBA page does not read from the Mac (SSL certificate error) but reads fine on the server, so run its near-copy check there.

### Done in Claude Code, 24 Nov 2026 (earlier still): the last four Australian pages, so every planned page is written

- **HELP Loan Repayments, the Australian Government 5% Deposit Scheme (formerly the First Home Guarantee), the Financial Claims Scheme and the Capital Gains Tax Discount** written and deployed one at a time (`87adc85`, `3abf76d`, `ec0a5be`, `10afbf1`): figures (`au-batch-13.csv` to `au-batch-16.csv`), reference sources, text, review stamp. All four are hidden drafts in the drip queue.
- **Sources moved:** the First Home Guarantee was renamed and its price caps now sit on `firsthomebuyers.gov.au`; `fcs.gov.au` redirects to `apra.gov.au`. Both domains were added to `FACT_SOURCE_ALLOWLIST` (approved, tested on MAMP first).
- **CGT:** the ATO confirms the Budget reform is law. From 1 July 2027 the 50% discount is replaced by cost base indexation for gains that accrue from then, with a 30% minimum tax on certain gains.
- **A web-search summary was wrong:** it gave $67,000 as the 2026–27 HELP threshold; the ATO page says $69,528. Always read the official page itself.
- All 53 UK and 19 Australian pages are written: 72 pages. Australia's second batch (31 more planned, started 2 Dec 2026) has 30 written so far (Youth Allowance for Students and Apprentices, Austudy and Tax on Super Lump Sums added 2 Dec; only Working holiday maker tax rates is left, waiting for the ATO's 2026-27 table) (four Fair Work pages and four Services Australia pages added 2 Dec: Redundancy Pay, Notice of Termination, Maximum Weekly Hours, Casual Employment, Family Tax Benefit, Child Care Subsidy, Parenting Payment, Disability Support Pension) (five Retirement and payments pages added 2 Dec: Age Pension Income and Assets Tests, Carer Payment, Carer Allowance, Rent Assistance, Pensioner Concession Card; Disability Support Pension is readable at its real payment-rates address and is next with Family Tax Benefit, Child Care Subsidy and Parenting Payment; Youth Allowance still needs its real rates address) (the six Super pages added 2 Dec: Super Co-Contribution, Low Income Super Tax Offset, Downsizer Contribution, Transfer Balance Cap, Super Pension Minimum Payments, Super Contribution Age Limits; general transfer balance cap card corrected to $2.1 million), including Medicare Levy Surcharge, Low Income Tax Offset, Foreign Resident Tax Rates, Company Tax Rate, Instant Asset Write-Off, Fringe Benefits Tax, Main Residence Exemption, Division 293 Tax (`docs/content-maps/au-content-map.md`).

### Done in Claude Code, 24 Nov 2026 (earlier): the last two UK pages, so every UK page is written

- **NS&I Savings Rates and Standard Variable Rate (SVR)** written, previewed on MAMP, then committed and deployed one at a time (`b7429c3`, `ff8dbc8`), imported on the server, checked live and stamped reviewed. 9 reference sources added (the seven NS&I product pages, an FCA mortgage page and a Bank of England explainer).
- **All 53 UK pages now have an explanation**, so the server has 68 written pages (53 UK, 15 Australia). The 30 UK pages that had none on 22 Nov were all written in Claude Code between 22 and 24 Nov, each previewed by Richard, then committed, deployed, imported and checked live one at a time.
- **Rate pages (NS&I, SVR):** no rate in any field, no rate placeholder, no minimum or maximum deposit, nothing about rising or falling. Titles name the subject. The live rate cards still show on the page. The text describes how the products work (variable against fixed, access, tax, protection; what an SVR is, why a deal ends on one, how it differs from a tracker).
- **Card note not sourced:** the Bank Rate card's note says "SVRs are typically set several points above base rate". The FCA says a lender's variable rate "isn't directly linked to an external rate". The SVR page does not repeat the card's claim.

### Done in Claude Code, 23 to 24 Nov 2026 (earlier): seven more pages

- **Tax-Free Pension Lump Sum, Inheritance Tax on Gifts, Making Tax Digital for Income Tax, Stamp Duty Land Tax Rates (England and NI), Welsh Stamp Duty (LTT), Trading and Property Allowances and Employer Payroll Costs** written, previewed on MAMP, then committed and deployed one at a time (`b0b90b3`, `379b41a`, `5ea5fc1`, `291b7c6`, `d93a913`, `6bd4c8e`, `077cf26`), imported on the server, checked live and stamped reviewed. 10 reference sources added.
- Twenty-eight UK pages written since 22 Nov, so the server then had 66 written pages (51 UK, 15 Australia). The last two UK pages followed on 24 Nov (see above).
- **Mistakes in my own drafts caught at the claim-by-claim read:** a heading on Welsh LTT that said the opposite of the truth (Wales has the higher nil-rate threshold), Class 1B described as replacing Class 1A, and the care-worker exception attached to the wrong Employment Allowance rule.
- **Card note not verifiable:** the Welsh LTT card note "Wales has no separate first-time buyer relief" has no source I could find, so the page text does not repeat it.

### Done in Claude Code, 23 Nov 2026 (earlier): six more pages

- **Personal Savings Allowance, Help to Save, Statutory Maternity and Paternity Pay, Statutory Redundancy Pay, Statutory Holiday Entitlement and Pension Credit** written, previewed on MAMP, then committed and deployed one at a time (`0afb22e`, `210e1aa`, `245dfaf`, `d2d7d8e`, `3cb35c0`, `5127555`), imported on the server, checked live and stamped reviewed. 18 reference sources added.
- **Replaced a MAMP-only draft:** Personal Savings Allowance already had an older reviewed draft (19 Oct) on MAMP that was never on the server, with 17 program findings. The new text replaces it.
- **Gotcha:** `{tax_year}` fills from the page's latest card, so a page with cards for April 2027 (Personal Savings Allowance) would have shown 2027/28. Its title has no year. A placeholder for a value stored as "238.00" fills as "£238.00", so Pension Credit's title avoids it.
- Twenty-one UK pages written since 22 Nov, so the server has 59 written pages (44 UK, 15 Australia).

### Done in Claude Code, 23 Nov 2026 (later): six more pages

- **Pension Annual Allowance, Dividend Tax Rates, Scottish Income Tax Rates, State Pension Age, Employee and Employer National Insurance, PIP and Attendance Allowance** written, previewed on MAMP, then committed and deployed one at a time (`b21b943`, `0c608d1`, `b2bda56`, `5a3f27c`, `e7a8281`, `1ca889b`), imported on the server, checked live and stamped reviewed. 16 reference sources added.
- **Card fixed:** `spa_born_before_april_1960` said State Pension age 66 "if born before 6 April 1960", but the DWP timetable shows 66 only for births from 6 October 1954 to 5 April 1960 (earlier births reached it younger, and women's dates differed before December 1953). The label now says "State Pension age if born 6 October 1954 to 5 April 1960" (`data/imports/state-pension-age-card-label-2026-11.csv`). The key name stays as it was, because keys cannot be renamed.
- **Sources met:** the gov.scot Scottish Income Tax page still calls its 2026-27 bands "proposed"; HMRC's GOV.UK Scottish Income Tax page confirms them and the cards match. The State Pension age timetable is a 2014 paper with some stale policy wording, so the page uses only its legislated tables.
- **Mistakes caught in my own drafts at the claim-by-claim read:** a May 1960 birthday example that was wrong for 6 to 31 May births (State Pension Age), and an unsupported claim that employers keep paying National Insurance after State Pension age (Employee and Employer NI). The program checks do not catch these; the read does.
- Fifteen UK pages written since 22 Nov, so the server has 53 written pages (38 UK, 15 Australia).

### Done in Claude Code, 23 Nov 2026: three more pages

- **Self-Employed National Insurance, Scottish Stamp Duty (LBTT) and Student Loan Repayment Thresholds** written, previewed on MAMP by Richard, then committed and deployed one page at a time (`44adf72`, `f88d034`, `da9d015`), imported on the server, checked live and stamped reviewed. 10 reference sources added. The previews-first, one-commit-per-page flow worked and is the pattern to repeat.
- **Source problems met and cleared:** the gov.scot LBTT card source returned HTTP 202 and the server's SSH timed out, both while the Mac's VPN was off; both worked once it was on. A proposed move of the LBTT card sources to Revenue Scotland was reverted (gov.scot confirms the 2026-27 bands, the £175,000 first-time buyer ceiling and the flat 8% supplement). If a source suddenly cannot be read, check the VPN before changing anything.
- Nine UK pages written since 22 Nov, so the server has 47 written pages (32 UK, 15 Australia).

### Done in Claude Code, 22 Nov 2026 (night): the drafting test and six new pages

- **Claude Code drafting is now the default for new pages** (`docs/content-creation-process.md`, `CLAUDE.md`). Tested on Marriage Allowance, Statutory Sick Pay and Auto-Enrolment (`docs/claude-code-drafting-test.md`): $0 of API spend for drafting, Richard's review under 5 minutes a page (against 5 to 25 on the API route), no page needing Claude in the browser, plan usage a tiny fraction of the monthly allowance (Richard's report, not measured). The API drafter stays as a fallback and nightly drafting stays paused.
- **Six UK pages written, deployed, imported on the server and stamped reviewed:** Marriage Allowance, Statutory Sick Pay, Auto-Enrolment Thresholds and Minimum Contributions, Income Tax Rates and Bands (England, Wales and NI), Inheritance Tax Thresholds and Rates, Junior ISA Allowance. 19 reference sources were added across them. Remaining triage notes are fixed legal figures (for example 12 months, ages 16 and 17, the £37,700 basic rate band held to 5 April 2031).
- **Card checks done while drafting:** the Auto-Enrolment age-22 card now cites GOV.UK's joining page (`data/imports/ae-minimum-age-source-2026-11.csv`); the Statutory Sick Pay card note on waiting days and the earnings test was checked and is right (HMRC guidance, added as a reference source); the earnings trigger note ("more than") is right (Pensions Act 2008, section 3); "UK" against "Great Britain" on Auto-Enrolment is not an error (Northern Ireland's own Act has the same age and trigger). The nil-rate band, residence nil-rate band and its taper are all held to 5 April 2031 (HMRC "Inheritance Tax: thresholds", 26 Nov 2025); the HMRC thresholds table still shows the residence band ending in 2030 and GOV.UK's residence band guidance still says it rises with inflation, both out of date.
- **`scripts/mark-page-reviewed.php`** (new): records a person's review of imported page text using the editor's own function. Dry run first; stamp only a page whose dry run says "was: never" (a time means Richard saved it in the editor).
- A grammar slip of mine ("with a 8% minimum") reached the live Auto-Enrolment meta description and was fixed in a second commit. Placeholders next to "a" or "an" need rewording; read the filled-in text.

### Done in Claude Code, 21 to 22 Nov 2026

**Alerts and checks**
- **Bank Rate watch** (`scripts/check-bank-rate.php`, `includes/bank-rate-watch.php`): emails on MPC decision days, with a draft CSV. Cron 13:00, 15:00, 17:00. Tested with simulated days; first real run is 17 Dec 2026.
- **Free triage script** (`scripts/triage-page-text.php`): runs the program checks over every written page, ranks them, `--details` / `--page=<slug>` / `--csv`. No AI, read-only.
- **Three new program checks** in `quickTextChecks()`: small typed figures such as "2%" and "£5" (L34), hedge words "usually / mostly / generally" unless a source page says them (L28, L9), and a unit repeated after a placeholder (L38).
- **Meta text guard** (83811c9): the editor allowed 255 characters but the database holds 100 (title) and 200 (description) and is not in strict mode, so text was silently cut off mid-word (Capital Gains Tax and Child Benefit were live with cut-off descriptions). One shared limit counted as typed, refused in the editor and in `import-facts.php`, a live counter in the editor, and the quick checks flag text over or exactly at the limit.

**Reference sources** (migrations 030 and 031, `scripts/import-reference-sources.php`)
- Official pages a page's text rests on that no figure card cites, read by the AI check and the near-copy check, and fetched daily by `check-sources.php` so a change is noticed. 46 are registered across 23 pages as of 22 Nov night (`data/imports/archive/reference-sources-2026-11.csv`). Allowlisted domains only, and the importer refuses a page the server cannot read.
- `excerpt_from` (migration 031) starts reading a long page at a phrase, because the AI check cuts each source at 50,000 characters.
- Evaluation and results so far: `docs/reference-sources-evaluation.md`.

**Content**
- **All 23 written UK pages have had the full routine and are live**, each checked claim by claim against its sources, rewritten where needed, and verified on the live site (one commit per page). The first 14: Income Tax Personal Allowance, Bank of England Base Rate, Carer's Allowance, Capital Gains Tax Rates, Buy-to-Let Mortgage Rates, 2-Year Fixed Mortgage Rates, Pension Tax Relief, State Pension Amount, Child Benefit, Approved Mileage Rates, Average Savings Rates, Corporation Tax Rates, National Minimum Wage and National Living Wage, Lifetime ISA. Then the "first 8" priority list (22 Nov): VAT Rates and Registration Thresholds, Council Tax Bands, Universal Credit Rates, Minimum Pension Age, Premium Bonds, Buying Your First Home, Deposit Protection (FSCS), Tenancy Deposits in England. Cash ISA Allowance (the 23rd) was checked claim by claim last: the text was correct, so the only change was a reference source (GOV.UK How ISAs work); it had earlier had the over-65s card note and safeguards fixes. Income Tax Personal Allowance's two close copies were reworded (22 Nov). A second pass acted on the first AI re-check for Capital Gains Tax, 2-Year Fixed, Carer's Allowance and Pension Tax Relief.
- **Tenancy Deposits and the Renters' Rights Act (22 Nov).** GOV.UK's deposit protection pages still carry a banner saying private renting rules changed on 1 May 2026, so the page was re-checked against the current guidance. The deposit figures did not change (5 weeks under £50,000 annual rent, 6 weeks at £50,000 or more, holding deposit 1 week, protection within 30 days, court up to 3 times). The wording did: most assured shorthold tenancies became assured periodic tenancies on 1 May 2026, the Tenant Fees Act now covers assured periodic tenancies, student accommodation and licences (England only) and excludes social housing, shared ownership, holiday lets and rent above £100,000, the early-termination payment is now a payment when the tenant gives too little notice, and damages for breach of contract are an allowed payment. The text now says so, and the two current GOV.UK guides are reference sources (see the card decision under "Needs Richard").
- **Tenancy Deposits cards updated** (`data/imports/tenancy-deposits-cards-2026-11.csv`): see the done item under "Needs Richard".
- **Remaining program findings on the first-8 pages are judged acceptable**: "usually" where the source says it (Council Tax HMO bands, the SDLT non-resident surcharge) and fixed legal figures (Minimum Pension Age 50 and 11, Universal Credit 35 and 250, Buying Your First Home 183 and 12). The AI check can still disagree. (An earlier summary of these pages said "no program findings"; that was wrong for these four.)
- **Card notes fixed:** the Base Rate page's SVR and 2-year fixed notes, the savings Bank Rate note, and the two daily-job notes in `scripts/fetch-boe-rates.php` (it rewrites them at 07:00, so the fix had to be in the code).
- **NS&I variable rates** updated (4.05, 4.00, 4.00, 3.90) and the four held proposals rejected. **ISA sources** moved to newsletter 23 and the Junior ISA page.
- `import-facts.php` gained an optional `source_match_text` column (used for the Australian shiftworker leave card).

**Cost and spend**
- The `ffl-sources` spend rise on 20 and 21 Nov most likely came from the Australia launch backlog in `check-page-text.php` (5 pages a night, up from 1 or 2) plus `check-sources.php` asking the AI about the same unresolved figures every day. That is my reading of the cron history, not confirmed against the Console. Fixed: `check-sources.php` no longer asks about a figure that already has a held proposal. Check the Console's daily total once the backlog clears (about 23 Nov).

**Housekeeping**
- Admin queue wording now says when nightly drafting is paused. `CLAUDE.md` and the page checklist are current. Plain commit messages, no Co-Authored-By.
- **SSH permission moved out of the repo (22 Nov).** The two `ssh -p 65002 ...` allow rules now live in `.claude/settings.local.json`, git-ignored (a line in `.gitignore`), and `.claude/settings.json` is back to its committed deny rules only, so `git status` is clean.
- **This file renamed** from `docs/TODO-HANDOVER.md` to `docs/TODO.md` (22 Nov), now that the handover is complete.

---

### Earlier, in the claude.ai chat

#### Domain switchover (Oct 2026)
- `robots.txt` updated to point `Sitemap:` at the new domain
- Sitemap resubmitted in the new Search Console property
- Live site clicked through: home, a category page, a subject page, About, Disclaimer, Privacy and `/admin/`
- Local `SITE_URL` in `config/database.local.php` and the `.example` placeholder updated
- Homepage indexing requested via URL Inspection in the new property
- Test email to `info@financefactlibrary.com` sent
- **Change of Address dropped.** Search Console's tool kept failing on the old non-www homepage fetch (most likely Hostinger's edge handling of Google's fetcher). For a site this young it adds little, and the 301 redirects do the real work.

#### Cron and housekeeping
- Cron job outputs checked (`fetch-search-console.php` and the two weekly jobs)
- Old database deleted in hPanel
- `config/database.local.php.bak` removed from the server
- Old **financial-facts** Google Cloud project shut down

#### Content and site
- Homepage intro and legal pages (Disclaimer, Privacy, About) revised for the US, Canada, Australia and New Zealand
- All five UK categories completed: Tax, Savings & Investments, Pensions, Mortgages & Property, Work & Benefits. The site went from 27 to 53 pages (26 new).
- **Base Rate page fix confirmed live** (commit `2356b02`, 16 Oct 2026):
  - Bank Rate is now the first figure card, ahead of linked figures
  - The "What's changed" query excludes unchanged values, so the bogus SVR "6.58% to 6.58%" entry is gone
  - The wrong "4.25% to 3.75%" entry for 18 Dec 2025 is gone; only the correct "4% to 3.75%" remains
  - `reorder-figure-cards.csv` run once on the server
- 5 November 2026 Bank Rate update done

#### Site improvements (1 to 2 Dec 2026)
- Accessibility, page outline, SEO, schema markup, semantic HTML, page speed, visible dates, branded 404, `scripts/check-site.php`, listing descriptions, Recent changes page and feed, print stylesheet, HSTS (one week; raise about 10 Dec, see key dates) and Permissions-Policy, and **site search** (`/uk/search/`, `/search/`; `includes/search.php`). Search terms are not stored by the site; the web server's logs may hold them, and the privacy page says so. Ideas not done: counting searches anonymously (would need a privacy-page change), a FULLTEXT index if the site grows past a few thousand pages.

#### Multi-country
- Pilot country chosen: **Australia** (2 Nov 2026), built with its eight states and territories as sub-regions
- Australia launched at 15 written pages and switched on (`is_active = 1`) on the server on 19 Nov 2026
- **Ireland launched 3 Dec 2026 with one page** (Minimum Wage, subject 253, pinned in the global drip, due about 5 Dec 10:45 UTC). Migrations 045 to 048 (country row, 29 source rows, launch), `workplacerelations.ie` on the code allowlist, `COUNTRY_WORDING`, `COUNTRY_TAX_YEARS`, `COUNTRY_TEXT_RULES` and `docs/house-style/ie.md`. Plan and log: `docs/content-maps/ie-content-map.md`

---
