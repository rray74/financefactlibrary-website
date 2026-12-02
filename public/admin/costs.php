<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin-auth.php';
require_once __DIR__ . '/../../includes/admin-queries.php';
require_once __DIR__ . '/../../includes/ai-proposer.php'; // claudeModelPrice(), and it loads includes/ai-usage-log.php

// Must be first: sends anyone not logged in to /admin/login.php.
requireAdmin();

/*
 * AI spend (/admin/costs.php), added 2 Dec 2026.
 *
 * Reads our own log of AI calls (includes/ai-usage-log.php, migration 043), because an individual Console account
 * has no Admin API key and so no cost API. Costs are estimates from AI_PRICES. Only calls made by this machine's code
 * are in the log. Days are UTC, like the Console's, and today is incomplete.
 *
 * The one thing that can be changed here is a balance reading from the Console, which anchors the estimated balance.
 */

$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        requireValidCsrf();
        $raw = str_replace(['$', ','], '', trim((string) ($_POST['balance'] ?? '')));
        if (!is_numeric($raw) || (float) $raw < 0 || (float) $raw > 100000) {
            throw new RuntimeException('Enter the balance shown in the Console, for example 5.10.');
        }
        saveBalanceReading($pdo, (float) $raw, (string) ($_POST['note'] ?? ''));
        setAdminFlash('success', 'Balance reading saved.');
    } catch (Throwable $e) {
        setAdminFlash('error', $e->getMessage());
    }
    header('Location: /admin/costs.php');
    exit;
}

$tableReady = true;
try {
    $spend = getAiSpendByDay($pdo, 14);
    $reading = getLatestBalanceReading($pdo);
    $since = $reading ? getAiSpendSince($pdo, (string) $reading['read_at']) : null;
    $firstLogged = $pdo->query('SELECT MIN(called_at) FROM ai_usage_log')->fetchColumn() ?: null;
} catch (Throwable $e) {
    // Migration 043 has not been run on this database yet.
    $tableReady = false;
}

$fmt = fn(float $v): string => '$' . number_format($v, 2);
$pageTitle = 'Costs';
$noindex = true; // admin page, keep it out of search results
$adminSection = 'costs';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/admin-nav.php';
?>

<section class="mb-8">
    <h1 class="font-display text-3xl font-semibold mb-2">AI spend</h1>
    <p class="opacity-80 max-w-2xl">
        Worked out from our own log of every AI call, so it needs no screenshots. Days are UTC, like the Claude Console, and today is
        not finished. Costs are estimates from the prices in <code class="font-mono text-sm">AI_PRICES</code> and can differ from the
        Console by a few cents. Calls made from a Mac go to that Mac's database, not this one.
    </p>
</section>

<?php if (!$tableReady): ?>
<div class="alert alert-warning mb-6 items-start">
    <?= icon('triangle-alert', 'size-5') ?>
    <span>The spend log does not exist on this database yet. Run <code class="font-mono text-sm">php scripts/migrate.php</code> (migration 043).</span>
</div>
<?php else:
    $dayKeys = array_keys($spend['rows']);
    $today = gmdate('Y-m-d');
    $todayTotal = 0.0;
    foreach ($spend['rows'][$today] ?? [] as $cell) { $todayTotal += $cell['cost']; }
    $yesterday = gmdate('Y-m-d', strtotime('-1 day'));
    $yesterdayTotal = 0.0;
    foreach ($spend['rows'][$yesterday] ?? [] as $cell) { $yesterdayTotal += $cell['cost']; }
    $estimated = $reading ? max(0.0, (float) $reading['balance_usd'] - $since) : null;
?>
<?php if ($spend['unpriced_calls'] > 0): ?>
<div class="alert alert-warning mb-6 items-start">
    <?= icon('triangle-alert', 'size-5') ?>
    <span><?= (int) $spend['unpriced_calls'] ?> logged call<?= $spend['unpriced_calls'] === 1 ? '' : 's' ?> used a model with no price in <code class="font-mono text-sm">AI_PRICES</code>, so they are counted as calls but not as dollars.</span>
</div>
<?php endif; ?>

