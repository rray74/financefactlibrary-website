<?php
/**
 * Prints AI spend from our own log (migration 043): per UTC day and key for the last N days, and the balance
 * estimated from the last Console reading. The same numbers as /admin/costs.php, for the terminal.
 *
 * Usage:
 *   php scripts/report-api-costs.php [--days=14]
 *   php scripts/report-api-costs.php --record-balance=5.10 [--note="after top-up"] [--read-at="2026-12-02 17:30"]
 *     --read-at is when the Console showed that balance, in UTC (default: now). Use it for a reading taken from an older
 *     screenshot, so the spend logged since then is subtracted from it.
 *
 * No AI calls, no cost. Only calls made by code on the machine whose database this is are in the log.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}
define('AI_KEY_PURPOSE', 'SOURCES'); // every AI script sets its purpose first; this one makes no calls
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/ai-proposer.php'; // claudeModelPrice(), and it loads includes/ai-usage-log.php

$opts = getopt('', ['days::', 'record-balance:', 'note::', 'read-at::']);
$pdo = getDbConnection();

if (isset($opts['record-balance'])) {
    $raw = str_replace(['$', ','], '', (string) $opts['record-balance']);
    if (!is_numeric($raw) || (float) $raw < 0) {
        fwrite(STDERR, "--record-balance needs a number, for example 5.10\n");
        exit(1);
    }
    try {
        saveBalanceReading($pdo, (float) $raw, (string) ($opts['note'] ?? ''), isset($opts['read-at']) ? (string) $opts['read-at'] : null);
    } catch (InvalidArgumentException $e) {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
    echo 'Recorded a balance of $' . number_format((float) $raw, 2) . ' (' . (isset($opts['read-at']) ? 'read at ' . $opts['read-at'] . ' UTC' : 'now, UTC') . ").\n";
}

try {
    $spend = getAiSpendByDay($pdo, max(1, (int) ($opts['days'] ?? 14)));
    $reading = getLatestBalanceReading($pdo);
} catch (Throwable $e) {
    fwrite(STDERR, "The spend log is missing: run php scripts/migrate.php (migration 043). " . $e->getMessage() . "\n");
    exit(1);
}

$keys = $spend['keys'];
echo "AI spend per UTC day (estimates from AI_PRICES; today is not finished)\n\n";
printf("%-12s", 'Day');
foreach ($keys as $k) { printf("%12s", $k); }
printf("%12s%8s\n", 'All keys', 'Calls');
$grand = 0.0;
foreach ($spend['rows'] as $day => $cells) {
    printf("%-12s", $day);
    $dayCost = 0.0; $calls = 0;
    foreach ($keys as $k) {
        printf("%12s", isset($cells[$k]) ? '$' . number_format($cells[$k]['cost'], 2) : '-');
        $dayCost += $cells[$k]['cost'] ?? 0.0;
        $calls += $cells[$k]['calls'] ?? 0;
    }
    printf("%12s%8d\n", '$' . number_format($dayCost, 2), $calls);
    $grand += $dayCost;
}
if (!$spend['rows']) { echo "(no calls logged in this period)\n"; }
echo "\nTotal in this period: $" . number_format($grand, 2) . "\n";
if ($spend['unpriced_calls'] > 0) {
    echo $spend['unpriced_calls'] . " call(s) used a model with no price in AI_PRICES and are not counted in dollars.\n";
}
if ($reading) {
    $since = getAiSpendSince($pdo, (string) $reading['read_at']);
    echo 'Last Console balance reading: $' . number_format((float) $reading['balance_usd'], 2) . ' at ' . $reading['read_at'] . " UTC\n";
    echo 'Logged spend since then: $' . number_format($since, 2) . "\n";
    echo 'Estimated balance now: $' . number_format(max(0.0, (float) $reading['balance_usd'] - $since), 2) . "\n";
} else {
    echo "No Console balance reading recorded yet (--record-balance=5.10).\n";
}
