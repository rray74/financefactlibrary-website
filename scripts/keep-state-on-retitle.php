<?php
/**
 * Keep the nightly check state and review dates when an import changes ONLY titles.
 *
 * WHY IT EXISTS. The nightly check treats any change to a page's meta title (or an article's title) as new text, so a bulk
 * retitle would pay to check every page again, and the article importer also clears the review date. After a change to
 * titles alone, this carries each stored check over to the new wording and puts the review date back. The check's date and
 * findings are not touched, so each page is still checked again when it is next due (90 days after its last check),
 * reading the new title then. No AI is called.
 *
 * Usage, from the project root, on the machine where the import runs:
 *   php scripts/keep-state-on-retitle.php --save=/path/state.json            BEFORE the import
 *   (run the import)
 *   php scripts/keep-state-on-retitle.php --dry-run --apply=/path/state.json AFTER it: what would be carried over
 *   php scripts/keep-state-on-retitle.php --apply=/path/state.json
 *
 * A page or article where anything besides the titles changed is reported and left alone, so it is checked as usual.
 * A check that was already out of date before the import stays out of date.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

error_reporting(E_ALL);
ini_set('display_errors', 'stderr');
define('AI_KEY_PURPOSE', 'SOURCES'); // nothing is called; the shared code wants a purpose named

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/check-queue.php';
require_once __DIR__ . '/../includes/article-checks.php';

$options = getopt('', ['save:', 'apply:', 'dry-run']);
if (isset($options['save']) === isset($options['apply'])) {
    fwrite(STDERR, "Usage: php scripts/keep-state-on-retitle.php --save=file | [--dry-run] --apply=file\n");
    exit(2);
}
$dryRun = isset($options['dry-run']);
$pdo = getDbConnection();

// For each kind: the text table, the fields the check reads, which of them a retitle may change, and where state is kept.
$kinds = [
    'page' => ['table' => 'subjects', 'fields' => ['intro', 'explanation', 'meta_title', 'meta_description'],
        'titles' => ['meta_title'], 'hash' => 'textCheckHash', 'checks' => 'subject_text_checks',
        'handled' => 'subject_check_handled', 'id' => 'subject_id', 'reviewed' => null],
    'article' => ['table' => 'article_templates', 'fields' => ['title', 'summary', 'body', 'meta_title', 'meta_description'],
        'titles' => ['title', 'meta_title'], 'hash' => 'articleCheckHash', 'checks' => 'article_text_checks',
        'handled' => 'article_check_handled', 'id' => 'article_id', 'reviewed' => 'reviewed_at'],
];

$read = function (array $kind) use ($pdo): array {
    $rows = [];
    $columns = array_merge(['id'], $kind['fields'], $kind['reviewed'] ? [$kind['reviewed']] : []);
    foreach ($pdo->query('SELECT ' . implode(', ', $columns) . " FROM {$kind['table']}")->fetchAll() as $row) {
        $rows[$row['id']] = $row;
    }
    return $rows;
};

if (isset($options['save'])) {
    $state = array_map($read, $kinds);
    if (file_put_contents($options['save'], json_encode($state, JSON_UNESCAPED_UNICODE)) === false) {
        fwrite(STDERR, "Could not write {$options['save']}\n");
        exit(1);
    }
    echo 'Saved ' . count($state['page']) . ' pages and ' . count($state['article']) . " articles.\n";
    exit(0);
}

$state = json_decode((string) @file_get_contents($options['apply']), true);
if (!is_array($state)) {
    fwrite(STDERR, "Could not read {$options['apply']}\n");
    exit(1);
}

foreach ($kinds as $name => $kind) {
    $now = $read($kind);
    $counts = ['retitled' => 0, 'checks' => 0, 'handled' => 0, 'reviews' => 0, 'left' => 0];
    foreach ($state[$name] as $id => $old) {
        $new = $now[$id] ?? null;
        if (!$new) {
            continue;
        }
        $changed = array_values(array_filter($kind['fields'], fn($f) => (string) $old[$f] !== (string) $new[$f]));
        if (!$changed) {
            continue;
        }
        if (array_diff($changed, $kind['titles'])) {
            echo "  left alone: $name $id, more than titles changed (" . implode(', ', $changed) . ").\n";
            $counts['left']++;
            continue;
        }
        $counts['retitled']++;
        $oldHash = $kind['hash']($old);
        $newHash = $kind['hash']($new);
        foreach (['checks' => ['checks', 'text_hash'], 'handled' => ['handled', 'handled_hash']] as $count => [$table, $column]) {
            $where = "FROM {$kind[$table]} WHERE {$kind['id']} = ? AND $column = ?";
            $find = $pdo->prepare("SELECT COUNT(*) $where");
            $find->execute([$id, $oldHash]);
            if (!(int) $find->fetchColumn()) {
                continue;
            }
            $counts[$count]++;
            if (!$dryRun) {
                // Setting a column to itself stops MariaDB stamping checked_at or handled_at with now.
                $stamp = $table === 'checks' ? 'checked_at = checked_at' : 'handled_at = handled_at';
                $pdo->prepare("UPDATE {$kind[$table]} SET $column = ?, $stamp WHERE {$kind['id']} = ? AND $column = ?")
                    ->execute([$newHash, $id, $oldHash]);
            }
        }
        if ($kind['reviewed'] && $old[$kind['reviewed']] && !$new[$kind['reviewed']]) {
            $counts['reviews']++;
            if (!$dryRun) {
                $pdo->prepare("UPDATE {$kind['table']} SET {$kind['reviewed']} = ?, updated_at = updated_at WHERE id = ?")
                    ->execute([$old[$kind['reviewed']], $id]);
            }
        }
    }
    echo ucfirst($name) . "s: {$counts['retitled']} retitled, {$counts['checks']} stored checks carried over, "
        . "{$counts['handled']} handled records carried over, {$counts['reviews']} review dates put back, {$counts['left']} left alone.\n";
}
echo $dryRun ? "\nThat was a dry run. Nothing was written.\n" : '';
