<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin-auth.php';
require_once __DIR__ . '/../../includes/admin-queries.php';
require_once __DIR__ . '/../../includes/drip-plan.php';

// Must be first: sends anyone not logged in to /admin/login.php.
requireAdmin();

/*
 * The drip (/admin/drip.php), added 30 Nov 2026.
 *
 * Draws the plan from includes/drip-plan.php, the same code the drip_global job uses, so the timeline is what
 * the job will publish: every ready draft in order, day by day, with the reason for its place. Also lists the
 * drafts that cannot publish yet and why.
 *
 * What can be changed here: pages a day (0 pauses), and per draft a pin (jumps the queue), a "needed by" date
 * and a reason. Nothing here publishes a page; only the job does.
 */

$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        requireValidCsrf();
        $action = $_POST['action'] ?? '';
        if ($action === 'set_rate') {
            $raw = trim((string) ($_POST['per_day'] ?? ''));
            if ($raw === '' || !ctype_digit($raw) || (int) $raw > DRIP_MAX_PER_DAY) {
                throw new RuntimeException('Enter a whole number from 0 to ' . DRIP_MAX_PER_DAY . '.');
            }
            setDripPerDay($pdo, (int) $raw);
            setAdminFlash('success', (int) $raw === 0
                ? 'Drip paused. Nothing publishes until the number is above 0.'
                : 'The drip will publish ' . (int) $raw . ' page' . ((int) $raw === 1 ? '' : 's') . ' a day.');
        } elseif ($action === 'set_glossary_rate') {
            // The glossary drip releases term pages slowly (migration 049, includes/job-handlers/drip-glossary.php).
            $raw = trim((string) ($_POST['per_day'] ?? ''));
            if ($raw === '' || !ctype_digit($raw) || (int) $raw > GLOSSARY_MAX_PER_DAY) {
                throw new RuntimeException('Enter a whole number from 0 to ' . GLOSSARY_MAX_PER_DAY . '.');
            }
            setGlossaryPerDay($pdo, (int) $raw);
            setAdminFlash('success', (int) $raw === 0
                ? 'Glossary page release paused.'
                : 'The glossary drip will release ' . (int) $raw . ' term page' . ((int) $raw === 1 ? '' : 's') . ' a day.');
        } elseif ($action === 'set_articles_rate') {
            // The articles drip releases guides slowly (migration 057, includes/job-handlers/drip-articles.php).
            $raw = trim((string) ($_POST['per_day'] ?? ''));
            if ($raw === '' || !ctype_digit($raw) || (int) $raw > ARTICLES_MAX_PER_DAY) {
                throw new RuntimeException('Enter a whole number from 0 to ' . ARTICLES_MAX_PER_DAY . '.');
            }
            setArticlesPerDay($pdo, (int) $raw);
            setAdminFlash('success', (int) $raw === 0
                ? 'Article release paused.'
                : 'The articles drip will release ' . (int) $raw . ' article' . ((int) $raw === 1 ? '' : 's') . ' a day.');
        } elseif ($action === 'save_priority') {
            $id = (int) ($_POST['subject_id'] ?? 0);
            if ($id < 1) {
                throw new RuntimeException('Unknown page.');
            }
            saveDripPriority($pdo, $id, !empty($_POST['pinned']), trim((string) ($_POST['needed_by'] ?? '')), (string) ($_POST['reason'] ?? ''));
            setAdminFlash('success', 'Saved.');
        } else {
            throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $e) {
        setAdminFlash('error', $e->getMessage());
    }
    header('Location: /admin/drip.php');
    exit;
}

$plan = buildDripPlan($pdo);
$items = $plan['items'];
$blocked = $plan['blocked'];
$perDay = $plan['per_day'];

// The drip job's last decision, so the page shows whether the worker is alive.
$job = $pdo->query("SELECT status, run_after, result_note FROM jobs WHERE unique_key = 'drip_global' LIMIT 1")->fetch();
$oldJobs = (int) $pdo->query("SELECT COUNT(*) FROM jobs WHERE unique_key LIKE 'drip\\_country:%'")->fetchColumn();

