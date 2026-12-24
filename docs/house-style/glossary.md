# Finance Fact Library: house style for the glossary

Adds to core.md and the country file. Written 2 December 2026. The glossary has one list per country (never shared), and
each definition is written from that country's own official source.

## What a term is

- **Official terms only.** A word a reader meets on a fact page and would not know: Personal Allowance, Transfer Balance
  Cap, Medicare Levy, PAYE. Not general finance education ("diversification" belongs in an article).
- **Named as the official source names it.** The term is the official name (Stamp Duty Land Tax); other spellings go in
  `aliases` (SDLT), because aliases are what the auto-linker matches.
- **One term, one entry per country.** If two countries use a word differently, each gets its own entry.

## What a definition says

- **The concept, never a figure.** No amount, no percentage, no rate, no threshold. The fact page holds the live figure
  and the glossary points to it. The importer refuses a definition or body with an amount (£, $, €) or a percentage.
  (This is also why the glossary never needs updating when a rate changes.)
- **Short definition: one or two sentences,** 20 to 400 characters. It is the text on the A-Z page, the tooltip on a
  link and the meta description of the term's page, so it must make sense alone.
- **Body (the term's own page): why it matters and how it works,** in the same small format as a page explanation
  (blank line between paragraphs, `##` headings, `-` lists, `[text](url)` links, `**bold**`). Link to this site's own
  pages in the body only when they are not already in `related_pages`.
- **Core rules still apply:** facts not advice ("you should" is flagged), plain English, no words that date the text
  ("currently", "this year", "recently", "today", "latest" are refused).
- **Write it yourself, from the official page.** Read the source live (`scripts/read-source.php`), then paraphrase.
  The near-copy check applies as for pages. A web search summary is not a source.

## Copy check (added 17 Dec 2026)

An audit on 16 Dec 2026 found that about 330 of roughly 500 terms followed their source page closely (some word for word), so
all seven non-US countries were rewritten in their own words (`data/imports/glossary-*-2026-12-rewrite*.csv`). To keep it
that way:

- **`scripts/import-glossary.php` now runs the near-copy check on every row.** It reads the cited source page once and runs
  `findCloseCopies()` on the short definition and body. A close sentence is an ERROR and that row is not imported. An
  unreadable source page is only a warning, so the check did not run for that row. `--skip-copy-check` skips it and is only for
  re-imports where the text has not changed (link-only changes, or stamping `--reviewed`).
- **`scripts/audit-glossary-copies.php --country=XX [--slug=...]`** (free, read only) scores every term in the CSVs against its
  source and writes `data/glossary-audit/XX.csv`. Later files win per slug, and files with "rewrite" in the name always count last.
  Run it after any batch, and after a source page changes.
- **Rewriting a term:** read the source live, then restate it. Reorder clauses (the scorer counts words in the same order),
  turn lists into bullets, split long sentences and drop "what the X's pages cover" sections. Official names and stock phrases
  are hard to avoid, so rewrite around them. Do not make the text claim more than the source: no new figures, rules or
  generalisations (check every extra detail against the cited page).
- **No need to name the source in the text** ("Revenue says...", "according to the CPF Board"). The term already carries its
  source link. Keep an attribution only where it does work: naming a term ("which Revenue calls..."), a pointer to a page for the
  figures, or a source's own judgment.
- A term whose source URL has gone dead (it happened with GOV.UK's `/basic-state-pension`) cannot be checked: find the live page,
  rewrite the term from it and put the new address in `source_url`.

## When a term gets its own page

A term has its own page only when it has all of: a body, an official source, and at least two related published pages or
terms (`related_pages`, `related_terms`). Anything less stays an entry on the A-Z page and has no page of its own, so
thin pages never reach search engines. The importer says which terms qualify.

**Term pages are released slowly (from 4 Dec 2026, migration 049).** A term shows on the A-Z page the day it is imported
(up to 50 terms a day is fine). Its own page, its sitemap entry and the auto-link to it wait for the glossary drip
(`drip_glossary`, `includes/job-handlers/drip-glossary.php`), which sets `glossary_terms.page_released_at` for the best
qualifying term at the pace set on `/admin/drip.php` (default 4 a day, 0 pauses). Order: most published fact pages, then most
related terms, then oldest. Until a term is released, auto-links to it go to its entry on the A-Z page. The importer never
sets the date. The terms that existed on 4 Dec 2026 (UK 50, Australia 50) were stamped released, so their pages stayed live. Ireland's and Singapore's 50 terms (both imported 10 Dec 2026), the 50 UK terms of batch 4 and the two terms of 14 Dec 2026 (Assured periodic tenancy, Prime rate) are not stamped: they wait for the drip like any later batch.
Start the job on a machine with `php scripts/run-jobs.php --enqueue=drip_glossary --payload='{}' --unique=drip_glossary`.

## Keeping related pages current

Auto-linking from fact pages needs no upkeep. A term's related-pages list does: it comes from the CSV, and the importer
**replaces** a term's related pages and terms with the row's lists, so a row must hold the full list. After new fact pages
are written, run `php scripts/glossary-links.php --country=XX` (free): it lists the pages whose text uses a term but that
are not in its related list, and the terms short of the two links their page needs. `--csv` prints the full
`related_pages` value to paste into the term's CSV row. A passing mention does not have to be a related page: add the
pages a reader of the term would want. Then dry-run and import as usual.

## Auto-linking

- The first mention of each term in a page's explanation is linked; later mentions are not. Headings, figure cards and
  meta text are never linked. Adding a term needs no change to page text.
- `link_mode`: **auto** (default) matches ignoring case; **exact** only when the case matches, for acronyms such as PAYE
  or official names; **off** never links automatically, for an ambiguous everyday word ("benefit", "relief").
- Do not give a term an alias that is also an ordinary word or another abbreviation (NI is Northern Ireland as well as
  National Insurance, so it is not an alias).

## Keeping it up to date

The glossary is maintained as content is made: when a page or article is drafted, check its text for terms a reader would
not know and add them (see the last step of `docs/page-checklist.md`). Terms are imported from a CSV in `data/imports/`
with `scripts/import-glossary.php` (dry run first, MAMP first, then the server). `scripts/glossary-candidates.php` lists
possible terms from the pages already written, free.

## Gotchas
- The importer's near-copy check cannot read some source pages from the server (Tenancy Services, Bank of Canada), so the
  server prints "the source page could not be read" for those rows. Run the check on the Mac (MAMP) before importing on the
  server: the Mac reads them.
- A term page that returns 404 on a country site is usually just waiting for the glossary drip (see above), not broken. The term
  still shows on the A-Z page. Its body text cannot be seen on screen until the page is released.
- Do not re-import an older batch file to stamp terms reviewed: it can carry superseded wording and overwrite a rewrite. Build a
  small CSV with the terms' current text (check with `--dry-run`: every row should be SAME) and stamp that.

- `--reviewed` also stamps a term whose text is unchanged but that has never been reviewed, even though the importer prints SAME for the row. Check the result in the database, not from the output.
- On MAMP and on the server every fact page of a country that has not launched is a draft, so `glossary-links.php` counts 0 published pages for each term. A term still qualifies for its own page through related terms; re-run the report once pages are published.
- The local database is under MAMP PRO. If `import-glossary.php` says "Unknown database" or "No such file or directory" on the Mac, start MAMP PRO (plain MAMP's MySQL has no site database).
- NZ batch 3 (21 Dec 2026, 50 terms) and the 50 earlier NZ terms are all stamped reviewed. Employment New Zealand notes changes to leave coming in 2028; the NZ glossary deliberately has no Holidays Act pay-calculation terms (ordinary weekly pay, relevant daily pay) until those settle.
- Government pages carry long cookie and menu text before the content. Use `read-source.php --find=` for the phrase you need, or trim to the text after the breadcrumb, rather than reading the first few thousand characters. For IRAS, MOM and CPF Board pages, fetch with `--chars=80000` and start at the `Share:` or `Jump To Select` marker.
- Canada batch 4 (24 Dec 2026): terms drawn from pages that are themselves lists of definitions (FCAC mortgages, Service Canada EI, CRA T4037) fail the near-copy check badly on a first draft (46 of 50 rows). Restate each idea from scratch, reorder clauses, and avoid the page's stock phrases, rather than trimming the source wording. If `read-source.php` fails on canada.ca with an HTTP/2 error, turn the VPN off.
