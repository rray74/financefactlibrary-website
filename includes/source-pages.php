<?php
/**
 * Reading official source pages as plain text.
 *
 * Used by scripts/check-sources.php (is each figure still on its page?)
 * and by the editor's AI text check in includes/text-checks.php (does the
 * page's text agree with its sources?). Moved here unchanged from
 * check-sources.php so both read pages the same way.
 */

/** Sources handled by another job, or not readable as a page (a database). */
const SKIP_SOURCE_URLS = ['https://www.bankofengland.co.uk/boeapps/database/'];

/**
 * Sources the daily source check (check-sources.php) leaves alone until a date, because the site is
 * refusing it: url => the first day (YYYY-MM-DD) they are checked again. Only for pages no figure cites,
 * which a dated note on a figure cannot park. The date makes sure the skip cannot be forgotten.
 * revenue.scot: HTTP 429 on every request since 25 Dec 2026, from the Mac and the server.
 */
const SKIP_SOURCE_URLS_UNTIL = [
    'https://revenue.scot/taxes/land-buildings-transaction-tax' => '2027-01-31',
    'https://revenue.scot/taxes/land-buildings-transaction-tax/residential-property' => '2027-01-31',
    'https://revenue.scot/taxes/land-buildings-transaction-tax/additional-dwelling-supplement-ads' => '2027-01-31',
];

/**
 * The headers a desktop browser sends when you open a page by typing its address.
 * Some sites refuse a request without them: on 4 November 2026 the ATO answered 403
 * (Akamai), and Services Australia and the Fair Work Ombudsman reset the connection,
 * to the plain request, while all three answered normally once these were added. They
 * are sent only after a plain request has failed (see fetchPageText()). The
 * diagnostic scripts/check-source-access.php shows which sources need them.
 */
const SOURCE_BROWSER_HEADERS = [
    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
    'Accept-Language: en-AU,en;q=0.9',
    'Upgrade-Insecure-Requests: 1',
    'Sec-Fetch-Dest: document',
    'Sec-Fetch-Mode: navigate',
    'Sec-Fetch-Site: none',
    'Sec-Fetch-User: ?1',
    'Cache-Control: max-age=0',
];

/**
 * Thrown when a site cannot be read for a reason that is the SITE's, not the page's, and that usually lasts days:
 * its firewall answered with a block page instead of the real page (Incapsula, the service in front of
 * tenancy.govt.nz, did this to the server from 8 Dec 2026), or the whole site is down (HTTP 502, 503 or 504: ird.govt.nz
 * showed "offline for maintenance" with a 503 on every page on 11 Dec 2026). It is told apart from an ordinary failed
 * read so the source check can record it as "blocked": retrying does not help, and it is not worth an alert straight
 * away (see loadAttentionFacts()). The name says "blocked" because the database value is 'blocked'; the message says which.
 */
/** Sites that get a 2-second pause between requests instead of 1 (their firewall treats a faster run as a burst). */
const SOURCE_SLOW_HOSTS = ['www.tenancy.govt.nz', 'tenancy.govt.nz'];

/**
 * Sites with their own pause, in seconds, between requests (checked before SOURCE_SLOW_HOSTS).
 * gov.ie (18 Dec 2026): its firewall answers HTTP 405 once a run has asked for about 15 pages at one a second. A hand
 * test from the server read the 25 gov.ie sources at one a second: pages 1 to 15 answered 200 and pages 16 to 25 all
 * answered 405; the same 25 at six seconds apart answered 200 each time (the first one was still refused, because the
 * server had only just been throttled). The 07:30 source check was hitting that limit every night, giving up on the
 * site after three refusals (HOST_STRIKES_LIMIT in scripts/check-sources.php) and leaving six pages, 40 figures, under
 * "Couldn't be checked". About 25 pages at six seconds add roughly two minutes to the run.
 */
const SOURCE_HOST_GAPS = ['www.gov.ie' => 6.0, 'gov.ie' => 6.0];

