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

/** One released article of a country by slug, or null (which the page turns into a 404). */
function getArticleForCountry(int $countryId, string $slug): ?array
{
    $stmt = getDbConnection()->prepare(
        "SELECT * FROM article_templates
         WHERE jurisdiction_id = :c AND slug = :s AND status = 'published' AND released_at IS NOT NULL LIMIT 1"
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
