<?php
/**
 * Read-side queries used only by the admin pages.
 *
 * Kept apart from includes/functions.php because these deliberately see
 * everything, including draft and retired subjects and unpublished
 * facts, which the public pages must never show. Nothing here changes
 * data. Writes go through includes/fact-writer.php.
 */

require_once __DIR__ . '/functions.php';

/**
 * Intros shorter than this are flagged as short, on the subjects list and
 * the dashboard. Matches the house style (docs/house-style/core.md): one
 * sentence of 120 to 200 characters. Was 200, which flagged intros that
 * follow the house style.
 */
const SHORT_INTRO_CHARACTERS = 120;

/**
 * Every subject, whatever its status, with where it sits in the site and
 * a few numbers for the subjects list. Ordered the way the site's
 * navigation is: category, then subcategory, then subject.
 */
function getAdminSubjectList(): array
{
    $pdo = getDbConnection();
    return $pdo->query(
        "SELECT s.id, s.name, s.slug, s.status, s.intro, s.meta_title, s.meta_description,
                -- Explanation length in characters (column from migration 010).
                CHAR_LENGTH(COALESCE(s.explanation, '')) AS explanation_length,
                sc.name AS subcategory_name, c.name AS category_name, j.code AS country_code,
                -- Figures the public page actually shows (published facts only).
                (SELECT COUNT(*) FROM subject_facts sf
                 JOIN facts f ON f.id = sf.fact_id AND f.status = 'published'
                 WHERE sf.subject_id = s.id) AS published_facts,
                -- Facts this page owns, whatever their status.
                (SELECT COUNT(*) FROM facts f2 WHERE f2.primary_subject_id = s.id) AS owned_facts
         FROM subjects s
         JOIN subcategories sc ON sc.id = s.subcategory_id
         JOIN categories c ON c.id = sc.category_id
         JOIN jurisdictions j ON j.id = c.jurisdiction_id
         ORDER BY j.name, c.name, sc.name, s.name"
    )->fetchAll();
}

/**
 * One subject by id, whatever its status, with its category,
 * subcategory and country for the editor's heading and links.
 */
function getAdminSubject(int $subjectId): ?array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT s.*, sc.name AS subcategory_name, sc.slug AS subcategory_slug,
                c.name AS category_name, c.slug AS category_slug,
                j.id AS country_id, j.url_prefix AS country_prefix, j.name AS country_name,
                -- For {tax_year} and the house style file of the country.
                j.code AS country_code
         FROM subjects s
         JOIN subcategories sc ON sc.id = s.subcategory_id
         JOIN categories c ON c.id = sc.category_id
         JOIN jurisdictions j ON j.id = c.jurisdiction_id
         WHERE s.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $subjectId]);
    return $stmt->fetch() ?: null;
}

/**
 * Every fact linked to a subject page, in the page's order, whatever the
 * fact's status, so the editor can see drafts and retired facts too.
 *
 * Unlike getFactsForSubject() (the public version), `context` here is
 * always the fact's own context, and the page-specific override is
 * returned separately as context_override, because the editor needs to
 * know which one it's looking at.
 *
 *   is_primary   1 if this page owns the fact (only then is it editable
 *                here; shared facts are edited on their owner's page)
 *   owner_id / owner_name   the owning page
 *   linked_pages            how many pages show this fact in total
 */
function getAdminFactsForSubject(int $subjectId): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT f.*, sf.context_override,
                (f.primary_subject_id = sf.subject_id) AS is_primary,
                owner.id AS owner_id, owner.name AS owner_name,
                src.publisher AS source_name, src.url AS source_url,
                j.code AS jurisdiction_code, j.name AS jurisdiction_name,
                j.parent_id AS jurisdiction_parent_id,
                (SELECT COUNT(*) FROM subject_facts sf2 WHERE sf2.fact_id = f.id) AS linked_pages
         FROM subject_facts sf
         JOIN facts f ON f.id = sf.fact_id
         JOIN subjects owner ON owner.id = f.primary_subject_id
         LEFT JOIN sources src ON src.id = f.source_id
         JOIN jurisdictions j ON j.id = f.jurisdiction_id
         WHERE sf.subject_id = :sid
         ORDER BY sf.sort_order ASC, f.label ASC'
    );
    $stmt->execute(['sid' => $subjectId]);
    return $stmt->fetchAll();
}

