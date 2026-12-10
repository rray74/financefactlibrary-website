<?php
/**
 * The nightly check queue: which pages the 05:30 check will take, in what order, and which checked pages
 * have findings waiting to be dealt with.
 *
 * ONE PLACE FOR THE RULES. scripts/check-page-text.php (the cron job) and /admin/checks.php (the page Richard
 * looks at) both call getTextCheckQueue(), so what the admin page shows is exactly what the next run will do.
 * Before 1 Dec 2026 the rules lived inside the script, so nothing outside it could show the queue.
 *
 * A written page (one with an explanation, status published or draft) is in the queue when:
 *   never_checked   it has no stored check
 *   text_changed    its text has changed since the last check, by anyone except the fix that answered that
 *                   check (see HANDLED below)
 *   source_changed  one of its source pages has changed since the check (check-sources.php records the
 *                   fingerprints)
 *   due             its last check is PAGE_TEXT_CHECK_MAX_AGE_DAYS old
 * Pages in a country that is not switched on are skipped (their text is still being built), unless
 * $options['include_hidden'] is set. A page whose category has no country counts as switched on.
 *
 * HANDLED (migration 041, subject_check_handled). Fixing a page in response to a check changes its text, which
 * used to put it straight back in the queue, so the work never ended. When Claude Code has applied a check's
 * findings (or looked and changed nothing) it records the page as handled with scripts/mark-check-handled.php.
 * That stores the fingerprint of the text at that moment. A page whose text still matches it is treated as
 * current, so it is not rechecked just because it was fixed. A later edit by anyone changes the fingerprint
 * and queues the page again, as does a source change or the 90 day age.
 *
 * ORDER. Within the queue, in this order (each group is taken before the next):
 *   0  source_changed                       a live or staged page may now be out of date
 *   1  text_changed                         someone edited it since its check
 *   2  never checked, a draft among its country's next DRAFT_SOON_RANK to be published
 *                                           the cheapest time to fix a page is before it is public
 *   3  never checked, published             most-searched first
 *   4  never checked, any other draft       in each country's publishing order
 *   5  due                                  the 90 day recheck
 * Draft rank is the position among that country's written drafts by subject id, which is the order
 * includes/job-handlers/drip.php publishes them in (1 is the next one out).
 *
 * THE NIGHTLY NUMBER is read by getNightlyCheckLimit(): the value saved on /admin/checks.php (app_settings,
 * 'nightly_check_per_run'), else PAGE_TEXT_CHECKS_PER_RUN if config/database.local.php defines it, else 5.
 * 0 pauses the check. The script's --limit option overrides all of these for one run.
 */

require_once __DIR__ . '/text-checks.php';
require_once __DIR__ . '/admin-queries.php';

/** Recheck a page anyway once its last check is this old. */
const PAGE_TEXT_CHECK_MAX_AGE_DAYS = 90;

/** Why a page is in the queue (the keys are also the order within the "most urgent first" rule). */
const PAGE_TEXT_CHECK_REASONS = [
    'text_changed'   => 'text changed since its last check',
    'never_checked'  => 'never checked',
    'source_changed' => 'a source page has changed',
    'due'            => 'last check over ' . PAGE_TEXT_CHECK_MAX_AGE_DAYS . ' days ago',
];

/** A draft among its country's next this many to be published is checked before published pages. */
const CHECK_QUEUE_DRAFT_SOON_RANK = 3;

/** The default nightly number when neither the admin page nor the config sets one. */
const NIGHTLY_CHECK_DEFAULT_PER_RUN = 5;

/** The most the admin page lets the nightly number be set to. */
const NIGHTLY_CHECK_MAX_PER_RUN = 20;

/**
 * Rough cost of one check in US dollars. Raised from 0.07 to 0.13 on 10 Dec 2026: the site's own spend log
 * (scripts/report-api-costs.php) showed $0.13 a page on the nightly runs of 8 to 10 Dec (5 pages for $0.65 to $0.77),
 * and about $0.14 across the 25 Singapore pages checked by hand on 9 Dec ($3.56). The old figure understated the
 * queue's cost by nearly half.
 */
const NIGHTLY_CHECK_COST_PER_PAGE = 0.13;

