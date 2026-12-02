<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin-auth.php';
require_once __DIR__ . '/../../includes/admin-queries.php';
require_once __DIR__ . '/../../includes/review-flags.php'; // the "Needs reviewing" list
require_once __DIR__ . '/../../includes/lessons.php';       // lessons waiting for approval

// Must be first: sends anyone not logged in to /admin/login.php.
requireAdmin();

/*
 * Admin home page (/admin/). Read-only overview:
 *   - what's waiting for a decision (held changes, failed source checks,
 *     facts due a review), each linking to the review page
 *   - whether the weekly cron jobs ran, and how they went
 *   - headline counts, including content gaps (short intros, pages
 *     without an explanation)
 *   - pages needing a review, and why (includes/review-flags.php)
 *   - the writing queue: pages without an explanation, most-searched
 *     first, and whether an AI draft is waiting (scripts/draft-pages.php)
 *   - Google search performance for the last 28 days (Search Console)
 *   - the latest figure changes across the site
 *
 * Everything here is worked out live from the database on each load.
 */

// Waiting items: the same lists the review page shows, so the numbers
// always match what you find when you click through.
$waiting = [
    ['Held for review', count(getHeldChanges()), 'Changes the automated checks didn\'t publish'],
    ['Needs a look', count(getFactsNeedingAttention()), 'Figures not found on their source page'],
    ['Due for review', count(getFactsDueForReview()), 'Past their own review window'],
];
$waitingTotal = array_sum(array_column($waiting, 1));

$counts = getDashboardCounts();

// Written pages that need another look, most important first.
$reviewFlagged = getReviewFlags();

// Lessons for the AI waiting for a decision, and saved edits not yet looked at.
$lessonsProposed = countProposedLessons(getDbConnection());
$editsNotLookedAt = countPendingEditRecords(getDbConnection());

// Pages still to be written, in the order the nightly drafts follow.
// Only the top of the list is shown; the count covers all of it.
$writingQueue = getWritingQueue();

// True while nightly drafting is switched off (DRAFTS_PAUSED in config/database.local.php,
// see scripts/draft-pages.php). The queue wording below must not promise an overnight
// draft that isn't coming. Pages can still be drafted by hand while it's paused.
$draftsPaused = defined('DRAFTS_PAUSED') && DRAFTS_PAUSED;

// Two groups, so everything with an AI draft ready is together at the top:
// the pages to work on now. The waiting pages follow. Each keeps the order
// getWritingQueue() gives (most-searched first, which is also the order the
// nightly drafts take them in).
$writingQueueReady = array_values(array_filter($writingQueue, fn($page) => $page['has_draft']));
$writingQueueWaiting = array_values(array_filter($writingQueue, fn($page) => !$page['has_draft']));

// The waiting group is only cut off as a guard against a very long page,
// once many countries are live. Every page with a draft ready is always shown.
const WRITING_QUEUE_WAITING_SHOWN = 100;

/**
 * Print one group of the writing queue as a table. Both groups use the
 * same columns, so the draft column says "Ready" (with the date) or why a
 * page is still waiting.
 */
function printWritingQueueTable(array $pages): void
{
    global $countryBySubjectId;
    ?>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Page</th>
                    <th>Status</th>
                    <th class="text-right">Impressions</th>
                    <th>AI draft</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pages as $page): ?>
                <tr class="align-top">
                    <td>
                        <a href="/admin/subject.php?id=<?= (int) $page['id'] ?>#subject-details" class="font-semibold link link-hover">
                            <?= e($page['name']) ?>
                        </a>
                        <?php printCountryBadge($countryBySubjectId[(int) $page['id']] ?? null); ?>
                    </td>
                    <td class="font-mono text-xs"><?= e($page['status']) ?></td>
                    <td class="text-right"><?= number_format((int) $page['impressions']) ?></td>
                    <td class="text-xs">
                        <?php if ($page['has_draft']): ?>
                        <span class="font-mono badge badge-sm badge-outline whitespace-nowrap">
                            Ready <?= e(date('j M', strtotime($page['draft_created_at']))) ?>
                        </span>
                        <?php elseif ((int) $page['published_facts'] === 0): ?>
                        <?php // Drafts are written from the page's figures, so it needs some first. ?>
                        <span class="opacity-70">Needs published figures first</span>
                        <?php else: ?>
                        <span class="opacity-70">Waiting</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
