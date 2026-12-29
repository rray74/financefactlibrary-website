<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin-auth.php';
require_once __DIR__ . '/../../includes/admin-queries.php';

// Must be first: sends anyone not logged in to /admin/login.php.
requireAdmin();

/*
 * Glossary terms (/admin/glossary.php), added 2 Dec 2026. Read-only.
 *
 * Every term of one country with its status, whether it has its own page (the quality bar in includes/glossary.php), how
 * many published pages and terms it relates to, and, one click away, the whole definition, body and source. It shows
 * drafts, terms of a country that is not live and terms that have no public page yet, so a batch can be reviewed here
 * before or without any public page. Terms are written through the importer (scripts/import-glossary.php), never here.
 */

$pdo = getDbConnection();

$countries = $pdo->query('SELECT id, code, name, url_prefix, is_active FROM jurisdictions WHERE parent_id IS NULL AND url_prefix IS NOT NULL ORDER BY name')->fetchAll();
$counts = [];
foreach ($pdo->query('SELECT jurisdiction_id, COUNT(*) n FROM glossary_terms GROUP BY jurisdiction_id') as $row) {
    $counts[(int) $row['jurisdiction_id']] = (int) $row['n'];
}

// The chosen country: ?country=AU, else the first country that has terms, else the first country.
$chosen = null;
foreach ($countries as $c) {
    if (strcasecmp($c['code'], (string) ($_GET['country'] ?? '')) === 0) { $chosen = $c; break; }
}
if (!$chosen) {
    foreach ($countries as $c) { if (!empty($counts[(int) $c['id']])) { $chosen = $c; break; } }
    $chosen = $chosen ?? ($countries[0] ?? null);
}

$terms = $chosen ? getGlossaryTerms((int) $chosen['id'], false) : [];

// Related pages (any status) and related terms (any status) per term, for the detail view. Two small queries for the country.
$pagesByTerm = [];
$relatedByTerm = [];
if ($terms) {
    $ids = implode(',', array_map(fn($t) => (int) $t['id'], $terms));
    foreach ($pdo->query(
        "SELECT ts.term_id, s.name, s.status FROM glossary_term_subjects ts JOIN subjects s ON s.id = ts.subject_id
         WHERE ts.term_id IN ($ids) ORDER BY s.name"
    ) as $row) {
        $pagesByTerm[(int) $row['term_id']][] = $row;
    }
    $termNames = array_column($terms, 'term', 'id');
    foreach ($pdo->query("SELECT term_id, related_term_id FROM glossary_term_related WHERE term_id IN ($ids) OR related_term_id IN ($ids)") as $row) {
        $a = (int) $row['term_id']; $b = (int) $row['related_term_id'];
        if (isset($termNames[$a])) { $relatedByTerm[$a][$b] = $termNames[$b] ?? '(other country)'; }
        if (isset($termNames[$b])) { $relatedByTerm[$b][$a] = $termNames[$a] ?? '(other country)'; }
    }
}

$total = count($terms);
$published = count(array_filter($terms, fn($t) => $t['status'] === 'published'));
$withPage = count(array_filter($terms, fn($t) => $t['has_page']));
// A term that meets the quality bar but whose page the glossary drip has not released yet (migration 049): an A-Z entry
// only for now. $waitingPage($t) is true for those.
$waitingPage = fn($t) => !$t['has_page'] && $t['status'] === 'published' && trim((string) $t['body']) !== ''
    && trim((string) $t['source_url']) !== '' && ((int) $t['page_count'] + (int) $t['related_count']) >= GLOSSARY_PAGE_MIN_LINKS
    && empty($t['page_released_at']);
$waiting = count(array_filter($terms, $waitingPage));
$reviewed = count(array_filter($terms, fn($t) => !empty($t['reviewed_at'])));

$pageTitle = 'Glossary';
$noindex = true; // admin page, keep it out of search results
$adminSection = '';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/admin-nav.php';
?>

<section class="mb-8">
    <h1 class="font-display text-3xl font-semibold mb-2">Glossary</h1>
    <p class="opacity-80 max-w-xl">
        Every term for a country, with its full text. A term gets its own public page only when it has a body, a source and at least
        two published related pages or terms; the rest show on the A-Z page. Terms are added with
        <span class="font-mono">scripts/import-glossary.php</span>.
    </p>
</section>

<?php // Country picker: plain links, one per country, with its flag and how many terms it has. ?>
<nav class="flex flex-wrap gap-2 mb-8" aria-label="Country">
    <?php foreach ($countries as $c): ?>
    <a href="/admin/glossary.php?country=<?= e($c['code']) ?>"
        class="btn btn-sm <?= $chosen && $chosen['id'] === $c['id'] ? 'btn-primary' : 'btn-outline' ?>"
        <?= $chosen && $chosen['id'] === $c['id'] ? 'aria-current="true"' : '' ?>>
        <?= flag($c['code'], 'size-4') ?><?= e($c['name']) ?> <span class="font-mono text-xs"><?= (int) ($counts[(int) $c['id']] ?? 0) ?></span>
    </a>
    <?php endforeach; ?>
