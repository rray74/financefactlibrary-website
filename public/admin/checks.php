<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin-auth.php';
require_once __DIR__ . '/../../includes/admin-queries.php';
require_once __DIR__ . '/../../includes/check-queue.php';
require_once __DIR__ . '/../../includes/article-checks.php'; // the same queue for articles (guides), added 8 Dec 2026

// Must be first: sends anyone not logged in to /admin/login.php.
requireAdmin();

/*
 * The nightly check queue (/admin/checks.php), added 1 Dec 2026.
 *
 * Shows, from the same code the 05:30 job uses (includes/check-queue.php):
 *   - the nightly number (pages checked each night), which can be changed here at any time, 0 to pause
 *   - the pages that have been checked and have findings waiting for Claude Code to apply
 *   - the queue of pages waiting to be checked, in the order the job will take them, drafts included
 *   - the pages whose findings have been dealt with recently
 *   - the last few runs
 *
 * The only thing this page changes is the nightly number. It never changes a page, calls the AI, or
 * records a page as handled: Claude Code does that with scripts/mark-check-handled.php after it has applied
 * a check's findings and imported the fixed text (docs/nightly-checks.md).
 */

$pdo = getDbConnection();

// ------------------------------------------------------------
// The one action: save the nightly number. Redirects afterwards (Post/Redirect/Get).
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        requireValidCsrf();
        if (($_POST['action'] ?? '') === 'set_article_limit') {
            // Articles checked each night (default 1): a separate setting, counted within the nightly number.
            $raw = trim((string) ($_POST['per_night'] ?? ''));
            if ($raw === '' || !ctype_digit($raw) || (int) $raw > ARTICLE_CHECKS_PER_NIGHT_MAX) {
                throw new RuntimeException('Enter a whole number from 0 to ' . ARTICLE_CHECKS_PER_NIGHT_MAX . '.');
            }
            setArticleChecksPerNight($pdo, (int) $raw);
            setAdminFlash('success', (int) $raw === 0
                ? 'Articles will not be checked until the number is above 0.'
                : 'The nightly check will take up to ' . (int) $raw . ' article' . ((int) $raw === 1 ? '' : 's') . ' a night.');
            header('Location: /admin/checks.php');
            exit;
        }
        if (($_POST['action'] ?? '') !== 'set_limit') {
            throw new RuntimeException('Unknown action.');
        }
        $raw = trim((string) ($_POST['per_run'] ?? ''));
        if ($raw === '' || !ctype_digit($raw) || (int) $raw > NIGHTLY_CHECK_MAX_PER_RUN) {
            throw new RuntimeException('Enter a whole number from 0 to ' . NIGHTLY_CHECK_MAX_PER_RUN . '.');
        }
        setNightlyCheckLimit($pdo, (int) $raw);
        setAdminFlash('success', (int) $raw === 0
            ? 'Nightly check paused. Nothing will be checked until the number is above 0.'
            : 'The nightly check will take ' . (int) $raw . ' page' . ((int) $raw === 1 ? '' : 's') . ' a night, from the next 05:30 run.');
    } catch (Throwable $e) {
        setAdminFlash('error', $e->getMessage());
    }
    header('Location: /admin/checks.php');
    exit;
}

$limitInfo = getNightlyCheckLimitInfo($pdo);
$limit = $limitInfo['limit'];
$queue = getTextCheckQueue($pdo);
$due = $queue['due'];
$waiting = $queue['waiting'];
$handled = $queue['handled'];

// Articles (guides) share the nightly number and are taken before pages (scripts/check-page-text.php). Before migration 058 is
// applied on a machine the tables are missing: show an empty section rather than fail.
$articleQueue = ['due' => [], 'waiting' => [], 'handled' => [], 'total' => 0];
try {
    $articleQueue = getArticleCheckQueue($pdo);
} catch (Throwable $e) {
    // migration 058 not applied here yet
}
$articleDue = array_slice($articleQueue['due'], 0, getArticleChecksPerNight($pdo)); // those the run will take first
$articlesPerNight = getArticleChecksPerNight($pdo);

