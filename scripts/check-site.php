<?php
/**
 * Checks the structure of every public page: headings, structured data, titles and descriptions, the skip link,
 * and that pages kept out of the sitemap are also kept out of search results. Free: it only fetches pages over
 * HTTP, so it needs no database access and no AI key, and it works the same on the Mac (MAMP) and the server.
 *
 * It exists because pages are added every week (the country drips and new drafts), and a template change can quietly
 * break something on all of them. Run it before pushing a template, header or schema change, and after a deploy.
 *
 * Usage, from the project root:
 *   php scripts/check-site.php                                  check MAMP (http://finance-fact-library:8888)
 *   php scripts/check-site.php --base=https://financefactlibrary.com    check the live site (read-only GET requests)
 *   php scripts/check-site.php --limit=10                       only the first 10 sitemap pages (a quick run)
 *   php scripts/check-site.php --verbose                        also list warnings page by page
 *
 * Against any site but the local MAMP one it waits before each request. Hostinger refuses more than 20 new database
 * connections a second, and an unpaced run from the server passed that: it reported HTTP 500 on 128 pages that were
 * fine (28 Dec 2026), and a visitor arriving then could get the same error. The pause adds about 90 seconds to a full run.
 *
 * Pages come from the site's own sitemap.xml plus the bare home page. Exit code 0 = no failures (warnings are
 * allowed), 1 = at least one failure, 2 = the sitemap could not be read.
 *
 * FAIL (must fix):  not HTTP 200, not exactly one h1, a skipped heading level (h2 then h4), no or invalid JSON-LD,
 *                   a JSON-LD reference that points nowhere, a relative URL in the JSON-LD, missing title or
 *                   description, a title over 65 or a description over 160 characters, a title or description shared
 *                   by two pages, a canonical that is not the page's own address, a sitemap page marked noindex,
 *                   no skip link or no <main id="main">, a subject page without its "Last updated" line, an unknown
 *                   address that does not show the branded 404 page, and a page linked from a country home that is
 *                   not in the sitemap but is not marked noindex (an empty category in a country mid-drip), and a country
 *                   on the home page that the Disclaimer or Privacy page has no line for, or that has any other detail
 *                   missing (name forms, sources, time zones, flag: see docs/new-country-checklist.md).
 *                   Site search: each search page must be 200, noindex with one h1, a search for a page's exact name (and a guide's and a term's)
 *                   must find that page, and a query of odd characters must not error.
 * WARN (worth a look): a title over 60 or a description under 70 characters, or a missing security header
 *                   (nosniff, Referrer-Policy, Permissions-Policy, HSTS; live https runs only).
 */

// Not an AI script and it loads none of the site's code, so there is no AI key to choose.

$options = getopt('', ['base:', 'limit:', 'verbose']);
$base = rtrim($options['base'] ?? 'http://finance-fact-library:8888', '/');
$limit = isset($options['limit']) ? max(1, (int) $options['limit']) : 0;
$verbose = isset($options['verbose']);
// Microseconds to wait before each page request (see the header comment). The local site has no connection limit.
$pauseMicros = parse_url($base, PHP_URL_HOST) === 'finance-fact-library' ? 0 : 150000;

/** GET a page. Returns [status, body]. Redirects are not followed: a page in the sitemap must answer 200 itself. */
function fetchPage(string $url): array
{
    global $pauseMicros;
    usleep($pauseMicros);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_ENCODING       => '', // accept gzip/brotli, as a browser does
        CURLOPT_USERAGENT      => 'FFL-site-check',
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$status, $body === false ? '' : (string) $body];
}

/** Parse HTML into a DOMXPath, quietly (the HTML5 tags are unknown to the parser, which is harmless). */
function loadXPath(string $html): DOMXPath
{
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    return new DOMXPath($dom);
}

