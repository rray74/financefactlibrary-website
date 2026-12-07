<?php
/**
 * Articles (guides and explainers): addresses, reading, and the pieces an article page shows.
 *
 * One article belongs to one country (migration 057) and lives at /uk/guides/<slug>/. It is visible only when its status is
 * published AND it has been released (released_at, set by the articles drip), so the release is slow like fact pages and
 * glossary term pages. Plan: docs/articles-plan.md. House style: docs/house-style/articles.md.
 *
 * The body uses the same small format as a page explanation (renderExplanation(), plus plain tables) and the same
 * placeholders as the rest of the site: {fact:fact_key} and {tax_year} (includes/placeholders.php). Every figure that can
 * change is a placeholder, so an article cannot go stale when a rate changes.
 */

function guidesUrl(string $countryPrefix): string
{
    return '/' . rawurlencode($countryPrefix) . '/guides/';
}

function guideUrl(string $countryPrefix, string $slug): string
{
    return guidesUrl($countryPrefix) . rawurlencode($slug) . '/';
}

/**
 * The released articles of a country, newest release first, each with its subject links counted. $releasedOnly false
 * (the importer and admin) also returns drafts and articles waiting for the drip.
 *
 * @return array[]
 */
function getArticles(int $countryId, bool $releasedOnly = true): array
{
    $sql = 'SELECT a.* FROM article_templates a WHERE a.jurisdiction_id = :c';
    if ($releasedOnly) {
        $sql .= " AND a.status = 'published' AND a.released_at IS NOT NULL";
    }
    $sql .= ' ORDER BY a.released_at DESC, a.id DESC';
    $stmt = getDbConnection()->prepare($sql);
    $stmt->execute(['c' => $countryId]);
    return $stmt->fetchAll();
}

/**
 * One released article of a country by slug, or null (which the page turns into a 404). $anyStatus is for the admin
 * preview only (public/admin/preview-guide.php): it returns the article whatever its status or release.
 */
function getArticleForCountry(int $countryId, string $slug, bool $anyStatus = false): ?array
{
    $stmt = getDbConnection()->prepare(
        "SELECT * FROM article_templates
         WHERE jurisdiction_id = :c AND slug = :s" . ($anyStatus ? '' : " AND status = 'published' AND released_at IS NOT NULL") . " LIMIT 1"
    );
    $stmt->execute(['c' => $countryId, 's' => $slug]);
    return $stmt->fetch() ?: null;
}

/**
 * The published fact pages an article supports, in sort order, each with its address, for the "Related pages" list on the
 * article and (the other way round) the "Further reading" block on a page.
 *
 * @return array[]  name, url, trail, summary
 */
function getArticleSubjects(int $articleId): array
{
    $stmt = getDbConnection()->prepare(
        "SELECT s.name, s.slug AS subject_slug, s.intro, sc.name AS subcategory_name, sc.slug AS subcategory_slug,
                c.name AS category_name, c.slug AS category_slug, j.url_prefix
         FROM subject_articles sa
         JOIN subjects s ON s.id = sa.subject_id AND s.status = 'published'
         JOIN subcategories sc ON sc.id = s.subcategory_id
         JOIN categories c ON c.id = sc.category_id
         JOIN jurisdictions j ON j.id = c.jurisdiction_id
         WHERE sa.article_id = :a
         ORDER BY sa.sort_order, s.name"
    );
    $stmt->execute(['a' => $articleId]);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [
            'name'    => $r['name'],
            'url'     => subjectUrl($r['url_prefix'], $r['category_slug'], $r['subcategory_slug'], $r['subject_slug']),
            'trail'   => $r['category_name'] . ' › ' . $r['subcategory_name'],
            'summary' => $r['intro'],
        ];
    }
    return $rows;
}

/**
 * The fact keys a text uses, in order of first use: the figures the article's "Figures used" cards show.
 *
 * @return string[]
 */
function articleFactKeys(string $text): array
{
    preg_match_all('/\{fact:([a-z0-9]+(?:_[a-z0-9]+)*)\}/', $text, $m);
    return array_values(array_unique($m[1]));
}

/**
 * The article's source list as [publisher, url] pairs. One source per line, "Publisher | https://address"; a line with no
 * "|" is taken as an address on its own. Anything that is not an http(s) address is skipped, so nothing odd is linked.
 *
 * @return array[]
 */
function parseArticleSources(?string $sourceList): array
{
    $sources = [];
    foreach (preg_split('/\R/', (string) $sourceList) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line, 2));
        [$name, $url] = count($parts) === 2 ? $parts : [null, $parts[0]];
        if (!preg_match('#^https?://#i', $url)) {
            continue;
        }
        $sources[] = [$name !== null && $name !== '' ? $name : (parse_url($url, PHP_URL_HOST) ?: $url), $url];
    }
    return $sources;
}

// ------------------------------------------------------------
// Slow release (the articles drip), like fact pages and glossary term pages
// ------------------------------------------------------------

const ARTICLES_PER_DAY_SETTING = 'articles_per_day';
const ARTICLES_LAST_RELEASE_SETTING = 'articles_last_release_at';
const ARTICLES_DEFAULT_PER_DAY = 1;
const ARTICLES_MAX_PER_DAY = 6;
/** An article needs at least this many published fact pages to link to (the importer asks for two; a page may be retired later). */
const ARTICLE_MIN_PAGES = 2;
const ARTICLES_COUNTRY_WINDOW_DAYS = 14;

