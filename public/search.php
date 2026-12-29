<?php
/**
 * Site search, at /uk/search/?q=... (one country) and /search/?q=... (every country), routed by public/.htaccess.
 * "All countries" is also reachable from a country search with &all=1.
 *
 * A normal GET form, so it works without JavaScript and a result list can be bookmarked or shared. The page is kept
 * out of search engines (noindex, and not in the sitemap) so that Google does not collect endless query pages; it is
 * deliberately not disallowed in robots.txt, because a crawler has to be allowed in to see the noindex.
 * The query is never stored or logged. How the matching and ranking work: includes/search.php.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/search.php';
require_once __DIR__ . '/../includes/site-info.php';

// /search/ has no country (scope=all). /uk/search/ does; an unknown prefix is a 404.
$country = null;
if (($_GET['country'] ?? '') !== '') {
    $country = getCountryByPrefix($_GET['country']);
    if (!$country) {
        showErrorPage(404, 'Page not found.');
    }
}
$allCountries = $country === null || ($_GET['all'] ?? '') === '1';

$canonicalPath = $country ? searchUrl($country['url_prefix']) : '/search/';
redirectToCanonical($canonicalPath);

// The query comes from the address bar, so it is cut to the search box's length and shown only through e().
$rawQuery = $_GET['q'] ?? '';
$query = is_string($rawQuery) ? trim(substr($rawQuery, 0, SEARCH_MAX_LENGTH)) : '';
$searched = $query !== '';
// Fact pages, guides and terms, each in its own group (includes/search.php).
$groups = $searched ? searchSite($allCountries ? null : (int) $country['id'], $query) : [];
$total = array_sum(array_map(fn($g) => count($g['results']), $groups));

$scopeName = $allCountries ? 'all countries' : countryShortName($country);
$pageTitle = $searched ? 'Search results' : 'Search';
$metaDescription = 'Search the figures, guides and glossary terms on ' . SITE_NAME . '.';
$noindex = true;

// ?format=json returns the results as JSON instead of the page. Used by the WebMCP search tool (assets/js/webmcp.js),
// so an AI agent in the browser gets titles, addresses and summaries without parsing HTML. Same query, same ranking.
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Robots-Tag: noindex'); // Like the page itself, never for search engines.
    echo json_encode([
        'query'   => $query,
        'scope'   => $scopeName,
        // One list in the order the page shows them; 'type' is page, guide or term.
        'results' => array_merge([], ...array_map(fn($g) => array_map(fn($r) => [
            'type'        => $g['type'],
            'title'       => $r['name'],
            'url'         => absoluteUrl($r['url']),
            'country'     => $r['country_adjective'] ?? null,
            'topic'       => $r['trail'],
            'description' => $r['description'],
        ], $g['results']), $groups)),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

include __DIR__ . '/../includes/header.php';

// Where the form posts, and the link that widens or narrows the search.
$formAction = $canonicalPath;
?>

<header class="mb-6">
    <h1 class="font-display text-4xl font-semibold mb-3">Search</h1>
    <p class="opacity-80 max-w-xl">
        Searching <?= $allCountries ? 'every country' : e(countryShortName($country)) ?>.
        <?php if ($country && !$allCountries): ?>
        <a class="link" href="<?= e($canonicalPath . ($searched ? '?q=' . rawurlencode($query) . '&all=1' : '?all=1')) ?>">Search all countries</a>
        <?php elseif ($country): ?>
        <a class="link" href="<?= e($canonicalPath . ($searched ? '?q=' . rawurlencode($query) : '')) ?>">Search only <?= e(countryShortName($country)) ?></a>
        <?php endif; ?>
    </p>
</header>

<?php // aria-label differs from the header's search form ("Site search"): two landmarks on one page need different names. ?>
<form role="search" aria-label="Search this page" action="<?= e($formAction) ?>" method="get" class="mb-8">
    <?php if ($country && $allCountries): ?>
    <input type="hidden" name="all" value="1">
    <?php endif; ?>
    <label for="search-q" class="block font-semibold mb-2">What are you looking for?</label>
    <div class="flex gap-2 max-w-xl">
        <?php // autofocus only when nothing has been searched yet: the visitor came here to type. ?>
        <input id="search-q" type="search" name="q" value="<?= e($query) ?>" maxlength="<?= SEARCH_MAX_LENGTH ?>"
            class="input flex-1 min-w-0" autocomplete="off" <?= $searched ? '' : 'autofocus' ?>>
        <button type="submit" class="btn btn-primary"><?= icon('search', 'size-5') ?> Search</button>
    </div>
</form>

<?php if ($searched): ?>
<?php // role="status" so a screen reader hears the count after the page loads. ?>
<p class="mb-4 opacity-80" role="status">
    <?php if ($groups): ?>
    <?= $total ?> <?= $total === 1 ? 'result' : 'results' ?> for “<?= e($query) ?>”.
    <?php else: ?>
    Nothing found for “<?= e($query) ?>”. Try fewer or simpler words, or browse below.
    <?php endif; ?>
</p>
<?php endif; ?>

<?php if ($groups): ?>
<?php foreach ($groups as $group): ?>
<section class="mb-10">
    <h2 class="font-display text-2xl font-semibold mb-3"><?= e($group['heading']) ?></h2>
    <?php if (count($group['results']) >= $group['limit']): ?>
    <p class="text-sm opacity-70 mb-3">Showing the best <?= (int) $group['limit'] ?>.</p>
    <?php endif; ?>
    <?php // grid-cols-1 (minmax(0, 1fr)) lets a card shrink to the screen; without it a long word makes the column 1px too wide at 320px. ?>
    <ul class="grid grid-cols-1 gap-4">
        <?php foreach ($group['results'] as $result): ?>
        <li>
            <a href="<?= e($result['url']) ?>" class="card card-border border-base-content/20 bg-base-100 hover:bg-base-200 transition-colors">
                <div class="card-body p-5 gap-1">
                    <h3 class="card-title font-display text-xl"><?= e($result['name']) ?></h3>
                    <p class="text-xs opacity-70 flex items-center gap-1.5"><?= $allCountries ? flag($result['country_code'], 'size-4') . e($result['country_adjective']) . ' · ' : '' ?><?= e($result['trail']) ?></p>
                    <?php if ($result['description'] !== ''): ?>
                    <p class="text-sm opacity-80"><?= e($result['description']) ?></p>
                    <?php endif; ?>
                </div>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endforeach; ?>
<?php elseif (!$country): ?>
<?php // No results, or nothing searched yet, and no country chosen: send the reader somewhere useful, not a dead end. ?>
<h2 class="font-display text-2xl font-semibold mb-3">Browse by country</h2>
<ul class="flex flex-wrap gap-2">
    <?php foreach (getActiveCountries() as $liveCountry): ?>
    <li><a class="btn btn-outline" href="<?= e(countryUrl($liveCountry['url_prefix'])) ?>"><?= flag($liveCountry['code'], 'size-5') ?><?= e($liveCountry['name']) ?></a></li>
    <?php endforeach; ?>
</ul>
<?php else: ?>
<h2 class="font-display text-2xl font-semibold mb-3">Browse by topic</h2>
<ul class="flex flex-wrap gap-2">
    <?php foreach (getCategoriesForCountry((int) $country['id']) as $category): ?>
    <li><a class="btn btn-outline" href="<?= e(categoryUrl($country['url_prefix'], $category['slug'])) ?>"><?= e($category['name']) ?></a></li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
