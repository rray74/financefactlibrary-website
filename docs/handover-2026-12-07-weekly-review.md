# Handover: weekly to-do review, week of 7 December 2026

Paste the prompt below into a new Claude Code chat. State was checked live on 7 Dec 2026: server and `origin/main` both at `9ff11dd`; "Needs a look" 8 (IE 5, US 1, ZA 2 source errors), Waiting 40, held proposals not re-checked (0 on 7 Dec 07:43 per TODO).

---

Please run my weekly to-do list review for Finance Fact Library (financefactlibrary.com). Read `CLAUDE.md` first, then `docs/TODO.md` (section 4, "Weekly review, 7 Dec 2026", is the current state; section 5 has the key dates), then the memory index. Tell me what you found before changing anything. Outward actions need my "y" each time: pushes, server imports, live database changes.

## 1. Start with these checks
- **Nightly check.** Read the latest findings against their official sources. Fix only the real ones (contradicts_source, likely_wrong, missing_exception, heading mismatches); ignore style findings (house_style, unneeded_section, duplicated); one fix round per page. One new dated CSV per page, import on MAMP, triage, one commit per page. After my "y": push, wait for the server HEAD to match, server dry run, real import, triage, `mark-check-handled.php --outcome=fixed` (or `no_change` for style-only), then a live HTTP check (200, new wording present, no `{fact:`). The 7 Dec batch (Age Pension, Cash ISA, Mileage Rates, CGT Rates) was fixed and committed; confirm it was imported and marked handled on the server.
- **Source check and "Needs a look".** At 7 Dec it was 8: IE (5), US (1), ZA source errors (2). Confirm `data/imports/source-match-text-words-2026-12-07.csv` (the "text to look for" fixes for words and decimal commas) was imported on the server, then see what is left. Check held proposals (expect 0) and that the Bank of Canada five sit in the Waiting box (Waiting was 40).
- **Spend and balance.** Run `php scripts/report-api-costs.php` on the server and compare it with the Console cost screens (all three keys) and the balance badge. Last Console reading: $2.19 on 6 Dec 16:02 UTC; spend runs about $0.55 to $1 a night. A top-up is needed by 8 or 9 Dec, or the nightly check and the source-check AI step stop at zero. Record the new badge figure with `--record-balance=` once I give it to you.
- **NS&I Savings Rates, 2-Year Fixed and SVR** were queued as "source changed"; see whether they re-queue.

## 2. Built recently (do not redo)
- **Waiting box.** A figure whose source has no new data yet moves from "Needs a look" to a collapsed "Waiting for new figures" box, is left out of the dashboard count and alert email, and returns on its date (`factWaitingUntil()` in `includes/functions.php`, `ADMIN_WAITING_LAG_DAYS`; `docs/design-style.md`).
- **Text to look for** on 8 + 8 figures (`source-match-text-and-notes-2026-12-06.csv`, `source-match-text-words-2026-12-07.csv`). Bank of Canada five carry dated notes (rate until 10 Dec, meetings until 15 Jan, inflation figures until 1 Jun 2027); the site returns 403 to the server but reads from the Mac.
- **Proposer fix** for decimal percentages, number words and spaced thousands (`includes/ai-proposer.php`); SARS spaced-number candidates in `scripts/check-sources.php`.
- **SASSA grants** now cite the SAnews article of 23 Mar 2026 (dsd.gov.za returns 500 from everywhere). Open question: Foster Child Grant R1,290 (SASSA statement) against R1,295 (SAnews Budget article); we keep R1,290; re-read SASSA when dsd.gov.za returns. The ZA Social Grants and Older Persons Grant draft texts were reworded to credit SASSA; not yet reviewed by me.

## 3. Standing items
- **Key dates.** 8 Dec RBA decision. 9 Dec Fed and Bank of Canada decisions (update `ca_boc_rate` by hand, then the Fed cards). About 14 Dec retest of the held NZ pages. 17 Dec MPC decision and Bank Rate CSV (template `data/imports/mortgages-boe-2026-11.csv`). January: Canada, Singapore and US indexed figures. 15 Feb 2027: Canada capital gains inclusion rate.
- **Reviews.** Stamp a page reviewed (`mark-page-reviewed.php`, dry run first, only if "was: never") only after I approve its text. Not yet stamped: Premium Bonds, 2-Year Fixed (already has an October date, never overwrite), Tenancy Deposits, AU Income Tax Rates, Scottish LBTT, AU Minimum Wage, SVR.
- **Unresolved.** Bank of Canada 403 (a code change: ask first). `/admin/costs.php` and the Waiting box at phone width in both themes. `SITE_OWNER_NAME`, `SITE_OWNER_URL`, `SITE_OWNER_BIO` in `includes/site-info.php`, then the Rich Results Test. Optional: US `COUNTRY_TEXT_RULES` entry (ask first), a longer Employee National Insurance meta description, narrower 2-Year Fixed intro wording, a weekly cliff-edge line on Carer's Allowance.
- **Drip.** `drip_global` publishes 2 pages a day in the order in `docs/drip-rules.md`; check `/admin/drip.php` for failures.

## 4. Working rules
Read every figure live from the official page (`scripts/read-source.php`), never a search summary. Test on MAMP first, then the server over SSH; no phpMyAdmin edits. Plain commit messages. Never read or print `config/database.local.php`. After any change, show each file's full path in a table and say whether it is new or a replacement. Server: `ssh -p 65002 -o BatchMode=yes -o ConnectTimeout=10 u888389356@31.170.164.28 '<cmd>'`, written literally; on the Mac run `export PATH=/opt/homebrew/bin:$PATH` first. AI costs money: free checks first, ask before bulk AI jobs.

**Finish by** giving me one prioritised list for the week: what needs me, what you can do alone, and what waits for a date.