/** How many days back the admin page's "Recently checked" list looks. */
const CHECK_RECENT_DAYS = 14;

/**
 * The nightly number: the saved setting, else the config's PAGE_TEXT_CHECKS_PER_RUN, else 5. Returns the
 * number and where it came from ('setting', 'config' or 'default') so the admin page can say.
 */
function getNightlyCheckLimitInfo(PDO $pdo): array
{
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = 'nightly_check_per_run'");
        $stmt->execute();
        $saved = $stmt->fetchColumn();
        if ($saved !== false && ctype_digit((string) $saved)) {
            return ['limit' => min(NIGHTLY_CHECK_MAX_PER_RUN, (int) $saved), 'source' => 'setting'];
        }
    } catch (Throwable $e) {
        // The table is created by migration 041. Before it is applied, fall through to the config value.
    }
    if (defined('PAGE_TEXT_CHECKS_PER_RUN')) {
        return ['limit' => (int) PAGE_TEXT_CHECKS_PER_RUN, 'source' => 'config'];
    }
    return ['limit' => NIGHTLY_CHECK_DEFAULT_PER_RUN, 'source' => 'default'];
}

/** Save the nightly number (0 to NIGHTLY_CHECK_MAX_PER_RUN). 0 pauses the check. */
function setNightlyCheckLimit(PDO $pdo, int $limit): void
{
    if ($limit < 0 || $limit > NIGHTLY_CHECK_MAX_PER_RUN) {
        throw new InvalidArgumentException('The nightly number must be between 0 and ' . NIGHTLY_CHECK_MAX_PER_RUN . '.');
    }
    $pdo->prepare(
        "INSERT INTO app_settings (setting_key, setting_value) VALUES ('nightly_check_per_run', :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    )->execute(['v' => (string) $limit]);
}

/**
 * Record that a page's latest check has been dealt with. $outcome is 'fixed' (the text was changed to answer
 * it) or 'no_change' (the findings were read and the text left as it was). Stores the fingerprint of the page
 * text as it is now. Returns the check's findings count, or throws if the page has never been checked.
 */
function markCheckHandled(PDO $pdo, int $subjectId, string $outcome, string $note, string $by = 'claude-code'): int
{
    if (!in_array($outcome, ['fixed', 'no_change'], true)) {
        throw new InvalidArgumentException("Outcome must be 'fixed' or 'no_change'.");
    }
    $stmt = $pdo->prepare('SELECT intro, explanation, meta_title, meta_description FROM subjects WHERE id = :id');
    $stmt->execute(['id' => $subjectId]);
    $fields = $stmt->fetch();
    $check = getSubjectTextCheck($subjectId);
    if (!$fields || !$check) {
        throw new RuntimeException('That page has no stored check to answer.');
    }
    $pdo->prepare(
        'REPLACE INTO subject_check_handled (subject_id, handled_hash, check_checked_at, outcome, note, handled_by)
         VALUES (:sid, :hash, :checked, :outcome, :note, :by)'
    )->execute([
        'sid'     => $subjectId,
        'hash'    => textCheckHash($fields),
        'checked' => $check['checked_at'],
        'outcome' => $outcome,
        'note'    => $note === '' ? null : mb_substr($note, 0, 500),
        'by'      => $by,
    ]);
    return count($check['findings']);
}

/**
 * Work out the queue. $options:
 *   include_hidden  bool    also consider pages in countries not switched on
 *   sample          ?array  slugs: consider only these, and keep their listed order
 *
 * Returns:
 *   pages      every written page considered (before the sample filter, after the hidden filter)
 *   due        the queue in the order the nightly run takes it. Each row is the page's subject columns plus
 *              fields, reason, group, impressions, status, country_code, country_name, draft_rank, and for
 *              the admin page: subject_id
 *   hidden     [country_name, pages] for written pages skipped because their country is not switched on
 *   missing    sample slugs that matched no written page
 *   waiting    checked pages whose text still matches the check, with findings not yet handled
 *   recent     pages checked in the last CHECK_RECENT_DAYS days (newest first), with state handled, waiting, clean or
 *              text_changed, and queued_again
 *   handled    the 25 most recently handled pages
 */
function getTextCheckQueue(PDO $pdo, array $options = []): array
{
    $includeHidden = !empty($options['include_hidden']);
    $sample = $options['sample'] ?? null;

    // Current fingerprints of every source page, from the source check.
    $sourceHashes = $pdo->query('SELECT url, content_hash FROM sources WHERE content_hash IS NOT NULL')
        ->fetchAll(PDO::FETCH_KEY_PAIR);

    // A page's country is the country of its category: the category's jurisdiction, or that jurisdiction's
    // parent when the category sits on a state or region. LEFT JOINs keep a page whose category has no
    // country: it is treated as switched on, as every page was before the not-switched-on rule.
    $pageCountryJoins = "FROM subjects s
         LEFT JOIN subcategories sc ON sc.id = s.subcategory_id
         LEFT JOIN categories c ON c.id = sc.category_id
         LEFT JOIN jurisdictions j ON j.id = c.jurisdiction_id
         LEFT JOIN jurisdictions country ON country.id = COALESCE(j.parent_id, j.id)";
    $writtenPages = "s.status IN ('published', 'draft') AND COALESCE(s.explanation, '') <> ''";

    $pages = $pdo->query(
        "SELECT s.id, s.slug, s.name, s.status, s.intro, s.explanation, s.meta_title, s.meta_description,
                country.code AS country_code, country.name AS country_name
         $pageCountryJoins
         WHERE $writtenPages"
        . ($includeHidden ? '' : ' AND (country.id IS NULL OR country.is_active = 1)')
        . ' ORDER BY s.id'
    )->fetchAll();

    // Written pages left out because their country is not switched on yet, counted per country.
    $hidden = [];
    if (!$includeHidden) {
        $hidden = $pdo->query(
            "SELECT country.name AS country_name, COUNT(*) AS pages
             $pageCountryJoins
             WHERE $writtenPages AND country.is_active = 0
             GROUP BY country.id, country.name
             ORDER BY country.name"
        )->fetchAll();
    }

    // Draft rank: the position among a country's written drafts by id, which is the order the drip publishes
    // them in. $pages is already in id order.
    $rankCounter = [];
    foreach ($pages as $i => $page) {
        $pages[$i]['draft_rank'] = null;
        if ($page['status'] === 'draft') {
            $key = (string) $page['country_code'];
            $rankCounter[$key] = ($rankCounter[$key] ?? 0) + 1;
            $pages[$i]['draft_rank'] = $rankCounter[$key];
        }
    }

    // A fixed sample narrows the pages to the listed ones. Say which slugs matched nothing.
    $missing = [];
    $position = [];
    $considered = $pages;
    if ($sample !== null) {
        $position = array_flip($sample);
        $foundSlugs = array_column($pages, 'slug');
        $missing = array_values(array_diff($sample, $foundSlugs));
        $considered = array_values(array_filter($pages, fn($pg) => isset($position[$pg['slug']])));
    }

    // Records that a page's latest check has been dealt with.
    $handledByPage = [];
    foreach ($pdo->query('SELECT * FROM subject_check_handled')->fetchAll() as $row) {
        $handledByPage[(int) $row['subject_id']] = $row;
    }

    $due = [];
    $waiting = [];
    $recent = []; // every page with a check in the last CHECK_RECENT_DAYS days, whoever ran it (added 10 Dec 2026)
    foreach ($considered as $page) {
        $fields = [
            'intro'            => $page['intro'],
            'explanation'      => $page['explanation'],
            'meta_title'       => $page['meta_title'],
            'meta_description' => $page['meta_description'],
        ];
        $hash = textCheckHash($fields);
        $check = getSubjectTextCheck((int) $page['id']);
        $handled = $handledByPage[(int) $page['id']] ?? null;
        // Handled: the findings of THIS check were dealt with, and the text is still as it was left then.
        $isHandled = $check && $handled
            && $handled['check_checked_at'] === $check['checked_at']
            && $handled['handled_hash'] === $hash;

        $reason = null;
        if (!$check) {
            $reason = 'never_checked';
        } elseif ($check['text_hash'] !== $hash && !$isHandled) {
            $reason = 'text_changed';
        } else {
            // A source counts as changed only if this check recorded its fingerprint and the source check
            // has since seen a different one.
            foreach ($check['sources'] as $source) {
                if (!empty($source['hash']) && isset($sourceHashes[$source['url']])
                    && $sourceHashes[$source['url']] !== $source['hash']) {
                    $reason = 'source_changed';
                    break;
                }
            }
            if ($reason === null && strtotime($check['checked_at']) < time() - PAGE_TEXT_CHECK_MAX_AGE_DAYS * 86400) {
                $reason = 'due';
            }
        }

        // The state of a recently checked page, for the admin "Recently checked" list. A check run by hand
        // (a bulk run for a new country) shows here too, because it is read from the check itself.
        if ($check && strtotime($check['checked_at']) >= time() - CHECK_RECENT_DAYS * 86400) {
            if ($isHandled) {
                $state = 'handled';
            } elseif ($check['text_hash'] !== $hash) {
                $state = 'text_changed';
            } elseif (!$check['findings']) {
                $state = 'clean';
            } else {
                $state = 'waiting';
            }
            $recent[] = $page + ['check' => $check, 'state' => $state, 'queued_again' => $reason !== null];
        }

        if ($reason !== null) {
            $search = getSearchStatsForPath(subjectUrlById((int) $page['id']));
            $impressions = (int) ($search['impressions'] ?? 0);
            $draftSoon = $page['status'] === 'draft' && $page['draft_rank'] !== null
                && $page['draft_rank'] <= CHECK_QUEUE_DRAFT_SOON_RANK;
            if ($reason === 'source_changed') {
                $group = 0;
            } elseif ($reason === 'text_changed') {
                $group = 1;
            } elseif ($reason === 'due') {
                $group = 5;
            } elseif ($draftSoon) {
                $group = 2;
            } elseif ($page['status'] === 'published') {
                $group = 3;
            } else {
                $group = 4;
            }
            $due[] = $page + ['fields' => $fields, 'reason' => $reason, 'impressions' => $impressions, 'group' => $group];
        } elseif ($check && $check['text_hash'] === $hash && $check['findings'] && !$isHandled) {
            // Checked, the text is unchanged since, and there are findings nobody has dealt with.
            $waiting[] = $page + ['check' => $check];
        }
    }

    // A fixed sample is taken in its listed order. Otherwise: group, then within a group the page the
    // publishing order or search traffic says matters most, then name.
    if ($sample !== null) {
        usort($due, fn($a, $b) => $position[$a['slug']] <=> $position[$b['slug']]);
    } else {
        usort($due, function ($a, $b) {
            return [$a['group'], in_array($a['group'], [2, 4], true) ? $a['draft_rank'] : 0,
                    $b['impressions'], (string) $a['country_code'], $a['name']]
                <=> [$b['group'], in_array($b['group'], [2, 4], true) ? $b['draft_rank'] : 0,
                    $a['impressions'], (string) $b['country_code'], $b['name']];
        });
    }

    // Most recent check first.
    usort($recent, fn($a, $b) => strcmp($b['check']['checked_at'], $a['check']['checked_at']));

    // Findings waiting: oldest check first.
    usort($waiting, fn($a, $b) => strcmp($a['check']['checked_at'], $b['check']['checked_at']));

    $handledRows = $pdo->query(
        "SELECT h.*, s.name, s.slug, s.status,
                (SELECT country.code FROM categories c
                   JOIN subcategories sc ON sc.category_id = c.id
                   LEFT JOIN jurisdictions j ON j.id = c.jurisdiction_id
                   LEFT JOIN jurisdictions country ON country.id = COALESCE(j.parent_id, j.id)
                  WHERE sc.id = s.subcategory_id LIMIT 1) AS country_code
         FROM subject_check_handled h JOIN subjects s ON s.id = h.subject_id
         ORDER BY h.handled_at DESC LIMIT 25"
    )->fetchAll();

    return [
        'pages'   => $pages,
        'due'     => $due,
        'hidden'  => $hidden,
        'missing' => $missing,
        'waiting' => $waiting,
        'recent'  => $recent,
        'handled' => $handledRows,
    ];
}
