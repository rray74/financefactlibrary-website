<?php
/**
 * Site search: finds published pages (subjects) for a typed query. Used by public/search.php.
 *
 * No search index and no schema change: the site has a few hundred pages at most, so each search reads the published
 * pages of the country (or of every live country) and scores them in PHP. If the site ever grows past a few
 * thousand pages, a MySQL FULLTEXT index is the next step.
 *
 * How a query is read
 *   - It is lower-cased, anything that is not a letter or number becomes a space ("2-year" is "2 year"), and it is
 *     cut to SEARCH_MAX_TERMS words. One-letter words are ignored.
 *   - EVERY word must be found somewhere on the page (name, section names, figure labels, description, or the
 *     page text), otherwise the page is not a result.
 *   - A word matches the START of a word on the page, so "rate" finds "rates" and "ni" does not find "mining".
 *     A trailing "s" is dropped from the query first ("rates" becomes "rate", "duties" becomes "duty").
 *   - A few abbreviations are widened with their full wording (SEARCH_SYNONYMS), because readers type "sdlt" and
 *     the page says "Stamp Duty".
 *
 * How results are ranked (higher first, then A to Z): a match in the page name counts most, then the figure labels,
 * the section names, the description, and last the page text. A page whose name IS the query, starts with it or
 * contains it as a phrase gets a bonus.
 *
 * The query is never written to the database, a log or a file (the privacy page says the site does not track
 * visitors), and it only reaches SQL as the country id: the scoring happens in PHP.
 */

/** Most words of a query that are used; the rest are ignored (also bounds the work done per search). */
const SEARCH_MAX_TERMS = 8;
/** Longest query read, in characters. The search box has the same maxlength. */
const SEARCH_MAX_LENGTH = 80;
/** Most results shown. */
const SEARCH_MAX_RESULTS = 30;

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
    return $text !== '' && preg_match('/(?<![\p{L}\p{N}])' . preg_quote($term, '/') . '/u', $text) === 1;
}

/**
 * Search the published pages. $countryId limits it to one country, null searches every live country.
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

    $phrase = implode(' ', $terms);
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

        $score = 0;
        foreach ($terms as $term) {
            $alternatives = searchTermAlternatives($term);
            $termScore = 0;
            foreach ($fields as $field => $text) {
                foreach ($alternatives as $alternative) {
                    if (searchHasWordStart($text, $alternative)) {
                        $termScore += $weights[$field];
                        break; // one count per part of the page, however many synonyms hit
                    }
                }
            }
            if ($termScore === 0) {
                continue 2; // a word found nowhere: not a result
            }
            $score += $termScore;
        }

        // Bonus for the whole query being the name, starting the name, or appearing in it as a phrase.
        if ($fields['name'] === $phrase || $fields['name'] === searchNormalise($query)) {
            $score += 100;
        } elseif (str_starts_with($fields['name'], $phrase)) {
            $score += 80; // larger than anything the other parts of a page can add, so "income tax" finds "Income Tax ..." first
        } elseif (count($terms) > 1 && str_contains($fields['name'], $phrase)) {
            $score += 50;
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

    usort($results, fn($a, $b) => [$b['score'], $a['name']] <=> [$a['score'], $b['name']]);
    $results = array_slice($results, 0, SEARCH_MAX_RESULTS);

    // Fill {placeholders} (figures, tax year) only for the results actually shown: it can need a query per page.
    foreach ($results as &$result) {
        $result['description'] = trim((string) fillSubjectPlaceholders($result['description'], $result['subject_id'], $result['country_code']));
    }
    unset($result);
    return $results;
}
