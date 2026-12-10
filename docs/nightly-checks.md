# Nightly page checks

How the nightly AI check of page text works, what it costs, and the routine for reading and acting on its results. Written 30 Nov 2026 from the first full run (the 30 Claude Code pages, 25 to 30 Nov). Read this before touching the check, its cron line or its results.

Related: `/admin/checks.php` (the queue, the nightly number, the findings waiting and, from 10 Dec 2026, every page checked in the last 14 days with its state, whoever ran the check), `docs/page-checklist.md` (the per-page routine and the two rules for acting on findings), `docs/claude-code-drafting-test.md` ("Nightly check on the Claude Code pages" and "Assessment of the capped test": the evidence), `docs/reference-sources-evaluation.md` (baseline and totals), `docs/api-costs.md` (spend and balance), `docs/content-creation-process.md` (end to end page process).

## 1. What the check is and is not

- `scripts/check-page-text.php` re-reads the saved text of a written page against its sources and raises findings. It is `aiTextCheck()` from `includes/text-checks.php`, the same as the editor's "Check with AI" button. It changes nothing on any page.
- It is a **wording and completeness check, not a figure check.** In the first 154 findings on 30 pages not one was a wrong figure: the cards and placeholders were right every time. It finds overstatements, dropped qualifiers, missing conditions and structure problems (see section 6).
- The free checks come first and do not use the API: `scripts/triage-page-text.php` (program checks plus the near-copy check). The AI check is the paid one.
- The result for a page lives in `subject_text_checks`, with `subject_id` as the primary key. **One row per page, so a recheck overwrites the earlier result.** Never count runs from that table. Count them from `cron_runs`.

## 2. Setup