/** Articles released a day. 0 pauses. */
function getArticlesPerDay(PDO $pdo): int
{
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = :k');
        $stmt->execute(['k' => ARTICLES_PER_DAY_SETTING]);
        $saved = $stmt->fetchColumn();
        if ($saved !== false && ctype_digit((string) $saved)) {
            return min(ARTICLES_MAX_PER_DAY, (int) $saved);
        }
    } catch (Throwable $e) {
        // app_settings comes from migration 041; use the default if it is missing.
    }
    return ARTICLES_DEFAULT_PER_DAY;
}

function setArticlesPerDay(PDO $pdo, int $perDay): void
{
    if ($perDay < 0 || $perDay > ARTICLES_MAX_PER_DAY) {
        throw new InvalidArgumentException('Articles a day must be between 0 and ' . ARTICLES_MAX_PER_DAY . '.');
    }
    $pdo->prepare(
        "INSERT INTO app_settings (setting_key, setting_value) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    )->execute(['k' => ARTICLES_PER_DAY_SETTING, 'v' => (string) $perDay]);
}

/** Seconds since the last article release, or null if none yet (so the first release is not delayed). */
function articlesSecondsSinceRelease(PDO $pdo): ?int
{
    $stmt = $pdo->prepare('SELECT TIMESTAMPDIFF(SECOND, setting_value, NOW()) FROM app_settings WHERE setting_key = :k');
    $stmt->execute(['k' => ARTICLES_LAST_RELEASE_SETTING]);
    $v = $stmt->fetchColumn();
    return ($v === false || $v === null) ? null : (int) $v;
}

/**
 * Articles waiting for the drip, in release order, across every active country. Only an article that is READY is queued:
 * published, REVIEWED by a person (reviewed_at set, so nothing unapproved ever goes out), with a body, a meta title and
 * description, at least one source, and at least ARTICLE_MIN_PAGES published fact pages to link to.
 *
 * ORDER: the country that has had the fewest releases in the last 14 days first (so countries mix), then the article with
 * the most published fact pages, then the oldest. Each pick is counted as released before the next, so the list is the
 * real order the job will follow (until something changes).
 *
 * @return array[] each: id, title, slug, code, page_count
 */
function articleReleaseQueue(PDO $pdo): array
{
    $cands = $pdo->query(
        "SELECT x.* FROM (
            SELECT a.id, a.title, a.slug, j.code,
                   (SELECT COUNT(*) FROM subject_articles sa JOIN subjects s ON s.id = sa.subject_id AND s.status = 'published'
                    WHERE sa.article_id = a.id) AS page_count
            FROM article_templates a
            JOIN jurisdictions j ON j.id = a.jurisdiction_id AND j.is_active = 1
            WHERE a.status = 'published' AND a.released_at IS NULL AND a.reviewed_at IS NOT NULL
              AND TRIM(a.body) <> '' AND TRIM(COALESCE(a.meta_title, '')) <> '' AND TRIM(COALESCE(a.meta_description, '')) <> ''
              AND TRIM(COALESCE(a.source_list, '')) <> ''
         ) x
         WHERE x.page_count >= " . ARTICLE_MIN_PAGES . "
         ORDER BY x.id"
    )->fetchAll();
    if (!$cands) {
        return [];
    }

    $recent = [];
    $rows = $pdo->query(
        "SELECT j.code, COUNT(*) AS n FROM article_templates a JOIN jurisdictions j ON j.id = a.jurisdiction_id
         WHERE a.released_at >= DATE_SUB(NOW(), INTERVAL " . ARTICLES_COUNTRY_WINDOW_DAYS . " DAY) GROUP BY j.code"
    )->fetchAll();
    foreach ($rows as $r) {
        $recent[$r['code']] = (int) $r['n'];
    }

    $ordered = [];
    while ($cands) {
        $best = null;
        foreach ($cands as $i => $c) {
            // Fewest recent releases, then most pages, then oldest (the list is in id order, so a tie keeps the oldest).
            $key = [$recent[$c['code']] ?? 0, -(int) $c['page_count']];
            if ($best === null || $key < $best['key']) {
                $best = ['i' => $i, 'key' => $key];
            }
        }
        $pick = $cands[$best['i']];
        $ordered[] = $pick;
        $recent[$pick['code']] = ($recent[$pick['code']] ?? 0) + 1;
        unset($cands[$best['i']]);
    }
    return $ordered;
}

/**
 * The released articles that support a fact page, in sort order, for its "Further reading" block (public/fact.php).
 * Empty when there are none, in which case the block is not drawn.
 *
 * @return array[] title, summary, url
 */
function getReleasedArticlesForSubject(int $subjectId): array
{
    $stmt = getDbConnection()->prepare(
        "SELECT a.title, a.summary, a.slug, j.url_prefix
         FROM subject_articles sa
         JOIN article_templates a ON a.id = sa.article_id AND a.status = 'published' AND a.released_at IS NOT NULL
         JOIN jurisdictions j ON j.id = a.jurisdiction_id
         WHERE sa.subject_id = :s
         ORDER BY sa.sort_order, a.released_at, a.id"
    );
    try {
        $stmt->execute(['s' => $subjectId]);
    } catch (Throwable $e) {
        return []; // migration 057 not applied on this machine yet
    }
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[] = ['title' => $r['title'], 'summary' => $r['summary'], 'url' => guideUrl($r['url_prefix'], $r['slug'])];
    }
    return $out;
}
