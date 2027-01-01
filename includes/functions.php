<?php
require_once __DIR__ . '/../config/database.php';
// {fact:key} and {tax_year} in page text, filled in on display (see that file).
require_once __DIR__ . '/placeholders.php';
require_once __DIR__ . '/icons-helper.php';
// The header's country switcher (uses flag() and icon()).
require_once __DIR__ . '/country-switcher.php';
// The glossary: term lookups and the auto-linker that renderExplanation() calls (migration 044).
require_once __DIR__ . '/glossary.php';
require_once __DIR__ . '/articles.php';

/*
 * Read-side functions for the public site and admin pages.
 *
 * Anything that CHANGES facts lives in includes/fact-writer.php, so the
 * history and verification rules are enforced in one place.
 *
 * Fact queries join `sources` and alias its columns back to source_name
 * and source_url, the names the templates used before migration 009, so
 * existing template code keeps working.
 */

/**
 * The columns every public fact query selects: the fact, its source, and
 * its jurisdiction (so nation-specific facts can be labelled).
 */
const FACT_SELECT_COLUMNS = '
    f.*,
    src.publisher AS source_name,
    src.url AS source_url,
    j.code AS jurisdiction_code,
    j.name AS jurisdiction_name,
    j.parent_id AS jurisdiction_parent_id
';

/**
 * Fetch a single published fact by its fact_key. Used by the (currently
 * dormant) article placeholder renderer below.
 */
function getFactByKey(string $key): ?array
{
    static $cache = [];

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT ' . FACT_SELECT_COLUMNS . '
         FROM facts f
         LEFT JOIN sources src ON src.id = f.source_id
         JOIN jurisdictions j ON j.id = f.jurisdiction_id
         WHERE f.fact_key = :key AND f.status = \'published\'
         LIMIT 1'
    );
    $stmt->execute(['key' => $key]);
    $fact = $stmt->fetch() ?: null;

    $cache[$key] = $fact;
    return $fact;
}

/**
 * Format a fact's value for display, with its unit.
 *
 * value_display always wins if set. Otherwise numbers are formatted from
 * value_numeric with thousands separators and no trailing zeros, and the
 * unit is placed by type:
 *   £ $ € R S$ before the number, e.g. £125,000 (R is the South African rand, added 4 Dec 2026; S$ is the Singapore dollar, added 5 Dec 2026)
 *   %       straight after, e.g. 4.25%
 *   others  after a space, e.g. 5 years
 * Text values are shown as entered. Returns plain text, so escape it.
 */
function formatFactValue(array $fact): string
{
    if (!empty($fact['value_display'])) {
        return $fact['value_display'];
    }

    $unit = (string) ($fact['unit'] ?? '');
    $type = $fact['value_type'] ?? 'text';

    if ($type === 'date') {
        $time = strtotime($fact['value']);
        return $time ? date('j F Y', $time) : $fact['value'];
    }

    if ($fact['value_numeric'] === null || $type === 'text') {
        return $unit !== '' ? $fact['value'] . ' ' . $unit : $fact['value'];
    }

    // DECIMAL(18,4) comes back as e.g. '4.2500', so count only the
    // decimal places that are actually used.
    $numeric = (string) $fact['value_numeric'];
    $fraction = strpos($numeric, '.') !== false ? rtrim(substr($numeric, strpos($numeric, '.') + 1), '0') : '';
    $number = number_format((float) $numeric, strlen($fraction));

    if (in_array($unit, ['£', '$', '€', 'R', 'S$'], true)) {
        // Money with pence always shows two decimal places, so £241.30
        // doesn't display as £241.3. Whole amounts stay as £12,570,
        // unless the figure was entered with pence (e.g. '8.00' next to
        // '7.55'), in which case the pence are kept.
        if ($fraction !== '' || strpos((string) $fact['value'], '.') !== false) {
            $number = number_format((float) $numeric, 2);
        }
        return $unit . $number;
    }
    if ($unit === '%') {
        return $number . '%';
    }
    return $unit !== '' ? $number . ' ' . $unit : $number;
}

/**
 * True when a fact applies to a sub-region (e.g. Scotland) rather than a
 * whole country, so pages can label it.
 */
function isRegionalFact(array $fact): bool
{
    return !empty($fact['jurisdiction_parent_id']);
}

function getFactsByKeys(array $keys): array
{
    if (empty($keys)) {
        return [];
    }

    $pdo = getDbConnection();
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $stmt = $pdo->prepare(
        'SELECT ' . FACT_SELECT_COLUMNS . "
         FROM facts f
         LEFT JOIN sources src ON src.id = f.source_id
         JOIN jurisdictions j ON j.id = f.jurisdiction_id
         WHERE f.fact_key IN ($placeholders) AND f.status = 'published'"
    );
    $stmt->execute($keys);
    return $stmt->fetchAll();
}

// ------------------------------------------------------------
// Countries
//
// Every public URL starts with a country prefix (/uk/...), taken from
// jurisdictions.url_prefix. Only countries marked is_active are live.
// ------------------------------------------------------------

/**
 * Live countries, i.e. top-level jurisdictions with a URL prefix.
 */
function getActiveCountries(): array
{
    static $countries = null;

    if ($countries === null) {
        $pdo = getDbConnection();
        // Alphabetical: every list of countries (home cards, header dropdown, legal pages, search) follows this order.
        $countries = $pdo->query(
            'SELECT * FROM jurisdictions
             WHERE parent_id IS NULL AND url_prefix IS NOT NULL AND is_active = 1
             ORDER BY name ASC'
        )->fetchAll();
    }

    return $countries;
}

function getCountryByPrefix(string $prefix): ?array
{
    foreach (getActiveCountries() as $country) {
        if ($country['url_prefix'] === $prefix) {
            return $country;
        }
    }
    return null;
}

/**
 * The country used when a URL doesn't say which one: the home page
 * redirect, the old pre-country URLs, and admin pages. It's the first
 * live country, which is the UK.
 */
function getDefaultCountry(): ?array
{
    // The first country added (the UK), not the first in the alphabetical list: old addresses with no country in them
    // were UK pages and must keep redirecting there.
    $countries = getActiveCountries();
    usort($countries, fn($a, $b) => (int) $a['id'] <=> (int) $b['id']);
    return $countries[0] ?? null;
}

// ------------------------------------------------------------
// Country wording
//
// The words used to talk about each country in page copy, keyed by the
// jurisdiction's ISO code. Kept here rather than in the database because
// it's sentence wording, not data, and it only changes when a new country
// is added. A country missing from this list still works: the helpers
// below fall back to its name from the jurisdictions table.
//
//   short     - how it reads mid-sentence ("covers the UK and Canada")
//   adjective - how it reads before a noun ("UK personal finance")
//   sources   - examples of the official sources its figures come from,
//               used on the About page once that country is live
//   not_licensed      - finishes "In particular, it is not ..." on the
//                       Disclaimer: the country's financial licence
//   privacy_regulator - who a visitor can complain to, on the Privacy page
//
//   time_zones - a JavaScript regular expression (source only) matching the
//               device time zones that mean this country, for the suggestion
//               on "/". No two countries may match the same zone.
//
// Every live country needs all of these and a flag file
// (public/assets/img/flags/<code>.svg). The home page reports what is missing
// and scripts/check-site.php fails on it. Full steps for a new country:
// docs/new-country-checklist.md.
// ------------------------------------------------------------