class SourceBlockedException extends RuntimeException
{
}

/**
 * One download. Returns [body or false, HTTP status (0 if none), curl's error text].
 * The user agent names this site; $browserHeaders adds SOURCE_BROWSER_HEADERS.
 */
function fetchOverHttp(string $url, bool $browserHeaders): array
{
    $curl = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_ENCODING       => '',
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) '
            . 'Chrome/124.0 Safari/537.36 (financefactlibrary.com data check)',
    ];
    if ($browserHeaders) {
        $options[CURLOPT_HTTPHEADER] = SOURCE_BROWSER_HEADERS;
    }
    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    return [$body, $status, $error];
}

/**
 * Download a page and reduce it to plain text: scripts, styles and tags
 * removed, entities decoded, whitespace collapsed, and thousands
 * separators taken out of numbers so "£12,570" reads as "£12570".
 *
 * A page that comes back with almost no text is asked for once more after 3 seconds (see the end of the function).
 *
 * For testing without internet access, set FF_TEST_FETCH_DIR to a folder
 * of saved pages named md5(url).html.
 */
function fetchPageText(string $url, bool $isRetry = false): string
{
    $testDir = getenv('FF_TEST_FETCH_DIR');
    if ($testDir) {
        $html = @file_get_contents(rtrim($testDir, '/') . '/' . md5($url) . '.html');
        if ($html === false) {
            throw new RuntimeException('no saved test page');
        }
    } else {
        // Hosts that refused the plain request and then answered once browser headers
        // were added, remembered for the rest of this run so that a source check which
        // reads seven pages from one site asks for the first page twice and the other
        // six once. (A static variable lasts as long as the PHP process.)
        static $needsBrowserHeaders = [];
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        // Wait between requests to the same site, so a run that reads many pages from one site does not look like a
        // burst to its firewall. One second is the pace the daily source check always used (11 to 22 minutes for the run
        // up to 7 Dec 2026). Two seconds, for every site, was added on 8 Dec for tenancy.govt.nz and doubled the time
        // of a run in which 678 of 899 sources follow another page of the same site: it reached the 30-minute cron
        // limit (killed 12 Dec, stopped at the 25-minute budget 13 Dec). So only the sites that need it get two seconds.
        static $lastRequestAt = [];
        $minGap = SOURCE_HOST_GAPS[$host] ?? (in_array($host, SOURCE_SLOW_HOSTS, true) ? 2.0 : 1.0);
        if (isset($lastRequestAt[$host])) {
            $wait = $minGap - (microtime(true) - $lastRequestAt[$host]);
            if ($wait > 0) {
                usleep((int) ($wait * 1000000));
            }
        }
        $lastRequestAt[$host] = microtime(true);

        [$html, $status, $error] = fetchOverHttp($url, isset($needsBrowserHeaders[$host]));

        // Refused outright (403), or no proper answer at all (status 0: for example the
        // HTTP/2 "stream reset" that the Services Australia and Fair Work Ombudsman sites
        // answer a bare request with). Try once more the way a browser asks. The user
        // agent stays the one above, so the site is still told who is asking. If the
        // retry fails too (the Fair Work Commission sits behind a JavaScript challenge),
        // the first attempt's answer is the one reported.
        if (($html === false || $status !== 200) && ($status === 403 || $status === 0) && !isset($needsBrowserHeaders[$host])) {
            [$retryHtml, $retryStatus, $retryError] = fetchOverHttp($url, true);
            if ($retryHtml !== false && $retryStatus === 200) {
                $needsBrowserHeaders[$host] = true;
                [$html, $status, $error] = [$retryHtml, $retryStatus, $retryError];
            }
        }

        // A site that is down answers every page with 502, 503 or 504. That is the site's outage (often planned
        // maintenance), not a problem with one page, so it is recorded like a block and given the same grace period.
        if (in_array($status, [502, 503, 504], true)) {
            throw new SourceBlockedException("site unavailable (HTTP $status)");
        }
        // HTTP 405 (Method Not Allowed) on a plain page read is never the page's fault: it is the site's CDN or firewall
        // refusing the request. gov.ie did this on 14 Dec 2026 for 7 pages at the 07:30 run (all read fine by hand and from
        // the server minutes later), which turned the whole job red. Treated like a block, so it waits in "Couldn't be
        // checked" and only reaches Needs a look if it lasts the 14 days.
        if ($status === 405) {
            throw new SourceBlockedException("refused by the site's firewall or CDN (HTTP 405)");
        }
        if ($html === false || $status !== 200) {
            throw new RuntimeException("HTTP $status $error");
        }
        // A firewall's block page is a short 200 answer that names the firewall (Incapsula says "Request
        // unsuccessful. Incapsula incident ID: ...", or sends a small page that loads /_Incapsula_Resource).
        if (strlen($html) < 3000 && stripos($html, 'Incapsula') !== false) {
            $lastRequestAt[$host] = microtime(true);
            throw new SourceBlockedException("blocked by the site's firewall (Incapsula)");
        }
    }

    $html = preg_replace('#<(script|style|noscript)\b[^>]*>.*?</\1>#is', ' ', $html);
    // Keep table cells and blocks apart, so numbers in neighbouring cells don't run together.
    $html = preg_replace('#<(/?)(td|th|tr|p|li|div|br|h\d)\b[^>]*>#i', ' ', $html);
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // preg_replace() gives null for bytes that aren't valid UTF-8 (a PDF). Carry on with no text, so it is reported below.
    $text = preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? '';

    // 12,570 -> 12570 (repeat for numbers with several separators, like 1,073,100).
    do {
        $before = $text;
        $text = preg_replace('/(\d),(\d{3})(?!\d)/', '$1$2', $text);
    } while ($text !== $before);

    if (strlen(trim($text)) < 200) {
        // tenancy.govt.nz answered 35 requests in a row with a page that had no text at 07:32 to 07:48 on
        // 8 Dec 2026, and the same pages read fine minutes later. So try once more after a short pause
        // before calling it a failure. (Not in test mode, where the saved page cannot change.)
        if (!$isRetry && !$testDir) {
            sleep(3);
            return fetchPageText($url, true);
        }
        // Say when it is a PDF: this reader only reads web pages, so trying again later won't help.
        throw new RuntimeException(str_starts_with($html, '%PDF') ? 'it is a PDF, which cannot be read' : 'page came back almost empty');
    }

    return $text;
}

