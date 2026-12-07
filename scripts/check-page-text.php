<?php
/**
 * Daily AI check of written pages, so the "AI check found problems" review
 * flag stays up to date without anyone clicking "Check with AI".
 *
 * Usage, from the project root:
 *   php scripts/check-page-text.php --dry-run    list the pages it would check, call nothing
 *   php scripts/check-page-text.php              check up to PAGE_TEXT_CHECKS_PER_RUN pages
 *   php scripts/check-page-text.php --limit=2    check up to 2 pages this run (overrides the nightly number)
 *   php scripts/check-page-text.php --include-hidden   also check pages in countries not switched on yet
 *   php scripts/check-page-text.php --pages=slug1,slug2   check only these pages, in this order
 *   php scripts/check-page-text.php --pages-file=data/nightly-check-sample.txt   the same, slugs one per line
 *   php scripts/check-page-text.php --no-articles | --articles-only   leave articles (guides) out / check only them
 *
 * ARTICLES (guides, 8 Dec 2026). Published, person-reviewed articles are checked by the same run, taken before pages and
 * counted in the same nightly number (includes/article-checks.php, docs/nightly-checks.md section 11).
 *
 * A written page (one with an explanation) is checked when:
 *   - its saved text has changed since its last check (or it's never been
 *     checked), or
 *   - one of its source pages has changed since its last check (the Monday
 *     source check records each page's fingerprint in sources.content_hash), or
 *   - its last check is PAGE_TEXT_CHECK_MAX_AGE_DAYS old, which catches
 *     things like a date in the text that has now passed.
 * Unchanged pages aren't checked again, which keeps the cost down.
 *
 * PAGES IN A COUNTRY THAT IS NOT SWITCHED ON ARE SKIPPED. A country with
 * jurisdictions.is_active = 0 (Australia while its pages are being built) cannot
 * be seen by visitors, so there is nothing to protect yet, and its pages are often
 * edited many times before launch, each edit costing a check. They are skipped,
 * counted in the output so it is clear what was left out, and checked as normal
 * once the country is switched on. --include-hidden checks them anyway, for a
 * deliberate check before launch. A page whose category has no country at all is
 * treated as switched on, as it was before this rule existed. The country of a
 * page is the country of its category (the parent, when the category sits on a
 * state or region).
 *
 * A FIXED SAMPLE (--pages, --pages-file; added 24 Nov 2026). Without them the script checks every
 * written page that needs it, so each page added, and each fix made after a check, lengthens the
 * queue and the test never ends. With them it looks only at the listed pages and takes them in the
 * order listed (not by urgency). A listed page whose last check still matches its text, with no
 * source change and under 90 days old, needs nothing, so once every page in the list has a result
 * the run does nothing and costs nothing. Slugs that match no written page are reported, not
 * ignored. Lines starting with # and blank lines in a --pages-file are skipped. --limit still caps
 * each run. The list is data, so changing the sample means editing the file, not this script.
 *
 * Each check is aiTextCheck() from includes/text-checks.php, the same as
 * the editor's button, run on the saved text. Its AI cost is billed to the
 * SOURCES API key (see AI_KEY_PURPOSE below), not the page-writing key. Results go into
 * subject_text_checks and show on the dashboard's "Needs reviewing" list
 * (includes/review-flags.php). Nothing on any page is changed.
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

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/fact-writer.php';
require_once __DIR__ . '/../includes/admin-queries.php';
require_once __DIR__ . '/../includes/text-checks.php';
require_once __DIR__ . '/../includes/check-queue.php'; // the queue rules, shared with /admin/checks.php
require_once __DIR__ . '/../includes/article-checks.php'; // the same check for articles (guides), added 8 Dec 2026

/**
 * Pages checked per run: see getNightlyCheckLimitInfo() in includes/check-queue.php. It is the number saved
 * on /admin/checks.php, else PAGE_TEXT_CHECKS_PER_RUN if config/database.local.php defines it, else 5. Each
 * page is up to two minutes (reading the sources and the AI), so runs stay short. 0 pauses the check.
 * The recheck age (PAGE_TEXT_CHECK_MAX_AGE_DAYS) and the reasons a page is queued are in the same file.
 */

$options = getopt('', ['dry-run', 'limit:', 'include-hidden', 'pages:', 'pages-file:', 'no-articles', 'articles-only']);
$dryRun = isset($options['dry-run']);
// ARTICLES (guides) are taken first, up to the articles-a-night setting (default 1), and count in the nightly number: they
// are public and quote live figures. --no-articles leaves them out; --articles-only checks only them. A fixed sample (--pages, --pages-file)
// is a test of named pages, so it leaves articles out too.
$wantArticles = !isset($options['no-articles']) && !isset($options['pages']) && !isset($options['pages-file']);
$articlesOnly = isset($options['articles-only']);
$includeHidden = isset($options['include-hidden']);