const COUNTRY_WORDING = [
    'GB' => [
        'short'     => 'the UK',
        'adjective' => 'UK',
        'sources'   => 'GOV.UK, HMRC, the Scottish and Welsh governments and NS&I',
        'not_licensed' => 'authorised or regulated by the Financial Conduct Authority (UK)',
        'privacy_regulator' => "the Information Commissioner's Office in the UK",
        'time_zones' => '^(Europe/(London|Belfast)|GB)$',
    ],
    'US' => [
        'short'     => 'the US',
        'adjective' => 'US',
        'sources'   => 'the IRS, the Social Security Administration and the Federal Reserve',
        'not_licensed' => 'a registered investment adviser or broker-dealer (US)',
        'privacy_regulator' => 'your state attorney general or the Federal Trade Commission in the US',
        'time_zones' => '^(US/|Pacific/Honolulu$|America/(New_York|Chicago|Denver|Los_Angeles|Phoenix|Anchorage|Detroit|Boise|Juneau|Sitka|Nome|Adak|Yakutat|Metlakatla|Menominee|Indianapolis|Louisville|Indiana/|Kentucky/|North_Dakota/))',
    ],
    'CA' => [
        'short'     => 'Canada',
        'adjective' => 'Canadian',
        'sources'   => 'the Canada Revenue Agency, Employment and Social Development Canada and the Bank of Canada',
        'not_licensed' => 'registered with any provincial or territorial securities regulator (Canada)',
        'privacy_regulator' => 'the Office of the Privacy Commissioner of Canada',
        'time_zones' => '^(Canada/|America/(Toronto|Montreal|Vancouver|Edmonton|Winnipeg|Halifax|St_Johns|Regina|Swift_Current|Moncton|Glace_Bay|Goose_Bay|Whitehorse|Dawson|Dawson_Creek|Fort_Nelson|Creston|Yellowknife|Inuvik|Cambridge_Bay|Rankin_Inlet|Resolute|Iqaluit|Thunder_Bay|Nipigon|Rainy_River|Atikokan|Blanc-Sablon)$)',
    ],
    'AU' => [
        'short'     => 'Australia',
        'adjective' => 'Australian',
        'sources'   => 'the Australian Taxation Office, Services Australia and the Reserve Bank of Australia',
        'not_licensed' => 'the holder of an Australian financial services licence (Australia)',
        'privacy_regulator' => 'the Office of the Australian Information Commissioner',
        'time_zones' => '^Australia/',
    ],
    'NZ' => [
        'short'     => 'New Zealand',
        'adjective' => 'New Zealand',
        'sources'   => 'Inland Revenue, Work and Income and the Reserve Bank of New Zealand',
        'not_licensed' => 'a licensed financial advice provider (New Zealand)',
        'privacy_regulator' => 'the Office of the Privacy Commissioner in New Zealand',
        'time_zones' => '^(Pacific/(Auckland|Chatham)|NZ)$',
    ],
    // Ireland (the Republic). Planned, not live: there is no IE jurisdiction row yet (docs/content-maps/ie-content-map.md).
    // The wording is provisional until Richard approves the plan and docs/house-style/ie.md. Revenue is the
    // Revenue Commissioners, which its own pages call "Revenue". Interest rates are the ECB's, not a national bank's.
    'IE' => [
        'short'     => 'Ireland',
        'adjective' => 'Irish',
        'sources'   => 'Revenue, the Department of Social Protection and the European Central Bank',
        'not_licensed' => 'authorised or regulated by the Central Bank of Ireland (Ireland)',
        'privacy_regulator' => 'the Data Protection Commission in Ireland',
        'time_zones' => '^(Europe/Dublin|Eire)$',
    ],
    // South Africa. Planned, not live: there is no ZA jurisdiction row until migration 050 (plan:
    // docs/content-maps/za-content-map.md, style: docs/house-style/za.md). SARS is the South African Revenue Service.
    // Interest rates are set by the South African Reserve Bank, but the planned sources name the three bodies most pages use.
    'ZA' => [
        'short'     => 'South Africa',
        'adjective' => 'South African',
        'sources'   => 'SARS, the Department of Employment and Labour and SASSA',
        'not_licensed' => 'a financial services provider licensed by the Financial Sector Conduct Authority (South Africa)',
        'privacy_regulator' => 'the Information Regulator in South Africa',
        'time_zones' => '^Africa/Johannesburg$',
    ],
    // Singapore. Planned, not live: there is no SG jurisdiction row until migration 054 (plan:
    // docs/content-maps/sg-content-map.md, style: docs/house-style/sg.md). IRAS is the Inland Revenue Authority of Singapore.
    'SG' => [
        'short'     => 'Singapore',
        'adjective' => 'Singapore',
        'sources'   => 'IRAS, the CPF Board and the Ministry of Manpower',
        'not_licensed' => 'a financial adviser licensed by, or exempt from licensing by, the Monetary Authority of Singapore (Singapore)',
        'privacy_regulator' => 'the Personal Data Protection Commission in Singapore',
        'time_zones' => '^(Asia/Singapore|Singapore)$',
    ],
];

/**
 * "UK", "Canadian", "Australian"... for phrases like "UK personal finance".
 * Falls back to the country's full name if it has no wording entry yet.
 */
function countryAdjective(array $country): string
{
    return COUNTRY_WORDING[$country['code']]['adjective'] ?? $country['name'];
}

/**
 * "the UK", "Canada"... for use mid-sentence.
 */
function countryShortName(array $country): string
{
    return COUNTRY_WORDING[$country['code']]['short'] ?? $country['name'];
}

/**
 * Example official sources for a country, or '' if none are listed.
 */
function countrySourceExamples(array $country): string
{
    return COUNTRY_WORDING[$country['code']]['sources'] ?? '';
}

/** What every live country must have: the COUNTRY_WORDING keys above. */
const COUNTRY_DETAIL_KEYS = ['short', 'adjective', 'sources', 'not_licensed', 'privacy_regulator', 'time_zones'];

/** Which of those a country lacks, plus 'flag' if it has no flag file. Empty when complete. */
function countryMissingDetails(array $country): array
{
    $details = COUNTRY_WORDING[$country['code']] ?? [];
    $missing = array_values(array_filter(COUNTRY_DETAIL_KEYS, fn($key) => ($details[$key] ?? '') === ''));
    // flag() returns '' when there is no file for the code.
    if (flag($country['code']) === '') {
        $missing[] = 'flag';
    }
    return $missing;
}

/**
 * One country detail from COUNTRY_WORDING (not_licensed, privacy_regulator, time_zones) for every live country that has it, keyed by
 * URL prefix, in the order the countries are listed.
 */
function countryDetails(string $key): array
{
    $out = [];
    foreach (getActiveCountries() as $country) {
        $value = COUNTRY_WORDING[$country['code']][$key] ?? '';
        if ($value !== '') {
            $out[$country['url_prefix']] = $value;
        }
    }
    return $out;
}

/**
 * Joins words as a readable list: "A", "A and B", "A, B and C".
 * (No Oxford comma, to match the site's UK house style.)
 */
function joinWithAnd(array $items): string
{
    $items = array_values($items);
    if (count($items) <= 1) {
        return $items[0] ?? '';
    }
    $last = array_pop($items);
    return implode(', ', $items) . ' and ' . $last;
}

