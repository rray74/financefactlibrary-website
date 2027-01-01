<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/country-detect.php';
require_once __DIR__ . '/../includes/articles.php';
// SITE_NAME is used for the feed title before header.php loads it, so load it here (require_once is safe to repeat).
require_once __DIR__ . '/../includes/site-info.php';

// The bare domain (/) has no country. Instead of redirecting visitors
// to a country home (which was a 302 and meant the homepage never
// returned a page of its own), / now serves a real 200 page: a short
// "choose your country" landing page. This is what Google's Change of
// Address tool, and any old financial-facts.com links, land on, so it
// must load as a page and not bounce on to somewhere else.
if (($_GET['country'] ?? '') === '') {
    $default = getDefaultCountry();
    if (!$default) {
        showErrorPage(404, 'No countries are live yet.');
    }

    // Same variable the country home sets below, so the header treats
    // the bare domain as its own canonical address ("/").
    $canonicalPath = '/';

    $pageTitle = 'Finance Fact Library';
    $metaDescription = 'Rates, thresholds and figures that matter for personal finance, '
        . 'checked against primary sources and dated.';

    include __DIR__ . '/../includes/header.php';
    // Structured data: the site and its publisher (see jsonLdTag() in includes/functions.php).
    // The home page is also a collection of the live countries (a third schema type for agents to read).
    $countryEntries = array_map(fn($c) => [$c['name'], countryUrl($c['url_prefix'])], getActiveCountries());
    echo jsonLdTag([
        [
            '@type' => 'CollectionPage', 'url' => absoluteUrl('/'), 'name' => $pageTitle,
            'isPartOf' => ['@id' => absoluteUrl('/#website')],
            'mainEntity' => schemaItemList($countryEntries),
        ],
        schemaWebSite(), schemaOrganization(),
    ]);
    ?>

    <section class="mb-10">
        <h1 class="font-display text-4xl sm:text-5xl font-semibold leading-tight mb-4 max-w-2xl">
            Finance facts, kept current.
        </h1>
        <p class="text-lg opacity-80 max-w-xl">
            Rates, thresholds and figures that matter for personal finance,
            checked against primary sources and dated, so you always know how current a figure is.
        </p>
    </section>

    <section class="mb-14">
        <?php
        // Suggested country. All of it is sent hidden, one block per country; the script below shows at most one: the
        // country this browser picked last time, or else a guess from the device's time zone. Nothing is redirected,
        // nothing is sent to the server, and search engines and visitors without JavaScript see the page unchanged.
        ?>
        <?php foreach (getActiveCountries() as $liveCountry): ?>
        <?php // data-missing lists details not yet typed in for this country; scripts/check-site.php fails on it. ?>
        <?php $missing = countryMissingDetails($liveCountry); ?>
        <div data-country-suggest="<?= e($liveCountry['url_prefix']) ?>"<?= $missing ? ' data-missing="' . e(implode(' ', $missing)) . '"' : '' ?> hidden>
            <?php // One row from sm up (sentence left, button right), stacked on a phone. ?>
            <div class="card card-border border-primary bg-base-100 mb-8">
                <div class="card-body p-4 sm:px-5 gap-3 items-start sm:flex-row sm:items-center sm:justify-between">
                    <p data-reason="guess" hidden>Looks like you're in <?= e(countryShortName($liveCountry)) ?>.</p>
                    <p data-reason="chosen" hidden>Last time you chose <?= e(countryShortName($liveCountry)) ?>.</p>
                    <a href="<?= e(countryUrl($liveCountry['url_prefix'])) ?>" data-country-choice="<?= e($liveCountry['url_prefix']) ?>" class="btn btn-primary h-auto min-h-12 py-2">
                        <?= flag($liveCountry['code'], 'size-5') ?>Go to <?= e(countryAdjective($liveCountry)) ?> finance facts<?= icon('arrow-right', 'size-4') ?>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php // Inline, straight after the blocks, so the suggestion is there on first paint and the cards don't jump. ?>
        <?= countryDetectScript() ?>
        <script>
        (function () {
            var found = window.fflDetectCountry();
            var box = found && document.querySelector('[data-country-suggest="' + CSS.escape(found.prefix) + '"]');
            if (!box) { return; }
            box.hidden = false;
            box.querySelector('[data-reason="' + found.reason + '"]').hidden = false;
        })();
        </script>

        <h2 class="font-mono text-xs uppercase tracking-wide opacity-70 mb-4">
            Choose your country
        </h2>
        <?php // Two across on a phone and four from md, so every country is in view without much scrolling. ?>
        <ul class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
            <?php // One card per live country. A country appears here as soon
                  // as it's marked is_active in the jurisdictions table, so
                  // nothing needs editing on this page when the US, Canada,
                  // Australia or New Zealand go live. ?>
            <?php foreach (getActiveCountries() as $liveCountry): ?>
            <li class="flex">
                <?php // daisyUI card as a link (restyle Step 5): the whole card is the tap target. ?>
                <a href="<?= e(countryUrl($liveCountry['url_prefix'])) ?>" data-country-choice="<?= e($liveCountry['url_prefix']) ?>"
                    class="card card-border border-base-content/20 bg-base-100 transition-colors w-full">
                    <?php // Flag above the name, so long names ("United Kingdom") get the full width of the card. ?>
                    <span class="card-body p-4 items-start gap-2">
                        <?php // Decorative flag: the country's name sits right beside it. ?>
                        <?= flag($liveCountry['code'], 'size-8') ?>
                        <span class="card-title font-display text-lg"><?= e($liveCountry['name']) ?></span>
                    </span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$country = getCountryByPrefix($_GET['country']);
if (!$country) {
    showErrorPage(404, 'Page not found.');
}

$canonicalPath = countryUrl($country['url_prefix']);
redirectToCanonical($canonicalPath);

// "UK", "Canadian", "Australian"... from COUNTRY_WORDING in functions.php,
// so the title, description and intro read naturally for each country
// instead of always saying UK (or the stiffer "United Kingdom").
$countryAdjective = countryAdjective($country);

$pageTitle = $countryAdjective . ' finance facts';
$metaDescription = 'Rates, thresholds and figures that matter for ' . $countryAdjective
    . ' personal finance, checked against primary sources and dated.';
$categories = getCategoriesForCountry((int) $country['id']);

// A country with nothing published yet (just switched on, mid-drip) is kept out of search results until it has a page.
// sitemap.php already leaves its home out by the same rule (a listing page appears only once it holds a published
// subject), and category.php and subcategory.php do the same, so this page now says noindex too. check-site.php
// failed every new country's home ("linked from a country home, not in the sitemap, and not marked noindex") until
// its first page published. It indexes itself as soon as one page goes live.
$noindex = true;
foreach ($categories as $cat) {
    foreach (getSubcategoriesByCategoryId((int) $cat['id']) as $sc) {
        if (getSubjectsBySubcategoryId((int) $sc['id'])) {
            $noindex = false;
            break 2;
        }
    }
}

// Feed discovery for the country's Recent changes feed (see header.php), and the link to the page itself below.
$feedUrl = changesFeedUrl($country['url_prefix']);
$feedTitle = SITE_NAME . ': ' . $countryAdjective . ' figure changes';

include __DIR__ . '/../includes/header.php';

// Structured data: the site, its publisher, and this country home as a collection of the categories.
echo jsonLdTag([
    [
        '@type' => 'CollectionPage', 'url' => absoluteUrl($canonicalPath), 'name' => $pageTitle,
        'inLanguage' => $country['locale'] ?? 'en', 'isPartOf' => ['@id' => absoluteUrl('/#website')],
        'mainEntity' => schemaItemList(array_map(fn($c) => [$c['name'], categoryUrl($country['url_prefix'], $c['slug'])], $categories)),
    ],
    schemaWebSite(), schemaOrganization(),
]);
?>

<section class="mb-10">
    <?php // Flag and country name above the heading, so the country is obvious at a glance. ?>
    <p class="flex items-center gap-2 font-mono text-xs uppercase tracking-wide opacity-70 mb-3">
        <?= flag($country['code'], 'size-5') ?><?= e($country['name']) ?>
    </p>
    <h1 class="font-display text-4xl sm:text-5xl font-semibold leading-tight mb-4 max-w-2xl">
        Finance facts, kept current.
    </h1>
    <p class="text-lg opacity-80 max-w-xl">
        <?php // Country taken from the URL, not hard-coded, so each country home gets its own intro. ?>
        Rates, thresholds and figures that matter for <?= e($countryAdjective) ?> personal finance,
        checked against primary sources and dated, so you always know how current a figure is.
    </p>
    <?php
    // Phones only: the header has just a search icon below md, so the country home offers the field itself. A plain GET
    // to the country's search page, the same as the header's form.
    ?>
    <form role="search" aria-label="<?= e($countryAdjective) ?> search" action="<?= e(searchUrl($country['url_prefix'])) ?>" method="get" class="md:hidden flex gap-2 mt-6 print:hidden">
        <label class="sr-only" for="home-search-q">Search <?= e($countryAdjective) ?> pages, guides and terms</label>
        <input id="home-search-q" type="search" name="q" maxlength="80" placeholder="Search the site" autocomplete="off" class="input flex-1 min-w-0">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
</section>

<?php // The three newest released guides; getArticles() returns newest release first. Nothing until there is one. ?>
<?php $latestGuides = array_slice(getArticles((int) $country['id']), 0, 3); ?>
<?php if ($latestGuides): ?>
<section class="mb-14">
    <h2 class="font-display text-2xl font-semibold border-b border-base-300 pb-2 mb-4">Latest guides</h2>
    <ul class="grid md:grid-cols-3 gap-4">
        <?php foreach ($latestGuides as $guide): ?>
        <li class="flex">
            <a href="<?= e(guideUrl($country['url_prefix'], $guide['slug'])) ?>"
                class="card card-border border-base-content/20 bg-base-100 transition-colors w-full">
                <span class="card-body p-5 gap-2">
                    <h3 class="card-title font-display text-lg leading-snug"><?= e($guide['title']) ?></h3>
                    <?php if (!empty($guide['summary'])): ?>
                    <p class="text-sm opacity-80"><?= e($guide['summary']) ?></p>
                    <?php endif; ?>
                </span>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
    <p class="mt-3">
        <a href="<?= e(guidesUrl($country['url_prefix'])) ?>" class="link inline-flex items-center gap-1 min-h-11 print:hidden">
            All <?= e($countryAdjective) ?> guides<?= icon('arrow-right', 'size-4') ?>
        </a>
    </p>
</section>
<?php endif; ?>

<?php
// Topics, closed: one section per category (daisyUI collapse on <details>, no JavaScript), so the page stays short while
// every page link is still in the HTML. Categories and subcategories with no published page are left out here.
$topics = [];
foreach ($categories as $category) {
    $groups = [];
    $pageCount = 0;
    foreach (getSubcategoriesByCategoryId((int) $category['id']) as $subcategory) {
        $subjects = getSubjectsBySubcategoryId((int) $subcategory['id']);
        if ($subjects) {
            $groups[] = [$subcategory, $subjects];
            $pageCount += count($subjects);
        }
    }
    if ($groups) {
        $topics[] = [$category, $groups, $pageCount];
    }
}

// Page address => rank in Google search (0 is best), used to pick the few links shown under each closed topic.
$searchRank = array_flip(getSearchedPaths($country['url_prefix']));
?>
<?php if ($topics): ?>
<section class="mb-14">
    <h2 class="font-display text-2xl font-semibold border-b border-base-300 pb-2 mb-4">Browse by topic</h2>
    <div class="space-y-2">
        <?php foreach ($topics as [$category, $groups, $pageCount]): ?>
        <?php
        // Up to three of this topic's pages that people find through Google, so they are one click away with the box
        // closed. Nothing is shown for a topic with no search data yet.
        $searched = [];
        foreach ($groups as [$subcategory, $subjects]) {
            foreach ($subjects as $subject) {
                $url = subjectUrl($country['url_prefix'], $category['slug'], $subcategory['slug'], $subject['slug']);
                if (isset($searchRank[$url])) {
                    $searched[$searchRank[$url]] = [$url, $subject['name']];
                }
            }
        }
        ksort($searched);
        $searched = array_slice($searched, 0, 3);
        ?>
        <?php // The border is on the wrapper, so the links below the closed box belong to it visually. ?>
        <div class="rounded-box border border-base-300 bg-base-100">
        <details class="collapse collapse-arrow">
            <summary class="collapse-title">
                <?php // Name and page count share a line, which keeps each closed box short. ?>
                <div class="flex flex-wrap items-baseline gap-x-3">
                    <h3 class="font-display text-xl font-semibold"><?= e($category['name']) ?></h3>
                    <p class="font-mono text-xs uppercase tracking-wide opacity-70"><?= $pageCount ?> <?= $pageCount === 1 ? 'page' : 'pages' ?></p>
                </div>
                <?php if (!empty($category['description'])): ?>
                <p class="text-sm opacity-80 mt-1"><?= e($category['description']) ?></p>
                <?php endif; ?>
            </summary>
            <div class="collapse-content">
                <div class="grid sm:grid-cols-2 gap-x-8 gap-y-4">
                    <?php foreach ($groups as [$subcategory, $subjects]): ?>
                    <div>
                        <h4 class="font-mono text-xs uppercase tracking-wide opacity-70 mb-1">
                            <?= e($subcategory['name']) ?>
                        </h4>
                        <ul>
                            <?php foreach ($subjects as $subject): ?>
                            <li>
                                <a href="<?= e(subjectUrl($country['url_prefix'], $category['slug'], $subcategory['slug'], $subject['slug'])) ?>"
                                    class="link link-hover inline-block py-2.5">
                                    <?= e($subject['name']) ?>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p class="mt-3">
                    <a href="<?= e(categoryUrl($country['url_prefix'], $category['slug'])) ?>" class="link inline-flex items-center gap-1 min-h-11">
                        <?= e($category['name']) ?> overview<?= icon('arrow-right', 'size-4') ?>
                    </a>
                </p>
            </div>
        </details>
        <?php if ($searched): ?>
        <div class="flex flex-wrap items-baseline gap-x-5 border-t border-base-300 px-4 py-1">
            <p class="font-mono text-xs uppercase tracking-wide opacity-70 py-1">Often searched</p>
            <ul class="flex flex-wrap gap-x-5">
                <?php foreach ($searched as [$url, $name]): ?>
                <li><a href="<?= e($url) ?>" class="link inline-block text-sm py-2.5 sm:pointer-fine:py-1"><?= e($name) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php // The two closing links share a row where there is room. ?>
<section class="flex flex-wrap gap-x-8 print:hidden">
    <?php // Recent changes (page and feed): every recorded change to a figure, newest first. ?>
    <p>
        <a href="<?= e(changesUrl($country['url_prefix'])) ?>" class="link inline-flex items-center gap-1 min-h-11 print:hidden">
            See recent changes to <?= e($countryAdjective) ?> figures<?= icon('arrow-right', 'size-4') ?>
        </a>
    </p>
    <?php // Glossary: only once the country has published terms. ?>
    <?php if (getGlossaryTerms((int) $country['id'])): ?>
    <p>
        <a href="<?= e(glossaryUrl($country['url_prefix'])) ?>" class="link inline-flex items-center gap-1 min-h-11 print:hidden">
            Look up a <?= e($countryAdjective) ?> finance term<?= icon('arrow-right', 'size-4') ?>
        </a>
    </p>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>