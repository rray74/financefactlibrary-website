    </main>

    <?php
    // Restyle Step 3: daisyUI footer. Stacks on a phone and sits in columns from sm up. The trust pages
    // are linked from every page, which is where readers and search engines look for them.
    // Links are 44px tall on phones and touch screens (py-3) and close together with a mouse (sm:pointer-fine:py-0).
    ?>
    <footer class="bg-base-200 border-t border-base-300 mt-8">
        <div class="footer sm:footer-horizontal max-w-4xl mx-auto px-4 sm:px-6 py-8 text-sm gap-y-6">
            <nav aria-label="About this site" class="print:hidden">
                <h2 class="footer-title">About this site</h2>
                <a href="/about/" class="link link-hover py-3 sm:pointer-fine:py-0">About</a>
                <a href="/how-we-check-our-figures/" class="link link-hover py-3 sm:pointer-fine:py-0">How we check our figures</a>
                <a href="/disclaimer/" class="link link-hover py-3 sm:pointer-fine:py-0">Disclaimer</a>
                <a href="/privacy/" class="link link-hover py-3 sm:pointer-fine:py-0">Privacy</a>
                <a href="/contact/" class="link link-hover py-3 sm:pointer-fine:py-0">Contact</a>
            </nav>
            <?php
            // The country's glossary, linked from every page of that country once it has published terms. $country is the
            // page's own country (set by the page before header.php); pages with no country show no glossary link.
            if (!empty($country['url_prefix']) && getGlossaryTerms((int) $country['id'])):
            ?>
            <nav aria-label="Glossary" class="print:hidden">
                <h2 class="footer-title">Glossary</h2>
                <a href="<?= e(glossaryUrl($country['url_prefix'])) ?>" class="link link-hover py-3 sm:pointer-fine:py-0"><?= e(countryAdjective($country)) ?> finance glossary</a>
            </nav>
            <?php endif; ?>
            <?php // A <div>, not an <aside>: the copyright and disclaimer note is core footer content, not tangential. ?>
            <div class="max-w-md">
                <?php // SITE_NAME comes from includes/site-info.php, loaded by header.php, so the name is set in one place. ?>
                <?php
                // Printed copies only: where the page came from, because a printout goes out of date. Hidden on screen. Not on
                // pages kept out of search results (404s, previews), which have no address worth citing.
                ?>
                <?php if (!empty($canonicalPath) && empty($noindex)): ?>
                <p class="hidden print:block font-semibold">
                    Printed from <?= e(absoluteUrl($canonicalPath)) ?>. Figures change, so check the online page for the
                    current ones and the date each was checked.
                </p>
                <?php endif; ?>
                <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. Every figure is sourced and dated individually.</p>
                <?php
                // States plainly that this is an independent information site, not a
                // regulated firm, so no one mistakes it for a broker or adviser with a
                // similar name. Links to the full disclaimer for the detail.
                ?>
                <p class="opacity-70">
                    Independent information site. General information, not regulated financial advice.
                    <a href="/disclaimer/" class="link">Read the disclaimer</a>.
                </p>
            </div>
        </div>
    </footer>

</body>
</html>