/**
 * Every subcategory, with its category and country, for the "where does
 * this page go" choice when adding a subject. Ordered like the site.
 */
function getAdminSubcategoryOptions(): array
{
    $pdo = getDbConnection();
    return $pdo->query(
        'SELECT sc.id, sc.name, c.name AS category_name, j.name AS country_name
         FROM subcategories sc
         JOIN categories c ON c.id = sc.category_id
         JOIN jurisdictions j ON j.id = c.jurisdiction_id
         ORDER BY j.name, c.name, sc.name'
    )->fetchAll();
}

/**
 * A country and its nations/regions (e.g. United Kingdom, then Scotland,
 * Wales...), for the "applies to" choice when adding a fact. The country
 * itself comes first, since most figures are country-wide.
 */
function getJurisdictionOptions(int $countryId): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT id, name, parent_id FROM jurisdictions
         WHERE id = :cid OR parent_id = :cid2
         ORDER BY parent_id IS NOT NULL, name'
    );
    $stmt->execute(['cid' => $countryId, 'cid2' => $countryId]);
    return $stmt->fetchAll();
}

// ------------------------------------------------------------
// Dashboard (/admin/index.php)
// ------------------------------------------------------------

/**
 * Scheduled scripts the dashboard expects to see in cron_runs, with when
 * they're meant to run. A last run more than 8 days ago means the cron
 * job has stopped (the weekly ones would be a day late by then). Add new
 * cron scripts here.
 */
/**
 * Cron scripts that have been deleted. Their old runs stay in cron_runs, but the dashboard leaves them out.
 * draft-pages.php went when AI drafting was retired (5 December 2026).
 */
const ADMIN_RETIRED_CRON_SCRIPTS = ['draft-pages.php', 'run-polish-jobs.php'];

const ADMIN_EXPECTED_CRON_SCRIPTS = [
    'fetch-boe-rates.php'      => 'Daily 07:00',
    'check-sources.php'        => 'Daily 07:30',
    'fetch-search-console.php' => 'Daily 06:00',
    'check-page-text.php'      => 'Daily 05:30',
    'send-alerts.php'          => 'Daily 08:00',
    // Bank Rate watch: runs 13:00, 15:00 and 17:00 daily; acts only on MPC decision days.
    'check-bank-rate.php'      => 'Daily 13:00, 15:00, 17:00',
];

/**
 * How many days after its last start a script counts as stopped. The
 * default suits a weekly job (a day late by then); daily jobs get 2, so
 * one missed run shows up on the dashboard instead of going unnoticed
 * for over a week. A script not listed here uses the default.
 */
const ADMIN_CRON_STALE_DAYS = 8;
const ADMIN_CRON_STALE_DAYS_BY_SCRIPT = [
    'fetch-boe-rates.php'      => 2,
    'check-sources.php'        => 2,
    'fetch-search-console.php' => 2,
    'check-page-text.php'      => 2,
    'send-alerts.php'          => 2,
    'check-bank-rate.php'      => 2,
];

/** Days after which a script's last run counts as stale (see above). */
function cronStaleDays(string $script): int
{
    return ADMIN_CRON_STALE_DAYS_BY_SCRIPT[$script] ?? ADMIN_CRON_STALE_DAYS;
}

/**
 * Describe one script's latest run: when it started, and a state of
 * ok / error / running / stuck / stale / never, with a label and whether
 * it's a problem ('bad'). Used by the dashboard's Scheduled jobs table
 * and by the email alerts (includes/alerts.php), so both agree.
 *
 * $run is the script's row from getLatestCronRuns(), or NULL if it has
 * never run; $script picks the stale limit.
 */
