<?php
/**
 * Audit glossary terms for sentences that follow their source page too closely (read only, free, no AI).
 *
 * Why it exists: import-glossary.php has no near-copy check (found 16 Dec 2026, when the NZ "ACC earners' levy" entry
 * turned out to repeat the IRD page word for word). This runs the same scorer the page and article importers use,
 * findCloseCopies() in includes/text-checks.php (threshold 0.6, 8 words minimum), on every term's short definition and
 * body against the page the term cites.
 *
 * Usage, from the project root (one country at a time; it reads each source page live, about 1 second apart):
 *   php scripts/audit-glossary-copies.php --country=NZ
 *   php scripts/audit-glossary-copies.php --country=NZ --slug=acc-earners-levy      (one term)
 * Country codes: AU, CA, GB, IE, NZ, SG, US, ZA.
 *
 * TERMS COME FROM data/imports/**\/glossary-*.csv, not the database. If a term is in several files the one in the
 * later file (file name order) wins, which is the order they were imported. Nothing is written anywhere except the
 * report (a CSV under data/glossary-audit/, one per country, overwritten each run).
 *
 * It only sees copying from the page the term cites. A definition that follows some other site is not caught.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/../includes/text-checks.php';

$opts = getopt('', ['country:', 'slug:']);
$country = strtoupper((string) ($opts['country'] ?? ''));
$onlySlug = (string) ($opts['slug'] ?? '');
if (!in_array($country, ['AU', 'CA', 'GB', 'IE', 'NZ', 'SG', 'US', 'ZA'], true)) {
    fwrite(STDERR, "Usage: php scripts/audit-glossary-copies.php --country=NZ [--slug=term-slug]\n");
    exit(1);
}

// Collect the country's terms; a later file replaces an earlier row with the same slug.
$files = glob(__DIR__ . '/../data/imports/glossary-*.csv') ?: [];
$files = array_merge($files, glob(__DIR__ . '/../data/imports/archive/glossary-*.csv') ?: []);
// Rewrite files (…-rewrite.csv) always count last, so they win over the older files they replace (plain name order would put
// glossary-uk-2026-12-rewrite.csv BEFORE glossary-uk-2026-12.csv, because '-' sorts before '.').
usort($files, fn($a, $b) => [str_contains(basename($a), 'rewrite'), basename($a)] <=> [str_contains(basename($b), 'rewrite'), basename($b)]);
$terms = [];
foreach ($files as $file) {
    $h = fopen($file, 'r');
    $header = fgetcsv($h, 0, ',', '"', '');
    while (($row = fgetcsv($h, 0, ',', '"', '')) !== false) {
        if (count($row) !== count($header)) { continue; }
        $r = array_combine($header, $row);
        if (strtoupper(trim($r['country'] ?? '')) !== $country || trim($r['source_url'] ?? '') === '') { continue; }
        $slug = trim($r['slug'] ?? '') ?: strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $r['term']), '-'));
        $terms[$slug] = $r + ['_slug' => $slug, '_file' => basename($file)];
    }
    fclose($h);
}
if ($onlySlug !== '') { $terms = array_intersect_key($terms, [$onlySlug => 1]); }
if (!$terms) { exit("No terms found for $country.\n"); }

// Read each source page once.
$pages = [];
$report = [];
$summary = ['terms' => 0, 'flagged' => 0, 'unreadable' => 0, 'clean' => 0];
foreach ($terms as $slug => $t) {
    $summary['terms']++;
    $url = trim($t['source_url']);
    if (!array_key_exists($url, $pages)) {
        try { $pages[$url] = fetchPageText($url); } catch (Throwable $e) { $pages[$url] = ''; }
    }
    if ($pages[$url] === '') {
        $summary['unreadable']++;
        $report[] = [$slug, $t['term'], 'UNREADABLE', 0, '', '', $url, $t['_file']];
        continue;
    }
    // Definition and body are checked as written (placeholders and figures are not allowed in glossary text anyway).
    $text = trim($t['short_definition'] . "\n" . ($t['body'] ?? ''));
    $copies = findCloseCopies($text, [$url => $pages[$url]], [$url => $url]);
    if (!$copies) {
        $summary['clean']++;
        continue;
    }
    $summary['flagged']++;
    foreach ($copies as $c) {
        $report[] = [$slug, $t['term'], 'copy', round($c['score'], 2), $c['quote'], $c['matched'], $url, $t['_file']];
    }
}

// Report file, worst first.
usort($report, fn($a, $b) => $b[3] <=> $a[3]);
$dir = __DIR__ . '/../data/glossary-audit';
if (!is_dir($dir)) { mkdir($dir, 0775, true); }
$path = "$dir/$country.csv";
$out = fopen($path, 'w');
fputcsv($out, ['slug', 'term', 'result', 'score', 'our_sentence', 'source_sentence', 'source_url', 'file'], ',', '"', '');
foreach ($report as $row) { fputcsv($out, $row, ',', '"', ''); }
fclose($out);

echo "$country: {$summary['terms']} terms, {$summary['flagged']} with close sentences, {$summary['clean']} clean, {$summary['unreadable']} source pages unreadable.\n";
echo "Report: $path\n";
// Terms with the most flagged sentences first, to read at a glance.
$perTerm = [];
foreach ($report as $row) {
    if ($row[2] === 'copy') { $perTerm[$row[0]]['n'] = ($perTerm[$row[0]]['n'] ?? 0) + 1; $perTerm[$row[0]]['max'] = max($perTerm[$row[0]]['max'] ?? 0, $row[3]); }
}
uasort($perTerm, fn($a, $b) => [$b['max'], $b['n']] <=> [$a['max'], $a['n']]);
foreach ($perTerm as $slug => $p) { printf("  %-45s %d sentence(s), highest score %.2f\n", $slug, $p['n'], $p['max']); }
