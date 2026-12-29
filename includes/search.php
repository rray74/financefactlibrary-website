<?php
/**
 * Site search: finds published fact pages (subjects), released guides (articles) and published glossary terms for a
 * typed query. Used by public/search.php, through searchSite().
 *
 * No search index and no schema change: the site has a few thousand entries at most, so each search reads what is
 * published for the country (or for every live country) and scores it in PHP. If the site grows much past that, a MySQL FULLTEXT index is the next step.
 *
 * How a query is read
 *   - It is lower-cased, anything that is not a letter or number becomes a space ("2-year" is "2 year"), and it is
 *     cut to SEARCH_MAX_TERMS words. One-letter words are ignored.
 *   - EVERY word must be found somewhere on the page (name, section names, figure labels, description, or the
 *     page text), otherwise the page is not a result.
 *   - Question and joining words (SEARCH_IGNORED_WORDS) are dropped, so "what is APR" reads as "APR". A query made
 *     only of them is searched as typed.
 *   - The few words in SEARCH_WHOLE_WORDS must match a whole word, so "APR" does not find "April".
 *   - Otherwise a word matches the START of a word on the page, so "rate" finds "rates" and "ni" does not find "mining".
 *     A trailing "s" is dropped from the query first ("rates" becomes "rate", "duties" becomes "duty").
 *   - A few abbreviations are widened with their full wording (SEARCH_SYNONYMS), because readers type "sdlt" and
 *     the page says "Stamp Duty".
 *
 * How results are ranked (higher first, then A to Z): a match in the page name counts most, then the figure labels,
 * the section names, the description, and last the page text. A page whose name IS the query, starts with it or
 * contains it as a phrase gets a bonus.
 *
 * Guides and terms are matched the same way (a guide: title, then summary and description, then body; a term: the term
 * and its other spellings, then the short definition, then the body). Each kind is ranked in its own group. The groups
 * are shown as pages, guides, terms. A query which IS a term or one of its spellings ("APR") also lifts that term out
 * into a "Definition" group at the top, because the reader may be asking what the word means; other terms stay last.
 *
 * The query is never written to the database, a log or a file (the privacy page says the site does not track
 * visitors), and it only reaches SQL as the country id: the scoring happens in PHP.
 */

/** Most words of a query that are used; the rest are ignored (also bounds the work done per search). */
const SEARCH_MAX_TERMS = 8;
/** Longest query read, in characters. The search box has the same maxlength. */
const SEARCH_MAX_LENGTH = 80;
/** Most fact pages shown. */
const SEARCH_MAX_RESULTS = 30;
/** Most guides, and most glossary terms, shown. */
const SEARCH_MAX_GUIDES = 10;
const SEARCH_MAX_TERM_RESULTS = 10;

/** Words that carry no meaning in a search. Compared before stemming ("does" would otherwise become "doe"). */
const SEARCH_IGNORED_WORDS = [
    'what', 'whats', 'is', 'are', 'how', 'much', 'many', 'do', 'does', 'can', 'my', 'when', 'where', 'which', 'who',
    'why', 'the', 'an', 'of', 'to', 'for', 'in', 'on',
];

/** Query words that must match a whole word (or its plural), because they also begin an unrelated common word. */
const SEARCH_WHOLE_WORDS = ['apr'];

/**
 * Words a reader types that the pages spell out. Each key, once normalised, is widened to ALSO match the
 * alternatives (any one is enough). Keep it short and to abbreviations and near-synonyms; it is read by
 * searchTermAlternatives().
 */
const SEARCH_SYNONYMS = [
    'sdlt'       => ['stamp duty'],
    'cgt'        => ['capital gains'],
    'ni'         => ['national insurance'],
    'nic'        => ['national insurance'],
    'nics'       => ['national insurance'],
    'pension'    => ['retirement'],
    'retirement' => ['pension', 'superannuation', 'kiwisaver'],
    'super'      => ['superannuation'],
    'gst'        => ['goods and services tax'],
    'vat'        => ['value added tax'],
    'deposit'    => ['down payment'],
    'allowance'  => ['exemption'],
];

/**
 * Lower-case text, drop {placeholders}, turn everything that is not a letter or number into a single space.
 * The same function reads the query and the page text, so both are compared in one shape.
 */
function searchNormalise(string $text): string
{
    $text = preg_replace('/\{[^}]*\}/u', ' ', $text);      // placeholders such as {fact:uk_base_rate}
    $text = strtolower($text);                              // ASCII only; the regexes below match case-insensitively
    $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);  // punctuation and symbols (including £ and %)
    return trim((string) $text);
}

