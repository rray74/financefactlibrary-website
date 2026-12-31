<?php
/**
 * Checks on a subject page's written text (page-writing procedure, step 4).
 *
 * Two kinds:
 *
 *   1. Quick checks, quickTextChecks(): house style rules that can be
 *      checked exactly, in a fraction of a second. The editor runs them on
 *      the saved text every time it opens, so a problem stays in view
 *      until it's fixed.
 *
 *   2. The AI check, aiTextCheck(): reads the text, with placeholders
 *      filled in, against the page's figures and the official source
 *      pages they cite (downloaded fresh), and lists statements that
 *      contradict them or look wrong. It takes up to a minute, so it runs
 *      when you click "Check with AI", on whatever is in the boxes, saved
 *      or not. The result is kept in subject_text_checks (migration 013)
 *      with a fingerprint of the text, so the editor can say whether the
 *      text has changed since.
 *
 * Neither ever stops a save. (Invalid placeholders do; see placeholders.php.)
 */

require_once __DIR__ . '/placeholders.php';  // PLACEHOLDER_PATTERN, parsePlaceholder() (the unit and typed-figure checks)
require_once __DIR__ . '/functions.php';     // formatFactValue()
require_once __DIR__ . '/ai-proposer.php';  // callClaude()
require_once __DIR__ . '/source-pages.php'; // fetchPageText(), SKIP_SOURCE_URLS, readSourcePagesForFacts()

/** The four text fields, with the names the editor shows. */
const TEXT_FIELD_LABELS = [
    'intro'            => 'Intro',
    'explanation'      => 'Explanation',
    'meta_title'       => 'Meta title',
    'meta_description' => 'Meta description',
];

/** The house style's ceiling for an explanation (docs/house-style/core.md, section 6). */
const EXPLANATION_MAX_WORDS = 800;
/** The meta description's length in characters, with figures filled in (the editor's counter uses the same). */
const META_DESCRIPTION_MIN = 140;
const META_DESCRIPTION_MAX = 155;
/** The meta title's most characters with figures filled in; " — Finance Fact Library" is added after it (docs/house-style/core.md). */
const META_TITLE_MAX = 42;

/** A figure checked this often or more is a rate (house style, section 2). */
const RATE_REVIEW_DAYS = 42;

/** Most characters of each source page sent to the AI check. */
const TEXT_CHECK_SOURCE_CHARACTERS = 50000;

/** Most tokens the AI check's reply may use. The check asks for at most 12 findings; the ceiling is well above that so a long list is not cut off mid-finding. */
const TEXT_CHECK_MAX_TOKENS = 8000;

// ------------------------------------------------------------
// Numbers in text
// ------------------------------------------------------------

/**
 * Every way one of a fact's figures might be typed, as plain numbers
 * without thousands separators: 241.30 -> 241.30 and 241.3; 3.5 -> 3.50;
 * a 2026/27 tax year -> 2026 and 27.
 */
