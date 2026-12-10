<?php
/**
 * Delete named rows from a fact's change history (fact_history). Dry run first.
 *
 * WHY IT EXISTS. "What's changed" on the public pages and the dashboard's "Figure changed" flag are built from
 * fact_history, and nothing in the site or the importers removes a row. Normally that is right: history is a record.
 * But a mistake can write rows that never were real changes. On 3 Dec 2026 the Canada Disability Benefit import reused
 * the fact key of the child disability benefit (ca_cdb_max), so one fact swung between $3,480 a year and $204.20 a month
 * and gathered rows that would show on a public page as figure changes. After the keys were separated (10 Dec 2026)
 * those rows had to go, and there was no tool to do it. This is that tool, kept narrow on purpose.
 *
 * It never takes row ids (they differ between the Mac and the server). A row is named by what it records, as
 * "old>new", for example 3480>204.2. Use an empty old value for a first value (">3480"). Each name must match
 * exactly ONE row of that fact, or nothing at all is deleted. It touches fact_history only: no fact, value, link or
 * page changes. It is never run by a cron job and never by default.
 *
 * Usage, from the project root:
 *   php scripts/delete-fact-history.php --dry-run --fact=ca_cdb_max --rows="3480>204.2,200>204.2,204.2>3480"
 *   php scripts/delete-fact-history.php          --fact=ca_cdb_max --rows="3480>204.2,200>204.2,204.2>3480"
 * Always run it with --dry-run first. It prints the fact's whole history, marking the rows it would delete.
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

$options = getopt('', ['fact:', 'rows:', 'dry-run']);
$dryRun = isset($options['dry-run']);
$factKey = trim((string) ($options['fact'] ?? ''));
$names = array_values(array_filter(array_map('trim', explode(',', (string) ($options['rows'] ?? ''))), 'strlen'));
if ($factKey === '' || !$names) {
    fwrite(STDERR, "Usage: php scripts/delete-fact-history.php [--dry-run] --fact=fact_key --rows=\"old>new,old>new\"\n");
    exit(2);
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT id, label FROM facts WHERE fact_key = :k');
$stmt->execute(['k' => $factKey]);
$fact = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$fact) {
    fwrite(STDERR, "No fact with the key $factKey.\n");
    exit(1);
}

$stmt = $pdo->prepare(
    'SELECT id, old_value, new_value, changed_at FROM fact_history WHERE fact_id = :f ORDER BY changed_at, id'
);
$stmt->execute(['f' => (int) $fact['id']]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Match each name to exactly one row. Two rows with the same old>new would be ambiguous, so they are refused.
$toDelete = [];
foreach ($names as $name) {
    if (substr_count($name, '>') !== 1) {
        fwrite(STDERR, "'$name' is not in the form old>new. Nothing was deleted.\n");
        exit(1);
    }
    [$old, $new] = explode('>', $name);
    $matches = array_filter($history, fn($h) => (string) $h['old_value'] === $old && (string) $h['new_value'] === $new);
    if (count($matches) !== 1) {
        fwrite(STDERR, "'$name' matches " . count($matches) . " rows of $factKey (it must match exactly one). Nothing was deleted.\n");
        exit(1);
    }
    $toDelete[(int) reset($matches)['id']] = $name;
}

echo ($dryRun ? "DRY RUN: nothing will be written.\n" : '') . "History of $factKey ({$fact['label']}):\n";
foreach ($history as $h) {
    $mark = isset($toDelete[(int) $h['id']]) ? ($dryRun ? 'WOULD DELETE' : 'deleted     ') : 'keep        ';
    echo "  $mark  " . ($h['old_value'] === null ? '(first value)' : $h['old_value']) . " -> {$h['new_value']}   {$h['changed_at']}\n";
}

if (!$dryRun) {
    $del = $pdo->prepare('DELETE FROM fact_history WHERE id = :id AND fact_id = :f');
    $pdo->beginTransaction();
    foreach (array_keys($toDelete) as $id) {
        $del->execute(['id' => $id, 'f' => (int) $fact['id']]);
    }
    $pdo->commit();
}
echo count($toDelete) . ' row' . (count($toDelete) === 1 ? '' : 's') . ($dryRun ? ' would be deleted' : ' deleted') . ".\n";
