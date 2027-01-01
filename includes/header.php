<?php
/*
 * Variables a page can set before including this file:
 *   $pageTitle        shown before " — <site name>" in the <title>
 *   $metaDescription  the search result snippet (trimmed to 160 characters)
 *   $canonicalPath    the page's one true path, e.g. /uk/mortgages/, which
 *                     becomes the canonical tag's full URL
 *   $ogType           'website' (default) or 'article' (subject pages), for the social sharing tags
 *   $ogModified       a date (Y-m-d) for article:modified_time; used with 'article'
 *   $noindex          true to keep the page out of search results (admin,
 *                     previews, error pages)
 *   $country          the page's country, which decides the navigation
 */

// The site's name lives in one place, includes/site-info.php, so a future
// rename is a one-line change. require_once is safe even if another file
// has already loaded it.
require_once __DIR__ . '/site-info.php';

// Agents that ask for Markdown (Accept: text/markdown) get the page's content as Markdown; see includes/markdown-negotiation.php.
require_once __DIR__ . '/markdown-negotiation.php';
startMarkdownNegotiation();

/**
 * A site asset's address with its last-changed time on the end, such as
 * /assets/css/tailwind.css?v=1761170000. When the file changes the address
 * changes with it, so browsers and any server cache fetch the new file
 * instead of keeping the old one. Without this, a rebuilt stylesheet can
 * be deployed and still not show: the address never changed, so an old copy
 * stays in use (this hid the dark-text and invisible-button fixes).
 *
 * $path is the address from the site root. Falls back to the plain address
 * if the file can't be found.
 */
if (!function_exists('assetUrl')) {
    function assetUrl(string $path): string
    {
        $file = __DIR__ . '/../public' . $path;
        $modified = is_file($file) ? filemtime($file) : false;
        return $modified ? $path . '?v=' . $modified : $path;
    }
}

// Fall back to the site name on pages that don't set their own title.
$pageTitle = $pageTitle ?? SITE_NAME;

// Admin and error pages set no canonical path. Default it to empty, because the menu code below captures the variable
// and PHP warns about an undefined one.
$canonicalPath = $canonicalPath ?? '';

// Pages that aren't tied to a country (the main home page, About, Privacy, search across all countries, error and
// admin pages) get no country navigation: no category menu, and the site name links to "/". They used to borrow the
// first country's, which showed every visitor to "/" a UK menu before they had chosen anything.
$navCountry = $country ?? null;
$navCategories = $navCountry ? getCategoriesForCountry((int) $navCountry['id']) : [];
$homeUrl = $navCountry ? countryUrl($navCountry['url_prefix']) : '/';

// "Guides" joins the category links once the country has a released article (the guides index is noindex until then).
require_once __DIR__ . '/articles.php';
$navGuidesUrl = $navCountry && getArticles((int) $navCountry['id']) ? guidesUrl($navCountry['url_prefix']) : '';
$navGuidesCurrent = $navGuidesUrl !== '' && !empty($canonicalPath) && str_starts_with($canonicalPath, $navGuidesUrl) ? ' aria-current="true"' : '';

// aria-current marks the category the visitor is in (the category page and everything under it), so screen readers
// announce "current page". Subcategory and subject addresses start with their category's address, so a prefix match works.
$navCurrent = function (array $cat) use ($navCountry, $canonicalPath): string {
    $url = categoryUrl($navCountry['url_prefix'], $cat['slug']);
    return (!empty($canonicalPath) && str_starts_with($canonicalPath, $url)) ? ' aria-current="true"' : '';
};

// e.g. en-GB for the UK, so browsers and search engines know the regional
// variant of English the page is written in.
$htmlLang = $navCountry['locale'] ?? 'en-GB'; // British English where there is no country.