// ------------------------------------------------------------
// Category > Subcategory > Subject hierarchy
// ------------------------------------------------------------

/**
 * A country's categories, for the navigation and its home page.
 */
function getCategoriesForCountry(int $countryId): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE jurisdiction_id = :jid ORDER BY name ASC');
    $stmt->execute(['jid' => $countryId]);
    return $stmt->fetchAll();
}

/**
 * Category slugs are unique per country (migration 001), so the lookup
 * needs the country as well as the slug.
 */
function getCategoryBySlug(int $countryId, string $slug): ?array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT * FROM categories WHERE jurisdiction_id = :jid AND slug = :slug LIMIT 1'
    );
    $stmt->execute(['jid' => $countryId, 'slug' => $slug]);
    return $stmt->fetch() ?: null;
}

function getSubcategoriesByCategoryId(int $categoryId): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT * FROM subcategories WHERE category_id = :cid ORDER BY name ASC');
    $stmt->execute(['cid' => $categoryId]);
    return $stmt->fetchAll();
}

/**
 * A subcategory slug is only unique within its category, and a category
 * slug only within its country, so all three are needed.
 */
function getSubcategoryBySlug(int $countryId, string $categorySlug, string $subcategorySlug): ?array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT sc.*, c.name AS category_name, c.slug AS category_slug
         FROM subcategories sc
         JOIN categories c ON c.id = sc.category_id
         WHERE c.jurisdiction_id = :jid AND c.slug = :cslug AND sc.slug = :scslug
         LIMIT 1'
    );
    $stmt->execute(['jid' => $countryId, 'cslug' => $categorySlug, 'scslug' => $subcategorySlug]);
    return $stmt->fetch() ?: null;
}

/**
 * Published subjects only, so draft and retired pages never appear in
 * listings or navigation.
 */
function getSubjectsBySubcategoryId(int $subcategoryId): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        "SELECT * FROM subjects
         WHERE subcategory_id = :scid AND status = 'published'
         ORDER BY name ASC"
    );
    $stmt->execute(['scid' => $subcategoryId]);
    return $stmt->fetchAll();
}

/**
 * How each of a country's pages did in Google search over the latest 28 days, keyed by site path, from the table that
 * scripts/fetch-search-console.php refreshes daily. Only pages Google has shown are listed, best first: most clicks,
 * then most impressions (how often the page appeared in results), because a young site has few clicks to go on.
 */
function getSearchedPaths(string $countryPrefix): array
{
    $stmt = getDbConnection()->prepare(
        'SELECT page_path FROM search_console_pages
         WHERE page_path LIKE :prefix AND impressions > 0
         ORDER BY clicks DESC, impressions DESC, page_path'
    );
    $stmt->execute(['prefix' => '/' . $countryPrefix . '/%']);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Subject slugs are globally unique (see schema), so the slug alone
 * finds the subject, whatever category and subcategory the URL named.
 * The fact page then redirects to the subject's real address, which is
 * how a subject that moves subcategory keeps its old links working.
 *
 * Joins up through subcategory, category and country for breadcrumbs
 * and for building that address. Returns the subject whatever its
 * status. The fact page decides what to do with draft (404) and
 * retired (410) subjects.
 */
function getSubjectBySlug(string $slug): ?array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT s.*, sc.name AS subcategory_name, sc.slug AS subcategory_slug,
                c.name AS category_name, c.slug AS category_slug,
                j.url_prefix AS country_prefix, j.is_active AS country_active
         FROM subjects s
         JOIN subcategories sc ON sc.id = s.subcategory_id
         JOIN categories c ON c.id = sc.category_id
         JOIN jurisdictions j ON j.id = c.jurisdiction_id
         WHERE s.slug = :slug
         LIMIT 1'
    );
    $stmt->execute(['slug' => $slug]);
    return $stmt->fetch() ?: null;
}

/**
 * All published facts shown on a subject page, in the page's own order
 * (subject_facts.sort_order). Fact pages show every fact here, with no
 * rotation or randomisation.
 *
 * Because a fact can appear on several pages, each row also says:
 *   is_primary          1 if this page owns the fact
 *   owner_name / _slug  the owning page, for "more on this" links
 *   context             the page-specific context if there is one,
 *                       otherwise the fact's own context
 */
function getFactsForSubject(int $subjectId): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        // f.* already includes `context`. The COALESCE below comes later in
        // the column list, so it's the value PDO keeps for 'context'.
        'SELECT ' . FACT_SELECT_COLUMNS . ',
                COALESCE(sf.context_override, f.context) AS context,
                (f.primary_subject_id = sf.subject_id) AS is_primary,
                owner.name AS owner_name,
                owner.slug AS owner_slug,
                owner.status AS owner_status
         FROM subject_facts sf
         JOIN facts f ON f.id = sf.fact_id
         JOIN subjects owner ON owner.id = f.primary_subject_id
         LEFT JOIN sources src ON src.id = f.source_id
         JOIN jurisdictions j ON j.id = f.jurisdiction_id
         WHERE sf.subject_id = :sid AND f.status = \'published\'
         ORDER BY sf.sort_order ASC, f.label ASC'
    );
    $stmt->execute(['sid' => $subjectId]);
    return $stmt->fetchAll();
}

/**
 * Recorded value changes for the facts on a subject page, newest first.
 * Powers the page's "What's changed" section. Only real changes are
 * included (rows with an old value), not the baseline rows written when
 * a fact was first created.
 */
function getRecentChangesForSubject(int $subjectId, int $limit = 12): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        "SELECT fh.old_value, fh.old_value_numeric, fh.new_value, fh.new_value_numeric,
                COALESCE(fh.effective_from, DATE(fh.changed_at)) AS changed_on,
                f.label, f.unit, f.value_type
         FROM fact_history fh
         JOIN facts f ON f.id = fh.fact_id AND f.status = 'published'
         JOIN subject_facts sf ON sf.fact_id = f.id AND sf.subject_id = :sid
         WHERE fh.old_value IS NOT NULL
           -- Skip rows where nothing actually changed (for example a monthly
           -- Bank of England check that came back the same), which would
           -- otherwise read as a rise or fall between two identical figures.
           AND fh.old_value <> fh.new_value
           AND NOT (fh.old_value_numeric IS NOT NULL
                    AND fh.new_value_numeric IS NOT NULL
                    AND fh.old_value_numeric = fh.new_value_numeric)
         ORDER BY changed_on DESC, fh.id DESC
         LIMIT " . (int) $limit
    );
    $stmt->execute(['sid' => $subjectId]);
    return $stmt->fetchAll();
}

/**
 * Format the old or new side of a history row the same way the fact
 * itself is displayed (e.g. 8.75%, £187.18). $side is 'old' or 'new'.
 */
function formatHistoryValue(array $change, string $side): string
{
    return formatFactValue([
        'value'         => $change[$side . '_value'],
        'value_numeric' => $change[$side . '_value_numeric'],
        'value_type'    => $change['value_type'],
        'unit'          => $change['unit'],
        'value_display' => null,
    ]);
}

/**
 * "rose", "fell" or "changed" for a history row: the direction in words for figures that are numbers, "changed" for
 * everything else. One place for the wording, used by the subject page timeline, the Recent changes page and its feed.
 */