$dueCount = count($due);
$draftCount = count(array_filter($due, fn($p) => $p['status'] === 'draft'));
$publishedCount = $dueCount - $draftCount;
$hiddenCount = (int) array_sum(array_column($queue['hidden'], 'pages'));
$nightsToClear = $limit > 0 ? (int) ceil($dueCount / $limit) : null;
$perNightCost = $limit * NIGHTLY_CHECK_COST_PER_PAGE;
$queueCost = $dueCount * NIGHTLY_CHECK_COST_PER_PAGE;

// The next 05:30 UTC run: today's if it has not happened yet, otherwise tomorrow's.
$nextRun = (new DateTimeImmutable('today 05:30', new DateTimeZone('UTC')));
if ($nextRun->getTimestamp() <= time()) {
    $nextRun = $nextRun->modify('+1 day');
}

/** Plain words for where a page is in the queue: Tonight, or Night 3 (4 Dec). */
$nightLabel = function (int $index) use ($limit, $nextRun): string {
    if ($limit === 0) {
        return 'Paused';
    }
    $night = intdiv($index, $limit);
    return $night === 0 ? 'Tonight' : 'Night ' . ($night + 1) . ' (' . $nextRun->modify('+' . $night . ' days')->format('j M') . ')';
};

/** A country's code and a draft's place in its publishing order, for the status column. */
$statusBadge = function (array $page): string {
    $isDraft = $page['status'] === 'draft';
    return '<span class="font-mono badge badge-sm whitespace-nowrap ' . ($isDraft ? 'badge-warning' : 'badge-outline') . '">'
        . icon($isDraft ? 'circle-dashed' : 'circle-check', 'size-3') . e($page['status']) . '</span>';
};

// The last few runs of the nightly check.
$runs = $pdo->query(
    "SELECT started_at, finished_at, status, jobs_processed, jobs_failed, error
     FROM cron_runs WHERE script = 'check-page-text.php' ORDER BY started_at DESC LIMIT 7"
)->fetchAll();

$pageTitle = 'Nightly check queue';
$noindex = true; // admin page, keep it out of search results
$adminSection = 'checks';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/admin-nav.php';
?>

<section class="mb-8">
    <h1 class="font-display text-3xl font-semibold mb-2">Nightly check queue</h1>
    <p class="opacity-80 max-w-2xl">
        Every night at 05:30 UTC the AI check reads the next pages in the queue against their sources. Claude Code
        then applies the findings to the page text. Nothing on this page changes a page: it shows the queue, and the
        number of pages checked each night can be changed here.
    </p>
</section>

<?php if ($limit === 0): ?>
<div class="alert alert-warning mb-6">
    <?= icon('triangle-alert', 'size-5') ?>
    <span>The nightly check is paused (0 pages a night). Set a number below to start it again.</span>
</div>
<?php endif; ?>

<?php // ---------- Summary ---------- ?>
<section class="mb-10">
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Waiting to be checked</p>
            <p class="font-display text-3xl font-semibold"><?= $dueCount ?></p>
            <p class="text-sm opacity-80"><?= $draftCount ?> draft<?= $draftCount === 1 ? '' : 's' ?>, <?= $publishedCount ?> published</p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Findings waiting for Claude Code</p>
            <p class="font-display text-3xl font-semibold"><?= count($waiting) ?></p>
            <p class="text-sm opacity-80">checked pages with findings not yet dealt with</p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Pages a night</p>
            <p class="font-display text-3xl font-semibold"><?= $limit ?></p>
            <p class="text-sm opacity-80">about $<?= number_format($perNightCost, 2) ?> a night</p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">To clear the queue</p>
            <p class="font-display text-3xl font-semibold"><?= $nightsToClear === null ? 'Paused' : $nightsToClear . ' night' . ($nightsToClear === 1 ? '' : 's') ?></p>
            <p class="text-sm opacity-80">about $<?= number_format($queueCost, 2) ?> in all</p>
        </div>
    </div>
    <?php if ($hiddenCount > 0): ?>
    <p class="text-sm opacity-80 mt-3">
        Not in the queue: <?= $hiddenCount ?> written page<?= $hiddenCount === 1 ? '' : 's' ?> in a country that is not switched on yet
        (<?= e(implode(', ', array_map(fn($h) => $h['country_name'] . ' ' . $h['pages'], $queue['hidden']))) ?>). They join once the country launches.
    </p>
    <?php endif; ?>