function describeCronRun(?array $run, string $script = ''): array
{
    if ($run === null) {
        return ['started' => null, 'state' => 'never', 'label' => 'No runs recorded', 'bad' => true];
    }

    // The start-time column's name isn't fixed across environments, so
    // use whichever exists.
    $startedRaw = $run['started_at'] ?? $run['created_at'] ?? null;
    $started = $startedRaw ? strtotime($startedRaw) : null;
    $finished = !empty($run['finished_at']);
    $ageDays = $started ? (time() - $started) / 86400 : null;

    if (!$finished) {
        // Still marked as running more than an hour after starting means
        // it died without recording an outcome.
        $stuck = $started !== null && time() - $started > 3600;
        return ['started' => $started, 'state' => $stuck ? 'stuck' : 'running',
                'label' => $stuck ? 'Didn\'t finish' : 'Running now', 'bad' => $stuck];
    }
    if ($ageDays !== null && $ageDays > cronStaleDays($script)) {
        // The schedule has stopped.
        return ['started' => $started, 'state' => 'stale',
                'label' => 'Last run ' . floor($ageDays) . ' days ago', 'bad' => true];
    }
    $ok = ($run['status'] ?? '') === 'ok';
    return ['started' => $started, 'state' => $ok ? 'ok' : 'error',
            'label' => $ok ? 'OK' : 'Problem', 'bad' => !$ok];
}

/**
 * The latest cron_runs row for each script, keyed by script name. Uses
 * SELECT * so it works whatever the start-time column is called; the
 * dashboard reads started_at or created_at, whichever exists.
 */
function getLatestCronRuns(): array
{
    $pdo = getDbConnection();
    $rows = $pdo->query(
        'SELECT cr.*
         FROM cron_runs cr
         JOIN (SELECT script, MAX(id) AS latest_id FROM cron_runs GROUP BY script) latest
              ON latest.latest_id = cr.id
         ORDER BY cr.script'
    )->fetchAll();

    $runs = [];
    foreach ($rows as $row) {
        $runs[$row['script']] = $row;
    }
    return $runs;
}

/**
 * Headline numbers for the dashboard, in one query. "Short intro" uses
 * SHORT_INTRO_CHARACTERS, the same guide as the subjects list.
 */
function getDashboardCounts(): array
{
    $pdo = getDbConnection();
    return $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM subjects WHERE status = 'published') AS published_subjects,
            (SELECT COUNT(*) FROM subjects WHERE status = 'draft') AS draft_subjects,
            (SELECT COUNT(*) FROM facts WHERE status = 'published') AS published_facts,
            (SELECT COUNT(*) FROM facts WHERE status = 'draft') AS draft_facts,
            (SELECT COUNT(DISTINCT source_id) FROM facts WHERE status = 'published') AS sources_used,
            (SELECT COUNT(*) FROM subjects
             WHERE status = 'published' AND CHAR_LENGTH(COALESCE(intro, '')) < " . SHORT_INTRO_CHARACTERS . ") AS short_intros,
            (SELECT COUNT(*) FROM subjects
             WHERE status = 'published' AND COALESCE(explanation, '') = '') AS no_explanation"
    )->fetch();
}

/**
 * Content counts per country for the dashboard's "Content by country" table (added 11 Dec 2026, so the count Richard
 * used to ask for in chat is always on the page and always current: it is worked out live on every load).
 * One row per country (top-level jurisdictions with a URL prefix), in id order:
 *   pages_published / pages_total  fact pages (subjects; retired ones are not counted in either number)
 *   terms_published / terms_total  glossary terms; terms_pages = terms whose own page has been released
 *   articles_released / articles_total  guides (article_templates); released = released_at is set
 * Each count is its own small subquery, so a country with nothing of one kind shows 0 and the others cannot
 * multiply each other the way joined counts would.
 */
