<?php
/**
 * Import glossary terms from a CSV (migration 044). The only way terms get in: no editing in phpMyAdmin.
 *
 * Usage, from the project root:
 *   php scripts/import-glossary.php --dry-run data/imports/archive/glossary-uk-2026-12.csv
 *   php scripts/import-glossary.php data/imports/archive/glossary-uk-2026-12.csv
 *   php scripts/import-glossary.php --reviewed data/imports/archive/glossary-uk-2026-12.csv
 * Always dry-run first: it reports what each row would do and writes nothing. Test on MAMP, then run on the server.
 *
 * COLUMNS (first row is the header; extra columns are ignored)
 *   country           ISO code of the country: GB, AU, CA, NZ or US
 *   term              the term as the official source writes it
 *   slug              the address part (lowercase letters, digits, hyphens); made from the term if left empty
 *   aliases           other ways the text writes it, separated by |  (PAYE|Pay As You Earn)
 *   short_definition  one or two sentences, 20 to 400 characters, no figures
 *   body              optional longer text for the term's own page (same format as a page explanation: blank line
 *                     between paragraphs, ## headings, - lists, [text](url) links, **bold**)
 *   source_url        the official page the definition rests on; its domain must be on FACT_SOURCE_ALLOWLIST
 *   source_publisher  the publisher's name (HM Revenue & Customs)
 *   link_mode         auto (default), exact or off: see migration 044
 *   status            draft (default) or published
 *   related_pages     fact pages the term relates to, as site paths separated by |  (/uk/tax/income-tax/personal-allowance/)
 *   related_terms     slugs of related terms in the same country, separated by |
 *
 * A term gets its OWN PAGE only with a body, a source and at least two related pages or terms (the quality bar,
 * includes/glossary.php). The importer says which terms qualify; the rest stay entries on the A-Z page.
 *
 * WHAT IT CHECKS (an error stops that row; the others still import)
 *   - NEAR-COPY (added 16 Dec 2026): the source page is read live and every sentence of the definition and body is
 *     scored against it (findCloseCopies(), threshold 0.6, the check pages and articles use). A sentence at or over the
 *     threshold is an ERROR: write it in your own words. A page that cannot be read is a warning (check by hand).
 *     --skip-copy-check turns this off, ONLY for a re-import that changes links or related pages and not the text.
 *   - no figure in a definition or body (an amount or a percentage); no {placeholder}; no word that dates the text
 *   - the source domain is on FACT_SOURCE_ALLOWLIST
 *   - every related page exists, and every related term exists (in the file or already in the database)
 * Warnings (a digit, advice wording) are reported but do not stop a row.
 *
 * REVIEW DATE. Importing never marks a definition reviewed. Changed text clears the date; --reviewed stamps the rows
 * the run writes with now, and is for after a person has approved the file.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

ini_set('display_errors', 'stderr');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/database.php';
// Only needs the database and these helpers: functions.php carries subjectUrl(), e() and the glossary checks, and
// fact-writer.php carries the source allowlist.
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/fact-writer.php';
require_once __DIR__ . '/../includes/text-checks.php';   // findCloseCopies(), the near-copy scorer (also loads fetchPageText())

$args = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $args, true);
$stampReviewed = in_array('--reviewed', $args, true);
$skipCopyCheck = in_array('--skip-copy-check', $args, true);
$files = array_values(array_filter($args, fn($a) => !str_starts_with($a, '--')));
if (count($files) !== 1 || !is_file($files[0])) {
    fwrite(STDERR, "Usage: php scripts/import-glossary.php [--dry-run] [--reviewed] <file.csv>\n");
    exit(2);
}

$pdo = getDbConnection();

// ---- Read the CSV ----
$handle = fopen($files[0], 'r');
// The 5th argument (escape) is empty on purpose: PHP's default is deprecated and a backslash is not an escape in these files.
$header = fgetcsv($handle, null, ',', '"', '');
if (!$header) {
    fwrite(STDERR, "The file is empty.\n");
    exit(2);
}
$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]); // a spreadsheet's byte order mark
$header = array_map(fn($h) => strtolower(trim((string) $h)), $header);
foreach (['country', 'term', 'short_definition', 'source_url'] as $required) {
    if (!in_array($required, $header, true)) {
        fwrite(STDERR, "The header has no \"$required\" column.\n");
        exit(2);
    }
}
$rows = [];
while (($cells = fgetcsv($handle, null, ',', '"', '')) !== false) {
    if ($cells === [null] || count(array_filter($cells, fn($c) => trim((string) $c) !== '')) === 0) {
        continue; // a blank line
    }
    $rows[] = array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), ''));
}
fclose($handle);

// ---- Lookups ----
$countries = []; // code => row
foreach ($pdo->query('SELECT * FROM jurisdictions WHERE parent_id IS NULL AND url_prefix IS NOT NULL') as $c) {
    $countries[$c['code']] = $c;
}
$pagePaths = []; // site path => subject id
foreach ($pdo->query(
    'SELECT s.id, s.slug, sc.slug AS sub, c.slug AS cat, j.url_prefix
     FROM subjects s JOIN subcategories sc ON sc.id = s.subcategory_id
     JOIN categories c ON c.id = sc.category_id JOIN jurisdictions j ON j.id = c.jurisdiction_id'
) as $s) {
    $pagePaths[subjectUrl($s['url_prefix'], $s['cat'], $s['sub'], $s['slug'])] = (int) $s['id'];
}
$existing = []; // "countryId/slug" => row
foreach ($pdo->query('SELECT * FROM glossary_terms') as $t) {
    $existing[$t['jurisdiction_id'] . '/' . $t['slug']] = $t;
}

/** Slug from a term: lowercase, letters and digits, hyphens between words. */
$slugify = fn(string $term) => trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $term) ?: $term)), '-');