// Glossary term pages: the queue (qualify, not yet released), the pace and the job's last decision.
$glossaryPerDay = getGlossaryPerDay($pdo);
$glossaryQueue = glossaryReleaseQueue($pdo);
$glossaryJob = $pdo->query("SELECT status, run_after, result_note FROM jobs WHERE unique_key = 'drip_glossary' LIMIT 1")->fetch();
// Glossary timeline, drawn like the pages timeline: one row per waiting term at its planned release time, grouped by day.
// The first row is the later of now, the last release plus one slot and the queued job's own run time (same rule as the
// pages timeline, see includes/drip-plan.php). The job decides from the calculated time; this is display only.
$glossarySlot = $glossaryPerDay > 0 ? (int) round(86400 / $glossaryPerDay) : 0;
$glossaryItems = [];
if ($glossarySlot > 0 && $glossaryQueue) {
    $lastRel = glossarySecondsSinceRelease($pdo);
    $gDue = $lastRel === null ? time() : time() - $lastRel + $glossarySlot;
    $gJob = $glossaryJob && !empty($glossaryJob['run_after']) ? (int) strtotime((string) $glossaryJob['run_after']) : 0;
    $gAt = max(time(), $gDue, $gJob);
    foreach ($glossaryQueue as $q) {
        $p = $q['parts'];
        $bits = [];
        if ($p['demand'] >= 0.5) {
            $bits[] = 'used by published fact pages';
        }
        if ($p['country'] >= 0.55) {
            $bits[] = $q['code'] . ' is behind its share';
        } elseif ($p['country'] <= 0.4) {
            $bits[] = $q['code'] . ' is ahead of its share';
        }
        if ($p['links'] >= 0.5) {
            $bits[] = 'well linked to related terms';
        }
        $q['why'] = ucfirst($bits ? implode('; ', $bits) : 'balanced score');
        $q['at'] = $gAt;
        $glossaryItems[] = $q;
        $gAt += $glossarySlot;
    }
}
$glossaryDays = [];
foreach ($glossaryItems as $gi) {
    $glossaryDays[date('Y-m-d', $gi['at'])][] = $gi;
}

try {
    // Held back because they do not meet the quality bar yet (no body, or fewer than two related pages or terms).
    $glossaryNotReady = (int) $pdo->query("SELECT COUNT(*) FROM glossary_terms WHERE status = 'published' AND page_released_at IS NULL")->fetchColumn() - count($glossaryQueue);
    $glossaryRecent = $pdo->query(
        "SELECT t.term, t.page_released_at, j.code FROM glossary_terms t JOIN jurisdictions j ON j.id = t.jurisdiction_id
         WHERE t.page_released_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) ORDER BY t.page_released_at DESC LIMIT 40"
    )->fetchAll();
} catch (Throwable $e) {
    $glossaryNotReady = 0; // migration 049 not applied yet
    $glossaryRecent = [];
}

