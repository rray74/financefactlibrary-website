<?php
/**
 * Record that a page's nightly check findings have been dealt with, from the command line.
 *
 * WHY IT EXISTS. The nightly check (scripts/check-page-text.php) rechecks a page whenever its text changes.
 * Fixing a page in response to a check changes its text, so without this the page went straight back in the
 * queue and the work never ended. After Claude Code has applied a check's findings (or read them and left the
 * text as it was), it runs this on the machine where the check result lives (the server). That stores the
 * fingerprint of the page's text as it is now (migration 041, subject_check_handled), so the page is treated
 * as current. It is rechecked only if its text is changed again by someone else, a source page changes, or
 * its last check is 90 days old. /admin/checks.php moves the page from "Findings waiting" to "Handled".
 *
 * Run it AFTER the fixed text has been imported on the server, so the fingerprint is of the final text.
 * It changes no page text, figure or status, and calls no AI.
 *
 * Usage, from the project root (dry run first):
 *   php scripts/mark-check-handled.php --dry-run --page=slug[,slug...] [--outcome=fixed|no_change] [--note="what was done"]
 *   php scripts/mark-check-handled.php --page=slug[,slug...] [--outcome=fixed|no_change] [--note="..."]
 *
 *   php scripts/mark-check-handled.php [--dry-run] --article=slug[,slug...] [--country=GB] [--outcome=...] [--note="..."]
 *              the same for an article (guide), by its slug in a country (default GB). Migration 058.
 *
 *   --outcome  fixed (default): the text was changed to answer the findings
 *              no_change: the findings were read and judged not to need a change
 *   --note     up to 500 characters, shown on the admin page (what was fixed, what was dismissed)
 *
 * A page with no stored check is refused. A page already recorded is recorded again with the current text.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

error_reporting(E_ALL);
ini_set('display_errors', 'stderr');

// No AI is used, but the shared code wants a purpose to be named. It is never used to call anything.
define('AI_KEY_PURPOSE', 'SOURCES');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/check-queue.php';
require_once __DIR__ . '/../includes/article-checks.php'; // --article: the same record for articles (guides)

$options = getopt('', ['page:', 'article:', 'country:', 'dry-run', 'outcome:', 'note:']);
$dryRun = isset($options['dry-run']);
$outcome = (string) ($options['outcome'] ?? 'fixed');
$note = trim((string) ($options['note'] ?? ''));
$slugs = array_values(array_filter(array_map('trim', explode(',', (string) ($options['page'] ?? '')))));
$articleSlugs = array_values(array_filter(array_map('trim', explode(',', (string) ($options['article'] ?? '')))));
if ((!$slugs && !$articleSlugs) || !in_array($outcome, ['fixed', 'no_change'], true)) {
    fwrite(STDERR, "Usage: php scripts/mark-check-handled.php [--dry-run] --page=slug[,slug...] | --article=slug[,slug...] [--country=GB] [--outcome=fixed|no_change] [--note=\"...\"]\n");
    exit(2);
}

$pdo = getDbConnection();
$find = $pdo->prepare('SELECT id, name FROM subjects WHERE slug = :slug');
$failed = 0;

foreach ($slugs as $slug) {
    $find->execute(['slug' => $slug]);
    $subject = $find->fetch();
    if (!$subject) {
        echo "  NOT FOUND: no page with the slug '$slug'.\n";
        $failed++;
        continue;
    }
    $check = getSubjectTextCheck((int) $subject['id']);
    if (!$check) {
        echo "  REFUSED: {$subject['name']} ($slug) has no stored check to answer.\n";
        $failed++;
        continue;
    }
    $count = count($check['findings']);
    if ($dryRun) {
        echo "  would record: {$subject['name']} ($slug), outcome $outcome, answering the check of {$check['checked_at']} ($count finding(s)).\n";
        continue;
    }
    markCheckHandled($pdo, (int) $subject['id'], $outcome, $note);
    echo "  recorded: {$subject['name']} ($slug), outcome $outcome, answering the check of {$check['checked_at']} ($count finding(s)).\n";
}

// Articles (guides): looked up by slug within a country (slugs are unique per country, not across them).
$countryCode = strtoupper((string) ($options['country'] ?? 'GB'));
$findArticle = $pdo->prepare(
    'SELECT a.id, a.title FROM article_templates a JOIN jurisdictions j ON j.id = a.jurisdiction_id
     WHERE a.slug = :slug AND j.code = :code'
);
foreach ($articleSlugs as $slug) {
    $findArticle->execute(['slug' => $slug, 'code' => $countryCode]);
    $article = $findArticle->fetch();
    if (!$article) {
        echo "  NOT FOUND: no $countryCode article with the slug '$slug'.\n";
        $failed++;
        continue;
    }
    $check = getArticleTextCheck((int) $article['id']);
    if (!$check) {
        echo "  REFUSED: {$article['title']} ($slug) has no stored check to answer.\n";
        $failed++;
        continue;
    }
    $count = count($check['findings']);
    if ($dryRun) {
        echo "  would record: article {$article['title']} ($slug), outcome $outcome, answering the check of {$check['checked_at']} ($count finding(s)).\n";
        continue;
    }
    markArticleCheckHandled($pdo, (int) $article['id'], $outcome, $note);
    echo "  recorded: article {$article['title']} ($slug), outcome $outcome, answering the check of {$check['checked_at']} ($count finding(s)).\n";
}

echo ($dryRun ? "\nThat was a dry run. Nothing was written.\n" : '');
exit($failed > 0 ? 1 : 0);