</nav>

<?php if (!$chosen || $total === 0): ?>
<p class="card card-border border-base-content/20 bg-base-100 p-6 opacity-70">No glossary terms for this country yet.</p>
<?php else: ?>

<?php if (!$chosen['is_active']): ?>
<div role="alert" class="alert alert-warning items-start mb-6 text-sm">
    <?= icon('triangle-alert', 'size-5') ?>
    <span><?= e($chosen['name']) ?> is not live, so none of its glossary shows publicly yet.</span>
</div>
<?php endif; ?>

<?php // Four small totals, as on the Checks and Drip pages. ?>
<div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mb-8">
    <?php foreach ([['Terms', $total], ['Published', $published], ['Own page', $withPage], ['Page waiting', $waiting], ['Reviewed', $reviewed]] as [$label, $n]): ?>
    <div class="card card-border border-base-content/20 bg-base-100 p-4">
        <p class="text-sm opacity-70"><?= e($label) ?></p>
        <p class="font-display text-3xl font-semibold"><?= (int) $n ?></p>
    </div>
    <?php endforeach; ?>
</div>

<div class="max-w-3xl space-y-2">
    <?php foreach ($terms as $term): ?>
    <?php
    $pages = $pagesByTerm[(int) $term['id']] ?? [];
    $related = $relatedByTerm[(int) $term['id']] ?? [];
    ?>
    <?php // One collapsible row per term: the summary is the scan line, the content is everything the importer stored. ?>
    <details class="collapse collapse-arrow border border-base-300 bg-base-100">
        <summary class="collapse-title min-h-0 py-3 pe-10">
            <span class="font-semibold"><?= e($term['term']) ?></span>
            <span class="block sm:inline sm:ml-2 mt-1 sm:mt-0">
                <span class="badge badge-sm <?= $term['status'] === 'published' ? 'badge-outline' : 'badge-error' ?>"><?= e($term['status']) ?></span>
                <?php if ($term['has_page']): ?>
                <span class="badge badge-sm badge-success">own page</span>
                <?php elseif ($waitingPage($term)): ?>
                <span class="badge badge-sm badge-info">page waiting for the drip</span>
                <?php else: ?>
                <span class="badge badge-sm badge-ghost">A-Z entry only</span>
                <?php endif; ?>
                <span class="badge badge-sm badge-ghost font-mono"><?= (int) $term['page_count'] ?> pages, <?= (int) $term['related_count'] ?> terms</span>
                <?php if (empty($term['reviewed_at'])): ?><span class="badge badge-sm badge-warning">not reviewed</span><?php endif; ?>
            </span>
        </summary>
        <div class="collapse-content space-y-4 text-sm">
            <p><?= e($term['short_definition']) ?></p>
            <?php if (!empty($term['aliases'])): ?>
            <p class="opacity-80"><span class="font-semibold">Aliases:</span> <?= e(str_replace('|', ', ', $term['aliases'])) ?>
                <span class="opacity-70">(link mode: <?= e($term['link_mode']) ?>)</span></p>
            <?php else: ?>
            <p class="opacity-80"><span class="font-semibold">Link mode:</span> <?= e($term['link_mode']) ?></p>
            <?php endif; ?>
            <?php if (trim((string) $term['body']) !== ''): ?>
            <div class="rounded-box border border-base-300 p-4 leading-relaxed"><?= renderExplanation($term['body']) ?></div>
            <?php else: ?>
            <p class="opacity-70">No body text.</p>
            <?php endif; ?>
            <p class="opacity-80"><span class="font-semibold">Source:</span>
                <a href="<?= e($term['source_url']) ?>" target="_blank" rel="noopener" class="link break-all"><?= e($term['source_publisher'] ?: $term['source_url']) ?><?= icon('external-link', 'size-3.5 inline ml-1 align-[-0.1em]') ?><span class="sr-only"> (opens in a new tab)</span></a>
                <?php if (!empty($term['reviewed_at'])): ?> &middot; reviewed <?= e(date('j M Y', strtotime($term['reviewed_at']))) ?><?php endif; ?>
            </p>
            <?php if ($pages): ?>
            <p class="opacity-80"><span class="font-semibold">Related pages:</span>
                <?= implode(', ', array_map(fn($p) => e($p['name']) . ($p['status'] === 'published' ? '' : ' (draft)'), $pages)) ?></p>
            <?php endif; ?>
            <?php if ($related): ?>
            <p class="opacity-80"><span class="font-semibold">Related terms:</span> <?= e(implode(', ', $related)) ?></p>
            <?php endif; ?>
            <?php if ($term['has_page']): ?>
            <p><a href="<?= e(glossaryTermUrl($chosen['url_prefix'], $term['slug'])) ?>" class="link">View the public page</a></p>
            <?php endif; ?>
        </div>
    </details>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
