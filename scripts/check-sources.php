<?php
/**
 * Checks that every published figure still appears on its official
 * source page (GOV.UK, HMRC, the Australian Taxation Office, Inland
 * Revenue and so on, for whichever countries have allowlisted sources).
 * The country of each figure decides how its tax year is read.
 *
 * Usage, from the project root:
 *   php scripts/check-sources.php --dry-run   report only, write nothing
 *   php scripts/check-sources.php             check and record results
 *   php scripts/check-sources.php --no-ai     skip the AI step (below)
 *
 * For each allowlisted source page it:
 *   1. downloads the page and reduces it to plain text,
 *   2. looks for each figure that cites the page (e.g. 12570 for a £12,570
 *      fact, matching "£12,570" or "12570" on the page),
 *   3. marks figures it finds as verified (fact_checks: unchanged), and
 *      records figures it can't find as not_found.
 *
 * A figure missing from its page usually means the page now shows a new
 * value (after a Budget, or a new tax year). It appears under "Needs a
 * look" on /admin/review.php, and then (Phase 2):
 *
 *   4. if an AI key is set (ANTHROPIC_API_KEY_SOURCES, else ANTHROPIC_API_KEY; the
 *      AI cost of this script is billed to the SOURCES key), the missing figures for each page are
 *      sent to Claude with the page text, and it proposes what the page
 *      now says, quoting the passage. includes/ai-proposer.php gates each
 *      proposal (quote really on the page, change not too large, already
 *      in effect) and either holds it under "Held for review" or, if
 *      AI_AUTO_APPLY is on and every gate passed, publishes it.
 *
 * With --dry-run the AI is still asked, so you can see its proposals,
 * but nothing is written. This script itself never changes a figure;
 * only the gated AI step can, and only with AI_AUTO_APPLY on.
 *
 * Figures for a tax year that has ended (e.g. 2026/27 after 5 April 2027
 * in the UK, or after 30 June 2027 in Australia) are flagged too, even if
 * their page still shows them, because pages for a specific year never
 * change. Their page is still read: if the old figure has gone from it, the
 * figure is recorded as not found, so it needs a look straight away.
 *
 * Exception: facts listed in CURRENT_VALUE_PATTERNS (Bank Rate) are
 * compared with the page's CURRENT figure, because their page also lists
 * old values and would otherwise "confirm" a stale number.
 *
 * Limits worth knowing: this confirms a figure is still on the page, not
 * that it's in the right place on it. Very short numbers (like 2 or 8)
 * could in theory match something unrelated. Text facts (non-numbers)
 * aren't checked. Bank of England data facts are skipped, because
 * scripts/fetch-boe-rates.php checks those against the Bank's database.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

ini_set('display_errors', 'stderr');
error_reporting(E_ALL);

/**
 * Bill this script's AI calls to the SOURCES API key (ANTHROPIC_API_KEY_SOURCES in
 * config/database.local.php, the ffl-sources key), so the daily source checks show
 * on the Console's Cost page apart from page writing and the multi-country work.
 * It must come before the files are loaded. If no SOURCES key is set, the default
 * key is used (see anthropicApiKey() in includes/ai-proposer.php).
 */
define('AI_KEY_PURPOSE', 'SOURCES');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/fact-writer.php';
require_once __DIR__ . '/../includes/ai-proposer.php';
// fetchPageText() lives there now, shared with the editor's AI text check.
require_once __DIR__ . '/../includes/source-pages.php';

// SKIP_SOURCE_URLS (sources handled by another job) is in includes/source-pages.php.

/**
 * The run stops starting new sources after this many seconds (added 12 Dec 2026). The hPanel cron job is killed after
 * 30 minutes, and the run had crept from 11 minutes (1 Dec) to 28 to 29 minutes (10 and 11 Dec) as sources were added;
 * on 12 Dec it was killed at 08:00 with its cron_runs row still "running" and the last sources unread. Stopping at 25
 * minutes lets it finish cleanly (summary written, row closed). The sources are read oldest-fetched first (see below), so
 * whatever is left over goes first the next night and nothing is starved.
 */