/** "rates" to "rate", "duties" to "duty". Words of 3 letters or fewer, and "ss" endings, are left alone. */
function searchStem(string $word): string
{
    $length = strlen($word);
    if ($length > 4 && substr($word, -3) === 'ies') {
        return substr($word, 0, -3) . 'y';
    }
    if ($length > 3 && substr($word, -1) === 's' && substr($word, -2) !== 'ss') {
        return substr($word, 0, -1);
    }
    return $word;
}

/**
 * The words of a query, normalised, stemmed, de-duplicated and capped. One-letter words are dropped.
 *
 * @return string[]
 */
function searchTerms(string $query): array
{
    $query = substr($query, 0, SEARCH_MAX_LENGTH * 4); // bytes, so a long string is cut before any heavier work
    $words = explode(' ', searchNormalise($query));
    // Drop the question and joining words, unless that would leave nothing to search for.
    $meaningful = array_diff($words, SEARCH_IGNORED_WORDS);
    if (implode('', $meaningful) !== '') {
        $words = $meaningful;
    }
    $terms = [];
    foreach ($words as $word) {
        if ($word === '' || preg_match('/^\p{L}$/u', $word)) {
            continue;
        }
        $terms[searchStem($word)] = true;
        if (count($terms) >= SEARCH_MAX_TERMS) {
            break;
        }
    }
    return array_keys($terms);
}

/**
 * Every spelling that counts as a match for one query word: itself plus any synonyms (normalised the same way).
 *
 * @return string[]
 */
function searchTermAlternatives(string $term): array
{
    $alternatives = [$term];
    foreach (SEARCH_SYNONYMS[$term] ?? [] as $synonym) {
        $alternatives[] = searchNormalise($synonym);
    }
    return $alternatives;
}

/** True if $text (already normalised) has a word starting with $term, or the phrase $term starting at a word. */
function searchHasWordStart(string $text, string $term): bool
{
    $end = in_array($term, SEARCH_WHOLE_WORDS, true) ? 's?(?![\p{L}\p{N}])' : '';
    return $text !== '' && preg_match('/(?<![\p{L}\p{N}])' . preg_quote($term, '/') . $end . '/u', $text) === 1;
}

/**
 * Score one entry against the query words, or null if any word is found nowhere (it is then not a result).
 * $fields is part name => normalised text; $weights gives the points for a word found in that part. $fields['name']
 * earns the whole-query bonus.
 *
 * @param string[] $terms from searchTerms()
 */
function searchScore(array $fields, array $weights, array $terms, string $query): ?int
{
    $score = 0;
    foreach ($terms as $term) {
        $alternatives = searchTermAlternatives($term);
        $termScore = 0;
        foreach ($fields as $field => $text) {
            foreach ($alternatives as $alternative) {
                if (searchHasWordStart($text, $alternative)) {
                    $termScore += $weights[$field];
                    break; // one count per part of the entry, however many synonyms hit
                }
            }
        }
        if ($termScore === 0) {
            return null;
        }
        $score += $termScore;
    }

    // Bonus for the whole query being the name, starting the name, or appearing in it as a phrase.
    $phrase = implode(' ', $terms);
    $typed = searchNormalise($query); // as typed, ignored words included
    if ($fields['name'] === $phrase || $fields['name'] === $typed) {
        $score += 100;
    } elseif (str_starts_with($fields['name'], $phrase) || str_starts_with($fields['name'], $typed)) {
        $score += 80; // larger than anything the other parts can add, so "income tax" finds "Income Tax ..." first
    } elseif (count($terms) > 1 && (str_contains($fields['name'], $phrase) || str_contains($fields['name'], $typed))) {
        $score += 50;
    }
    return $score;
}

/** Best first, then A to Z (then by country, so equal names keep one order), cut to $limit. */
function searchRank(array $results, int $limit): array
{
    usort($results, fn($a, $b) => [$b['score'], $a['name'], $a['country_code']] <=> [$a['score'], $b['name'], $b['country_code']]);
    return array_slice($results, 0, $limit);
}

/** The live countries to search: the one with $countryId, or all of them when it is null. */
function searchCountries(?int $countryId): array
{
    return array_values(array_filter(
        getActiveCountries(),
        fn($c) => !empty($c['url_prefix']) && ($countryId === null || (int) $c['id'] === $countryId)
    ));
}