<?php // ---------- Summary ---------- ?>
<section class="mb-10">
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Estimated balance</p>
            <p class="font-display text-3xl font-semibold"><?= $estimated !== null ? e($fmt($estimated)) : '-' ?></p>
            <p class="text-sm opacity-80"><?= $reading ? 'last reading ' . e($fmt((float) $reading['balance_usd'])) . ', ' . e(date('j M H:i', strtotime((string) $reading['read_at'] . ' UTC'))) . ' UTC, less ' . e($fmt($since)) . ' since' : 'record a Console reading below' ?></p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Yesterday (UTC)</p>
            <p class="font-display text-3xl font-semibold"><?= e($fmt($yesterdayTotal)) ?></p>
            <p class="text-sm opacity-80"><?= e(date('j M', strtotime($yesterday))) ?>, all keys</p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Today so far (UTC)</p>
            <p class="font-display text-3xl font-semibold"><?= e($fmt($todayTotal)) ?></p>
            <p class="text-sm opacity-80"><?= e(date('j M', strtotime($today))) ?>, all keys</p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Logging since</p>
            <p class="font-display text-3xl font-semibold"><?= $firstLogged ? e(date('j M', strtotime($firstLogged . ' UTC'))) : '-' ?></p>
            <p class="text-sm opacity-80"><?= $firstLogged ? 'nothing before this is in the log' : 'no calls logged yet' ?></p>
        </div>
    </div>
</section>

<?php // ---------- Per day ---------- ?>
<section class="mb-10">
    <h2 class="font-display text-2xl font-semibold mb-2">Last 14 days</h2>
    <?php if (!$dayKeys): ?>
    <p class="opacity-80 text-sm">No AI calls have been logged yet. They appear from the next AI call made after migration 043 ran.</p>
    <?php else: ?>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Day (UTC)</th>
                    <?php foreach ($spend['keys'] as $k): ?><th class="text-right"><?= e($k) ?></th><?php endforeach; ?>
                    <th class="text-right">All keys</th>
                    <th class="text-right">Calls</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($spend['rows'] as $day => $cells):
                    $dayCost = 0.0; $dayCalls = 0;
                    foreach ($cells as $c) { $dayCost += $c['cost']; $dayCalls += $c['calls']; } ?>
                <tr>
                    <td><?= e(date('D j M', strtotime($day))) ?><?= $day === $today ? ' <span class="badge badge-sm badge-ghost">not finished</span>' : '' ?></td>
                    <?php foreach ($spend['keys'] as $k): ?>
                    <td class="text-right font-mono"><?= isset($cells[$k]) ? e($fmt($cells[$k]['cost'])) : '-' ?></td>
                    <?php endforeach; ?>
                    <td class="text-right font-mono font-semibold"><?= e($fmt($dayCost)) ?></td>
                    <td class="text-right font-mono"><?= (int) $dayCalls ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="text-sm opacity-80 mt-2 max-w-2xl">
        <strong>default</strong> is the pages key (editor, polish jobs, drafting, the drip), <strong>sources</strong> is the nightly check and the source check,
        <strong>multicountry</strong> is the multi-country work on this machine.
    </p>
    <?php endif; ?>
</section>

<?php // ---------- Balance reading ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Record a Console balance</h2>
    <form method="post" class="flex flex-wrap items-end gap-3">
        <?= adminCsrfField() ?>
        <label class="block">
            <span class="block text-sm mb-1">Balance shown in the Console (US dollars)</span>
            <input type="text" inputmode="decimal" name="balance" class="input w-40" placeholder="5.10" required>
        </label>
        <label class="block grow">
            <span class="block text-sm mb-1">Note (optional)</span>
            <input type="text" name="note" maxlength="255" class="input w-full" placeholder="after top-up">
        </label>
        <button type="submit" class="btn btn-sm btn-primary"><?= icon('save', 'size-4') ?>Save</button>
    </form>
    <p class="text-sm opacity-80 mt-2 max-w-2xl">
        The estimated balance is the latest reading minus the spend logged since it. Enter a new reading after a top-up and every week or so
        to correct any drift. Read it from the top right of the Console.
    </p>
</section>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
