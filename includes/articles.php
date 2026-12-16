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

// Articles drip ordering (changed 16 Dec 2026): scored like the glossary drip and the pages drip (includes/glossary.php,
// includes/drip-plan.php) instead of "fewest releases, then most pages". Weights add up to 1.0.
const ARTICLES_WEIGHT_DEMAND  = 0.45; // published fact pages the article supports (log-scaled against the best waiting article)
const ARTICLES_WEIGHT_COUNTRY = 0.35; // country furthest behind its fair share of releases
const ARTICLES_WEIGHT_TRAFFIC = 0.20; // Search Console impressions of those fact pages (real readers who would follow the link)

/**
 * Articles waiting for the drip, in release order, across every active country. Only an article that is READY is queued:
 * published, REVIEWED by a person (reviewed_at set, so nothing unapproved ever goes out), with a body, a meta title and
 * description, at least one source, and at least ARTICLE_MIN_PAGES published fact pages to link to.
 *
 * ORDER: each pick takes the highest score of
 *   demand 0.45 (published fact pages supported) + country 0.35 + traffic 0.20 (impressions of those pages).
 * Country part: the country's share of the articles still waiting is its fair share; its actual share is its share of
 * article releases in the last 14 days. Behind its fair share scores high, ahead scores low (same formula as the pages and
 * glossary drips). Each pick is counted as released before the next, so the list is the real order the job will follow
 * (until something changes). Ties go to the oldest article (lowest id). No pins or needed-by dates.
 *
 * @return array[] each: id, title, slug, code, page_count, impressions, score, fair, actual, parts (demand, country, traffic)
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

    // Traffic: Search Console impressions of each article's published fact pages (page paths compare without a trailing slash).
    // Falls back to zero for every article if the table is missing, so the queue still works.
    $impr = [];
    $traffic = [];
    try {
        foreach ($pdo->query('SELECT page_path, impressions FROM search_console_pages')->fetchAll() as $r) {
            $impr[rtrim((string) $r['page_path'], '/')] = (int) $r['impressions'];
        }
        $links = $pdo->query(
            "SELECT sa.article_id, j.url_prefix, c.slug AS category_slug, sc.slug AS subcategory_slug, s.slug
             FROM subject_articles sa
             JOIN subjects s ON s.id = sa.subject_id AND s.status = 'published'
             JOIN subcategories sc ON sc.id = s.subcategory_id
             JOIN categories c ON c.id = sc.category_id
             JOIN jurisdictions j ON j.id = c.jurisdiction_id"
        )->fetchAll();
        foreach ($links as $l) {
            $url = rtrim(subjectUrl((string) $l['url_prefix'], $l['category_slug'], $l['subcategory_slug'], $l['slug']), '/');
            $traffic[(int) $l['article_id']] = ($traffic[(int) $l['article_id']] ?? 0) + ($impr[$url] ?? 0);
        }
    } catch (Throwable $e) {
        $traffic = [];
    }
    foreach ($cands as &$c) {
        $c['impressions'] = $traffic[(int) $c['id']] ?? 0;
    }
    unset($c);

    $recent = [];
    $rows = $pdo->query(
        "SELECT j.code, COUNT(*) AS n FROM article_templates a JOIN jurisdictions j ON j.id = a.jurisdiction_id
         WHERE a.released_at >= DATE_SUB(NOW(), INTERVAL " . ARTICLES_COUNTRY_WINDOW_DAYS . " DAY) GROUP BY j.code"
    )->fetchAll();
    foreach ($rows as $r) {
        $recent[$r['code']] = (int) $r['n'];
    }

    $maxPages = max(array_column($cands, 'page_count'));
    $maxImpr = max(array_column($cands, 'impressions'));
    $left = array_count_values(array_column($cands, 'code')); // articles still waiting, per country
    $ordered = [];
    while ($cands) {
        $remaining = count($cands);
        $recentTotal = array_sum($recent);
        $best = null;
        foreach ($cands as $i => $c) {
            $fair = $left[$c['code']] / $remaining;
            $actual = $recentTotal > 0 ? (($recent[$c['code']] ?? 0) / $recentTotal) : 0.0;
            $countryPart = max(0.0, min(1.0, (($fair - $actual) + 1) / 2));
            $demandPart = $maxPages > 0 ? log(1 + $c['page_count']) / log(1 + $maxPages) : 0.0;
            $trafficPart = $maxImpr > 0 ? log(1 + $c['impressions']) / log(1 + $maxImpr) : 0.0;
            $score = ARTICLES_WEIGHT_DEMAND * $demandPart + ARTICLES_WEIGHT_COUNTRY * $countryPart + ARTICLES_WEIGHT_TRAFFIC * $trafficPart;
            // Strictly greater, and $cands is in id order, so a tie keeps the oldest article.
            if ($best === null || $score > $best['score'] + 1e-9) {
                $best = ['i' => $i, 'score' => $score, 'fair' => $fair, 'actual' => $actual,
                         'parts' => ['demand' => $demandPart, 'country' => $countryPart, 'traffic' => $trafficPart]];
            }
        }
        $pick = $cands[$best['i']];
        $pick['score'] = $best['score'];
        $pick['fair'] = $best['fair'];
        $pick['actual'] = $best['actual'];
        $pick['parts'] = $best['parts']; // the three scored parts, for the admin timeline
        $ordered[] = $pick;
        // Count the pick as released so the next pick sees the shifted shares.
        $recent[$pick['code']] = ($recent[$pick['code']] ?? 0) + 1;
        $left[$pick['code']]--;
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
