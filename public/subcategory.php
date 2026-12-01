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
<div class="grid sm:grid-cols-2 gap-4 sm:gap-5">
    <?php foreach ($subjects as $subject): ?>
    <?php // daisyUI card as a link (restyle Step 5): the whole card is the tap target. ?>
    <a href="<?= e(subjectUrl($country['url_prefix'], $subcategory['category_slug'], $subcategory['slug'], $subject['slug'])) ?>"
        class="card card-border border-base-content/20 bg-base-100 hover:bg-base-200 transition-colors">
        <div class="card-body p-5 gap-1">
            <h2 class="card-title font-display text-xl"><?= e($subject['name']) ?></h2>
            <?php // Intros can contain placeholders, filled in the same way as on the subject page. ?>
            <?php $cardIntro = fillSubjectPlaceholders($subject['intro'], (int) $subject['id'], $country['code']); ?>
            <?php if ($cardIntro): ?>
            <p class="text-sm opacity-80"><?= e($cardIntro) ?></p>
            <?php endif; ?>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
