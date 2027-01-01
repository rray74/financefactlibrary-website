<?php
/**
 * The glossary A-Z page for one country, at /uk/glossary/ (routed by public/.htaccess).
 *
 * Every published term of the country, A to Z, with its short definition. A term that qualifies for its own page
 * (see includes/glossary.php, GLOSSARY_PAGE_MIN_LINKS) links to it; the others are plain entries with an anchor, so
 * text on a fact page can link straight to /uk/glossary/#slug. Written by hand (CSV import), never by the pages.
 */
require_once __DIR__ . '/../includes/functions.php';
// SITE_NAME is used before header.php loads it, so load it here (require_once is safe to repeat).
require_once __DIR__ . '/../includes/site-info.php';

$country = resolveCountryFromRequest();
if (!$country) {
    showErrorPage(404, 'Page not found.');
}

$canonicalPath = glossaryUrl($country['url_prefix']);
redirectToCanonical($canonicalPath);

$adjective = countryAdjective($country);
$terms = getGlossaryTerms((int) $country['id']);

$pageTitle = $adjective . ' finance glossary';
$metaDescription = 'Plain-English definitions of the ' . $adjective
    . ' finance terms used on this site, each tied to an official source, with links to the pages that use them.';

// A country with no published terms yet has no real page here, so it stays out of search results (and out of the sitemap).
$noindex = empty($terms);

// Group by first letter (A to Z). A term starting with a digit or symbol goes under "#".
$byLetter = [];
foreach ($terms as $term) {
    $first = mb_strtoupper(mb_substr($term['term'], 0, 1));
    $byLetter[preg_match('/^\p{L}$/u', $first) ? $first : '#'][] = $term;
}
ksort($byLetter);

include __DIR__ . '/../includes/header.php';

// Structured data (see jsonLdTag() in includes/functions.php): the A-Z page as a defined term set.
$termSet = [
    '@type' => 'DefinedTermSet', '@id' => absoluteUrl($canonicalPath) . '#termset',
    'url' => absoluteUrl($canonicalPath), 'name' => $pageTitle, 'description' => $metaDescription,
    'inLanguage' => $country['locale'] ?? 'en', 'isPartOf' => ['@id' => absoluteUrl('/#website')],
];
if ($terms) {
    $termSet['hasDefinedTerm'] = array_map(fn($t) => [
        '@type' => 'DefinedTerm', 'name' => $t['term'], 'description' => $t['short_definition'],
        'url' => absoluteUrl(glossaryLinkTarget($t, $country['url_prefix'])),
    ], $terms);
}
$breadcrumbs = schemaBreadcrumbs([[$adjective . ' finance glossary', $canonicalPath]]);
echo jsonLdTag([$termSet, $breadcrumbs, schemaWebSite(), schemaOrganization()]);
?>

<header class="mb-10">
    <h1 class="font-display text-4xl font-semibold mb-3"><?= e($adjective) ?> finance glossary</h1>
    <p class="text-lg opacity-80 max-w-xl">
        What the terms on the <?= e($adjective) ?> pages mean, in plain English. Each definition explains the idea and
        points to the official source; the figures themselves are on the pages that use the term.
    </p>
</header>

<?php if (empty($terms)): ?>
<p class="opacity-70">No terms have been published yet.</p>
<?php else: ?>

<?php
// Jump bar: one link per letter that has terms, in one row that stays at the top of the window while reading. The row
// scrolls sideways where the letters do not fit, so it never widens the page. Letters are narrower with a mouse, so the
// whole alphabet fits on a desktop. z-5 keeps it under the header's dropdown menus.
?>
<nav class="sticky top-0 z-5 bg-base-100 border-b border-base-300 py-1 mb-8 print:hidden" aria-label="Jump to a letter">
    <ul class="flex overflow-x-auto">
        <?php foreach (array_keys($byLetter) as $letter): ?>
        <li class="shrink-0"><a href="#letter-<?= e($letter === '#' ? 'other' : $letter) ?>" class="btn btn-ghost w-11 px-0 md:pointer-fine:w-8 font-mono"><?= e($letter) ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>

<?php foreach ($byLetter as $letter => $letterTerms): ?>
<section class="mb-10 scroll-mt-16" id="letter-<?= e($letter === '#' ? 'other' : $letter) ?>">
    <h2 class="font-display text-2xl font-semibold mb-3 border-b border-base-300 pb-2"><?= e($letter) ?></h2>
    <?php // Two columns from md, read down the first and then the second; a term is never split between them. ?>
    <dl class="max-w-2xl md:max-w-none md:columns-2 md:gap-10">
        <?php foreach ($letterTerms as $term): ?>
        <div id="<?= e($term['slug']) ?>" class="scroll-mt-16 mb-5 break-inside-avoid">
            <dt class="font-semibold">
                <?php if ($term['has_page']): ?>
                <a href="<?= e(glossaryTermUrl($country['url_prefix'], $term['slug'])) ?>" class="link inline-block py-2.5 -my-2.5"><?= e($term['term']) ?></a>
                <?php else: ?>
                <?= e($term['term']) ?>
                <?php endif; ?>
            </dt>
            <?php if (!empty($term['aliases'])): ?>
            <dd class="text-sm opacity-70">Also written: <?= e(str_replace('|', ', ', $term['aliases'])) ?></dd>
            <?php endif; ?>
            <dd class="opacity-90"><?= e($term['short_definition']) ?></dd>
        </div>
        <?php endforeach; ?>
    </dl>
</section>
<?php endforeach; ?>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
