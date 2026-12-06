<?php
/**
 * The glossary: reading terms, their addresses, and linking them from page text.
 *
 * One glossary per country (migration 044). Definitions explain a concept and never state a figure, so the glossary
 * holds no numbers that can go stale; a term points at the fact pages that hold the live figures.
 *
 * TERM PAGES AND THE QUALITY BAR. A term gets its own page (/uk/glossary/personal-allowance/) only when it has
 * enough to say: a body of text, an official source, and at least GLOSSARY_PAGE_MIN_LINKS related published pages
 * or terms. A term without that stays an entry on the A-Z page (/uk/glossary/#personal-allowance) and has no page of
 * its own, so thin pages never reach search engines.
 *
 * AUTO-LINKING. On a fact page, the explanation's plain text is scanned for terms and aliases and the FIRST
 * occurrence of each term is linked (glossaryAutoLinkStart() before renderExplanation(), then renderExplanation()
 * calls glossaryLinkText() on each piece of plain text). Headings, existing links, figure cards and meta text are
 * never touched. It is done when the page is drawn, so adding a term needs no re-import of page text.
 */

/** A term page needs a body, a source and at least this many related published pages and terms in all. */
const GLOSSARY_PAGE_MIN_LINKS = 2;

function glossaryUrl(string $countryPrefix): string
{
    return '/' . rawurlencode($countryPrefix) . '/glossary/';
}

function glossaryTermUrl(string $countryPrefix, string $slug): string
{
    return glossaryUrl($countryPrefix) . rawurlencode($slug) . '/';
}

/**
 * Every term for a country, A to Z, each with:
 *   page_count      published fact pages linked to it
 *   related_count   published related terms (either direction)
 *   has_page        true when the term qualifies for its own page (see the quality bar above)
 * Cached for the request. $publishedOnly false (the importer and admin) includes drafts.
 *
 * @return array[]
 */
function getGlossaryTerms(int $countryId, bool $publishedOnly = true): array
{
    static $cache = [];
    $key = $countryId . ($publishedOnly ? 'p' : 'a');
    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $sql = "SELECT t.*,
                   (SELECT COUNT(*) FROM glossary_term_subjects ts
                    JOIN subjects s ON s.id = ts.subject_id AND s.status = 'published'
                    WHERE ts.term_id = t.id) AS page_count,
                   -- The outer table (t) can only be referred to in a WHERE inside a subquery, not in a JOIN's ON.
                   (SELECT COUNT(*) FROM glossary_term_related r, glossary_terms o
                    WHERE (r.term_id = t.id OR r.related_term_id = t.id)
                      AND o.id = IF(r.term_id = t.id, r.related_term_id, r.term_id) AND o.status = 'published') AS related_count
            FROM glossary_terms t
            WHERE t.jurisdiction_id = :cid" . ($publishedOnly ? " AND t.status = 'published'" : '') . '
            ORDER BY t.term';
    try {
        $stmt = getDbConnection()->prepare($sql);
        $stmt->execute(['cid' => $countryId]);
        $fetched = $stmt->fetchAll();
    } catch (PDOException $e) {
        // The glossary tables do not exist yet (code deployed a moment before migration 044 ran): the glossary is
        // simply empty, so no page, footer or sitemap breaks in the gap.
        return $cache[$key] = [];
    }

    $terms = [];
    foreach ($fetched as $row) {
        $row['has_page'] = glossaryTermHasPage($row);
        $terms[] = $row;
    }
    // MySQL's collation ordering can differ from a reader's idea of A to Z (case, accents), so sort here too.
    usort($terms, fn($a, $b) => strcasecmp($a['term'], $b['term']));
    return $cache[$key] = $terms;
}

