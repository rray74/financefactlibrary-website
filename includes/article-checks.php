<?php
/**
 * The nightly AI check for articles (guides). Added 8 Dec 2026 (migration 058). Plan: docs/nightly-checks.md, section 11.
 *
 * It mirrors the page check (includes/text-checks.php aiTextCheck(), includes/check-queue.php) so an article that quotes
 * live figures is re-read against its sources the same way a fact page is: a wording and completeness check, not a figure
 * check (every figure in an article is a {fact:key} placeholder, so it cannot go stale on its own). It changes no text.
 *
 * What is checked: an article's title, summary, body, meta title and meta description, with the placeholders filled in,
 * against the pages in its source list and the sources of the facts it uses. Findings use the same kinds as the page check
 * (TEXT_CHECK_KINDS) and the same reply format, so salvageCheckFindings() and the near-copy check are reused as they are.
 *
 * WHICH ARTICLES ARE IN THE QUEUE: published, reviewed by a person (reviewed_at), in a country that is switched on. An
 * article that is reviewed but not yet released by the drip IS checked: the cheapest time to fix one is before it is public.
 * The reasons and the order are the page queue's (never checked, text changed, a source changed, 90 days), with articles
 * waiting for release taken before ones already live.
 *
 * HANDLED works as for pages: scripts/mark-check-handled.php --article=slug records that a check's findings were dealt with,
 * so a fix does not put the article back in the queue.
 *
 * Needs text-checks.php (aiTextCheck's helpers), check-queue.php (the constants), source-pages.php and articles.php.
 */

require_once __DIR__ . '/text-checks.php';
require_once __DIR__ . '/check-queue.php';
require_once __DIR__ . '/articles.php';

/** The article fields that are checked, with the labels used in the request and on the admin page. */
const ARTICLE_TEXT_FIELD_LABELS = [
    'title'            => 'Title',
    'summary'          => 'Summary',
    'body'             => 'Body',
    'meta_title'       => 'Meta title',
    'meta_description' => 'Meta description',
];

/**
 * Near-copy matches below this share of words are not reported for articles. The page check reports from 60%
 * (CLOSE_COPY_THRESHOLD). Articles were accepted by a person with a few matches in the 60s, where a sentence has to state a
 * rule in much the same words, so reporting them every night would only repeat what was accepted. 70% and over still is.
 */
const ARTICLE_CLOSE_COPY_MIN_SCORE = 0.70;

/** Articles checked each night: the saved setting (app_settings), else this default. Raise it on /admin/checks.php later. */
const ARTICLE_CHECKS_PER_NIGHT_SETTING = 'nightly_article_checks_per_run';
const ARTICLE_CHECKS_PER_NIGHT_DEFAULT = 1;
const ARTICLE_CHECKS_PER_NIGHT_MAX = 10;

/** How many articles one night's run may check (0 leaves articles out). They count within the nightly number for pages. */
function getArticleChecksPerNight(PDO $pdo): int
{
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = :k');
        $stmt->execute(['k' => ARTICLE_CHECKS_PER_NIGHT_SETTING]);
        $saved = $stmt->fetchColumn();
        if ($saved !== false && ctype_digit((string) $saved)) {
            return min(ARTICLE_CHECKS_PER_NIGHT_MAX, (int) $saved);
        }
    } catch (Throwable $e) {
        // no settings table: use the default
    }
    return ARTICLE_CHECKS_PER_NIGHT_DEFAULT;
}

