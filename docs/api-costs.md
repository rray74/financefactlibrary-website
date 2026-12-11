# AI costs and the API key setup

Last updated 3 Dec 2026. Figures are from the Claude Console (Cost & spend), in UTC, which lags by up to an hour (latest reading: 3 Dec, data as of 08:56 UTC). Since 2 Dec the site also keeps its own spend log (section 10a), which matched the Console to the cent on 3 Dec. Costs are in US dollars.

This file explains which API key pays for what, how to check each part is wired correctly, and what the AI work has cost so far. It contains no key values: keep those only in `config/database.local.php`.

---

## 1. Why there are three live keys (plus one retired)

Until 5 Nov 2026 everything used one key, `ff-website`, so a page's cost could not be told apart from testing, the daily source checks or the multi-country work. Each purpose now has its own key (ffl-pages, ffl-multicountry, ffl-sources); ff-website is retired. The Console's Cost page can then be filtered by **API key** to read each part's spend on its own.

Credits are shared. A separate key separates the *reporting*, not the balance: one balance pays for all of them.

## 2. The keys

| Key | Ends | Used for | Config constant |
|---|---|---|---|
| **ffl-pages** | `JgAA` | The live site: the editor's Check with AI and the drip (the polish and drafting scripts were retired on 5 Dec 2026) | `ANTHROPIC_API_KEY` (the default) |
| **ffl-multicountry** | `GQAA` | Multi-country work and everything run on the Mac | `ANTHROPIC_API_KEY_MULTICOUNTRY` |
| **ffl-sources** | `jQAA` | `scripts/check-sources.php` and `scripts/check-page-text.php` (daily/weekly source and page checks) | `ANTHROPIC_API_KEY_SOURCES` |
| **ff-website** | `aQAA` | Nothing. Retired: no spend after 5 Nov. | none (disable it in the Console) |

All four sit in the Default workspace with no expiry.

## 3. What each environment's config holds

`config/database.local.php` (never committed; it holds the keys):

| Constant | Server | Mac (local MAMP) |
|---|---|---|
| `ANTHROPIC_API_KEY` | ffl-pages | **ffl-multicountry** |
| `ANTHROPIC_API_KEY_MULTICOUNTRY` | ffl-multicountry | ffl-multicountry |
| `ANTHROPIC_API_KEY_SOURCES` | ffl-sources | ffl-sources |
| `ANTHROPIC_MODEL` | optional; defaults to `claude-sonnet-5-5` (set in `includes/ai-proposer.php`) | same |
| `AI_PRICES` | set (see section 7) | optional |

The Mac's default key is the multi-country key on purpose: anything run locally bills to ffl-multicountry, and cannot touch the page-writing spend by mistake. (Before 12 Nov it was ffl-pages, which put about $0.41 of local testing on that key. See section 6.)

## 4. How a script chooses its key

`anthropicApiKey()` in `includes/ai-proposer.php` decides.

1. If the script defined `AI_KEY_PURPOSE` (for example `'SOURCES'`) **before loading anything**, it uses `ANTHROPIC_API_KEY_SOURCES`.
2. If there is no purpose, or no key set for that purpose, it falls back to `ANTHROPIC_API_KEY`. Nothing breaks if a key is missing; the cost just lands on the default key.

| Script | Purpose line at the top | Bills to |
|---|---|---|
| `check-sources.php`, `check-page-text.php` | `define('AI_KEY_PURPOSE', 'SOURCES');` | ffl-sources |
| Multi-country worker and any AI script written for the Australian build | `define('AI_KEY_PURPOSE', 'MULTICOUNTRY');` | ffl-multicountry (on the server) |
| Editor, everything else | none | ffl-pages (default) |

Every new script that calls the AI should state its purpose in its first lines. On the server, a script without one bills to ffl-pages.

## 5. Checking the wiring

From the app folder (server) or the project folder (Mac). Each prints the last four characters of the key it picked; never paste a full key anywhere.

```
php -r 'require "config/database.php"; require "includes/ai-proposer.php"; echo "default: ", substr(anthropicApiKey(), -4), "\n";'
php -r 'define("AI_KEY_PURPOSE","MULTICOUNTRY"); require "config/database.php"; require "includes/ai-proposer.php"; echo "multicountry: ", substr(anthropicApiKey(), -4), "\n";'
php -r 'define("AI_KEY_PURPOSE","SOURCES"); require "config/database.php"; require "includes/ai-proposer.php"; echo "sources: ", substr(anthropicApiKey(), -4), "\n";'
```