// Articles (guides): the queue (ready, not yet released), the pace and the job's last decision. Planned times follow the
// pace from the later of now, the last release plus one slot and the queued job's own run time, as for the glossary.
$articlesPerDay = getArticlesPerDay($pdo);
$articlesJob = $pdo->query("SELECT status, run_after, result_note FROM jobs WHERE unique_key = 'drip_articles' LIMIT 1")->fetch();
$articleQueue = [];
$articleNotReady = 0;
$articleRecent = [];
$articleHeld = [];
try {
    $articleQueue = articleReleaseQueue($pdo);
    $articleNotReady = (int) $pdo->query("SELECT COUNT(*) FROM article_templates WHERE status = 'published' AND released_at IS NULL")->fetchColumn() - count($articleQueue);
    // Published but not queued (not reviewed yet, or missing something): listed with a preview link so they can be read.
    $queuedIds = array_map(static fn($q) => (int) $q['id'], $articleQueue);
    foreach ($pdo->query(
        "SELECT a.id, a.title, a.reviewed_at, j.code FROM article_templates a JOIN jurisdictions j ON j.id = a.jurisdiction_id
         WHERE a.status = 'published' AND a.released_at IS NULL ORDER BY a.id"
    )->fetchAll() as $h) {
        if (!in_array((int) $h['id'], $queuedIds, true)) {
            $articleHeld[] = $h;
        }
    }
    $articleRecent = $pdo->query(
        "SELECT a.id, a.title, a.released_at, j.code FROM article_templates a JOIN jurisdictions j ON j.id = a.jurisdiction_id
         WHERE a.released_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) ORDER BY a.released_at DESC LIMIT 40"
    )->fetchAll();
} catch (Throwable $e) {
    // migration 057 not applied on this machine yet: the section shows an empty queue
}
$articleSlot = $articlesPerDay > 0 ? (int) round(86400 / $articlesPerDay) : 0;
$articleAt = time();
if ($articleSlot > 0) {
    $lastArticle = articlesSecondsSinceRelease($pdo);
    $articleAt = $lastArticle === null ? time() : max(time(), time() - $lastArticle + $articleSlot);
    if ($articlesJob && !empty($articlesJob['run_after'])) {
        $articleAt = max($articleAt, (int) strtotime((string) $articlesJob['run_after']));
    }
}

// Recent releases (last 14 days), newest first.
$recent = $pdo->query(
    "SELECT s.id, s.name, s.published_at, j.code AS country_code
     FROM subjects s
     JOIN subcategories sc ON sc.id = s.subcategory_id
     JOIN categories c ON c.id = sc.category_id
     JOIN jurisdictions j ON j.id = c.jurisdiction_id
     WHERE s.status = 'published' AND s.published_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
     ORDER BY s.published_at DESC LIMIT 40"
)->fetchAll();

// daisyUI colour per country, tokens only. Anything new falls back to neutral.
// Country tag: the round flag and the code. The flag now tells the countries apart, so the per-country badge colours are gone
// (a coloured badge around a coloured flag was noisy). A country with no flag file still shows its code.
$badge = fn(string $code): string => '<span class="badge badge-sm badge-ghost font-mono gap-1">' . flag($code, 'size-3.5') . e($code) . '</span>';
// The small pin / needed-by / reason form shown under each timeline row.
$priorityForm = function (array $it): string {
    return '<form method="post" class="flex flex-wrap items-end gap-3 mt-2">' . adminCsrfField()
        . '<input type="hidden" name="action" value="save_priority">'
        . '<input type="hidden" name="subject_id" value="' . (int) $it['id'] . '">'
        . '<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="pinned" value="1" class="checkbox checkbox-sm"'
        . ($it['tier'] === 'pinned' ? ' checked' : '') . '> Pin (jump the queue)</label>'
        . '<label class="block text-sm"><span class="block mb-1">Needed by</span><input type="date" name="needed_by" class="input input-sm" value="' . e((string) $it['needed_by']) . '"></label>'
        . '<label class="block text-sm grow"><span class="block mb-1">Reason</span><input type="text" name="reason" maxlength="255" class="input input-sm w-full" value="' . e((string) $it['priority_reason']) . '"></label>'
        . '<button type="submit" class="btn btn-sm btn-primary">Save</button></form>';
};
$tierLabel = ['pinned' => ['Pinned', 'badge-error'], 'urgent' => ['Urgent', 'badge-warning'], 'unlock' => ['Unlocks article', 'badge-info'], 'scored' => ['Scored', 'badge-ghost']];

// Group the timeline by calendar day.
$days = [];
foreach ($items as $item) {
    $days[date('Y-m-d', $item['at'])][] = $item;
}
$totalReady = count($items);
$lastAt = $items ? end($items)['at'] : null;
$daysToClear = ($perDay > 0 && $totalReady > 0) ? (int) ceil($totalReady / $perDay) : null;
// The first timeline row is the real next release (it already allows for the drip job's own queued run time).
$nextRelease = $items ? $items[0]['at'] : null;