// Slugs in the file, so a related term can point at a term imported in the same run.
$fileSlugs = [];
foreach ($rows as $row) {
    $code = strtoupper(trim($row['country']));
    $slug = trim($row['slug'] ?? '') !== '' ? trim($row['slug']) : $slugify($row['term']);
    $fileSlugs[$code][$slug] = true;
}

$errors = 0;
$written = [];   // [termId, relatedSlugs, countryId] for the second pass
$summary = [];
$lineNo = 1;

foreach ($rows as $row) {
    $lineNo++;
    $problems = [];
    $warnings = [];

    $code = strtoupper(trim($row['country']));
    $country = $countries[$code] ?? null;
    $term = trim($row['term']);
    $slug = trim($row['slug'] ?? '') !== '' ? trim($row['slug']) : $slugify($term);
    $aliases = implode('|', array_filter(array_map('trim', explode('|', (string) ($row['aliases'] ?? ''))), 'strlen'));
    $short = trim($row['short_definition']);
    $body = trim(str_replace(["\r\n", "\r"], "\n", (string) ($row['body'] ?? '')));
    $sourceUrl = trim($row['source_url']);
    $publisher = trim((string) ($row['source_publisher'] ?? ''));
    $linkMode = strtolower(trim((string) ($row['link_mode'] ?? ''))) ?: 'auto';
    $status = strtolower(trim((string) ($row['status'] ?? ''))) ?: 'draft';

    if (!$country) { $problems[] = "country \"$code\" is not a country on this site"; }
    if ($term === '' || mb_strlen($term) > 120) { $problems[] = 'the term is empty or over 120 characters'; }
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) { $problems[] = "the slug \"$slug\" must be lowercase letters, digits and hyphens"; }
    if (mb_strlen($short) < 20 || mb_strlen($short) > 400) { $problems[] = 'short_definition must be 20 to 400 characters (it is ' . mb_strlen($short) . ')'; }
    if (!in_array($linkMode, ['auto', 'exact', 'off'], true)) { $problems[] = "link_mode \"$linkMode\" must be auto, exact or off"; }
    if (!in_array($status, ['draft', 'published'], true)) { $problems[] = "status \"$status\" must be draft or published"; }
    if (mb_strlen($aliases) > 500) { $problems[] = 'aliases are over 500 characters'; }
    if (!preg_match('#^https?://#i', $sourceUrl) || getAllowlistEntry($sourceUrl) === null) {
        $problems[] = "source_url is not on the source allowlist (FACT_SOURCE_ALLOWLIST): $sourceUrl";
    }

    foreach (['The short definition' => $short, 'The body' => $body] as $label => $text) {
        if ($text === '') { continue; }
        $check = checkGlossaryText($label, $text);
        $problems = array_merge($problems, $check['errors']);
        $warnings = array_merge($warnings, $check['warnings']);
    }

    // Near-copy check: sentences that follow the cited source page too closely. Each page is read once per run.
    // Only runs when the row has no other problem, so a bad row does not cost a fetch.
    if (!$skipCopyCheck && !$problems) {
        static $sourcePages = [];
        if (!array_key_exists($sourceUrl, $sourcePages)) {
            try { $sourcePages[$sourceUrl] = fetchPageText($sourceUrl); } catch (Throwable $e) { $sourcePages[$sourceUrl] = ''; }
        }
        if ($sourcePages[$sourceUrl] === '') {
            $warnings[] = "the source page could not be read, so the near-copy check did not run: $sourceUrl";
        } else {
            foreach (findCloseCopies(trim($short . "\n" . $body), [$sourceUrl => $sourcePages[$sourceUrl]], [$sourceUrl => $sourceUrl]) as $copy) {
                $problems[] = sprintf('too close to the source (score %.2f): "%s"  <-  source: "%s"', $copy['score'], $copy['quote'], mb_substr($copy['matched'], 0, 200));
            }
        }
    }

    // Related pages: site paths, each must be an existing page.
    $pageIds = [];
    foreach (array_filter(array_map('trim', explode('|', (string) ($row['related_pages'] ?? ''))), 'strlen') as $path) {
        if (isset($pagePaths[$path])) {
            $pageIds[] = $pagePaths[$path];
        } else {
            $problems[] = "related page not found: $path";
        }
    }
    $relatedSlugs = array_filter(array_map('trim', explode('|', (string) ($row['related_terms'] ?? ''))), 'strlen');

    if ($problems) {
        $errors++;
        echo "ERROR  line $lineNo  $term\n";
        foreach ($problems as $p) { echo "         - $p\n"; }
        continue;
    }

    // Related terms must exist in the file or already in the database for this country.
    foreach ($relatedSlugs as $rs) {
        if (!isset($fileSlugs[$code][$rs]) && !isset($existing[$country['id'] . '/' . $rs])) {
            $errors++;
            echo "ERROR  line $lineNo  $term\n         - related term not found: $rs\n";
            continue 2;
        }
    }

    $current = $existing[$country['id'] . '/' . $slug] ?? null;
    $fields = [
        'term' => $term, 'aliases' => $aliases !== '' ? $aliases : null, 'short_definition' => $short,
        'body' => $body !== '' ? $body : null, 'source_url' => $sourceUrl, 'source_publisher' => $publisher !== '' ? $publisher : null,
        'link_mode' => $linkMode, 'status' => $status,
    ];
    $changed = $current === null;
    if ($current !== null) {
        foreach ($fields as $k => $v) {
            if ((string) $current[$k] !== (string) $v) { $changed = true; break; }
        }
    }

    // The quality bar, told to the person running it.
    $hasPage = $body !== '' && count($pageIds) + count($relatedSlugs) >= GLOSSARY_PAGE_MIN_LINKS && $status === 'published';
    $action = $current === null ? 'new' : ($changed ? 'update' : 'same');
    $summary[] = [$code, $term, $action, $status, $hasPage ? 'qualifies for a page' : 'A-Z entry only'];
    // A qualifying term's own page is released later by the glossary drip (migration 049); the A-Z entry is at once.
    echo sprintf("%-6s %s  %s  [%s]%s\n", strtoupper($action), $code, $term, $hasPage ? 'qualifies for a page' : 'A-Z entry only',
        $status === 'draft' ? ' (draft)' : '');
    foreach ($warnings as $w) { echo "         ! $w\n"; }
    if ($status === 'published' && $body !== '' && !$hasPage) {
        echo "         ! has a body but fewer than " . GLOSSARY_PAGE_MIN_LINKS . " related pages or terms, so it gets no page of its own yet\n";
    }

    if ($dryRun) { continue; }

    // ---- Write ----
    $pdo->beginTransaction();
    try {
        // Changed text is no longer reviewed; --reviewed stamps what this run writes. It also stamps an UNCHANGED term that
        // has never been reviewed (the normal route: import unreviewed, read it, then run again with --reviewed), and
        // never overwrites a date that is already there.
        $reviewedSql = $stampReviewed && ($changed || $current === null || empty($current['reviewed_at'])) ? 'NOW()' : ($changed ? 'NULL' : 'reviewed_at');
        if ($current === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO glossary_terms (jurisdiction_id, term, slug, aliases, short_definition, body, source_url,
                    source_publisher, link_mode, status, reviewed_at)
                 VALUES (:jid, :term, :slug, :aliases, :short_definition, :body, :source_url, :source_publisher,
                    :link_mode, :status, ' . ($stampReviewed ? 'NOW()' : 'NULL') . ')'
            );
            $stmt->execute($fields + ['jid' => $country['id'], 'slug' => $slug]);
            $termId = (int) $pdo->lastInsertId();
        } else {
            $termId = (int) $current['id'];
            $stmt = $pdo->prepare(
                "UPDATE glossary_terms SET term = :term, aliases = :aliases, short_definition = :short_definition,
                    body = :body, source_url = :source_url, source_publisher = :source_publisher,
                    link_mode = :link_mode, status = :status, reviewed_at = $reviewedSql WHERE id = :id"
            );
            $stmt->execute($fields + ['id' => $termId]);
        }
        $pdo->prepare('DELETE FROM glossary_term_subjects WHERE term_id = ?')->execute([$termId]);
        $ins = $pdo->prepare('INSERT INTO glossary_term_subjects (term_id, subject_id) VALUES (?, ?)');
        foreach (array_unique($pageIds) as $sid) { $ins->execute([$termId, $sid]); }
        $pdo->commit();
        $written[] = [$termId, $relatedSlugs, (int) $country['id']];
        $existing[$country['id'] . '/' . $slug] = ['id' => $termId] + $fields + ['jurisdiction_id' => $country['id'], 'slug' => $slug];
    } catch (Throwable $e) {
        $pdo->rollBack();
        $errors++;
        echo "ERROR  line $lineNo  $term\n         - database: " . $e->getMessage() . "\n";
    }
}