/** All @id references (objects holding only an @id) anywhere in a decoded JSON-LD value. */
function jsonLdRefs($value): array
{
    $refs = [];
    if (is_array($value)) {
        if (count($value) === 1 && isset($value['@id'])) {
            $refs[] = $value['@id'];
        }
        foreach ($value as $v) {
            $refs = array_merge($refs, jsonLdRefs($v));
        }
    }
    return $refs;
}

function charCount(string $s): int
{
    return (int) preg_match_all('/./su', $s);
}

// ---------------------------------------------------------------- the list of pages

[$status, $sitemap] = fetchPage($base . '/sitemap.xml');
if ($status !== 200 || !preg_match_all('#<loc>([^<]+)</loc>#', $sitemap, $m)) {
    fwrite(STDERR, "Could not read $base/sitemap.xml (HTTP $status).\n");
    exit(2);
}
$paths = ['/'];
foreach ($m[1] as $loc) {
    $paths[] = parse_url(html_entity_decode($loc), PHP_URL_PATH) ?: '/';
}
$paths = array_values(array_unique($paths));
if ($limit) {
    $paths = array_slice($paths, 0, $limit);
}
$inSitemap = array_flip($paths);

$fails = [];  // [path => [messages]]
$warns = [];
$fail = function (string $path, string $msg) use (&$fails) { $fails[$path][] = $msg; };
$warn = function (string $path, string $msg) use (&$warns) { $warns[$path][] = $msg; };

$titles = [];       // title => [paths], to find duplicates
$descriptions = [];
$countryHomes = []; // bodies of the /xx/ pages, to find the links they carry

// ---------------------------------------------------------------- every page in the sitemap

foreach ($paths as $path) {
    [$status, $html] = fetchPage($base . $path);
    if ($status !== 200) {
        $fail($path, "HTTP $status (a sitemap page must answer 200)");
        continue;
    }
    $xp = loadXPath($html);
    if (preg_match('#^/[a-z]{2}/$#', $path)) {
        $countryHomes[$path] = $xp;
    }

    // Headings: exactly one h1, and no level skipped on the way down.
    $levels = [];
    foreach ($xp->query('//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]') as $h) {
        $levels[] = (int) $h->nodeName[1];
    }
    $h1s = count(array_filter($levels, fn($l) => $l === 1));
    if ($h1s !== 1) {
        $fail($path, "$h1s h1 elements (should be exactly 1)");
    }
    for ($i = 1; $i < count($levels); $i++) {
        if ($levels[$i] > $levels[$i - 1] + 1) {
            $fail($path, 'heading level skipped: h' . $levels[$i - 1] . ' then h' . $levels[$i]);
            break;
        }
    }

    // Title and description: present, within length, and (checked after the loop) unique.
    $title = trim($xp->evaluate('string(//title)'));
    $desc = trim($xp->evaluate('string(//meta[@name="description"]/@content)'));
    if ($title === '') {
        $fail($path, 'no <title>');
    } else {
        $titles[$title][] = $path;
        if (charCount($title) > 65) {
            $fail($path, 'title is ' . charCount($title) . ' characters (over 65)');
        } elseif (charCount($title) > 60) {
            $warn($path, 'title is ' . charCount($title) . ' characters (over 60)');
        }
    }
    if ($desc === '') {
        $fail($path, 'no meta description');
    } else {
        $descriptions[$desc][] = $path;
        if (charCount($desc) > 160) {
            $fail($path, 'description is ' . charCount($desc) . ' characters (over 160)');
        } elseif (charCount($desc) < 70) {
            $warn($path, 'description is ' . charCount($desc) . ' characters (under 70)');
        }
    }

    // Canonical must be this page's own address; a sitemap page must not be noindex.
    $canonical = trim($xp->evaluate('string(//link[@rel="canonical"]/@href)'));
    if ($canonical === '' || parse_url($canonical, PHP_URL_PATH) !== $path) {
        $fail($path, 'canonical is "' . $canonical . '", not this page');
    }
    if (stripos($xp->evaluate('string(//meta[@name="robots"]/@content)'), 'noindex') !== false) {
        $fail($path, 'marked noindex but listed in the sitemap');
    }

    // Accessibility basics: the skip link and the target it jumps to.
    if ($xp->query('//a[@href="#main"]')->length === 0 || $xp->query('//main[@id="main"]')->length === 0) {
        $fail($path, 'skip link or <main id="main"> missing');
    }

    // Structured data: one block, valid JSON, WebSite and Organization present, every reference resolves, absolute URLs.
    $blocks = $xp->query('//script[@type="application/ld+json"]');
    if ($blocks->length !== 1) {
        $fail($path, $blocks->length . ' JSON-LD blocks (should be 1)');
    } else {
        $raw = $blocks->item(0)->textContent;
        $data = json_decode($raw, true);
        if (!is_array($data) || !isset($data['@graph'])) {
            $fail($path, 'JSON-LD is not valid JSON with a @graph');
        } else {
            $ids = $types = [];
            foreach ($data['@graph'] as $node) {
                $types[] = $node['@type'] ?? '';
                if (isset($node['@id'])) {
                    $ids[$node['@id']] = true;
                }
            }
            if (!in_array('WebSite', $types, true) || !in_array('Organization', $types, true)) {
                $fail($path, 'JSON-LD lacks WebSite or Organization');
            }
            foreach (jsonLdRefs($data['@graph']) as $ref) {
                if (!isset($ids[$ref])) {
                    $fail($path, "JSON-LD refers to $ref, which is not in the graph");
                }
            }
            if (preg_match('#"(url|item)":"(?!https?://)#', $raw)) {
                $fail($path, 'JSON-LD has a relative url');
            }
        }
    }

    // Subject pages (four segments, /uk/category/subcategory/subject/) show when they were last updated.
    if (substr_count(trim($path, '/'), '/') === 3 && strpos($html, 'Last updated') === false) {
        $fail($path, 'no "Last updated" line');
    }
}