function setArticleChecksPerNight(PDO $pdo, int $n): void
{
    if ($n < 0 || $n > ARTICLE_CHECKS_PER_NIGHT_MAX) {
        throw new InvalidArgumentException('The number of articles a night must be between 0 and ' . ARTICLE_CHECKS_PER_NIGHT_MAX . '.');
    }
    $pdo->prepare(
        'INSERT INTO app_settings (setting_key, setting_value) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    )->execute(['k' => ARTICLE_CHECKS_PER_NIGHT_SETTING, 'v' => (string) $n]);
}

/** Why an article is in the queue. Same keys as PAGE_TEXT_CHECK_REASONS. */
const ARTICLE_TEXT_CHECK_REASONS = PAGE_TEXT_CHECK_REASONS;

/** Fingerprint of the checked fields, whitespace ignored, so a stored check can be matched to the text it read. */
function articleCheckHash(array $fields): string
{
    $normalised = [];
    foreach (array_keys(ARTICLE_TEXT_FIELD_LABELS) as $field) {
        $normalised[$field] = trim(preg_replace('/\s+/u', ' ', (string) ($fields[$field] ?? '')));
    }
    return hash('sha256', json_encode($normalised, JSON_UNESCAPED_UNICODE));
}

/** The checked fields of an article row. */
function articleCheckFields(array $article): array
{
    $fields = [];
    foreach (array_keys(ARTICLE_TEXT_FIELD_LABELS) as $field) {
        $fields[$field] = (string) ($article[$field] ?? '');
    }
    return $fields;
}

/** The latest stored check of an article, with findings and sources decoded, or null. */
function getArticleTextCheck(int $articleId): ?array
{
    $stmt = getDbConnection()->prepare('SELECT * FROM article_text_checks WHERE article_id = :id');
    $stmt->execute(['id' => $articleId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['findings'] = json_decode((string) $row['findings'], true) ?: [];
    $row['sources'] = json_decode((string) $row['sources'], true) ?: [];
    return $row;
}

function saveArticleTextCheck(PDO $pdo, int $articleId, array $result, string $textHash): void
{
    $pdo->prepare(
        'REPLACE INTO article_text_checks (article_id, text_hash, findings, sources, dropped, model, checked_at)
         VALUES (:id, :hash, :findings, :sources, :dropped, :model, NOW())'
    )->execute([
        'id'       => $articleId,
        'hash'     => $textHash,
        'findings' => json_encode($result['findings'], JSON_UNESCAPED_UNICODE),
        'sources'  => json_encode($result['sources'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'dropped'  => (int) $result['dropped'],
        'model'    => defined('ANTHROPIC_MODEL') ? ANTHROPIC_MODEL : null,
    ]);
}

/**
 * Record that an article's latest check has been dealt with ('fixed' or 'no_change'), storing the fingerprint of its text as
 * it is now. Returns the number of findings the check had, or throws if the article has never been checked.
 */
function markArticleCheckHandled(PDO $pdo, int $articleId, string $outcome, string $note, string $by = 'claude-code'): int
{
    if (!in_array($outcome, ['fixed', 'no_change'], true)) {
        throw new InvalidArgumentException("Outcome must be 'fixed' or 'no_change'.");
    }
    $stmt = $pdo->prepare('SELECT title, summary, body, meta_title, meta_description FROM article_templates WHERE id = :id');
    $stmt->execute(['id' => $articleId]);
    $fields = $stmt->fetch();
    $check = getArticleTextCheck($articleId);
    if (!$fields || !$check) {
        throw new RuntimeException('That article has no stored check to answer.');
    }
    $pdo->prepare(
        'REPLACE INTO article_check_handled (article_id, handled_hash, check_checked_at, outcome, note, handled_by)
         VALUES (:id, :hash, :checked, :outcome, :note, :by)'
    )->execute([
        'id'      => $articleId,
        'hash'    => articleCheckHash($fields),
        'checked' => $check['checked_at'],
        'outcome' => $outcome,
        'note'    => $note === '' ? null : mb_substr($note, 0, 500),
        'by'      => $by,
    ]);
    return count($check['findings']);
}

/**
 * The published facts an article's placeholders point at, in the order the body first uses them (getFactsByKeys() returns
 * published facts only).
 */
function articleCheckFacts(array $article): array
{
    $keys = articleFactKeys($article['body'] . ' ' . $article['meta_title'] . ' ' . $article['meta_description']);
    return $keys ? getFactsByKeys($keys) : [];
}

/**
 * The queue. Returns:
 *   due      articles to check, in the order the run takes them. Each row is the article's columns plus country_code,
 *            country_name, country_prefix, fields, reason, group, released (bool)
 *   waiting  checked articles whose text still matches the check, with findings not yet handled (+ check)
 *   handled  the 25 most recently handled articles
 *   total    how many articles are in the queue's scope (reviewed, published, country switched on)
 */
function getArticleCheckQueue(PDO $pdo): array
{
    $articles = $pdo->query(
        "SELECT a.*, j.code AS country_code, j.name AS country_name, j.url_prefix AS country_prefix
         FROM article_templates a JOIN jurisdictions j ON j.id = a.jurisdiction_id AND j.is_active = 1
         WHERE a.status = 'published' AND a.reviewed_at IS NOT NULL AND TRIM(a.body) <> ''
         ORDER BY a.id"
    )->fetchAll();

    $sourceHashes = $pdo->query('SELECT url, content_hash FROM sources WHERE content_hash IS NOT NULL')->fetchAll(PDO::FETCH_KEY_PAIR);
    $handledBy = [];
    foreach ($pdo->query('SELECT * FROM article_check_handled')->fetchAll() as $row) {
        $handledBy[(int) $row['article_id']] = $row;
    }

    $due = [];
    $waiting = [];
    foreach ($articles as $article) {
        $fields = articleCheckFields($article);
        $hash = articleCheckHash($fields);
        $check = getArticleTextCheck((int) $article['id']);
        $handled = $handledBy[(int) $article['id']] ?? null;
        $isHandled = $check && $handled
            && $handled['check_checked_at'] === $check['checked_at']
            && $handled['handled_hash'] === $hash;

        $reason = null;
        if (!$check) {
            $reason = 'never_checked';
        } elseif ($check['text_hash'] !== $hash && !$isHandled) {
            $reason = 'text_changed';
        } else {
            foreach ($check['sources'] as $source) {
                if (!empty($source['hash']) && isset($sourceHashes[$source['url']])
                    && $sourceHashes[$source['url']] !== $source['hash']) {
                    $reason = 'source_changed';
                    break;
                }
            }
            if ($reason === null && strtotime($check['checked_at']) < time() - PAGE_TEXT_CHECK_MAX_AGE_DAYS * 86400) {
                $reason = 'due';
            }
        }

        $released = $article['released_at'] !== null;
        if ($reason !== null) {
            // Same order as pages: a changed source, then an edit, then never checked, then the 90 day recheck.
            // Within never checked, articles still waiting for release come first (cheapest to fix before they are public).
            $group = ['source_changed' => 0, 'text_changed' => 1, 'never_checked' => $released ? 3 : 2, 'due' => 5][$reason];
            $due[] = $article + ['fields' => $fields, 'reason' => $reason, 'group' => $group, 'released' => $released];
        } elseif ($check && $check['text_hash'] === $hash && $check['findings'] && !$isHandled) {
            $waiting[] = $article + ['check' => $check, 'released' => $released];
        }
    }

    usort($due, fn($a, $b) => [$a['group'], $a['id']] <=> [$b['group'], $b['id']]);
    usort($waiting, fn($a, $b) => strcmp($a['check']['checked_at'], $b['check']['checked_at']));

    $handledRows = $pdo->query(
        "SELECT h.*, a.title, a.slug, j.code AS country_code
         FROM article_check_handled h JOIN article_templates a ON a.id = h.article_id
         JOIN jurisdictions j ON j.id = a.jurisdiction_id
         ORDER BY h.handled_at DESC LIMIT 25"
    )->fetchAll();

    return ['due' => $due, 'waiting' => $waiting, 'handled' => $handledRows, 'total' => count($articles)];
}

/**
 * The standing instructions for the article check: the page check's job, adapted to articles, then the house style (core.md,
 * the country file, lessons.md) and the article house style (articles.md).
 */
function articleCheckInstructions(string $countryPrefix): string
{
    $job = <<<'TXT'
You check an article (a guide or explainer) on Finance Fact Library, a personal finance website that publishes official figures. An article goes further into one topic than a fact page can. You're given the article's title, summary, body, meta title and meta description with the figures filled in, the figures it uses, and the text of the official source pages it rests on.

Work through the body ONE HEADING AT A TIME. For each section ask:
1. Is the heading true of the text under it, and of the sources? A heading that states or implies something the text then qualifies is wrong.
2. Does the text state anything the sources contradict or don't support, including any count or total (such as "two rates" when a source lists four), any period, age or condition?
3. Is any rule or point stated again in another section?
4. Does the section earn its place under the house style?
Then check the title, summary and meta fields the same way: does the first paragraph really answer the question the title asks, and is anything in the meta description more than the article says? Finally compare the whole body with the sources for exceptions, conditions and "what does not count" points that the sources state but the text leaves out or gets wrong, and check that a limit stated at the start (one country, one region, one type of tenancy) is not contradicted later.

Report only real problems, most serious first, at most 12 in all. Report problems of fact before problems of style. Kinds:
- contradicts_source: a statement the source pages contradict.
- contradicts_figure: a statement that conflicts with the article's figures or their notes.
- likely_wrong: a statement the sources don't cover that you have good reason to think is wrong or out of date. Say what is correct and why. Don't report a statement just because the sources don't mention it. Your own knowledge may be older than the sources and the figures: where they disagree with what you know, they win.
- missing_region: a rule stated as applying across the whole country when part of it (for example Scotland, Wales or Northern Ireland in the UK) has different rules. Only report it where the sources or the figures show a regional difference.
- missing_exception: an exception, condition or "what does not count" point that the sources state and the text leaves out or states in a misleading way. Quote the sentence the omission affects.
- heading_mismatch: a heading that is false, or overstated, given the text under it or the sources.
- duplicated: a rule or point already made in another section. Quote the second place it appears.
- unneeded_section: a section the house style says to leave out, or one that adds nothing.
- house_style: a clear breach of the house style (including its numbered lessons and the article house style) that none of the kinds above covers.
- advice: text telling the reader what to do, or recommending products or providers.

Every {fact:...} and {tax_year} placeholder in the text has been replaced by its current value before you read it, so you CANNOT tell a typed figure from a placeholder. Never report that a figure, rate or year is typed, hard-coded or "should be a placeholder": a program checks that on the original text.

Don't report matters of taste: tone, word choice, length or formatting that the house style doesn't mention. Do not report that the article is shorter or longer than a target. A table is plain text columns: treat each row as a sentence. Figures you worked out yourself from the given figures are fine if the working is right; report them as contradicts_figure if it's wrong. In the source text, thousands separators have been removed (12570 means 12,570).

For each problem, give the field (title, summary, body, meta_title or meta_description), quote the exact words from the field, copied character for character, at most 25 words, and say what is wrong. For a heading, quote its words without the leading # characters.

Reply with JSON only, no other text:
{"findings": [{"field": "body", "kind": "likely_wrong", "quote": "...", "problem": "..."}]}
or {"findings": []} if there are no problems.

The house style follows: the core rules, the country's rules, the numbered lessons from past edits (L1, L2 and so on), then the article rules. Judge the text against them, and when a text breaks a lesson, give its number.

TXT;

    $articleStyle = is_readable(__DIR__ . '/../docs/house-style/articles.md')
        ? "\n\n" . file_get_contents(__DIR__ . '/../docs/house-style/articles.md') : '';
    return $job . houseStyleText($countryPrefix) . $articleStyle;
}

/** The request for one article: what it is, its figures, its text and its sources. */
function articleCheckRequest(array $article, array $facts, array $filled, array $sources, array $sourceTexts): string
{
    $lines = [];
    foreach ($facts as $fact) {
        $context = $fact['context_override'] ?? $fact['context'];
        $line = '- ' . $fact['label'] . ': ' . formatFactValue($fact);
        if (isRegionalFact($fact)) {
            $line .= ' (applies in ' . $fact['jurisdiction_name'] . ')';
        }
        if ($fact['tax_year']) {
            $line .= ', tax year ' . $fact['tax_year'];
        }
        if ($context) {
            $line .= "\n  note: " . $context;
        }
        $lines[] = $line;
    }

    $text = '';
    foreach (ARTICLE_TEXT_FIELD_LABELS as $field => $label) {
        $text .= "\n<$field>\n" . ($filled[$field] !== '' ? $filled[$field] : '(empty)') . "\n</$field>\n";
    }

    $sourceBlock = '';
    foreach ($sources as $url => $source) {
        $sourceBlock .= $source['read']
            ? "\n<source name=\"" . $source['name'] . "\" url=\"$url\">\n" . $sourceTexts[$url] . "\n</source>\n"
            : "\n(Source {$source['name']}, $url, could not be read: {$source['error']})\n";
    }

    return "Article: {$article['title']}\n"
        . "Country: {$article['country_name']}\n"
        . 'Today: ' . date('j F Y') . "\n"
        . "\nFigures the article uses:\n" . ($lines ? implode("\n", $lines) : '(none)') . "\n"
        . "\nThe article's text:\n" . $text
        . "\nSource pages:\n" . ($sourceBlock !== '' ? $sourceBlock : "(none)\n");
}

/**
 * Check an article against its sources. $article is a row from getArticleCheckQueue() (it needs country_code, country_name
 * and country_prefix as well as the article's own columns). Returns findings, sources and dropped, as aiTextCheck() does.
 * PAID: one AI call. Never run it in bulk without asking.
 */
function aiArticleCheck(array $article): array
{
    $facts = articleCheckFacts($article);
    $countryCode = (string) $article['country_code'];

    $filled = [];
    foreach (ARTICLE_TEXT_FIELD_LABELS as $field => $label) {
        $filled[$field] = (string) fillPlaceholders((string) ($article[$field] ?? ''), $countryCode, $facts);
    }
    if (trim($filled['body']) === '') {
        throw new RuntimeException('There is no text to check yet.');
    }

    // The pages to read: the article's own source list, then the source of each fact it uses. readSourcePagesForFacts()
    // reads whatever 'source_url' / 'source_name' pairs it is given and keeps each page's fingerprint.
    $toRead = [];
    foreach (parseArticleSources($article['source_list'] ?? '') as [$name, $url]) {
        $toRead[] = ['source_url' => $url, 'source_name' => $name];
    }
    foreach ($facts as $fact) {
        $toRead[] = ['source_url' => $fact['source_url'] ?? null, 'source_name' => $fact['source_name'] ?? null];
    }
    $read = readSourcePagesForFacts($toRead, TEXT_CHECK_SOURCE_CHARACTERS, 0);
    $sources = $read['sources'];
    $sourceTexts = $read['texts'];

    // Ask, and read the reply, exactly as aiTextCheck() does (two tries; a broken reply is salvaged).
    $data = null;
    $reply = '';
    $stop = '';
    for ($attempt = 1; $attempt <= 2 && $data === null; $attempt++) {
        $reply = callClaude(
            articleCheckInstructions((string) $article['country_prefix']),
            articleCheckRequest($article, $facts, $filled, $sources, $sourceTexts),
            TEXT_CHECK_MAX_TOKENS
        );
        $stop = (string) (claudeLastCallInfo()['stop_reason'] ?? '');
        $start = strpos($reply, '{');
        $end = strrpos($reply, '}');
        $parsed = ($start !== false && $end > $start) ? json_decode(substr($reply, $start, $end - $start + 1), true) : null;
        if (is_array($parsed) && isset($parsed['findings']) && is_array($parsed['findings'])) {
            $data = $parsed;
        } elseif ($items = salvageCheckFindings($reply)) {
            $data = ['findings' => $items];
        }
    }
    if ($data === null) {
        throw new RuntimeException('The AI reply was not in the expected format, even after asking again'
            . ($stop !== '' ? " (stop reason: $stop)" : '') . '. It began: "' . aiReplyStart($reply) . '"');
    }

    $flatten = fn(string $s) => trim(preg_replace('/\s+/u', ' ', str_replace(["\u{2019}", "\u{2018}", "\u{201C}", "\u{201D}"], ["'", "'", '"', '"'], $s)));

    $findings = [];
    $dropped = 0;
    foreach ($data['findings'] as $finding) {
        $field = $finding['field'] ?? '';
        $kind = $finding['kind'] ?? '';
        $quote = trim((string) ($finding['quote'] ?? ''));
        $problem = trim((string) ($finding['problem'] ?? ''));
        if (!isset(ARTICLE_TEXT_FIELD_LABELS[$field]) || !isset(TEXT_CHECK_KINDS[$kind]) || $quote === '' || $problem === '') {
            $dropped++;
            continue;
        }
        if (strpos($flatten($filled[$field]), $flatten($quote)) === false) {
            $dropped++; // not really in the text: an AI mistake
            continue;
        }
        if (in_array($kind, ['house_style', 'likely_wrong'], true)
            && preg_match('/\b(typed|hard-?coded|should be a placeholder|use \{?(fact|tax_year)|must use \{)/i', $problem)) {
            $dropped++;
            continue;
        }
        $findings[] = ['field' => $field, 'kind' => $kind, 'quote' => $quote, 'problem' => $problem];
    }

    // Near-copies are worked out here, not asked of the AI (see aiTextCheck()). Only the body is read.
    $names = array_map(fn($s) => $s['name'], $sources);
    $copies = array_filter(findCloseCopies($filled['body'], $sourceTexts, $names), fn($c) => $c['score'] >= ARTICLE_CLOSE_COPY_MIN_SCORE);
    foreach (array_slice($copies, 0, 6) as $copy) {
        $findings[] = [
            'field'   => 'body',
            'kind'    => 'copied_from_source',
            'quote'   => quoteWords($copy['quote'], 25),
            'problem' => 'Follows the wording of ' . $copy['source'] . ' closely (' . round($copy['score'] * 100)
                . '% of the words match, in order). Restate the point in your own words and your own order.',
        ];
    }

    return ['findings' => $findings, 'sources' => array_values($sources), 'dropped' => $dropped];
}
