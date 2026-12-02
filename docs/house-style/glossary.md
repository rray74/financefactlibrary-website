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

## When a term gets its own page

A term has its own page only when it has all of: a body, an official source, and at least two related published pages or
terms (`related_pages`, `related_terms`). Anything less stays an entry on the A-Z page and has no page of its own, so
thin pages never reach search engines. The importer says which terms qualify.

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
