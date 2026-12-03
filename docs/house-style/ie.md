# Finance Fact Library: house style for Irish pages

Adds to core.md. Where the two differ, this file wins for Irish pages. Modelled on nz.md and au.md. **Draft written 3 December 2026
from the plan in `docs/content-maps/ie-content-map.md`. Nothing here has been decided by Richard yet.** Every point marked
**(provisional)** is written the way the plan proposes and can change once decided. Change them here, and update the content map's
decision list, in the same commit. Ireland here means the Republic of Ireland.

## Language

- Irish English, which follows British spelling: organise, realise, centre, colour, programme (for a scheme or a programme of
  work, unless an official name spells it another way: use the official name as written). Two to watch: licence (noun) but
  license (verb), and practice (noun) but practise (verb).
- Dates are written 1 January 2027: no ordinals ("1st"), no comma between the month and the year.
- Numbers: use a comma from four digits up (4,210 and €44,000), never a space. Use numerals for 2 and above ("3 weeks"),
  and write "one" in words.
- Money **(provisional)**: the euro sign goes straight in front of the numerals (€1,000), with no ".00" on whole euro, as the
  sources write it. Write amounts under €1 as cent (15 cent), where cent is the same in the singular and plural. Percentages have no space (15%). Round amounts of a million or
  more can mix numerals and words (€2.5 million). The currency is the euro. Do not write "EUR" or "euro" before a figure.
- Lists in a sentence take no comma before the last "and" ("A, B and C"). The exception is a list whose last item contains
  its own "and": put the comma before it, so the reader can see where the items split.
- Quotation marks and dashes **(provisional, as AU and NZ)**: use single quotation marks, and don't use em dashes.
- Write ranges in words ("from 1 January 2027 to 31 December 2027", "between €44,001 and €70,000"), not with a dash.
- Irish-language names (Dáil, Oireachtas, Revenue's Irish name, Coimisinéirí Ioncaim) are used only where an official page
  uses them for the thing being described, and keep their accents (síneadh fada) exactly as the source writes them. Do not
  add an accent the source leaves out, and do not take one away. Slugs and file names stay in plain letters.
- Name schemes and bodies as the source does. Revenue is the Revenue Commissioners: write "Revenue" (as its own pages do),
  never "the IRS" or "HMRC". Other bodies: the Department of Social Protection, Citizens Information, the Central Bank
  of Ireland, the Workplace Relations Commission, the Residential Tenancies Board, the Sustainable Energy Authority of Ireland
  (SEAI), the European Central Bank (ECB). Taxes and schemes keep their official capitals: Pay Related Social Insurance (PRSI),
  Universal Social Charge (USC), Local Property Tax, State Pension (Contributory), Jobseeker's Benefit, Maternity Benefit,
  Help to Buy, the First Home Scheme, the Rent Tax Credit, MyFutureFund. Never use another country's term for an Irish
  thing (not "National Insurance" for PRSI, not "council tax" for the Local Property Tax, not "stamp duty land tax").

## Tax year

- Ireland's tax year is the calendar year, 1 January to 31 December, written as a single year: 2027 (`COUNTRY_TAX_YEARS` for
  `IE` would be `'month' => 1, 'day' => 1, 'style' => 'single'`, as the US and Canada).
- `{tax_year}` shows the year of the page's figures (from their tax_year), or, if none of them has one, the tax year of
  today's date. Use the placeholder rather than typing a year. As on other pages, it fills from the page's latest card, so a
  page with a card for a future year would show the later year: leave the year out of the title in that case.
- Say what the period is the first time a page mentions one: "the 2027 tax year".
- Most figures change on 1 January after the Budget. **The Budget is in October and its measures do not all start on 1 January:
  some start on the day of the Budget or another date inside the year, and some need a law to pass first.** Rates of PRSI can
  change part-way through a year. Go by what each source says and give the date the source gives. An announced figure that is
  not yet in force is not a figure for the cards: write only the figure in force, and add the page to the key dates in
  `docs/TODO.md` for the January refresh.

## Three charges on pay, and credits

- Income tax, USC and PRSI are three separate charges, each with its own page and its own rates. Never call USC or PRSI "income
  tax", and never write "tax" on its own where a sentence is about only one of them: name the charge.
- Irish income tax is worked out at the rates and then **reduced by tax credits**. There is no personal allowance. Write "tax
  credit", never "allowance", for a credit, and say what the credit does the first time (it reduces the tax, it does not reduce
  the income that is taxed). The standard rate band (the "cut-off point") is not a credit: keep the two apart.
- Tax credits work in the person's own tax position: single, married or in a civil partnership, and jointly assessed or
  separately assessed. Say which a sentence is about when it matters. The sources vary on the wording, so use each
  source's own terms.

## Places

- Ireland has no states, provinces or regional income tax, so most pages need no regional section. Where a rule or figure differs by
  county, local authority or city, say so in a sentence and name the place as the source does (First Home Scheme price ceilings
  and Local Property Tax local adjustments are the likely cases). Say nothing where a rule is the same everywhere, unless readers
  often assume otherwise.
- **Northern Ireland (provisional).** Northern Ireland is in the United Kingdom, and the UK pages cover it. Write "Ireland" or "the
  Republic of Ireland" at first mention, never "Irish" for anything in Northern Ireland, never "Eire", and never call the island
  "Ireland" where the state is meant. A page whose subject readers might look for in Northern Ireland (minimum wage, State
  Pension, Help to Buy) may carry one sentence pointing to the matching UK page. Whether every page does is open in the content map.

## Pages that change often or by law

- Rates and rules that the Budget has changed or announced changes to carry the most dated wording: income tax and USC rates and bands,
  PRSI rates, the minimum wage, State Pension and welfare rates, the Maternity Benefit and Jobseeker's Benefit rates, Help to Buy,
  the Rent Tax Credit and the capital gains tax rate. State only what the cited page says, give the date from the page, and
  never type a rate that changes (use the placeholder).
- **Official pages are often out of date.** Several Irish government pages keep the previous year's rates. Before a figure goes into
  a CSV, check the date on the page, and where two official pages disagree, say so in the card note and ask Richard instead of picking one.
- A source that is a PDF with no text, or a site that refuses the fetcher, cannot back a card. See the content map's section on
  sources that do not read.

## Sources

- Point to revenue.ie, gov.ie or citizensinformation.ie only where there is something specific to do, such as claiming a credit,
  applying for a payment or registering.
- Citizens Information summarises other departments' rules **(provisional)**. Use it for rules and rates only where Revenue or gov.ie
  cannot be read, and read the primary page as well whenever both exist.

## Rate pages

- The ECB's key interest rates, and any other rate checked every 42 days or less. See core.md, section 2.
- Ireland has no rate of its own: interest rates are set for the whole euro area by the ECB's Governing Council, so an Irish
  rate page is about the ECB and says so. Name the rates as the ECB does (the main refinancing operations rate, the deposit
  facility rate, the marginal lending facility rate) and check the Governing Council's name and its meeting schedule on the ECB's
  own page before writing them down. Do not call it "the Central Bank of Ireland's rate".
- A rate page types no rate, shows no rate placeholder, and says nothing about rising or falling. It can say what the rate is,
  who sets it, that decisions are made on set dates, and what it affects (variable mortgages and savings in a general sense).

## Reference page

- Proposed: Minimum wage (`minimum-wage-ireland`), because it rests on one primary source and has no regional layer. When it
  is approved, record here what it settled, as nz.md does.
