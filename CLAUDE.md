# Finance Fact Library (financefactlibrary.com)

A PHP + MySQL (MariaDB) site of country-by-country finance reference pages:
Category → Subcategory → Subject (page) → figure cards (facts with sources),
plus a human-reviewed explanation per page, drafted in Claude Code. Tailwind CSS + DaisyUI.
Each country is built as hidden drafts and launched when ready; its state and plan are in `docs/content-maps/` and
`docs/TODO.md`. One job, `drip_global`, publishes drafts from every country at the pace set on `/admin/drip.php`,
in the order set by `docs/drip-rules.md`.

## Stack, hosting, deploy
- Hostinger (site, database, admin app, cron). Local dev on MAMP at
  http://finance-fact-library:8888/.
- Deploy: VS Code → push to GitHub (`rray74/financefactlibrary-website`) →
  Hostinger auto-deploys over SSH on every push. Server app folder:
  `~/domains/financefactlibrary.com/app`.
- Never commit `config/database.local.php` or other credential files.

## Repo map
| Path | Purpose |
|---|---|
| `public/` | Web root: pages, `admin/` editor, `assets/` |
| `includes/` | Shared PHP: the AI source and text checks (`ai-proposer.php`, `text-checks.php`), review flags, jobs (`jobs.php`, `job-handlers/`), placeholders, source fetching |
| `scripts/` | CLI scripts (each file's header comment says what it does and how to run it): imports (`import-facts.php`, `import-page-text.php`, `import-reference-sources.php`, `import-articles.php`, `import-glossary.php`, `import-listing-descriptions.php`), exports (`export-page-text.php`, `export-listing-descriptions.php`), reading and checks (`read-source.php`, `triage-page-text.php`, `check-page-text.php`, `check-sources.php`, `check-source-access.php`, `check-site.php` with `--base=https://financefactlibrary.com` for live, `glossary-candidates.php`, `glossary-links.php`, `audit-glossary-copies.php` (scores every glossary term against its source page, free; `import-glossary.php` also blocks near-copies), review and fixes (`mark-page-reviewed.php`, `mark-check-handled.php`, `delete-fact-history.php`, `prune-fact-checks.php` (deletes `unchanged` source-check rows older than 60 days, never a figure's latest rows; dry run first, by hand every few months), `debug-sql.php` to print the SQL that failed), `keep-state-on-retitle.php` (bulk title changes only: keeps nightly check state and review dates; see its header), cron and jobs (`run-jobs.php`, `send-alerts.php`, `fetch-boe-rates.php`, `check-bank-rate.php`, `fetch-search-console.php`), and `report-api-costs.php` (AI spend from our own log, free; `--record-balance=` stores a Console reading), `migrate.php`, `make-admin-password.php` (makes the admin login lines for `database.local.php`) |
| `sql/migrations/` | Schema changes only. Next free number: **060** (check the folder before using) |
| `data/imports/` | Content CSVs (figures, page text) |
| `config/` | `database.php` plus `database.local.php` (secrets: never read or committed) |
| `docs/` | Handover, costs, house style, content maps |

## How content gets in
- Facts: CSV in `data/imports/` → `php scripts/import-facts.php <file>`. Imported and confirmed CSVs go to `data/imports/archive/` (see its README).
  Reference sources (official pages a page's text rests on that no card cites):
  `import-reference-sources.php`; the AI check reads them with the card sources.
  Page text: `import-page-text.php` / `export-page-text.php`. Schema: migrations only.
- Always test on MAMP first, then run on the server over SSH. No phpMyAdmin edits.
  If the tooling can't do something, build the workaround.
- Read every figure live with `scripts/read-source.php` before it goes in a CSV, from the official page itself,
  never a search summary (one gave the wrong HELP threshold). The source's domain must be on
  `FACT_SOURCE_ALLOWLIST` (`includes/fact-writer.php`); adding one is a code change, so ask first.
- Page workflow (default, from 22 Nov 2026): Claude Code drafts the page (reads the sources live,
  writes the page-text CSV, imports on MAMP, runs triage and the near-copy check, reads every claim
  against its source) → human review → one commit per page → deploy and import on the server.
  The editor's old API drafting route (draft, polish, Propose fix, Lessons) was retired on 5 Dec 2026 (see
  `docs/admin-cleanup-2026-12-05.md`); the editor keeps Check with AI, and git history keeps the rest.
  End to end: `docs/content-creation-process.md`; evidence: `docs/claude-code-drafting-test.md`.
  `scripts/mark-page-reviewed.php` records a person's review of imported text (dry run first).
