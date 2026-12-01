<?php
require_once __DIR__ . '/../includes/functions.php';

$country = resolveCountryFromRequest();
$slug = $_GET['slug'] ?? '';
$category = ($country && $slug) ? getCategoryBySlug((int) $country['id'], $slug) : null;

if (!$category) {
    showErrorPage(404, 'Category not found.');
}

// Old /category/... URLs and missing trailing slashes are sent to /uk/.../
$canonicalPath = categoryUrl($country['url_prefix'], $category['slug']);
redirectToCanonical($canonicalPath);

$subcategories = getSubcategoriesByCategoryId($category['id']);

// SEO (step 4): the same category name exists in several countries ("Tax", "Work & Benefits"), which gave identical
// titles and descriptions on different pages. The title now names the country ("UK Tax", "Australian Tax"); a short
// description gets a country line added. seoListingText() is in includes/functions.php.
[$pageTitle, $metaDescription] = seoListingText($country, $category['name'], $category['description'] ?? '');

// An empty category (no published subject under any subcategory yet, such as a country mid-drip) is kept out of search
// results until it has something. It leaves the sitemap by the same rule, and indexes itself once a page publishes.
$noindex = true;
foreach ($subcategories as $sc) {
    if (getSubjectsBySubcategoryId((int) $sc['id'])) {
        $noindex = false;
        break;
    }
}

include __DIR__ . '/../includes/header.php';

// Structured data: the page is a collection of its subcategories (see jsonLdTag() in includes/functions.php).
$listing = array_map(
    fn($sc) => [$sc['name'], subcategoryUrl($country['url_prefix'], $category['slug'], $sc['slug'])],
    $subcategories
);
echo jsonLdTag([
    [
        '@type' => 'CollectionPage', 'url' => absoluteUrl($canonicalPath), 'name' => $category['name'],
        'inLanguage' => $country['locale'] ?? 'en', 'isPartOf' => ['@id' => absoluteUrl('/#website')],
        'mainEntity' => schemaItemList($listing),
    ],
    schemaWebSite(), schemaOrganization(),
]);
?>

<?php // Page-title block is a <header> (semantic, no visual change); cards are h2 so the outline never skips a level (h1 then h3). ?>
<header class="mb-10">
    <span class="font-mono text-xs uppercase tracking-wide opacity-70">Category</span>
    <h1 class="font-display text-4xl font-semibold mt-1 mb-3"><?= e($category['name']) ?></h1>
    <?php if ($category['description']): ?>
    <p class="opacity-80 max-w-xl"><?= e($category['description']) ?></p>
    <?php endif; ?>
</header>

<?php if (empty($subcategories)): ?>
<p class="opacity-70">No subcategories here yet.</p>
<?php else: ?>
<div class="grid sm:grid-cols-2 gap-4 sm:gap-5">
    <?php foreach ($subcategories as $subcategory): ?>
    <?php // daisyUI card as a link (restyle Step 5): the whole card is the tap target. ?>
    <a href="<?= e(subcategoryUrl($country['url_prefix'], $category['slug'], $subcategory['slug'])) ?>"
        class="card card-border border-base-content/20 bg-base-100 hover:bg-base-200 transition-colors">
        <div class="card-body p-5 gap-1">
            <h2 class="card-title font-display text-xl"><?= e($subcategory['name']) ?></h2>
            <?php if ($subcategory['description']): ?>
            <p class="text-sm opacity-80"><?= e($subcategory['description']) ?></p>
            <?php endif; ?>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
