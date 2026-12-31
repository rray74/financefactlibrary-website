<?php
/**
 * Import articles (guides and explainers) from a CSV (migration 057). The only way articles get in: no editing in phpMyAdmin.
 *
 * Usage, from the project root:
 *   php scripts/import-articles.php --dry-run data/imports/articles-uk-2026-12-batch1.csv
 *   php scripts/import-articles.php data/imports/articles-uk-2026-12-batch1.csv
 *   php scripts/import-articles.php --reviewed data/imports/articles-uk-2026-12-batch1.csv
 *   php scripts/import-articles.php --dry-run --near-copy data/imports/articles-uk-2026-12-batch1.csv
 * Always dry-run first: it reports what each row would do and writes nothing. Test on MAMP, then run on the server.
 * Plan: docs/articles-plan.md. Writing rules: docs/house-style/articles.md.
 *
 * COLUMNS (first row is the header; extra columns are ignored)
 *   country           ISO code of the country: GB, AU, CA, NZ or US
 *   slug              the address part, /uk/guides/<slug>/ (lowercase letters, digits, hyphens); made from the title if empty
 *   title             the page heading (h1), in the words people search
 *   summary           one sentence, 120 to 200 characters, no figures: shown under the heading and on listings
 *   meta_title        the search-result headline, about 42 characters (may hold {fact:key} and {tax_year})
 *   meta_description  the search-result snippet, 140 to 155 characters with figures filled in
 *   body              the text: blank line between paragraphs, ## headings, - and 1. lists, [text](url) links, **bold**,
 *                     | a | b | tables, and {fact:key} / {tax_year} placeholders for everything that can change
 *   source_list       the official pages the article rests on, one per line: "Publisher | https://address"
 *                     (each domain must be on FACT_SOURCE_ALLOWLIST)
 *   related_pages     the fact pages the article supports, as site paths separated by | (at least two, same country)
 *   status            draft (default) or published
 *
 * An article is only SHOWN once it is published and released by the articles drip (released_at). Importing never sets
 * released_at: that is the drip's job, so a new article never goes live by being imported.
 *
 * WHAT IT CHECKS (an error stops that row; the others still import)
 *   - the fields above are present and within their limits; the slug is unique in the country
 *   - every placeholder names a published fact of the SAME country (an article never spans countries)
 *   - no word that dates the text (currently, this year, recently, at the moment, today, latest, nowadays)
 *   - every source domain is on the allowlist; at least one source; at least two related pages, all existing, same country
 * Warnings (reported, not stopping): the house-style notes from the page-text checks (typed figures, hedges, advice,
 * rate placeholders on rate pages, generic closing sections), lengths outside the targets, and an empty "What this
 * guide doesn't cover" section. --near-copy also reads the source pages (live, from the network) and warns about
 * sentences that follow a source closely; it is slow, so use it on the final dry run.
 *
 * REVIEW DATE. Importing never marks an article reviewed. Changed text clears the date; --reviewed stamps the rows the
 * run writes with now, and also an unchanged row that has no review date yet. Use it after a person has approved the file.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

ini_set('display_errors', 'stderr');
error_reporting(E_ALL);

// This script makes no AI calls, but the shared includes expect every script to name a key purpose first.
define('AI_KEY_PURPOSE', 'SOURCES');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';      // subjectUrl(), placeholders, articles helpers
require_once __DIR__ . '/../includes/fact-writer.php';    // the source allowlist
require_once __DIR__ . '/../includes/text-checks.php';    // quickTextChecks(), findCloseCopies()
require_once __DIR__ . '/../includes/source-pages.php';   // fetchPageText(), for --near-copy

$args = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $args, true);
$stampReviewed = in_array('--reviewed', $args, true);
$nearCopy = in_array('--near-copy', $args, true);
$files = array_values(array_filter($args, fn($a) => !str_starts_with($a, '--')));
if (count($files) !== 1 || !is_file($files[0])) {
    fwrite(STDERR, "Usage: php scripts/import-articles.php [--dry-run] [--reviewed] [--near-copy] <file.csv>\n");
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
foreach (['country', 'title', 'summary', 'meta_title', 'meta_description', 'body', 'source_list', 'related_pages'] as $required) {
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
$pagePaths = []; // site path => [subject id, country id]
foreach ($pdo->query(
    'SELECT s.id, s.slug, sc.slug AS sub, c.slug AS cat, j.url_prefix, j.id AS jid
     FROM subjects s JOIN subcategories sc ON sc.id = s.subcategory_id
     JOIN categories c ON c.id = sc.category_id JOIN jurisdictions j ON j.id = c.jurisdiction_id'
) as $s) {
    $pagePaths[subjectUrl($s['url_prefix'], $s['cat'], $s['sub'], $s['slug'])] = [(int) $s['id'], (int) $s['jid']];
}
$existing = []; // "countryId/slug" => row
foreach ($pdo->query('SELECT * FROM article_templates') as $a) {
    $existing[$a['jurisdiction_id'] . '/' . $a['slug']] = $a;
}

/** Slug from a title: lowercase, letters and digits, hyphens between words. */
$slugify = fn(string $t) => trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $t) ?: $t)), '-');