- Keeping UK pages right: when a figure changes, update the CSV and re-import it, then re-check any page text that
  depends on it with `scripts/triage-page-text.php --page=<slug>`. Dated wording is listed in `docs/TODO.md`
  (key dates). Rate pages: no rate in any field, no rate placeholder, nothing about rising or falling.
  Per-page routine in `docs/page-checklist.md`. Start with the free triage
  (`php scripts/triage-page-text.php`) to rank pages by program findings;
  `--page=<slug>` also runs the near-copy check, `--close-copies` does it for every page.

## Cron and manual routines
- hPanel cron: `fetch-search-console` 06:00, `check-page-text` 05:30, `check-sources` 07:30, `send-alerts` 08:00,
  `fetch-boe-rates` 07:00, `check-bank-rate` 13:00, 15:00 and 17:00 (acts only on MPC decision days; emails a draft CSV),
  `run-jobs.php` every 5 minutes (the global drip). Keep exactly one cron line for `run-jobs.php` under
  `domains/financefactlibrary.com`. The same hPanel list also holds a `run-jobs.php` under `domains/pearldesign.co.uk`:
  that is the separate Pearl Design project (its own repo, copied from this worker), not a duplicate. Leave it alone.
  `check-page-text` is a plain call with no `--pages-file`, so every written page in a switched-on country (hidden drafts
  included) and every reviewed article is in the nightly queue; see `docs/nightly-checks.md` and `/admin/checks.php`.
- Bank of England base rate: after each MPC decision, update the Bank Rate CSV
  (use `data/imports/mortgages-boe-2026-11.csv` as the template) and run
  `import-facts.php`. The weekly job doesn't update it. The importer refuses a
  future `effective_from`, so run it on or after the announcement day.
  Next decision: 17 Dec 2026.

## AI keys (they cost money; no bulk AI jobs without asking)
Scripts choose a key with `define('AI_KEY_PURPOSE', ...)` before loading anything.
- `ffl-pages` (default on the server): the editor's Check with AI and the drip.
- `ffl-multicountry` (`'MULTICOUNTRY'`; default on the Mac): multi-country work and local testing.
- `ffl-sources` (`'SOURCES'`): `check-sources.php`, `check-page-text.php`.
Every new AI script must set its purpose in its first lines. Model: `claude-sonnet-5-5`.
The old `ff-website` key is retired.

## Rules
- Secrets: never read, open, print or edit `config/database.local.php` or any
  credentials/.env-style file. Deny rules in `.claude/settings.json` block them; don't
  work around them. Ask if a value is needed.
- Facts: verify every figure against sources before handing it over. Don't ask
  Richard to re-check them.
- Content and database changes go through the tooling (CSV + `import-facts.php`,
  tested on MAMP first, then run on the server over SSH). Never suggest manual
  phpMyAdmin edits.
- Migrations: use the next free number in `sql/migrations`.
- Code changes: add explanatory comments where code changes.
- Design: any change to how the site looks (classes, theme, components, fonts, layout) also updates `docs/design-style.md` in
  the same commit, so the guide is never behind the code. If they disagree, the code wins and the guide is fixed. The site
  is daisyUI (light and dark themes, fully responsive; restyle done 25 to 27 Nov 2026, `docs/archive/restyle-plan.md`). Use daisyUI
  components and theme tokens only, never hex colours. After changing a class in a template or `src/input.css`, run
  `npm run build:css` (Node is under nvm: `~/.nvm/versions/node/v24.18.0/bin`) and commit `public/assets/css/tailwind.css`.
  Check the page at 320 to 1440px in both themes (`docs/design-style.md`, "Checks").