const CHECK_SOURCES_TIME_BUDGET_SECONDS = 25 * 60;

/**
 * After this many blocked-or-down answers in a row from one site, the rest of that site's pages are not fetched in this
 * run: they are recorded as blocked without a request (added 12 Dec 2026). ird.govt.nz was down for maintenance with
 * about 115 pages in the list, each costing a pause and a 200 KB error page, minutes of a run that was already near its limit.
 */
const HOST_STRIKES_LIMIT = 3;

/**
 * Facts whose source page also lists OLD values (a history table), so
 * "the number appears somewhere on the page" proves nothing.
 *
 * Bank Rate is the case that caused this: after the rate rose from 3.75%
 * to 4% the Bank's page still listed 3.75 in its history table, so the
 * old figure was "found" and marked verified every day, with a fresh
 * "checked" date, while the site showed the wrong rate.
 *
 * Each pattern's first capture group must be the page's CURRENT figure.
 * The fact is only verified if that figure matches the one we store.
 * If the page's wording changes and the pattern stops matching, the fact
 * goes under "Needs a look" (a loud failure) instead of being verified.
 * Add other history-table facts here, keyed by fact_key.
 */
const CURRENT_VALUE_PATTERNS = [
    'uk_base_rate' => '/current\s+(?:official\s+)?bank\s+rate\D{0,40}?(\d+(?:\.\d+)?)\s*%/i',
];

$options = getopt('', ['dry-run', 'no-ai']);
$dryRun = isset($options['dry-run']);

// The AI step runs when a key is configured, unless --no-ai is given.
$useAi = !isset($options['no-ai']) && aiProposalsAvailable();

$pdo = getDbConnection();

// The AI step waits on each call with the connection idle; keep it open
// (Hostinger's MySQL drops idle connections quickly).
if ($useAi) {
    keepDbConnectionOpenForAi($pdo);
}

$runId = null;
if (!$dryRun) {
    $pdo->prepare("INSERT INTO cron_runs (script) VALUES ('check-sources.php')")->execute();
    $runId = (int) $pdo->lastInsertId();
}

$counts = ['found' => 0, 'not_found' => 0, 'tax_year_ended' => 0, 'skipped' => 0, 'source_errors' => 0,
           // What the AI step did with the not-found figures.
           'ai_applied' => 0, 'ai_held' => 0, 'ai_verified' => 0, 'ai_errors' => 0];