foreach (['title' => $titles, 'description' => $descriptions] as $kind => $seen) {
    foreach ($seen as $text => $where) {
        if (count($where) > 1) {
            foreach ($where as $p) {
                $fail($p, "same $kind as " . (count($where) - 1) . ' other page(s): "' . mb_substr($text, 0, 50) . '"');
            }
        }
    }
}

// ---------------------------------------------------------------- pages linked but not in the sitemap

// A category or subcategory with nothing published (a country mid-drip) is left out of the sitemap. It may still be
// linked from the menu, so Google can reach it: it must say noindex until it has a page.
$linked = [];
foreach ($countryHomes as $xp) {
    foreach ($xp->query('//a/@href') as $href) {
        $p = preg_replace('/[#?].*$/', '', $href->nodeValue);
        if ($p !== '' && $p[0] === '/' && substr($p, -1) === '/' && !isset($inSitemap[$p])
            && !preg_match('#^/(admin|assets)/#', $p)) {
            $linked[$p] = true;
        }
    }
}
if (!$limit) { // a --limit run does not see every page, so it cannot tell what is "not in the sitemap"
    foreach (array_keys($linked) as $p) {
        [$status, $html] = fetchPage($base . $p);
        if ($status === 200 && stripos(loadXPath($html)->evaluate('string(//meta[@name="robots"]/@content)'), 'noindex') === false) {
            $fail($p, 'linked from a country home, not in the sitemap, and not marked noindex');
        }
    }
}

// ---------------------------------------------------------------- Atom feeds

