<?php
/**
 * One glossary term's own page, at /uk/glossary/personal-allowance/ (routed by public/.htaccess).
 *
 * Only a term that meets the quality bar has a page (includes/glossary.php, glossaryTermHasPage()): a body of text,
 * an official source and at least two related pages or terms. Anything else is a 404 here (the term is still an
 * entry on the A-Z page), so a thin page never exists for search engines to find.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/site-info.php';

$country = resolveCountryFromRequest();
if (!$country) {
    showErrorPage(404, 'Page not found.');
}

$term = getGlossaryTermBySlug((int) $country['id'], (string) ($_GET['term'] ?? ''));
if (!$term || !$term['has_page']) {
    showErrorPage(404, 'Page not found.');
}

$canonicalPath = glossaryTermUrl($country['url_prefix'], $term['slug']);
redirectToCanonical($canonicalPath);

$adjective = countryAdjective($country);
$pages = getGlossaryTermPages((int) $term['id']);
$relatedTerms = getGlossaryRelatedTerms($term);

// "Personal Allowance: UK finance glossary" is the title. A long term drops "finance" first, so the title still names
// the country; only a very long one drops the country too, to stay under the limit.
$pageTitle = $term['term'] . ': ' . $adjective . ' finance glossary';
if (mb_strlen($pageTitle) > 60) {
    $pageTitle = $term['term'] . ': ' . $adjective . ' glossary';
}
if (mb_strlen($pageTitle) > 60) {
    $pageTitle = $term['term'] . ': glossary';
}
$metaDescription = $term['short_definition'];

// The body uses the same small format as a page explanation. Auto-linking is on, except for this term itself, so the
// text can link to other terms (first mention each) without linking to its own page.
glossaryAutoLinkStart($country, (int) $term['id']);
$bodyHtml = renderExplanation($term['body']);
glossaryAutoLinkStop();

include __DIR__ . '/../includes/header.php';

// Structured data (see jsonLdTag() in includes/functions.php): the page, the defined term, and the trail.
$modified = date('Y-m-d', strtotime($term['updated_at']));
$webPage = [
    '@type' => 'WebPage', '@id' => absoluteUrl($canonicalPath) . '#webpage', 'url' => absoluteUrl($canonicalPath),
    'name' => $pageTitle, 'description' => $metaDescription, 'inLanguage' => $country['locale'] ?? 'en',
    'isPartOf' => ['@id' => absoluteUrl('/#website')], 'publisher' => ['@id' => absoluteUrl('/#organization')],
    'breadcrumb' => ['@id' => absoluteUrl($canonicalPath) . '#breadcrumb'], 'dateModified' => $modified,
    'mainEntity' => ['@id' => absoluteUrl($canonicalPath) . '#term'],
];
if (!empty($term['reviewed_at'])) {
    $webPage['lastReviewed'] = date('Y-m-d', strtotime($term['reviewed_at']));
}
$definedTerm = [
    '@type' => 'DefinedTerm', '@id' => absoluteUrl($canonicalPath) . '#term', 'name' => $term['term'],
    'description' => $term['short_definition'], 'url' => absoluteUrl($canonicalPath),
    'inDefinedTermSet' => ['@id' => absoluteUrl(glossaryUrl($country['url_prefix'])) . '#termset'],
];
$breadcrumbs = schemaBreadcrumbs([
    [$adjective . ' finance glossary', glossaryUrl($country['url_prefix'])],
    [$term['term'], $canonicalPath],
]);
$breadcrumbs['@id'] = absoluteUrl($canonicalPath) . '#breadcrumb';
// The A-Z page's term set is described in full there; repeated here in short so the reference above resolves.
$termSet = [
    '@type' => 'DefinedTermSet', '@id' => absoluteUrl(glossaryUrl($country['url_prefix'])) . '#termset',
    'name' => $adjective . ' finance glossary', 'url' => absoluteUrl(glossaryUrl($country['url_prefix'])),
];
echo jsonLdTag([$webPage, $definedTerm, $termSet, $breadcrumbs, schemaWebSite(), schemaOrganization()]);
?>

<nav class="breadcrumbs text-sm mb-2 [&_a]:inline-flex [&_a]:items-center [&_a]:min-h-11" aria-label="Breadcrumb">
    <ul>
        <li><a href="<?= e(glossaryUrl($country['url_prefix'])) ?>"><?= e($adjective) ?> finance glossary</a></li>
    </ul>
</nav>

<header class="mb-10">
    <h1 class="font-display text-4xl font-semibold mb-3"><?= e($term['term']) ?></h1>
    <?php if (!empty($term['aliases'])): ?>
    <p class="text-sm opacity-70 mb-3">Also written: <?= e(str_replace('|', ', ', $term['aliases'])) ?></p>
    <?php endif; ?>
    <p class="text-lg opacity-80 max-w-xl"><?= e($term['short_definition']) ?></p>
</header>

<?php // The longer text: same format and styling as a page's explanation. ?>
<section class="max-w-2xl leading-relaxed [&>:first-child]:mt-0">
    <?= $bodyHtml ?>
</section>

<?php if ($pages): ?>
<section class="mt-14">
    <h2 class="font-display text-2xl font-semibold mb-3">Where <?= e($term['term']) ?> is used</h2>
    <ul class="max-w-2xl divide-y divide-base-300">
        <?php foreach ($pages as $page): ?>
        <li class="py-2">
            <a href="<?= e($page['url']) ?>" class="link min-h-11 inline-flex items-center"><?= e($page['name']) ?></a>
            <span class="block text-xs opacity-70"><?= e($page['trail']) ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if ($relatedTerms): ?>
<section class="mt-14">
    <h2 class="font-display text-2xl font-semibold mb-3">Related terms</h2>
    <ul class="max-w-2xl space-y-3">
        <?php foreach ($relatedTerms as $related): ?>
        <li>
            <a href="<?= e(glossaryLinkTarget($related, $country['url_prefix'])) ?>" class="link font-semibold inline-block py-2.5"><?= e($related['term']) ?></a>
            <span class="block text-sm opacity-80"><?= e($related['short_definition']) ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php // The official source the definition rests on, the same kind of link a figure card shows. ?>
<p class="mt-14 text-sm opacity-80">
    Source:
    <a href="<?= e($term['source_url']) ?>" target="_blank" rel="noopener" class="link">
        <?= e($term['source_publisher'] ?: parse_url($term['source_url'], PHP_URL_HOST)) ?><?= icon('external-link', 'size-3.5 inline ml-1 align-[-0.1em]') ?><span class="sr-only"> (opens in a new tab)</span></a>.
    <?php if (!empty($term['reviewed_at'])): ?>
    Reviewed <?= e(date('j F Y', strtotime($term['reviewed_at']))) ?>.
    <?php endif; ?>
</p>

<?php include __DIR__ . '/../includes/footer.php'; ?>