try {
    // Allowlisted sources that at least one published fact cites.
    $sources = $pdo->query(
        "SELECT DISTINCT src.*
         FROM sources src
         JOIN facts f ON f.source_id = src.id AND f.status = 'published'
         WHERE src.is_allowlisted = 1
         ORDER BY src.id"
    )->fetchAll();

    // Plus the pages' reference sources (migration 030): official pages that support a page's
    // TEXT but that no card cites. They have no figures to check, but fetching them records
    // their fingerprint (sources.content_hash), so check-page-text.php notices when one changes
    // and re-checks the pages that rely on it. Skipped quietly if the migration hasn't run.
    try {
        $citedIds = array_column($sources, 'id');
        $reference = $pdo->query(
            "SELECT DISTINCT src.*
             FROM sources src
             JOIN subject_reference_sources r ON r.source_id = src.id
             WHERE src.is_allowlisted = 1
             ORDER BY src.id"
        )->fetchAll();
        foreach ($reference as $row) {
            if (!in_array($row['id'], $citedIds, true)) {
                $sources[] = $row;
            }
        }
    } catch (Throwable $e) {
        // No subject_reference_sources table yet.
    }

    // Oldest-fetched first (never-fetched sources lead), so a run that has to stop at the time limit leaves the sources it
    // fetched most recently for the next night. Before 12 Dec 2026 the order was by id, which always put the same reference
    // pages last, so those were the ones lost whenever the run was cut off.
    usort($sources, fn($a, $b) => [(string) ($a['last_fetched_at'] ?? ''), (int) $a['id']] <=> [(string) ($b['last_fetched_at'] ?? ''), (int) $b['id']]);
    $runStartedAt = time();
    $sourcesProcessed = 0;
    $stoppedEarly = false;
    $hostStrikes = [];   // host => blocked-or-down answers in a row in this run
    $hostLastMessage = [];

    echo $dryRun ? "DRY RUN: nothing will be written.\n" : '';
    echo $useAi
        ? 'AI step on (' . ANTHROPIC_MODEL . ', ' . (AI_AUTO_APPLY ? 'publishes proposals that pass every check' : 'trial mode: holds every proposal') . ").\n\n"
        : "AI step off.\n\n";

    // Pages that failed, with the reason. Added to the summary saved in cron_runs so the
    // dashboard can name them (the printed output isn't kept, which made a failed page
    // impossible to trace after the run).
    $failures = [];
    // Hosts of unreadable sources whose figures are all parked under a dated note (see below).
    $knownBlocks = [];
    // Hosts that are blocking us or down (SourceBlockedException) and are NOT parked: counted apart from failures, because
    // the Review page gives them a 14-day grace period before they need a look (added 11 Dec 2026, after ird.govt.nz
    // went offline for maintenance and 115 pages turned the dashboard red).
    $siteDown = [];

    // Sites whose published figures are ALL parked by a dated note. A reference source on such a site (an
    // official page the text rests on, with no card of its own) is then known too: it is blocked for the same reason.
    $siteFacts = [];
    foreach ($pdo->query(
        "SELECT f.*, s.url AS src_url FROM facts f JOIN sources s ON s.id = f.source_id WHERE f.status = 'published'"
    )->fetchAll() as $f) {
        $h = parse_url($f['src_url'], PHP_URL_HOST) ?: '';
        $siteFacts[$h] = ($siteFacts[$h] ?? true) && factWaitingUntil($f) !== null;
    }

    foreach ($sources as $i => $source) {
        if (in_array($source['url'], SKIP_SOURCE_URLS, true)) {
            continue;
        }
        // Left alone until a date while the site refuses us (includes/source-pages.php).
        if (date('Y-m-d') < (SKIP_SOURCE_URLS_UNTIL[$source['url']] ?? '')) {
            echo 'Skipped until ' . SKIP_SOURCE_URLS_UNTIL[$source['url']] . ': ' . $source['url'] . "\n";
            continue;
        }
        // Out of time: stop cleanly. The row is closed and the summary says so below.
        if (time() - $runStartedAt > CHECK_SOURCES_TIME_BUDGET_SECONDS) {
            $stoppedEarly = true;
            break;
        }
        $sourcesProcessed++;
        $host = (string) (parse_url($source['url'], PHP_URL_HOST) ?: $source['url']);
        // A site that has just failed several pages in a row is not asked again (no request, so no pause either).
        $skipFetch = ($hostStrikes[$host] ?? 0) >= HOST_STRIKES_LIMIT;
        // No pause here any more (13 Dec 2026): fetchPageText() already keeps a gap between requests to the SAME site,
        // which is the only politeness that matters. The old fixed pause came on top of it after every source, including
        // when the next source was on a different site, and added up to about 14 minutes a run.

        echo $source['publisher'] . "\n  " . $source['url'] . "\n";

        $stmt = $pdo->prepare(
            "SELECT * FROM facts WHERE source_id = :sid AND status = 'published' ORDER BY fact_key"
        );
        $stmt->execute(['sid' => $source['id']]);
        $facts = $stmt->fetchAll();

        try {
            if ($skipFetch) {
                // Recorded exactly like a real blocked/down answer, so the figure's "days blocked" count carries on.
                throw new SourceBlockedException($hostLastMessage[$host] ?? 'site unavailable');
            }
            $text = fetchPageText($source['url']);
            $hostStrikes[$host] = 0;
        } catch (Throwable $e) {
            if ($e instanceof SourceBlockedException) {
                $hostStrikes[$host] = ($hostStrikes[$host] ?? 0) + 1;
                $hostLastMessage[$host] = $e->getMessage();
            }
            echo '  SOURCE ERROR: ' . $e->getMessage() . "\n\n";
            // A source we already know about is not a problem (added 9 Dec 2026): if every published figure on it
            // is parked by a dated note that has not come round yet (factWaitingUntil()), a person has read the
            // source by hand and chosen when to look again. Such a source is counted apart, so the dashboard
            // badge, the "needs a look" total and the exit code only react to NEW trouble.
            $host = parse_url($source['url'], PHP_URL_HOST) ?: '';
            if ($facts === []) {
                // Reference source with no card: known only if the site's cards are all parked.
                $allParked = !empty($siteFacts[$host]);
            } else {
                $allParked = true;
                foreach ($facts as $f) {
                    if (factWaitingUntil($f) === null) {
                        $allParked = false;
                        break;
                    }
                }
            }
            if ($allParked) {
                $knownBlocks[] = parse_url($source['url'], PHP_URL_HOST) ?: $source['url'];
            } elseif ($e instanceof SourceBlockedException) {
                $siteDown[parse_url($source['url'], PHP_URL_HOST) ?: $source['url']][] = $e->getMessage();
            } else {
                $failures[] = 'source unavailable: ' . $source['url'] . ' (' . $e->getMessage() . ')';
                $counts['source_errors']++;
            }
            // A firewall block is recorded as 'blocked' (in observed_value) so it can be listed apart from a
            // page that simply could not be read (see loadAttentionFacts() in includes/functions.php).
            $observed = $e instanceof SourceBlockedException ? 'blocked' : null;
            if (!$dryRun) {
                $pdo->prepare('UPDATE sources SET last_fetched_at = NOW(), last_fetch_status = :s WHERE id = :id')
                    ->execute(['s' => substr('error: ' . $e->getMessage(), 0, 30), 'id' => $source['id']]);
                foreach ($facts as $fact) {
                    recordCheck($pdo, $fact, 'source_error', $observed);
                }
            }
            continue;
        }

        if (!$dryRun) {
            $pdo->prepare(
                "UPDATE sources SET last_fetched_at = NOW(), last_fetch_status = 'ok', content_hash = :h WHERE id = :id"
            )->execute(['h' => sourceFingerprint($text), 'id' => $source['id']]);
        }

        // The fingerprint above is of the page as fetched. From here the text is only used to look for
        // figures, so write South African amounts the way the facts are stored (see below).
        $text = normaliseRandAmounts($text);

        // Figures not found on this page, for the AI step after the loop.
        $missing = [];

        foreach ($facts as $fact) {
            // A figure for a tax year that has finished needs replacing,
            // even if its source page still shows it (pages for a specific
            // year, like "2026 to 2027", never change).
            // (Which country's tax year? The figure's own: Australia's ends
            // on 30 June, the UK's on 5 April.)
            if (taxYearHasEnded($fact['tax_year'] ?? null, aiCountryCodeForJurisdictionId($pdo, (int) $fact['jurisdiction_id']))) {
                // The page is still read (added 1 Jan 2027). While the old figure is on it there is
                // nothing newer to see here, so the figure can wait (factWaitingUntil()). Once the old
                // figure has gone, the page has been updated: record a plain "not found" so that it
                // goes to "Needs a look" the next morning. The AI is not asked (no extra cost).
                $hasText = trim((string) ($fact['source_match_text'] ?? '')) !== '';
                $gone = $hasText
                    ? !pageContainsText($text, $fact['source_match_text'])
                    : valueCandidates($fact) && findValueOnPage($text, $fact) === null;
                if ($gone) {
                    echo "  ✗  {$fact['fact_key']}: tax year {$fact['tax_year']} has ended and the old figure has left the page\n";
                    $counts['not_found']++;
                } else {
                    echo "  !  {$fact['fact_key']}: tax year {$fact['tax_year']} has ended\n";
                    $counts['tax_year_ended']++;
                }
                if (!$dryRun) {
                    recordCheck($pdo, $fact, 'not_found', $gone ? null : 'tax_year_ended');
                }
                continue;
            }

            // A fact with "text to look for" (migration 015) is checked by that
            // text instead of its number: for figures the page writes in
            // words, like "one and half week's pay".
            if (trim((string) ($fact['source_match_text'] ?? '')) !== '') {
                if (pageContainsText($text, $fact['source_match_text'])) {
                    echo "  ✓  {$fact['fact_key']}: found \"{$fact['source_match_text']}\"\n";
                    $counts['found']++;
                    if (!$dryRun) {
                        markFactVerified($pdo, (int) $fact['id']);
                    }
                } else {
                    echo "  ✗  {$fact['fact_key']}: \"{$fact['source_match_text']}\" NOT FOUND on the page\n";
                    $counts['not_found']++;
                    $missing[] = $fact;
                    if (!$dryRun) {
                        recordCheck($pdo, $fact, 'not_found', null);
                    }
                }
                continue;
            }

            // A fact on a page that lists old values as well as the current
            // one is compared with the page's CURRENT figure only (see
            // CURRENT_VALUE_PATTERNS). A mismatch, or a page we can't read,
            // goes to "Needs a look" and the AI step, like any missing figure.
            if (isset(CURRENT_VALUE_PATTERNS[$fact['fact_key']])) {
                $onPage = currentValueOnPage($text, CURRENT_VALUE_PATTERNS[$fact['fact_key']]);
                $stored = $fact['value_numeric'] !== null ? (float) $fact['value_numeric'] : null;

                if ($onPage !== null && $stored !== null && abs($onPage - $stored) < 0.005) {
                    echo "  ✓  {$fact['fact_key']}: page's current figure is $onPage\n";
                    $counts['found']++;
                    if (!$dryRun) {
                        markFactVerified($pdo, (int) $fact['id']);
                    }
                } else {
                    echo "  ✗  {$fact['fact_key']}: we show " . ($stored ?? '?') . ', the page\'s current figure is '
                        . ($onPage !== null ? $onPage : "unreadable (pattern didn't match)") . "\n";
                    $counts['not_found']++;
                    $missing[] = $fact;
                    if (!$dryRun) {
                        recordCheck($pdo, $fact, 'not_found', $onPage !== null ? (string) $onPage : null);
                    }
                }
                continue;
            }

            $candidates = valueCandidates($fact);
            if (!$candidates) {
                echo "  -  {$fact['fact_key']}: not a number, not checked\n";
                $counts['skipped']++;
                continue;
            }

            $found = findValueOnPage($text, $fact);

            if ($found !== null) {
                echo "  ✓  {$fact['fact_key']}: found $found\n";
                $counts['found']++;
                if (!$dryRun) {
                    markFactVerified($pdo, (int) $fact['id']);
                }
            } else {
                echo "  ✗  {$fact['fact_key']}: " . implode(' / ', $candidates) . " NOT FOUND on the page\n";
                $counts['not_found']++;
                $missing[] = $fact;
                if (!$dryRun) {
                    recordCheck($pdo, $fact, 'not_found', null);
                }
            }
        }

        // --- AI step: ask what the page now says for the missing figures. ---
        // One request per page, covering all its missing figures. Figures
        // past their tax year aren't sent: their page is often for that
        // year only, so the new figure is usually on a different page.
        // A figure that already has a proposal held for review isn't sent again: the AI was
        // asked the same question about it every day, at a cost, only to say "already waiting
        // for review". (From 19 Nov 2026 the four NS&I variable rates did exactly this.) If every
        // missing figure on the page is already waiting, no request is made at all.
        $toAsk = [];
        foreach ($missing as $fact) {
            if (hasHeldChange($pdo, (int) $fact['id'])) {
                echo "     AI  {$fact['fact_key']}: not asked again, a proposal is already held for review\n";
            } else {
                $toAsk[] = $fact;
            }
        }
        if ($useAi && $toAsk) {
            try {
                $aiResults = proposeUpdatesFromPage($pdo, $source, $text, $toAsk, $dryRun);
                foreach ($toAsk as $fact) {
                    $result = $aiResults[$fact['id']] ?? ['outcome' => 'skipped', 'message' => 'no result'];
                    echo "     AI  {$fact['fact_key']}: {$result['message']}\n";
                    if ($result['outcome'] === 'applied') {
                        $counts['ai_applied']++;
                    } elseif ($result['outcome'] === 'held') {
                        $counts['ai_held']++;
                    } elseif ($result['outcome'] === 'verified') {
                        $counts['ai_verified']++;
                    }
                }
            } catch (Throwable $e) {
                // An AI failure never stops the check. The figures simply
                // stay under "Needs a look", as they would without AI.
                echo '     AI  ERROR: ' . $e->getMessage() . "\n";
                $counts['ai_errors']++;
                $failures[] = 'AI failed: ' . $source['url'] . ' (' . $e->getMessage() . ')';
            }
        }
        echo "\n";
    }

    $summary = "{$counts['found']} found, {$counts['not_found']} not found, "
        . "{$counts['tax_year_ended']} past their tax year, "
        . "{$counts['skipped']} not checkable, {$counts['source_errors']} sources unavailable";
    if ($useAi) {
        $summary .= ". AI: {$counts['ai_applied']} published, {$counts['ai_held']} held, "
            . "{$counts['ai_verified']} confirmed unchanged, {$counts['ai_errors']} pages failed";
    }

    if ($knownBlocks) {
        // Named by site, with a count, so the dashboard still shows them without turning red.
        $byHost = array_count_values($knownBlocks);
        arsort($byHost);
        $parts = [];
        foreach ($byHost as $host => $n) {
            $parts[] = "$n on $host";
        }
        $summary .= '. Known and parked by a dated note (not a problem): ' . count($knownBlocks) . ' unreadable sources (' . implode(', ', $parts) . ')';
    }

    if ($siteDown) {
        $parts = [];
        foreach ($siteDown as $host => $msgs) {
            $parts[] = count($msgs) . " on $host (" . $msgs[0] . ')';
        }
        $summary .= '. Site blocked or down, so not counted as failures (listed under "Couldn\'t be checked" for '
            . ADMIN_BLOCKED_DAYS . ' days): ' . implode(', ', $parts);
    }

    if ($stoppedEarly) {
        $summary .= ". STOPPED at the time limit after $sourcesProcessed of " . count($sources)
            . ' sources; the rest are read first next run';
    }

    if ($failures) {
        $summary .= '. Failed: ' . implode('; ', $failures);
    }

    // Figures the AI published or confirmed no longer need a look.
    $stillNeedALook = $counts['not_found'] - $counts['ai_applied'] - $counts['ai_verified']
        + $counts['tax_year_ended'] + $counts['source_errors'];
    echo "Done. $summary.\n";

    if ($runId) {
        $pdo->prepare(
            "UPDATE cron_runs SET status = :status, jobs_processed = :done, jobs_failed = :failed,
             error = :note, finished_at = NOW() WHERE id = :id"
        )->execute([
            'status' => $counts['source_errors'] + $counts['ai_errors'] > 0 || $stoppedEarly ? 'error' : 'ok',
            'done'   => $counts['found'] + $counts['ai_applied'] + $counts['ai_verified'],
            'failed' => $stillNeedALook,
            'note'   => $summary,
            'id'     => $runId,
        ]);
    }

    // Non-zero exit when something needs a look, so the cron job reports it.
    exit($stillNeedALook > 0 ? 1 : 0);

} catch (Throwable $e) {
    fwrite(STDERR, 'FAILED: ' . $e->getMessage() . "\n");
    if ($runId) {
        $pdo->prepare("UPDATE cron_runs SET status = 'error', error = :e, finished_at = NOW() WHERE id = :id")
            ->execute(['e' => $e->getMessage(), 'id' => $runId]);
    }
    exit(1);
}

