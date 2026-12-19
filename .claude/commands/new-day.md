---
description: Daily routine - read last night's checks, the 07:30 source check and alerts, fix real findings, record cost
argument-hint: [balance e.g. 3.36] [pasted alert or notes]
---

Run the daily "new day" routine for financefactlibrary.com. Today's input from Richard (may be empty): $ARGUMENTS

Rules for the whole routine
- READ results only. Never run `check-page-text.php`, `check-sources.php`, the drip or any paid AI script by hand. "Run the nightly check" means read the stored results. A `--dry-run` is free.
- Server access: `ssh -p 65002 -o BatchMode=yes -o ConnectTimeout=10 u888389356@31.170.164.28`, scripts piped in with `php -d display_errors=1 < file.php`; scratch files go in the session scratchpad. Mac needs `export PATH=/opt/homebrew/bin:$PATH`.
- Never read `config/database.local.php` or any credentials file.
- Ask before: git push, anything run on the server that writes, live DB changes. Reading and MAMP work need no asking. End the message with the approval question in its own paragraph, naming each action.
- Commit messages plain, no Co-Authored-By line. Show changed files in a table (full path from project root, new or replacement).

Steps
0. **Ask for missing input first.** Before anything else, check the input above for the Anthropic Console balance. If it is missing, the very first lines of the first reply must ask Richard for it (the Console badge figure). Never substitute the server's estimate. The alert email no longer needs pasting: read it from the database (step 6). Carry on with the other steps meanwhile, and repeat any still-missing request in the final report (step 9) as an open item.
1. **Cron runs** since yesterday 07:00 from `cron_runs` (check-page-text 05:30, check-sources 07:30, send-alerts 08:00, run-jobs). Report status. For check-sources: run time, any "STOPPED", failures listed. Investigate any red job: read the failing sources by hand (`scripts/read-source.php`) from the Mac and the server before deciding it is a real fault or a site block.
2. **Nightly check findings** from `subject_text_checks` since today 00:00. Skip style kinds (`TEXT_CHECK_STYLE_KINDS`). For every other finding, read the claim against the official source live with `scripts/read-source.php` (never a search summary). Fix real ones; say plainly when a finding is wrong or already covered. Rate pages hold no rate in any field.
3. **Fixes**: write a dated CSV in `data/imports/`, import on MAMP (`import-page-text.php --overwrite`, `import-facts.php`), run `triage-page-text.php --page=<slug>`, one commit per page or fix, update `docs/TODO.md` if a lasting change. Then ask Richard before pushing.
4. **After his "y"**: push, wait until the server shows the new commit (poll, do not assume; if auto-deploy stalls, ask before `git pull --ff-only`), import on the server, THEN `mark-check-handled.php` (import first, or the page is re-queued and costs money), then live-check the page for 200, no `{fact:` placeholders and the new wording.
5. **Review list** (`getReviewFlags()`: Needs reviewing), **Needs a look**, **Waiting** counts. Explain each item; do not stamp anything.
6. **Alert email**: the server keeps a copy of every admin email it sends in the table `alert_emails` (migration 059; written by `sendAdminAlertEmail()` at send time). Read today's rows from the server (`SELECT sent_at, recipients, subject, accepted, LEFT(body, 6000) FROM alert_emails WHERE sent_at >= CURDATE() ORDER BY sent_at`; also yesterday afternoon's Bank Rate watch if it is newer than the last 08:00 alert) and show them near the start of the first reply as the email. `accepted` = 1 means the server's mail system took it; it cannot prove it reached the inbox, so ask Richard only to say if one did not arrive. If there is no row for today, say so and check the 08:00 `send-alerts` run in `cron_runs`: "Nothing new (0 waiting)" means no email was due; anything else (an error, or an email expected but no row) is a fault to report. If the table does not exist or is empty because the logging has not been deployed or has not yet sent an email, fall back to asking Richard to paste his inbox alert, and never treat the `send-alerts.php --dry-run` rebuild as the email. Compare the email with the current state item by item (it may predate fixes made since 08:00) and say whether anything in it was missed.
7. **Cost**: the Console balance must come from Richard (step 0); if he has not given one, ask again here and show the server estimate only as an estimate. Once given, `php scripts/report-api-costs.php --record-balance=<n>` on the server and say how many nights it covers (about $0.65 a night); suggest a top-up two or three days before it runs out.
8. **Key dates**: mention any in `docs/TODO.md` due within 7 days (e.g. MPC decisions, central bank cards, dated notes expiring).
9. **Finish** with a short report: what ran, what was fixed, what is waiting on Richard, and tomorrow's checks.

Separate commands, not part of this routine: "<page> read and approved" means dry-run `mark-page-reviewed.php`, then stamp on the server only if "was: never" (a time means ask first).
