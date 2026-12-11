<?php
/**
 * Prune old "unchanged" rows from fact_checks. Dry run first.
 *
 * WHY IT EXISTS. The nightly source check (scripts/check-sources.php) writes one fact_checks row per figure per
 * source per day, and about 2,200 a day by December 2026 (more as countries are added). Almost all say "unchanged",
 * which is worth knowing today and worth little after a few weeks. Left alone the table grows by about 150 MB a year.
 * This keeps it to a rolling window. It is run by hand, never by cron and never by default.
 *
 * WHAT IT DELETES: rows whose result is 'unchanged' and which are older than --days (default 60, minimum 30).
 *
 * WHAT IT NEVER DELETES (the admin lists in includes/functions.php, loadAttentionFacts(), read these):
 *   - any 'not_found' or 'source_error' row (the record of problems, and how long a block has lasted);
 *   - for every figure, its latest two rows and its latest 'unchanged' row, whatever their age (the lists read the
 *     latest check and the one before it, and work out how long a block lasted from the last row that was not blocked).
 * It touches fact_checks only. fact_changes, fact_history, facts and sources are never written.
 *
 * Usage, from the project root:
 *   php scripts/prune-fact-checks.php --dry-run              what would go, at the default 60 days
 *   php scripts/prune-fact-checks.php --dry-run --days=90    a longer window
 *   php scripts/prune-fact-checks.php                        delete them
 * Always run it with --dry-run first. After a real run, `OPTIMIZE TABLE fact_checks` would give the space back to
 * the disk, but the table is small, so the rows simply get reused as new checks arrive and it is not needed.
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

$options = getopt('', ['days:', 'dry-run']);
$dryRun = isset($options['dry-run']);
$days = isset($options['days']) ? (int) $options['days'] : 60;
if ($days < 30) {
    // A short window would leave too little history for the "failed twice in a row" and "blocked for N days" lists.
    fwrite(STDERR, "--days must be 30 or more. Usage: php scripts/prune-fact-checks.php [--dry-run] [--days=60]\n");
    exit(2);
}

$pdo = getDbConnection();

// Rows that must stay, whatever their age: per figure, the latest row, the one before it, and the latest 'unchanged'.
$keep = [];
$keepQueries = [
    'SELECT MAX(id) FROM fact_checks GROUP BY fact_id',
    'SELECT MAX(c.id) FROM fact_checks c
      WHERE c.id < (SELECT MAX(x.id) FROM fact_checks x WHERE x.fact_id = c.fact_id)
      GROUP BY c.fact_id',
    "SELECT MAX(id) FROM fact_checks WHERE result = 'unchanged' GROUP BY fact_id",
];
foreach ($keepQueries as $sql) {
    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $keep[(int) $id] = true;
    }
}

$stmt = $pdo->prepare("SELECT id FROM fact_checks WHERE result = 'unchanged' AND checked_at < NOW() - INTERVAL :d DAY");
$stmt->execute(['d' => $days]);
$old = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
$toDelete = array_values(array_filter($old, fn($id) => !isset($keep[$id])));

$total = (int) $pdo->query('SELECT COUNT(*) FROM fact_checks')->fetchColumn();
echo ($dryRun ? "DRY RUN: nothing will be written.\n" : '')
    . "fact_checks holds $total rows. 'unchanged' rows older than $days days: " . count($old)
    . ', of which ' . (count($old) - count($toDelete)) . " are kept (a figure's latest rows).\n";

if (!$dryRun && $toDelete) {
    // In chunks, in one transaction, and only rows that are still 'unchanged' (a safety check on the ids).
    $pdo->beginTransaction();
    foreach (array_chunk($toDelete, 500) as $chunk) {
        $in = implode(',', $chunk);
        $pdo->exec("DELETE FROM fact_checks WHERE result = 'unchanged' AND id IN ($in)");
    }
    $pdo->commit();
}

$left = $dryRun ? $total : (int) $pdo->query('SELECT COUNT(*) FROM fact_checks')->fetchColumn();
echo count($toDelete) . ' row' . (count($toDelete) === 1 ? '' : 's') . ($dryRun ? ' would be deleted' : ' deleted')
    . ($dryRun ? '' : "; $left remain") . ".\n";