// ============================================================

/** True if a proposed change to this fact is waiting on the review page (fact_changes, status 'held'). */
function hasHeldChange(PDO $pdo, int $factId): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM fact_changes WHERE fact_id = :id AND status = 'held' LIMIT 1");
    $stmt->execute(['id' => $factId]);
    return (bool) $stmt->fetchColumn();
}

/**
 * True if the page text contains the given words, ignoring capitals,
 * spacing, and curly versus straight quotes and apostrophes (GOV.UK
 * writes "week’s" with a curly apostrophe; people type "week's").
 */
function pageContainsText(string $pageText, string $lookFor): bool
{
    $normalise = fn(string $s) => strtolower(trim(preg_replace('/\s+/u', ' ',
        str_replace(["\u{2019}", "\u{2018}", "\u{201C}", "\u{201D}"], ["'", "'", '"', '"'], $s))));
    $needle = $normalise($lookFor);
    // The page text has thousands separators removed (see fetchPageText()),
    // so remove them from the words looked for too: "£1,000" -> "£1000".
    $needle = preg_replace('/(\d),(\d{3})(?!\d)/', '$1$2', $needle);
    return $needle !== '' && strpos($normalise($pageText), $needle) !== false;
}

/**
 * Write South African rand amounts the way our figures are stored. gov.za pages write R16,62 (a decimal
 * comma) and R2 400 or R2 455 200 (spaces between thousands), so 98 South African figures went to
 * "Needs a look" on 5 Dec 2026 although the pages showed the right values. This turns "R16,62" into
 * "R16.62" and "R2 455 200" into "R2455200". Only amounts after an R are touched, so no other page's
 * numbers change, and it is used only for looking for figures: the page fingerprint is taken first.
 */