</section>

<?php // ---------- The nightly number ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Pages checked each night</h2>
    <form method="post" class="flex flex-wrap items-end gap-3">
        <?= adminCsrfField() ?>
        <input type="hidden" name="action" value="set_limit">
        <label class="block">
            <span class="block text-sm mb-1">Number of pages (0 to <?= NIGHTLY_CHECK_MAX_PER_RUN ?>; 0 pauses the check)</span>
            <input type="number" name="per_run" min="0" max="<?= NIGHTLY_CHECK_MAX_PER_RUN ?>" step="1" value="<?= $limit ?>" class="input w-32" required>
        </label>
        <button type="submit" class="btn btn-sm btn-primary"><?= icon('save', 'size-4') ?>Save</button>
    </form>
    <p class="text-sm opacity-80 mt-2 max-w-2xl">
        <?php if ($limitInfo['source'] === 'setting'): ?>
        This is the saved setting. It takes effect from the next run.
        <?php elseif ($limitInfo['source'] === 'config'): ?>
        This comes from this machine's config file. Saving a number here replaces it.
        <?php else: ?>
        This is the built-in default. Saving a number here replaces it.
        <?php endif; ?>
        Each page costs about $<?= number_format(NIGHTLY_CHECK_COST_PER_PAGE, 2) ?> and takes up to two minutes, so a large number makes a long run.
    </p>
</section>

<?php // ---------- Findings waiting for Claude Code ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Findings waiting for Claude Code (<?= count($waiting) ?>)</h2>
    <?php if (!$waiting): ?>
    <p class="opacity-80 text-sm">Nothing waiting. Every checked page either had no findings or has been dealt with.</p>
    <?php else: ?>
    <p class="opacity-80 text-sm max-w-2xl mb-4">
        These pages have been checked and their text has not changed since. Ask Claude Code to read the findings against the
        sources, fix the real ones and record the page as handled.
    </p>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Page</th>
                    <th>Status</th>
                    <th>Checked</th>
                    <th>Findings</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($waiting as $page): ?>
                <?php
                $findings = $page['check']['findings'];
                $style = count(array_filter($findings, fn($f) => in_array($f['kind'] ?? '', TEXT_CHECK_STYLE_KINDS, true)));
                $substance = count($findings) - $style;
                ?>
                <tr class="align-top">
                    <td>
                        <a href="/admin/subject.php?id=<?= (int) $page['id'] ?>" class="font-semibold link link-hover"><?= e($page['name']) ?></a>
                        <span class="flex items-center gap-1 font-mono text-xs opacity-70"><?= flag((string) $page['country_code'], 'size-3.5') ?><?= e((string) $page['country_code']) ?> &middot; <?= e($page['slug']) ?></span>
                    </td>
                    <td><?= $statusBadge($page) ?></td>
                    <td class="whitespace-nowrap"><?= e(date('j M Y', strtotime($page['check']['checked_at']))) ?></td>
                    <td>
                        <details>
                            <summary class="cursor-pointer link">
                                <?= count($findings) ?> (<?= $substance ?> about accuracy or completeness, <?= $style ?> about style)
                            </summary>
                            <ul class="mt-2 space-y-2 text-sm max-w-2xl">
                                <?php foreach ($findings as $finding): ?>
                                <li>
                                    <span class="font-mono text-xs uppercase tracking-wide opacity-70"><?= e(TEXT_CHECK_KINDS[$finding['kind'] ?? ''] ?? ($finding['kind'] ?? '')) ?> &middot; <?= e($finding['field'] ?? '') ?></span><br>
                                    <span class="italic">&ldquo;<?= e($finding['quote'] ?? '') ?>&rdquo;</span><br>
                                    <?= e($finding['problem'] ?? '') ?>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php // ---------- Recently checked (added 10 Dec 2026) ---------- ?>