// The fixed sample, if one was given: slugs in the order they should be checked. Null means no
// sample, so every written page is considered as before.
$sample = null;
if (isset($options['pages']) || isset($options['pages-file'])) {
    $slugs = [];
    if (isset($options['pages'])) {
        $slugs = array_merge($slugs, explode(',', (string) $options['pages']));
    }
    if (isset($options['pages-file'])) {
        $path = (string) $options['pages-file'];
        // A relative path is read from the project root, so cron and the Mac behave the same.
        if ($path !== '' && $path[0] !== '/') {
            $path = __DIR__ . '/../' . $path;
        }
        $lines = is_file($path) ? file($path, FILE_IGNORE_NEW_LINES) : false;
        if ($lines === false) {
            fwrite(STDERR, "FAILED: can't read the --pages-file ($path).\n");
            exit(1);
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '' && $line[0] !== '#') {
                $slugs = array_merge($slugs, [$line]);
            }
        }
    }
    $sample = array_values(array_unique(array_filter(array_map('trim', $slugs), fn($x) => $x !== '')));
    if (!$sample) {
        fwrite(STDERR, "FAILED: --pages or --pages-file was given but lists no page.\n");
        exit(1);
    }
}

$pdo = getDbConnection();

// How many pages this run may check: --limit for one run, else the nightly number (admin page, config, or 5).
// A limit of 0 is a pause: the run records itself and does nothing, so the dashboard still sees it ran.
$limitInfo = getNightlyCheckLimitInfo($pdo);
$limit = isset($options['limit']) ? max(1, (int) $options['limit']) : $limitInfo['limit'];
if ($limit === 0) {
    echo ($dryRun ? "DRY RUN: " : '') . "Paused: the nightly number is 0 (set on /admin/checks.php). Nothing checked.\n";
    if (!$dryRun) {
        $pdo->prepare("INSERT INTO cron_runs (script, status, jobs_processed, jobs_failed, error, finished_at)
                       VALUES ('check-page-text.php', 'ok', 0, 0, 'Paused: the nightly number is 0.', NOW())")->execute();
    }
    exit(0);
}

// Each check waits on the AI with the connection idle, and Hostinger's
// MySQL drops idle connections quickly (see keepDbConnectionOpenForAi()).
keepDbConnectionOpenForAi($pdo);

$runId = null;
if (!$dryRun) {
    $pdo->prepare("INSERT INTO cron_runs (script) VALUES ('check-page-text.php')")->execute();
    $runId = (int) $pdo->lastInsertId();
}

$checked = 0;
$failed = 0;
$withFindings = 0;

try {
    if (!aiProposalsAvailable()) {
        throw new RuntimeException('No ANTHROPIC_API_KEY in config/database.local.php, so pages can\'t be checked.');
    }

    // The queue: which pages need checking and in what order. The rules are in includes/check-queue.php so
    // that /admin/checks.php shows exactly what this run will do.
    $queue = getTextCheckQueue($pdo, ['include_hidden' => $includeHidden, 'sample' => $sample]);
    $pages = $sample === null ? $queue['pages']
        : array_values(array_filter($queue['pages'], fn($pg) => in_array($pg['slug'], $sample, true)));
    $hidden = $queue['hidden'];
    $hiddenCount = (int) array_sum(array_column($hidden, 'pages'));
    $due = $queue['due'];
    $sampleNote = '';
    if ($sample !== null) {
        $sampleNote = 'Fixed sample: ' . count($sample) . ' page(s) listed, ' . count($pages) . ' found'
            . ($queue['missing'] ? ' (no written page for: ' . implode(', ', $queue['missing']) . ')' : '') . ".\n";
    }
    // Articles first (see above), then pages, up to the nightly number in all. Each batch row says which it is.
    $articleDue = [];
    $articleTotal = 0;
    if ($wantArticles || $articlesOnly) {
        try {
            $articleQueue = getArticleCheckQueue($pdo);
            $articleDue = $articleQueue['due'];
            $articleTotal = $articleQueue['total'];
        } catch (Throwable $e) {
            // Migration 058 not applied on this machine yet: carry on with pages only.
            echo "Articles skipped: " . $e->getMessage() . "\n";
        }
    }
    $batch = [];
    // At most the articles-a-night setting (default 1, raised on /admin/checks.php); --articles-only uses the nightly number.
    $articleCap = $articlesOnly ? $limit : getArticleChecksPerNight($pdo);
    foreach (array_slice($articleDue, 0, $articleCap) as $a) {
        $batch[] = ['kind' => 'article'] + $a;
    }
    if (!$articlesOnly) {
        foreach ($due as $pg) {
            $batch[] = ['kind' => 'page'] + $pg;
        }
    }
    $batch = array_slice($batch, 0, $limit);

    echo ($dryRun ? "DRY RUN: no AI calls, nothing written.\n" : '')
        . $sampleNote
        . count($pages) . ' written page(s); ' . count($due) . ' need checking; '
        . ($articleTotal > 0 || $articleDue ? $articleTotal . ' article(s), ' . count($articleDue) . ' need checking; ' : '')
        . count($batch) . " this run.\n"
        . ($hiddenCount > 0
            ? "Skipped $hiddenCount written page(s) in countries not switched on yet ("
                . implode(', ', array_map(fn($h) => $h['country_name'] . ': ' . $h['pages'], $hidden))
                . "). They are checked once the country launches, or now with --include-hidden.\n"
            : '')
        . "\n";

    foreach ($batch as $page) {
        if ($page['kind'] === 'article') {
            // An article (guide): the same steps as a page, with its own check and tables (includes/article-checks.php).
            $label = sprintf('%-46s %-13s %s', mb_substr($page['title'], 0, 46), $page['country_code'] . ' guide' . ($page['released'] ? '' : ' (unreleased)'),
                ARTICLE_TEXT_CHECK_REASONS[$page['reason']]);
            if ($dryRun) {
                echo "  would check: $label\n";
                continue;
            }
            try {
                $result = aiArticleCheck($page);
                saveArticleTextCheck($pdo, (int) $page['id'], $result, articleCheckHash($page['fields']));
                $checked++;
                $found = count($result['findings']);
                if ($found) {
                    $withFindings++;
                }
                echo "  checked: $label: " . ($found ? "$found problem(s)" : 'no problems') . "\n";
            } catch (PDOException $e) {
                $failed++;
                echo "  FAILED: $label: " . $e->getMessage() . "\n";
                throw new RuntimeException('Stopped: database error (' . $e->getMessage() . ')', 0, $e);
            } catch (Throwable $e) {
                $failed++;
                echo "  FAILED: $label: " . $e->getMessage() . "\n";
            }
            continue;
        }
        // Country, status and (for a draft) its place in the publishing order, so the output shows why a page is here.
        $where = ($page['country_code'] ?: '--') . ' ' . $page['status'] . ($page['draft_rank'] ? ' #' . $page['draft_rank'] : '');
        $label = sprintf('%-46s %-13s %s', $page['name'], $where, PAGE_TEXT_CHECK_REASONS[$page['reason']]);

        if ($dryRun) {
            echo "  would check: $label\n";
            continue;
        }

        // One page failing doesn't stop the rest; a database failure does,
        // since every later page would fail the same way.
        try {
            $subject = getAdminSubject((int) $page['id']);
            $result = aiTextCheck($subject, getAdminFactsForSubject((int) $page['id']), $page['fields']);
            saveSubjectTextCheck($pdo, (int) $page['id'], $result, textCheckHash($page['fields']));
            $checked++;
            $found = count($result['findings']);
            if ($found) {
                $withFindings++;
            }
            echo "  checked: $label: " . ($found ? "$found problem(s)" : 'no problems') . "\n";
        } catch (PDOException $e) {
            $failed++;
            echo "  FAILED: $label: " . $e->getMessage() . "\n";
            throw new RuntimeException('Stopped: database error (' . $e->getMessage() . ')', 0, $e);
        } catch (Throwable $e) {
            $failed++;
            echo "  FAILED: $label: " . $e->getMessage() . "\n";
        }
    }

    $remaining = count($due) + count($articleDue) - $checked;
    $summary = "$checked checked ($withFindings with problems), $failed failed, $remaining still to check"
        . ($hiddenCount > 0 ? ", $hiddenCount skipped in countries not switched on" : '');
    echo "\nDone. $summary.\n";

    if ($runId) {
        // A run where every page failed is an error, so the dashboard shows it.
        $pdo->prepare(
            'UPDATE cron_runs SET status = :status, jobs_processed = :done, jobs_failed = :failed,
             error = :note, finished_at = NOW() WHERE id = :id'
        )->execute([
            'status' => ($failed > 0 && $checked === 0) ? 'error' : 'ok',
            'done'   => $checked,
            'failed' => $failed,
            'note'   => $summary,
            'id'     => $runId,
        ]);
    }
    exit($failed > 0 && $checked === 0 ? 1 : 0);

} catch (Throwable $e) {
    fwrite(STDERR, 'FAILED: ' . $e->getMessage() . "\n");
    if ($runId) {
        // Recording the failure can itself fail if the connection is gone;
        // say so in the cron output rather than ending with a PHP fatal error.
        try {
            $pdo->prepare("UPDATE cron_runs SET status = 'error', error = :e, finished_at = NOW() WHERE id = :id")
                ->execute(['e' => substr("$checked checked before stopping. " . $e->getMessage(), 0, 1000), 'id' => $runId]);
        } catch (Throwable $recordError) {
            fwrite(STDERR, 'Could not record the failure in cron_runs: ' . $recordError->getMessage() . "\n");
        }
    }
    exit(1);
}
