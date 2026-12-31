# Finance Fact Library: house style for articles (guides)

Adds to core.md and the country file; where they differ, the country file wins, then this file wins over core.md for
article-only matters (length, structure, links, sources). Written 7 Dec 2026, approved by Richard the same day. Plan:
`docs/articles-plan.md`.

An article is a guide or an explainer that goes further into one topic than a fact page can. It belongs to one country and
is written from that country's own rules. It is never news, never advice, and never a comparison of providers or products.

## When to write one

Only when all of these hold (the full test is in `docs/articles-plan.md`):

- A real query exists, shown by Search Console or by the search results. The article answers that query and names it.
- A fact page cannot answer it without bloating. If improving a fact page would do, improve the page instead.
- An official page supports every claim.
- It links to at least two of the country's fact pages, and those pages list it under "Further reading".

## SEO decides the shape

Length, title and headings follow the searcher's question and what already ranks, not a fixed template.

- **Length:** as long as the question needs and no longer. About 600 to 1,200 words is the usual range. Check the top results first
  (free) and match their depth where it helps the reader. Never pad to reach a count, and never walk through figures one by one.
- **Title (h1):** the question or topic in the words people search, plain and specific. No "ultimate guide", no clickbait, no year
  typed in (use `{tax_year}` if the query carries a year). Leave the country out ("Minimum wage, rest breaks and public
  holiday pay"): the reader can see which section they are in. Keep it where the meaning needs it ("Do US citizens living
  abroad pay US tax?"), where it is part of an official name (Canada Child Benefit), and keep regions (Scotland, England).
- **Meta title:** about 42 characters or fewer before " | Finance Fact Library", as in core.md section 3. Lead with the query,
  and name the country (UK, US, NZ, Canada and so on), unless a region already places it (Scotland, England).
- **Meta description:** 140 to 155 characters, the answer in the first half. No "Learn about" or "Find out".
- **Summary (shown under the title and on "Further reading" cards):** one sentence, 120 to 200 characters, no figures. It is the
  meta description if that is blank.
- **Answer first:** the first paragraph answers the query in two or three sentences. The detail follows.
- **Headings:** `##` headings state the point or ask the question as a reader would ("Is savings interest taxed in an ISA?").
  3 to 7 headings. Never a label ("Overview").
- **One topic per article, one article per query.** Two articles for the same query would compete with each other.

## Facts, figures and dates

- **Facts, not advice.** Say what the rules are and how they work. "You should" is flagged; so is any recommendation or ranking.
- **Every figure that can change is a placeholder:** `{fact:key}`, pointing at a published fact in the same country. If the
  fact doesn't exist, add it by CSV first. Figures fixed in law until a known date may be typed with the date, as in core.md.
- **Worked examples:** the inputs may be placeholders, and illustrative incomes or amounts may be typed only if they're labelled
  as examples and not presented as facts. A result that depends on a changing figure must not be typed. Write it as a condition
  ("if your savings interest is within your allowance, no tax is due") or give the sum in words with placeholders. Show how any
  worked figure is calculated in the same paragraph. (Open point: a generated worked-example block, if examples prove valuable.)
- **Rate pages' rule applies:** no rate quoted for anything checked every 42 days or less, and nothing on whether rates are
  rising or falling.
- **No words that date the text:** currently, this year, now, recently, new, latest, today, at the moment. Use `{tax_year}` for the
  tax year of the figures. The importer refuses the dating words, as for glossary terms.
- **Rules that differ by region** (the four UK nations, Australian states and so on) follow the country file. If the article covers
  only one region, say so in the first paragraph.

## Structure

1. **Answer** (first paragraph, as above).
2. **How it works** in the order a reader meets it.
3. **The parts people get wrong:** exceptions, conditions, what doesn't count. Near the top, under their own headings.
4. **Comparison table** only for a real side-by-side (PIP and Attendance Allowance). Tables are plain text columns, no figures that
   aren't placeholders.
5. **What this guide doesn't cover** (one or two sentences): the regions, cases or schemes left out, and where the fact page is.
6. **Sources** (generated from the article's source list, below).

No generic "What to check" or "Get advice" section: the site's disclaimer covers it.

## Links

- **To our own pages:** link the related fact pages the first time each is mentioned, in the sentence where it helps, with the
  page's own name as the link text. The article's linked pages are the "Further reading" links on those pages, so keep the list
  accurate. Glossary terms auto-link at first mention (core rules in `docs/house-style/glossary.md`); don't link them by hand.
- **To official pages:** the Sources section at the end lists the official pages the article rests on, each with its name and page
  title. In the text, link an official page only where there is something specific to do there (claiming, applying). Never link to
  a commercial site, a comparison site or a news story.

## Sources and checking

- **Read every claim and figure live** from the official page with `scripts/read-source.php`. A search summary is not a source (search
  summaries gave two different Carer's Allowance earnings limits). The source's domain must be on `FACT_SOURCE_ALLOWLIST`; adding one
  is a code change, so ask first.
- **Write it yourself.** Paraphrase from the official page and from your own understanding of how the rules fit together. The
  near-copy check applies, against the source and against other pages on this site, and the result is recorded.
- **Competitor pages are for judging intent, never for copying wording.** Never restate a claim from a competitor that isn't on an
  official page.
- **Review:** Richard reads each article before it goes live. The review date is stamped after he approves it and it is imported on
  the server. An article that quotes figures joins the nightly check queue.

## Format

Same small format as page explanations: `## Heading`, `### Smaller heading`, `- bullet`, `1. numbered`, `**bold**`, `[text](url)`,
a blank line between paragraphs, plus `{fact:key}` and `{tax_year}` placeholders (the same as page text) and a plain table (rows like `| a | b |`, header first, an optional `|---|---|` row after it).
Bold a term at its first explanation only.

## Before saving

1. The query is named and answered in the first paragraph; the title uses the searcher's words.
2. Every changing figure is a placeholder; no typed figure depends on a rate or threshold that changes.
3. None of the dating words. No advice wording. No provider or product recommended.
4. Every claim is on an official page; the Sources list names it.
5. Links to at least two related fact pages; regional limits stated.
6. Lengths: summary 120 to 200 characters, meta title about 42, meta description 140 to 155; body as the query needs, not padded.