// ---- Second pass: related terms (every term in the file now exists) ----
if (!$dryRun) {
    foreach ($written as [$termId, $relatedSlugs, $countryId]) {
        $pdo->prepare('DELETE FROM glossary_term_related WHERE term_id = ?')->execute([$termId]);
        foreach ($relatedSlugs as $rs) {
            $other = $existing[$countryId . '/' . $rs]['id'] ?? null;
            if ($other === null || (int) $other === $termId) { continue; }
            // Stored once: skip if the pair already exists the other way round.
            $dup = $pdo->prepare('SELECT 1 FROM glossary_term_related WHERE term_id = ? AND related_term_id = ?');
            $dup->execute([$other, $termId]);
            if ($dup->fetchColumn()) { continue; }
            $pdo->prepare('INSERT IGNORE INTO glossary_term_related (term_id, related_term_id) VALUES (?, ?)')->execute([$termId, $other]);
        }
    }
}

$counts = array_count_values(array_column($summary, 2));
echo "\n" . ($dryRun ? 'DRY RUN, nothing written. ' : '') . count($rows) . ' rows: '
    . ($counts['new'] ?? 0) . ' new, ' . ($counts['update'] ?? 0) . ' updated, ' . ($counts['same'] ?? 0) . ' unchanged, '
    . $errors . " with errors.\n";
exit($errors > 0 ? 1 : 0);
