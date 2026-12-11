<?php
/**
 * llms.txt, served at /llms.txt by public/.htaccess.
 *
 * A plain Markdown map of the site for AI tools (the llms.txt convention): what the site is, then every live
 * country with its categories, published pages and released guides. Built from the database on every request
 * with the same rules as the sitemap (published subjects only, active countries only), so it never lists a
 * draft page or a country that isn't live.
 */
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDbConnection();

header('Content-Type: text/plain; charset=UTF-8');

echo "# Finance Fact Library\n\n";
echo "> Country-by-country reference pages for personal finance figures (rates, thresholds, allowances), each figure with its official source and the date it was last checked. Plain-English explanations are drafted with AI and reviewed by a person. This is general information, not financial advice.\n\n";
echo "- [About](" . absoluteUrl('/about/') . ")\n";
echo "- [How we check our figures](" . absoluteUrl('/how-we-check-our-figures/') . ")\n";
echo "- [Sitemap](" . absoluteUrl('/sitemap.xml') . ")\n";

foreach (getActiveCountries() as $country) {
    $prefix = $country['url_prefix'];
    $stmt = $pdo->prepare(
        "SELECT c.name AS category_name, c.slug AS category_slug,
                sc.slug AS subcategory_slug, s.name AS subject_name, s.slug AS subject_slug
         FROM subjects s
         JOIN subcategories sc ON sc.id = s.subcategory_id
         JOIN categories c ON c.id = sc.category_id
         WHERE s.status = 'published' AND c.jurisdiction_id = :j
         ORDER BY c.name, sc.name, s.name"
    );
    $stmt->execute(['j' => $country['id']]);
    $rows = $stmt->fetchAll();
    if (!$rows) {
        continue; // A country with nothing published yet is left out, as in the sitemap.
    }

    echo "\n## " . $country['name'] . "\n\n";
    echo '- [' . $country['name'] . " home](" . absoluteUrl(countryUrl($prefix)) . ")\n";

    $lastCategory = null;
    foreach ($rows as $row) {
        if ($row['category_slug'] !== $lastCategory) {
            $lastCategory = $row['category_slug'];
            echo "\n### " . $row['category_name'] . "\n\n";
        }
        echo '- [' . $row['subject_name'] . '](' . absoluteUrl(subjectUrl($prefix, $row['category_slug'], $row['subcategory_slug'], $row['subject_slug'])) . ")\n";
    }

    // Released guides, if the country has any.
    $guides = getArticles((int) $country['id']);
    if ($guides) {
        echo "\n### Guides\n\n";
        foreach ($guides as $guide) {
            echo '- [' . $guide['title'] . '](' . absoluteUrl(guideUrl($prefix, $guide['slug'])) . ")\n";
        }
    }
}