function normaliseRandAmounts(string $text): string
{
    // Spaces (or non-breaking spaces) between groups of three digits: R2 455 200 -> R2455200.
    $text = preg_replace_callback(
        '/\bR\s?\d{1,4}(?:[ \x{00A0}\x{202F}]\d{3})+(?!\d)/u',
        fn($m) => preg_replace('/[ \x{00A0}\x{202F}]/u', '', $m[0]),
        $text
    ) ?? $text;
    // A decimal comma with one or two digits after it: R16,62 -> R16.62.
    return preg_replace('/\b(R\s?\d+),(\d{1,2})(?!\d)/u', '$1.$2', $text) ?? $text;
}

/**
 * A pattern for a small whole number written in words next to its unit, for a figure like 6 months:
 * "six months", "Six month", "six-month". Only for whole numbers one to twelve and only for units of
 * time (days, weeks, months, years, working days, hours, minutes), so a word like "sixty" or a "six"
 * about something else cannot match. Returns null when the figure is not of that kind. Case is ignored.
 */
function numberWordPattern(array $fact): ?string
{
    if ($fact['value_numeric'] === null || in_array($fact['value_type'], ['text', 'date'], true)) {
        return null;
    }
    $number = (float) $fact['value_numeric'];
    if ($number != floor($number) || $number < 1 || $number > 12) {
        return null;
    }
    $words = [1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five', 6 => 'six', 7 => 'seven',
        8 => 'eight', 9 => 'nine', 10 => 'ten', 11 => 'eleven', 12 => 'twelve'];
    $unit = strtolower(trim((string) ($fact['unit'] ?? '')));
    if (!preg_match('/^(working days?|days?|weeks?|months?|years?|hours?|minutes?)$/', $unit)) {
        return null;
    }
    // Singular or plural of the unit, so "one year" and "two years" both match a figure stored either way.
    $base = preg_replace('/s$/', '', $unit);
    return '/\b' . $words[(int) $number] . '[\s-]+' . preg_quote($base, '/') . 's?\b/i';
}

