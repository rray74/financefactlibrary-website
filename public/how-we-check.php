<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/country-detect.php';
require_once __DIR__ . '/../includes/site-info.php';

$canonicalPath = '/how-we-check-our-figures/';
redirectToCanonical($canonicalPath);

$pageTitle = 'How we check our figures';
$metaDescription = 'How Finance Fact Library sources, dates and checks every figure: official sources only, a review schedule for each fact, and a record of every change.';

// Live numbers, so everything this page says about the data stays true.
$stats = getSourcingStats();
$totals = $stats['totals'];

include __DIR__ . '/../includes/header.php';

// Structured data: this page as a WebPage within the site (see jsonLdTag() in includes/functions.php).
echo jsonLdTag([
    ['@type' => 'WebPage', 'url' => absoluteUrl($canonicalPath), 'name' => $pageTitle,
     'inLanguage' => $navCountry['locale'] ?? 'en', 'isPartOf' => ['@id' => absoluteUrl('/#website')]],
    schemaWebSite(), schemaOrganization(),
]);
?>

<article class="max-w-2xl">
    <h1 class="font-display text-4xl font-semibold mb-6">How we check our figures</h1>

    <p class="text-lg opacity-80 mb-8">
        Accuracy is the whole point of this site. This page explains where the figures come from,
        how they're kept current, and what you can check for yourself.
    </p>

    <?php // Live summary from the database. ?>
    <?php // daisyUI stats (restyle Step 5): stacked on a phone, in a row from sm up. ?>
    <div class="stats stats-vertical sm:stats-horizontal w-full border border-base-content/20 bg-base-100 mb-10">
        <div class="stat">
            <div class="stat-title">Figures published</div>
            <div class="stat-value font-display tabular-nums"><?= number_format((int) $totals['facts']) ?></div>
        </div>
        <div class="stat">
            <div class="stat-title">Source pages used</div>
            <div class="stat-value font-display tabular-nums"><?= number_format((int) $totals['sources']) ?></div>
        </div>
        <div class="stat">
            <div class="stat-title">Most recent check</div>
            <div class="stat-value font-display text-2xl sm:text-3xl tabular-nums">
                <?= $totals['last_checked'] ? date('j M Y', strtotime($totals['last_checked'])) : '—' ?>
            </div>
        </div>
    </div>

    <h2 class="font-display text-2xl font-semibold mb-3">Official sources first</h2>
    <p class="mb-4">
        Figures are taken from the organisation that sets or publishes them: government
        departments, tax authorities and public bodies. Each fact links to the exact page it came
        from. Choose a country to see where its figures currently come from:
    </p>
    <?php // One closed section per country (daisyUI collapse on <details>, no JavaScript), so eight lists stay short. ?>
    <div class="space-y-2 mb-8" data-country-sections>
        <?php foreach (getActiveCountries() as $liveCountry): ?>
        <?php $publishers = $stats['publishers'][(int) $liveCountry['id']] ?? []; ?>
        <?php if (!$publishers) { continue; } ?>
        <details data-country-section="<?= e($liveCountry['url_prefix']) ?>" class="collapse collapse-arrow border border-base-300 bg-base-100">
            <summary class="collapse-title flex items-center gap-2 font-semibold">
                <?= flag($liveCountry['code'], 'size-5') ?><?= e($liveCountry['name']) ?>
            </summary>
            <div class="collapse-content">
                <ul class="list">
                    <?php foreach ($publishers as $publisher): ?>
                    <?php // py-2: these rows are not tapped, so they sit closer than daisyUI's default and a long list stays short. ?>
                    <li class="list-row items-center px-0 py-2">
                        <span class="list-col-grow"><?= e($publisher['publisher']) ?></span>
                        <span class="text-xs opacity-70 tabular-nums"><?= (int) $publisher['facts'] ?> <?= (int) $publisher['facts'] === 1 ? 'figure' : 'figures' ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </details>
        <?php endforeach; ?>
    </div>
    <?php // The reader's own country first and open; the rest stay alphabetical. No match, or no JavaScript: no change. ?>
    <?= countryDetectScript() ?>
    <script>
    (function () {
        var found = window.fflDetectCountry();
        var section = found && document.querySelector('[data-country-section="' + CSS.escape(found.prefix) + '"]');
        if (!section) { return; }
        section.open = true;
        document.querySelector('[data-country-sections]').prepend(section);
    })();
    </script>

    <h2 class="font-display text-2xl font-semibold mb-3">Every figure has its own review schedule</h2>
    <p class="mb-4">
        How often a figure is checked depends on how often it can change. Savings and mortgage rates
        that move often are checked about once a month. Most tax rates, allowances and benefit rates are
        checked every six months, and figures that rarely change once a year.
    </p>
    <p class="mb-8">
        Each figure shows the date it was last checked against its source. Where a figure has a
        known start date, such as the start of a tax year, that is shown too.
    </p>

    <h2 class="font-display text-2xl font-semibold mb-3">Changes are recorded, not overwritten</h2>
    <p class="mb-8">
        When a figure changes, the old and new values and the date of the change are kept. That
        history is what powers the "What's changed" section on each page, so you can see exactly
        how a rate or allowance has moved.
    </p>

    <h2 class="font-display text-2xl font-semibold mb-3">One figure, used everywhere</h2>
    <p class="mb-8">
        Each figure is stored once, even when it appears on several pages. On the UK pages, for example,
        the Personal Allowance is used for Income Tax, Scottish Income Tax and savings. When it changes,
        every page and every worked example that uses it updates together, so the site can't disagree
        with itself.
    </p>

    <h2 class="font-display text-2xl font-semibold mb-3">Figures that differ within a country</h2>
    <p class="mb-8">
        Some rules change from one nation, state or province to another. Where a figure applies to only
        one part of a country, such as the Scottish Income Tax bands, it is labelled with the place it
        applies to.
    </p>

    <h2 class="font-display text-2xl font-semibold mb-3">Worked examples</h2>
    <p class="mb-8">
        Worked examples are calculated from the current figures on the page, using the assumptions
        stated beneath each one. They are illustrations of how the rules work, not a calculation of
        your own position.
    </p>

    <?php if (SITE_CONTACT_EMAIL !== ''): ?>
    <h2 class="font-display text-2xl font-semibold mb-3">Reporting an error</h2>
    <p>
        If you think a figure is wrong or out of date, please email
        <a href="mailto:<?= e(SITE_CONTACT_EMAIL) ?>" class="link"><?= e(SITE_CONTACT_EMAIL) ?></a>.
        It will be checked against its source and corrected if needed.
    </p>
    <?php endif; ?>
</article>

<?php include __DIR__ . '/../includes/footer.php'; ?>
