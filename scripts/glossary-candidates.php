<?php
/**
 * List possible glossary terms from the pages already written. Free: no AI, no network, read-only.
 *
 * The house style says to bold a technical term at its first use on a page (**term**), so the bold phrases in the
 * explanations are the best list of terms a reader meets. This counts how many pages bold or mention each phrase and
 * hides the ones already in the glossary. A person (or Claude Code, with a person's approval) picks from the list.
 *
 * Usage, from the project root:
 *   php scripts/glossary-candidates.php --country=GB            bold phrases, most pages first
 *   php scripts/glossary-candidates.php --country=GB --min=1    include phrases found on only one page
 *   php scripts/glossary-candidates.php --country=GB --all      also list terms already in the glossary
 *   php scripts/glossary-candidates.php --country=GB --names    instead: capitalised names (Personal Allowance,
 *                                                               National Insurance) and acronyms (ISA, PAYE) that
 *                                                               appear in the text of several pages
 * Published and draft pages are both read (drafts are the pages waiting for the drip).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

ini_set('display_errors', 'stderr');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/database.php';

$options = getopt('', ['country:', 'min:', 'all', 'names']);
$code = strtoupper((string) ($options['country'] ?? ''));
$min = (int) ($options['min'] ?? 2);
if ($code === '') {
    fwrite(STDERR, "Give a country: php scripts/glossary-candidates.php --country=GB\n");
    exit(2);
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT id FROM jurisdictions WHERE code = ? AND parent_id IS NULL');
$stmt->execute([$code]);
$countryId = (int) $stmt->fetchColumn();
if (!$countryId) {
    fwrite(STDERR, "No country with code $code.\n");
    exit(2);
}

// Terms (and aliases) already in the glossary, lowercased.
$known = [];
$stmt = $pdo->prepare('SELECT term, aliases FROM glossary_terms WHERE jurisdiction_id = ?');
$stmt->execute([$countryId]);
foreach ($stmt->fetchAll() as $t) {
    foreach (explode('|', $t['term'] . '|' . (string) $t['aliases']) as $w) {
        if (trim($w) !== '') { $known[mb_strtolower(trim($w))] = true; }
    }
}

$stmt = $pdo->prepare(
    'SELECT s.name, s.explanation, s.intro
     FROM subjects s JOIN subcategories sc ON sc.id = s.subcategory_id JOIN categories c ON c.id = sc.category_id
     WHERE c.jurisdiction_id = ? AND s.explanation IS NOT NULL AND s.explanation <> ""'
);
$stmt->execute([$countryId]);

$found = []; // lowercase phrase => ['label' => as written, 'pages' => [names]]
foreach ($stmt->fetchAll() as $page) {
    if (isset($options['names'])) {
        // Names and acronyms: two to four capitalised words in a row ("Personal Allowance", "Stamp Duty Land Tax"),
        // or an all-capitals acronym of 2 to 6 letters ("ISA", "PAYE"). Placeholders are removed first. A single
        // capitalised word is too often just the start of a sentence, so it is not counted.
        $text = preg_replace('/\{[^}]*\}/', ' ', $page['intro'] . "\n" . $page['explanation']);
        $text = str_replace('**', '', $text);
        preg_match_all('/\b(?:[A-Z][a-z\'’-]+(?:\s+(?:of|and|for|the|to)\s+)?){2,4}|\b[A-Z]{2,6}\b/u', $text, $m);
        $phrases = array_map(fn($p) => trim(preg_replace('/\s+/', ' ', $p)), $m[0]);
    } else {
        preg_match_all('/\*\*(.+?)\*\*/u', $page['explanation'], $m);
        $phrases = $m[1];
    }
    foreach (array_unique($phrases) as $phrase) {
        $phrase = trim($phrase);
        // Skip bold used for emphasis rather than a term: long, or holding figures or placeholders.
        if (mb_strlen($phrase) > 45 || preg_match('/[\d£$€%{}]/u', $phrase)) { continue; }
        $key = mb_strtolower($phrase);
        $found[$key]['label'] ??= $phrase;
        $found[$key]['pages'][] = $page['name'];
    }
}

uasort($found, fn($a, $b) => count($b['pages']) <=> count($a['pages']) ?: strcasecmp($a['label'], $b['label']));
$shown = 0;
foreach ($found as $key => $info) {
    $inGlossary = isset($known[$key]);
    if (count($info['pages']) < $min || ($inGlossary && !isset($options['all']))) { continue; }
    $shown++;
    printf("%3d  %s%s\n", count($info['pages']), $info['label'], $inGlossary ? '  (already in the glossary)' : '');
}
echo "\n$shown phrase" . ($shown === 1 ? '' : 's') . " shown (bold on at least $min page" . ($min === 1 ? '' : 's') . ").\n";