function changeVerb(array $change): string
{
    if ($change['old_value_numeric'] !== null && $change['new_value_numeric'] !== null) {
        return (float) $change['new_value_numeric'] > (float) $change['old_value_numeric'] ? 'rose' : 'fell';
    }
    return 'changed';
}

/**
 * Recent recorded value changes for one country, newest first, for the Recent changes page and its feed.
 *
 * Each change is listed once, under the page that owns the figure (facts.primary_subject_id), and only if that page
 * is published, so a hidden draft's figures never show. The filter is the same as getRecentChangesForSubject(): a
 * first recorded value, an unchanged re-check, or a change that left the number the same is not a change. A change
 * dated in the future is left out until its date arrives. The window is the last 12 months, but never fewer than
 * the 20 most recent changes (so a quiet country still shows something), and never more than $limit.
 */
function getRecentChangesForCountry(int $countryId, int $limit = 100): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        "SELECT fh.id AS history_id, fh.old_value, fh.old_value_numeric, fh.new_value, fh.new_value_numeric,
                COALESCE(fh.effective_from, DATE(fh.changed_at)) AS changed_on,
                GREATEST(COALESCE(fh.effective_from, DATE(fh.changed_at)), DATE(fh.changed_at)) AS recorded_on,
                f.label, f.unit, f.value_type,
                s.name AS subject_name, s.slug AS subject_slug,
                sc.slug AS subcategory_slug, c.slug AS category_slug, j.url_prefix AS country_prefix
         FROM fact_history fh
         JOIN facts f ON f.id = fh.fact_id AND f.status = 'published'
         JOIN subjects s ON s.id = f.primary_subject_id AND s.status = 'published'
         JOIN subcategories sc ON sc.id = s.subcategory_id
         JOIN categories c ON c.id = sc.category_id
         JOIN jurisdictions j ON j.id = c.jurisdiction_id AND j.parent_id IS NULL
         WHERE j.id = :country
           AND fh.old_value IS NOT NULL
           AND fh.old_value <> fh.new_value
           AND NOT (fh.old_value_numeric IS NOT NULL AND fh.new_value_numeric IS NOT NULL
                    AND fh.old_value_numeric = fh.new_value_numeric)
           AND COALESCE(fh.effective_from, DATE(fh.changed_at)) <= CURDATE()
         ORDER BY changed_on DESC, fh.id DESC
         LIMIT " . (int) $limit
    );
    $stmt->execute(['country' => $countryId]);
    $rows = $stmt->fetchAll();

    $cutoff = date('Y-m-d', strtotime('-12 months'));
    $recent = array_values(array_filter($rows, fn($r) => $r['changed_on'] >= $cutoff));
    return count($recent) >= 20 ? $recent : array_slice($rows, 0, 20);
}

/** The address of a country's Recent changes page, e.g. /uk/changes/. */
function changesUrl(string $countryPrefix): string
{
    return '/' . $countryPrefix . '/changes/';
}

/**
 * The address of a country's search page, e.g. /uk/search/. With no prefix, the all-countries search, /search/.
 * (public/search.php; the query goes on the end as ?q=.)
 */
function searchUrl(?string $countryPrefix = null): string
{
    return $countryPrefix === null ? '/search/' : '/' . $countryPrefix . '/search/';
}

/** The address of that page's Atom feed, e.g. /uk/changes/feed.xml. */
function changesFeedUrl(string $countryPrefix): string
{
    return '/' . $countryPrefix . '/changes/feed.xml';
}

/**
 * Live figures for the "How we check our figures" page, so the claims
 * it makes about sourcing are always true: how many facts are published,
 * which publishers they come from, and when a figure was last checked.
 *
 * Only figures a visitor can actually see are counted: a published fact
 * whose main page (primary_subject_id) is published, in a country that is
 * live (jurisdictions.is_active = 1). Without this the page counted every
 * published fact in the database, including those for countries not yet
 * launched and for hidden draft pages, so its totals overstated what the
 * site shows and its publisher list named sources for countries still to
 * come. (Fixed 25 Nov 2026.)
 */
function getSourcingStats(): array
{
    $pdo = getDbConnection();

    // Shared by both queries: facts on a published page in a live country.
    $visible = "FROM facts f
         JOIN subjects s ON s.id = f.primary_subject_id AND s.status = 'published'
         JOIN subcategories sc ON sc.id = s.subcategory_id
         JOIN categories c ON c.id = sc.category_id
         JOIN jurisdictions j ON j.id = c.jurisdiction_id AND j.is_active = 1
         LEFT JOIN sources src ON src.id = f.source_id
         WHERE f.status = 'published'";

    $totals = $pdo->query(
        "SELECT COUNT(*) AS facts,
                COUNT(DISTINCT f.source_id) AS sources,
                SUM(src.is_allowlisted = 1) AS primary_facts,
                MAX(f.last_verified_at) AS last_checked
         $visible"
    )->fetch();

    // By country (keyed by jurisdiction id; j is the country, through the page's category), so a reader can find their own.
    $publishers = [];
    $rows = $pdo->query(
        "SELECT j.id AS country_id, src.publisher, COUNT(*) AS facts
         $visible AND src.publisher IS NOT NULL
         GROUP BY j.id, src.publisher
         ORDER BY facts DESC, src.publisher ASC"
    )->fetchAll();
    foreach ($rows as $row) {
        $publishers[(int) $row['country_id']][] = $row;
    }

    return ['totals' => $totals, 'publishers' => $publishers];
}

/**
 * Every published numeric fact as fact_key => number, loaded once per
 * request. Used by the worked examples, so their calculations always use
 * the current figures.
 */
function getFactNumbers(): array
{
    static $numbers = null;

    if ($numbers === null) {
        $pdo = getDbConnection();
        $rows = $pdo->query(
            "SELECT fact_key, value_numeric FROM facts
             WHERE status = 'published' AND value_numeric IS NOT NULL"
        )->fetchAll();

        $numbers = [];
        foreach ($rows as $row) {
            $numbers[$row['fact_key']] = (float) $row['value_numeric'];
        }
    }

    return $numbers;
}

/**
 * Facts due a check against their source: the last verification is older
 * than the fact's own review_frequency_days. Uses last_verified_at, so
 * confirming an unchanged figure resets the window without pretending
 * the value changed. Retired facts are never due. Most overdue first.
 * Powers /admin/review.php.
 */
function getFactsDueForReview(): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->query(
        "SELECT f.*, s.name AS subject_name, s.slug AS subject_slug,
                src.publisher AS source_name, src.url AS source_url,
                src.is_allowlisted AS source_allowlisted,
                DATEDIFF(CURDATE(), DATE(COALESCE(f.last_verified_at, f.last_updated))) AS days_since_verified,
                DATEDIFF(CURDATE(), DATE(COALESCE(f.last_verified_at, f.last_updated)))
                    - f.review_frequency_days AS days_overdue
         FROM facts f
         JOIN subjects s ON s.id = f.primary_subject_id
         LEFT JOIN sources src ON src.id = f.source_id
         WHERE f.status <> 'retired'
           AND DATEDIFF(CURDATE(), DATE(COALESCE(f.last_verified_at, f.last_updated))) >= f.review_frequency_days
         ORDER BY days_overdue DESC"
    );
    return $stmt->fetchAll();
}