$pageTitle = 'Drip';
$noindex = true; // admin page, keep it out of search results
$adminSection = 'drip';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/admin-nav.php';
?>

<section class="mb-8">
    <h1 class="font-display text-3xl font-semibold mb-2">The drip</h1>
    <p class="opacity-80 max-w-2xl">
        One queue for every country. Each slot publishes the first draft of this list: pinned pages first, then pages
        with a needed-by date once there is no slack left to wait (the slots left before the date, less <?= DRIP_URGENT_MARGIN_DAYS ?> days, are all needed), then the rest by score (search demand, country balance, content map order,
        fresh figures). The rules are in <code class="font-mono text-sm">docs/drip-rules.md</code>.
    </p>
</section>

<?php if ($perDay === 0): ?>
<div class="alert alert-warning mb-6">
    <?= icon('triangle-alert', 'size-5') ?>
    <span>The drip is paused (0 pages a day). Set a number below to start it again.</span>
</div>
<?php endif; ?>

<?php if (!$job): ?>
<div class="alert alert-info mb-6">
    <?= icon('info', 'size-5') ?>
    <span>The global drip job is not queued on this machine yet, so this page is a preview. See the cutover steps in <code class="font-mono text-sm">docs/drip-rules.md</code>.</span>
</div>
<?php elseif ($oldJobs > 0): ?>
<div class="alert alert-warning mb-6">
    <?= icon('triangle-alert', 'size-5') ?>
    <span><?= $oldJobs ?> old per-country drip job<?= $oldJobs === 1 ? ' is' : 's are' ?> still queued alongside the global one. Cancel them or pages will publish twice as fast.</span>
</div>
<?php endif; ?>

<?php // ---------- Summary ---------- ?>
<section class="mb-10">
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Ready to publish</p>
            <p class="font-display text-3xl font-semibold"><?= $totalReady ?></p>
            <p class="text-sm opacity-80"><?= count($blocked) ?> more blocked</p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Pages a day</p>
            <p class="font-display text-3xl font-semibold"><?= $perDay ?></p>
            <p class="text-sm opacity-80"><?= $perDay > 0 ? 'one about every ' . e(dripDuration($plan['slot'])) : 'paused' ?></p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Next release</p>
            <p class="font-display text-3xl font-semibold"><?= $nextRelease && $perDay > 0 ? e(date('j M, H:i', $nextRelease)) : '-' ?></p>
            <p class="text-sm opacity-80"><?= $job && $job['result_note'] ? e($job['result_note']) : 'times are server time' ?></p>
        </div>
        <div class="card card-border border-base-content/20 bg-base-100 p-5">
            <p class="text-sm opacity-70">Queue empty on</p>
            <p class="font-display text-3xl font-semibold"><?= $lastAt && $perDay > 0 ? e(date('j M Y', $lastAt)) : '-' ?></p>
            <p class="text-sm opacity-80"><?= $daysToClear !== null ? $daysToClear . ' day' . ($daysToClear === 1 ? '' : 's') : '' ?></p>
        </div>
    </div>
</section>

<?php // ---------- Pace ---------- ?>
<section class="mb-10">
    <h2 class="font-display text-2xl font-semibold mb-2">Pages a day</h2>
    <form method="post" class="flex flex-wrap items-end gap-3">
        <?= adminCsrfField() ?>
        <input type="hidden" name="action" value="set_rate">
        <label class="block">
            <span class="block text-sm mb-1">Number of pages (0 to <?= DRIP_MAX_PER_DAY ?>; 0 pauses the drip)</span>
            <input type="number" name="per_day" min="0" max="<?= DRIP_MAX_PER_DAY ?>" step="1" value="<?= $perDay ?>" class="input w-32" required>
        </label>
        <button type="submit" class="btn btn-sm btn-primary"><?= icon('save', 'size-4') ?>Save</button>
    </form>
    <p class="text-sm opacity-80 mt-2 max-w-2xl">Every day, weekends included, spread evenly (a page every 24 hours divided by this number). It takes effect at the next slot.</p>