// Search engines show roughly 155 to 160 characters, so trim anything
// longer (such as a long subject intro). The /u regex counts characters
// rather than bytes, so £ and other symbols aren't cut in half, and it
// doesn't depend on the mbstring extension being installed.
if (!empty($metaDescription)) {
    $metaDescription = preg_replace('/^(.{157}).{4,}$/su', '$1…', trim($metaDescription));
}
?>
<!DOCTYPE html>
<?php // No data-theme here: with none set, daisyUI follows the device's light or dark setting. The script in <head> adds one only if the visitor has picked a theme. ?>
<html lang="<?= e($htmlLang) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php // Site name taken from SITE_NAME rather than typed out here. ?>
    <?php
    // The site name goes on the end of the title only when the whole title stays within about 60 characters, which is
    // roughly what a search result shows before cutting it off. A longer title keeps its own words instead (the site's
    // name is also given to Google by the WebSite structured data). The home page's title is just the site name, not
    // "Finance Fact Library — Finance Fact Library".
    $fullTitle = $pageTitle === SITE_NAME ? SITE_NAME : $pageTitle . ' — ' . SITE_NAME;
    if (preg_match_all('/./su', $fullTitle) > 60) {
        $fullTitle = $pageTitle;
    }
    ?>
    <title><?= e($fullTitle) ?></title>

    <?php if (!empty($metaDescription)): ?>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <?php endif; ?>

    <?php // One address per page, stated explicitly so search engines never split rankings between variants. ?>
    <?php if (!empty($canonicalPath)): ?>
    <link rel="canonical" href="<?= e(absoluteUrl($canonicalPath)) ?>">
    <?php endif; ?>

    <?php if (!empty($noindex)): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>

    <?php // Feed discovery (Recent changes): a page that sets $feedUrl lets feed readers and browsers find its Atom feed. ?>
    <?php if (!empty($feedUrl)): ?>
    <link rel="alternate" type="application/atom+xml" title="<?= e($feedTitle ?? SITE_NAME) ?>" href="<?= e(absoluteUrl($feedUrl)) ?>">
    <?php endif; ?>

    <?php
    // Brand assets (restyle follow-up, 28 Nov 2026). The SVG icon is used by modern browsers and scales to any size; the
    // 32px PNG and /favicon.ico (48px, in the web root because browsers ask for that address by default) cover older ones;
    // the apple-touch-icon is what iPhones and iPads use for "Add to Home Screen". theme-color tints the phone's browser
    // bar to match the page in light and dark. Sources and how to rebuild the images: docs/design-style.md, "Brand assets".
    ?>
    <link rel="icon" href="<?= e(assetUrl('/assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="icon" href="<?= e(assetUrl('/assets/img/favicon-32.png')) ?>" type="image/png" sizes="32x32">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="apple-touch-icon" href="<?= e(assetUrl('/assets/img/apple-touch-icon.png')) ?>">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#1e293b" media="(prefers-color-scheme: dark)">

    <?php
    // Social sharing: what appears when a page is posted in a chat or on social media. Public pages only (not admin,
    // previews or error pages, which are noindex). One default image for every page, at the 1200x630 size these cards
    // use. The address must be absolute, so absoluteUrl() builds it. The description falls back to the site's own line.
    if (empty($noindex)):
        $shareDescription = !empty($metaDescription)
            ? $metaDescription
            : 'Rates, thresholds and figures for personal finance, each checked against an official source and dated.';
    ?>
    <meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
    <?php if (($ogType ?? '') === 'article' && !empty($ogModified)): ?>
    <meta property="article:modified_time" content="<?= e($ogModified) ?>">
    <?php endif; ?>
    <meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($shareDescription) ?>">
    <?php if (!empty($canonicalPath)): ?>
    <meta property="og:url" content="<?= e(absoluteUrl($canonicalPath)) ?>">
    <?php endif; ?>
    <meta property="og:image" content="<?= e(absoluteUrl('/assets/img/og-default.png')) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?= e(SITE_NAME) ?>: rates, thresholds and figures for personal finance, each checked against an official source and dated.">
    <meta name="twitter:card" content="summary_large_image">
    <?php endif; ?>

    <?php
    // Applies a saved light or dark choice before the page is drawn, so there is no flash of the wrong
    // theme. Storage can be blocked (private windows), so every use is in try/catch and the page works
    // without it. Also wires the toggle button(s) marked data-theme-toggle: they switch to the other
    // theme, save the choice, and keep their accessible name right ("Switch to dark mode"). The button
    // shows an icon only, so that name is all a screen reader hears.
    ?>
    <script>
    (function () {
        var KEY = 'ffl-theme', root = document.documentElement;
        try {
            var saved = localStorage.getItem(KEY);
            if (saved === 'light' || saved === 'dark') { root.setAttribute('data-theme', saved); }
        } catch (e) {}
        function current() {
            return root.getAttribute('data-theme') ||
                (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        }
        function label() {
            document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
                b.setAttribute('aria-label', 'Switch to ' + (current() === 'dark' ? 'light' : 'dark') + ' mode');
                // Show the moon while in light mode (it switches to dark) and the sun while in dark mode.
                b.querySelectorAll('[data-theme-icon]').forEach(function (i) {
                    i.classList.toggle('hidden', i.getAttribute('data-theme-icon') === (current() === 'dark' ? 'dark' : 'light'));
                });
            });
        }
        document.addEventListener('DOMContentLoaded', function () {
            label();
            document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var next = current() === 'dark' ? 'light' : 'dark';
                    root.setAttribute('data-theme', next);
                    try { localStorage.setItem(KEY, next); } catch (e) {}
                    label();
                });
            });
        });
    })();
    </script>

    <!-- Compiled by Tailwind CLI + DaisyUI (see package.json / README "Node build tooling").
         Run `npm run build` after any src/ change, then commit the output. -->
    <?php // assetUrl() puts the file's last-changed time on the address, so a rebuilt file is never missed. ?>
    <link rel="stylesheet" href="<?= e(assetUrl('/assets/css/tailwind.css')) ?>">

    <?php
    // Fonts are served from this site (@font-face rules in src/input.css), so there is no request to Google Fonts. The
    // two used on every page above the fold (headings and body text, Latin) are preloaded so the browser asks for them
    // while it reads the stylesheet, not after. crossorigin is required for font preloads even on the same site.
    ?>
    <link rel="preload" href="/assets/fonts/fraunces-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/ibm-plex-sans-latin.woff2" as="font" type="font/woff2" crossorigin>

    <script src="<?= e(assetUrl('/assets/js/main.js')) ?>" defer></script>
    <?php // Registers the search tool for AI agents in the browser (WebMCP); does nothing where the browser has no such API. ?>
    <script src="<?= e(assetUrl('/assets/js/webmcp.js')) ?>" defer></script>