/**
 * How long after a country's new tax year starts a source is given to publish the new year's
 * figures before a figure waiting for them goes back on the "Needs a look" count (see factWaitingUntil()).
 */
const ADMIN_WAITING_LAG_DAYS = 30;

/**
 * Days a source's firewall can block our automatic check before the figure is counted under "Needs a look"
 * (until then it is listed under "Couldn't be checked" on the Review page, and not emailed).
 */
const ADMIN_BLOCKED_DAYS = 14;

/**
 * Is a flagged figure just waiting for new data? Returns null if it needs a person now, or
 * ['until' => 'Y-m-d', 'text' => '...'] if it can wait until that day (added 6 Dec 2026).
 * Two cases, and both go back on the "Needs a look" count once their day passes:
 *
 *   1. A note date set on the figure (migration 053, review_note_date). A future date means a person has
 *      read the source and decided when to look again; the note's own text is shown. A date that has
 *      passed means the check is due, so the figure is NOT waiting, whatever else is true.
 *   2. No note date, and the check said the figure's tax year has ended. It waits until the year after
 *      it has started (from COUNTRY_TAX_YEARS) plus ADMIN_WAITING_LAG_DAYS, the time a source is given
 *      to publish the new figure. After that it is not waiting: someone should look for the new figure,
 *      which is often on a different page. (Until 1 Jan 2027 it waited a whole year longer, which kept
 *      out-of-date figures hidden.) scripts/check-sources.php also stops marking a figure this way as
 *      soon as the old figure leaves its source page.
 *
 * A source that could not be opened is never waiting on its own: only a dated note (case 1) parks it.
 *
 * @param array       $fact A row from the query in loadAttentionFacts(), with country_code.
 * @param string|null $today YYYY-MM-DD, for testing; defaults to today.
 */
function factWaitingUntil(array $fact, ?string $today = null): ?array
{
    $today = $today ?? date('Y-m-d');

    if (!empty($fact['review_note_date'])) {
        if ($fact['review_note_date'] <= $today) {
            return null; // the day to look again has come
        }
        $text = trim((string) ($fact['review_note'] ?? ''));
        return ['until' => (string) $fact['review_note_date'], 'text' => $text !== '' ? $text : 'Waiting for the date set on this figure.'];
    }

    if (($fact['check_note'] ?? null) !== 'tax_year_ended' || !preg_match('/^(\d{4})/', (string) ($fact['tax_year'] ?? ''), $m)) {
        return null;
    }
    $rule = COUNTRY_TAX_YEARS[$fact['country_code'] ?? ''] ?? ['month' => 1, 'day' => 1];
    // The day tax year T+1 started (tax year T is over), plus the time the source is given to catch up.
    $newStart = date('Y-m-d', mktime(0, 0, 0, $rule['month'], $rule['day'], (int) $m[1] + 1));
    $until = date('Y-m-d', strtotime($newStart . ' +' . ADMIN_WAITING_LAG_DAYS . ' days'));
    if ($today >= $until) {
        return null; // the source has had its grace period (or the year is older still): a person should look
    }
    return [
        'until' => $until,
        'text'  => 'Tax year ' . trim((string) $fact['tax_year']) . ' has ended and the source has not published its new figures yet. '
            . 'It has until ' . date('j M Y', strtotime($until)) . ' to do so; after that, look for the new figure.',
    ];
}

/**
 * Published facts whose most recent check failed, split into those a person should look at now and
 * those that are only waiting for new data (factWaitingUntil()). Worked out once per request.
 * A figure whose source page could not be read is included only after two failed reads in a row, and one whose
 * source's firewall blocks us only after ADMIN_BLOCKED_DAYS days (see getFactsBlocked()).
 *
 * @return array{look: array, waiting: array} waiting rows carry waiting_until and waiting_text.
 */
function loadAttentionFacts(): array
{
    static $split = null;
    if ($split !== null) {
        return $split;
    }
    $rows = getDbConnection()->query(
        "SELECT f.*, fc.result AS check_result, fc.observed_value AS check_note, fc.checked_at,
                src.publisher AS source_name, src.url AS source_url, src.is_allowlisted AS source_allowlisted,
                j.code AS country_code
         FROM facts f
         JOIN (SELECT fact_id, MAX(id) AS latest_id FROM fact_checks GROUP BY fact_id) latest
              ON latest.fact_id = f.id
         JOIN fact_checks fc ON fc.id = latest.latest_id
         LEFT JOIN sources src ON src.id = f.source_id
         LEFT JOIN jurisdictions j ON j.id = f.jurisdiction_id
         -- The check before the latest one, so a single failed read can be told from a repeated one.
         LEFT JOIN fact_checks prev ON prev.id = (SELECT MAX(p.id) FROM fact_checks p WHERE p.fact_id = f.id AND p.id < fc.id)
         WHERE f.status = 'published'
           AND (fc.result = 'not_found'
                -- A page that could not be read is listed only once it has failed twice running (added 8 Dec 2026):
                -- one bad read put 35 New Zealand figures on the list for a day although the pages were fine.
                OR (fc.result = 'source_error' AND prev.result IN ('not_found', 'source_error'))
                -- A firewall block (observed_value 'blocked') is always fetched here; it is sorted into the
                -- 'blocked' group below until it has lasted ADMIN_BLOCKED_DAYS.
                OR (fc.result = 'source_error' AND fc.observed_value = 'blocked'))
         ORDER BY fc.result DESC, src.publisher, f.label"
    )->fetchAll();

    // How long each blocked figure has been blocked: from its first block after its last good or other result.
    $blockedSince = [];
    $blockedIds = array_column(array_filter($rows, fn($r) => $r['check_result'] === 'source_error' && $r['check_note'] === 'blocked'), 'id');
    if ($blockedIds) {
        $in = implode(',', array_map('intval', $blockedIds));
        foreach (getDbConnection()->query(
            "SELECT c.fact_id, MIN(c.checked_at) AS since
             FROM fact_checks c
             WHERE c.fact_id IN ($in)
               AND c.id > COALESCE((SELECT MAX(o.id) FROM fact_checks o WHERE o.fact_id = c.fact_id
                                    AND NOT (o.result = 'source_error' AND o.observed_value = 'blocked')), 0)
             GROUP BY c.fact_id"
        )->fetchAll() as $b) {
            $blockedSince[(int) $b['fact_id']] = $b['since'];
        }
    }

    $split = ['look' => [], 'waiting' => [], 'blocked' => []];
    foreach ($rows as $row) {
        $wait = factWaitingUntil($row);
        $isBlocked = $row['check_result'] === 'source_error' && $row['check_note'] === 'blocked';
        if ($isBlocked) {
            $since = $blockedSince[(int) $row['id']] ?? $row['checked_at'];
            $row['blocked_days'] = (int) floor((time() - strtotime($since)) / 86400);
        }
        if ($wait === null && $isBlocked && $row['blocked_days'] < ADMIN_BLOCKED_DAYS) {
            // Blocked by the source's firewall for less than ADMIN_BLOCKED_DAYS: listed apart, not counted.
            $split['blocked'][] = $row;
        } elseif ($wait === null) {
            $split['look'][] = $row;
        } else {
            $row['waiting_until'] = $wait['until'];
            $row['waiting_text'] = $wait['text'];
            $split['waiting'][] = $row;
        }
    }
    // The waiting list reads best soonest first.
    usort($split['waiting'], fn($a, $b) => strcmp($a['waiting_until'], $b['waiting_until']));
    return $split;
}

