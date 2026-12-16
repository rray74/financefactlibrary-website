# The global drip: rules, admin page and cutover

Built 30 Nov 2026. Replaces the four per-country drip jobs (`drip_country:AU`, `:NZ`, `:CA`, `:US`) with one job,
`drip_global`, that publishes hidden draft pages in a single logical order. Code: `includes/drip-plan.php` (the plan),
`includes/job-handlers/drip-global.php` (the job), `public/admin/drip.php` (the page). Migration `042_drip_global.sql`.

## Rules

- **Pace:** one global number, pages per day (`app_settings` key `drip_per_day`, default 2, 0 pauses, maximum 24).
  Every day including weekends. A slot is 24 hours divided by the number.
- **Ready:** the country is live and the draft has intro, explanation, meta title, meta description and at least one
  published figure. Anything else is blocked, with the reason on the admin page.
- **Order at each slot:**
  1. **Pinned** pages (set in admin), oldest pin first. A pin is cleared when the page publishes.
  2. **Urgent** (changed 11 Dec 2026): a page with a "needed by" date, but only once a deadline has no slack left. At each
     slot, for every date d, the pages due on or before d need that many slots; if that is at least the number of slots left
     before d (less a 3-day safety margin, `DRIP_URGENT_MARGIN_DAYS`), the tightest such date's pages go first, soonest date
     first, ties by score. Overdue always counts. Until then dated pages wait in the normal tiers, so twelve pages with the same
     date no longer come out back to back (they did when every page turned urgent 30 days out).
  3. **Unlocks an article** (added 10 Dec 2026, built in, no setting): a reviewed article is only queued once it has two
     published fact pages, so the plan puts the linked drafts it still needs ahead of the scored pages. Only an article that
     can really be completed counts (enough ready linked drafts). Shown as an "Unlocks article" badge. **Order inside the tier
     (changed 11 Dec 2026):** the same score as the scored pages (rule 4, closeness bonus included). Before, it went article by article (fewest
     pages needed, then article id), so all of one country's articles came out in a run; the score's country-share part now
     mixes the countries and demand orders the topics. An article may come out a day or two later than before, because its
     two pages are no longer back to back. **Same-country penalty (11 Dec 2026):** inside the tier, the country of the previous release
     loses 0.05 after one in a row and 1.0 after two (`DRIP_RUN_PENALTY_ONE`, `DRIP_RUN_PENALTY_CAP`), so no country comes
     out three times running unless it is the only one left. Pins and needed-by pages are not affected. Reason: five NZ articles sat "not queued" because all their pages were
     hidden drafts due months away.
  4. **Scored**, highest first: demand 0.40, country share 0.30, content map order 0.20, fresh figures 0.10, plus a
     **closeness bonus** (added 11 Dec 2026, `DRIP_WEIGHT_CLOSE` 0.15) for any page linked to a reviewed, unreleased article:
     ×1.0 if the article needs one more published page, ×0.5 if two (the best of its articles), 0 otherwise. It is part of
     the score everywhere (shown on the admin rows as "closeness"), so the score can reach 1.15, and the unlock tier uses
     the same number.
- **Demand** (proxy, drafts have no traffic): impressions in `search_console_pages` for the same topic (same slug)
  live in another country (full weight), the same category and country (0.25), the same category elsewhere (0.10);
  log-scaled against the best candidate.
- **Country share:** the country's share of the drafts left, compared with its share of releases in the last 14 days.
  Behind its fair share scores high, ahead scores low.
- **Order:** lowest subject id first inside a country (the content map order), so US 2027-figure pages that were
  planned last still tend to come late unless demand or a pin moves them.
- **Fresh:** has a published figure with `effective_from` this year or later.
- The weights are starting guesses. Change the constants at the top of `includes/drip-plan.php` and note it here.

## Admin page (/admin/drip.php)

Summary cards, pages a day, per-country progress, a day-by-day timeline of every ready draft (time, country, tier,
score and reason), blocked drafts with reasons, and recent releases. Each timeline row has a Priority form: pin, a
needed-by date and a reason. The page only plans; the job publishes. The timeline is the same plan the job follows.

**When the timeline starts (fixed 3 Dec 2026).** The first row is the later of now, the last release plus one slot, and the
queued job's own run time (`jobs.run_after`). Changing pages a day does not move a job that is already waiting: it keeps the
run time it set under the old pace and only works out the new slot length when it next runs, so a faster pace "takes effect
at the next slot". Before the fix, the calculated time (last release plus the new, shorter slot) was already in the past, so
the first row was drawn at the moment the page loaded and looked stuck. The job itself decides from the calculated time, not
from this display, so what is published and when did not change.