Expected:

| Command | Server | Mac |
|---|---|---|
| default | `JgAA` | `GQAA` |
| multicountry | `GQAA` | `GQAA` |
| sources | `jQAA` | `jQAA` |

All six were confirmed on 12 Nov 2026.

## 6. What has been spent (last 30 days, read 3 Dec 2026, data as of 08:56 UTC)

| Key | Total | Notes |
|---|---|---|
| ff-website | $13.93 | Read on 12 Nov, not re-read since. Everything before 5 Nov: building, testing and the first pages (Pension Tax Relief and VAT cost over $2 each before the loop was cut back) |
| ffl-pages | $3.90 | Live-site page work since 5 Nov, **unchanged since 21 Nov: the last spend was 19 Nov, so Claude Code drafting is costing nothing here**. Of that, **about $0.41 was local testing** (Sonnet 4.6) billed here until the Mac's config was fixed on 12 Nov, so the page-only figure is about $3.49. No Sonnet 4.6 spend since 11 Nov |
| ffl-sources | $7.31 | Daily source and page checks, since 5 Nov. Daily bars read off the chart: about $0.25 (20 Nov), $0.24 (21), $0.47 (22), $0.35 (23), $0.41 (24), $0.30 (25), $0.47 (26), $0.37 (27), $0.63 (28), $0.56 (29), $0.41 (30, final), $0.46 (1 Dec, the first all-pages queue run), then about $0.58 (3 Dec, 5 pages, about $0.12 a page; the 2 Dec bar was not read). The 28 Nov bar read $0.44 on 28 Nov and $0.63 on 30 Nov, so a day's bar is not final until the next day. Each of those days was 5 page checks (see section 8), so **about $0.05 to $0.09 a page, average about $0.07** (the last three days run nearer $0.11 a page) |
| ffl-multicountry | $0.32 | Two days of use, 16 and 18 Nov, then $0.02 on 1 Dec (not from a drafting or check run; source not identified, probably a local test) |
| **All keys** | **about $25.46** | Uses ff-website as read on 12 Nov; ffl-pages and ffl-multicountry are unchanged since 1 Dec |