</head>

<body class="bg-base-100 text-base-content font-sans min-h-screen flex flex-col">

    <?php
    // Skip link (accessibility step 2): the first Tab stop on every page. Hidden until it has keyboard focus, then it
    // shows as a button at the top left. It jumps past the header and menu to <main id="main">, so keyboard and
    // screen-reader users do not tab through the navigation on every page.
    ?>
    <a href="#main" class="print:hidden sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-5 focus:py-3 focus:shadow-lg btn btn-primary">Skip to main content</a>

    <?php
    // Restyle Step 3: daisyUI navbar. Below the md breakpoint the category links collapse into a dropdown
    // menu; from md up they sit on a second row (no JavaScript needed: daisyUI's dropdown opens on focus), because five or more links don't fit
    // on a phone. The wordmark and links come from SITE_NAME and the country's categories, not typed here.
    // Buttons are the default size (44px tall, set by --size-field in src/input.css) so they are comfortable to tap.
    // Below sm, a country page moves search and the light and dark toggle into the menu, so the site name fits on one line.
    ?>
    <header class="bg-base-100 border-b border-base-300">
        <div class="navbar max-w-4xl mx-auto px-4 sm:px-6 min-h-16 gap-0 sm:gap-1">
            <div class="navbar-start w-auto flex-1 min-w-0 gap-1">
                <?php if (!empty($navCategories)): ?>
                <div class="dropdown md:hidden print:hidden">
                    <div tabindex="0" role="button" class="btn btn-ghost btn-square" aria-label="Open menu">
                        <?= icon('menu', 'size-6') ?>
                    </div>
                    <ul tabindex="0" class="menu dropdown-content bg-base-100 rounded-box z-10 mt-2 w-56 p-2 shadow-lg border border-base-300">
                        <?php foreach ($navCategories as $cat): ?>
                        <li><a href="<?= e(categoryUrl($navCountry['url_prefix'], $cat['slug'])) ?>"<?= $navCurrent($cat) ?>><?= e($cat['name']) ?></a></li>
                        <?php endforeach; ?>
                        <?php if ($navGuidesUrl !== ''): ?>
                        <li><a href="<?= e($navGuidesUrl) ?>"<?= $navGuidesCurrent ?>>Guides</a></li>
                        <?php endif; ?>
                        <?php // Phones only: search and the theme toggle, which the bar has no room for. The empty <li> is a divider. ?>
                        <li class="sm:hidden"></li>
                        <li class="sm:hidden"><a href="<?= e(!empty($country['url_prefix']) ? searchUrl($country['url_prefix']) : searchUrl()) ?>"><?= icon('search', 'size-5') ?>Search</a></li>
                        <li class="sm:hidden">
                            <?php // The same attributes as the bar's button: the script in <head> shows the one for the action, and the words name it. ?>
                            <button type="button" data-theme-toggle aria-label="Switch to dark mode">
                                <span data-theme-icon="dark" class="flex items-center gap-2"><?= icon('moon', 'size-5') ?>Dark mode</span>
                                <span data-theme-icon="light" class="hidden flex items-center gap-2"><?= icon('sun', 'size-5') ?>Light mode</span>
                            </button>
                        </li>
                    </ul>
                </div>
                <?php endif; ?>
                <?php
                // Logo: the brand mark (the same SVG as the tab icon) beside the wordmark, which uses SITE_NAME so it always
                // matches the <title>. The image's alt is empty because the name next to it already says what it is.
                // Hidden below 340px, where the mark beside the name looked cluttered: the name alone shows there. From 340px to
                // 359px the mark and the name are a size smaller, so both fit on one line.
                ?>
                <a href="<?= e($homeUrl) ?>" class="flex items-center gap-1.5 min-[360px]:gap-2 min-w-0 font-display text-lg min-[340px]:text-base min-[360px]:text-lg sm:text-2xl font-semibold tracking-tight leading-tight py-3">
                    <img src="<?= e(assetUrl('/assets/img/favicon.svg')) ?>" alt="" width="36" height="36" class="hidden min-[340px]:block size-7 min-[360px]:size-8 sm:size-9 shrink-0">
                    <span><?= e(SITE_NAME) ?></span>
                </a>
            </div>
            <?php // Search, the light and dark toggle (icon only, wired by the script in <head>), then the country switcher. ?>
            <div class="navbar-end w-auto flex-none print:hidden gap-0 sm:gap-1">
                <?php
                // Search: inside a country it searches that country; on pages with no country (the landing page, About and so on)
                // it searches every country. From md up there is a field; on a phone the field would crowd the wordmark, so
                // an icon links to the search page, which has the field (and takes focus). Both are a plain GET, no JavaScript.
                $headerSearchUrl = !empty($country['url_prefix']) ? searchUrl($country['url_prefix']) : searchUrl();
                ?>
                <?php // toolname, tooldescription and toolparamdescription: declarative WebMCP, which lets an AI agent in the browser use this form as a tool (see also assets/js/webmcp.js). Ignored by other browsers. ?>
                <form role="search" aria-label="Site search" action="<?= e($headerSearchUrl) ?>" method="get" class="hidden md:block mr-1"
                    toolname="search_finance_facts" tooldescription="Search Finance Fact Library for a personal finance figure, rate, threshold, guide or glossary term, for example 'state pension age' or 'ISA allowance'.">
                    <label class="sr-only" for="site-search-q">Search the site</label>
                    <?php // One box: the button sits inside the field's border (daisyUI's .input as a wrapper), not beside it. ?>
                    <div class="input w-56 lg:w-64 pr-0 gap-0">
                        <input id="site-search-q" type="search" name="q" maxlength="80" toolparamdescription="What to look for, in plain words" placeholder="Search the site" autocomplete="off" class="grow min-w-0">
                        <button type="submit" class="btn btn-ghost btn-square" aria-label="Search"><?= icon('search', 'size-5') ?></button>
                    </div>
                </form>
                <a href="<?= e($headerSearchUrl) ?>" class="btn btn-ghost btn-square md:hidden<?= $navCategories ? ' max-sm:hidden' : '' ?>" aria-label="Search"><?= icon('search', 'size-6') ?></a>
                <button type="button" class="btn btn-ghost btn-square<?= $navCategories ? ' max-sm:hidden' : '' ?>" data-theme-toggle aria-label="Switch to dark mode">
                    <?php // Both icons are drawn; the script in <head> shows the one for the action (moon to go dark, sun to go light). ?>
                    <span data-theme-icon="dark"><?= icon('moon', 'size-6') ?></span>
                    <span data-theme-icon="light" class="hidden"><?= icon('sun', 'size-6') ?></span>
                </button>
                <?php
                // Country switcher: only on pages that belong to a country. The landing page has its own country cards,
                // and About, Privacy and error pages have no country (the navigation falls back to the default one there).
                if (!empty($country['url_prefix'])) {
                    echo countrySwitcher($country);
                }
                ?>
            </div>
        </div>
        <?php
        // From md up the category links sit on their own row under the wordmark, so any number of categories
        // fits at any width (five or more beside the wordmark and toggle do not). menu-horizontal wraps if needed.
        ?>
        <?php if (!empty($navCategories)): ?>
        <nav class="hidden md:block print:hidden max-w-4xl mx-auto px-4 sm:px-6 pb-2" aria-label="Main">
            <ul class="menu menu-horizontal -ml-5 flex-wrap">
                <?php foreach ($navCategories as $cat): ?>
                <li><a href="<?= e(categoryUrl($navCountry['url_prefix'], $cat['slug'])) ?>"<?= $navCurrent($cat) ?>><?= e($cat['name']) ?></a></li>
                <?php endforeach; ?>
                <?php if ($navGuidesUrl !== ''): ?>
                <li><a href="<?= e($navGuidesUrl) ?>"<?= $navGuidesCurrent ?>>Guides</a></li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </header>

    <?php // tabindex="-1" lets the skip link move focus here, so the next Tab continues from the page content. ?>
    <main id="main" tabindex="-1" class="focus:outline-none flex-1 max-w-4xl mx-auto px-4 sm:px-6 py-8 sm:py-10 w-full">
<?php
// Back button, for moving between linked pages (article, term, fact and so on) without losing your place. Not in admin,
// which has its own navigation. It starts hidden and the script shows it only when the previous page is on this site,
// so it never appears to someone arriving from a search engine, in a new tab or without JavaScript. The Navigation API
// answers that directly; older browsers fall back to the referrer. The script sits straight after the button so it is
// shown before the page is drawn (no jump). history.back() also returns you to where you had scrolled to.
if (!str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/')):
?>
<div id="back-nav" class="print:hidden mb-2" hidden>
    <button type="button" class="btn btn-ghost -ml-4"><?= icon('arrow-left', 'size-5') ?> Back</button>
</div>
<script>
(function () {
    var box = document.getElementById('back-nav');
    var canGoBack = window.navigation ? navigation.canGoBack
        : history.length > 1 && document.referrer.indexOf(location.origin + '/') === 0;
    if (canGoBack) { box.hidden = false; }
    box.querySelector('button').addEventListener('click', function () { history.back(); });
})();
</script>
<?php endif; ?>