/** Does this term (a row from getGlossaryTerms) qualify for its own page? */
function glossaryTermHasPage(array $term): bool
{
    return $term['status'] === 'published'
        && trim((string) $term['body']) !== ''
        && trim((string) $term['source_url']) !== ''
        && ((int) $term['page_count'] + (int) $term['related_count']) >= GLOSSARY_PAGE_MIN_LINKS
        // Released by the glossary drip (migration 049). Until then the term is an A-Z entry only, so term pages go out
        // slowly like fact pages. A missing column (code live a moment before the migration) reads as not released.
        && !empty($term['page_released_at']);
}

// Glossary page drip settings (includes/job-handlers/drip-glossary.php, /admin/drip.php).
const GLOSSARY_PER_DAY_SETTING = 'glossary_pages_per_day';
const GLOSSARY_LAST_RELEASE_SETTING = 'glossary_last_release_at';
const GLOSSARY_DEFAULT_PER_DAY = 4;
const GLOSSARY_MAX_PER_DAY = 24;

/** Glossary term pages released a day. 0 pauses. */
function getGlossaryPerDay(PDO $pdo): int
{
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = :k');
        $stmt->execute(['k' => GLOSSARY_PER_DAY_SETTING]);
        $saved = $stmt->fetchColumn();
        if ($saved !== false && ctype_digit((string) $saved)) {
            return min(GLOSSARY_MAX_PER_DAY, (int) $saved);
        }
    } catch (Throwable $e) {
        // app_settings comes from migration 041; use the default if it is missing.
    }
    return GLOSSARY_DEFAULT_PER_DAY;
}

