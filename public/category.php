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
    <?php
    // Each card names the subcategory and lists its published pages, so a page is one click from here. The card holds
    // several links, so it is not itself a link: the heading goes to the subcategory and each line to its page.
    $pages = getSubjectsBySubcategoryId((int) $subcategory['id']);
    ?>
    <div class="card card-border border-base-content/20 bg-base-100">
        <div class="card-body p-5 gap-1">
            <h2 class="card-title font-display text-xl">
                <a href="<?= e(subcategoryUrl($country['url_prefix'], $category['slug'], $subcategory['slug'])) ?>" class="link link-hover inline-block py-1"><?= e($subcategory['name']) ?></a>
            </h2>
            <?php if ($subcategory['description']): ?>
            <?php // grow-0: daisyUI stretches paragraphs in a card body, which would push the list to the foot. ?>
            <p class="grow-0 text-sm opacity-80"><?= e($subcategory['description']) ?></p>
            <?php endif; ?>
            <?php if ($pages): ?>
            <ul class="mt-3 pt-2 border-t border-base-300">
                <?php foreach ($pages as $page): ?>
                <li>
                    <a href="<?= e(subjectUrl($country['url_prefix'], $category['slug'], $subcategory['slug'], $page['slug'])) ?>" class="link inline-block py-2.5 sm:pointer-fine:py-1"><?= e($page['name']) ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