## Glossary term pages (added 4 Dec 2026)

`/admin/drip.php` also has a "Glossary term pages" section: pages a day (default 4, 0 pauses), the queue (terms that meet the
quality bar and wait for their page, in release order) and the pages released in the last 14 days. A second
job, `drip_glossary`, does the releasing (`includes/job-handlers/drip-glossary.php`, `glossary_terms.page_released_at`,
migration 049). It is separate from `drip_global` and does not touch fact pages.
**Order (changed 6 Dec 2026):** scored like the pages drip so the countries mix instead of going one after another. Each pick takes
the highest of demand 0.45 (published fact pages that use the term, log-scaled) + country share 0.35 (same formula as the pages
drip: the country's share of terms waiting vs its share of glossary releases in the last 14 days) + links 0.20 (related published
terms, log-scaled); ties go to the oldest term. No pins or needed-by dates. The weights are constants at the top of the glossary
drip block in `includes/glossary.php`. The admin queue is built one pick at a time, so the glossary timeline is the real order. It is drawn like the pages timeline (cards per day, time, score, reason, parts) from the later of now, the last release plus one slot and the job's `run_after`, without the Priority form. Terms themselves are not dripped: they show on
the A-Z page when imported. Start it once per machine: `php scripts/run-jobs.php --enqueue=drip_glossary --payload='{}'
--unique=drip_glossary`. The same worker row (`run-jobs.php` every 5 minutes) runs both jobs.

## Cutover (needs Richard's go-ahead; server over SSH)

1. Deploy, then `php scripts/migrate.php` on the server (adds `drip_priority`, seeds `drip_per_day` = 2).
2. `php scripts/run-jobs.php --cancel=drip_country:AU`, then `:NZ`, `:CA`, `:US`.
3. `php scripts/run-jobs.php --enqueue=drip_global --payload='{}' --unique=drip_global`.
4. `php scripts/run-jobs.php --dry-run` to preview, `--status` to confirm. Keep exactly one worker row in cron.
Do steps 2 and 3 together, or pages stop (or double up). The pace is measured from the newest published page, so
there is no burst at cutover. Australia is still hidden until its launch switches `is_active` on; its drafts show as
blocked until then.

## Key dates

Set a needed-by date on the page in admin (for example Canada Capital Gains Tax, US 2027 figures on 1 Jan). The
dates in `docs/TODO.md` are still the master list.

## Articles (guides) (added 7 Dec 2026)

Articles have their own drip, `drip_articles` (`includes/job-handlers/drip-articles.php`), like the glossary: it never slows the fact-page drip.
An article has no page until the job stamps `article_templates.released_at`, which also adds its sitemap entry and its "Further reading" links
on fact pages.

- **Pace:** `app_settings` key `articles_per_day` (default 1, maximum 6, 0 pauses), set in the "Articles (guides) waiting" section of `/admin/drip.php`.
  The last release is in `articles_last_release_at`. A slot is 24 hours divided by the number.
  **Raised to 2 a day on 16 Dec 2026**, after the second Australia batch (10 articles) was imported, so the waiting articles clear faster. The setting lives in the database, not in code.
- **Preview:** every article in the queue, in the "Not queued" list and in "Released in the last 14 days" has a Preview link to `/admin/preview-guide.php?id=` (admin only, noindex, with a banner), so an article can be read before it is released.
- **Ready (queued):** published, reviewed by a person (`reviewed_at`), with text, meta title and description, a source and at least two published
  fact pages. A published article that is not ready shows as "not queued" on the admin page.
- **Order (changed 16 Dec 2026):** scored like terms and fact pages, one pick at a time. Score = demand 0.45 (published fact pages the
  article supports, log-scaled) + country share 0.35 (same formula as the pages drip: share of articles waiting vs share of article
  releases in the last 14 days) + traffic 0.20 (Search Console impressions of those fact pages, log-scaled); ties go to the oldest.
  Weights are `ARTICLES_WEIGHT_*` in `includes/articles.php`. The admin queue shows each score and its parts. No pins or needed-by dates.
  Before this it was "fewest recent releases in the country, then most pages, then oldest".
- **Start it:** `php scripts/run-jobs.php --enqueue=drip_articles --payload='{}' --unique=drip_articles` (one worker row only).

