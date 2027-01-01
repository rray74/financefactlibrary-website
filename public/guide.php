<?php
/**
 * One article (guide or explainer), at /uk/guides/<slug>/ (routed by public/.htaccess).
 *
 * Only a published article that the articles drip has released has a page; anything else is a 404, so a draft or an
 * article waiting its turn never reaches search engines. The body uses the same format and {fact:key} / {tax_year}
 * placeholders as a page explanation, so every figure is live and sourced. Plan: docs/articles-plan.md.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/site-info.php';

// PREVIEW MODE, as on fact pages: public/admin/preview-guide.php (admin login required) defines FFL_PREVIEW and loads this file, so a
// reviewer can read an article that is a draft or still waiting for the drip. The public route never defines it, so visitors
// still get a 404 until the article is released. A preview is noindex and carries a banner.
$previewMode = defined('FFL_PREVIEW');
$noindex = $previewMode;

$country = resolveCountryFromRequest();
if (!$country) {
    showErrorPage(404, 'Page not found.');
}

$article = getArticleForCountry((int) $country['id'], (string) ($_GET['slug'] ?? ''), $previewMode);
if (!$article) {
    showErrorPage(404, 'Page not found.');
}

$canonicalPath = guideUrl($country['url_prefix'], $article['slug']);
if (!$previewMode) {
    redirectToCanonical($canonicalPath);
}

$adjective = countryAdjective($country);

// The figures the text uses. They come first so {tax_year} can be worked out from them, as on a fact page.
$factKeys = articleFactKeys($article['body'] . ' ' . $article['meta_title'] . ' ' . $article['meta_description']);
$facts = $factKeys ? getFactsByKeys($factKeys) : [];
$usedKeys = articleFactKeys($article['body']);
$sourceFacts = array_values(array_filter($facts, fn($f) => in_array($f['fact_key'], $usedKeys, true)));
usort($sourceFacts, fn($a, $b) => array_search($a['fact_key'], $usedKeys) <=> array_search($b['fact_key'], $usedKeys));

$fill = fn(?string $text) => fillPlaceholders($text, $country['code'], $facts);
$pageTitle = $fill($article['meta_title']) ?: $article['title'];
$metaDescription = $fill($article['meta_description']) ?: ($article['summary'] ?? '');

// Glossary terms link at their first mention, as on a fact page (includes/glossary.php).
glossaryAutoLinkStart($country);
$bodyHtml = renderExplanation($fill($article['body']));
glossaryAutoLinkStop();

$subjects = getArticleSubjects((int) $article['id']);
$sources = parseArticleSources($article['source_list']);

include __DIR__ . '/../includes/header.php';

// Structured data (see jsonLdTag() in includes/functions.php): the article, with its dates, and the trail.
$published = date('Y-m-d', strtotime($article['released_at'] ?? 'now'));
$modified = date('Y-m-d', strtotime($article['updated_at']));
foreach ($sourceFacts as $f) {
    if (!empty($f['last_updated']) && $f['last_updated'] > $modified) {
        $modified = date('Y-m-d', strtotime($f['last_updated']));
    }
}
$articleNode = [
    '@type' => 'Article', '@id' => absoluteUrl($canonicalPath) . '#article', 'url' => absoluteUrl($canonicalPath),
    'headline' => $article['title'], 'description' => $metaDescription, 'inLanguage' => $country['locale'] ?? 'en',
    'datePublished' => $published, 'dateModified' => $modified,
    'isPartOf' => ['@id' => absoluteUrl('/#website')], 'publisher' => ['@id' => absoluteUrl('/#organization')],
    'author' => ['@id' => absoluteUrl('/#organization')],
    'mainEntityOfPage' => ['@id' => absoluteUrl($canonicalPath) . '#webpage'],
];
$webPage = [
    '@type' => 'WebPage', '@id' => absoluteUrl($canonicalPath) . '#webpage', 'url' => absoluteUrl($canonicalPath),
    'name' => $pageTitle, 'description' => $metaDescription, 'inLanguage' => $country['locale'] ?? 'en',
    'isPartOf' => ['@id' => absoluteUrl('/#website')], 'breadcrumb' => ['@id' => absoluteUrl($canonicalPath) . '#breadcrumb'],
    'dateModified' => $modified,
];
if (!empty($article['reviewed_at'])) {
    $webPage['lastReviewed'] = date('Y-m-d', strtotime($article['reviewed_at']));
}
$breadcrumbs = schemaBreadcrumbs([
    [$adjective . ' guides', guidesUrl($country['url_prefix'])],
    [$article['title'], $canonicalPath],
]);
$breadcrumbs['@id'] = absoluteUrl($canonicalPath) . '#breadcrumb';
echo jsonLdTag([$webPage, $articleNode, $breadcrumbs, schemaWebSite(), schemaOrganization()]);
?>

<?php if ($previewMode): ?>
<?php // Preview banner: a daisyUI warning alert, since this view is not public (same as the fact page preview). ?>
<div role="alert" class="alert alert-warning items-start mb-6 text-sm">
    <?= icon('triangle-alert', 'size-5') ?>
    <span>
        <strong>Preview, not public.</strong>
        Status: <?= e($article['status']) ?>. <?= $article['released_at'] ? 'Released ' . e(date('j M Y', strtotime($article['released_at']))) . '.' : 'Not released yet: the articles drip releases it once it is published and reviewed.' ?>
        <?= empty($article['reviewed_at']) ? 'Not reviewed yet.' : 'Reviewed ' . e(date('j M Y', strtotime($article['reviewed_at']))) . '.' ?>
    </span>
</div>
<?php endif; ?>

<nav class="breadcrumbs text-sm mb-2 [&_a]:inline-flex [&_a]:items-center [&_a]:min-h-11" aria-label="Breadcrumb">
    <ul>
        <li><a href="<?= e(guidesUrl($country['url_prefix'])) ?>"><?= e($adjective) ?> guides</a></li>
    </ul>
</nav>

<header class="mb-10">
    <h1 class="font-display text-4xl font-semibold mb-3 leading-tight"><?= e($article['title']) ?></h1>
    <?php if (!empty($article['summary'])): ?>
    <p class="text-lg opacity-80 max-w-xl"><?= e($fill($article['summary'])) ?></p>
    <?php endif; ?>
</header>

<?php // The text: same format and styling as a page's explanation (renderExplanation() sets the classes). ?>
<article class="max-w-2xl leading-relaxed [&>:first-child]:mt-0">
    <?= $bodyHtml ?>
</article>

<?php if ($subjects): ?>
<section class="mt-14">
    <h2 class="font-display text-2xl font-semibold mb-3">Related pages</h2>
    <ul class="max-w-2xl divide-y divide-base-300">
        <?php foreach ($subjects as $subject): ?>
        <li class="py-2">
            <a href="<?= e($subject['url']) ?>" class="link min-h-11 inline-flex items-center"><?= e($subject['name']) ?></a>
            <span class="block text-xs opacity-70"><?= e($subject['trail']) ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if ($sourceFacts): ?>
<?php // The live figures the text uses, each with its source and when it was last checked (the same cards as on a fact page). ?>
<aside class="mt-14" aria-labelledby="figures-used">
    <h2 id="figures-used" class="font-mono text-xs uppercase tracking-wide opacity-70 mb-4">Figures used in this guide</h2>
    <div class="grid sm:grid-cols-2 gap-4">
        <?php foreach ($sourceFacts as $fact): ?>
        <div class="card card-border border-base-content/20 bg-base-100">
            <div class="card-body p-4 gap-1">
                <p class="grow-0 text-sm opacity-80">
                    <?= e($fact['label']) ?>
                    <?php // A guide can compare regions, so a regional figure is labelled, as on fact pages. ?>
                    <?php if (isRegionalFact($fact)): ?>
                    <span class="badge badge-outline badge-sm ml-1"><?= e($fact['jurisdiction_name']) ?></span>
                    <?php endif; ?>
                </p>
                <p class="grow-0 font-display text-2xl font-semibold tabular-nums break-words"><?= e(formatFactValue($fact)) ?></p>
                <?php // mt-auto and grow-0: the source line sits at the foot of the card, as on fact pages. ?>
                <p class="grow-0 mt-auto pt-2 text-xs opacity-70">
                    <?= e($fact['source_name'] ?? '') ?> &middot;
                    <span class="whitespace-nowrap">checked <?= e(date('j M Y', strtotime($fact['last_verified_at'] ?? $fact['last_updated']))) ?></span>
                </p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</aside>
<?php endif; ?>

<?php if ($sources): ?>
<section class="mt-14 max-w-2xl">
    <h2 class="font-display text-2xl font-semibold mb-3">Sources</h2>
    <ul class="list-disc pl-6 space-y-1 text-sm">
        <?php foreach ($sources as [$name, $url]): ?>
        <li>
            <a href="<?= e($url) ?>" target="_blank" rel="noopener" class="link"><?= e($name) ?><?= icon('external-link', 'size-3.5 inline ml-1 align-[-0.1em]') ?><span class="sr-only"> (opens in a new tab)</span></a>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if (!empty($article['reviewed_at'])): ?>
<p class="mt-8 text-sm opacity-80">Reviewed <?= e(date('j F Y', strtotime($article['reviewed_at']))) ?>.</p>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
