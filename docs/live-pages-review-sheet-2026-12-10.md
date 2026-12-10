# Seven live pages never reviewed: review sheet (10 Dec 2026)

These seven published pages carry "Yearly review due" on the dashboard because no one has stamped them reviewed. Nothing on them changed. They were checked on 10 Dec 2026 with free tools only (no AI): every card read against its official source page live (`scripts/read-source.php`, same fetcher as the site), every claim in the text read against the same sources, and the free triage run on the server (`scripts/triage-page-text.php`, includes the near-copy check).

**Result: all 49 cards match their sources, and I found no sentence that is wrong.** One sentence on the Capital Gains Tax page could not be confirmed (note 1), one question on JobSeeker (note 2) and one sentence to reword on Paternity Leave (note 3).

| Page | Cards | Cards match source | Text claims match | Triage | To do |
|---|---|---|---|---|---|
| Capital Gains Tax (ZA) | 8 | 8 of 8 | yes, one claim not confirmed | 0 findings | Optional, see note 1 |
| Income Tax Rates (ZA) | 13 | 13 of 13 | yes | typed 28, 25 are dates | none |
| Medical Tax Credits (ZA) | 6 | 6 of 6 | yes | typed 25, 28 are dates | none |
| Tax Rebates and Thresholds (ZA) | 6 | 6 of 6 | yes | typed 28, 25 are dates | none |
| Value-Added Tax (ZA) | 3 | 3 of 3 | yes | typed 25 is a date | none |
| JobSeeker Payment (AU) | 6 | 6 of 6 | yes | typed 55, 15, 16, 17 are ages and hours | Question, see note 2 |
| Paternity Leave and Shared Parental Leave (SG) | 7 | 7 of 7 | yes | one near-copy sentence | Fix, see note 3 |

## What was checked, page by page

**Capital Gains Tax.** Inclusion rates 40% (individuals, special trusts) and 80% (others) match SARS's inclusion rate table (the page's 80% row is cut off in what the fetcher returns, but the effective rates of 21.6% and 36% are 80% of the 27% and 45% top rates, as the Budget 2026 FAQ states). Highest effective rates 18%, 21.6% and 36%, annual exclusion R50,000, death exclusion R440,000 and primary residence exclusion R3,000,000 match the Budget 2026 FAQ and SARS's annual exclusion table.

**Income Tax Rates.** All six bracket limits (R245,100 to R1,878,600) and seven rates (18% to 45%) match SARS's 2027 tax year table, published 25 Feb 2026. The "What changed" paragraph is right: the table for the 2024 tax year carried the new limits, and the 2025 and 2026 tax years say "No changes", so the limits were the same for 2024, 2025 and 2026 and rose for 2027. The rates did not change.

**Medical Tax Credits.** R376, R752 and R254 a month match SARS's medical tax credit rates for 2027, and the 2024, 2025 and 2026 columns are all R364, so "the amounts were the same for the 2024, 2025 and 2026 tax years" is right. The start dates (1 March 2012 for under 65, 1 March 2014 for 65 and older) match. The additional medical expenses credit (33.3% for 65 and older or with a disability, 25% for others, on expenses above 7.5% of taxable income) matches the Budget 2026 FAQ.

**Tax Rebates and Thresholds.** The rebates (R17,820, R9,765, R3,249) and thresholds (R99,000, R153,250, R171,300) match the SARS tables. The page's remark that the first bracket's rate on the threshold equals the rebates also works out: 18% of R99,000 is R17,820, and the sums for the older age groups give R153,250 and R171,300.

**Value-Added Tax.** The 15% rate, the R2.3 million and R120,000 thresholds and the 1 April 2026 date match SARS's VAT page and Budget 2026 FAQ. The page's remark that a paragraph further down SARS's page still shows the old R1 million and R50,000 is true. The 2025 rate-rise story (15.5% from 1 May 2025 and 16% from 1 April 2026, reversed by the Bill introduced on 24 April 2025) matches.

**JobSeeker Payment.** Rates from 20 September 2026 ($824.90, $883.30, $755.10, $1,068.20), minimum age 22 and Age Pension age 67 match Services Australia. The higher-rate groups (55 or over after 9 months on income support, assessed under 15 hours a week) and the under-16, 16 or 17 child rule match. So do the part-time, casual and stood-down wording, the medical certificate and the DVA payments, the tax deduction on request and the child support point.

**Paternity Leave.** Four weeks of paternity leave from 1 April 2025, two weeks before that (two more with employer agreement), two weeks for a stillborn child, the 3-month service rule, the marriage rule, the 16-week default and 12-month flexible windows, four weeks' notice, 6 days a week cap, and the offence of dismissal from 1 April 2025 all match MOM. Shared parental leave of 10 weeks from 1 April 2026 and 6 weeks before, the 12-month window and the 26-week block all match.

## Notes

1. **Capital Gains Tax, two small things (optional).**
   - The text says the exclusions were raised "from 1 March 2026". SARS's Budget 2026 FAQ says "from 2 March 2026", while its annual exclusion table lists the exclusion for the "2027" year of assessment, which starts 1 March 2026. The two SARS pages don't agree, and the text is a fair reading of the table. Leave, or say "from the 2027 tax year".
   - The text says SARS's primary residence page "still shows an older, lower amount from 2018 and 2019". I could not confirm that: the page I tried (`/types-of-tax/capital-gains-tax/primary-residence/`) returned 404, and the only 2018 and 2019 table I found is on the inclusion rate page, which is about inclusion rates, not the primary residence amount. Check which page the sentence means before you rely on it, or drop that sentence. The figure itself (R3,000,000) is confirmed by the Budget 2026 FAQ.
2. **JobSeeker Payment, a question.** The meta description carries two rate placeholders. JobSeeker rates change every 20 March and 20 September, and your CLAUDE.md says rate pages should have no rate in any field. If JobSeeker counts as a rate page, the meta description should lose the two figures. If not, the placeholders keep it current and the "Figure changed" flag will remind you in March. This is your call and I haven't changed anything. Its older AI check (21 Nov, 8 findings) no longer matches the text, so it doesn't count.
3. **Paternity Leave, one sentence reworded (10 Dec 2026).** The sentence followed MOM's wording closely (60% of the words, in order), and it also said the weeks "start within" 16 weeks, where MOM says the four weeks are taken "within 16 weeks after the birth". It now reads: "By default the leave is one continuous four-week block, and it has to fall within {fact:sg_gppl_default} after the birth." The "26 weeks" in the last paragraph is typed, not a card; it matches MOM, so it is fine.
4. **Sentences without a source (fine, not wrong).** The South African pages end with "Income tax, the Unemployment Insurance Fund contribution and Value-Added Tax are separate charges". That is true and general, but none of the page's sources says it.

## What approving does

Stamping a page clears its "Yearly review due" flag for a year. The stamp needs a dry run first, and I do it only for pages that say "was: never" (all seven do). Tell me which pages you approve, and whether you want notes 1 to 3 handled first.
