<?php
/**
 * Glossary link report: keeps each term's "related pages" up to date as fact pages are written. Free (no AI, read-only).
 *
 * WHY    Auto-linking from fact pages to terms needs no upkeep, but a term's related-pages list comes from the CSV and
 *        nothing updates it when a new page is written. This lists, for every published term of a country, the fact pages
 *        whose text uses the term (or an alias) but that are not in its related list, and the terms that are short of the
 *        two links their own page needs.
 *
 * USE    php scripts/glossary-links.php --country=AU            report for one country
 *        php scripts/glossary-links.php --country=AU --term=gst only one term (its slug)
 *        php scripts/glossary-links.php --country=AU --csv      also print the full related_pages value for each term
 *                                                               that has suggestions, ready to paste into its CSV row
 *
 * THEN   Edit the term's related_pages in its CSV (data/imports/glossary-xx-*.csv), run import-glossary.php (dry run first;
 *        MAMP, then the server). The importer REPLACES a term's related pages with the row's list, so the row must hold the
 *        full list: --csv prints it. Pages count once published; a draft page in the list does nothing until it is out.
 * Run it as step 11 of docs/page-checklist.md after any new page, and after each batch of pages from the drip.
 * To find words that are not terms yet, use scripts/glossary-candidates.php.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php'; // subjectUrl()

$options = getopt('', ['country:', 'term:', 'csv']);
$code = strtoupper((string) ($options['country'] ?? ''));
if ($code === '') {
    fwrite(STDERR, "Give a country: php scripts/glossary-links.php --country=AU\n");
    exit(2);
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT id, url_prefix FROM jurisdictions WHERE code = ? AND parent_id IS NULL');
$stmt->execute([$code]);
$country = $stmt->fetch();
if (!$country) {
    fwrite(STDERR, "No country with code $code.\n");
    exit(2);
}

// Every page of the country with its text. Drafts are included: a page written but not yet out should be on the list
// before it publishes, so its term page is ready the day it does.
$stmt = $pdo->prepare(
    "SELECT s.id, s.name, s.slug, s.status, s.intro, s.explanation, sc.slug AS sub, c.slug AS cat
     FROM subjects s JOIN subcategories sc ON sc.id = s.subcategory_id JOIN categories c ON c.id = sc.category_id
     WHERE c.jurisdiction_id = ? AND s.explanation IS NOT NULL AND s.explanation <> ''"
);
$stmt->execute([$country['id']]);
$pages = $stmt->fetchAll();
$pagePath = fn(array $p) => subjectUrl($country['url_prefix'], $p['cat'], $p['sub'], $p['slug']);

$stmt = $pdo->prepare("SELECT * FROM glossary_terms WHERE jurisdiction_id = ? AND status = 'published' ORDER BY term");
$stmt->execute([$country['id']]);
$terms = $stmt->fetchAll();
if (!empty($options['term'])) {
    $terms = array_values(array_filter($terms, fn($t) => $t['slug'] === (string) $options['term']));
}

$linked = $pdo->prepare('SELECT subject_id FROM glossary_term_subjects WHERE term_id = ?');
$publishedPages = $pdo->prepare("SELECT COUNT(*) FROM glossary_term_subjects ts JOIN subjects s ON s.id = ts.subject_id AND s.status = 'published' WHERE ts.term_id = ?");

$relatedTerms = $pdo->prepare("SELECT COUNT(*) FROM glossary_term_related r, glossary_terms o WHERE (r.term_id = :a OR r.related_term_id = :b) AND o.id = IF(r.term_id = :c, r.related_term_id, r.term_id) AND o.status = 'published'");
$withSuggestions = 0;
$short = [];
foreach ($terms as $t) {
    $words = array_filter(array_map('trim', explode('|', $t['term'] . '|' . (string) $t['aliases'])), 'strlen');
    $exact = $t['link_mode'] === 'exact';
    // The same boundaries the auto-linker uses: not inside a longer word or a hyphenated compound.
    $pattern = '/(?<![\p{L}\p{N}_-])(' . implode('|', array_map(fn($w) => preg_quote($w, '/'), array_unique($words))) . ')(?![\p{L}\p{N}_-])/u' . ($exact ? '' : 'i');

    $linked->execute([$t['id']]);
    $have = array_map('intval', $linked->fetchAll(PDO::FETCH_COLUMN));

    $missing = [];
    foreach ($pages as $p) {
        if (in_array((int) $p['id'], $have, true)) {
            continue;
        }
        if (preg_match($pattern, (string) $p['explanation'])) {
            $missing[] = $p;
        }
    }

    $publishedPages->execute([$t['id']]);
    $publishedCount = (int) $publishedPages->fetchColumn();
    // Related terms in either direction, published only (the same count the quality bar uses in includes/glossary.php).
    // A named parameter cannot repeat when the driver prepares natively, so the id is passed once per use.
    $relatedTerms->execute(['a' => $t['id'], 'b' => $t['id'], 'c' => $t['id']]);
    $relatedCount = (int) $relatedTerms->fetchColumn();
    if ($publishedCount + $relatedCount < 2) {
        $short[] = [$t['term'], $publishedCount, $relatedCount, count($missing)];
    }

    if (!$missing) {
        continue;
    }
    $withSuggestions++;
    echo $t['term'] . ' (' . $t['slug'] . "): text mentions it on " . count($missing) . " page(s) not in its related list\n";
    foreach ($missing as $p) {
        echo '    + ' . $pagePath($p) . '  ' . ($p['status'] === 'published' ? '' : '(' . $p['status'] . ') ') . $p['name'] . "\n";
    }
    if (isset($options['csv'])) {
        $all = $pdo->prepare('SELECT s.id, s.slug, sc.slug AS sub, c.slug AS cat FROM glossary_term_subjects ts JOIN subjects s ON s.id = ts.subject_id JOIN subcategories sc ON sc.id = s.subcategory_id JOIN categories c ON c.id = sc.category_id WHERE ts.term_id = ?');
        $all->execute([$t['id']]);
        $paths = array_map(fn($r) => subjectUrl($country['url_prefix'], $r['cat'], $r['sub'], $r['slug']), $all->fetchAll());
        foreach ($missing as $p) { $paths[] = $pagePath($p); }
        echo '    related_pages: ' . implode('|', array_unique($paths)) . "\n";
    }
    echo "\n";
}

if ($short) {
    echo "Terms short of the two links their own page needs (published fact pages + related terms):\n";
    foreach ($short as [$term, $pg, $rt, $miss]) {
        echo "    $term: $pg page(s), $rt related term(s)" . ($miss ? ", $miss page(s) mention it (see above)" : '') . "\n";
    }
    echo "\n";
}

echo count($terms) . ' term(s) checked against ' . count($pages) . " page(s) with text. $withSuggestions term(s) with suggestions, " . count($short) . " short of links.\n";