/**
 * The fingerprint of a source page's text: what sources.content_hash holds and what a text check
 * records, so that check-page-text.php can tell when a page has changed since a check.
 *
 * Both places MUST use this function. A page can carry text that changes on every visit and is
 * nothing to do with its content, and that made every fetch a "change": the Revenue Scotland
 * residential property page has a feedback form with a random maths question ("Math question
 * (12 + 3 =)"), so Scottish LBTT went back into the nightly check queue the morning after each
 * check (found 1 Dec 2026). A sum like "(12 + 3 =)" is taken out before hashing. A page with no
 * such text hashes exactly as it did before, so nothing else is rechecked because of this.
 */
function sourceFingerprint(string $text): string
{
    $text = preg_replace('/\(\s*\d+\s*[+\-\x{2212}\x{00D7}*x]\s*\d+\s*=\s*\)/u', '()', $text) ?? $text;
    return hash('sha256', $text);
}

/**
 * The reference sources of a page: official pages that support its TEXT but that no figure card
 * cites (migration 030, scripts/import-reference-sources.php). Returns rows with url, publisher
 * and note, in the order they were added. Returns an empty list, and never fails, if the table
 * does not exist yet, so code that uses this can be deployed before the migration is run.
 */
function getReferenceSourcesForSubject(int $subjectId): array
{
    if ($subjectId <= 0) {
        return [];
    }
    $pdo = null;
    try {
        $pdo = getDbConnection();
    } catch (Throwable $e) {
        return [];
    }
    // excerpt_from (migration 031) says where to start reading a long page. A database that has not
    // run 031 yet has no such column, so fall back to the query without it.
    foreach (['r.excerpt_from', 'NULL'] as $excerptColumn) {
        try {
            $stmt = $pdo->prepare(
                "SELECT src.url, src.publisher, r.note, $excerptColumn AS excerpt_from
                 FROM subject_reference_sources r
                 JOIN sources src ON src.id = r.source_id
                 WHERE r.subject_id = :id
                 ORDER BY r.created_at, src.id"
            );
            $stmt->execute(['id' => $subjectId]);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            // Try the next form of the query.
        }
    }
    return [];
}