Balance: **$4.51** on 3 Dec, about 09:00 UTC (the Console's badge, read from the 3 Dec screenshots); **$5.10** on 2 Dec, about 17:30 UTC (badge); $6.38 on 30 Nov, 19:58 UTC (badge). The 3 Dec drop of $0.59 equals the 3 Dec nightly check as logged by the site. The 1 Dec estimate of about $5.90 was too high: the real fall from 30 Nov to 2 Dec evening was $1.28, which includes the 1 Dec and 2 Dec nightly runs. (It was $7.13 on 28 Nov, 16:53 UTC, after a top-up of about $5 by Richard: $2.57 on 27 Nov - $0.44 + $5.00. It was $3.41 on 25 Nov, $3.71 on 24 Nov, $4.94 on 21 Nov, $6.19 on 19 Nov, $3.38 on 12 Nov). The drop from 24 Nov to 25 Nov, $0.30, equals the rise on ffl-sources ($0.30), and the drop from 21 to 24 Nov ($1.23) equals its rise then ($1.22), so the keys account for all of the spend.

## 7. Cost of one page

> **Historical.** This section and section 9 describe the API drafting route, retired on 5 December 2026 (`docs/admin-cleanup-2026-12-05.md`). The figures are kept to show what drafting cost. Pages are now written in Claude Code at no per-page API cost.

A page has two parts. The **background job** (draft, AI check, one rewrite, second check) is reported in its own "AI use:" line at the end of the job note. The **editor work** is one Check with AI, Propose fixes for all findings, and Look for lessons. The editor messages after each Propose fix button also end with an "AI use:" line.

Per-page results (whole page; the job's own estimate is shown for comparison):

| Page | Date | Model | Whole page | Job estimate | Your time |
|---|---|---|---|---|---|
| Pension Tax Relief | 26-27 Oct | 4.6 and 5.5, old loop | over $2.00 | n/a | hours |
| VAT Rates and Thresholds | 27 Oct | 4.6 and 5.5, old loop | about $2.30 | n/a | 45 min |
| Premium Bonds | 28 Oct | 4.6 and 5.5 | about $0.61 | $0.31 | 33 min |
| Lifetime ISA | 28 Oct | 5.5 | about $0.55 | $0.30 | 13 min |
| Corporation Tax | 29 Oct | 5.5 | about $0.29 | $0.17 | 6 min |
| FSCS deposit protection | 29 Oct | 5.5 | about $0.35 | $0.17 | 6 min |
| Buying Your First Home | 29 Oct | 5.5 | about $0.40 | $0.24 | 6 min |
| Tenancy Deposits | 2 Nov | 5.5 | about $0.40 | $0.26 | 6 min |
| Capital Gains Tax | 4 Nov | 5.5 | about $0.45 | $0.26 | 8 min |
| Child Benefit | 5 Nov | 5.5 | **$0.52** (measured on ffl-pages) | $0.24 | 7 min |
| Approved Mileage Rates | 9 Nov | 5.5 | about $0.50 (upper bound) | $0.28 | 6 min |
| Minimum Pension Age | 11 Nov | 5.5 | about $0.41 | $0.23 | 5 min |
| State Pension Amount | 12 Nov | 5.5 | about $0.67 (the day's bar on ffl-pages) | $0.32 | 6 min |
| Cash ISA Allowance | 16 Nov | 5.5 | about $0.32 (the day's bar) | not recorded | not recorded |
| Average Savings Rates | 18 Nov | 5.5 | about $0.32 (the day's bar) | not recorded | not recorded |
| Buy-to-Let Mortgage Rates | 19 Nov | 5.5 | **$0.29 to $0.75**: the job estimate was $0.29, and 19 Nov's whole bar is $0.75, which also holds any other runs that day | $0.29 | 5 min |

**Since the loop was cut back (Premium Bonds onward): average about $0.43 a page, range $0.29 to $0.67** (Buy-to-Let counted at its $0.29 estimate). Pages with long drafts and many findings cost most, because each Propose fix attempt re-reads the source pages.

Prices (per million tokens, from Anthropic's pricing page, 27 Oct 2026), as set in `AI_PRICES`:

| Model | Input | Output |
|---|---|---|
| Claude Sonnet 5.5 (`claude-sonnet-5-5`) | $2.00 | $10.00 |
| Claude Sonnet 4.6 (`claude-sonnet-4-6`) | $3.00 | $15.00 |

## 8. Standing and projected costs

| Item | Cost |
|---|---|
| Daily source and page checks (ffl-sources) | about $0.12 a day before 20 Nov. Since 20 Nov the nightly page check has run 5 pages every night (`cron_runs`: 5, 5, 5, 5, 5, 5 for 20 to 25 Nov), at **about $0.05 to $0.09 a page, average about $0.07**, so $0.25 to $0.47 a night. That explains the rise. (`check-sources.php` costs close to nothing on a normal day: its 24 Nov dry run found 380 figures, 0 missing, 0 AI calls.) **From 25 Nov the check is capped to a fixed sample** (`data/nightly-check-sample.txt`), now 25 pages: 5 nights at about $0.35, **about $1.75 in all**, finishing about 30 Nov, then nothing. **Beware reading `subject_text_checks` for run counts:** it keeps one row per page, so a recheck overwrites the earlier result. On 24 Nov the table seemed to show only 1 to 2 checks on 22 and 23 Nov; `cron_runs` shows 5 each night |
| Nightly drafting (retired 5 Dec 2026) | no longer run; it was about $0.17 to $0.32 a page for the jobs alone |
| A new country at 15 to 20 pages | roughly $7 to $9 of AI cost, plus your time |

## 9. Where the cost goes, and the levers

- **A job is about $0.17 to $0.32.** Each AI check and rewrite re-reads all the source pages. The loop is two checks and one rewrite by default (`AI_POLISH_MAX_CHECKS`, 1 to 5). It was five, which cost far more for little improvement.
- **The editor side is about $0.12 to $0.28** (figure from the old drafting days). Only Check with AI is left in the editor, at a few cents a check; Propose fix was retired on 5 Dec 2026.
- **The coverage pass was dropped.** It added a call and did not reduce the findings; its code was removed on 5 Dec 2026.
- **Model.** Sonnet 5.5 costs a third less per token than 4.6 and is now the default for the checks (`ANTHROPIC_MODEL`; the old `AI_DRAFT_MODEL` setting was removed on 5 Dec 2026).
- **Fewer re-checks.** One Check with AI per page, then stop; ignore style findings unless they are a typed figure, a stated rate or a dating word (see `docs/page-checklist.md`).

## 10. How to read costs in the Console

1. Cost & spend in the sidebar.
2. Filter **API key** to one key (or Group by API key), and set **Range**.
3. Hover a bar for the day's cost by model, or open the table view (icon at the top right of the chart) or the download arrow for a CSV.
4. A page's cost is the change in the **ffl-pages** total before and after it. Note the total before you start, and read it again about an hour after you finish.
5. The API keys list (Settings, API keys) shows each key's spend for the current month.

## 10a. Reading costs without the Console (from 2 Dec 2026)

An individual Console account ("Richard's Individual Org") cannot create an Admin API key, so Anthropic's usage and cost API is not open to us (checked 2 Dec: no `admin-keys` page). Instead the site keeps its own log:

- `callClaude()` saves every successful call (tokens, model, key purpose, script, UTC time) to `ai_usage_log` (migration 043, code in `includes/ai-usage-log.php`). Tokens are stored, not dollars; cost is worked out from `AI_PRICES` when reported.
- **`/admin/costs.php`** (Costs tab) shows spend per UTC day and key for 14 days, yesterday, today so far, and an **estimated balance** = the latest Console reading minus the logged spend since it. Record a reading on that page, or with `php scripts/report-api-costs.php --record-balance=5.10`.
- **`php scripts/report-api-costs.php [--days=14]`** prints the same in the terminal. Free: no AI call.
- Key labels in the log: `default` (the pages key on the server), `sources`, `multicountry`.
- Limits: only calls made by code on that machine are logged (a Mac's calls go to MAMP's database, not the server's); nothing before the migration ran is in the log; Claude Code's own usage is not on these keys; costs are estimates and can drift a few cents from the Console. **Enter a Console balance about weekly and after every top-up** to correct the drift. Console screenshots are no longer needed for daily figures.
- Section 6 above stays as the record of the Console readings. **First comparison (3 Dec 2026):** the log said $0.59 for the day's `sources` calls (11 calls) and the Console's bar for ffl-sources read about $0.58; the Console balance fell from $5.10 (2 Dec, 17:30 UTC) to $4.51, and the log's estimate gave $4.51. A balance reading taken from an old screenshot is dated with `--read-at=` (UTC).

## 11. Open items

- Disable the **ff-website** key (no spend since 5 Nov).
- Add `define('AI_KEY_PURPOSE', 'MULTICOUNTRY');` to the multi-country worker and any AI script written for it, so they bill correctly on the server.
- ffl-sources rise: explained (25 Nov). The nightly page check ran 5 pages a night from 20 Nov at about $0.07 a page. Now capped to the fixed sample; the 26 Nov run (second sample batch) cost $0.47 (about $0.09 a page, dearer than average); **read on 30 Nov: the bar had not fallen back** (about $0.40 to $0.63 a day for 28 to 30 Nov, the last three sample days), so the fall to about $0.12 can only show from 1 Dec, and the plain all-pages run costs about $0.35 to $0.45 a night. Re-read the Console after a few nights of the new queue.
- For Cash ISA, Average Savings Rates and Buy-to-Let, the job estimates were not all recorded. Note each page's "Estimated cost" line when it finishes.
- Optional: a separate Console workspace with a monthly spend limit for the multi-country key.
- **Top up soon (by about 9 Dec).** The balance was $4.51 on 3 Dec (Console badge). The nightly check of 5 pages cost about $0.59 on 3 Dec (about $0.12 a page, dearer than the $0.09 I first assumed), so $4.51 lasts about 7 nights. About 145 pages were in the queue on 3 Dec, which is about $17 at $0.12 a page. Earlier note: at the first run's cost of about $0.09 a page, the 107 pages then queued needed roughly $9.60. The all-pages nightly check (plain `check-page-text.php`, live since 30 Nov evening, about 110 pages queued) costs about $0.35 to $0.45 a night, so $6.38 lasts about two weeks and does not quite cover the 110 pages (about $7.70). Top up before any further AI work (a new country's drafting is Claude Code, so $0).
