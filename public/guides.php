<?php
/**
 * The guides index for one country, at /uk/guides/ (routed by public/.htaccess): every released article, newest first.
 *
 * A country with no released article has no real page here, so the page is noindex and stays out of the sitemap, as
 * with the glossary. Plan: docs/articles-plan.md.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/site-info.php';

$country = resolveCountryFromRequest();
if (!$country) {
    showErrorPage(404, 'Page not found.');
}

$canonicalPath = guidesUrl($country['url_prefix']);
redirectToCanonical($canonicalPath);

$adjective = countryAdjective($country);
$articles = getArticles((int) $country['id']);

$pageTitle = $adjective . ' finance guides';
$metaDescription = 'Plain-English guides and explainers on ' . $adjective
    . ' finance topics, each tied to official sources and to the pages that hold the live figures.';
$noindex = empty($articles);

include __DIR__ . '/../includes/header.php';

$breadcrumbs = schemaBreadcrumbs([[$adjective . ' guides', $canonicalPath]]);
$collection = [
    '@type' => 'CollectionPage', '@id' => absoluteUrl($canonicalPath) . '#webpage', 'url' => absoluteUrl($canonicalPath),
    'name' => $pageTitle, 'description' => $metaDescription, 'inLanguage' => $country['locale'] ?? 'en',
    'isPartOf' => ['@id' => absoluteUrl('/#website')],
];
echo jsonLdTag([$collection, $breadcrumbs, schemaWebSite(), schemaOrganization()]);
?>

<header class="mb-10">
    <h1 class="font-display text-4xl font-semibold mb-3"><?= e($adjective) ?> finance guides</h1>
    <p class="text-lg opacity-80 max-w-xl">
        Guides and explainers that go further than a fact page: how a rule works, what people often get wrong, and where
        the live figures are.
    </p>
</header>

<?php if (empty($articles)): ?>
<p class="opacity-70">No guides have been published yet.</p>
<?php else: ?>
<ul class="max-w-2xl divide-y divide-base-300">
    <?php foreach ($articles as $article): ?>
    <li class="py-4">
        <a href="<?= e(guideUrl($country['url_prefix'], $article['slug'])) ?>" class="link font-display text-xl font-semibold"><?= e($article['title']) ?></a>
        <?php if (!empty($article['summary'])): ?>
        <p class="opacity-80 mt-1"><?= e($article['summary']) ?></p>
        <?php endif; ?>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