/**
 * The part of a page's text to use when a reference source says where to start reading
 * (excerpt_from, migration 031): from a little before the first place the phrase appears,
 * ignoring capitals and spacing. Returns the text unchanged if no phrase is given or it is not
 * found, so a changed page can never make a source silently read nothing.
 */
function textFromExcerpt(string $text, ?string $excerptFrom): string
{
    $phrase = trim(preg_replace('/\s+/u', ' ', (string) $excerptFrom));
    if ($phrase === '') {
        return $text;
    }
    $position = mb_stripos($text, $phrase);
    if ($position === false) {
        return $text;
    }
    return mb_substr($text, max(0, $position - 300));
}

/**
 * Read the source pages that a page's figures cite, once each, plus the page's reference
 * sources (see getReferenceSourcesForSubject()) when $subjectId is given.
 *
 * Used by the AI check (so it can compare the text with them) and the near-copy check.
 * Pages handled by other jobs (SKIP_SOURCE_URLS) are left out. A page that
 * can't be read is reported, not fatal.
 *
 * $facts  facts with source_url and source_name (as getAdminFactsForSubject()
 *         returns them); only published ones should be passed in
 * $maxCharsEach  each page is cut to this many characters
 * $subjectId  the page the facts belong to. When given, its reference sources are read too, so
 *         text that rests on an official page no card cites is checked against that page. A
 *         page that is both a card source and a reference source is read once.
 *
 * Returns:
 *   sources  url => ['name', 'url', 'read' => bool, 'error', 'hash', 'reference' => bool], where
 *            hash is the fingerprint check-sources.php also stores in
 *            sources.content_hash, so a later change to the page shows
 *   texts    url => the page's text, for the pages that were read
 */
function readSourcePagesForFacts(array $facts, int $maxCharsEach = 50000, int $subjectId = 0): array
{
    $sources = [];
    $texts = [];

    // The pages to read: each card's source, then the page's reference sources.
    $toRead = [];
    foreach ($facts as $fact) {
        $toRead[] = [$fact['source_url'] ?? null, $fact['source_name'] ?? null, false, null];
    }
    foreach (getReferenceSourcesForSubject($subjectId) as $reference) {
        $toRead[] = [$reference['url'], $reference['publisher'], true, $reference['excerpt_from'] ?? null];
    }

    foreach ($toRead as [$url, $name, $isReference, $excerptFrom]) {
        if (!$url || isset($sources[$url]) || in_array($url, SKIP_SOURCE_URLS, true)) {
            continue;
        }
        $sources[$url] = ['name' => $name ?: $url, 'url' => $url, 'read' => false, 'error' => null, 'hash' => null, 'reference' => $isReference];
        try {
            $text = fetchPageText($url);
            $sources[$url]['hash'] = sourceFingerprint($text); // of the whole page, whatever part is used
            $used = textFromExcerpt($text, $excerptFrom);
            $texts[$url] = preg_match('/^.{0,' . $maxCharsEach . '}/su', $used, $m) ? $m[0] : $used;
            $sources[$url]['read'] = true;
        } catch (Throwable $e) {
            $sources[$url]['error'] = $e->getMessage();
        }
    }
    return ['sources' => $sources, 'texts' => $texts];
}