/**
 * The ways a figure might be written on its source page, without
 * thousands separators: e.g. 241.30 -> "241.30", "241.3"; 12570 -> "12570";
 * 8.00 -> "8.00", "8". Returns an empty list for text facts.
 */
function valueCandidates(array $fact): array
{
    if ($fact['value_numeric'] === null || in_array($fact['value_type'], ['text', 'date'], true)) {
        return [];
    }

    $asEntered = str_replace(',', '', trim($fact['value']));
    $number = (float) $fact['value_numeric'];

    $candidates = [$asEntered];
    // Without trailing zeros: 241.30 -> 241.3, 8.00 -> 8.
    $trimmed = rtrim(rtrim(number_format($number, 4, '.', ''), '0'), '.');
    $candidates[] = $trimmed;
    // Money with pence is also written with two decimals: 3.5 -> 3.50.
    if ($fact['value_type'] === 'currency' && strpos($trimmed, '.') !== false) {
        $candidates[] = number_format($number, 2, '.', '');
    }
    // South African pages group thousands with spaces and often leave off the R in tables ("Not exceeding 245 100",
    // "440 000"), so look for that form too. It is searched as written, never merged with the next column's number.
    if ($number >= 1000 && $number == floor($number)) {
        $candidates[] = number_format($number, 0, '', ' ');
    }
    // Large round sums are often written in words: 2000000 -> "2 million" or "2m".
    if ($number >= 1000000 && round($number / 1000000, 2) * 1000000 == $number) {
        $millions = rtrim(rtrim(number_format($number / 1000000, 2, '.', ''), '0'), '.');
        $candidates[] = $millions . ' million';
        $candidates[] = $millions . 'm';
    }

    return array_values(array_unique(array_filter($candidates, fn($c) => $c !== '')));
}