/**
 * Published facts whose most recent check failed and that a person should look at now: the
 * figure couldn't be found on its source page any more, or the page couldn't be reached.
 * Powers the "Needs a look" section of the review page, its dashboard count and the alert email.
 * Confirming or updating a fact there records a newer check, which clears it. Figures that are
 * only waiting for new data are left out (see getFactsWaiting()).
 */
function getFactsNeedingAttention(): array
{
    return loadAttentionFacts()['look'];
}

/** Figures whose source's firewall has blocked our check for fewer than ADMIN_BLOCKED_DAYS. Not counted as needing a look. */
function getFactsBlocked(): array
{
    return loadAttentionFacts()['blocked'];
}

/** Flagged figures that are only waiting for new data (factWaitingUntil()), soonest first. Not counted as needing a look. */
function getFactsWaiting(): array
{
    return loadAttentionFacts()['waiting'];
}

/**
 * Proposed changes that failed an automated safety check (for example an
 * unusually large jump) and are waiting for a decision on the review
 * page. Oldest first.
 */
function getHeldChanges(): array
{
    $pdo = getDbConnection();
    return $pdo->query(
        "SELECT fc.id, fc.fact_id, fc.proposed_value, fc.proposed_value_numeric, fc.evidence_snippet,
                fc.status_reason, fc.created_at,
                f.label, f.value, f.value_numeric, f.value_type, f.unit, f.primary_subject_id,
                src.publisher AS source_name, src.url AS source_url
         FROM fact_changes fc
         JOIN facts f ON f.id = fc.fact_id
         LEFT JOIN sources src ON src.id = fc.source_id
         WHERE fc.status = 'held'
         ORDER BY fc.created_at ASC"
    )->fetchAll();
}

/**
 * Pairs of published subjects that share a large part of their facts.
 * Heavy overlap means two pages compete for the same searches and can
 * look thin, so these are worth differentiating or merging.
 *
 * Overlap is shared facts divided by the smaller page's fact count, so a
 * small page entirely contained in a bigger one scores 100%.
 */
function getOverlappingSubjects(float $threshold = 0.5): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        "SELECT a.subject_id AS subject_a_id, sa.name AS subject_a_name, sa.slug AS subject_a_slug,
                b.subject_id AS subject_b_id, sb.name AS subject_b_name, sb.slug AS subject_b_slug,
                COUNT(*) AS shared_facts,
                COUNT(*) / LEAST(ta.total, tb.total) AS overlap
         FROM subject_facts a
         JOIN subject_facts b ON b.fact_id = a.fact_id AND b.subject_id > a.subject_id
         JOIN facts f ON f.id = a.fact_id AND f.status = 'published'
         JOIN subjects sa ON sa.id = a.subject_id AND sa.status = 'published'
         JOIN subjects sb ON sb.id = b.subject_id AND sb.status = 'published'
         JOIN (SELECT sf.subject_id, COUNT(*) AS total
               FROM subject_facts sf JOIN facts f2 ON f2.id = sf.fact_id AND f2.status = 'published'
               GROUP BY sf.subject_id) ta ON ta.subject_id = a.subject_id
         JOIN (SELECT sf.subject_id, COUNT(*) AS total
               FROM subject_facts sf JOIN facts f3 ON f3.id = sf.fact_id AND f3.status = 'published'
               GROUP BY sf.subject_id) tb ON tb.subject_id = b.subject_id
         GROUP BY a.subject_id, sa.name, sa.slug, b.subject_id, sb.name, sb.slug, ta.total, tb.total
         HAVING overlap >= :threshold
         ORDER BY overlap DESC, shared_facts DESC"
    );
    $stmt->execute(['threshold' => $threshold]);
    return $stmt->fetchAll();
}

/**
 * The country for a listing page. The /uk/... URLs always say which
 * country, but the old pre-country URLs (/category/...) and direct hits
 * on category.php don't, so those fall back to the default country and
 * are then redirected to the proper /uk/ address.
 *
 * Returns NULL for a country prefix that isn't live, which is a 404.
 */
function resolveCountryFromRequest(): ?array
{
    $prefix = $_GET['country'] ?? '';
    return $prefix === '' ? getDefaultCountry() : getCountryByPrefix($prefix);
}

// ------------------------------------------------------------
// Subject explanations (migration 010)
//
// The longer section below the figures on a subject page. It's stored as
// plain text in a small Markdown-style format and turned into HTML here,
// so the database never holds raw HTML and everything typed is escaped.
//
// Supported (one per line unless noted):
//   ## Heading            section heading (# and ## both give an h2)
//   ### Smaller heading   sub-heading (h3)
//   - item  or  * item    bulleted list
//   1. item               numbered list
//   **bold**              inside any line
//   [text](/uk/tax/)      link, to a page on this site or an https:// address
//   a blank line          starts a new paragraph
// ------------------------------------------------------------

/**
 * Turn an explanation into HTML for the public page. Returns '' for an
 * empty explanation, so the page can hide the section.
 */
function renderExplanation(?string $text): string
{
    $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
    if ($text === '') {
        return '';
    }

    $html = [];
    $paragraph = []; // lines of the paragraph being built
    $list = null;    // ['type' => 'ul' or 'ol', 'items' => [...]] while in a list
    $table = [];     // lines of a plain table being built: "| a | b |" per line (articles, see renderExplanationTable())

    // Close off the paragraph or list being built and add it to $html.
    $flushParagraph = function () use (&$paragraph, &$html) {
        if ($paragraph) {
            $html[] = '<p class="mb-4">' . renderExplanationInline(implode(' ', $paragraph)) . '</p>';
            $paragraph = [];
        }
    };
    $flushList = function () use (&$list, &$html) {
        if ($list) {
            $class = $list['type'] === 'ul' ? 'list-disc' : 'list-decimal';
            $items = '';
            foreach ($list['items'] as $item) {
                $items .= '<li>' . renderExplanationInline($item) . '</li>';
            }
            $html[] = '<' . $list['type'] . ' class="' . $class . ' pl-6 mb-4 space-y-1">' . $items . '</' . $list['type'] . '>';
            $list = null;
        }
    };

    // Close off a table being built (the lines are turned into a table by renderExplanationTable()).
    $flushTable = function () use (&$table, &$html) {
        if ($table) {
            $html[] = renderExplanationTable($table);
            $table = [];
        }
    };

    foreach (explode("\n", $text) as $line) {
        $line = trim($line);

        // A line that starts and ends with | is a table row (articles use plain tables for side-by-side comparisons).
        if (preg_match('/^\|.*\|$/', $line)) {
            $flushParagraph();
            $flushList();
            $table[] = $line;
            continue;
        }
        $flushTable();

        // Blank line: ends the current paragraph or list.
        if ($line === '') {
            $flushParagraph();
            $flushList();
            continue;
        }

        // Headings. The page title is the only h1, so # also gives an h2.
        if (preg_match('/^(#{1,3})\s+(.+)$/', $line, $m)) {
            $flushParagraph();
            $flushList();
            if (strlen($m[1]) === 3) {
                // Headings are never given glossary links ($linkTerms false): a link in a heading reads as noise.
                $html[] = '<h3 class="font-display text-xl font-semibold mt-6 mb-2">' . renderExplanationInline($m[2], false) . '</h3>';
            } else {
                $html[] = '<h2 class="font-display text-2xl font-semibold mt-8 mb-3">' . renderExplanationInline($m[2], false) . '</h2>';
            }
            continue;
        }

        // List items. "- " or "* " (with a space, so **bold** at the start
        // of a line isn't mistaken for one), or "1. " / "1) ".
        $type = null;
        if (preg_match('/^[-*]\s+(.+)$/', $line, $m)) {
            $type = 'ul';
        } elseif (preg_match('/^\d+[.)]\s+(.+)$/', $line, $m)) {
            $type = 'ol';
        }
        if ($type !== null) {
            $flushParagraph();
            if ($list !== null && $list['type'] !== $type) {
                $flushList();
            }
            if ($list === null) {
                $list = ['type' => $type, 'items' => []];
            }
            $list['items'][] = $m[1];
            continue;
        }

        // Ordinary text: part of a paragraph. Lines next to each other are
        // joined, so wrapping a long sentence over two lines is fine.
        $flushList();
        $paragraph[] = $line;
    }

    $flushParagraph();
    $flushList();
    $flushTable();

    return implode("\n", $html);
}