/**
 * Search everything published: fact pages, guides and glossary terms.
 *
 * @return array[] the groups that have results, in display order: each ['type' => 'page'|'guide'|'term',
 *                 'heading' => ..., 'limit' => ..., 'results' => [...]]
 */
function searchSite(?int $countryId, string $query): array
{
    $termResults = searchGlossary($countryId, $query);
    $definitions = array_values(array_filter($termResults, fn($r) => $r['exact']));
    $otherTerms = array_values(array_filter($termResults, fn($r) => !$r['exact']));
    $groups = [
        ['type' => 'term', 'heading' => count($definitions) === 1 ? 'Definition' : 'Definitions', 'limit' => SEARCH_MAX_TERM_RESULTS, 'results' => $definitions],
        ['type' => 'page', 'heading' => 'Pages', 'limit' => SEARCH_MAX_RESULTS, 'results' => searchSubjects($countryId, $query)],
        ['type' => 'guide', 'heading' => 'Guides', 'limit' => SEARCH_MAX_GUIDES, 'results' => searchGuides($countryId, $query)],
        // The definitions and the other terms share one limit, so this group is "full" at whatever is left of it.
        ['type' => 'term', 'heading' => $definitions ? 'Other terms' : 'Terms', 'limit' => SEARCH_MAX_TERM_RESULTS - count($definitions), 'results' => $otherTerms],
    ];
    return array_values(array_filter($groups, fn($g) => $g['results'] !== []));
}

/**
 * Released guides (articles). Same result shape as searchSubjects().
 *
 * @return array[]
 */
function searchGuides(?int $countryId, string $query): array
{
    $terms = searchTerms($query);
    if ($terms === []) {
        return [];
    }

    $weights = ['name' => 40, 'description' => 8, 'text' => 3];
    $results = [];
    foreach (searchCountries($countryId) as $country) {
        foreach (getArticles((int) $country['id']) as $article) { // released ones only
            $score = searchScore([
                'name'        => searchNormalise($article['title']),
                'description' => searchNormalise($article['summary'] . ' ' . $article['meta_description']),
                'text'        => searchNormalise((string) $article['body']),
            ], $weights, $terms, $query);
            if ($score === null) {
                continue;
            }
            $results[] = [
                'name'              => $article['title'],
                'url'               => guideUrl($country['url_prefix'], $article['slug']),
                'trail'             => 'Guide',
                'description'       => (string) $article['summary'],
                'score'             => $score,
                'country_code'      => $country['code'],
                'country_adjective' => countryAdjective($country),
            ];
        }
    }
    $results = searchRank($results, SEARCH_MAX_GUIDES);

    // Fill {placeholders} only in the summaries shown, as on the guide itself.
    foreach ($results as &$result) {
        $keys = articleFactKeys($result['description']);
        $facts = $keys ? getFactsByKeys($keys) : [];
        $result['description'] = trim((string) fillPlaceholders($result['description'], $result['country_code'], $facts));
    }
    unset($result);
    return $results;
}

/**
 * Published glossary terms. A term with its own page links to it, the others to their entry on the A-Z page.
 *
 * @return array[] same shape as searchSubjects(), plus 'exact': the query is the term or one of its other spellings
 */
function searchGlossary(?int $countryId, string $query): array
{
    $terms = searchTerms($query);
    if ($terms === []) {
        return [];
    }
    $phrase = implode(' ', $terms);

    $weights = ['name' => 40, 'aliases' => 30, 'description' => 8, 'text' => 3];
    $results = [];
    foreach (searchCountries($countryId) as $country) {
        foreach (getGlossaryTerms((int) $country['id']) as $term) { // published ones only
            $aliases = array_filter(array_map('trim', explode('|', (string) $term['aliases'])), 'strlen');
            $score = searchScore([
                'name'        => searchNormalise($term['term']),
                'aliases'     => searchNormalise(implode(' ', $aliases)),
                'description' => searchNormalise($term['short_definition']),
                'text'        => searchNormalise((string) $term['body']),
            ], $weights, $terms, $query);
            if ($score === null) {
                continue;
            }
            // Compared stemmed on both sides, so "dividends" is the term "Dividend".
            $exact = false;
            foreach (array_merge([$term['term']], $aliases) as $spelling) {
                if (implode(' ', searchTerms($spelling)) === $phrase) {
                    $exact = true;
                    $score += 200; // above any partial match
                    break;
                }
            }
            $results[] = [
                'name'              => $term['term'],
                'url'               => glossaryLinkTarget($term, $country['url_prefix']),
                'trail'             => 'Glossary',
                'description'       => $term['short_definition'],
                'score'             => $score,
                'exact'             => $exact,
                'country_code'      => $country['code'],
                'country_adjective' => countryAdjective($country),
            ];
        }
    }
    return searchRank($results, SEARCH_MAX_TERM_RESULTS);
}