<?php
// Every page checked in the last CHECK_RECENT_DAYS days, however the check was started (the 05:30 run or a bulk run by
// hand), with where it stands now. "Recently handled" below only lists pages Claude Code has already dealt with, so a
// batch that was checked but not yet handled was invisible there.
$recent = $queue['recent'];
$stateLabels = [
    'handled'      => ['Handled', 'badge-success'],
    'waiting'      => ['Findings waiting', 'badge-warning'],
    'clean'        => ['No findings', 'badge-ghost'],
    'text_changed' => ['Edited since, back in the queue', 'badge-error'],
];
?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Recently checked (<?= count($recent) ?>)</h2>
    <p class="opacity-80 text-sm max-w-2xl mb-4">
        Every page checked in the last <?= (int) CHECK_RECENT_DAYS ?> days, the nightly run and any check run by hand. A page
        that is &ldquo;Handled&rdquo; or has &ldquo;No findings&rdquo; is not in the queue again unless its text or a source changes,
        or its check is <?= (int) PAGE_TEXT_CHECK_MAX_AGE_DAYS ?> days old.
    </p>
    <?php if (!$recent): ?>
    <p class="opacity-80 text-sm">Nothing checked in the last <?= (int) CHECK_RECENT_DAYS ?> days.</p>
    <?php else: ?>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Page</th>
                    <th>Checked</th>
                    <th>Findings</th>
                    <th>Now</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $page): ?>
                <?php
                $findings = $page['check']['findings'];
                $style = count(array_filter($findings, fn($f) => in_array($f['kind'] ?? '', TEXT_CHECK_STYLE_KINDS, true)));
                [$stateText, $stateClass] = $stateLabels[$page['state']];
                ?>
                <tr class="align-top">
                    <td>
                        <a href="/admin/subject.php?id=<?= (int) $page['id'] ?>" class="font-semibold link link-hover"><?= e($page['name']) ?></a>
                        <span class="flex items-center gap-1 font-mono text-xs opacity-70"><?= flag((string) $page['country_code'], 'size-3.5') ?><?= e((string) $page['country_code']) ?> &middot; <?= e($page['slug']) ?></span>
                    </td>
                    <td class="text-sm whitespace-nowrap"><?= e(date('j M Y, H:i', strtotime($page['check']['checked_at']))) ?></td>
                    <td class="text-sm"><?= count($findings) ?><?= $findings ? ' (' . (count($findings) - $style) . ' substance, ' . $style . ' style)' : '' ?></td>
                    <td>
                        <span class="badge badge-sm <?= e($stateClass) ?> whitespace-nowrap"><?= e($stateText) ?></span>
                        <?php if ($page['queued_again'] && $page['state'] !== 'text_changed'): ?>
                        <span class="block text-xs opacity-70 mt-1">Due for another check (a source changed)</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php // ---------- The queue ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Waiting to be checked (<?= $dueCount ?>)</h2>
    <p class="opacity-80 text-sm max-w-2xl mb-4">
        In the order the nightly run takes them. Pages whose source has changed come first, then pages edited since their
        check, then drafts among their country's next <?= CHECK_QUEUE_DRAFT_SOON_RANK ?> to be published (the cheapest time to fix a
        page is before it is public), then published pages by search traffic, then the other drafts in publishing order, then
        the 90 day rechecks. Drafts are checked in the order the drip publishes them.
    </p>
    <?php if (!$due): ?>
    <p class="opacity-80 text-sm">Nothing waiting. Every written page has a current check.</p>
    <?php else: ?>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>#</th>
                    <th>Page</th>
                    <th>Status</th>
                    <th>Why</th>
                    <th>When</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($due as $index => $page): ?>
                <tr class="align-top">
                    <td class="font-mono text-xs"><?= $index + 1 ?></td>
                    <td>
                        <a href="/admin/subject.php?id=<?= (int) $page['id'] ?>" class="font-semibold link link-hover"><?= e($page['name']) ?></a>
                        <span class="flex items-center gap-1 font-mono text-xs opacity-70"><?= flag((string) $page['country_code'], 'size-3.5') ?><?= e((string) $page['country_code']) ?> &middot; <?= e($page['slug']) ?></span>
                    </td>
                    <td>
                        <?= $statusBadge($page) ?>
                        <?php if ($page['draft_rank'] !== null): ?>
                        <span class="block text-xs opacity-70 mt-1">publishes <?= $page['draft_rank'] === 1 ? 'next' : '#' . (int) $page['draft_rank'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-sm"><?= e(ucfirst(PAGE_TEXT_CHECK_REASONS[$page['reason']])) ?></td>
                    <td class="text-sm whitespace-nowrap"><?= e($nightLabel($index + count($articleDue))) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php // ---------- Articles (guides) ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Articles (guides) (<?= (int) $articleQueue['total'] ?>)</h2>
    <p class="opacity-80 text-sm max-w-2xl mb-4">
        Reviewed articles are checked by the same run, before pages, and count in the same nightly number. An article waiting for the
        articles drip is checked before one that is already live. A changed source, an edit or 90 days puts one back in the queue.
        Findings are read by Claude Code, who records the article as handled with
        <code class="font-mono text-sm">php scripts/mark-check-handled.php --article=slug</code>.
    </p>
    <form method="post" class="flex flex-wrap items-end gap-3 mb-4">
        <?= adminCsrfField() ?>
        <input type="hidden" name="action" value="set_article_limit">
        <label class="block">
            <span class="block text-sm mb-1">Articles checked each night (0 to <?= ARTICLE_CHECKS_PER_NIGHT_MAX ?>; 0 leaves them out)</span>
            <input type="number" name="per_night" min="0" max="<?= ARTICLE_CHECKS_PER_NIGHT_MAX ?>" step="1" value="<?= $articlesPerNight ?>" class="input w-32" required>
        </label>
        <button type="submit" class="btn btn-sm btn-primary"><?= icon('save', 'size-4') ?>Save</button>
    </form>
    <?php if (!$articleQueue['due'] && !$articleQueue['waiting']): ?>
    <p class="opacity-80 text-sm">Every reviewed article has a current check with nothing waiting.</p>
    <?php endif; ?>
    <?php if ($articleQueue['due']): ?>
    <h3 class="font-semibold mb-1">Waiting to be checked (<?= count($articleQueue['due']) ?>)</h3>
    <ul class="rounded-box border border-base-300 bg-base-100 divide-y divide-base-300 mb-6 max-w-3xl">
        <?php foreach ($articleQueue['due'] as $index => $a): ?>
        <li class="px-4 py-3 flex flex-wrap items-center gap-x-3 gap-y-1">
            <span class="font-mono text-xs"><?= $articlesPerNight === 0 ? 'Paused' : ($index < $articlesPerNight ? 'Tonight' : 'Night ' . (intdiv($index, $articlesPerNight) + 1)) ?></span>
            <span class="flex items-center gap-1 font-mono text-xs opacity-70"><?= flag((string) $a['country_code'], 'size-3.5') ?><?= e((string) $a['country_code']) ?></span>
            <span class="font-semibold"><?= e($a['title']) ?></span>
            <span class="text-xs opacity-70"><?= e(ucfirst(ARTICLE_TEXT_CHECK_REASONS[$a['reason']])) ?><?= $a['released'] ? '' : ', not released yet' ?></span>
            <a href="/admin/preview-guide.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener" class="link link-primary text-sm ml-auto">Preview</a>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if ($articleQueue['waiting']): ?>
    <h3 class="font-semibold mb-1">Findings waiting for Claude Code (<?= count($articleQueue['waiting']) ?>)</h3>
    <div class="space-y-3 mb-6 max-w-3xl">
        <?php foreach ($articleQueue['waiting'] as $a): ?>
        <?php $findings = $a['check']['findings']; ?>
        <details class="rounded-box border border-base-300 bg-base-100 px-4 py-3">
            <summary class="cursor-pointer">
                <span class="font-semibold"><?= e($a['title']) ?></span>
                <span class="font-mono text-xs opacity-70">&middot; <?= e((string) $a['country_code']) ?> &middot; <?= e($a['slug']) ?> &middot; checked <?= e(date('j M Y', strtotime($a['check']['checked_at']))) ?> &middot; <?= count($findings) ?> finding<?= count($findings) === 1 ? '' : 's' ?></span>
            </summary>
            <ul class="mt-2 space-y-2 text-sm">
                <?php foreach ($findings as $finding): ?>
                <li>
                    <span class="font-mono text-xs uppercase tracking-wide opacity-70"><?= e(TEXT_CHECK_KINDS[$finding['kind'] ?? ''] ?? ($finding['kind'] ?? '')) ?> &middot; <?= e($finding['field'] ?? '') ?></span><br>
                    <span class="italic">&ldquo;<?= e($finding['quote'] ?? '') ?>&rdquo;</span><br>
                    <?= e($finding['problem'] ?? '') ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </details>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($articleQueue['handled']): ?>
    <h3 class="font-semibold mb-1">Recently handled</h3>
    <ul class="text-sm space-y-1">
        <?php foreach ($articleQueue['handled'] as $h): ?>
        <li><span class="font-mono"><?= e(date('j M H:i', strtotime($h['handled_at']))) ?></span> <?= e($h['title']) ?> &middot; <?= e($h['outcome']) ?><?= $h['note'] ? ' &middot; ' . e($h['note']) : '' ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<?php // ---------- Recently handled ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Recently handled</h2>
    <?php if (!$handled): ?>
    <p class="opacity-80 text-sm">Nothing yet. When Claude Code has dealt with a check's findings it records the page here, and the page is not rechecked just because it was fixed.</p>
    <?php else: ?>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Page</th>
                    <th>Outcome</th>
                    <th>Handled</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($handled as $row): ?>
                <tr class="align-top">
                    <td>
                        <a href="/admin/subject.php?id=<?= (int) $row['subject_id'] ?>" class="font-semibold link link-hover"><?= e($row['name']) ?></a>
                        <span class="flex items-center gap-1 font-mono text-xs opacity-70"><?= flag((string) $row['country_code'], 'size-3.5') ?><?= e((string) $row['country_code']) ?> &middot; <?= e($row['slug']) ?></span>
                    </td>
                    <td class="text-sm"><?= $row['outcome'] === 'fixed' ? 'Text fixed' : 'Read, no change' ?></td>
                    <td class="text-sm whitespace-nowrap"><?= e(date('j M Y, H:i', strtotime($row['handled_at']))) ?></td>
                    <td class="text-sm"><?= e((string) $row['note']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php // ---------- Last runs ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Last runs</h2>
    <?php if (!$runs): ?>
    <p class="opacity-80 text-sm">No runs recorded.</p>
    <?php else: ?>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Started</th>
                    <th>Result</th>
                    <th>Checked</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($runs as $run): ?>
                <tr class="align-top">
                    <td class="whitespace-nowrap text-sm"><?= e(date('j M Y, H:i', strtotime($run['started_at']))) ?></td>
                    <td class="text-sm"><?= e($run['status'] === 'ok' ? 'OK' : ($run['status'] === 'running' ? 'Running or did not finish' : 'Problem')) ?></td>
                    <td class="text-sm"><?= (int) $run['jobs_processed'] ?><?= (int) $run['jobs_failed'] > 0 ? ' (' . (int) $run['jobs_failed'] . ' failed)' : '' ?></td>
                    <td class="text-sm"><?= e((string) $run['error']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