$recentChanges = getRecentFactChanges(10);

// Search Console: the latest 28 days, fetched daily by
// scripts/fetch-search-console.php. NULL until the first run.
$searchTotals = getSearchTotals();
$searchPages = $searchTotals ? getTopSearchPages(10) : [];

// Page paths to subject names, so the table shows names where it can.
$subjectNamesByPath = [];
// Each subject's country code (GB, AU, CA...), so the page tables can say which country a row belongs to.
$countryBySubjectId = [];
foreach (getAdminSubjectList() as $listedSubject) {
    $subjectNamesByPath[subjectUrlById((int) $listedSubject['id'])] = $listedSubject;
    $countryBySubjectId[(int) $listedSubject['id']] = $listedSubject['country_code'];
}

// Category and subcategory pages (e.g. /uk/savings/nsandi/) are not subjects, but Google
// lists them too. Their names fill the search table's title gap: path => name and country.
$listingNamesByPath = getAdminListingNamesByPath();

/** A small country tag (flag and code: GB, AU...) shown beside a page name. Prints nothing if the country isn't known. */
function printCountryBadge(?string $code): void
{
    if ($code) {
        // The flag sits beside the code, so it is decorative (flag() in includes/icons-helper.php).
        echo '<span class="badge badge-outline badge-sm font-mono ml-1 gap-1">' . flag($code, 'size-3.5') . e($code) . '</span>';
    }
}

// Cron runs: one row per expected script, plus any other script that has
// logged runs, so a new cron job shows up even before it's added to
// ADMIN_EXPECTED_CRON_SCRIPTS.
$latestRuns = getLatestCronRuns();
$cronScripts = array_unique(array_merge(array_keys(ADMIN_EXPECTED_CRON_SCRIPTS), array_keys($latestRuns)));

// describeCronRun() is in includes/admin-queries.php, shared with the email alerts.

$pageTitle = 'Dashboard';
$noindex = true; // admin page, keep it out of search results
$adminSection = 'dashboard';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/admin-nav.php';
?>

<section class="mb-10">
    <h1 class="font-display text-3xl font-semibold mb-2">Dashboard</h1>
    <p class="opacity-80 max-w-xl">
        <?= $waitingTotal === 0
            ? 'Nothing is waiting for you.'
            : $waitingTotal . ' item' . ($waitingTotal === 1 ? '' : 's') . ' waiting on the review page.' ?>
    </p>
    <?php // The glossary has no tab (the tab row is full): it is reached from here. ?>
    <p class="mt-2"><a href="/admin/glossary.php" class="link inline-flex items-center gap-1 min-h-11">Glossary terms by country<?= icon('arrow-right', 'size-4') ?></a></p>
</section>