function getContentCountsByCountry(): array
{
    $pdo = getDbConnection();
    return $pdo->query(
        "SELECT j.id, j.code, j.name, j.is_active,
            (SELECT COUNT(*) FROM subjects s JOIN subcategories sc ON sc.id = s.subcategory_id
                JOIN categories c ON c.id = sc.category_id
                WHERE c.jurisdiction_id = j.id AND s.status = 'published') AS pages_published,
            (SELECT COUNT(*) FROM subjects s JOIN subcategories sc ON sc.id = s.subcategory_id
                JOIN categories c ON c.id = sc.category_id
                WHERE c.jurisdiction_id = j.id AND s.status IN ('published', 'draft')) AS pages_total,
            (SELECT COUNT(*) FROM glossary_terms t
                WHERE t.jurisdiction_id = j.id AND t.status = 'published') AS terms_published,
            (SELECT COUNT(*) FROM glossary_terms t WHERE t.jurisdiction_id = j.id) AS terms_total,
            (SELECT COUNT(*) FROM glossary_terms t
                WHERE t.jurisdiction_id = j.id AND t.page_released_at IS NOT NULL) AS terms_pages,
            (SELECT COUNT(*) FROM article_templates a
                WHERE a.jurisdiction_id = j.id AND a.released_at IS NOT NULL) AS articles_released,
            (SELECT COUNT(*) FROM article_templates a WHERE a.jurisdiction_id = j.id) AS articles_total
         FROM jurisdictions j
         WHERE j.parent_id IS NULL AND j.url_prefix IS NOT NULL
         ORDER BY j.name"
    )->fetchAll();
}

/**
 * The most recent real value changes across the whole site, newest
 * first, with how each was made (manual, import, pipeline).
 */
function getRecentFactChanges(int $limit = 10): array
{
    $pdo = getDbConnection();
    return $pdo->query(
        "SELECT fh.old_value, fh.old_value_numeric, fh.new_value, fh.new_value_numeric,
                fh.change_source, fh.changed_at,
                f.label, f.unit, f.value_type, f.primary_subject_id
         FROM fact_history fh
         JOIN facts f ON f.id = fh.fact_id
         WHERE fh.old_value IS NOT NULL
         ORDER BY fh.changed_at DESC, fh.id DESC
         LIMIT " . (int) $limit
    )->fetchAll();
}

// ------------------------------------------------------------
// Search Console (migration 011, filled by
// scripts/fetch-search-console.php). All for the latest 28-day period.
// ------------------------------------------------------------

/**
 * Site totals for the period, or NULL if there's no data yet. Position
 * is the average weighted by impressions, as Search Console shows it.
 */
function getSearchTotals(): ?array
{
    $pdo = getDbConnection();
    $row = $pdo->query(
        'SELECT COUNT(*) AS pages, SUM(clicks) AS clicks, SUM(impressions) AS impressions,
                SUM(position * impressions) / NULLIF(SUM(impressions), 0) AS position,
                MIN(period_start) AS period_start, MAX(period_end) AS period_end, MAX(fetched_at) AS fetched_at
         FROM search_console_pages'
    )->fetch();
    return ($row && (int) $row['pages'] > 0) ? $row : null;
}

/** The pages with the most impressions in the period. */
function getTopSearchPages(int $limit = 10): array
{
    $pdo = getDbConnection();
    return $pdo->query(
        'SELECT page_path, clicks, impressions, ctr, position
         FROM search_console_pages
         ORDER BY impressions DESC, clicks DESC
         LIMIT ' . (int) $limit
    )->fetchAll();
}

/** One page's figures for the period (by its path, e.g. /uk/tax/...), or NULL. */
function getSearchStatsForPath(string $path): ?array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT * FROM search_console_pages WHERE page_path = :path');
    $stmt->execute(['path' => $path]);
    return $stmt->fetch() ?: null;
}

/** The searches that showed a page most often in the period. */
function getTopQueriesForPath(string $path, int $limit = 10): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT query, clicks, impressions, position
         FROM search_console_queries
         WHERE page_path = :path
         ORDER BY impressions DESC
         LIMIT ' . (int) $limit
    );
    $stmt->execute(['path' => $path]);
    return $stmt->fetchAll();
}

