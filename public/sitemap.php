<?php
/**
 * sitemap.xml, generated from the database on every request (served at
 * /sitemap.xml by public/.htaccess).
 *
 * Lists every live page: country homes, categories, subcategories and
 * published subjects, plus the site information pages. Draft and retired
 * subjects, empty sections and countries that aren't live are left out.
 *
 * <lastmod> is the date a page's content last really changed: the most
 * recent change to any figure on it (facts.last_updated) or to the
 * subject itself. Routine re-checks that confirm a figure is unchanged
 * don't count, because Google trusts lastmod less on sites where it
 * moves without real changes.
 */
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDbConnection();

$rows = $pdo->query(
    "SELECT j.url_prefix, c.slug AS category_slug, sc.slug AS subcategory_slug, s.slug AS subject_slug,
            GREATEST(DATE(s.updated_at), COALESCE(MAX(f.last_updated), DATE(s.updated_at))) AS lastmod
     FROM subjects s
     JOIN subcategories sc ON sc.id = s.subcategory_id
     JOIN categories c ON c.id = sc.category_id
     JOIN jurisdictions j ON j.id = c.jurisdiction_id AND j.is_active = 1 AND j.parent_id IS NULL
     LEFT JOIN subject_facts sf ON sf.subject_id = s.id
     LEFT JOIN facts f ON f.id = sf.fact_id AND f.status = 'published'
     WHERE s.status = 'published' AND j.url_prefix IS NOT NULL
     GROUP BY s.id, j.url_prefix, c.slug, sc.slug, s.slug, s.updated_at
     ORDER BY j.url_prefix, c.slug, sc.slug, s.slug"
)->fetchAll();

// Build the list of URLs. Listing pages (country, category, subcategory)
// take the latest date of the subjects under them, and only appear if
// they contain at least one published subject.
$urls = [];
$touch = function (string $path, string $date) use (&$urls) {
    if (!isset($urls[$path]) || $date > $urls[$path]) {
        $urls[$path] = $date;
    }
};

foreach ($rows as $row) {
    $date = $row['lastmod'];
    $touch(countryUrl($row['url_prefix']), $date);
    $touch(categoryUrl($row['url_prefix'], $row['category_slug']), $date);
    $touch(subcategoryUrl($row['url_prefix'], $row['category_slug'], $row['subcategory_slug']), $date);
    $touch(subjectUrl($row['url_prefix'], $row['category_slug'], $row['subcategory_slug'], $row['subject_slug']), $date);
}

// Recent changes pages (/uk/changes/), one per live country, listed only once the country has a recorded change, and
// dated by the latest one. An empty page is noindex (see changes.php), so it stays out of the sitemap by the same rule.
foreach (getActiveCountries() as $liveCountry) {
    $countryChanges = getRecentChangesForCountry((int) $liveCountry['id']);
    if ($countryChanges) {
        $touch(changesUrl($liveCountry['url_prefix']), max(array_column($countryChanges, 'recorded_on')));
    }
}

// Glossary (/uk/glossary/ and one page per term). The A-Z page is listed once the country has a published term; a
// term's own page only if it meets the quality bar (glossaryTermHasPage), so thin pages never reach search engines.
foreach (getActiveCountries() as $liveCountry) {
    $glossaryTerms = getGlossaryTerms((int) $liveCountry['id']);
    if (!$glossaryTerms) {
        continue;
    }
    $touch(glossaryUrl($liveCountry['url_prefix']), date('Y-m-d', strtotime(max(array_column($glossaryTerms, 'updated_at')))));
    foreach ($glossaryTerms as $glossaryTerm) {
        if ($glossaryTerm['has_page']) {
            $touch(glossaryTermUrl($liveCountry['url_prefix'], $glossaryTerm['slug']), date('Y-m-d', strtotime($glossaryTerm['updated_at'])));
        }
    }
}

// Guides (articles): /uk/guides/ is listed once the country has a released article, and each released article is listed with its own
// date (the later of the text's update and the latest change to a figure it uses is not worked out here, to keep the sitemap cheap).
foreach (getActiveCountries() as $liveCountry) {
    $guides = getArticles((int) $liveCountry['id']);
    if (!$guides) {
        continue;
    }
    $touch(guidesUrl($liveCountry['url_prefix']), date('Y-m-d', strtotime(max(array_column($guides, 'updated_at')))));
    foreach ($guides as $guide) {
        $touch(guideUrl($liveCountry['url_prefix'], $guide['slug']), date('Y-m-d', strtotime($guide['updated_at'])));
    }
}

// Site information pages, dated by when their file last changed.
$infoPages = [
    '/about/'                    => 'about.php',
    '/how-we-check-our-figures/' => 'how-we-check.php',
    '/disclaimer/'               => 'disclaimer.php',
    '/privacy/'                  => 'privacy.php',
    '/contact/'                  => 'contact.php',
];
foreach ($infoPages as $path => $file) {
    $touch($path, date('Y-m-d', filemtime(__DIR__ . '/' . $file)));
}

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $path => $date) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars(absoluteUrl($path), ENT_XML1) . "</loc>\n";
    echo '    <lastmod>' . htmlspecialchars($date, ENT_XML1) . "</lastmod>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