</section>

<?php // ---------- Countries ---------- ?>
<section class="mb-10">
    <h2 class="font-display text-2xl font-semibold mb-3">By country</h2>
    <div class="space-y-3 max-w-3xl">
        <?php
        // Glossary terms and articles per country (14 Dec 2026), from the same function as the dashboard's "Content by
        // country" table, so this list shows all three kinds of content and not only fact pages.
        $contentByCode = [];
        foreach (getContentCountsByCountry() as $cc) { $contentByCode[$cc['code']] = $cc; }
        foreach ($plan['countries'] as $co):
            $all = $co['published'] + $co['drafts'];
            if ($all === 0) { continue; }
            $more = $contentByCode[$co['code']] ?? null; ?>
        <div>
            <div class="flex flex-col sm:flex-row sm:justify-between gap-x-4 text-sm mb-1">
                <span><?= $badge($co['code']) ?> <?= e($co['name']) ?><?= $co['live'] ? '' : ' (not live)' ?></span>
                <span class="opacity-80"><?= $co['published'] ?> published, <?= $co['ready'] ?> ready, <?= $co['drafts'] - $co['ready'] ?> blocked</span>
            </div>
            <progress class="progress progress-primary w-full" value="<?= $co['published'] ?>" max="<?= $all ?>" aria-label="<?= e($co['name']) ?> published"></progress>
            <?php if ($more): ?>
            <p class="text-xs opacity-70 mt-1">
                Terms <?= (int) $more['terms_published'] ?> / <?= (int) $more['terms_total'] ?>
                &middot; term pages <?= (int) $more['terms_pages'] ?> / <?= (int) $more['terms_total'] ?>
                &middot; articles <?= (int) $more['articles_released'] ?> / <?= (int) $more['articles_total'] ?>
            </p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<?php // ---------- Timeline ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Timeline (all <?= $totalReady ?> ready drafts)</h2>
    <?php if (!$items): ?>
    <p class="opacity-80 text-sm">No draft page is ready to publish.</p>
    <?php else: ?>
    <p class="opacity-80 text-sm max-w-2xl mb-4">
        Planned times, from the current pace. They move if you change the number, pin a page or a page becomes ready.
        Open "Priority" on a row to pin it or give it a needed-by date.
    </p>
    <div class="space-y-4">
        <?php foreach ($days as $date => $dayItems): $ts = strtotime($date); ?>
        <div class="rounded-box border border-base-300 bg-base-100">
            <div class="px-4 py-2 border-b border-base-300 flex justify-between items-center">
                <h3 class="font-semibold"><?= e(date('D j M Y', $ts)) ?></h3>
                <span class="text-sm opacity-70"><?= count($dayItems) ?> page<?= count($dayItems) === 1 ? '' : 's' ?></span>
            </div>
            <ul class="divide-y divide-base-300">
                <?php foreach ($dayItems as $it): [$tLabel, $tClass] = $tierLabel[$it['tier']]; ?>
                <li class="px-4 py-3">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="font-mono text-sm w-12"><?= e(date('H:i', $it['at'])) ?></span>
                        <?= $badge($it['country_code']) ?>
                        <a href="/admin/subject.php?id=<?= (int) $it['id'] ?>" class="font-semibold link link-hover"><?= e($it['name']) ?></a>
                        <span class="badge badge-sm <?= $tClass ?>"><?= e($tLabel) ?></span>
                        <?php if (in_array($it['tier'], ['scored', 'unlock'], true)): ?>
                        <span class="font-mono text-xs opacity-70" title="Out of 1.00, plus up to 0.15 closeness (a page that brings a waiting article nearer to release)">score <?= number_format($it['score'], 2) ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="text-sm opacity-80 mt-1 sm:ml-15"><?= e($it['why']) ?></p>
                    <?php if (in_array($it['tier'], ['scored', 'unlock'], true)): $p = $it['parts']; ?>
                    <p class="font-mono text-xs opacity-60 mt-1 sm:ml-15">
                        demand <?= number_format($p['demand'], 2) ?> &middot; country <?= number_format($p['country'], 2) ?>
                        &middot; order <?= number_format($p['order'], 2) ?> &middot; fresh <?= number_format($p['fresh'], 2) ?>
                        &middot; closeness +<?= number_format($p['close'], 2) ?>
                    </p>
                    <?php endif; ?>
                    <details class="mt-1 sm:ml-15">
                        <summary class="cursor-pointer text-sm link">Priority</summary>
                        <?= $priorityForm($it) ?>
                    </details>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>