// Every country home advertises its feed (<link rel="alternate" type="application/atom+xml">). The feed must answer 200
// as Atom, be well-formed XML, have the required elements, and give every entry an id, a link and a date.
foreach ($countryHomes as $homePath => $xp) {
    $feedHref = trim($xp->evaluate('string(//link[@rel="alternate"][@type="application/atom+xml"]/@href)'));
    if ($feedHref === '') {
        $fail($homePath, 'no feed link (rel="alternate" type="application/atom+xml")');
        continue;
    }
    $feedPath = parse_url($feedHref, PHP_URL_PATH);
    [$status, $xml] = fetchPage($base . $feedPath);
    if ($status !== 200) {
        $fail($feedPath, "feed answered HTTP $status");
        continue;
    }
    libxml_use_internal_errors(true);
    $feed = simplexml_load_string($xml);
    libxml_clear_errors();
    if ($feed === false || $feed->getName() !== 'feed') {
        $fail($feedPath, 'feed is not well-formed Atom XML');
        continue;
    }
    foreach (['title', 'id', 'updated', 'author'] as $element) {
        if (!isset($feed->$element)) {
            $fail($feedPath, "feed has no <$element>");
        }
    }
    foreach ($feed->entry as $entry) {
        if (!isset($entry->title, $entry->id, $entry->updated, $entry->link)) {
            $fail($feedPath, 'an entry is missing its title, id, link or updated date');
            break;
        }
    }
}

// ---------------------------------------------------------------- the 404 page

$probe = '/check-site-' . bin2hex(random_bytes(4));
[$status, $html] = fetchPage($base . $probe);
if ($status !== 404 || strpos($html, 'Finance Fact Library') === false || stripos($html, 'Not found') === false) {
    $fail($probe, "an unknown address should show the site's own 404 page (got HTTP $status)");
}

// ---------------------------------------------------------------- site search
// Every country's search page and the all-countries one must answer 200, be noindex (so Google does not collect query
// pages) and have one h1. Then each country is searched for the exact name of one of its own pages (the first subject
// page in the sitemap for that country), which must come back as a result; a query of odd characters must not error.
$countryPrefixes = [];
foreach ($paths as $anyPath) {
    if (preg_match('#^/([a-z]{2})/#', $anyPath, $m)) {
        $countryPrefixes[$m[1]] = $m[1];
    }
}
$searchPages = ['/search/'];
foreach ($countryPrefixes as $prefix) {
    $searchPages[] = "/$prefix/search/";
}
foreach ($searchPages as $searchPath) {
    [$status, $html] = fetchPage($base . $searchPath);
    if ($status !== 200) {
        $fail($searchPath, "search page answered HTTP $status");
        continue;
    }
    $sxp = loadXPath($html);
    if (stripos($sxp->evaluate('string(//meta[@name="robots"]/@content)'), 'noindex') === false) {
        $fail($searchPath, 'search page must be noindex');
    }
    if ((int) $sxp->evaluate('count(//h1)') !== 1) {
        $fail($searchPath, 'search page must have exactly one h1');
    }
}
foreach ($countryPrefixes as $prefix) {
    foreach ($paths as $subjectPath) {
        // A subject page is /xx/category/subcategory/subject/ : four segments.
        if (strpos($subjectPath, "/$prefix/") === 0 && count(array_filter(explode('/', $subjectPath))) === 4) {
            [, $subjectHtml] = fetchPage($base . $subjectPath);
            $subjectName = trim(loadXPath($subjectHtml)->evaluate('string(//h1)'));
            [$status, $html] = fetchPage($base . "/$prefix/search/?q=" . rawurlencode($subjectName));
            if ($status !== 200 || strpos($html, 'href="' . $subjectPath . '"') === false) {
                $fail("/$prefix/search/", "searching for the exact page name \"$subjectName\" did not find $subjectPath");
            }
            break;
        }
    }
}
// Guides and glossary term pages: the first of each in the sitemap for a country must be found by its own heading.
foreach ($countryPrefixes as $prefix) {
    foreach (['guides', 'glossary'] as $section) {
        foreach ($paths as $entryPath) {
            if (preg_match("#^/$prefix/$section/[^/]+/$#", $entryPath)) {
                [, $entryHtml] = fetchPage($base . $entryPath);
                $entryName = trim(loadXPath($entryHtml)->evaluate('string(//h1)'));
                [$status, $html] = fetchPage($base . "/$prefix/search/?q=" . rawurlencode($entryName));
                if ($status !== 200 || strpos($html, 'href="' . $entryPath . '"') === false) {
                    $fail("/$prefix/search/", "searching for \"$entryName\" did not find $entryPath");
                }
                break;
            }
        }
    }
}
// No "<script>" in this probe: Hostinger's firewall (the CDN) answers 403 to that before the request reaches the site,
// which is protective and not a fault. Escaping of such input was tested by hand on MAMP (it is shown as text).
[$status] = fetchPage($base . '/uk/search/?q=' . rawurlencode('([[/\\*+?£%"\'&'));
if ($status !== 200) {
    $fail('/uk/search/', "a query of odd characters answered HTTP $status");
}

