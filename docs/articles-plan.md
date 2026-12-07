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

## Reviewing an article

An imported article has no public page until the drip releases it, and the drip only releases a reviewed one. To read it first, log in to the admin and open `/admin/preview-guide.php?id=<article id>` (noindex, with a banner). The id is in the importer output / `article_templates`. After approval: `import-articles.php --reviewed`, deploy, enqueue the drip once.

## Build order (approved)

1. House style (`docs/house-style/articles.md`): done 7 Dec. 2. Migration 057 and the article page and routes: done 7 Dec 2026 (MAMP only). 3. `import-articles.php`: done 7 Dec 2026 (MAMP only). 4. Further reading block on fact pages and 5. `drip_articles` job and admin section: done 7 Dec 2026 (MAMP only). Not yet: the nightly check queue for articles, and glossary-links for articles. 4. "Further reading" block on fact pages. 5. `drip_articles` job and admin section. 6. Draft article 1 only once 1 to 3 work, so the format is settled before the rest.