<?php // ---------- Waiting for a decision ---------- ?>
<section class="mb-12">
    <div class="grid sm:grid-cols-3 gap-5">
        <?php foreach ($waiting as [$title, $count, $help]): ?>
        <a href="/admin/review.php" class="card card-border border-base-content/20 bg-base-100 p-5 block hover:bg-base-200 transition-colors">
            <?php // The badge sits outside the faded text, so opacity doesn't lower its contrast. ?>
            <p class="text-sm">
                <span class="opacity-70"><?= e($title) ?></span>
                <?php // A solid error badge when something is waiting, so it stands out (plain red text on the page surface is too faint). ?>
                <?php if ($count > 0): ?><span class="badge badge-sm badge-error ml-1"><?= icon('clock', 'size-3') ?>Waiting</span><?php endif; ?>
            </p>
            <p class="font-display text-3xl font-semibold my-1"><?= (int) $count ?></p>
            <p class="text-xs opacity-70"><?= e($help) ?></p>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<?php // ---------- Scheduled jobs ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Scheduled jobs</h2>
    <p class="opacity-80 max-w-xl mb-4 text-sm">The latest run of each cron script.</p>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Script</th>
                    <th>Last started</th>
                    <th>Status</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cronScripts as $script): ?>
                <?php
                $run = $latestRuns[$script] ?? null;
                $state = describeCronRun($run, $script);
                ?>
                <tr class="align-top">
                    <td>
                        <span class="font-mono"><?= e($script) ?></span>
                        <?php if (array_key_exists($script, ADMIN_EXPECTED_CRON_SCRIPTS)): ?>
                        <span class="block text-xs opacity-70"><?= e(ADMIN_EXPECTED_CRON_SCRIPTS[$script]) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="opacity-80">
                        <?= $state['started'] ? date('D j M Y, H:i', $state['started']) : '—' ?>
                    </td>
                    <td>
                        <span class="font-mono badge badge-sm whitespace-nowrap <?= $state['bad'] ? 'badge-error' : 'badge-outline' ?>">
                            <?= icon($state['bad'] ? 'triangle-alert' : 'circle-check', 'size-3') ?><?= e($state['label']) ?>
                        </span>
                    </td>
                    <td class="text-xs opacity-80">
                        <?php // The scripts store their summary (or the error) in the error column. ?>
                        <?= e((string) ($run['error'] ?? '')) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php // ---------- Content ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-4">Content</h2>
    <div class="grid sm:grid-cols-3 gap-5">
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Published pages</p>
            <p class="font-display text-3xl font-semibold my-1"><?= (int) $counts['published_subjects'] ?></p>
            <p class="text-xs opacity-70"><?= (int) $counts['draft_subjects'] ?> draft</p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Published figures</p>
            <p class="font-display text-3xl font-semibold my-1"><?= (int) $counts['published_facts'] ?></p>
            <p class="text-xs opacity-70"><?= (int) $counts['draft_facts'] ?> draft &middot; <?= (int) $counts['sources_used'] ?> source pages</p>
        </div>
        <?php // Jumps to the writing queue below. ?>
        <a href="#writing-queue" class="card card-border border-base-content/20 bg-base-100 p-5 block hover:bg-base-200 transition-colors">
            <p class="text-sm opacity-70">Pages needing writing</p>
            <?php // Content gaps on published pages: the plan is to expand intros and add explanations. ?>
            <p class="font-display text-3xl font-semibold my-1"><?= (int) $counts['no_explanation'] ?></p>
            <p class="text-xs opacity-70">
                without an explanation &middot; <?= (int) $counts['short_intros'] ?> with a short intro
            </p>
        </a>
    </div>
</section>