// ---------------------------------------------------------------- security headers
// Set in public/.htaccess. Checked on the home page, a real page and the 404 (the 404 is served by PHP, so this proves
// the headers reach error pages too). Only run against https addresses (the live site): MAMP's FastCGI drops these
// headers on PHP pages (even the long-standing ones), so a local run would only produce false warnings.
// A missing header is a warning (the site still works), not a failure.
$headerProbes = strpos($base, 'https://') === 0 ? ['/', $paths[1] ?? '/', $probe] : [];
foreach (array_unique($headerProbes) as $headerPath) {
    $ch = curl_init($base . $headerPath);
    curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_HEADER => true, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => 'FFL-site-check']);
    $rawHeaders = strtolower((string) curl_exec($ch));
    curl_close($ch);
    foreach (['x-content-type-options', 'referrer-policy', 'permissions-policy', 'strict-transport-security'] as $headerName) {
        if (strpos($rawHeaders, "\n$headerName:") === false) {
            $warn($headerPath, "missing the $headerName response header");
        }
    }
}

// ---------------------------------------------------------------- report

// Every country offered on "/" must have its line on the Disclaimer and Privacy pages (COUNTRY_WORDING in
// includes/functions.php), so a newly launched country can't be left out of either.
[, $homeBody] = fetchPage($base . '/');
preg_match_all('/data-country-choice="([a-z]{2})"/', $homeBody, $homeCountries);
// The home page also marks any country with details still missing (data-missing, from countryMissingDetails()).
preg_match_all('/data-country-suggest="([a-z]{2})" data-missing="([^"]+)"/', $homeBody, $incomplete, PREG_SET_ORDER);
foreach ($incomplete as [, $prefix, $missing]) {
    $fails['/'][] = "country '$prefix' is missing: $missing (see docs/new-country-checklist.md)";
}
foreach (['/disclaimer/', '/privacy/'] as $legalPath) {
    [, $legalBody] = fetchPage($base . $legalPath);
    foreach (array_unique($homeCountries[1]) as $prefix) {
        if (!str_contains($legalBody, 'data-country="' . $prefix . '"')) {
            $fails[$legalPath][] = "no line for country '$prefix' (add it to COUNTRY_WORDING in includes/functions.php)";
        }
    }
}

$total = count($paths);
echo "Checked $total pages at $base\n";
foreach ($fails as $path => $msgs) {
    foreach (array_unique($msgs) as $msg) {
        echo "FAIL  $path  $msg\n";
    }
}
if ($verbose) {
    foreach ($warns as $path => $msgs) {
        foreach (array_unique($msgs) as $msg) {
            echo "warn  $path  $msg\n";
        }
    }
}
$failPages = count($fails);
$warnCount = array_sum(array_map('count', $warns));
echo $failPages === 0 ? "No failures" : "$failPages page(s) with failures";
echo ", $warnCount warning(s)" . ($warnCount && !$verbose ? ' (use --verbose to list them)' : '') . ".\n";
exit($failPages === 0 ? 0 : 1);