- After any change, show each file's full path from the project root, say whether
  it is new or a replacement, in a table.
- Cost awareness: use the right `AI_KEY_PURPOSE`; run free checks (close-copy
  scoring, length checks) before paying for an AI pass.
- Commit messages are plain: no `Co-Authored-By` line (Richard's instruction, 21 Nov 2026).
- After Richard approves a page's text and it is deployed and imported on the server, stamp it reviewed with
  `php scripts/mark-page-reviewed.php` on the server, without asking again. Always do the dry run first, and never
  stamp a page he has not approved. What the dry run says decides the rest:
  - "was: never": stamp without asking.
  - "was: <a date>" and his approval message already asks for the stamp ("read and approved, pls stamp"): stamp
    straight away and show the date it replaced. Do not ask again (Richard, 26 Dec 2026).
  - "was: <a date>" and he only said "read and approved": show the date and ask before overwriting.
- Ask before anything hard to reverse: deploys, git pushes, server-side scripts,
  or live database changes. Exception (Richard, 24 Dec 2026): a commit that changes only files under `docs/`
  is pushed straight after committing, without asking. Then poll the server until it shows the commit and
  check the deploy run. If the deploy fails with the SSH timeout, still ask before re-running it.
- Give terminal commands one at a time and say which terminal (Mac or server).

## Docs (read on demand)
- `docs/TODO.md`: running to-do list and key dates. `docs/TODO-done.md`: record of completed work.
- `docs/archive/handover-2026-11-21-australia-launch.md`: Australia state, pipeline, gotchas.
- `docs/content-maps/au-content-map.md`: Australia plan, to-do, build log.
- `docs/drip-rules.md`: the global drip (order rules, pages a day, admin page, cutover).
- `docs/archive/drafting-loop-progress.md`: history of the retired API drafting loop (not current).
- `docs/admin-cleanup-2026-12-05.md`: what the admin cleanup removed (AI drafting, Lessons), what replaced it, and what is left.
- `docs/api-costs.md`: key setup, wiring checks, spend.
- `docs/content-creation-process.md`: end-to-end process for creating content (start here).
- `docs/claude-code-drafting-test.md`: the test that made Claude Code drafting the default.
- `docs/page-checklist.md`: per-page finishing routine.
- `docs/new-country-checklist.md`: everything a new country needs, including its details for the home, legal and About pages.
- `docs/nightly-checks.md`: how the nightly AI check works and the routine for reading, fixing and recording its results (start here for any nightly check work).
- `docs/house-style/core.md`, the country file (`uk.md`, `au.md` and so on) and `lessons.md` (25 numbered lessons from past edits, numbered up to L38; do not renumber): writing rules. Claude Code and the AI check read all three. `docs/house-style/glossary.md`: glossary terms and the `drip_glossary` job (import with `import-glossary.php`, keep related pages current with `glossary-links.php`).
- `docs/articles-plan.md` and `docs/house-style/articles.md`: articles (guides and explainers), the pages `/xx/guides/` and the `drip_articles` job. Import with `scripts/import-articles.php` (CSV `data/imports/articles-*.csv`, dry run first, `--near-copy` reads the sources, `--reviewed` after approval).
- `docs/ai-visibility-2026-12-11.md`: Hostinger AI visibility work (llms.txt, Content-Signal, Markdown for agents, WebMCP tool), what was left on purpose and why.
- `docs/design-style.md`: visual design guide (theme, type, components). `docs/archive/restyle-plan.md`: step-by-step restyle plan.