<?php // ---------- Needs reviewing ---------- ?>
<section id="needs-reviewing" class="mb-12 scroll-mt-6">
    <h2 class="font-display text-2xl font-semibold mb-2">Needs reviewing</h2>
    <?php if (!$reviewFlagged): ?>
    <p class="opacity-80 max-w-xl text-sm">No written page needs reviewing.</p>
    <?php else: ?>
    <p class="opacity-80 max-w-xl mb-4 text-sm">
        <?= count($reviewFlagged) ?> written page<?= count($reviewFlagged) === 1 ? '' : 's' ?> to look at again,
        most important first. Each page's editor shows the same reasons at the top.
    </p>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Page</th>
                    <th>Why</th>
                    <th class="text-right">Impressions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reviewFlagged as $page): ?>
                <tr class="align-top">
                    <td>
                        <a href="/admin/subject.php?id=<?= (int) $page['id'] ?>#subject-details" class="font-semibold link link-hover">
                            <?= e($page['name']) ?>
                        </a>
                        <?php printCountryBadge($countryBySubjectId[(int) $page['id']] ?? null); ?>
                    </td>
                    <td class="text-xs">
                        <?php // One line per reason; the details are on the page's editor. ?>
                        <?php foreach ($page['reasons'] as $reason): ?>
                        <span class="block"><?= e(REVIEW_FLAG_LABELS[$reason['kind']]) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td class="text-right"><?= number_format((int) $page['impressions']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php // ---------- Writing queue ---------- ?>
<section id="writing-queue" class="mb-12 scroll-mt-6">
    <h2 class="font-display text-2xl font-semibold mb-2">Writing queue</h2>
    <p class="opacity-80 max-w-xl mb-6 text-sm">
        <?php if (!$writingQueue): ?>
        Every page has an explanation.
        <?php else: ?>
        <?= count($writingQueue) ?> page<?= count($writingQueue) === 1 ? '' : 's' ?> without an explanation:
        <?= count($writingQueueReady) ?> with an AI draft ready, listed first, and
        <?= count($writingQueueWaiting) ?> still waiting for theirs. Within each group, the most-searched
        come first.
        <?php endif; ?>
    </p>

    <?php // Lessons the AI has learned from your edits (includes/lessons.php). ?>
    <p class="text-sm mb-6">
        <a href="/admin/lessons.php" class="link">Lessons for the AI</a>:
        <?= $lessonsProposed ?> waiting for your decision<?= $editsNotLookedAt > 0
            ? ', ' . $editsNotLookedAt . ' saved edit' . ($editsNotLookedAt === 1 ? '' : 's') . ' not looked at yet'
            : '' ?>.
    </p>

    <?php if ($writingQueue): ?>
    <?php // Pages with a draft ready: the ones to work on now. ?>
    <h3 class="font-mono text-xs uppercase tracking-wide opacity-70 mb-2">
        Ready to write (<?= count($writingQueueReady) ?>)
    </h3>
    <?php if ($writingQueueReady): ?>
    <p class="opacity-70 text-xs mb-2">Open one, use the draft under each field, and rewrite it in your own words.</p>
    <?php printWritingQueueTable($writingQueueReady); ?>
    <?php else: ?>
    <p class="opacity-70 text-sm">
        <?php if ($draftsPaused): ?>
        No drafts are ready. Nightly drafting is paused, so none will appear overnight. Open a page and click
        Draft and polish in the background to make one.
        <?php else: ?>
        No drafts are ready. The nightly job makes the next batch at 05:00.
        <?php endif; ?>
    </p>
    <?php endif; ?>

    <?php // Pages still waiting for a draft, in the order the nightly job takes them. ?>
    <?php if ($writingQueueWaiting): ?>
    <h3 class="font-mono text-xs uppercase tracking-wide opacity-70 mt-10 mb-2">
        Waiting for a draft (<?= count($writingQueueWaiting) ?>)
    </h3>
    <p class="opacity-70 text-xs mb-2">
        <?php if ($draftsPaused): ?>
        Nightly drafting is paused. This is the order it will take them in when it is switched on again.
        You can open any page now and click Draft and polish in the background.
        <?php else: ?>
        Drafted overnight, in this order. You can also open any page and click Draft this page.
        <?php endif; ?>
    </p>
    <?php printWritingQueueTable(array_slice($writingQueueWaiting, 0, WRITING_QUEUE_WAITING_SHOWN)); ?>
    <?php if (count($writingQueueWaiting) > WRITING_QUEUE_WAITING_SHOWN): ?>
    <p class="text-xs opacity-70 mt-2">
        And <?= count($writingQueueWaiting) - WRITING_QUEUE_WAITING_SHOWN ?> more, further down the same order.
    </p>
    <?php endif; ?>
    <?php endif; ?>
    <?php endif; ?>
</section>

<?php // ---------- Search (Google Search Console) ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Google search</h2>
    <?php if (!$searchTotals): ?>
    <p class="card card-border border-base-content/20 bg-base-100 p-6 opacity-70">
        No Search Console data yet. It appears after the first run of
        <span class="font-mono">scripts/fetch-search-console.php</span>.
    </p>
    <?php else: ?>
    <p class="opacity-80 max-w-xl mb-4 text-sm">
        <?= date('j M', strtotime($searchTotals['period_start'])) ?> to
        <?= date('j M Y', strtotime($searchTotals['period_end'])) ?>
        (Search Console runs about 3 days behind).
    </p>
    <div class="grid sm:grid-cols-3 gap-5 mb-6">
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Impressions</p>
            <p class="font-display text-3xl font-semibold my-1"><?= number_format((int) $searchTotals['impressions']) ?></p>
            <p class="text-xs opacity-70">times a page appeared in results</p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Clicks</p>
            <p class="font-display text-3xl font-semibold my-1"><?= number_format((int) $searchTotals['clicks']) ?></p>
            <p class="text-xs opacity-70"><?= (int) $searchTotals['pages'] ?> pages seen in search</p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Average position</p>
            <?php // Lower is better: 1 is the top result. ?>
            <p class="font-display text-3xl font-semibold my-1">
                <?= $searchTotals['position'] !== null ? number_format((float) $searchTotals['position'], 1) : '—' ?>
            </p>
            <p class="text-xs opacity-70">1 is the top of the results</p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Page</th>
                    <th class="text-right">Impressions</th>
                    <th class="text-right">Clicks</th>
                    <th class="text-right">CTR</th>
                    <th class="text-right">Position</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($searchPages as $searchPage): ?>
                <?php
                $pageSubject = $subjectNamesByPath[$searchPage['page_path']] ?? null;
                // Not a subject: a category or subcategory page, shown by its name without an editor link.
                $pageListing = $pageSubject ? null : ($listingNamesByPath[$searchPage['page_path']] ?? null);
                ?>
                <tr class="align-top">
                    <td>
                        <?php if ($pageSubject): ?>
                        <?php // Subject pages link to their editor, where the page's top searches are listed. ?>
                        <a href="/admin/subject.php?id=<?= (int) $pageSubject['id'] ?>#search" class="font-semibold link link-hover">
                            <?= e($pageSubject['name']) ?>
                        </a>
                        <?php printCountryBadge($pageSubject['country_code']); ?>
                        <?php elseif ($pageListing): ?>
                        <span class="font-semibold"><?= e($pageListing['name']) ?></span>
                        <?php printCountryBadge($pageListing['country_code']); ?>
                        <?php endif; ?>
                        <span class="block font-mono text-xs opacity-70"><?= e($searchPage['page_path']) ?></span>
                    </td>
                    <td class="text-right"><?= number_format((int) $searchPage['impressions']) ?></td>
                    <td class="text-right"><?= number_format((int) $searchPage['clicks']) ?></td>
                    <td class="text-right"><?= number_format((float) $searchPage['ctr'] * 100, 1) ?>%</td>
                    <td class="text-right"><?= number_format((float) $searchPage['position'], 1) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php // ---------- Recent changes ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-4">Latest figure changes</h2>
    <?php if (empty($recentChanges)): ?>
    <p class="card card-border border-base-content/20 bg-base-100 p-6 opacity-70">No changes recorded yet.</p>
    <?php else: ?>
    <ul class="space-y-3 max-w-2xl">
        <?php foreach ($recentChanges as $change): ?>
        <li class="border-l-2 border-base-300 pl-4">
            <?php // Flag of the page's country, from $countryBySubjectId (built from the page list above). Decorative: the figure's name follows. ?>
            <span class="font-mono text-xs uppercase tracking-wide opacity-70 flex items-center gap-1.5">
                <?= flag((string) ($countryBySubjectId[(int) $change['primary_subject_id']] ?? ''), 'size-3.5') ?><?= date('j M Y', strtotime($change['changed_at'])) ?> &middot; <?= e((string) $change['change_source']) ?>
            </span>
            <a href="<?= e(subjectUrlById((int) $change['primary_subject_id'])) ?>" target="_blank" class="link link-hover">
                <?= e($change['label']) ?></a>:
            <span class="tabular-nums"><?= e(formatHistoryValue($change, 'old')) ?></span>
            &rarr;
            <span class="tabular-nums font-semibold"><?= e(formatHistoryValue($change, 'new')) ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