/**
 * True once a tax year has finished. Figures without a tax year never
 * expire this way.
 *
 * Each country's year ends the day before its next one starts, so the end
 * date comes from COUNTRY_TAX_YEARS (includes/placeholders.php), the same
 * table that decides what {tax_year} shows:
 *
 *   UK            2026/27 ends 5 April 2027
 *   New Zealand   2026/27 ends 31 March 2027
 *   Australia     2026/27 ends 30 June 2027
 *   US, Canada    2026 ends 31 December 2026 (the calendar year)
 *
 * Only the start year is read from $taxYear, so 2026/27, 2026-27 and
 * 2026–27 all count the same, and so does a bare 2026. This used to be
 * hard-wired to the UK: it wanted 2026/27 exactly and always used 5 April,
 * so no Australian, New Zealand, US or Canadian figure could ever be flagged.
 *
 * @param string|null $countryCode the figure's country (GB, AU...). A country
 *                                 missing from the table is treated as a
 *                                 calendar-year country, as placeholders.php
 *                                 does. Null means the UK, as before.
 * @param string|null $today       YYYY-MM-DD, for testing; defaults to today
 */
function taxYearHasEnded(?string $taxYear, ?string $countryCode = null, ?string $today = null): bool
{
    if (!$taxYear || !preg_match('/^(\d{4})/', $taxYear, $m)) {
        return false;
    }
    $startYear = (int) $m[1];
    $rule = COUNTRY_TAX_YEARS[$countryCode ?? 'GB'] ?? ['month' => 1, 'day' => 1];

    // mktime() reads day 0 as "the last day of the previous month", so
    // 1 January gives 31 December and 6 April gives 5 April.
    $lastDay = date('Y-m-d', mktime(0, 0, 0, $rule['month'], $rule['day'] - 1, $startYear + 1));

    return ($today ?? date('Y-m-d')) > $lastDay;
}

