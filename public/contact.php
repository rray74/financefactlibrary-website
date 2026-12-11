<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/site-info.php';

$canonicalPath = '/contact/';
redirectToCanonical($canonicalPath);

$pageTitle = 'Contact';
$metaDescription = 'How to contact Finance Fact Library: email us to report a mistake in a figure or ask about the site.';

include __DIR__ . '/../includes/header.php';

// Structured data: this page as a ContactPage within the site (see jsonLdTag() in includes/functions.php).
echo jsonLdTag([
    ['@type' => 'ContactPage', 'url' => absoluteUrl($canonicalPath), 'name' => $pageTitle,
     'inLanguage' => $navCountry['locale'] ?? 'en', 'isPartOf' => ['@id' => absoluteUrl('/#website')]],
    schemaWebSite(), schemaOrganization(),
]);
?>

<article class="max-w-2xl">
    <h1 class="font-display text-4xl font-semibold mb-6">Contact</h1>

    <p class="mb-8">
        The best way to reach Finance Fact Library is by email: <?= obfuscatedEmailLink(SITE_CONTACT_EMAIL) ?>.
    </p>

    <h2 class="font-display text-2xl font-semibold mb-3">Spotted a mistake?</h2>
    <p class="mb-8">
        Please send the page and the figure. It will be checked against its official source, and the page
        corrected if the source says something different.
    </p>

    <h2 class="font-display text-2xl font-semibold mb-3">What we can't help with</h2>
    <p>
        Finance Fact Library gives general information, not advice, so we can't comment on your own situation.
        See the <a href="/disclaimer/" class="link">disclaimer</a>.
    </p>
</article>

<?php include __DIR__ . '/../includes/footer.php'; ?>
