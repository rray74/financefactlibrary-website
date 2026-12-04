# Finance Fact Library: house style for South African pages

Adds to core.md. Where the two differ, this file wins for South African pages. Modelled on ie.md and uk.md. **Draft written 4 December 2026
from the plan in `docs/content-maps/za-content-map.md`. Richard approved the plan's recommendations that day, so the points below follow them,
but this file has not been read through by him.** Every point marked **(provisional)** is written the way the plan proposes and can change.
Change them here, and update the content map's decision list, in the same commit. South Africa here means the Republic of South Africa.

## Language

- South African English follows British spelling: organise, realise, centre, colour, programme (for a scheme or a programme of work,
  unless an official name spells it another way: use the official name as written). Two to watch: licence (noun) but license (verb),
  and practice (noun) but practise (verb).
- Dates are written 1 March 2027: no ordinals ("1st"), no comma between the month and the year.
- Numbers: use a comma from four digits up (R245,100), never a space, even though SARS writes "R245 100". Use numerals for 2 and above
  ("3 months"), and write "one" in words.
- Money: the rand sign goes straight in front of the numerals (R1,000), with no ".00" on whole rand and no space after the R. Amounts under
  R1 are written as cents (50c). Percentages have no space (15%). Round amounts of a million or more can mix numerals and words (R2.3 million).
  Do not write "ZAR" or "rand" before a figure.
- Lists in a sentence take no comma before the last "and" ("A, B and C"). The exception is a list whose last item contains its own "and":
  put the comma before it, so the reader can see where the items split.
- Quotation marks and dashes **(provisional, as the UK and Ireland)**: use single quotation marks, and don't use em dashes.
- Write ranges in words ("from 1 March 2026 to 28 February 2027", "between R245,101 and R383,100"), not with a dash.
- Name schemes and bodies as the source does: the South African Revenue Service (SARS), the Unemployment Insurance Fund (UIF), the South
  African Social Security Agency (SASSA), the Department of Employment and Labour, the Department of Social Development, the South African
  Reserve Bank (SARB), the National Housing Finance Corporation (NHFC). Taxes and schemes keep their official capitals: Value-Added Tax
  (VAT), Capital Gains Tax, Transfer Duty, Estate Duty, Donations Tax, the Skills Development Levy, the Tax-Free Savings Account (TFSA), the
  Older Persons Grant, the Child Support Grant, the National Minimum Wage. The government's service page still calls the Older Persons Grant
  the "old age pension": use the grant's own name and, once, say it was called that. Never use another country's term for a South African
  thing (not "National Insurance" or "PAYE band" borrowed from the UK, not "stamp duty land tax" for Transfer Duty).
- Afrikaans and other-language names are used only where an official page uses them for the thing described, and keep their spelling as the
  source writes it.

## Tax year

- The South African tax year runs from 1 March to the last day of February, written 2026/27 (`COUNTRY_TAX_YEARS` for `ZA` is
  `'month' => 3, 'day' => 1, 'style' => 'slash'`, as the UK). SARS names the year by the year it ends in ("the 2027 tax year, 1 March 2026
  to 28 February 2027"). On a page, say the dates the first time: "the 2026/27 tax year, from 1 March 2026 to 28 February 2027". When
  quoting SARS's label, give both: "SARS calls this the 2027 tax year".
- `{tax_year}` shows the year of the page's figures (from their tax_year), or, if none of them has one, the tax year of today's date. Use the
  placeholder rather than typing a year. As on other pages, it fills from the page's latest card, so a page with a card for a future year
  would show the later year: leave the year out of the title in that case.
- Several figures follow another period. Grants, Transfer Duty and the Budget's other measures usually start on 1 April, and a minimum wage
  rate on 1 March. Say which period a figure covers, and use the date the source gives.
- **The Budget is in February and its measures start on dates inside the year.** Go by what each source says. An announced figure that is not
  yet in force is not a figure for the cards: write only the figure in force, and add the page to the key dates in `docs/TODO.md` for the
  yearly refresh.

## How the taxes fit together

- Income tax, the Unemployment Insurance Fund (UIF) contribution, the Skills Development Levy (employers only) and Value-Added Tax (VAT) are
  separate charges, each with its own page and its own rates. Never call the UIF or the levy "income tax", and never write "tax" on its own
  where a sentence is about only one of them: name the charge.
- South African income tax is worked out at the bracket rates and then reduced by rebates, which depend on age. Medical costs earn a separate
  tax credit. There is no personal allowance. Write "rebate" or "credit" as the source does, and say what it does the first time (it
  reduces the tax, it does not reduce the income that is taxed).
- Capital Gains Tax works through an inclusion rate: only part of a gain is added to income, and tax is then charged at the person's usual
  rates. A page about it explains the inclusion rate before it gives any rate.

## Places

- Tax and grants are national, so most pages need no regional section. Where a rule differs by province or municipality (property rates set by
  each municipality are the likely case), say so in a sentence and say nothing where a rule is the same everywhere.

## Pages that change often or by law

- Rates and rules the Budget changes carry the most dated wording: the income tax brackets, rebates, thresholds, the medical tax credits,
  the Tax-Free Savings Account limits, the capital gains exclusions, the VAT thresholds, Transfer Duty bands, the retirement fund deduction
  limit, the interest exemption, the grant amounts and the National Minimum Wage. State only what the cited page says, give the date from
  the page, and never type a rate that changes (use the placeholder).
- **Official pages are often out of date.** Before a figure goes into a CSV, check the date on the page and its content, not its label. SARS
  pages carry old notes (the Transfer Duty page still promises a Budget guide on a past date, and the UIF earnings ceiling news is from
  2021). Where two official pages disagree, say so in the card note and ask Richard instead of picking one.
- A source that is a PDF with no text, or a site that refuses the fetcher, cannot back a card. See the content map's section on sources that
  do not read.

## Sources

- Point to sars.gov.za, gov.za or the department's own site only where there is something specific to do, such as registering, applying for
  a grant or filing a return.
- News statements (the minimum wage announcement, the grant increases) are sources for a figure when no evergreen page states it. Say in the
  card note that the source is a statement and give its date.

## Rate pages

- The South African Reserve Bank's policy rate, and any other rate checked every 42 days or less. See core.md, section 2. The SARB's page
  calls the instrument the 'policy rate', formerly the 'repo rate': use the name the SARB uses and say it was called the repo rate. The
  prime lending rate is set by the banks, not the SARB.
- A rate page types no rate, shows no rate placeholder, and says nothing about rising or falling. It can say what the rate is, who sets it,
  that decisions are made on set dates, and what it affects (home loans and savings in a general sense).

## Reference page

- Proposed: the National Minimum Wage (`minimum-wage-south-africa`), because it rests on one source and has no regional layer. When it is
  approved, record here what it settled, as nz.md does.