/**
 * A plain table: rows like "| Heading | Heading |", with an optional separator row "|---|---|" after the first row.
 * The first row is the header. Cells get the same inline formatting as a paragraph (links, **bold**) but no glossary
 * links, so a header or cell never carries a link by accident. The wrapper scrolls sideways on a phone so a wide table
 * never widens the page (docs/design-style.md, Tables).
 *
 * @param string[] $rows
 */
function renderExplanationTable(array $rows): string
{
    $cells = fn(string $row) => array_map('trim', explode('|', trim($row, '|')));
    $isSeparator = fn(string $row) => (bool) preg_match('/^\|[\s:|-]+\|$/', $row) && str_contains($row, '-');

    $header = $cells(array_shift($rows));
    $body = [];
    foreach ($rows as $row) {
        if (!$isSeparator($row)) {
            $body[] = $cells($row);
        }
    }

    $out = '<div class="scroll-table overflow-x-auto rounded-box border border-base-300 bg-base-100 mb-4"><table class="table"><thead><tr>';
    foreach ($header as $cell) {
        $out .= '<th class="sm:whitespace-nowrap">' . renderExplanationInline($cell, false) . '</th>';
    }
    $out .= '</tr></thead><tbody>';
    foreach ($body as $row) {
        $out .= '<tr>';
        foreach ($row as $i => $cell) {
            $out .= ($i === 0 ? '<td class="font-semibold">' : '<td>') . renderExplanationInline($cell, false) . '</td>';
        }
        $out .= '</tr>';
    }
    return $out . '</tbody></table></div>';
}

/**
 * Links and bold inside one line of an explanation. Everything else is
 * escaped. Links are only made for addresses on this site (/uk/...) or
 * http(s) addresses, so nothing like javascript: can get through. Any
 * other [text](...) is shown as typed.
 *
 * $linkTerms: when the page has switched the glossary auto-linker on (glossaryAutoLinkStart() in includes/glossary.php),
 * the plain text between links gets a link on the first mention of each glossary term. Headings pass false.
 */
function renderExplanationInline(string $text, bool $linkTerms = true): string
{
    // Split out [text](url) pieces. With a capture group, the links land at
    // the odd positions of $parts and the plain text in between at the even.
    $parts = preg_split('/(\[[^\]]+\]\([^)\s]+\))/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = '';

    foreach ($parts as $i => $part) {
        if ($i % 2 === 1 && preg_match('/^\[([^\]]+)\]\(([^)\s]+)\)$/', $part, $m)) {
            $url = $m[2];
            $internal = str_starts_with($url, '/') && !str_starts_with($url, '//');
            $external = (bool) preg_match('#^https?://#i', $url);

            if ($internal || $external) {
                // Other sites open in a new tab, like the source links on the page.
                $attrs = $external ? ' target="_blank" rel="noopener"' : '';
                // External links also get a small "opens in a new tab" icon, with the same words for screen readers.
                $mark = $external ? icon('external-link', 'size-3.5 inline ml-1 align-[-0.1em]')
                    . '<span class="sr-only"> (opens in a new tab)</span>' : '';
                $out .= '<a href="' . e($url) . '"' . $attrs . ' class="link">'
                    . renderExplanationBold(e($m[1])) . $mark . '</a>';
                continue;
            }
        }
        $plain = renderExplanationBold(e($part));
        // Only plain text is linked, never the text of a link above, so a link never sits inside a link.
        $out .= $linkTerms ? glossaryLinkText($plain) : $plain;
    }

    return $out;
}

/** **bold** to <strong>, on text that has already been escaped. */
function renderExplanationBold(string $escaped): string
{
    return preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $escaped);
}

/**
 * Render an error page (404 Not Found, 410 Gone) inside the normal site
 * layout, then stop. Error pages are marked noindex.
 */