/**
 * The page's current figure, read with a CURRENT_VALUE_PATTERNS pattern
 * (first capture group = the number). Null if the pattern doesn't match.
 */
function currentValueOnPage(string $pageText, string $pattern): ?float
{
    return preg_match($pattern, $pageText, $m) ? (float) $m[1] : null;
}

/**
 * The text on the page that matches a figure's number, or null if it isn't there. A small whole number
 * of weeks, months, years or days is often written in words on Irish and other government pages ("six
 * months", "within five working days"): 6 Irish figures went to "Needs a look" on 8 Dec 2026 for that,
 * so the words next to the unit are looked for too.
 */
function findValueOnPage(string $text, array $fact): ?string
{
    foreach (valueCandidates($fact) as $candidate) {
        if (preg_match('/(?<![\d.])' . preg_quote($candidate, '/') . '(?!\d|\.\d)/', $text)) {
            return (string) $candidate;
        }
    }
    $wordPattern = numberWordPattern($fact);
    if ($wordPattern !== null && preg_match($wordPattern, $text, $wordMatch)) {
        return $wordMatch[0];
    }
    return null;
}

/** Record the outcome of a check for a fact. */
function recordCheck(PDO $pdo, array $fact, string $result, ?string $observed): void
{
    $pdo->prepare(
        'INSERT INTO fact_checks (fact_id, source_id, result, observed_value) VALUES (:fid, :sid, :result, :obs)'
    )->execute([
        'fid'    => $fact['id'],
        'sid'    => $fact['source_id'],
        'result' => $result,
        'obs'    => $observed,
    ]);
}
