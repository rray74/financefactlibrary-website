<?php
/**
 * Recent changes for one country, at /uk/changes/ (routed by public/.htaccess).
 *
 * A dated list of every recorded change to a figure on the country's published pages: which page, which figure,
 * from what to what, and the date it took effect. It is built from the same history table as each page's own
 * "What's changed" section (getRecentChangesForCountry() in includes/functions.php), so it is always in step with
 * the pages and needs no writing. An Atom feed of the same list is at /uk/changes/feed.xml (changes-feed.php).
 */
require_once __DIR__ . '/../includes/functions.php';
// SITE_NAME is used before header.php loads it, so load it here (require_once is safe to repeat).
require_once __DIR__ . '/../includes/site-info.php';

$country = resolveCountryFromRequest();
if (!$country) {
    showErrorPage(404, 'Page not found.');
}

$canonicalPath = changesUrl($country['url_prefix']);
redirectToCanonical($canonicalPath);

$adjective = countryAdjective($country);
$changes = getRecentChangesForCountry((int) $country['id']);

$pageTitle = $adjective . ' figure changes';
$metaDescription = 'A dated record of changes to ' . $adjective
    . ' figures on this site: what changed, from what to what, and the date it took effect.';

// With nothing to list yet (a country that has just launched) the page stays out of search results, and out of the
// sitemap by the same rule, until the first change is recorded.
$noindex = empty($changes);

// Lets feed readers and browsers find the feed from this page.
$feedUrl = changesFeedUrl($country['url_prefix']);
$feedTitle = SITE_NAME . ': ' . $adjective . ' figure changes';

include __DIR__ . '/../includes/header.php';

// Structured data (see jsonLdTag() in includes/functions.php): a collection page, dated by the latest change.
$collection = [
    '@type' => 'CollectionPage', 'url' => absoluteUrl($canonicalPath), 'name' => $pageTitle,
    'description' => $metaDescription, 'inLanguage' => $country['locale'] ?? 'en',
    'isPartOf' => ['@id' => absoluteUrl('/#website')],
];
if ($changes) {
    $collection['dateModified'] = max(array_column($changes, 'recorded_on'));
}
echo jsonLdTag([$collection, schemaWebSite(), schemaOrganization()]);
?>

<header class="mb-10">
    <h1 class="font-display text-4xl font-semibold mb-3">Recent changes to <?= e($adjective) ?> figures</h1>
    <p class="text-lg opacity-80 max-w-xl">
        Every time a figure on this site changes, the change is recorded here with the date it took effect and the page
        it belongs to. A figure that was checked and found unchanged is not listed.
    </p>
    <p class="mt-3">
        <a href="<?= e($feedUrl) ?>" class="link inline-flex items-center gap-1 min-h-11 print:hidden">
            <?= icon('rss', 'size-4') ?>Subscribe with an Atom feed
        </a>
    </p>
</header>

<?php if (empty($changes)): ?>
<p class="opacity-70">No changes have been recorded yet.</p>
<?php else: ?>
<?php
// Grouped by month, then by page and day, newest first, so a page with several changes is named once. The query is
// already in date order, and PHP arrays keep the order things were added in.
$months = [];
foreach ($changes as $change) {
    $day = date('Y-m-d', strtotime($change['changed_on']));
    $months[substr($day, 0, 7)][$day . '|' . $change['subject_slug']][] = $change;
}
?>
<?php foreach ($months as $entries): ?>
<section class="mb-10">
    <h2 class="font-display text-2xl font-semibold mb-3"><?= e(date('F Y', strtotime(reset($entries)[0]['changed_on']))) ?></h2>
    <ul class="max-w-2xl">
        <?php foreach ($entries as $rows): ?>
        <?php $first = $rows[0]; ?>
        <li class="py-3 border-b border-base-300">
            <time class="text-xs opacity-70 block" datetime="<?= e(date('Y-m-d', strtotime($first['changed_on']))) ?>"><?= date('j F Y', strtotime($first['changed_on'])) ?></time>
            <h3><a href="<?= e(subjectUrl($first['country_prefix'], $first['category_slug'], $first['subcategory_slug'], $first['subject_slug'])) ?>" class="link inline-flex items-center min-h-11 font-semibold"><?= e($first['subject_name']) ?></a></h3>
            <ul class="text-sm">
                <?php foreach ($rows as $change): ?>
                <?php // The id is what the Atom feed links to. The old and new values sit at the right where there is room. ?>
                <li id="change-<?= (int) $change['history_id'] ?>" class="flex flex-wrap justify-between gap-x-6 py-1">
                    <span><?= e($change['label']) ?></span>
                    <span class="whitespace-nowrap">
                        <?= e(changeVerb($change)) ?> from
                        <span class="font-semibold tabular-nums"><?= e(formatHistoryValue($change, 'old')) ?></span>
                        to
                        <span class="font-semibold tabular-nums"><?= e(formatHistoryValue($change, 'new')) ?></span>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endforeach; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
