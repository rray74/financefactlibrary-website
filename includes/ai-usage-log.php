<?php
/*
 * Our own record of AI spend (migration 043).
 *
 * callClaude() (includes/ai-proposer.php) calls logAiUsage() after every successful reply. The rows are totalled per
 * UTC day and per key by getAiSpendByDay(), which feeds /admin/costs.php and scripts/report-api-costs.php.
 *
 * Costs are ESTIMATES: tokens times the prices in AI_PRICES (config/database.local.php), the same sum that the job
 * notes use. They can differ from the Console by a few cents, so the page also takes a balance reading from the
 * Console now and then and shows the balance estimated from it.
 *
 * Only calls made by code on THIS machine are counted. The server's log has the live site; calls from a Mac go to
 * the MAMP database. Claude Code's own usage is not on these keys at all.
 *
 * Logging must never break an AI call, so every failure here is swallowed.
 */

/** The label stored for this process's key: its AI_KEY_PURPOSE, or 'default' (the pages key on the server). */
function aiUsageKeyLabel(): string
{
    $purpose = defined('AI_KEY_PURPOSE') ? strtoupper((string) AI_KEY_PURPOSE) : '';
    if ($purpose !== '' && defined('ANTHROPIC_API_KEY_' . $purpose)) {
        return strtolower($purpose);
    }
    return 'default';
}

/**
 * Record one call. $usage is the array callClaude() gives claudeUsageLedger():
 * ['model', 'input', 'output', 'cache_read', 'cache_write'].
 * Does nothing, quietly, if the table is missing (migration not run yet) or the database cannot be reached; after
 * one failure it stops trying for the rest of the process so a long job is not slowed or flooded with errors.
 */
function logAiUsage(array $usage): void
{
    static $disabled = false;
    if ($disabled) {
        return;
    }
    try {
        $script = basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        getDbConnection()->prepare(
            'INSERT INTO ai_usage_log (called_at, key_purpose, model, input_tokens, output_tokens, cache_read_tokens, cache_write_tokens, script)
             VALUES (UTC_TIMESTAMP(), :purpose, :model, :in, :out, :cr, :cw, :script)'
        )->execute([
            'purpose' => aiUsageKeyLabel(),
            'model'   => substr((string) $usage['model'], 0, 80),
            'in'      => max(0, (int) ($usage['input'] ?? 0)),
            'out'     => max(0, (int) ($usage['output'] ?? 0)),
            'cr'      => max(0, (int) ($usage['cache_read'] ?? 0)),
            'cw'      => max(0, (int) ($usage['cache_write'] ?? 0)),
            'script'  => substr($script, 0, 80),
        ]);
    } catch (Throwable $e) {
        $disabled = true;
        error_log('AI usage log not written: ' . $e->getMessage());
    }
}

/**
 * Estimated dollars for some tokens at AI_PRICES, or NULL if the model has no price. Cached input is read at a tenth
 * of the price and written at a quarter more (the site does not ask for caching, so these are normally zero).
 */
function aiCostUsd(string $model, int $input, int $output, int $cacheRead, int $cacheWrite): ?float
{
    $price = claudeModelPrice($model);
    if ($price === null) {
        return null;
    }
    return ($input + $cacheWrite * 1.25 + $cacheRead * 0.1) / 1000000 * $price[0] + $output / 1000000 * $price[1];
}

/**
 * Spend per UTC day and key over the last $days days (today included, and incomplete until the day ends).
 * Returns ['rows' => [day => [key => ['calls', 'cost']]], 'unpriced_calls' => int, 'keys' => [labels seen]].
 * A call whose model has no price counts as a call with no cost and is reported in unpriced_calls.
 */
function getAiSpendByDay(PDO $pdo, int $days = 14): array
{
    $stmt = $pdo->prepare(
        'SELECT DATE(called_at) AS day, key_purpose, model, COUNT(*) AS calls,
                SUM(input_tokens) AS i, SUM(output_tokens) AS o, SUM(cache_read_tokens) AS cr, SUM(cache_write_tokens) AS cw
         FROM ai_usage_log
         WHERE called_at >= DATE_SUB(UTC_DATE(), INTERVAL :d DAY)
         GROUP BY DATE(called_at), key_purpose, model
         ORDER BY day DESC'
    );
    $stmt->bindValue('d', max(0, $days - 1), PDO::PARAM_INT);
    $stmt->execute();
    $rows = [];
    $keys = [];
    $unpriced = 0;
    foreach ($stmt as $r) {
        $cost = aiCostUsd((string) $r['model'], (int) $r['i'], (int) $r['o'], (int) $r['cr'], (int) $r['cw']);
        if ($cost === null) {
            $unpriced += (int) $r['calls'];
            $cost = 0.0;
        }
        $cell = $rows[$r['day']][$r['key_purpose']] ?? ['calls' => 0, 'cost' => 0.0];
        $cell['calls'] += (int) $r['calls'];
        $cell['cost'] += $cost;
        $rows[$r['day']][$r['key_purpose']] = $cell;
        $keys[$r['key_purpose']] = true;
    }
    $keys = array_keys($keys);
    sort($keys);
    return ['rows' => $rows, 'unpriced_calls' => $unpriced, 'keys' => $keys];
}

/** Estimated dollars logged since a UTC datetime (all keys). */
function getAiSpendSince(PDO $pdo, string $sinceUtc): float
{
    $stmt = $pdo->prepare(
        'SELECT model, SUM(input_tokens) AS i, SUM(output_tokens) AS o, SUM(cache_read_tokens) AS cr, SUM(cache_write_tokens) AS cw
         FROM ai_usage_log WHERE called_at >= :since GROUP BY model'
    );
    $stmt->execute(['since' => $sinceUtc]);
    $total = 0.0;
    foreach ($stmt as $r) {
        $total += aiCostUsd((string) $r['model'], (int) $r['i'], (int) $r['o'], (int) $r['cr'], (int) $r['cw']) ?? 0.0;
    }
    return $total;
}

/** The latest balance reading ['read_at' (UTC), 'balance_usd', 'note'], or null if none has been recorded. */
function getLatestBalanceReading(PDO $pdo): ?array
{
    $row = $pdo->query('SELECT read_at, balance_usd, note FROM ai_balance_readings ORDER BY read_at DESC, id DESC LIMIT 1')->fetch();
    return $row ?: null;
}

/**
 * Record a balance read from the Console. $readAtUtc is when it was read, as a UTC datetime
 * ('2026-12-02 17:30:00'); leave it null for "now". Give the real time for a reading taken from an older
 * screenshot, so spend logged since THEN is subtracted from it. Throws if the time is not a date, or is in the future.
 */
function saveBalanceReading(PDO $pdo, float $balance, string $note = '', ?string $readAtUtc = null): void
{
    $readAt = gmdate('Y-m-d H:i:s');
    if ($readAtUtc !== null && trim($readAtUtc) !== '') {
        $when = date_create(trim($readAtUtc), new DateTimeZone('UTC'));
        if ($when === false) {
            throw new InvalidArgumentException("Cannot read '$readAtUtc' as a UTC date and time, for example 2026-12-02 17:30.");
        }
        if ($when->getTimestamp() > time() + 60) {
            throw new InvalidArgumentException('A balance reading cannot be dated in the future.');
        }
        $readAt = $when->format('Y-m-d H:i:s');
    }
    $pdo->prepare('INSERT INTO ai_balance_readings (read_at, balance_usd, note) VALUES (:t, :b, :n)')
        ->execute(['t' => $readAt, 'b' => round($balance, 2), 'n' => substr(trim($note), 0, 255)]);
}