/**
 * Search the published fact pages. $countryId limits it to one country, null searches every live country.
 *
 * @return array[] best first: each has name, url, trail (e.g. "Mortgages › Fixed-rate mortgages"), description,
 *                 score and country_code / country_adjective (so an all-country list can say which country)
 */
function searchSubjects(?int $countryId, string $query): array
{
    $terms = searchTerms($query);
    if ($terms === []) {
        return [];
    }

    $pdo = getDbConnection();
    $sql = "SELECT s.id, s.name, s.slug, s.intro, s.meta_description, s.explanation,
                   sc.name AS subcategory_name, sc.slug AS subcategory_slug,
                   c.name AS category_name, c.slug AS category_slug,
                   j.url_prefix, j.code AS country_code
            FROM subjects s
            JOIN subcategories sc ON sc.id = s.subcategory_id
            JOIN categories c ON c.id = sc.category_id
            JOIN jurisdictions j ON j.id = c.jurisdiction_id
            WHERE s.status = 'published' AND j.is_active = 1 AND j.url_prefix IS NOT NULL"
         . ($countryId !== null ? ' AND j.id = :jid' : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute($countryId !== null ? ['jid' => $countryId] : []);
    $subjects = $stmt->fetchAll();
    if (!$subjects) {
        return [];
    }

    // Figure labels (card names) for every page found, in one query. Retired figures are not on the page, so they
    // are not searched either.
    $labels = [];
    $ids = array_map('intval', array_column($subjects, 'id'));
    $labelRows = $pdo->query(
        "SELECT sf.subject_id, f.label FROM subject_facts sf JOIN facts f ON f.id = sf.fact_id
         WHERE f.status <> 'retired' AND sf.subject_id IN (" . implode(',', $ids) . ')'
    )->fetchAll();
    foreach ($labelRows as $row) {
        $labels[(int) $row['subject_id']][] = $row['label'];
    }

    $countriesByPrefix = [];
    foreach (getActiveCountries() as $country) {
        $countriesByPrefix[$country['url_prefix']] = $country;
    }

    // Weight of a match in each part of the page.
    $weights = ['name' => 40, 'labels' => 15, 'trail' => 10, 'description' => 8, 'text' => 3];
    $results = [];
    foreach ($subjects as $subject) {
        $fields = [
            'name'        => searchNormalise($subject['name']),
            'labels'      => searchNormalise(implode(' ', $labels[(int) $subject['id']] ?? [])),
            'trail'       => searchNormalise($subject['category_name'] . ' ' . $subject['subcategory_name']),
            'description' => searchNormalise((string) $subject['meta_description'] . ' ' . (string) $subject['intro']),
            'text'        => searchNormalise((string) $subject['explanation']),
        ];

        $score = searchScore($fields, $weights, $terms, $query);
        if ($score === null) {
            continue;
        }

        $country = $countriesByPrefix[$subject['url_prefix']] ?? ['code' => $subject['country_code'], 'name' => strtoupper($subject['url_prefix'])];
        // The description is shown as on the listing pages: the page's meta description, else its intro. Both can
        // hold {placeholders}; they are filled in below, after the list is cut to the results shown.
        $description = trim((string) $subject['meta_description']);
        if ($description === '') {
            $description = trim((string) $subject['intro']);
        }
        $results[] = [
            'name'              => $subject['name'],
            'url'               => subjectUrl($subject['url_prefix'], $subject['category_slug'], $subject['subcategory_slug'], $subject['slug']),
            'trail'             => $subject['category_name'] . ' › ' . $subject['subcategory_name'],
            'description'       => $description,
            'score'             => $score,
            'subject_id'        => (int) $subject['id'],
            'country_code'      => $subject['country_code'],
            'country_adjective' => countryAdjective($country),
        ];
    }

    $results = searchRank($results, SEARCH_MAX_RESULTS);

    // Fill {placeholders} (figures, tax year) only for the results actually shown: it can need a query per page.
    foreach ($results as &$result) {
        $result['description'] = trim((string) fillSubjectPlaceholders($result['description'], $result['subject_id'], $result['country_code']));
    }
    unset($result);
    return $results;
}