function setGlossaryPerDay(PDO $pdo, int $perDay): void
{
    if ($perDay < 0 || $perDay > GLOSSARY_MAX_PER_DAY) {
        throw new InvalidArgumentException('Pages a day must be between 0 and ' . GLOSSARY_MAX_PER_DAY . '.');
    }
    $pdo->prepare(
        "INSERT INTO app_settings (setting_key, setting_value) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    )->execute(['k' => GLOSSARY_PER_DAY_SETTING, 'v' => (string) $perDay]);
}

/** Seconds since the last glossary release, or null if none yet (so the first release is not delayed). */
function glossarySecondsSinceRelease(PDO $pdo): ?int
{
    $stmt = $pdo->prepare('SELECT TIMESTAMPDIFF(SECOND, setting_value, NOW()) FROM app_settings WHERE setting_key = :k');
    $stmt->execute(['k' => GLOSSARY_LAST_RELEASE_SETTING]);
    $v = $stmt->fetchColumn();
    return ($v === false || $v === null) ? null : (int) $v;
}

// Glossary drip ordering (changed 6 Dec 2026): scored like the pages drip (includes/drip-plan.php) so the countries mix
// instead of going one after another. Weights add up to 1.0. Pins and needed-by dates do not apply to terms.
const GLOSSARY_WEIGHT_DEMAND  = 0.45; // published fact pages that use the term (log-scaled against the best waiting term)
const GLOSSARY_WEIGHT_COUNTRY = 0.35; // country furthest behind its fair share of releases
const GLOSSARY_WEIGHT_LINKS   = 0.20; // related published terms (log-scaled)
const GLOSSARY_COUNTRY_WINDOW_DAYS = 14;

/**
 * Terms that would qualify for their own page but are still waiting for the glossary drip, in release order, across
 * every active country. Used by the drip_glossary job and /admin/drip.php. Only active countries (a hidden country's
 * term page could not be seen anyway).
 *
 * ORDER: each pick takes the highest score of
 *   demand 0.45 (fact pages using the term) + country 0.35 + links 0.20 (related terms).
 * Country part: the country's share of the terms still waiting is its fair share; its actual share is its share of
 * glossary releases in the last 14 days. Behind its fair share scores high, ahead scores low (same formula as the pages
 * drip). The list is built one pick at a time, counting each pick as released, so the "next 20" on the admin page is
 * the real order the job will follow (until something changes). Ties go to the oldest term (lowest id).
 *
 * @return array[] each: id, term, slug, code (country), page_count, related_count, score, fair, actual, parts (demand, country, links)
 */
function glossaryReleaseQueue(PDO $pdo): array
{
    $cands = $pdo->query(
        "SELECT x.* FROM (
            SELECT t.id, t.term, t.slug, j.code,
                   (SELECT COUNT(*) FROM glossary_term_subjects ts
                    JOIN subjects s ON s.id = ts.subject_id AND s.status = 'published'
                    WHERE ts.term_id = t.id) AS page_count,
                   (SELECT COUNT(*) FROM glossary_term_related r, glossary_terms o
                    WHERE (r.term_id = t.id OR r.related_term_id = t.id)
                      AND o.id = IF(r.term_id = t.id, r.related_term_id, r.term_id) AND o.status = 'published') AS related_count
            FROM glossary_terms t
            JOIN jurisdictions j ON j.id = t.jurisdiction_id AND j.is_active = 1
            WHERE t.status = 'published' AND t.page_released_at IS NULL
              AND t.body IS NOT NULL AND TRIM(t.body) <> '' AND TRIM(t.source_url) <> ''
         ) x
         WHERE x.page_count + x.related_count >= " . GLOSSARY_PAGE_MIN_LINKS . "
         ORDER BY x.id"
    )->fetchAll();
    if (!$cands) {
        return [];
    }

    // Releases per country in the window (the "actual" share). Falls back to none if migration 049 is not applied.
    $recent = [];
    try {
        $rows = $pdo->query(
            "SELECT j.code, COUNT(*) AS n FROM glossary_terms t JOIN jurisdictions j ON j.id = t.jurisdiction_id
             WHERE t.page_released_at >= DATE_SUB(NOW(), INTERVAL " . GLOSSARY_COUNTRY_WINDOW_DAYS . " DAY) GROUP BY j.code"
        )->fetchAll();
        foreach ($rows as $r) {
            $recent[$r['code']] = (int) $r['n'];
        }
    } catch (Throwable $e) {
        $recent = [];
    }

    $maxPages = max(array_column($cands, 'page_count'));
    $maxLinks = max(array_column($cands, 'related_count'));
    $left = array_count_values(array_column($cands, 'code')); // terms still waiting, per country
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
            $linksPart = $maxLinks > 0 ? log(1 + $c['related_count']) / log(1 + $maxLinks) : 0.0;
            $score = GLOSSARY_WEIGHT_DEMAND * $demandPart + GLOSSARY_WEIGHT_COUNTRY * $countryPart + GLOSSARY_WEIGHT_LINKS * $linksPart;
            // Strictly greater, and $cands is in id order, so a tie keeps the oldest term.
            if ($best === null || $score > $best['score'] + 1e-9) {
                $best = ['i' => $i, 'score' => $score, 'fair' => $fair, 'actual' => $actual,
                         'parts' => ['demand' => $demandPart, 'country' => $countryPart, 'links' => $linksPart]];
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

/** One published term by its address, or null. */
function getGlossaryTermBySlug(int $countryId, string $slug): ?array
{
    foreach (getGlossaryTerms($countryId) as $term) {
        if ($term['slug'] === $slug) {
            return $term;
        }
    }
    return null;
}

/** Where a link to the term should go: its own page, or its entry on the A-Z page when it has no page. */
function glossaryLinkTarget(array $term, string $countryPrefix): string
{
    return $term['has_page']
        ? glossaryTermUrl($countryPrefix, $term['slug'])
        : glossaryUrl($countryPrefix) . '#' . rawurlencode($term['slug']);
}

/**
 * The published fact pages a term relates to: name and address, by name.
 *
 * @return array[] each ['name' => ..., 'url' => ..., 'trail' => 'Category › Subcategory']
 */
function getGlossaryTermPages(int $termId): array
{
    $stmt = getDbConnection()->prepare(
        "SELECT s.name, s.slug, sc.slug AS subcategory_slug, sc.name AS subcategory_name,
                c.slug AS category_slug, c.name AS category_name, j.url_prefix
         FROM glossary_term_subjects ts
         JOIN subjects s ON s.id = ts.subject_id AND s.status = 'published'
         JOIN subcategories sc ON sc.id = s.subcategory_id
         JOIN categories c ON c.id = sc.category_id
         JOIN jurisdictions j ON j.id = c.jurisdiction_id
         WHERE ts.term_id = :id
         ORDER BY s.name"
    );
    $stmt->execute(['id' => $termId]);
    $pages = [];
    foreach ($stmt->fetchAll() as $row) {
        $pages[] = [
            'name'  => $row['name'],
            'url'   => subjectUrl($row['url_prefix'], $row['category_slug'], $row['subcategory_slug'], $row['slug']),
            'trail' => $row['category_name'] . ' › ' . $row['subcategory_name'],
        ];
    }
    return $pages;
}

/**
 * The published terms related to a term, from either side of the pair.
 *
 * @return array[] term rows (from getGlossaryTerms) ordered by term
 */
function getGlossaryRelatedTerms(array $term): array
{
    $stmt = getDbConnection()->prepare(
        'SELECT IF(term_id = :id, related_term_id, term_id) AS other
         FROM glossary_term_related WHERE term_id = :id2 OR related_term_id = :id3'
    );
    $stmt->execute(['id' => $term['id'], 'id2' => $term['id'], 'id3' => $term['id']]);
    $ids = array_map('intval', array_column($stmt->fetchAll(), 'other'));

    $related = [];
    foreach (getGlossaryTerms((int) $term['jurisdiction_id']) as $candidate) {
        if (in_array((int) $candidate['id'], $ids, true)) {
            $related[] = $candidate;
        }
    }
    return $related;
}

// ------------------------------------------------------------
// Auto-linking
// ------------------------------------------------------------

/**
 * The state of the auto-linker for the page being drawn, or null when it is off. Returned by reference so the start,
 * stop and text functions share one copy. Off by default: only a page that calls glossaryAutoLinkStart() gets links.
 */
function &glossaryLinkState(): ?array
{
    static $state = null;
    return $state;
}

/**
 * Turn auto-linking on for the page about to be drawn. Builds one pattern from every published term and alias of the
 * country (longest first, so "Personal Savings Allowance" wins over "Personal Allowance"). $excludeTermId leaves a
 * term out, so a term's own page does not link to itself.
 *
 * A term with link_mode "off" is never matched. "exact" matches only in the written case; "auto" ignores case.
 */
function glossaryAutoLinkStart(array $country, ?int $excludeTermId = null): void
{
    $state = &glossaryLinkState();
    $state = null;

    $phrases = []; // [escaped phrase, term, caseSensitive]
    foreach (getGlossaryTerms((int) $country['id']) as $term) {
        if ($term['link_mode'] === 'off' || (int) $term['id'] === $excludeTermId) {
            continue;
        }
        $words = array_filter(array_map('trim', explode('|', $term['term'] . '|' . (string) $term['aliases'])), 'strlen');
        foreach (array_unique($words) as $word) {
            $phrases[] = [$word, $term, $term['link_mode'] === 'exact'];
        }
    }
    if (!$phrases) {
        return;
    }
    // Longest phrase first so a longer term is not swallowed by a shorter one inside it.
    usort($phrases, fn($a, $b) => mb_strlen($b[0]) <=> mb_strlen($a[0]));

    $alternatives = [];
    $byExact = [];
    $byLower = [];
    foreach ($phrases as [$word, $term, $caseSensitive]) {
        // The page text is already HTML-escaped when it reaches the linker, so match the escaped form of the phrase.
        $quoted = preg_quote(e($word), '/');
        $alternatives[] = ($caseSensitive ? '(?-i:' : '(?i:') . $quoted . ')';
        if ($caseSensitive) {
            $byExact[e($word)] = $term;
        } else {
            $byLower[mb_strtolower(e($word))] = $term;
        }
    }

    $state = [
        // Not inside a longer word or a hyphenated compound ("self-employed" must not link "employed").
        'pattern' => '/(?<![\p{L}\p{N}_-])(' . implode('|', $alternatives) . ')(?![\p{L}\p{N}_-])/u',
        'exact'   => $byExact,
        'lower'   => $byLower,
        'prefix'  => $country['url_prefix'],
        'seen'    => [], // term ids already linked on this page: only the first mention is linked
    ];
}

/** Turn auto-linking off (so later text, in the admin preview of another page for instance, is left alone). */
function glossaryAutoLinkStop(): void
{
    $state = &glossaryLinkState();
    $state = null;
}

/**
 * Link the first mention of each glossary term in a piece of already-escaped HTML text.
 * Only the text between tags is touched (so a **bold** term, already <strong>, is linked inside the bold).
 * The caller passes plain-text pieces only, never ones that already hold a link.
 */
function glossaryLinkText(string $escapedHtml): string
{
    $state = &glossaryLinkState();
    if ($state === null || $escapedHtml === '') {
        return $escapedHtml;
    }

    // Even positions are text, odd positions are tags.
    $pieces = preg_split('/(<[^>]*>)/', $escapedHtml, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($pieces as $i => $piece) {
        if ($i % 2 === 1 || $piece === '') {
            continue;
        }
        $pieces[$i] = preg_replace_callback($state['pattern'], function ($m) use (&$state) {
            $term = $state['exact'][$m[1]] ?? $state['lower'][mb_strtolower($m[1])] ?? null;
            if ($term === null || isset($state['seen'][$term['id']])) {
                return $m[0];
            }
            $state['seen'][$term['id']] = true;
            // A dotted underline marks a glossary link; the definition shows as a tooltip on hover (it is extra, not
            // the only way to reach it: the link goes to the term). e() is applied to the stored text.
            return '<a href="' . e(glossaryLinkTarget($term, $state['prefix'])) . '" class="link decoration-dotted underline-offset-4"'
                . ' title="' . e($term['short_definition']) . '">' . $m[1] . '</a>';
        }, $piece);
    }
    return implode('', $pieces);
}

// ------------------------------------------------------------
// Checks used by the importer (scripts/import-glossary.php)
// ------------------------------------------------------------

/**
 * Problems with a definition's or body's wording. Errors stop the import; warnings are only reported.
 * The rules are in docs/house-style/glossary.md: no figures, no words that date the text, no {placeholders}.
 *
 * @return array{errors: string[], warnings: string[]}
 */
function checkGlossaryText(string $label, string $text): array
{
    $errors = [];
    $warnings = [];

    // A glossary holds no numbers that can go stale: the figure lives on the fact page.
    if (preg_match('/[£$€]\s?\d|\d\s?%|\d\s?(?:per ?cent|percent)\b/iu', $text)) {
        $errors[] = "$label states a figure (an amount or a percentage). Definitions explain the concept; the fact page holds the figure.";
    }
    if (preg_match('/[{}]/', $text)) {
        $errors[] = "$label contains a { or } (placeholders are not used in the glossary).";
    }
    if (preg_match('/\b(currently|this year|recently|at the moment|today|latest|nowadays)\b/i', $text, $m)) {
        $errors[] = "$label uses a word that dates the text (\"{$m[1]}\"), against the house style.";
    }
    if (preg_match('/\b(you should|we recommend|best|cheapest|worth it)\b/i', $text, $m)) {
        $warnings[] = "$label may read as advice (\"{$m[1]}\"): say what it is, not what to do.";
    }
    if (preg_match('/\d/', $text)) {
        $warnings[] = "$label contains a digit: check it is a date or a name, not a figure that can change.";
    }
    return ['errors' => $errors, 'warnings' => $warnings];
}