| Item | Value |
|---|---|
| Cron (hPanel) | 05:30 daily: `/usr/bin/php /home/u888389356/domains/financefactlibrary.com/app/scripts/check-page-text.php` (plain, no `--pages-file`, since 30 Nov 2026: every written page in a switched-on country is in the queue; the old `--pages-file=data/nightly-check-sample.txt` cap is retired, see section 8) |
| Pages per run | **The nightly number, set on `/admin/checks.php`** (0 to 20; 0 pauses the check). Falls back to `PAGE_TEXT_CHECKS_PER_RUN` in `config/database.local.php` if defined, else 5. `--limit=N` overrides it for one run. Stored in `app_settings` (migration 041) |
| Queue page | `/admin/checks.php` (the **Checks** tab): the queue in the order the run will take it, drafts included, the findings waiting for Claude Code, recently handled pages, the last runs. Built from `includes/check-queue.php`, the same code the script uses |
| AI key | `ffl-sources` (`define('AI_KEY_PURPOSE', 'SOURCES')`) |
| Model | `claude-sonnet-5-5` |
| Cost | about $0.13 a page (the site's own spend log, 8 to 10 Dec 2026: $0.65 to $0.77 a night for 5 pages; the 25 Singapore pages checked by hand on 9 Dec cost $3.56). The first Console figure was $0.07 (25 to 30 Nov, 30 pages with fewer reference sources) and understated it. `NIGHTLY_CHECK_COST_PER_PAGE` in `includes/check-queue.php` drives the estimates on `/admin/checks.php` |
| Skips | pages in a country that is not switched on (`jurisdictions.is_active = 0`), unless `--include-hidden` |

**A page is due** when it has never been checked, its saved text has changed since the last check (`textCheckHash`), one of its source pages has changed (`sources.content_hash`, recorded by the 07:30 `check-sources.php`), or its last check is 90 days old (`PAGE_TEXT_CHECK_MAX_AGE_DAYS`). Otherwise it is left alone, which keeps the cost down.

**Fixing a page changes its text hash, which used to put it straight back in the queue** (the re-queue loop). Since 1 Dec 2026 (migration 041) Claude Code records a page as **handled** with `scripts/mark-check-handled.php` once it has applied a check's findings and the fixed text is imported on the server. That stores the fingerprint of the text at that moment, and the page is treated as current. It is rechecked only if someone else edits the text, a source page changes, or its last check is 90 days old.

**The queue order** (each group before the next): (0) a source has changed; (1) text edited since its check; (2) a **draft among its country's next 3 to be published**, in publishing order (the cheapest time to fix a page is before it is public); (3) published pages never checked, most-searched first; (4) the other drafts, in each country's publishing order; (5) the 90 day rechecks. A draft's place is its position among that country's written drafts by subject id, which is the order `includes/job-handlers/drip.php` publishes them in. Drafts in a country that is **not switched on** are skipped, because their text is still being built.

**Options** (run from the project root):

```
php scripts/check-page-text.php --dry-run                          list what it would check, call nothing
php scripts/check-page-text.php                                    check up to 5 due pages
php scripts/check-page-text.php --limit=2                          cap this run (overrides the nightly number)
php scripts/check-page-text.php --pages=slug1,slug2                only these pages, in this order
php scripts/check-page-text.php --pages-file=data/nightly-check-sample.txt   the same, slugs one per line
php scripts/check-page-text.php --include-hidden                   also countries not switched on
```

With `--pages` or `--pages-file` the script looks only at the listed pages, in the listed order, and once every listed page has a current result it does nothing and costs nothing. Slugs that match no written page are reported. Lines starting `#` and blank lines in a pages file are skipped.

## 3. The nightly routine (one batch)

The cron runs at 05:30 UTC. Do this after it has run, the same day. **Do not run the AI check by hand to speed it up: it costs money. Ask first.**

1. **Pull first.** `git pull` and `git log`: other chats commit in parallel.
2. **Read the results (read-only).** Query `subject_text_checks` for the new rows over SSH. The SSH command Claude Code is allowed is exactly `ssh -p 65002 -o BatchMode=yes -o ConnectTimeout=10 u888389356@31.170.164.28 '<command>'`. Pipe a small PHP script into `php -d display_errors=1` (without `display_errors` a bad query prints nothing):

   ```php
   <?php
   chdir(getenv('HOME').'/domains/financefactlibrary.com/app');
   require 'includes/functions.php';
   $pdo = getDbConnection();
   foreach ($pdo->query("SELECT s.slug,c.checked_at,c.findings FROM subject_text_checks c
        JOIN subjects s ON s.id=c.subject_id WHERE c.checked_at >= 'YYYY-MM-DD' ORDER BY c.checked_at") as $r) {
     $f = json_decode($r['findings'], true) ?: [];
     echo "\n=== {$r['slug']} {$r['checked_at']} findings=".count($f)."\n";
     foreach ($f as $i=>$x) echo ($i+1).". [{$x['field']}|{$x['kind']}] \"{$x['quote']}\"\n   ".$x['problem']."\n";
   }
   ```

   Run the same script from the Mac with `ssh ... 'php -d display_errors=1' < file.php`. Findings are `{field, kind, quote, problem}`; kinds include `contradicts_source`, `likely_wrong`, `missing_exception`, `missing_region`, `heading_mismatch`, `duplicated`, `unneeded_section`, `house_style`.
3. **Check the result is current.** A stored result only counts if it is for the live text (`textCheckHash`). Compare the repo CSV with a server export if there is any doubt (`export-page-text.php --country=GB --slug=...`).
4. **Triage first impressions, then verify each finding against its source.** Use `php scripts/read-source.php --url=<official page> --find="words" --around=300`. Read the source page itself, never a search summary. Fix only what the source supports (section 5).
5. **Fix each page in its own commit.** (Look at `/admin/checks.php` first: "Findings waiting for Claude Code" lists the pages with open findings and the finding text.)
   - Take the latest `data/imports/page-text-GB-<slug>-<date>.csv`, apply the edits, and save as a new dated CSV (same columns, new `exported_at`). Never edit the old CSV.
   - Import on **MAMP first**: `/Applications/MAMP/bin/php/php8.2.0/bin/php scripts/import-page-text.php <csv> --dry-run`, then `--overwrite` (the importer skips a page whose text differs, by design).
   - Run `php scripts/triage-page-text.php --page=<slug> --details`. It must show no near-copy ("follows the wording of ... closely"), no hedge or dating word ("new", "mostly", "currently"), no rate in a rate page, and no meta-description length finding. Reword and re-import until clear. A "typed figure (unknown)" note for a figure fixed in law (for example 18, 16, 30 days) is fine.
   - Commit one page per commit with a plain message and **no `Co-Authored-By` line** (Richard's rule).
6. **After the push, and after the CSV is imported on the server, record each page as handled** on the server: `php scripts/mark-check-handled.php --dry-run --page=slug[,slug]`, then without `--dry-run`, with `--outcome=fixed` (the default) or `--outcome=no_change` (findings read, nothing changed) and `--note="what was fixed, what was dismissed"`. Do this after the import so the fingerprint is of the final text. Without it the fixed page is rechecked. (Only while a fixed `--pages-file` sample is still in use, also remove the checked pages from `data/nightly-check-sample.txt`.)
7. **Record the batch** in `docs/claude-code-drafting-test.md` (a table row, and a "what the findings were" list) and the running totals in `docs/reference-sources-evaluation.md`. Add any new key date to `docs/TODO.md` (for example wording that will need rewording from April 2027).
8. **Show Richard** the findings table, what was fixed and what was dismissed, and a table of files (full path, new or replacement). **Ask before pushing.** Then push, wait until the server's `git rev-parse --short HEAD` matches, run each import on the server as `--dry-run` then `--overwrite`, run the triage there, and check each live page returns 200 and carries a marker phrase from the fix (take the URL from `https://financefactlibrary.com/sitemap.xml`, never guess it). Do not stamp a page reviewed unless Richard approves its text (`mark-pages-reviewed-after-approval`: dry run first, only for pages whose dry run says "was: never").

Run commands one at a time and say which terminal (Mac or server). Do not combine commit, push and SSH in one command.

## 4. Rules for acting on findings

These are rules 1 and 2 from `docs/page-checklist.md` ("When the nightly check finds something"), which are also the last step of the editor's checklist.

1. **Act only on findings that mean the page may be wrong**: `contradicts_source`, `likely_wrong`, `missing_exception`, and the structural ones that make a statement untrue (`heading_mismatch`). Verify against the source first. Ignore pure style findings unless they are a typed figure, a stated rate, a dating word or an unspelled first use of an abbreviation (HMRC, ISA).
2. **One fix round per page.** After fixing a page, do not chase the next result for it unless it is again a real finding the source supports. A recheck that raises only style points, or points already judged wrong, is the stop signal. Note any finding judged wrong in the commit message or the evaluation doc so nobody redoes it.

**How findings show on the dashboard (changed 10 Dec 2026).** "Needs reviewing" separates two flags (`includes/review-flags.php`). **AI check found problems** is for `contradicts_source`, `likely_wrong` and other findings that mean the text may be wrong. **AI check has notes**, ranked below "Figure changed", is for pages whose only non-style findings are `missing_exception` or `heading_mismatch` (`TEXT_CHECK_NOTE_KINDS` in `includes/text-checks.php`): the text is not wrong, it leaves out a condition or a heading overstates. A page with both shows only "found problems". Notes cannot be dismissed, so a review clears them: saving the page in the editor, or `mark-page-reviewed.php`, after the check takes the notes as read, and a newer check that finds notes again flags the page again. "Found problems" is not cleared by a review, only by a fix and a new check. Rule 1 above is unchanged: the notes still deserve reading, they just no longer put a page at the top. Why: after the Singapore second wave was fixed on 9 Dec, its leftover omission notes put 16 pages at the top as if they were wrong.

## 5. Fix or dismiss: how it has gone in practice

**Fix** when the source supports it and it changes what a reader would do or believe: an overstated heading or meta description, a "usually" or "up to" turned into a flat statement, a condition or exception the source states (limits, deadlines, who is excluded), a count or label the source does not give, a sentence under the wrong heading.

**Dismiss** when it asks for detail the page deliberately leaves out: niche exceptions (reduced allowances for certain jobs, a share fishermen's rate), a dated edge case (coronavirus furlough pay), a dispute or complaints route, a sentence that the heading needs, "unneeded section" findings that only restate the cards, and anything that needs a typed figure that changes or the history of a figure. About a quarter of findings were dismissed.

**Cautions**
- **Rate pages** (any card checked every 42 days or less: Base Rate, NS&I, Average Savings Rates, Buy-to-Let, Standard Variable Rate): no rate in any field, no rate placeholder, nothing about rising or falling, no minimum or maximum deposit stated as a rule, titles name the subject. A finding that would break these is skipped or worded around.
- **Close copies.** The first wording of a fix often follows the source too closely (60% or more of words in order). Restructure the sentence in your own words and order; word swaps do not clear it.
- **Meta descriptions.** The page holds 200 characters as typed (placeholders count as typed, for example `{fact:key}` is 31 characters), but the house target of 140 to 155 counts them filled. Two placeholders make this tight: you need 199 or fewer typed and 140 or more filled. Exactly 200 typed triggers a deliberate "may have been cut off" warning.
- **Placeholders.** Use `{fact:key}` for any figure that is a card; a typed number equal to a card is flagged. Check the placeholder reads right in the sentence ("a 8%").
- **Source domains.** A reference source must be on `FACT_SOURCE_ALLOWLIST`, and a site that refuses the fetcher cannot be a source.

## 6. What the check finds (five patterns)

From 154 findings on 30 pages, nearly everything falls into five patterns that a claim-by-claim read of the figures does not catch. Check for them when drafting a page, so it arrives with fewer findings:

1. **A heading or meta description that says more than the text under it or the source.** A heading must be true of everything under it (examples: "whatever their hours", "the deadline does not change", "tax-free up to a limit", a meta that says "9%" with no Postgraduate rate).
2. **A dropped qualifier.** Keep "usually", "up to", "may" and "most" as the source writes them. Do not turn them into flat statements ("not taxed at all", "most other benefits", "a flat rate").
3. **A condition or exception the source states and the text omits** (the carry-forward condition, the £6,000 savings limit, the lay-off claim steps, the 0% employer National Insurance bands).
4. **A count or characterisation the source never gives** ("three conditions", "two older groups", "four bands", "most borrowers"). Describe the thing without counting it.
5. **A sentence under the wrong heading, or a repeat.** One idea per section.

## 7. Evidence so far (25 to 30 Nov 2026)

| Batch | Findings | Led to a text change | Wrong figures |
|---|---|---|---|
| 25 Nov (5 pages) | 24 | about 12 | 0 |
| 26 Nov (5) | 26 | about 13 | 0 |
| 27 Nov (5) | 24 | 16 | 0 |
| 28 Nov (5) | 28 | 24 | 0 |
| 29 Nov (5) | 26 | 23 | 0 |
| 30 Nov (5) | 26 | 24 | 0 |
| **Total (30 pages)** | **154 (5.1 a page)** | **about 112 (73%)** | **0** |

**First all-pages queue run, 1 Dec 2026 (5 pages, all `source_changed`):** 18 findings, 0 wrong figures. Scottish LBTT 4 (2 real, 1 style, 1 near copy), Junior ISA 5 (4 real, 1 style), NS&I Savings Rates 5 (4 real, 1 style), Scottish Income Tax Rates 4 (all style, no change), Bank Rate 0. 10 real findings led to a text change on 3 pages (`36ea641`, `6dc572c`, `901fb7b`); each was read against its source page and recorded handled (Scottish Income Tax as `no_change`). Two things found on the way: a source page with a random CAPTCHA sum re-queued LBTT every night (fixed, `bad0456`), and the Standard Variable Rate flag was a real, stable change to the Bank of England Bank Rate page.

The older API-drafted baseline was 105 findings on 32 pages (3.3 a page, about 8 real; 36 house style, 24 missing exception, 12 contradicts source). The Claude Code pages were checked with their reference sources read, which lets the check raise exact conditions it could not have seen from the card sources alone. Cost was about $0.07 a page ($2.10 for the 30) and a fix pass took 5 to 10 minutes a page. The re-queue loop did not run away because each page got one fix round; a second check of a fixed page has not been tested.

## 8. Current state and decisions

- **State (30 Nov 2026, evening):** live. The queue page, the adjustable nightly number (default 5) and the handled step are deployed (`941126c`, migration 041 applied). Richard changed the 05:30 cron to plain `check-page-text.php`, so every written page in a switched-on country is in the queue (136 before, 110 after the 30 sample pages were recorded as handled on the server; 29 as `fixed`, Statutory Sick Pay as `no_change`). The first run is due at 05:30 on 1 Dec (not yet run when this was written). The queue was noted as lining up 5 pages, all `source_changed` (Scottish LBTT, Junior ISA, NS&I Savings Rates, Scottish Income Tax, Bank Rate); confirm after the run. If so, some source changes may be noise, see `docs/TODO.md`.
- **Fixed 1 Dec 2026: a source page that changes on every visit.** The first run's Scottish LBTT went straight back into the queue as `source_changed`: the Revenue Scotland residential property page has a random maths CAPTCHA ("Math question (12 + 3 =)"), so its fingerprint differed on every fetch. `sourceFingerprint()` in `includes/source-pages.php` now takes such a sum out before hashing, and both the text check and `check-sources.php` use it. Pages without one hash as before. If a page keeps coming back as `source_changed` right after a check, fetch it twice with `fetchPageText()` and compare the texts: volatile text (a CAPTCHA, a date, a token) is the likely cause.
- **Decided by Richard (26 Nov):** all pages are eligible for the nightly check.
- **Done by Richard (30 Nov):** dropped `--pages-file` from the hPanel cron line so every written page in a switched-on country gets one pass (about 136 pages including drafts at the nightly number, about $9.50 at $0.07 a page; 27 nights at 5 a night), then it only rechecks a page when its text or a source changes, or after 90 days (about $2 to $3 a month at that rate). **Top up the API balance first** (Richard tops up when the Console emails a low-balance notice; the balance was $7.13 on 28 Nov). The cron change is made by Richard in hPanel (delete the old row and add the new one); confirm there is exactly one `check-page-text` row afterwards. The US pages (launched 27 Nov) join only after the UK sample has finished, which it now has.
- **Done (30 Nov 2026):** the five patterns in section 6 are in the drafting checklist for Claude Code pages (`docs/content-creation-process.md`, Step 4, and the writer's read in Step 7) and in `docs/page-checklist.md` (step 4b). Whether new pages now arrive with fewer findings is for the next pages' nightly results to show.
- **Optional code change (ask first):** stop a page being re-queued after a fix made in response to a check, in `check-page-text.php`.
- **Per country:** `COUNTRY_TEXT_RULES` in `includes/text-checks.php` holds program-checked style rules for AU, NZ and CA (CA added 30 Nov 2026). The US has none yet.

## 9. Cost and balance

- Per page about $0.13 (was $0.07 until 10 Dec 2026); a normal night of 5 pages is $0.65 to $0.77. The Console's `ffl-sources` daily bar should return to about $0.12 once only `check-sources.php` is running.
- Update `docs/api-costs.md` from Richard's Console screenshots (the three keys: `ffl-sources`, `ffl-pages`, `ffl-multicountry`). The balance badge can lag the cost bars by a day: reconcile by subtracting the new `ffl-sources` spend.
- No bulk AI jobs without asking. Every new AI script must set its key purpose in its first lines.

## 10. Troubleshooting

- **A query over SSH prints nothing:** add `-d display_errors=1`; the `facts` table has no `source_url` column (sources are joined by `source_id`) and uses `primary_subject_id`.
- **Importer says SKIPPED:** the page already has different text on that machine. Look at the dry run, then use `--overwrite` if the file is the text to keep.
- **Meta import error "over the 200":** the limit counts placeholders as typed. Shorten it.
- **Triage shows "Reviewed: no" on MAMP:** harmless on MAMP; it is the server's stamp that matters.
- **Deploy stalls:** the Hostinger auto-deploy once stalled and was pulled by hand on the server. Check `git rev-parse --short HEAD` on the server matches before importing.
- **Scratch files:** the session scratchpad can be cleared between days. Keep the query script and the CSV edit helper in a place you can recreate them from this document.

## 11. Articles (guides) in the nightly check (added 8 Dec 2026)

Published articles that a person has reviewed are checked by the same 05:30 run, so an article that quotes live figures is re-read against its sources like a fact page. No cron change: `check-page-text.php` takes them.

- **What it checks.** Title, summary, body, meta title and meta description, with placeholders filled in, against the article's source list and the sources of the facts it uses. The same kinds of finding as pages (section 6 still applies: overstated headings, dropped qualifiers, omitted conditions, counts the source never gives, repeats). It is a wording and completeness check, not a figure check: every figure in an article is a `{fact:key}`. It also checks that a limit stated at the top (one country, England only) is not contradicted later. The article house style (`docs/house-style/articles.md`) is added to the instructions.
- **Code.** `includes/article-checks.php` (`aiArticleCheck()`, `getArticleCheckQueue()`, `markArticleCheckHandled()`), migration 058 (`article_text_checks`, `article_check_handled`, mirrors of `subject_text_checks` and `subject_check_handled`). Same AI key (`ffl-sources`, `AI_KEY_PURPOSE` set in the script).
- **Which articles.** Published, `reviewed_at` set, country switched on. An article waiting for the articles drip is checked before one already live (the cheapest time to fix one is before it is public).
- **Order and number.** Articles are taken before pages, up to the **articles a night** setting (default **1**, set on `/admin/checks.php`, `app_settings` key `nightly_article_checks_per_run`, 0 to 10; Richard chose 1 a night on 8 Dec 2026 and can raise it later), and count within the nightly number for pages. Within articles: a changed source, an edit, never checked, then the 90 day recheck. There are few of them, so they clear in the first nights. Options: `--no-articles`, `--articles-only`. A fixed sample (`--pages`, `--pages-file`) leaves articles out.
- **Near-copies.** Reported only from 70% of words (pages: 60%). A person accepted articles with a few matches in the 60s where a sentence has to state a rule in much the same words, so reporting them nightly would repeat what was accepted.
- **Reading and fixing.** `/admin/checks.php` has an "Articles (guides)" section (queue, findings waiting, handled). Verify each finding against its source as in section 3. Fix an article by editing its CSV (`data/imports/articles-<country>-<slug>-<date>.csv`, never the old one), `import-articles.php` on MAMP then the server (it updates the row, keeps `released_at`, and a changed text needs `--reviewed` again only if a person must re-approve it: Richard approves each change), then record it handled on the server: `php scripts/mark-check-handled.php --dry-run --article=<slug> [--country=GB]`, then without `--dry-run`, with `--outcome=fixed|no_change` and `--note=`.
- **Cost.** About the page rate ($0.13 each, one-off per article, then only on a change or every 90 days). Never run the paid check by hand without asking.
- **Not done.** No "Needs reviewing" dashboard flag for article findings; glossary-links for articles.