function showErrorPage(int $status, string $message): void
{
    http_response_code($status);
    $pageTitle = $status === 410 ? 'No longer available' : 'Not found';
    $noindex = true;
    include __DIR__ . '/header.php';
    // Restyle Step 5: a heading, the message and a clear way back, so a dead end is never a bare line of text.
    echo '<section class="max-w-xl py-6">'
        . '<h1 class="font-display text-4xl font-semibold mb-3">' . e($pageTitle) . '</h1>'
        . '<p class="opacity-80 mb-6">' . e($message) . '</p>'
        // Two ways on: home, or a search of every country (the address that failed does not reliably name one).
        . '<div class="flex flex-wrap gap-2 print:hidden">'
        . '<a href="/" class="btn btn-primary">Go to the home page</a>'
        . '<a href="' . e(searchUrl()) . '" class="btn btn-outline">' . icon('search', 'size-5') . ' Search the site</a>'
        . '</div>'
        . '</section>';
    include __DIR__ . '/footer.php';
    exit;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// ============================================================
// URL helpers. Every internal link should use these rather than
// hand-building a path, so the URL format only ever needs to change in
// one place. See public/.htaccess for the rewrite rules that map these
// paths to the PHP pages.
//
//   /uk/                                  country home
//   /uk/mortgages/                        category
//   /uk/mortgages/fixed-rate/             subcategory
//   /uk/mortgages/fixed-rate/2-year-fixed/  subject (fact page)
//
// All end in a slash. Pages redirect anything else (no slash, an old
// /fact/... URL, a subject's previous subcategory) to these, so each
// page has exactly one address.
// ============================================================

function countryUrl(string $countryPrefix): string
{
    return '/' . rawurlencode($countryPrefix) . '/';
}

function categoryUrl(string $countryPrefix, string $categorySlug): string
{
    return countryUrl($countryPrefix) . rawurlencode($categorySlug) . '/';
}

function subcategoryUrl(string $countryPrefix, string $categorySlug, string $subcategorySlug): string
{
    return categoryUrl($countryPrefix, $categorySlug) . rawurlencode($subcategorySlug) . '/';
}

function subjectUrl(string $countryPrefix, string $categorySlug, string $subcategorySlug, string $subjectSlug): string
{
    return subcategoryUrl($countryPrefix, $categorySlug, $subcategorySlug) . rawurlencode($subjectSlug) . '/';
}

/**
 * A subject's URL from just its id, for places that only have the id
 * (shared-fact owner links, the admin review page). Loads every
 * subject's path in one query the first time it's called, then answers
 * from memory, rather than one query per link.
 */
function subjectUrlById(int $subjectId): string
{
    static $paths = null;

    if ($paths === null) {
        $pdo = getDbConnection();
        $rows = $pdo->query(
            'SELECT s.id, s.slug, sc.slug AS subcategory_slug, c.slug AS category_slug, j.url_prefix
             FROM subjects s
             JOIN subcategories sc ON sc.id = s.subcategory_id
             JOIN categories c ON c.id = sc.category_id
             JOIN jurisdictions j ON j.id = c.jurisdiction_id'
        )->fetchAll();

        $paths = [];
        foreach ($rows as $row) {
            $paths[(int) $row['id']] = subjectUrl(
                (string) $row['url_prefix'], $row['category_slug'], $row['subcategory_slug'], $row['slug']
            );
        }
    }

    return $paths[$subjectId] ?? '/';
}

/**
 * Articles aren't tied to a country yet. They're dormant, and this can
 * move under /uk/ when that stage starts.
 */

/**
 * Full URL including scheme and domain, for the canonical tag. Uses
 * SITE_URL if it's defined in the config (recommended on the live
 * server, e.g. 'https://www.example.com'), otherwise works it out from
 * the current request, which is fine for local development.
 */
function absoluteUrl(string $path): string
{
    if (defined('SITE_URL') && SITE_URL) {
        return rtrim(SITE_URL, '/') . $path;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $path;
}

/*
 * Structured data (schema.org JSON-LD), step 3 of the site improvements (29 Nov 2026).
 * Every page type builds its data from the same few helpers, so the site's name, logo and address are stated once
 * and a rename or new logo is a one-place change. Only types that match what the page really is are used: no
 * FAQPage, Review, Product or Dataset markup, which would claim more than the page shows.
 */

/**
 * Title and meta description for a category or subcategory page, as [$title, $description].
 * The title is prefixed with the country ("UK Tax", "Australian Income Tax") unless the name already says it. A
 * description of 100 characters or fewer gets a country line added, which also lifts it into the length search
 * results show. Longer descriptions are left as written.
 */
function seoListingText(array $country, string $name, string $description): array
{
    $adjective = countryAdjective($country);
    $title = stripos($name, $adjective) === false ? $adjective . ' ' . $name : $name;

    $description = trim($description);
    if (preg_match_all('/./su', $description) <= 100) {
        $line = $adjective . ' figures, each checked against an official source and dated.';
        if ($description === '') {
            $description = $name . ': ' . $line;
        } else {
            $description = rtrim($description, '. ') . '. ' . $line;
        }
    }
    return [$title, $description];
}

/** The publisher, as a schema.org Organization. Same details on every page, so Google links them to one entity. */
function schemaOrganization(): array
{
    require_once __DIR__ . '/site-info.php';
    $org = [
        '@type' => 'Organization',
        '@id'   => absoluteUrl('/#organization'),
        'name'  => SITE_NAME,
        'url'   => absoluteUrl('/'),
        // The 180px square brand image (Google asks for a logo of at least 112px).
        'logo'  => ['@type' => 'ImageObject', 'url' => absoluteUrl('/assets/img/apple-touch-icon.png'), 'width' => 180, 'height' => 180],
        'email' => SITE_CONTACT_EMAIL,
    ];
    // The named person behind the site, from includes/site-info.php. Every page builds its Organization here, so
    // filling in SITE_OWNER_NAME (and optionally SITE_OWNER_URL, SITE_OWNER_BIO) updates the structured data on the
    // whole site at once. Nothing is added while the name is blank. sameAs is only added for an https:// address.
    if (SITE_OWNER_NAME !== '') {
        $founder = ['@type' => 'Person', 'name' => SITE_OWNER_NAME];
        if (str_starts_with(SITE_OWNER_URL, 'https://')) {
            $founder['sameAs'] = [SITE_OWNER_URL];
        }
        if (SITE_OWNER_BIO !== '') {
            $founder['description'] = SITE_OWNER_BIO;
        }
        $org['founder'] = $founder;
    }
    return $org;
}

/** The site as a whole, as a schema.org WebSite. Pages point back to it with isPartOf. */
function schemaWebSite(): array
{
    require_once __DIR__ . '/site-info.php';
    return [
        '@type'     => 'WebSite',
        '@id'       => absoluteUrl('/#website'),
        'name'      => SITE_NAME,
        'url'       => absoluteUrl('/'),
        'publisher' => ['@id' => absoluteUrl('/#organization')],
    ];
}

/** A BreadcrumbList from [name, path] pairs, in order. Shows the Category > Subcategory trail in search results. */
function schemaBreadcrumbs(array $trail): array
{
    $items = [];
    foreach ($trail as $i => [$name, $path]) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => absoluteUrl($path)];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/** A list of pages [name, path], as a schema.org ItemList, for the category and subcategory listings. */
function schemaItemList(array $entries): array
{
    $items = [];
    foreach ($entries as $i => [$name, $path]) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'url' => absoluteUrl($path)];
    }
    return ['@type' => 'ItemList', 'itemListElement' => $items];
}

/**
 * Wrap nodes in one <script type="application/ld+json"> block (a @graph). JSON_HEX_TAG stops text containing
 * "</script>" from ending the block early; the rest keeps URLs and £ symbols readable.
 */
function jsonLdTag(array $nodes): string
{
    $json = json_encode(
        ['@context' => 'https://schema.org', '@graph' => array_values($nodes)],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
    );
    return '<script type="application/ld+json">' . $json . '</script>';
}

/**
 * Send a permanent (301) redirect if the page was reached at anything
 * other than its canonical path. This covers a missing trailing slash,
 * the old /fact/... and /category/... URLs, direct hits on fact.php?slug=,
 * and subjects that have moved subcategory.
 */
function redirectToCanonical(string $canonicalPath): void
{
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);

    if ($requestPath !== $canonicalPath) {
        header('Location: ' . $canonicalPath, true, 301);
        exit;
    }
}

/**
 * The contact email address as a link that bots reading the page's HTML can't harvest. The address is not in the
 * markup: it sits base64-encoded in a data attribute and a few lines of script turn it into a mailto: link in the
 * browser. Without JavaScript (and for scrapers, which mostly don't run it) readers see "name [at] domain [dot] com".
 * The script is output once per page, however many links there are.
 */
function obfuscatedEmailLink(string $email, string $class = 'link'): string
{
    static $scriptDone = false;
    $plain = str_replace(['@', '.'], [' [at] ', ' [dot] '], $email);
    $html = '<a data-e="' . e(base64_encode($email)) . '" class="' . e($class) . '">' . e($plain) . '</a>';
    if (!$scriptDone) {
        $scriptDone = true;
        // Runs after the page has loaded; sets the real address and link text on every data-e link.
        $html .= '<script>document.addEventListener("DOMContentLoaded",function(){'
            . 'document.querySelectorAll("a[data-e]").forEach(function(a){'
            . 'var m=atob(a.getAttribute("data-e"));a.href="mailto:"+m;a.textContent=m;});});</script>';
    }
    return $html;
}
