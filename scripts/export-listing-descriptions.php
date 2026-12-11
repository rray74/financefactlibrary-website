<?php
/**
 * Export every category and subcategory with its current description, as CSV on screen (or to a file).
 *
 * WHY IT EXISTS. A category or subcategory page uses its description as the intro paragraph under the heading,
 * as the text on the card that links to it, and as the meta description search results show. Many were short, and
 * four countries shared one. This lists what is there so the descriptions can be written, then imported with
 * scripts/import-listing-descriptions.php. Read-only: it changes nothing.
 *
 * Usage, from the project root:
 *   php scripts/export-listing-descriptions.php                 CSV to the screen
 *   php scripts/export-listing-descriptions.php > file.csv      or to a file
 *
 * Columns: country (url prefix), level (category or subcategory), category_slug, subcategory_slug (blank for a
 * category), name, description (as it is now), chars (its length), published (published subjects under it),
 * pages (their names, for context when writing the description).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require_once __DIR__ . '/../includes/functions.php';

$pdo = getDbConnection();
$out = fopen('php://output', 'w');
// PHP 8.4 wants the escape character stated in every fputcsv() call. '\\' is PHP's own default, so the output is unchanged.
fputcsv($out, ['country', 'level', 'category_slug', 'subcategory_slug', 'name', 'description', 'chars', 'published', 'pages'], ',', '"', '\\');

$categories = $pdo->query(
    "SELECT c.id, c.slug, c.name, c.description, j.url_prefix
     FROM categories c JOIN jurisdictions j ON j.id = c.jurisdiction_id AND j.parent_id IS NULL
     WHERE j.url_prefix IS NOT NULL
     ORDER BY j.url_prefix, c.name"
)->fetchAll();

$subjectNames = $pdo->prepare("SELECT name FROM subjects WHERE subcategory_id = :id AND status = 'published' ORDER BY name");

foreach ($categories as $c) {
    $subs = getSubcategoriesByCategoryId((int) $c['id']);
    $categoryPages = [];
    $rows = [];
    foreach ($subs as $sc) {
        $subjectNames->execute(['id' => $sc['id']]);
        $names = $subjectNames->fetchAll(PDO::FETCH_COLUMN);
        $categoryPages = array_merge($categoryPages, $names);
        $rows[] = ['subcategory', $c['url_prefix'], $c['slug'], $sc['slug'], $sc['name'], (string) $sc['description'], count($names), implode('; ', $names)];
    }
    fputcsv($out, [$c['url_prefix'], 'category', $c['slug'], '', $c['name'], (string) $c['description'],
        mb_strlen((string) $c['description']), count($categoryPages), implode('; ', array_slice($categoryPages, 0, 12))], ',', '"', '\\');
    foreach ($rows as [$level, $country, $cs, $ss, $name, $desc, $n, $pages]) {
        fputcsv($out, [$country, $level, $cs, $ss, $name, $desc, mb_strlen($desc), $n, $pages], ',', '"', '\\');
    }
}