$errors = 0;
$summary = [];
$seenInFile = [];
$lineNo = 1;

foreach ($rows as $row) {
    $lineNo++;
    $problems = [];
    $warnings = [];

    $code = strtoupper(trim($row['country']));
    $country = $countries[$code] ?? null;
    $title = trim($row['title']);
    $slug = trim($row['slug'] ?? '') !== '' ? trim($row['slug']) : $slugify($title);
    $summaryText = trim($row['summary']);
    $metaTitle = trim($row['meta_title']);
    $metaDescription = trim($row['meta_description']);
    $body = trim(str_replace(["\r\n", "\r"], "\n", (string) $row['body']));
    $sourceList = trim(str_replace(["\r\n", "\r"], "\n", (string) $row['source_list']));
    $status = strtolower(trim((string) ($row['status'] ?? ''))) ?: 'draft';

    if (!$country) { $problems[] = "country \"$code\" is not a country on this site"; }
    if ($title === '' || mb_strlen($title) > 255) { $problems[] = 'the title is empty or over 255 characters'; }
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || mb_strlen($slug) > 255) { $problems[] = "the slug \"$slug\" must be lowercase letters, digits and hyphens"; }
    if (isset($seenInFile[$code . '/' . $slug])) { $problems[] = "the slug \"$slug\" appears twice in the file for this country"; }
    $seenInFile[$code . '/' . $slug] = true;
    if (!in_array($status, ['draft', 'published'], true)) { $problems[] = "status \"$status\" must be draft or published"; }
    if ($summaryText === '' || mb_strlen($summaryText) > 500) { $problems[] = 'the summary is empty or over 500 characters'; }
    if ($metaTitle === '' || mb_strlen($metaTitle) > 120) { $problems[] = 'the meta title is empty or over 120 characters (counted with placeholders as typed)'; }
    if ($metaDescription === '' || mb_strlen($metaDescription) > 255) { $problems[] = 'the meta description is empty or over 255 characters (counted with placeholders as typed)'; }
    if ($body === '') { $problems[] = 'the body is empty'; }

    // Dating words are refused, as in the glossary: an article is read for years. (A lower-case "now" or "new" is only
    // warned about, by the page-text checks below, since "new tenancy" is a fair phrase.)
    foreach (['Title' => $title, 'Summary' => $summaryText, 'Meta title' => $metaTitle, 'Meta description' => $metaDescription, 'Body' => $body] as $label => $text) {
        if (preg_match('/\b(currently|this year|recently|at the moment|today|latest|nowadays)\b/i', $text, $m)) {
            $problems[] = "$label uses a word that dates the text (\"{$m[1]}\"), against the house style.";
        }
        if (preg_match('/\{\{|\}\}/', $text)) {
            $problems[] = "$label uses {{ }}: the placeholder is {fact:fact_key} with single braces.";
        }
    }
    if (preg_match('/[£$€]\s?\d/u', $summaryText)) { $problems[] = 'the summary states an amount; the summary carries no figures'; }

    // Placeholders: must exist and be published, and belong to this country (or one of its nations).
    $check = checkPlaceholders($pdo, ['Meta title' => $metaTitle, 'Meta description' => $metaDescription, 'Body' => $body]);
    $problems = array_merge($problems, $check['errors']);
    $factKeys = articleFactKeys($body . ' ' . $metaTitle . ' ' . $metaDescription);
    if ($country && $factKeys) {
        $in = implode(',', array_fill(0, count($factKeys), '?'));
        $stmt = $pdo->prepare(
            "SELECT f.fact_key, f.jurisdiction_id, j.parent_id FROM facts f JOIN jurisdictions j ON j.id = f.jurisdiction_id
             WHERE f.fact_key IN ($in)"
        );
        $stmt->execute($factKeys);
        foreach ($stmt->fetchAll() as $f) {
            if ((int) $f['jurisdiction_id'] !== (int) $country['id'] && (int) $f['parent_id'] !== (int) $country['id']) {
                $problems[] = "{fact:{$f['fact_key']}} belongs to another country: an article never spans countries.";
            }
        }
    }

    // Sources: every line "Publisher | address", every domain on the allowlist, at least one.
    $sources = parseArticleSources($sourceList);
    $sourceLines = array_filter(array_map('trim', explode("\n", $sourceList)), 'strlen');
    if (!$sources) { $problems[] = 'source_list names no official page: an article needs at least one'; }
    if (count($sources) !== count($sourceLines)) { $problems[] = 'a source_list line is not "Publisher | https://address"'; }
    foreach ($sources as [$name, $url]) {
        if (getAllowlistEntry($url) === null) {
            $problems[] = "source is not on the source allowlist (FACT_SOURCE_ALLOWLIST): $url";
        }
    }

    // Related pages: site paths, each an existing page in this country; at least two.
    $subjectIds = [];
    foreach (array_filter(array_map('trim', explode('|', (string) $row['related_pages'])), 'strlen') as $path) {
        if (!isset($pagePaths[$path])) {
            $problems[] = "related page not found: $path";
        } elseif ($country && $pagePaths[$path][1] !== (int) $country['id']) {
            $problems[] = "related page is in another country: $path";
        } else {
            $subjectIds[] = $pagePaths[$path][0];
        }
    }
    $subjectIds = array_values(array_unique($subjectIds));
    if (count($subjectIds) < 2) { $problems[] = 'an article links to at least two fact pages (related_pages)'; }

    // Links in the body to a fact page of this site (/uk/category/subcategory/page/, four parts) must exist: a typo would be a
    // dead link. Shorter addresses (a category, the glossary, the guides) are not checked here.
    if (preg_match_all('/\]\((\/[a-z]{2}\/[^\/)\s]+\/[^\/)\s]+\/[^\/)\s]+)\/?\)/', $body, $links)) {
        foreach (array_unique($links[1]) as $link) {
            if (!isset($pagePaths[$link . '/'])) {
                $warnings[] = "body links to $link/, which is not a page on this site";
            }
        }
    }

    // With --near-copy the source pages are read first (over the network), so the hedge-word check can tell a hedge a source
    // says itself ("usually") from the writer's own, and the near-copy check below can compare sentences.
    $sourceTexts = null;
    if ($nearCopy && !$problems && $country) {
        $sourceTexts = [];
        $urls = array_column($sources, 1);
        foreach ($factKeys ? getFactsByKeys($factKeys) : [] as $f) {
            if (!empty($f['source_url'])) { $urls[] = $f['source_url']; }
        }
        foreach (array_unique($urls) as $url) {
            // fetchPageText() throws when it can't read a page (a PDF, a refusal, a site that is down). That is a warning
            // here, not the end of the run: the other sources are still compared, and the person is told which one wasn't.
            try {
                $sourceTexts[$url] = fetchPageText($url);
            } catch (RuntimeException $e) {
                $warnings[] = "source page $url could not be read, so the near-copy check is incomplete ({$e->getMessage()})";
            }
        }
    }

    // House-style notes: the same checks as page text (typed figures, hedges, advice, rate placeholders...). The body is
    // checked as the "explanation" and the summary as the "intro". The explanation word limit is for pages, not guides.
    if ($country) {
        $facts = $factKeys ? getFactsByKeys($factKeys) : [];
        $fields = ['intro' => $summaryText, 'explanation' => $body, 'meta_title' => $metaTitle, 'meta_description' => $metaDescription];
        foreach (quickTextChecks($fields, $facts, $code, $sourceTexts) as $note) {
            if (str_contains($note, "house style's limit of")) {
                continue;
            }
            $warnings[] = preg_replace('/^Explanation:/', 'Body:', preg_replace('/^Intro:/', 'Summary:', $note));
        }
    }
    // The heading leaves the country out (articles.md). A warning, not an error: an official name or the meaning may need it.
    // Regions are fine in a heading, so England, Scotland and Wales are not counted here.
    if ($country && isset(TITLE_COUNTRY_PATTERNS[$code])) {
        $countryOnly = str_replace('|England|Scotland|Scottish|Wales|Welsh|Northern Ireland', '', TITLE_COUNTRY_PATTERNS[$code]);
        if (preg_match($countryOnly, $title)) {
            $warnings[] = 'the title (heading) names the country: keep it only for an official name or where the meaning needs it';
        }
    }
    $words = preg_match_all('/\S+/u', $body);
    $summaryLen = mb_strlen($summaryText);
    if ($summaryLen < 120 || $summaryLen > 200) { $warnings[] = "the summary is $summaryLen characters (the target is 120 to 200)"; }
    if (mb_strlen($metaTitle) > 70) { $warnings[] = 'the meta title is ' . mb_strlen($metaTitle) . ' characters with placeholders as typed; check it fits about 60 once filled'; }
    if ($country && $factKeys) {
        $filledDescription = mb_strlen((string) fillPlaceholders($metaDescription, $country['code'], $facts));
    } else {
        $filledDescription = mb_strlen($metaDescription);
    }
    if ($filledDescription < 140 || $filledDescription > 155) { $warnings[] = "the meta description is $filledDescription characters once filled in (the target is 140 to 155)"; }
    if (!preg_match('/^##\s.*(doesn.?t|does not) cover/im', $body)) { $warnings[] = 'no "What this guide doesn\'t cover" section (the house style asks for one)'; }
    if (preg_match_all('/^##\s/m', $body) < 3) { $warnings[] = 'fewer than 3 headings (the house style asks for 3 to 7)'; }

    // Near-copy check: sentences that follow a source page closely.
    if ($sourceTexts !== null && $country) {
        $filledBody = trim((string) fillPlaceholders($body, $country['code'], $facts));
        foreach (array_slice(findCloseCopies($filledBody, $sourceTexts, array_keys($sourceTexts)), 0, 6) as $copy) {
            $warnings[] = "Body follows the wording of {$copy['source']} closely (" . round($copy['score'] * 100)
                . '% of the words match, in order): "' . quoteWords($copy['quote'], 25) . '". Restate it in your own words and order.';
        }
    }

    if ($problems) {
        $errors++;
        echo "ERROR  line $lineNo  $title\n";
        foreach ($problems as $p) { echo "         - $p\n"; }
        continue;
    }

    $current = $existing[$country['id'] . '/' . $slug] ?? null;
    $fields = [
        'title' => $title, 'summary' => $summaryText, 'meta_title' => $metaTitle, 'meta_description' => $metaDescription,
        'body' => $body, 'source_list' => $sourceList, 'status' => $status,
    ];
    $changed = $current === null;
    if ($current !== null) {
        foreach ($fields as $k => $v) {
            if ((string) $current[$k] !== (string) $v) { $changed = true; break; }
        }
        // The related pages count as a change, so a link-only update is reported (and imported) as an update.
        $linked = $pdo->prepare('SELECT subject_id FROM subject_articles WHERE article_id = ? ORDER BY sort_order');
        $linked->execute([$current['id']]);
        if ($linked->fetchAll(PDO::FETCH_COLUMN) != $subjectIds) { $changed = true; }
    }
    $action = $current === null ? 'new' : ($changed ? 'update' : 'same');
    $summary[] = [$code, $title, $action];
    echo sprintf("%-6s %s  %s  [%d words, %d figures, %d pages, %d sources]%s\n", strtoupper($action), $code, $title,
        $words, count($factKeys), count($subjectIds), count($sources), $status === 'draft' ? ' (draft)' : '');
    foreach ($warnings as $w) { echo "         ! $w\n"; }

    // An unchanged article that a person has now approved: --reviewed stamps the review date without touching the text.
    // (This is the normal route: import unreviewed, read it in the admin preview, then run again with --reviewed.)
    if ($action === 'same' && $stampReviewed && empty($current['reviewed_at'])) {
        echo "         > not yet reviewed: " . ($dryRun ? 'would stamp' : 'stamping') . " the review date\n";
        if (!$dryRun) {
            $pdo->prepare('UPDATE article_templates SET reviewed_at = NOW() WHERE id = ?')->execute([$current['id']]);
        }
    }
    if ($dryRun || $action === 'same') { continue; }

    // ---- Write ----
    $pdo->beginTransaction();
    try {
        // Changed text is no longer reviewed; --reviewed stamps what this run writes. released_at is never touched.
        if ($current === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO article_templates (jurisdiction_id, title, slug, summary, meta_title, meta_description, body,
                    source_list, status, reviewed_at)
                 VALUES (:jid, :title, :slug, :summary, :meta_title, :meta_description, :body, :source_list, :status, '
                . ($stampReviewed ? 'NOW()' : 'NULL') . ')'
            );
            $stmt->execute($fields + ['jid' => $country['id'], 'slug' => $slug]);
            $articleId = (int) $pdo->lastInsertId();
        } else {
            $articleId = (int) $current['id'];
            $textChanged = false;
            foreach ($fields as $k => $v) {
                if ((string) $current[$k] !== (string) $v) { $textChanged = true; break; }
            }
            $reviewedSql = $stampReviewed && $textChanged ? 'NOW()' : ($textChanged ? 'NULL' : 'reviewed_at');
            $stmt = $pdo->prepare(
                "UPDATE article_templates SET title = :title, summary = :summary, meta_title = :meta_title,
                    meta_description = :meta_description, body = :body, source_list = :source_list, status = :status,
                    reviewed_at = $reviewedSql WHERE id = :id"
            );
            $stmt->execute($fields + ['id' => $articleId]);
        }
        // The fact pages the article supports, in the order given (the order "Further reading" uses).
        $pdo->prepare('DELETE FROM subject_articles WHERE article_id = ?')->execute([$articleId]);
        $ins = $pdo->prepare('INSERT INTO subject_articles (subject_id, article_id, sort_order) VALUES (?, ?, ?)');
        foreach ($subjectIds as $i => $sid) { $ins->execute([$sid, $articleId, $i]); }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        $errors++;
        echo "ERROR  line $lineNo  $title\n         - database: " . $e->getMessage() . "\n";
    }
}

$counts = array_count_values(array_column($summary, 2));
echo "\n" . ($dryRun ? 'DRY RUN, nothing written. ' : '') . count($rows) . ' rows: '
    . ($counts['new'] ?? 0) . ' new, ' . ($counts['update'] ?? 0) . ' updated, ' . ($counts['same'] ?? 0) . ' unchanged, '
    . $errors . " with errors.\n";
exit($errors > 0 ? 1 : 0);