/**
 * Names of the category and subcategory pages, keyed by their public path
 * (e.g. /uk/savings/nsandi/), for the dashboard's Google search table: Google
 * lists these pages too, but they are not subjects. Each value is
 * ['name' => ..., 'country_code' => ...]. The name is the page's own name,
 * the same as its heading and <title> on the public site, so every page is
 * named the same way everywhere.
 */
function getAdminListingNamesByPath(): array
{
    $pdo = getDbConnection();
    $names = [];

    foreach ($pdo->query(
        'SELECT c.slug, c.name, j.url_prefix, j.code
         FROM categories c JOIN jurisdictions j ON j.id = c.jurisdiction_id'
    )->fetchAll() as $row) {
        $names[categoryUrl((string) $row['url_prefix'], $row['slug'])] = ['name' => $row['name'], 'country_code' => $row['code']];
    }

    foreach ($pdo->query(
        'SELECT sc.slug, sc.name, c.slug AS category_slug, j.url_prefix, j.code
         FROM subcategories sc
         JOIN categories c ON c.id = sc.category_id
         JOIN jurisdictions j ON j.id = c.jurisdiction_id'
    )->fetchAll() as $row) {
        $names[subcategoryUrl((string) $row['url_prefix'], $row['category_slug'], $row['slug'])] = ['name' => $row['name'], 'country_code' => $row['code']];
    }

    return $names;
}

/**
 * Pages without an explanation: published and draft subjects with no explanation text,
 * most-searched first (Google impressions in the last 28 days), then published before draft,
 * then by name. Each row has impressions and published_facts. Used by the dashboard's list of
 * pages without an explanation.
 */
function getWritingQueue(): array
{
    $pdo = getDbConnection();
    $rows = $pdo->query(
        "SELECT s.id, s.name, s.status,
                (SELECT COUNT(*) FROM subject_facts sf
                 JOIN facts f ON f.id = sf.fact_id AND f.status = 'published'
                 WHERE sf.subject_id = s.id) AS published_facts
         FROM subjects s
         WHERE s.status IN ('published', 'draft') AND COALESCE(s.explanation, '') = ''"
    )->fetchAll();

    // Impressions by page path. Paths are built in PHP (subjectUrlById),
    // so they're matched here rather than joined in SQL.
    $impressions = $pdo->query('SELECT page_path, impressions FROM search_console_pages')
        ->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach ($rows as &$row) {
        $row['path'] = subjectUrlById((int) $row['id']);
        $row['impressions'] = (int) ($impressions[$row['path']] ?? 0);
    }
    unset($row);

    usort($rows, fn($a, $b) => [$b['impressions'], $a['status'] !== 'published', $a['name']]
        <=> [$a['impressions'], $b['status'] !== 'published', $b['name']]);
    return $rows;
}

/**
 * A subject's latest AI text check (subject_text_checks, migration 013),
 * with findings and sources decoded, or NULL if it's never been checked.
 */
function getSubjectTextCheck(int $subjectId): ?array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT * FROM subject_text_checks WHERE subject_id = :sid');
    $stmt->execute(['sid' => $subjectId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['findings'] = json_decode((string) $row['findings'], true) ?: [];
    $row['sources'] = json_decode((string) $row['sources'], true) ?: [];
    return $row;
}

/**
 * Each subject's country code (GB, AU...) by subject id, for showing a flag beside a page in admin lists that only
 * hold the subject's id (the Review page's fact and overlap rows). One small query, cached for the request.
 *
 * @return array<int,string> subject id => jurisdictions.code
 */
function getCountryCodesBySubjectId(): array
{
    static $codes = null;
    if ($codes === null) {
        $codes = [];
        $rows = getDbConnection()->query(
            'SELECT s.id, j.code
             FROM subjects s
             JOIN subcategories sc ON sc.id = s.subcategory_id
             JOIN categories c ON c.id = sc.category_id
             JOIN jurisdictions j ON j.id = c.jurisdiction_id'
        )->fetchAll();
        foreach ($rows as $row) {
            $codes[(int) $row['id']] = (string) $row['code'];
        }
    }
    return $codes;
}