function factNumberForms(array $fact): array
{
    $forms = [];
    foreach ([$fact['value'], formatFactValue($fact)] as $written) {
        if (preg_match_all('/\d[\d,]*(?:\.\d+)?/', (string) $written, $m)) {
            foreach ($m[0] as $number) {
                $forms[str_replace(',', '', $number)] = true;
            }
        }
    }
    if ($fact['value_numeric'] !== null) {
        $n = (float) $fact['value_numeric'];
        $forms[rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.')] = true; // 241.30 -> 241.3
        $forms[number_format($n, 2, '.', '')] = true;                         // 3.5 -> 3.50
    }
    if (!empty($fact['tax_year']) && preg_match('#^(\d{4})/(\d{2})$#', $fact['tax_year'], $m)) {
        $forms[$m[1]] = true;
        $forms[$m[2]] = true;
    }
    return array_keys($forms);
}

/**
 * The numbers in a fact's label: the 21 in "National Living Wage (21 and
 * over)", the 18 and 20 in "18 to 20". Readers see the label on the figure
 * card, so a text that mentions "21" is saying the same thing the page
 * already does, and isn't flagged as an unknown number.
 *
 * Deliberately NOT part of factNumberForms(): those map a typed number to
 * the fact it's the value of, to suggest its placeholder, and a label
 * number is a category, not a value. (It could also hide a wrong figure that
 * happens to equal a label number, which is why the AI check still reads
 * the text.)
 */
function factLabelNumbers(array $fact): array
{
    $numbers = [];
    if (preg_match_all('/(?<![\w.])\d[\d,]*(?:\.\d+)?/', (string) ($fact['label'] ?? ''), $m)) {
        foreach ($m[0] as $written) {
            $numbers[str_replace(',', '', rtrim($written, ',.'))] = true;
        }
    }
    return array_keys($numbers);
}

/**
 * The numbers typed in a text, as written => plain (no commas). Left out:
 * anything in a {placeholder} (fact keys like sl_plan2_threshold), typed
 * tax years (checked separately), whole numbers under 10 ("Plan 2",
 * "3 steps") and years from 1900 to 2100.
 *
 * Exception (lesson L34): a whole number under 10 IS counted when it is a percentage
 * ("2%", "2 per cent") or an amount of money ("£5"). A typed "2%" is a figure that can
 * change, and it used to get through because the check ignored every number under 10.
 */
function typedNumbers(string $text): array
{
    $text = preg_replace(PLACEHOLDER_PATTERN, ' ', $text);
    $text = preg_replace('#\b\d{4}\s*[/\x{2013}-]\s*\d{2}\b#u', ' ', $text);

    $numbers = [];
    if (preg_match_all('/(?<![\w.])\d[\d,]*(?:\.\d+)?/', $text, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as [$written, $offset]) {
            // A number at the end of a clause picks up its comma or full stop.
            $written = rtrim($written, ',.');
            $plain = str_replace(',', '', $written);
            $value = (float) $plain;
            $isSmallWhole = $value < 10 && strpos($plain, '.') === false;
            $isYear = strpos($plain, '.') === false && $value >= 1900 && $value <= 2100;

            // A small whole number is only a "figure" when it is a percentage or money.
            if ($isSmallWhole) {
                $after = substr($text, $offset + strlen($written), 12);
                $before = substr($text, max(0, $offset - 4), min(4, $offset));
                $isPercent = (bool) preg_match('/^\s?(?:%|per\s?cent\b)/i', $after);
                $isMoney = preg_match('/([\x{00A3}$\x{20AC}])\s?$/u', $before, $sign);
                // Written with its symbol ("2%", "£5") so a note shows what the reader sees.
                if ($isPercent) {
                    $numbers[$written . '%'] = $plain;
                } elseif ($isMoney) {
                    $numbers[$sign[1] . $written] = $plain;
                }
                continue;
            }
            if (!$isYear) {
                $numbers[$written] = $plain;
            }
        }
    }
    return $numbers;
}

// ------------------------------------------------------------
// Sentences that follow a source too closely
// ------------------------------------------------------------

/** A sentence is flagged when this share of its words match a source sentence, in order. */
const CLOSE_COPY_THRESHOLD = 0.6;

/** Sentences with fewer words than this are not compared (short facts can't be reworded). */
const CLOSE_COPY_MIN_WORDS = 8;
/** The most words of each source page the second (word-stream) pass reads. */
const CLOSE_COPY_STREAM_WORDS = 40000;
/**
 * Sentences in a text that follow a source page's wording too closely.
 *
 * When drafts are written from the sources, the writer tends to copy
 * their sentences with a few words changed. That is poor for readers (the
 * page adds nothing the source doesn't say) and for search (it is not
 * original), and a person rewriting from the draft tends to keep the
 * structure. The check is deterministic: each sentence is compared with
 * each source sentence by the words they share IN THE SAME ORDER. A score
 * of 1 is identical; the threshold is 0.6.
 *
 * $text         the text to check (Markdown headings are skipped)
 * $sourceTexts  url => page text, from readSourcePagesForFacts()
 * $sourceNames  url => name for the message (optional)
 *
 * Returns, strongest match first, a list of
 *   ['quote' => the sentence as written, 'score' => 0..1, 'source' => name,
 *    'matched' => the source sentence it follows, as the source wrote it]
 * The quote is an exact part of $text. 'matched' is shown to the writer by the
 * triage script, so the writer knows what to avoid.
 */
function findCloseCopies(string $text, array $sourceTexts, array $sourceNames = []): array
{
    $words = function (string $s): array {
        preg_match_all('/[\p{L}\p{N}]+/u', strtolower(str_replace(["\u{2019}", "\u{2018}"], "'", $s)), $m);
        return $m[0];
    };
    $sentencesOf = fn(string $t): array => preg_split('/(?<=[.!?])\s+|\n+/u', $t, -1, PREG_SPLIT_NO_EMPTY);

    // The source sentences, as word lists (and word sets, for a quick first test).
    $source = [];
    foreach ($sourceTexts as $url => $pageText) {
        foreach (array_slice($sentencesOf($pageText), 0, 4000) as $sentence) {
            $w = $words($sentence);
            if (count($w) >= 6) {
                $source[] = ['w' => $w, 'set' => array_flip($w), 'name' => $sourceNames[$url] ?? $url, 'text' => trim($sentence)];
            }
        }
    }

    // The source pages as streams of words, for the second pass below. The pages
    // the site reads have every run of whitespace turned into one space (see
    // readPageText()), so they have no line breaks: a bullet with no full stop is
    // glued to the sentences around it, and splitting into sentences can't be relied on.
    $streams = [];
    foreach ($sourceTexts as $url => $pageText) {
        if (preg_match_all('/[\p{L}\p{N}]+/u', (string) $pageText, $m, PREG_OFFSET_CAPTURE)) {
            $tokens = array_slice($m[0], 0, CLOSE_COPY_STREAM_WORDS);
            $streams[] = [
                'name' => $sourceNames[$url] ?? $url,
                'text' => (string) $pageText,
                'w'    => array_map(fn($t) => strtolower($t[0]), $tokens),
                'from' => array_column($tokens, 1),
                'to'   => array_map(fn($t) => $t[1] + strlen($t[0]), $tokens),
            ];
        }
    }
    if (!$source) {
        return [];
    }

    $found = [];
    foreach ($sentencesOf($text) as $sentence) {
        $sentence = trim($sentence);
        // Headings are labels, not sentences.
        if ($sentence === '' || $sentence[0] === '#') {
            continue;
        }
        $a = $words(preg_replace('/^\s*(?:[-*]|\d+\.)\s+/', '', $sentence));
        $n = count($a);
        if ($n < CLOSE_COPY_MIN_WORDS) {
            continue;
        }

        $best = 0.0;
        $bestName = '';
        $bestText = '';
        foreach ($source as $candidate) {
            $m = count($candidate['w']);
            // A score of 0.6 needs the two sentences to share at least 0.3 x (n + m) words.
            $shared = 0;
            foreach ($a as $word) {
                if (isset($candidate['set'][$word])) {
                    $shared++;
                }
            }
            if ($shared < CLOSE_COPY_THRESHOLD / 2 * ($n + $m)) {
                continue;
            }
            // Words in common, in the same order (longest common subsequence).
            $previous = array_fill(0, $m + 1, 0);
            for ($i = 1; $i <= $n; $i++) {
                $current = [0];
                for ($j = 1; $j <= $m; $j++) {
                    $current[$j] = $a[$i - 1] === $candidate['w'][$j - 1]
                        ? $previous[$j - 1] + 1
                        : max($previous[$j], $current[$j - 1]);
                }
                $previous = $current;
            }
            $score = 2 * $previous[$m] / ($n + $m);
            if ($score > $best) {
                $best = $score;
                $bestName = $candidate['name'];
                $bestText = $candidate['text'];
            }
        }
        // Second pass, for what the sentence-by-sentence comparison can miss: a
        // sentence that follows a stretch of the page that doesn't line up with
        // the page's own sentences (a list, a wrapped line, a heading in between).
        if ($best < CLOSE_COPY_THRESHOLD && $streams) {
            $window = closeCopyWindowMatch($a, $streams);
            if ($window !== null && $window['score'] > $best) {
                $best = $window['score'];
                $bestName = $window['name'];
                $bestText = $window['text'];
            }
        }
        if ($best >= CLOSE_COPY_THRESHOLD) {
            $found[] = ['quote' => $sentence, 'score' => $best, 'source' => $bestName, 'matched' => preg_replace('/\s+/u', ' ', $bestText)];
        }
    }

    usort($found, fn($x, $y) => $y['score'] <=> $x['score']);
    return $found;
}

/**
 * The stretch of a source page's words that a sentence follows most closely,
 * wherever it sits, whatever the page's sentence or line breaks.
 *
 * A window a little longer than the sentence slides along each page's words.
 * Where the window shares enough words with the sentence, the words they
 * have in common IN THE SAME ORDER are counted, and the score is the same as in
 * findCloseCopies() (2 x common / (sentence + stretch)), where the stretch is the
 * part of the window from the first matching word to the last, so a window that
 * is longer than the passage doesn't lower the score.
 *
 * $a        the sentence's words (lower case)
 * $streams  the pages, as built in findCloseCopies()
 *
 * Returns ['score', 'name', 'text' (the source's own words for the stretch)] or null.
 */
function closeCopyWindowMatch(array $a, array $streams): ?array
{
    $n = count($a);
    $length = max($n + 6, (int) ceil($n * 1.4));
    $step = max(2, intdiv($n, 4));
    $set = array_flip($a);
    $best = null;

    foreach ($streams as $stream) {
        $w = $stream['w'];
        $total = count($w);
        if ($total < 6) {
            continue;
        }
        // prefix[i]: how many of the first i words are words the sentence uses.
        $prefix = [0];
        foreach ($w as $i => $word) {
            $prefix[$i + 1] = $prefix[$i] + (isset($set[$word]) ? 1 : 0);
        }

        $start = 0;
        while (true) {
            $end = min($start + $length, $total);
            $m = $end - $start;
            if ($prefix[$end] - $prefix[$start] >= CLOSE_COPY_THRESHOLD / 2 * ($n + $m)) {
                // Longest common subsequence of the sentence and this window.
                $table = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
                for ($i = 1; $i <= $n; $i++) {
                    for ($j = 1; $j <= $m; $j++) {
                        $table[$i][$j] = $a[$i - 1] === $w[$start + $j - 1]
                            ? $table[$i - 1][$j - 1] + 1
                            : max($table[$i - 1][$j], $table[$i][$j - 1]);
                    }
                }
                $common = $table[$n][$m];
                if ($common >= CLOSE_COPY_MIN_WORDS && $common >= CLOSE_COPY_THRESHOLD / 2 * $n) {
                    // Walk back through the table to find where the match begins and ends.
                    $i = $n;
                    $j = $m;
                    $lastJ = null;
                    $firstJ = null;
                    while ($i > 0 && $j > 0) {
                        if ($a[$i - 1] === $w[$start + $j - 1]) {
                            $lastJ ??= $j;
                            $firstJ = $j;
                            $i--;
                            $j--;
                        } elseif ($table[$i - 1][$j] >= $table[$i][$j - 1]) {
                            $i--;
                        } else {
                            $j--;
                        }
                    }
                    $span = $lastJ - $firstJ + 1;
                    $score = 2 * $common / ($n + $span);
                    if ($best === null || $score > $best['score']) {
                        $from = $stream['from'][$start + $firstJ - 1];
                        $to = $stream['to'][$start + $lastJ - 1];
                        $best = [
                            'score' => $score,
                            'name'  => $stream['name'],
                            'text'  => substr($stream['text'], $from, min($to - $from, 600)),
                        ];
                    }
                }
            }
            if ($end >= $total) {
                break;
            }
            $start += $step;
        }
    }
    return $best;
}

/** A quote cut to at most $max words, as an exact beginning of the sentence. */
function quoteWords(string $sentence, int $max = 25): string
{
    return preg_match('/^(?:\S+\s+){0,' . ($max - 1) . '}\S+/u', $sentence, $m) ? $m[0] : $sentence;
}

/**
 * The numbers a fact's VALUE is written as (12570 for £12,570; 4.35 and 4.350 for 4.35%),
 * without the tax-year parts that factNumberForms() also returns. Used to tell when a
 * typed number is a card's figure typed out by hand (see quickTextChecks()). The tax-year
 * parts are left out because "27" in "2026/27" is not the figure.
 */
function factValueForms(array $fact): array
{
    $forms = [];
    foreach ([$fact['value'] ?? '', formatFactValue($fact)] as $written) {
        if (preg_match_all('/\d[\d,]*(?:\.\d+)?/', (string) $written, $m)) {
            foreach ($m[0] as $number) {
                $forms[str_replace(',', '', rtrim($number, ',.'))] = true;
            }
        }
    }
    if (($fact['value_numeric'] ?? null) !== null) {
        $n = (float) $fact['value_numeric'];
        $forms[rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.')] = true;
        $forms[number_format($n, 2, '.', '')] = true;
    }
    return array_keys($forms);
}

// ------------------------------------------------------------
// 1. Quick checks
// ------------------------------------------------------------

/**
 * Rules from a country's style file (docs/house-style/XX.md) that a program can check exactly,
 * keyed by jurisdiction code, like COUNTRY_WORDING and COUNTRY_TAX_YEARS.
 *
 * The style file tells the writer a rule, but a long prompt is easy to miss: the first Australian
 * draft used two em dashes although au.md says not to, and the writer's own checklist (which has
 * only eight items) did not catch it. A rule written here is checked on every draft and on every
 * saved page, and a breach is sent back to the writer to fix through the same rewrite as the other
 * quick checks.
 *
 * Each rule has:
 *   pattern  a regular expression run on the text of each field
 *   label    what it finds, in a few words
 *   fix      what to do instead, written as an instruction
 *
 * Only rules that cannot give false alarms belong here. A rule such as "no comma before the last
 * 'and'" can't be told apart from an ordinary clause by a program, so that one stays in the style
 * file. A country with no entry has no extra checks, and the UK has none: uk.md has no rule of
 * this kind. AU, NZ, CA and IE have entries (CA added 30 Nov 2026, IE 3 Dec 2026).
 */
const COUNTRY_TEXT_RULES = [
    'AU' => [
        // au.md: "Don't use em dashes." The en dash in a financial year (2026–27) is a different
        // character (U+2013) and is not matched.
        [
            'pattern' => '/\x{2014}/u',
            'label'   => 'an em dash',
            'fix'     => 'Australian house style does not use em dashes. Use a comma, a colon or a full stop instead.',
        ],
        // au.md: dates are written 1 July 2026, with no ordinal and no comma before the year.
        [
            'pattern' => '/\b\d{1,2}(?:st|nd|rd|th)\s+(?:January|February|March|April|May|June|July|August|September|October|November|December)\b/',
            'label'   => 'a date with an ordinal',
            'fix'     => 'Write dates as in 1 July 2026, with no "st", "nd", "rd" or "th".',
        ],
        [
            'pattern' => '/\b\d{1,2}\s+(?:January|February|March|April|May|June|July|August|September|October|November|December),\s+\d{4}\b/',
            'label'   => 'a comma between the month and the year',
            'fix'     => 'Write dates as in 1 July 2026, with no comma between the month and the year.',
        ],
        // au.md: "Use single quotation marks."
        [
            'pattern' => '/["\x{201C}\x{201D}]/u',
            'label'   => 'double quotation marks',
            'fix'     => 'Australian house style uses single quotation marks.',
        ],
        // au.md: "program (never programme)".
        [
            'pattern' => '/\bprogrammes?\b/i',
            'label'   => 'the spelling "programme"',
            'fix'     => 'Australian English spells it "program".',
        ],
    ],
    // New Zealand (added 26 Nov 2026). The rules in nz.md that a program can check exactly. They
    // are the Australian ones except the spelling rule: New Zealand English keeps "programme" (nz.md),
    // so that rule would give false alarms and is left out.
    'NZ' => [
        // nz.md: "Don't use em dashes." The en dash in a tax year (2026–27) is U+2013 and is not matched.
        [
            'pattern' => '/\x{2014}/u',
            'label'   => 'an em dash',
            'fix'     => 'New Zealand house style does not use em dashes. Use a comma, a colon or a full stop instead.',
        ],
        // nz.md: dates are written 1 April 2027, with no ordinal and no comma before the year.
        [
            'pattern' => '/\b\d{1,2}(?:st|nd|rd|th)\s+(?:January|February|March|April|May|June|July|August|September|October|November|December)\b/',
            'label'   => 'a date with an ordinal',
            'fix'     => 'Write dates as in 1 April 2027, with no "st", "nd", "rd" or "th".',
        ],
        [
            'pattern' => '/\b\d{1,2}\s+(?:January|February|March|April|May|June|July|August|September|October|November|December),\s+\d{4}\b/',
            'label'   => 'a comma between the month and the year',
            'fix'     => 'Write dates as in 1 April 2027, with no comma between the month and the year.',
        ],
        // nz.md: "Use single quotation marks."
        [
            'pattern' => '/["\x{201C}\x{201D}]/u',
            'label'   => 'double quotation marks',
            'fix'     => 'New Zealand house style uses single quotation marks.',
        ],
    ],
    // Canada (added 30 Nov 2026, approved by Richard). The rules in ca.md that a program can check
    // exactly. Canada differs from AU and NZ: dates are written January 1, 2027 (month, day, comma,
    // year, the federal style), and quotation marks are DOUBLE, so neither of those rules is copied
    // from them (a double-quote rule would flag every correct quotation). Left out because they
    // would give false alarms: the comma after a mid-sentence year, "programme" (allowed inside an
    // official name), ranges written with a dash (an official name or code can contain one) and
    // the -our spellings (Canadian English uses them, and a US source copied in is rare).
    'CA' => [
        // ca.md: "Don't use em dashes." An en dash (U+2013) is a different character and is not matched.
        [
            'pattern' => '/\x{2014}/u',
            'label'   => 'an em dash',
            'fix'     => 'Canadian house style does not use em dashes. Use a comma, a colon or a full stop instead.',
        ],
        // ca.md: "No ordinals ("1st")", in either date order.
        [
            'pattern' => '/\b\d{1,2}(?:st|nd|rd|th)\s+(?:of\s+)?(?:January|February|March|April|May|June|July|August|September|October|November|December)\b/',
            'label'   => 'a date with an ordinal',
            'fix'     => 'Write dates as in January 1, 2027, with no "st", "nd", "rd" or "th".',
        ],
        [
            'pattern' => '/\b(?:January|February|March|April|May|June|July|August|September|October|November|December)\s+\d{1,2}(?:st|nd|rd|th)\b/',
            'label'   => 'a date with an ordinal',
            'fix'     => 'Write dates as in January 1, 2027, with no "st", "nd", "rd" or "th".',
        ],
        // ca.md: dates are month, day, comma, year. The day-first form (1 January 2027) is the UK,
        // Australian and New Zealand style. Month names are matched with a capital, so "may" the
        // verb and "march" the verb are not caught.
        [
            'pattern' => '/\b\d{1,2}\s+(?:January|February|March|April|May|June|July|August|September|October|November|December)\b/',
            'label'   => 'a date written day first',
            'fix'     => 'Canadian house style writes dates as in January 1, 2027 (month, day, comma, year), not 1 January 2027.',
        ],
        // ca.md: "no '.00' on whole dollars" ($7,000, not $7,000.00).
        [
            'pattern' => '/\$\d[\d,]*\.00(?!\d)/',
            'label'   => 'a whole-dollar amount with ".00"',
            'fix'     => 'Write whole dollars without cents, as in $7,000.',
        ],
        // ca.md: Canadian English uses -ize (organize, recognize). Only words that really take
        // -ise in British English are listed, so "advise", "exercise" and "otherwise" are never
        // caught. "Annualise" and the like are covered by the common stems below.
        [
            'pattern' => '/\b(?:organis|recognis|realis|minimis|maximis|summaris|authoris|categoris|capitalis|finalis|utilis|prioritis|specialis|criticis|penalis|annualis|standardis|apologis|emphasis(?=e[sd]?\b)|memoris|customis|legalis)(?:e|es|ed|ing|ation|ations)\b/i',
            'label'   => 'a British "-ise" spelling',
            'fix'     => 'Canadian English spells these with -ize (organize, recognize).',
        ],
    ],
    // Ireland (added 3 Dec 2026, planned and not live: there is no IE jurisdiction row yet). The rules in
    // docs/house-style/ie.md that a program can check exactly. They are the New Zealand ones (day-first
    // dates with no ordinal and no comma, no em dashes, single quotation marks) plus a euro rule. The
    // single-quote and em-dash rules are marked provisional in ie.md, so if Richard decides otherwise
    // remove them here in the same commit. Left out because they would give false alarms: "programme"
    // (Irish English keeps it), ranges written with a dash (an official name or code can contain one),
    // "allowance" (several real payments are called allowances) and "Eire" (an official name can use it).
    'IE' => [
        // ie.md (provisional): "don't use em dashes." The en dash is U+2013 and is not matched.
        [
            'pattern' => '/\x{2014}/u',
            'label'   => 'an em dash',
            'fix'     => 'Irish house style does not use em dashes. Use a comma, a colon or a full stop instead.',
        ],
        // ie.md: dates are written 1 January 2027, with no ordinal and no comma before the year.
        [
            'pattern' => '/\b\d{1,2}(?:st|nd|rd|th)\s+(?:January|February|March|April|May|June|July|August|September|October|November|December)\b/',
            'label'   => 'a date with an ordinal',
            'fix'     => 'Write dates as in 1 January 2027, with no "st", "nd", "rd" or "th".',
        ],
        [
            'pattern' => '/\b\d{1,2}\s+(?:January|February|March|April|May|June|July|August|September|October|November|December),\s+\d{4}\b/',
            'label'   => 'a comma between the month and the year',
            'fix'     => 'Write dates as in 1 January 2027, with no comma between the month and the year.',
        ],
        // ie.md (provisional): "use single quotation marks."
        [
            'pattern' => '/["\x{201C}\x{201D}]/u',
            'label'   => 'double quotation marks',
            'fix'     => 'Irish house style uses single quotation marks.',
        ],
        // ie.md: "no '.00' on whole euro" (€1,000, not €1,000.00).
        [
            'pattern' => '/€\d[\d,]*\.00(?!\d)/u',
            'label'   => 'a whole-euro amount with ".00"',
            'fix'     => 'Write whole euro without cents, as in €1,000.',
        ],
        // ie.md: "do not write 'EUR' or 'euro' before a figure": the sign goes in front of the numerals.
        [
            'pattern' => '/\b(?:EUR|euro)\s?\d/',
            'label'   => 'EUR or "euro" written before a figure',
            'fix'     => 'Write the euro sign straight in front of the numerals, as in €1,000.',
        ],
    ],
    // South Africa (added 4 Dec 2026, planned and not live: there is no ZA jurisdiction row until migration 050).
    // The rules in docs/house-style/za.md that a program can check exactly. They are the Irish ones (day-first dates
    // with no ordinal and no comma, no em dashes, single quotation marks) with a rand rule in place of the euro rule,
    // plus a rule against a space as the thousands separator, which SARS uses but the site does not. The single-quote
    // and em-dash rules are marked provisional in za.md, so if Richard decides otherwise remove them here in the same
    // commit. Left out because they would give false alarms: "programme", ranges written with a dash, and the
    // spellings of official names.
    'ZA' => [
        // za.md (provisional): "don't use em dashes." The en dash is U+2013 and is not matched.
        [
            'pattern' => '/\x{2014}/u',
            'label'   => 'an em dash',
            'fix'     => 'South African house style does not use em dashes. Use a comma, a colon or a full stop instead.',
        ],
        // za.md: dates are written 1 March 2027, with no ordinal and no comma before the year.
        [
            'pattern' => '/\b\d{1,2}(?:st|nd|rd|th)\s+(?:January|February|March|April|May|June|July|August|September|October|November|December)\b/',
            'label'   => 'a date with an ordinal',
            'fix'     => 'Write dates as in 1 March 2027, with no "st", "nd", "rd" or "th".',
        ],
        [
            'pattern' => '/\b\d{1,2}\s+(?:January|February|March|April|May|June|July|August|September|October|November|December),\s+\d{4}\b/',
            'label'   => 'a comma between the month and the year',
            'fix'     => 'Write dates as in 1 March 2027, with no comma between the month and the year.',
        ],
        // za.md (provisional): "use single quotation marks."
        [
            'pattern' => '/["\x{201C}\x{201D}]/u',
            'label'   => 'double quotation marks',
            'fix'     => 'South African house style uses single quotation marks.',
        ],
        // za.md: "no '.00' on whole rand" (R1,000, not R1,000.00).
        [
            'pattern' => '/\bR\d[\d,]*\.00(?!\d)/',
            'label'   => 'a whole-rand amount with ".00"',
            'fix'     => 'Write whole rand without cents, as in R1,000.',
        ],
        // za.md: "do not write 'ZAR' or 'rand' before a figure": the R goes straight in front of the numerals.
        [
            'pattern' => '/\b(?:ZAR|rand)\s?\d/',
            'label'   => 'ZAR or "rand" written before a figure',
            'fix'     => 'Write the R straight in front of the numerals, as in R1,000.',
        ],
        // za.md: use a comma, never a space, as the thousands separator (SARS writes "R245 100"). A no-break space counts too.
        [
            'pattern' => '/\bR\d{1,3}(?:[ \x{00A0}]\d{3})+\b/u',
            'label'   => 'a space as the thousands separator',
            'fix'     => 'Write amounts with a comma, as in R245,100, not a space as SARS does.',
        ],
    ],
    // Singapore (added 5 Dec 2026, planned and not live: there is no SG jurisdiction row until migration 054). The
    // rules in docs/house-style/sg.md that a program can check exactly. They are the South African ones (day-first
    // dates with no ordinal and no comma, no em dashes, single quotation marks) with a Singapore-dollar rule in place
    // of the rand rule, plus a rule against the bare dollar sign, which would read as a US dollar, and a rule against a
    // space as the thousands separator. The single-quote and em-dash rules are marked provisional in sg.md, so if
    // Richard decides otherwise remove them here in the same commit.
    'SG' => [
        [
            'pattern' => '/\x{2014}/u',
            'label'   => 'an em dash',
            'fix'     => 'Singapore house style does not use em dashes. Use a comma, a colon or a full stop instead.',
        ],
        [
            'pattern' => '/\b\d{1,2}(?:st|nd|rd|th)\s+(?:January|February|March|April|May|June|July|August|September|October|November|December)\b/',
            'label'   => 'a date with an ordinal',
            'fix'     => 'Write dates as in 1 January 2027, with no "st", "nd", "rd" or "th".',
        ],
        [
            'pattern' => '/\b\d{1,2}\s+(?:January|February|March|April|May|June|July|August|September|October|November|December),\s+\d{4}\b/',
            'label'   => 'a comma between the month and the year',
            'fix'     => 'Write dates as in 1 January 2027, with no comma between the month and the year.',
        ],
        [
            'pattern' => '/["\x{201C}\x{201D}]/u',
            'label'   => 'double quotation marks',
            'fix'     => 'Singapore house style uses single quotation marks.',
        ],
        // sg.md: whole dollars have no cents (S$1,000, not S$1,000.00).
        [
            'pattern' => '/S\$\d[\d,]*\.00(?!\d)/',
            'label'   => 'a whole-dollar amount with ".00"',
            'fix'     => 'Write whole dollars without cents, as in S$1,000.',
        ],
        // sg.md: do not write "SGD" or "Singapore dollars" before a figure: the S$ goes straight in front of the numerals.
        [
            'pattern' => '/\b(?:SGD|Singapore dollars?)\s?\d/',
            'label'   => 'SGD or "dollars" written before a figure',
            'fix'     => 'Write S$ straight in front of the numerals, as in S$1,000.',
        ],
        // sg.md: amounts carry S$, never a bare $ (the sources write "$20000", which reads as a US dollar here).
        [
            'pattern' => '/(?<![A-Za-z])\$\d/',
            'label'   => 'a bare dollar sign in front of a figure',
            'fix'     => 'Write Singapore dollars as S$, as in S$1,000, so they are not read as another dollar.',
        ],
        // sg.md: use a comma, never a space, as the thousands separator.
        [
            'pattern' => '/S\$\d{1,3}(?:[ \x{00A0}]\d{3})+\b/u',
            'label'   => 'a space as the thousands separator',
            'fix'     => 'Write amounts with a comma, as in S$20,000, not a space.',
        ],
    ],
];

/**
 * The country whose rules apply to a page: the country of its figures (a figure for one state or
 * nation counts as its country's, so a Scotland figure is the UK's). '' if it can't be worked out,
 * in which case no country rules are applied and the checks behave as they always did.
 */
function countryCodeOfFacts(array $facts): string
{
    foreach ($facts as $fact) {
        $jurisdictionId = (int) ($fact['jurisdiction_id'] ?? 0);
        if ($jurisdictionId > 0 && function_exists('aiCountryCodeForJurisdictionId')) {
            try {
                return (string) aiCountryCodeForJurisdictionId(getDbConnection(), $jurisdictionId);
            } catch (Throwable $e) {
                return '';
            }
        }
    }
    return '';
}
/**
 * Hedge words the house style does not allow on the AI's own initiative (lesson L28). The
 * sources' own hedges stay (lesson L9: keep the source's hedge strength), so a word here is
 * only flagged when no source text contains it: see hedgeWordsToFlag().
 */
const HEDGE_WORDS = ['usually', 'mostly', 'generally'];

/**
 * The hedge words (HEDGE_WORDS) in a text that should be flagged.
 *
 * $sourceTexts  the page's source texts, when they have been read (the near-copy check and the AI check
 *               have them). A hedge a source also uses is kept, as lesson L9 asks, so it is
 *               not returned. When null (the editor's quick check on saved text reads no sources),
 *               every hedge is returned, and the note tells the reader to keep it only if a source says it.
 */
function hedgeWordsToFlag(string $text, ?array $sourceTexts = null): array
{
    $found = [];
    foreach (HEDGE_WORDS as $word) {
        if (!preg_match('/\b' . $word . '\b/i', $text)) {
            continue;
        }
        $inSource = false;
        foreach ($sourceTexts ?? [] as $source) {
            if (preg_match('/\b' . $word . '\b/i', (string) $source)) {
                $inSource = true;
                break;
            }
        }
        if (!$inSource) {
            $found[] = $word;
        }
    }
    return $found;
}

/**
 * Units written twice (lesson L38). A placeholder shows its unit already: {fact:x} for a figure
 * with the unit "years" shows "35 years", so "{fact:x} years" reads "35 years years". The same
 * goes for a pound sign before a placeholder that shows "\u00a3..." and a "%" or "per cent" after
 * one that shows "...%". Returns one sentence per repeat.
 *
 * $facts  the page's published facts, to know what each placeholder shows.
 */
function placeholderUnitRepeats(string $text, array $facts): array
{
    $byKey = [];
    foreach ($facts as $fact) {
        $byKey[$fact['fact_key']] = $fact;
    }

    $notes = [];
    if (!preg_match_all(PLACEHOLDER_PATTERN, $text, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        return $notes;
    }
    foreach ($m as $match) {
        $parsed = parsePlaceholder(trim($match[1][0]));
        if ($parsed === null || $parsed['type'] !== 'fact' || !isset($byKey[$parsed['key']])) {
            continue;
        }
        $shown = formatFactValue($byKey[$parsed['key']]);
        $token = $match[0][0];
        $start = $match[0][1];
        $after = substr($text, $start + strlen($token), 40);
        $before = substr($text, max(0, $start - 4), min(4, $start));

        // A currency sign typed before a placeholder that already starts with it.
        if (preg_match('/^([\x{00A3}$\x{20AC}])/u', $shown, $sign) && preg_match('/' . preg_quote($sign[1], '/') . '\s?$/u', $before)) {
            $notes[] = $sign[1] . $token . ' repeats the ' . $sign[1] . ' sign: ' . $token . ' already shows "' . $shown . '"';
            continue;
        }
        // A percent sign (or "per cent") after a placeholder that already ends with %.
        if (substr($shown, -1) === '%' && preg_match('/^\s?(?:%|per\s?cent\b)/i', $after)) {
            $notes[] = $token . ' already shows "' . $shown . '", so the "%" or "per cent" after it repeats the unit';
            continue;
        }
        // A word unit after a placeholder that already ends with it: "35 years", "45p a mile".
        // The unit is whatever follows the number in what the placeholder shows, and the text
        // after the placeholder may repeat all of it or just its end ("a mile", "mile", "miles").
        if (preg_match('/\d[\d,.]*\s*([A-Za-z][A-Za-z ]{1,24})$/', $shown, $tail)) {
            $words = preg_split('/\s+/', trim($tail[1]));
            $lastWord = preg_replace('/s$/i', '', $words[count($words) - 1]);
            if (strlen($lastWord) >= 3) {
                for ($i = 0; $i < count($words); $i++) {
                    $suffix = implode(' ', array_slice($words, $i));
                    $suffix = preg_replace('/s$/i', '', $suffix); // allow a plural: mile / miles
                    if (preg_match('/^\s*' . preg_quote($suffix, '/') . 's?\b/i', $after)) {
                        $notes[] = $token . ' already shows "' . $shown . '", so the "' . trim($suffix) . '" after it repeats the unit';
                        break;
                    }
                }
            }
        }
    }
    return $notes;
}

/**
 * How a title names each country, or a region that places it. Used to check titles (decided 31 Dec 2026): the meta title
 * (the search result headline) names the country, and an article's heading leaves it out.
 */
const TITLE_COUNTRY_PATTERNS = [
    'GB' => '/\bUK\b|Britain|British|England|Scotland|Scottish|Wales|Welsh|Northern Ireland/',
    'US' => '/\bUS\b|United States|America/',
    'CA' => '/Canad/',
    'AU' => '/Australia/',
    'NZ' => '/\bNZ\b|New Zealand/',
    'IE' => '/Ireland|Irish/',
    'ZA' => '/South Africa/',
    'SG' => '/Singapore/',
];

/**
 * House style rules checked exactly, on the text as typed (placeholders
 * not filled in). Returns a list of sentences, one per problem.
 *
 * $fields  intro, explanation, meta_title, meta_description => text
 * $facts   the page's facts (only published ones count)
 * $countryCode  the country's code (GB, AU...), for that country's own rules in
 *          COUNTRY_TEXT_RULES. When it isn't given (the editor's checks on a saved
 *          page don't pass it) it is read from the page's figures.
 * $sourceTexts  the page's source texts, if they have been read (see hedgeWordsToFlag()). The
 *          editor's quick check passes none.
 */
function quickTextChecks(array $fields, array $facts, ?string $countryCode = null, ?array $sourceTexts = null): array
{
    $published = array_values(array_filter($facts, fn($f) => ($f['status'] ?? 'published') === 'published'));

    // This country's extra rules, if it has any.
    if ($countryCode === null) {
        $countryCode = countryCodeOfFacts($published);
    }
    $countryRules = COUNTRY_TEXT_RULES[$countryCode] ?? [];

    // Which fact each typed number belongs to, which numbers appear in the
    // figures' labels (see factLabelNumbers()), and which facts are rates.
    $factForNumber = [];
    $valueForNumber = []; // as $factForNumber, but only the figures' values (no tax-year parts)
    $labelNumbers = [];
    $rateKeys = [];
    foreach ($published as $fact) {
        foreach (factNumberForms($fact) as $form) {
            $factForNumber[$form] ??= $fact;
        }
        foreach (factValueForms($fact) as $form) {
            $valueForNumber[$form] ??= $fact;
        }
        foreach (factLabelNumbers($fact) as $number) {
            $labelNumbers[$number] = true;
        }
        if ((int) $fact['review_frequency_days'] > 0 && (int) $fact['review_frequency_days'] <= RATE_REVIEW_DAYS) {
            $rateKeys[$fact['fact_key']] = $fact;
        }
    }

    $notes = [];
    foreach (TEXT_FIELD_LABELS as $field => $label) {
        $text = (string) ($fields[$field] ?? '');
        if (trim($text) === '') {
            continue;
        }
        $isMeta = in_array($field, ['meta_title', 'meta_description'], true);

        // --- Meta text and the size of its database column (SUBJECT_META_*_COLUMN_MAX). ---
        // Over the limit: a draft that would be cut off if used. Exactly at it: text saved before the
        // editor checked this may already have been cut off, as two descriptions were on 21 Nov 2026.
        $columnMax = ['meta_title' => SUBJECT_META_TITLE_COLUMN_MAX, 'meta_description' => SUBJECT_META_DESCRIPTION_COLUMN_MAX][$field] ?? null;
        if ($columnMax !== null) {
            $typedLength = (int) preg_match_all('/./su', trim($text));
            if ($typedLength > $columnMax) {
                $notes[] = "$label: $typedLength characters as typed (placeholders count as typed), over the $columnMax "
                    . 'the page can hold, so the end would be cut off. Shorten it or use fewer or shorter placeholders.';
            } elseif ($typedLength === $columnMax) {
                $notes[] = "$label: exactly $columnMax characters as typed, the most the page can hold, so it may have been cut off. "
                    . 'Check that it ends where you meant.';
            }
        }

        // --- The country in the meta title. The page heading usually doesn't name it, so the search result has to. ---
        if ($field === 'meta_title' && isset(TITLE_COUNTRY_PATTERNS[$countryCode])
            && !preg_match(TITLE_COUNTRY_PATTERNS[$countryCode], $text)) {
            $notes[] = "$label: doesn't name the country (core.md section 3).";
        }

        // --- Typed numbers. ---
        $unmatched = [];
        foreach (typedNumbers($text) as $written => $plain) {
            $fact = $factForNumber[$plain] ?? null;
            if ($fact === null) {
                // A number in a card's label is on the page already, so it isn't unknown.
                if (!isset($labelNumbers[$plain])) {
                    $unmatched[] = $written;
                }
            } elseif ($isMeta && (!empty($fact['tax_year']) || isset($rateKeys[$fact['fact_key']]))) {
                // Search listings must stay current without anyone editing
                // them. Only figures that change are flagged: rates, and
                // figures tied to a tax year. Fixed ones (like the £100,000
                // taper threshold) may be typed, as the house style allows.
                if ($field === 'meta_description' && isset($rateKeys[$fact['fact_key']])) {
                    // A search description is text too: the rate-page rule applies (see below).
                    $notes[] = "$label: $written is typed, and it's a rate ({$fact['label']}). "
                        . "The house style is not to state rates on rate pages, and a search description counts as text.";
                } else {
                    $notes[] = "$label: $written is typed. Use {fact:{$fact['fact_key']}} so it stays current.";
                }
            } elseif (!$isMeta && isset($rateKeys[$fact['fact_key']])) {
                $notes[] = "$label: $written is typed, and it's a rate ({$fact['label']}). "
                    . "The house style is not to state rates in the text.";
            } elseif (!$isMeta && ($valueFact = $valueForNumber[$plain] ?? null) !== null && !isset($labelNumbers[$plain])) {
                // A card's figure typed by hand. The card updates when the figure changes and the text
                // doesn't: on VAT a typed 90,000 and 88,000 sat in the text and nothing flagged them,
                // because they matched the cards. (If it is a different figure that happens to be
                // equal, or one fixed in law until a date the text gives, it can stay.)
                $notes[] = "$label: $written is typed, and it is the same as the {$valueFact['label']} figure. "
                    . "Use {fact:{$valueFact['fact_key']}} so it updates with the card, unless it is a different figure "
                    . "that happens to be equal or one fixed in law until a date the text gives.";
            }
        }
        if ($unmatched) {
            $notes[] = "$label: " . implode(', ', $unmatched) . ' '
                . (count($unmatched) === 1 ? "isn't one of" : "aren't among") . ' the page\'s figures or their labels. '
                . 'Fine if fixed or worked out from fixed figures; otherwise check '
                . (count($unmatched) === 1 ? 'it.' : 'them.');
        }

        // --- Rates shown through a placeholder, in the intro, explanation or meta description. ---
        // The meta description is included: on Premium Bonds the first draft stated the prize
        // fund rate and the odds there, through placeholders, and only the AI check noticed.
        // (The meta TITLE is left alone: rate pages' titles name the subject, not its rate.)
        if ($field !== 'meta_title' && preg_match_all('/\{fact:([a-z0-9_]+)\}/', $text, $m)) {
            foreach (array_unique($m[1]) as $key) {
                if (isset($rateKeys[$key])) {
                    $notes[] = "$label: {fact:$key} shows a rate ({$rateKeys[$key]['label']}). "
                        . 'The house style is not to state rates in the text, even as a placeholder'
                        . ($isMeta ? ', and a search description counts as text.' : '.');
                }
            }
        }

        // --- Typed tax years: {tax_year} moves on by itself. ---
        if (preg_match_all('#\b\d{4}\s*[/\x{2013}-]\s*\d{2}\b#u', $text, $m)) {
            $notes[] = "$label: " . implode(', ', array_unique($m[0])) . ' typed. Use {tax_year} for the current tax year.';
        }

        // --- Words that date the text. "now" and "new" only in lower case,
        // so "New Zealand" and a sentence starting "Now" in a quote don't count. ---
        $dating = [];
        if (preg_match_all('/\b(currently|this year|at the moment|recently|latest|today)\b/i', $text, $m)) {
            $dating = array_merge($dating, array_map('strtolower', $m[1]));
        }
        if (preg_match_all('/\b(now|new)\b/', $text, $m)) {
            $dating = array_merge($dating, $m[1]);
        }
        if ($dating) {
            $notes[] = "$label: \"" . implode('", "', array_unique($dating)) . '" dates the text. '
                . 'The house style avoids these words, since pages are read for years.';
        }

        // --- Hedge words the AI adds on its own (lesson L28). ---
        $hedges = hedgeWordsToFlag($text, $sourceTexts);
        if ($hedges) {
            $notes[] = "$label: \"" . implode('", "', $hedges) . '" is a hedge. '
                . ($sourceTexts === null
                    ? 'Keep it only if a source page says it too (lessons L9, L28); otherwise say what the rule is.'
                    : 'No source page says it, so it is the writer\'s own hedge (lesson L28). Say what the rule is, or what the source says.');
        }

        // --- A unit written twice around a placeholder (lesson L38). ---
        foreach (placeholderUnitRepeats($text, $published) as $repeat) {
            $notes[] = "$label: $repeat. A placeholder includes its unit (lesson L38).";
        }

        // --- Advice. ---
        if (preg_match_all('/\b(you should|we recommend|we suggest|it\'?s best to|make sure you)\b/i', $text, $m)) {
            $notes[] = "$label: \"" . implode('", "', array_unique(array_map('strtolower', $m[1]))) . '" reads as advice. '
                . 'Say what the rules are rather than what to do.';
        }

        // --- This country's own rules (COUNTRY_TEXT_RULES). ---
        foreach ($countryRules as $rule) {
            if (preg_match_all($rule['pattern'], $text, $found) > 0) {
                // Show the first place it happens, so the writer (or you) can find it.
                $first = $found[0][0];
                $context = preg_match('/(.{0,45})' . preg_quote($first, '/') . '(.{0,45})/us', $text, $around)
                    ? trim(preg_replace('/\s+/u', ' ', $around[1] . $first . $around[2]))
                    : $first;
                $times = count($found[0]);
                $notes[] = "$label: {$rule['label']} found" . ($times > 1 ? " $times times" : '')
                    . ', for example "' . $context . '". ' . $rule['fix'];
            }
        }
    }

    // --- Length. ---
    $explanationWords = preg_match_all('/\S+/u', (string) ($fields['explanation'] ?? ''));
    if ($explanationWords > EXPLANATION_MAX_WORDS) {
        $notes[] = "Explanation: $explanationWords words, over the house style's limit of " . EXPLANATION_MAX_WORDS
            . '. Cut it to the points readers most often get wrong; the cards show the figures.';
    }

    // --- A generic closing section. ---
    if (preg_match('/^##\s*(what to check|get advice|next steps|find out more)\b/im', (string) ($fields['explanation'] ?? ''), $m)) {
        $notes[] = "Explanation: the \"" . trim($m[0], "# \t") . '" section is the generic kind the house style leaves out; '
            . 'the site disclaimer covers it.';
    }

    return $notes;
}

// ------------------------------------------------------------
// 2. The AI check
// ------------------------------------------------------------

/** What each kind of AI finding means, as the editor shows it. */
const TEXT_CHECK_KINDS = [
    'contradicts_source' => 'Contradicts a source',
    'contradicts_figure' => 'Conflicts with a figure',
    'likely_wrong'       => 'Probably wrong',
    'missing_region'     => 'Regional difference missing',
    'missing_exception'  => 'Exception or condition missing',
    'heading_mismatch'   => "Heading doesn't match its text",
    'duplicated'         => 'Said twice',
    'unneeded_section'   => 'Section not needed',
    'house_style'        => 'Breaks the house style',
    'copied_from_source' => 'Too close to a source',
    'advice'             => 'Reads as advice',
];

/**
 * The kinds that are about how the page is written rather than whether it
 * is right. The editor shows them all, but only the others count towards
 * the "AI check found problems" review flag (includes/review-flags.php):
 * a style finding you've decided to accept would otherwise flag the page
 * for good, since an AI finding can't be dismissed.
 */
const TEXT_CHECK_STYLE_KINDS = ['duplicated', 'unneeded_section', 'house_style', 'copied_from_source', 'advice'];

/**
 * Findings that say the text is right but could say more or word a heading better: a condition or deadline left out
 * (missing_exception) or a heading that claims slightly more or less than its section (heading_mismatch). They are
 * real notes, but not errors: on the dashboard they raise the lighter "AI check has notes" flag, never "AI check
 * found problems" (includes/review-flags.php). Added 10 Dec 2026: after the Singapore second wave was fixed, its
 * leftover omission notes still put 16 pages at the top of "Needs reviewing" as if they were wrong.
 */
const TEXT_CHECK_NOTE_KINDS = ['missing_exception', 'heading_mismatch'];

/**
 * A fingerprint of the four fields, so a stored check can be matched to
 * the text it checked. Whitespace differences don't count, so the text
 * in the boxes and the same text once saved match.
 */
function textCheckHash(array $fields): string
{
    $normalised = [];
    foreach (array_keys(TEXT_FIELD_LABELS) as $field) {
        $normalised[$field] = trim(preg_replace('/\s+/u', ' ', (string) ($fields[$field] ?? '')));
    }
    return hash('sha256', json_encode($normalised, JSON_UNESCAPED_UNICODE));
}

/**
 * Check the four fields against the page's figures and source pages.
 *
 * $subject  from getAdminSubject()
 * $facts    from getAdminFactsForSubject() (only published ones are used)
 * $fields   intro, explanation, meta_title, meta_description => text as
 *           typed (placeholders are filled in here)
 *
 * Returns:
 *   findings  list of ['field', 'kind', 'quote', 'problem']; only those
 *             whose quote really is in the text are kept
 *   sources   list of ['name', 'url', 'read' => true/false, 'error', 'hash'];
 *             hash is the same fingerprint check-sources.php stores in
 *             sources.content_hash, so a later change to the page shows
 *   dropped   how many findings were dropped for misquoting the text
 */
function aiTextCheck(array $subject, array $facts, array $fields): array
{
    $published = array_values(array_filter($facts, fn($f) => $f['status'] === 'published'));
    $countryCode = (string) $subject['country_code'];

    // The text as readers see it.
    $filled = [];
    foreach (array_keys(TEXT_FIELD_LABELS) as $field) {
        $filled[$field] = (string) fillPlaceholders((string) ($fields[$field] ?? ''), $countryCode, $published);
    }
    if (trim(implode('', $filled)) === '') {
        throw new RuntimeException('There is no text to check yet.');
    }

    // --- The source pages the page's figures cite, read fresh. Each page's
    // fingerprint is kept too, so scripts/check-page-text.php can tell when
    // a page has changed since this check. ---
    $read = readSourcePagesForFacts($published, TEXT_CHECK_SOURCE_CHARACTERS, (int) ($subject['id'] ?? 0));
    $sources = $read['sources'];
    $sourceTexts = $read['texts'];

    // --- Ask, and read the reply. ---
    // The JSON is taken from the first { to the last }, so a sentence or a
    // ```json fence around it doesn't matter. (Findings are short, so JSON
    // is safe here, unlike long explanations.)
    //
    // A reply that is not valid JSON as a whole is no longer fatal. The first
    // test run on Pension Tax Relief failed at check 1 with a reply that
    // began as a findings list and then stopped being valid JSON (cut off at the
    // old 4,000-token ceiling, or an unescaped quote inside a finding). So:
    //   1. the ceiling is 8,000 tokens (findings are short, the ceiling is not
    //      what makes them long, it only stops a long list being cut off);
    //   2. if the whole reply won't parse, the complete findings in it are
    //      kept (salvageCheckFindings()), and only a broken or cut-off one is lost;
    //   3. if nothing at all can be read, the check is asked once more before
    //      it fails.
    $data = null;
    $reply = '';
    $stop = '';
    for ($attempt = 1; $attempt <= 2 && $data === null; $attempt++) {
        $reply = callClaude(
            textCheckInstructions((string) $subject['country_prefix'], $countryCode),
            textCheckRequest($subject, $published, $filled, $sources, $sourceTexts),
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

    // Compare without caring about spacing or curly versus straight quotes.
    $flatten = fn(string $s) => trim(preg_replace('/\s+/u', ' ', str_replace(["\u{2019}", "\u{2018}", "\u{201C}", "\u{201D}"], ["'", "'", '"', '"'], $s)));

    $findings = [];
    $dropped = 0;
    foreach ($data['findings'] as $finding) {
        $field = $finding['field'] ?? '';
        $kind = $finding['kind'] ?? '';
        $quote = trim((string) ($finding['quote'] ?? ''));
        $problem = trim((string) ($finding['problem'] ?? ''));
        if (!isset(TEXT_FIELD_LABELS[$field]) || !isset(TEXT_CHECK_KINDS[$kind]) || $quote === '' || $problem === '') {
            $dropped++;
            continue;
        }
        if (strpos($flatten($filled[$field]), $flatten($quote)) === false) {
            // Not really in the text: an AI mistake, not a problem with the page.
            $dropped++;
            continue;
        }
        // A "typed figure" complaint is always a mistake here: the AI reads the text
        // with placeholders already filled in, so it can't tell them from typed
        // figures. Typed figures are checked on the original text by quickTextChecks().
        if (in_array($kind, ['house_style', 'likely_wrong'], true)
            && preg_match('/\b(typed|hard-?coded|should be a placeholder|use \{?(fact|tax_year)|must use \{)/i', $problem)) {
            $dropped++;
            continue;
        }
        $findings[] = ['field' => $field, 'kind' => $kind, 'quote' => $quote, 'problem' => $problem];
    }

    // Sentences that follow a source's wording closely. These are worked out here
    // rather than asked of the AI, which reads for meaning and doesn't notice
    // near-copies. At most 6, the closest first; the quote is an exact part of
    // the field, so it is shown like any other finding.
    $names = array_map(fn($s) => $s['name'], $sources);
    foreach (['explanation', 'intro'] as $field) {
        foreach (array_slice(findCloseCopies($filled[$field], $sourceTexts, $names), 0, 6 - min(6, count(array_filter($findings, fn($f) => $f['kind'] === 'copied_from_source')))) as $copy) {
            $findings[] = [
                'field'   => $field,
                'kind'    => 'copied_from_source',
                'quote'   => quoteWords($copy['quote'], 25),
                'problem' => 'Follows the wording of ' . $copy['source'] . ' closely (' . round($copy['score'] * 100)
                    . '% of the words match, in order). Restate the point in your own words and your own order.',
            ];
        }
    }

    return ['findings' => $findings, 'sources' => array_values($sources), 'dropped' => $dropped];
}

/**
 * The complete findings in a check reply that is not valid JSON as a whole
 * (cut off at the token ceiling, or with a broken finding in the middle).
 * It walks the text after "findings": [ and decodes each top-level {...} on its
 * own, tracking quotes and escapes so braces inside a finding's text don't
 * confuse it. An object that won't decode (the cut-off last one, say) is
 * skipped. Returns the findings that decoded, possibly none.
 */
function salvageCheckFindings(string $reply): array
{
    $key = strpos($reply, '"findings"');
    $open = $key === false ? false : strpos($reply, '[', $key);
    if ($open === false) {
        return [];
    }

    $found = [];
    $depth = 0;
    $inString = false;
    $escaped = false;
    $objectStart = null;
    for ($i = $open + 1, $length = strlen($reply); $i < $length; $i++) {
        $ch = $reply[$i];
        if ($inString) {
            if ($escaped) {
                $escaped = false;
            } elseif ($ch === '\\') {
                $escaped = true;
            } elseif ($ch === '"') {
                $inString = false;
            }
            continue;
        }
        if ($ch === '"') {
            $inString = true;
        } elseif ($ch === '{') {
            if ($depth === 0) {
                $objectStart = $i;
            }
            $depth++;
        } elseif ($ch === '}' && $depth > 0) {
            $depth--;
            if ($depth === 0 && $objectStart !== null) {
                $object = json_decode(substr($reply, $objectStart, $i - $objectStart + 1), true);
                if (is_array($object)) {
                    $found[] = $object;
                }
                $objectStart = null;
            }
        } elseif ($ch === ']' && $depth === 0) {
            break;
        }
    }
    return $found;
}

/**
 * The house style the AI check judges the text by: docs/house-style/core.md, then the
 * country's own file (uk.md for /uk/ pages), then lessons.md, the numbered lessons learned
 * from past edits (moved there from the retired admin Lessons page on 5 December 2026).
 * A country file is optional, so a new country works with the core rules until its file is
 * written; core.md is required.
 */
function houseStyleText(string $countryPrefix): string
{
    $folder = __DIR__ . '/../docs/house-style/';
    if (!is_readable($folder . 'core.md')) {
        throw new RuntimeException('docs/house-style/core.md is missing, so there is no house style to work from.');
    }

    $text = file_get_contents($folder . 'core.md');
    $countryFile = $folder . preg_replace('/[^a-z]/', '', strtolower($countryPrefix)) . '.md';
    if (is_readable($countryFile)) {
        $text .= "\n\n" . file_get_contents($countryFile);
    }
    if (is_readable($folder . 'lessons.md')) {
        $text .= "\n\n" . file_get_contents($folder . 'lessons.md');
    }
    return $text;
}

/**
 * The standing instructions for the AI check: the job, the kinds of
 * finding, the reply format, then the house style (core.md, the country's
 * file and lessons.md, the lessons learned from past edits), so the check
 * judges the text by the same rules the writer was given.
 */
function textCheckInstructions(string $countryPrefix = '', string $countryCode = ''): string
{
    $job = <<<'TXT'
You check the written text of a page on Finance Fact Library, a personal finance website that publishes official figures. You're given the page's four text fields (intro, explanation, meta_title, meta_description) with the figures filled in, the figures shown on the page as cards, and the text of the official source pages those figures come from.

Work through the explanation ONE HEADING AT A TIME. For each section ask:
1. Is the heading true of the text under it, and of the sources? A heading that states or implies something the text then qualifies is wrong.
2. Does the text state anything the sources contradict or don't support, including any count or total (such as "two rates" when a source lists four)?
3. Is any rule or point stated again in another section?
4. Does the section earn its place under the house style?
Then check the intro and meta fields the same way. Finally, compare the whole explanation with the sources for exceptions, conditions and "what does not count" points that the sources state but the text leaves out or gets wrong.

Report only real problems, most serious first, at most 12 in all. Report problems of fact before problems of style. Kinds:
- contradicts_source: a statement the source pages contradict.
- contradicts_figure: a statement that conflicts with the page's figures or their notes.
- likely_wrong: a statement the sources don't cover that you have good reason to think is wrong or out of date. Say what is correct and why. Don't report a statement just because the sources don't mention it. Your own knowledge may be older than the sources and the figures: where they disagree with what you know, they win.
- missing_region: a rule stated as applying across the whole country when part of it (for example Scotland, Wales or Northern Ireland in the UK, or a state or territory in Australia) has different rules. Only report it where the sources or the figures show a regional difference.
- missing_exception: an exception, condition or "what does not count" point that the sources state and the text leaves out or states in a misleading way. Quote the sentence the omission affects.
- heading_mismatch: a heading that is false, or overstated, given the text under it or the sources.
- duplicated: a rule or point already made in another section. Quote the second place it appears.
- unneeded_section: a section the house style says to leave out (a generic closing section, one only saying a rule is the same everywhere, or one that only restates what the figure cards already show), or one that adds nothing.
- house_style: a clear breach of the house style (including its numbered lessons) that none of the kinds above covers.
- advice: text telling the reader what to do, or recommending products or providers.

Every {fact:...} and {tax_year} placeholder in the text has been replaced by its current value before you read it, so you CANNOT tell a typed figure from a placeholder. Never report that a figure, rate or year is typed, hard-coded or "should be a placeholder", and ignore that rule of the house style: a program checks it on the original text.

Don't report matters of taste: tone, word choice, length or formatting that the house style doesn't mention. Figures you worked out yourself from the given figures are fine if the working is right; report them as contradicts_figure if it's wrong. In the source text, thousands separators have been removed (12570 means 12,570).

For each problem, quote the exact words from the field, copied character for character, at most 25 words. For a heading, quote its words without the leading # characters.

Reply with JSON only, no other text:
{"findings": [{"field": "explanation", "kind": "likely_wrong", "quote": "...", "problem": "..."}]}
or {"findings": []} if there are no problems.

The house style follows, ending with the lessons learned from past edits, which are numbered (L1, L2 and so on). Judge the text against them, and when a text breaks a lesson, give its number.

TXT;

    return $job . houseStyleText($countryPrefix);
}

/** The request for one page: what it is, today's date, its figures, its text and its sources. */
function textCheckRequest(array $subject, array $facts, array $filled, array $sources, array $sourceTexts): string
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
    foreach (TEXT_FIELD_LABELS as $field => $label) {
        $text .= "\n<$field>\n" . ($filled[$field] !== '' ? $filled[$field] : '(empty)') . "\n</$field>\n";
    }

    $sourceBlock = '';
    foreach ($sources as $url => $source) {
        $sourceBlock .= $source['read']
            ? "\n<source name=\"" . $source['name'] . "\" url=\"$url\">\n" . $sourceTexts[$url] . "\n</source>\n"
            : "\n(Source {$source['name']}, $url, could not be read: {$source['error']})\n";
    }

    return "Page: {$subject['name']}\n"
        . "Country: {$subject['country_name']}\n"
        . "Section: {$subject['category_name']} > {$subject['subcategory_name']}\n"
        . 'Today: ' . date('j F Y') . "\n"
        . "\nFigures on the page:\n" . implode("\n", $lines) . "\n"
        . "\nThe page's text:\n" . $text
        . "\nSource pages:\n" . ($sourceBlock !== '' ? $sourceBlock : "(none)\n");
}
