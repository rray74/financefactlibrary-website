<?php
require_once __DIR__ . '/../includes/functions.php';

$country = resolveCountryFromRequest();
$categorySlug = $_GET['category'] ?? '';
$subcategorySlug = $_GET['slug'] ?? '';
$subcategory = ($country && $categorySlug && $subcategorySlug)
    ? getSubcategoryBySlug((int) $country['id'], $categorySlug, $subcategorySlug)
    : null;

if (!$subcategory) {
    showErrorPage(404, 'Subcategory not found.');
}

// Old /category/.../... URLs and missing trailing slashes are sent to /uk/.../
$canonicalPath = subcategoryUrl($country['url_prefix'], $subcategory['category_slug'], $subcategory['slug']);
redirectToCanonical($canonicalPath);

$subjects = getSubjectsBySubcategoryId($subcategory['id']);

// SEO (step 4): the title names the country and a short description gets a country line (see seoListingText() in
// includes/functions.php), so "Income Tax" in four countries no longer shares one title. A subcategory with no
// published subject yet is kept out of search results until it has one (the sitemap leaves it out by the same rule).
[$pageTitle, $metaDescription] = seoListingText($country, $subcategory['name'], $subcategory['description'] ?? '');
$noindex = empty($subjects);

include __DIR__ . '/../includes/header.php';

// Structured data: the page is a collection of its subjects, with its breadcrumb trail (see jsonLdTag() in includes/functions.php).
$listing = array_map(
    fn($s) => [$s['name'], subjectUrl($country['url_prefix'], $subcategory['category_slug'], $subcategory['slug'], $s['slug'])],
    $subjects
);
echo jsonLdTag([
    [
        '@type' => 'CollectionPage', 'url' => absoluteUrl($canonicalPath), 'name' => $subcategory['name'],
        'inLanguage' => $country['locale'] ?? 'en', 'isPartOf' => ['@id' => absoluteUrl('/#website')],
        'mainEntity' => schemaItemList($listing),
    ],
    schemaBreadcrumbs([
        [$subcategory['category_name'], categoryUrl($country['url_prefix'], $subcategory['category_slug'])],
        [$subcategory['name'], $canonicalPath],
    ]),
    schemaWebSite(), schemaOrganization(),
]);
?>

<?php // daisyUI breadcrumbs (restyle Step 3). The last item is the current page, so it is not a link. ?>
<nav class="breadcrumbs text-sm mb-2 [&_a]:inline-flex [&_a]:items-center [&_a]:min-h-11" aria-label="Breadcrumb">
    <ul>
        <li><a href="<?= e(categoryUrl($country['url_prefix'], $subcategory['category_slug'])) ?>"><?= e($subcategory['category_name']) ?></a></li>
        <li><?= e($subcategory['name']) ?></li>
    </ul>
</nav>

<?php // Page-title block is a <header>; cards are h2 so the outline never skips a level (h1 then h3). ?>
<header class="mb-10">
    <h1 class="font-display text-4xl font-semibold mb-3"><?= e($subcategory['name']) ?></h1>
    <?php if ($subcategory['description']): ?>
    <p class="opacity-80 max-w-xl"><?= e($subcategory['description']) ?></p>
    <?php endif; ?>
</header>

<?php if (empty($subjects)): ?>
<p class="opacity-70">No subjects here yet.</p>
<?php else: ?>
<?php // One column: each card is wide enough to hold a row of figures, and a lone page no longer fills only half a row. ?>
<div class="grid gap-4 sm:gap-5">
    <?php foreach ($subjects as $subject): ?>
    <?php // daisyUI card as a link (restyle Step 5): the whole card is the tap target. ?>
    <a href="<?= e(subjectUrl($country['url_prefix'], $subcategory['category_slug'], $subcategory['slug'], $subject['slug'])) ?>"
        class="card card-border border-base-content/20 bg-base-100 transition-colors">
        <div class="card-body p-5 gap-1">
            <h2 class="card-title font-display text-xl"><?= e($subject['name']) ?></h2>
            <?php // Intros can contain placeholders, filled in the same way as on the subject page. ?>
            <?php $cardIntro = fillSubjectPlaceholders($subject['intro'], (int) $subject['id'], $country['code']); ?>
            <?php if ($cardIntro): ?>
            <p class="text-sm opacity-80 max-w-xl"><?= e($cardIntro) ?></p>
            <?php endif; ?>
            <?php
            // The first three figures in the page's own order, each with its region, source and checked date, as on the
            // page itself. The source is plain text here because the whole card is already a link to the page.
            $cardFacts = array_slice(getFactsForSubject((int) $subject['id']), 0, 3);
            ?>
            <?php if ($cardFacts): ?>
            <dl class="grid sm:grid-cols-3 gap-x-6 gap-y-3 mt-3 pt-3 border-t border-base-300">
                <?php foreach ($cardFacts as $fact): ?>
                <?php // flex-col with mt-auto lines up the values and sources when labels run to different lengths. ?>
                <div class="flex flex-col">
                    <dt class="text-sm opacity-80">
                        <?= e($fact['label']) ?>
                        <?php if (isRegionalFact($fact)): ?>
                        <span class="badge badge-outline badge-sm ml-1"><?= e($fact['jurisdiction_name']) ?></span>
                        <?php endif; ?>
                    </dt>
                    <dd class="mt-auto font-display text-2xl font-semibold tabular-nums break-words"><?= e(formatFactValue($fact)) ?></dd>
                    <dd class="text-xs opacity-70">
                        <?php if ($fact['source_name']): ?><?= e($fact['source_name']) ?> &middot; <?php endif; ?>
                        <span class="whitespace-nowrap">checked <?= e(date('j M Y', strtotime($fact['last_verified_at'] ?? $fact['last_updated']))) ?></span>
                    </dd>
                </div>
                <?php endforeach; ?>
            </dl>
            <?php endif; ?>
            <?php
            // Says the card opens the page: the hover tint alone does not, and phones have no hover. It is a span styled
            // as a link, not a second link, because the whole card is already the <a>.
            ?>
            <span class="link self-start inline-flex items-center gap-1 mt-3 text-sm font-semibold">See the full page<?= icon('arrow-right', 'size-4') ?></span>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
