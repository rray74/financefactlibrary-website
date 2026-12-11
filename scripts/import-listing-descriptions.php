<?php
/**
 * Import category and subcategory descriptions from a CSV made from scripts/export-listing-descriptions.php.
 *
 * A category or subcategory description is the intro paragraph on its page, the text on the card that links to it, and
 * the meta description in search results. This sets them in bulk, through the tooling, with no manual database edits.
 *
 * Usage, from the project root:
 *   php scripts/import-listing-descriptions.php --dry-run data/imports/listing-descriptions-2026-12.csv
 *   php scripts/import-listing-descriptions.php data/imports/listing-descriptions-2026-12.csv
 *   php scripts/import-listing-descriptions.php --overwrite data/imports/listing-descriptions-2026-12.csv
 * Always run it with --dry-run first. It says what each row would do and writes nothing.
 *
 * CSV columns: country (url prefix, e.g. uk), level (category or subcategory), category_slug, subcategory_slug (blank
 * for a category), name (for reading only), was (the description the person writing it saw), description (the new text).
 *
 * WHAT IT NEVER DOES
 *   - It changes only the description column of existing categories and subcategories. It never creates or deletes
 *     one, and never touches a page, a figure or a status. A row that names a category that does not exist is an error.
 *   - It never replaces a description that is not the one in the "was" column. If someone has edited it on this site
 *     since the CSV was made, that row is SKIPPED and said so. --overwrite replaces it on purpose.
 *   - It refuses a new description under 100 characters (the site pads anything that short, see seoListingText() in
 *     includes/functions.php) or over 160 (search results cut it off).
 *
 * One bad row does not stop the others. The exit code is 1 if any row had an error.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

ini_set('display_errors', 'stderr');
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/functions.php';

$dryRun = false;
$overwrite = false;
$file = null;
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--dry-run') {
        $dryRun = true;
    } elseif ($arg === '--overwrite') {
        $overwrite = true;
    } elseif (strpos($arg, '--') === 0) {
        fwrite(STDERR, "Unknown option: $arg\nSee the notes at the top of scripts/import-listing-descriptions.php.\n");
        exit(1);
    } else {
        $file = $arg;
    }
}
if ($file === null || !is_readable($file)) {
    fwrite(STDERR, "Give the path of a CSV file to read (see the notes at the top of this script).\n");
    exit(1);
}

$pdo = getDbConnection();

// Finds a category or subcategory by country prefix and slugs. Subcategory slugs are only unique inside their category.
$findCategory = $pdo->prepare(
    'SELECT c.id, c.description FROM categories c
     JOIN jurisdictions j ON j.id = c.jurisdiction_id AND j.parent_id IS NULL
     WHERE j.url_prefix = :country AND c.slug = :cs LIMIT 1'
);
$findSub = $pdo->prepare(
    'SELECT sc.id, sc.description FROM subcategories sc
     JOIN categories c ON c.id = sc.category_id
     JOIN jurisdictions j ON j.id = c.jurisdiction_id AND j.parent_id IS NULL
     WHERE j.url_prefix = :country AND c.slug = :cs AND sc.slug = :ss LIMIT 1'
);
$updateCategory = $pdo->prepare('UPDATE categories SET description = :d WHERE id = :id');
$updateSub = $pdo->prepare('UPDATE subcategories SET description = :d WHERE id = :id');

$handle = fopen($file, 'r');
// PHP 8.4 wants the escape character stated. '\\' is PHP's own default, so behaviour is unchanged.
$header = fgetcsv($handle, 0, ',', '"', '\\');
$needed = ['country', 'level', 'category_slug', 'subcategory_slug', 'was', 'description'];
if (!$header || array_diff($needed, $header)) {
    fwrite(STDERR, 'The CSV needs these columns: ' . implode(', ', $needed) . "\n");
    exit(1);
}

$counts = ['updated' => 0, 'unchanged' => 0, 'skipped' => 0, 'errors' => 0];
$line = 1;
while (($cells = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
    $line++;
    if ($cells === [null]) {
        continue; // blank line
    }
    $row = array_combine($header, array_pad($cells, count($header), ''));
    $label = "line $line ({$row['country']} {$row['category_slug']}" . ($row['subcategory_slug'] !== '' ? "/{$row['subcategory_slug']}" : '') . ')';
    $new = trim($row['description']);
    $length = mb_strlen($new);

    if (!in_array($row['level'], ['category', 'subcategory'], true)) {
        echo "ERROR   $label: level must be category or subcategory\n";
        $counts['errors']++;
        continue;
    }
    if ($length < 100 || $length > 160) {
        echo "ERROR   $label: description is $length characters (must be 100 to 160)\n";
        $counts['errors']++;
        continue;
    }

    if ($row['level'] === 'category') {
        $findCategory->execute(['country' => $row['country'], 'cs' => $row['category_slug']]);
        $found = $findCategory->fetch();
    } else {
        $findSub->execute(['country' => $row['country'], 'cs' => $row['category_slug'], 'ss' => $row['subcategory_slug']]);
        $found = $findSub->fetch();
    }
    if (!$found) {
        echo "ERROR   $label: no such $row[level] here\n";
        $counts['errors']++;
        continue;
    }

    $current = trim((string) $found['description']);
    if ($current === $new) {
        echo "same    $label\n";
        $counts['unchanged']++;
        continue;
    }
    if ($current !== trim($row['was']) && !$overwrite) {
        echo "SKIPPED $label: it has been edited here since this CSV was made (use --overwrite to replace it)\n";
        $counts['skipped']++;
        continue;
    }

    echo ($dryRun ? 'would   ' : 'updated ') . "$label ($length characters)\n";
    if (!$dryRun) {
        ($row['level'] === 'category' ? $updateCategory : $updateSub)->execute(['d' => $new, 'id' => $found['id']]);
    }
    $counts['updated']++;
}
fclose($handle);

echo "\n" . ($dryRun ? 'Dry run, nothing written. ' : '')
    . "{$counts['updated']} " . ($dryRun ? 'would be updated' : 'updated') . ", {$counts['unchanged']} unchanged, "
    . "{$counts['skipped']} skipped, {$counts['errors']} errors.\n";
exit($counts['errors'] > 0 ? 1 : 0);
