# Admin cleanup, 5 December 2026

Pages are written in Claude Code and imported from CSVs, so the admin's AI drafting machinery was a second,
unused route. It was removed in five phases (one commit each, `38f3b1c` to the docs commit). Git history keeps
everything removed; nothing was dropped from the database.

## Removed

| Area | What went |
|---|---|
| Page editor (`public/admin/subject.php`) | Draft this page, Redraft, Draft and polish in the background, Use draft, Propose fix, Apply all proposals, the AI-draft panel and the polish status line, plus their handlers and scripts. **Check with AI is kept.** |
| `includes/` | `ai-drafts.php`, `ai-polish.php`, `ai-coverage.php`, `ai-fixes.php`, `lessons.php`, and the dead `findUnmatchedNumbers()` |
| `scripts/` | `draft-pages.php`, `run-polish-jobs.php`, `learn-from-edits.php` |
| Admin pages | The Lessons page and its nav tab |
| Dashboard | The AI-draft writing queue (now a short list of pages without an explanation, shown only when there are some), the Lessons line, and the `draft-pages.php` row in Scheduled jobs (`ADMIN_RETIRED_CRON_SCRIPTS`, also used by the 08:00 alert email) |
| hPanel | The 05:00 `draft-pages.php` cron line (removed by hand 5 Dec) |
| Config | `AI_DRAFT_MODEL` and `DRAFTS_PAUSED` dropped from `config/database.local.php.example` (the real file is untouched; they are now unused) |

## Changed

- **Lessons moved to a file.** The nightly AI check was also sent the 25 approved lessons, so deleting them would have
  weakened it. They are now `docs/house-style/lessons.md` (same L-numbers). `houseStyleText()` in `includes/text-checks.php`
  reads core.md, the country file and lessons.md, so the check's prompt is unchanged in content (all 25 confirmed present).
  Claude Code reads the same file. To add a lesson, append it there with the next number.
- **Review flags** (`includes/review-flags.php`): a page never reviewed has no "last review", so it is no longer flagged
  "Figure changed" (those were old figures recorded on import). A hidden draft never reviewed is no longer flagged
  "Yearly review due"; once it is published without a review it is.
- The editor's "Checklist for finishing a page" now describes the Claude Code workflow.

## Left in place on purpose

- Tables `subject_drafts`, `draft_edit_records`, `writing_lessons`, `polish_jobs`: no code reads them. Dropping them would be
  a later migration, only if wanted.
- `callClaude()`'s `$lowEffort` parameter (only drafting used it): left alone to avoid touching the engine the checks use.
- `scripts/debug-sql.php`: a diagnostic, still useful.

## To bring any of it back

`git show 38f3b1c^:includes/ai-drafts.php` (and the other files in that commit and in `2bbe4e9`) show the old code.
