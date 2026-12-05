# Finance Fact Library: house style for Singapore pages

Adds to core.md. Where the two differ, this file wins for Singapore pages. Modelled on za.md and ie.md. **Draft written 5 December 2026
from the plan in `docs/content-maps/sg-content-map.md`. Richard approved the plan and the allowlist change that day. He did not answer
each decision in the plan one by one, so the points below follow the plan's recommendations and are all marked provisional.** Every point
marked **(provisional)** can change. Change them here, and update the content map's decision list, in the same commit.

## Language

- Singapore English follows British spelling: organise, realise, centre, colour, programme (for a scheme or a programme of work, unless an
  official name spells it another way: use the official name as written). Two to watch: licence (noun) but license (verb), and practice
  (noun) but practise (verb).
- Dates are written 1 January 2027: no ordinals ("1st"), no comma between the month and the year.
- Numbers: use a comma from four digits up (20,000), never a space. Use numerals for 2 and above ("3 months"), and write "one" in words.
  The sources write "$20000" with no separator, so add the comma.
- Money **(provisional)**: write Singapore dollars with S$ straight in front of the numerals (S$1,000), with no ".00" on whole dollars.
  Never a bare "$": the sources write "$20000", and on this site a bare dollar sign reads as a US dollar. Amounts under S$1 are written as cents (50 cents).
  Percentages have no space (9%). Round amounts of a million or more can mix numerals and words (S$1.2 million). Do not write "SGD" or "Singapore dollars" before a figure.
- Lists in a sentence take no comma before the last "and" ("A, B and C"). The exception is a list whose last item contains its own "and":
  put the comma before it, so the reader can see where the items split.
- Quotation marks and dashes **(provisional, as the UK, Ireland and South Africa)**: use single quotation marks, and don't use em dashes.
- Write ranges in words ("from 1 January 2026 to 31 December 2026", "between S$20,001 and S$30,000"), not with a dash.
- Name schemes and bodies as the source does: the Inland Revenue Authority of Singapore (IRAS), the Central Provident Fund (CPF) and the CPF Board,
  Medisave, the Housing & Development Board (HDB), the Ministry of Manpower (MOM), the Ministry of Finance (MOF), the Singapore Deposit Insurance
  Corporation (SDIC). Taxes and schemes keep their official capitals: Goods and Services Tax (GST), Buyer's Stamp Duty (BSD), Additional Buyer's Stamp
  Duty (ABSD), Seller's Stamp Duty (SSD), the Supplementary Retirement Scheme (SRS), the Basic, Full and Enhanced Retirement Sums, CPF LIFE, the Silver
  Support Scheme, Government-Paid Maternity Leave, Government-Paid Paternity Leave, the Employment Pass. Say "Singapore Citizen" and "Permanent Resident" with
  capitals, as the sources do. Never use another country's term for a Singapore thing (not "National Insurance" for the CPF, not "stamp duty land tax" for BSD).
- Chinese, Malay and Tamil names (Chinese New Year, Hari Raya Puasa, Deepavali) are used as the official public holiday list writes them.

## Tax year

- Singapore taxes income by calendar year and assesses the tax in the next calendar year, which IRAS calls the Year of Assessment (YA). Income earned in 2026 is
  assessed in YA 2027. `COUNTRY_TAX_YEARS` for `SG` is `'month' => 1, 'day' => 1, 'style' => 'single'`, so `{tax_year}` shows the year of the figures' income (2026).
  **Every tax page names both in its first sentence** ("the figures for the Year of Assessment 2027, which covers income earned in 2026"), because the sources label
  rates and reliefs by YA and a reader may search for either year.
- `{tax_year}` shows the year of the page's figures (from their tax_year), or, if none of them has one, the tax year of today's date. Use the placeholder rather than
  typing a year. As on other pages, it fills from the page's latest card, so a page with a card for a future year would show the later year: leave the year out of the title in that case.
- Many figures are not tied to a tax year. CPF rates change on 1 January, the Retirement Sums depend on the year a member turns 55 (and the Enhanced Retirement Sum rises each year),
  and stamp duties change on the day the Government announces. Say which date or period a figure covers, and use the date the source gives.
- **The Budget is in February and its measures start on dates inside the year.** Go by what each source says. An announced figure that is not yet in force is not a figure for the
  cards: write only the figure in force, and add the page to the key dates in `docs/TODO.md` for the yearly refresh.

## How the taxes and savings fit together

- The CPF is a payroll contribution and a savings pot, not a tax. Never call a CPF contribution a tax, and never write "tax" on its own where a sentence is about only one charge: name it.
- Singapore reduces taxable income with reliefs, then applies the resident rates, and an overall cap limits the total of reliefs claimed. There is no personal allowance. Write "relief" as the
  source does, and say what it does the first time (it reduces the income that is taxed).
- Singapore has no capital gains tax, no inheritance tax and no national minimum wage. Say so in one sentence where a reader might look for them, and write no page on them.
- Property stamp duties (BSD, ABSD, SSD) depend on who buys, how many properties they own and how long they held the property. Name the buyer type each time.

## Places

- Singapore has no states or provinces and no regional tax, so most pages need no regional section. Where a figure differs by flat type or area, say so in a sentence and say nothing
  where a rule is the same everywhere.

## Pages that change often or by law

- The yearly Budget changes reliefs, rebates and several schemes. The stamp duties, the CPF rates and the retirement sums, the Silver Support Scheme and the leave rules carry the most dated
  wording. State only what the cited page says, give the date from the page, and never type a rate that changes (use the placeholder).
- **Agency pages often carry earlier years' tables.** The Seller's Stamp Duty page keeps a table for each earlier period and the annual leave page uses example dates from 2013 to 2016. Before a
  figure goes into a CSV, check the date and the content of the page, not its label, and use only the table for the current period. Where two official pages disagree, say so in the
  card note and ask Richard instead of picking one.
- A source that is a PDF with no text, or a site that refuses the fetcher, cannot back a card. See the content map's section on sources that do not read.

## Sources

- Point to iras.gov.sg, cpf.gov.sg, mom.gov.sg, hdb.gov.sg or another agency site only where there is something specific to do, such as registering, applying or checking eligibility.
- A news item or a parliamentary reply is a source for a figure only when no agency page states it. Say in the card note that the source is a statement and give its date.

## Rate pages

- The CPF interest rates (reviewed quarterly), and any other rate checked every 42 days or less. See core.md, section 2. Singapore has no policy interest rate (the Monetary Authority of
  Singapore uses the exchange rate), so there is no central bank rate page.
- A rate page types no rate, shows no rate placeholder, and says nothing about rising or falling. It can say what the rate is, who sets it, how often it is reviewed and what it applies to.

## Reference page

- Proposed: Public holidays (`public-holidays-singapore`), because it rests on one primary source and has no regional layer. When it is approved, record here what it settled, as nz.md does.