<?php // ---------- Blocked ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Blocked drafts (<?= count($blocked) ?>)</h2>
    <?php if (!$blocked): ?>
    <p class="opacity-80 text-sm">None. Every draft is ready.</p>
    <?php else: ?>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead><tr class="text-left font-mono text-xs uppercase tracking-wide"><th>Page</th><th>Country</th><th>Why it cannot publish</th></tr></thead>
            <tbody>
                <?php foreach ($blocked as $b): ?>
                <tr class="align-top">
                    <td><a href="/admin/subject.php?id=<?= (int) $b['id'] ?>" class="link link-hover font-semibold"><?= e($b['name']) ?></a></td>
                    <td><?= $badge($b['country_code']) ?></td>
                    <td class="text-sm"><?= e(implode('; ', $b['reasons'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php // ---------- Recent ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Pages published in the last 14 days</h2>
    <?php if (!$recent): ?>
    <p class="opacity-80 text-sm">Nothing.</p>
    <?php else: ?>
    <ul class="text-sm space-y-1">
        <?php foreach ($recent as $r): ?>
        <li><span class="font-mono"><?= e(date('j M H:i', strtotime($r['published_at']))) ?></span> <?= $badge($r['country_code']) ?>
            <a href="/admin/subject.php?id=<?= (int) $r['id'] ?>" class="link link-hover"><?= e($r['name']) ?></a></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<?php // ---------- Glossary term pages ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Glossary term pages timeline (all <?= count($glossaryQueue) ?> waiting)</h2>
    <p class="text-sm opacity-80 mb-4 max-w-2xl">
        A glossary term shows on the A-Z page as soon as it is imported. Its own page, sitemap entry and auto-link wait here and are
        released slowly, in the order below (scored like the pages: fact pages that use the term, country share, related terms). Only terms that meet the quality bar are queued.
        <?= $glossaryNotReady > 0 ? $glossaryNotReady . ' published term' . ($glossaryNotReady === 1 ? '' : 's') . ' not queued: no body, or fewer than two related pages or terms.' : '' ?>
    </p>
    <?php if (!$glossaryJob): ?>
    <div class="alert alert-info mb-4"><?= icon('info', 'size-5') ?><span>The glossary drip job is not queued on this machine yet, so nothing is released. Start it with <code class="font-mono text-sm">php scripts/run-jobs.php --enqueue=drip_glossary --payload='{}' --unique=drip_glossary</code>.</span></div>
    <?php elseif (!empty($glossaryJob['result_note'])): ?>
    <p class="text-sm opacity-80 mb-4">Last decision: <?= e($glossaryJob['result_note']) ?></p>
    <?php endif; ?>
    <form method="post" class="flex flex-wrap items-end gap-3 mb-4">
        <?= adminCsrfField() ?>
        <input type="hidden" name="action" value="set_glossary_rate">
        <label class="block">
            <span class="block text-sm mb-1">Term pages a day (0 to <?= GLOSSARY_MAX_PER_DAY ?>; 0 pauses)</span>
            <input type="number" name="per_day" min="0" max="<?= GLOSSARY_MAX_PER_DAY ?>" step="1" value="<?= $glossaryPerDay ?>" class="input w-32" required>
        </label>
        <button type="submit" class="btn btn-sm btn-primary"><?= icon('save', 'size-4') ?>Save</button>
    </form>
    <?php if (!$glossaryQueue): ?>
    <p class="opacity-80 text-sm">No term page is waiting.</p>
    <?php else: ?>
    <p class="opacity-80 text-sm max-w-2xl mb-4">
        <?= count($glossaryQueue) ?> waiting<?= $glossaryPerDay > 0 ? ', about ' . (int) ceil(count($glossaryQueue) / $glossaryPerDay) . ' day(s) at ' . $glossaryPerDay . ' a day' : '' ?>.
        Planned times, from the current pace. They move if you change the number or a term becomes ready. Terms have no pins or needed-by dates.
    </p>
    <?php if ($glossaryDays): ?>
    <div class="space-y-4 mb-6">
        <?php foreach ($glossaryDays as $date => $dayItems): $ts = strtotime($date); ?>
        <div class="rounded-box border border-base-300 bg-base-100">
            <div class="px-4 py-2 border-b border-base-300 flex justify-between items-center">
                <h3 class="font-semibold"><?= e(date('D j M Y', $ts)) ?></h3>
                <span class="text-sm opacity-70"><?= count($dayItems) ?> page<?= count($dayItems) === 1 ? '' : 's' ?></span>
            </div>
            <ul class="divide-y divide-base-300">
                <?php foreach ($dayItems as $it): $p = $it['parts']; ?>
                <li class="px-4 py-3">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="font-mono text-sm w-12"><?= e(date('H:i', $it['at'])) ?></span>
                        <?= $badge($it['code']) ?>
                        <span class="font-semibold"><?= e($it['term']) ?></span>
                        <span class="badge badge-sm badge-ghost">Scored</span>
                        <span class="font-mono text-xs opacity-70" title="Score out of 1.00">score <?= number_format($it['score'], 2) ?></span>
                    </div>
                    <p class="text-sm opacity-80 mt-1 sm:ml-15"><?= e($it['why']) ?></p>
                    <p class="font-mono text-xs opacity-60 mt-1 sm:ml-15">
                        demand <?= number_format($p['demand'], 2) ?> &middot; country <?= number_format($p['country'], 2) ?>
                        &middot; links <?= number_format($p['links'], 2) ?>
                        &middot; <?= (int) $it['page_count'] ?> fact page<?= (int) $it['page_count'] === 1 ? '' : 's' ?>, <?= (int) $it['related_count'] ?> related term<?= (int) $it['related_count'] === 1 ? '' : 's' ?>
                    </p>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
    <?php if ($glossaryRecent): ?>
    <h3 class="font-semibold mb-1">Released in the last 14 days</h3>
    <ul class="text-sm space-y-1">
        <?php foreach ($glossaryRecent as $r): ?>
        <li><span class="font-mono"><?= e(date('j M H:i', strtotime($r['page_released_at']))) ?></span> <?= $badge($r['code']) ?> <?= e($r['term']) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<?php // ---------- Articles (guides) ---------- ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Articles (guides) waiting (<?= count($articleQueue) ?>)</h2>
    <p class="text-sm opacity-80 mb-4 max-w-2xl">
        An article has no page until it is released here, which also adds its sitemap entry and its "Further reading" links on the
        fact pages it supports. Only a ready article is queued: published, reviewed by a person, with its text, meta fields, a source and
        at least <?= ARTICLE_MIN_PAGES ?> published fact pages. Scored like terms and fact pages (demand, country share, traffic), so countries are mixed.
        <?= $articleNotReady > 0 ? $articleNotReady . ' published article' . ($articleNotReady === 1 ? '' : 's') . ' not queued: not reviewed yet, or missing something above.' : '' ?>
    </p>
    <?php if (!$articlesJob): ?>
    <div class="alert alert-info mb-4"><?= icon('info', 'size-5') ?><span>The articles drip job is not queued on this machine yet, so nothing is released. Start it with <code class="font-mono text-sm">php scripts/run-jobs.php --enqueue=drip_articles --payload='{}' --unique=drip_articles</code>.</span></div>
    <?php elseif (!empty($articlesJob['result_note'])): ?>
    <p class="text-sm opacity-80 mb-4">Last decision: <?= e($articlesJob['result_note']) ?></p>
    <?php endif; ?>
    <form method="post" class="flex flex-wrap items-end gap-3 mb-4">
        <?= adminCsrfField() ?>
        <input type="hidden" name="action" value="set_articles_rate">
        <label class="block">
            <span class="block text-sm mb-1">Articles a day (0 to <?= ARTICLES_MAX_PER_DAY ?>; 0 pauses)</span>
            <input type="number" name="per_day" min="0" max="<?= ARTICLES_MAX_PER_DAY ?>" step="1" value="<?= $articlesPerDay ?>" class="input w-32" required>
        </label>
        <button type="submit" class="btn btn-sm btn-primary"><?= icon('save', 'size-4') ?>Save</button>
    </form>
    <?php if (!$articleQueue): ?>
    <p class="opacity-80 text-sm">No article is ready and waiting.</p>
    <?php else: ?>
    <ul class="rounded-box border border-base-300 bg-base-100 divide-y divide-base-300 mb-6 max-w-3xl">
        <?php foreach ($articleQueue as $i => $q): ?>
        <li class="px-4 py-3 flex flex-wrap items-center gap-x-3 gap-y-1">
            <span class="font-mono text-sm"><?= $articleSlot > 0 ? e(date('D j M H:i', $articleAt + $i * $articleSlot)) : 'paused' ?></span>
            <?= $badge($q['code']) ?>
            <span class="font-semibold"><?= e($q['title']) ?></span>
            <span class="text-xs opacity-70"><?= (int) $q['page_count'] ?> fact page<?= (int) $q['page_count'] === 1 ? '' : 's' ?></span>
            <span class="font-mono text-xs opacity-70" title="Out of 1.00: demand 0.45, country 0.35, traffic 0.20">score <?= number_format($q['score'], 2) ?></span>
            <?php // Admin-only preview of the unreleased article (noindex, with a banner): public/admin/preview-guide.php. ?>
            <a href="/admin/preview-guide.php?id=<?= (int) $q['id'] ?>" target="_blank" rel="noopener" class="link link-primary text-sm ml-auto">Preview</a>
            <p class="font-mono text-xs opacity-60 w-full">
                demand <?= number_format($q['parts']['demand'], 2) ?> &middot; country <?= number_format($q['parts']['country'], 2) ?>
                &middot; traffic <?= number_format($q['parts']['traffic'], 2) ?> (<?= (int) $q['impressions'] ?> impressions)
            </p>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if ($articleHeld): ?>
    <h3 class="font-semibold mb-1">Not queued (<?= count($articleHeld) ?>)</h3>
    <ul class="rounded-box border border-base-300 bg-base-100 divide-y divide-base-300 mb-6 max-w-3xl">
        <?php foreach ($articleHeld as $h): ?>
        <li class="px-4 py-3 flex flex-wrap items-center gap-x-3 gap-y-1">
            <?= $badge($h['code']) ?>
            <span class="font-semibold"><?= e($h['title']) ?></span>
            <span class="text-xs opacity-70"><?= $h['reviewed_at'] ? 'reviewed, but missing text, meta fields, a source or enough fact pages' : 'not reviewed yet' ?></span>
            <a href="/admin/preview-guide.php?id=<?= (int) $h['id'] ?>" target="_blank" rel="noopener" class="link link-primary text-sm ml-auto">Preview</a>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if ($articleRecent): ?>
    <h3 class="font-semibold mb-1">Released in the last 14 days</h3>
    <ul class="text-sm space-y-1">
        <?php foreach ($articleRecent as $r): ?>
        <li><span class="font-mono"><?= e(date('j M H:i', strtotime($r['released_at']))) ?></span> <?= $badge($r['code']) ?> <?= e($r['title']) ?> <a href="/admin/preview-guide.php?id=<?= (int) $r['id'] ?>" target="_blank" rel="noopener" class="link link-primary">Preview</a></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
