<?php
/**
 * The drip plan: the one place that decides which draft page publishes next, and when.
 *
 * Used by BOTH the drip_global job (includes/job-handlers/drip-global.php), which publishes the first page of
 * the plan when its slot arrives, and the admin page /admin/drip.php, which draws the whole plan. Because they
 * share this code, the timeline in admin is exactly what the job will do (unless something changes first).
 *
 * THE RULES (agreed with Richard, 30 Nov 2026; also written up in docs/drip-rules.md)
 *
 *   PACE      One global number, pages per day (app_settings 'drip_per_day', default 2, 0 pauses). Every day,
 *             weekends included. A slot is 24 hours divided by the number, so 2 a day is one page every 12 hours.
 *
 *   READY     A draft is eligible only when its country is live and it has an intro, explanation, meta title,
 *             meta description and at least one published figure. Anything else is "blocked", with the reason.
 *
 *   ORDER     Each time a slot arrives, the next page is the first of:
 *             1. PINNED     pages Richard pinned in admin, oldest pin first. They jump the queue.
 *             2. URGENT     pages with a "needed by" date, but only once a deadline has NO SLACK LEFT (changed 11 Dec
 *                           2026; before, every page became urgent 30 days out, so twelve pages sharing one date came
 *                           out back to back). At each slot, for every needed-by date d: the pages due on or before d
 *                           need that many slots, and the slots left before d (less DRIP_URGENT_MARGIN_DAYS of safety)
 *                           are counted. If the pages need as many slots as there are, or more, this slot goes to the
 *                           earliest-dated page (ties by score); otherwise the dated pages wait in the normal tiers and
 *                           the other countries are mixed in. An overdue date always counts. A tax-year change, a
 *                           figure about to date, and so on.
 *             3. UNLOCK     (added 10 Dec 2026) pages that let a waiting article out. A reviewed article is only queued
 *                           once it has ARTICLE_MIN_PAGES (2) published fact pages to link to, so without this rule a
 *                           finished article could sit "not queued" for months while its pages wait their turn in the
 *                           score order. For each such article the plan takes the linked ready drafts it still needs
 *                           (the earliest in content-map order), and they go ahead of the scored pages. Only articles
 *                           that can really be completed count (enough ready linked drafts). No setting.
 *                           ORDER INSIDE THE TIER (changed 11 Dec 2026): by the same score as the scored pages, which
 *                           includes the closeness bonus (see SCORED). Before, it went article by article (fewest pages needed, then article id),
 *                           and because article ids run in import order, every article of one country came out in a
 *                           run. The score's country-share part now spreads the countries out, and demand orders topics.
 *                           Same-country penalty (added 11 Dec 2026): the country of the previous release loses 0.05 after
 *                           one in a row and 1.0 after two, so no country comes out three times running in this tier
 *                           (unless nothing else is left in it). Pinned and urgent pages are not affected.
 *             4. SCORED     everything else, highest score first. Score (0 to 1) =
 *                             WEIGHT_DEMAND  0.40  Search Console demand (proxy, see below)
 *                             WEIGHT_COUNTRY 0.30  country share: the country furthest behind its fair share
 *                             WEIGHT_ORDER   0.20  content-map order inside the country (lowest subject id first)
 *                             WEIGHT_FRESH   0.10  has a published figure effective this year or later
 *                             WEIGHT_CLOSE   0.15  closeness bonus (added 11 Dec 2026), for any page linked to a reviewed,
 *                                                  unreleased article: 1.0 if the article needs one more page, 0.5 if
 *                                                  two (the best of its articles); 0 for pages with no waiting article.
 *                                                  Not a share of 1.0, so the score can reach 1.15.
 *
 *   DEMAND    A draft has no traffic of its own, so demand is a proxy from the pages that are live (impressions in
 *             search_console_pages): the same topic (same slug) live in another country counts in full, pages
 *             in the same category and country count a quarter, and the same category in other countries a tenth.
 *             Log-scaled against the best candidate so one huge page does not flatten the rest.
 *
 *   COUNTRY   Fair share is the country's share of the drafts still waiting (so a 24-draft backlog gets more
 *             slots than a 5-draft one). The country's actual share is its share of releases in the last
 *             COUNTRY_WINDOW_DAYS (14) days. Behind its fair share scores high; ahead of it scores low.
 *
 * The plan is a simulation: it picks a page, records it as released at its slot, and picks again, so the
 * country balance in the timeline moves as it would for real.
 */

// subjectUrl() lives in functions.php. The web page already has it, but the CLI worker (scripts/run-jobs.php)
// does not load it, so load it here (check-page-text.php does the same).
require_once __DIR__ . '/functions.php';

const DRIP_PER_DAY_SETTING = 'drip_per_day';
const DRIP_LAST_RELEASE_SETTING = 'drip_last_release_at';
const DRIP_DEFAULT_PER_DAY = 2;
const DRIP_MAX_PER_DAY = 24;

const DRIP_WEIGHT_DEMAND = 0.40;
const DRIP_WEIGHT_COUNTRY = 0.30;
const DRIP_WEIGHT_ORDER = 0.20;
const DRIP_WEIGHT_FRESH = 0.10;
// Added 11 Dec 2026: bonus for pages that bring a waiting (reviewed, unreleased) article nearer to release. It is added to
// the score of EVERY candidate linked to such an article, whatever its tier (extended from the unlock tier to scored pages
// the same day), so the score can reach 1.15.
const DRIP_WEIGHT_CLOSE = 0.15;
// Added 11 Dec 2026: inside the UNLOCK tier, a page from the country just released loses DRIP_RUN_PENALTY_ONE after one
// in a row, and DRIP_RUN_PENALTY_CAP (more than any score gap) after two, so a country comes out at most twice running
// unless it is the only country left in the tier.
const DRIP_RUN_PENALTY_ONE = 0.05;
const DRIP_RUN_PENALTY_CAP = 1.0;

// Safety margin for the urgent tier, in days of slots: a needed-by date counts as "no slack" this many days before the
// last possible slot, so a late job run or a blocked page does not make the date slip. (Replaced DRIP_URGENT_DAYS = 30
// on 11 Dec 2026.)
const DRIP_URGENT_MARGIN_DAYS = 3;
const DRIP_COUNTRY_WINDOW_DAYS = 14;

/** The pages-per-day setting. 0 means paused. Falls back to the default before migration 042 is applied. */
function getDripPerDay(PDO $pdo): int
{
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = :k');
        $stmt->execute(['k' => DRIP_PER_DAY_SETTING]);
        $saved = $stmt->fetchColumn();
        if ($saved !== false && ctype_digit((string) $saved)) {
            return min(DRIP_MAX_PER_DAY, (int) $saved);
        }
    } catch (Throwable $e) {
        // app_settings comes from migration 041; use the default if it is missing.
    }
    return DRIP_DEFAULT_PER_DAY;
}

function setDripPerDay(PDO $pdo, int $perDay): void
{
    if ($perDay < 0 || $perDay > DRIP_MAX_PER_DAY) {
        throw new InvalidArgumentException('Pages a day must be between 0 and ' . DRIP_MAX_PER_DAY . '.');
    }
    $pdo->prepare(
        "INSERT INTO app_settings (setting_key, setting_value) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    )->execute(['k' => DRIP_PER_DAY_SETTING, 'v' => (string) $perDay]);
}

/** Record that the drip released a page now, so the pace is measured from it. */
function recordDripRelease(PDO $pdo): void
{
    $pdo->prepare(
        "INSERT INTO app_settings (setting_key, setting_value) VALUES (:k, NOW())
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    )->execute(['k' => DRIP_LAST_RELEASE_SETTING]);
}

/** Pin (or unpin) a page and set its optional "needed by" date and reason. */
function saveDripPriority(PDO $pdo, int $subjectId, bool $pinned, ?string $neededBy, string $reason): void
{
    if ($neededBy !== null && $neededBy !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $neededBy)) {
        throw new InvalidArgumentException('The needed-by date must look like 2027-01-15.');
    }
    $neededBy = ($neededBy === '' ? null : $neededBy);
    $reason = mb_substr(trim($reason), 0, 255);

    // Nothing set at all: remove the row so the table only holds pages with an instruction.
    if (!$pinned && $neededBy === null && $reason === '') {
        $pdo->prepare('DELETE FROM drip_priority WHERE subject_id = :id')->execute(['id' => $subjectId]);
        return;
    }
    // pinned_at keeps the original pin time while the page stays pinned, so pin order is stable.
    $pdo->prepare(
        'INSERT INTO drip_priority (subject_id, pinned_at, needed_by, reason)
         VALUES (:id, IF(:pinned = 1, NOW(), NULL), :needed, :reason)
         ON DUPLICATE KEY UPDATE
             pinned_at = IF(:pinned2 = 1, COALESCE(pinned_at, NOW()), NULL),
             needed_by = VALUES(needed_by),
             reason = VALUES(reason)'
    )->execute([
        'id' => $subjectId, 'pinned' => $pinned ? 1 : 0, 'pinned2' => $pinned ? 1 : 0,
        'needed' => $neededBy, 'reason' => $reason,
    ]);
}

/**
 * Build the plan.
 *
 * Returns:
 *   per_day     the setting
 *   slot        seconds between releases (0 when paused)
 *   now         the database's current time (unix)
 *   next_due    when the next release is due (unix; may be in the past = due now)
 *   items       READY drafts in the order they will publish, each with: id, name, slug, country_code,
 *               country_name, url, at (unix slot time), tier ('pinned'|'urgent'|'scored'), score, parts, why
 *   blocked     drafts that cannot publish yet, each with id, name, country_code, url, reasons[]
 *   countries   per country: code, name, live, published, drafts, ready
 */
function buildDripPlan(PDO $pdo): array
{
    $perDay = getDripPerDay($pdo);
    $slot = $perDay > 0 ? intdiv(86400, $perDay) : 0;
    $now = strtotime((string) $pdo->query('SELECT NOW()')->fetchColumn());
    $thisYear = (int) date('Y', $now);

    // --- Every subject, with its country and the facts that decide readiness. ---
    // The text test is the same as the old drip handler's: at least one non-space character in each field.
    $rows = $pdo->query(
        "SELECT s.id, s.name, s.slug, s.status, s.published_at,
                c.slug AS category_slug, sc.slug AS subcategory_slug,
                j.code AS country_code, j.name AS country_name, j.url_prefix, j.is_active,
                (s.intro            REGEXP '[^[:space:]]') AS has_intro,
                (s.explanation      REGEXP '[^[:space:]]') AS has_explanation,
                (s.meta_title       REGEXP '[^[:space:]]') AS has_meta_title,
                (s.meta_description REGEXP '[^[:space:]]') AS has_meta_description,
                EXISTS (SELECT 1 FROM subject_facts sf JOIN facts f ON f.id = sf.fact_id
                        WHERE sf.subject_id = s.id AND f.status = 'published') AS has_figure,
                EXISTS (SELECT 1 FROM subject_facts sf JOIN facts f ON f.id = sf.fact_id
                        WHERE sf.subject_id = s.id AND f.status = 'published'
                          AND f.effective_from >= MAKEDATE(YEAR(NOW()), 1)) AS has_fresh_figure,
                dp.pinned_at, dp.needed_by, dp.reason AS priority_reason
         FROM subjects s
         JOIN subcategories sc ON sc.id = s.subcategory_id
         JOIN categories c ON c.id = sc.category_id
         JOIN jurisdictions j ON j.id = c.jurisdiction_id
         LEFT JOIN drip_priority dp ON dp.subject_id = s.id
         WHERE s.status IN ('draft', 'published') AND j.parent_id IS NULL
         ORDER BY s.id"
    )->fetchAll();

    // --- Search Console impressions by page path (trailing slash removed so paths always compare equal). ---
    $impr = [];
    foreach ($pdo->query('SELECT page_path, impressions FROM search_console_pages')->fetchAll() as $r) {
        $impr[rtrim((string) $r['page_path'], '/')] = (int) $r['impressions'];
    }

    // Live-page traffic grouped three ways, for the demand proxy.
    $topicTotals = [];     // slug => [country => impressions]
    $categoryTotals = [];  // category slug => [country => impressions]
    $countries = [];
    $history = [];         // [unix time, country code] of real releases inside the window
    $windowStart = $now - DRIP_COUNTRY_WINDOW_DAYS * 86400;

    foreach ($rows as &$r) {
        $code = $r['country_code'];
        $countries[$code] ??= ['code' => $code, 'name' => $r['country_name'], 'live' => (bool) $r['is_active'],
                               'published' => 0, 'drafts' => 0, 'ready' => 0];
        $r['url'] = subjectUrl((string) $r['url_prefix'], $r['category_slug'], $r['subcategory_slug'], $r['slug']);
        if ($r['status'] === 'published') {
            $countries[$code]['published']++;
            $n = $impr[rtrim($r['url'], '/')] ?? 0;
            $topicTotals[$r['slug']][$code] = ($topicTotals[$r['slug']][$code] ?? 0) + $n;
            $categoryTotals[$r['category_slug']][$code] = ($categoryTotals[$r['category_slug']][$code] ?? 0) + $n;
            // Releases in the window count towards country balance (a page published by hand counts too).
            if ($r['published_at'] !== null && strtotime($r['published_at']) >= $windowStart) {
                $history[] = [strtotime($r['published_at']), $code];
            }
        } else {
            $countries[$code]['drafts']++;
        }
    }
    unset($r);

    // --- Split the drafts into ready and blocked. ---
    $candidates = [];
    $blocked = [];
    foreach ($rows as $r) {
        if ($r['status'] !== 'draft') {
            continue;
        }
        $reasons = [];
        if (!(int) $r['is_active']) {
            $reasons[] = $r['country_name'] . ' is not live yet';
        }
        foreach (['has_intro' => 'intro', 'has_explanation' => 'explanation', 'has_meta_title' => 'meta title',
                  'has_meta_description' => 'meta description'] as $col => $label) {
            if (!(int) $r[$col]) {
                $reasons[] = 'no ' . $label;
            }
        }
        if (!(int) $r['has_figure']) {
            $reasons[] = 'no published figure';
        }
        if ($reasons) {
            $blocked[] = ['id' => (int) $r['id'], 'name' => $r['name'], 'country_code' => $r['country_code'],
                          'url' => $r['url'], 'reasons' => $reasons, 'pinned' => $r['pinned_at'] !== null,
                          'needed_by' => $r['needed_by'], 'priority_reason' => $r['priority_reason']];
            continue;
        }

        // Demand proxy (impressions): same topic live elsewhere, plus category traffic.
        $topic = 0;
        foreach ($topicTotals[$r['slug']] ?? [] as $cc => $n) {
            if ($cc !== $r['country_code']) {
                $topic += $n;
            }
        }
        $ownCat = $categoryTotals[$r['category_slug']][$r['country_code']] ?? 0;
        $otherCat = array_sum($categoryTotals[$r['category_slug']] ?? []) - $ownCat;
        $r['raw_demand'] = $topic + 0.25 * $ownCat + 0.10 * $otherCat;
        $r['topic_impr'] = $topic;
        $countries[$r['country_code']]['ready']++;
        $candidates[] = $r;
    }
    $maxRaw = $candidates ? max(array_column($candidates, 'raw_demand')) : 0;

    // --- Simulate the releases. ---
    $nextDue = dripNextDue($pdo, $rows, $now, $slot);
    // WHAT THE TIMELINE STARTS FROM (display only). The list is drawn from the moment the next release will
    // really happen. That is the later of three times: now, the calculated due time (last release plus one slot),
    // and the drip job's own queued run time (jobs.run_after). The third one matters right after the pace is
    // changed: the job set its run time under the OLD slot length, and it only works out a new one when it next
    // runs, so a faster pace "takes effect at the next slot". Without it, an overdue calculated time clamped to
    // "now" made the first page look as if it was due at the moment the page was loaded, every time.
    // The handler does not use this: it decides from 'next_due' below, which is left as the calculated time,
    // so what gets published and when is unchanged.
    $jobDue = 0;
    if ($slot > 0) {
        $jobRow = $pdo->query("SELECT run_after FROM jobs WHERE job_type = 'drip_global' AND status = 'queued' ORDER BY run_after ASC LIMIT 1")->fetchColumn();
        $jobDue = $jobRow ? (int) strtotime((string) $jobRow) : 0;
    }
    $at = max($now, $nextDue, $jobDue);
    $items = [];

    // --- Articles waiting for fact pages (UNLOCK tier). ---
    // Each reviewed, published, unreleased article in a live country, with how many of its linked fact pages are
    // already published and which subjects it links to. Before migration 057 the tables do not exist: no articles.
    $minPages = defined('ARTICLE_MIN_PAGES') ? ARTICLE_MIN_PAGES : 2;
    $articleNeeds = [];
    try {
        $arts = $pdo->query(
            "SELECT a.id, a.title FROM article_templates a
             JOIN jurisdictions j ON j.id = a.jurisdiction_id AND j.is_active = 1
             WHERE a.status = 'published' AND a.released_at IS NULL AND a.reviewed_at IS NOT NULL
               AND TRIM(a.body) <> '' AND TRIM(COALESCE(a.meta_title, '')) <> ''
               AND TRIM(COALESCE(a.meta_description, '')) <> '' AND TRIM(COALESCE(a.source_list, '')) <> ''
             ORDER BY a.id"
        )->fetchAll();
        foreach ($arts as $a) {
            $articleNeeds[(int) $a['id']] = ['title' => $a['title'], 'pub' => 0, 'subjects' => []];
        }
        if ($articleNeeds) {
            foreach ($pdo->query('SELECT sa.article_id, sa.subject_id, s.status FROM subject_articles sa JOIN subjects s ON s.id = sa.subject_id')->fetchAll() as $l) {
                $aid = (int) $l['article_id'];
                if (isset($articleNeeds[$aid])) {
                    $articleNeeds[$aid]['subjects'][(int) $l['subject_id']] = true;
                    if ($l['status'] === 'published') {
                        $articleNeeds[$aid]['pub']++;
                    }
                }
            }
        }
    } catch (PDOException $e) {
        $articleNeeds = [];
    }

    $runCountry = null; // country of the latest release in the plan, and how many in a row it has had
    $runLen = 0;
    while ($candidates) {
        $remaining = count($candidates);
        $byCountry = [];
        foreach ($candidates as $c) {
            $byCountry[$c['country_code']][] = (int) $c['id'];
        }
        // Releases inside the window ending at this slot.
        $winFrom = $at - DRIP_COUNTRY_WINDOW_DAYS * 86400;
        $recent = [];
        $recentTotal = 0;
        foreach ($history as [$t, $cc]) {
            if ($t >= $winFrom) {
                $recent[$cc] = ($recent[$cc] ?? 0) + 1;
                $recentTotal++;
            }
        }

        // UNLOCK: for every article that still needs pages, the linked ready drafts it needs (earliest first).
        // A draft that serves several articles takes the most urgent one (fewest pages still needed, then oldest).
        $unlockers = [];
        $closeMap = []; // subject id => closeness 0 to 1, for every candidate linked to a waiting article
        foreach ($articleNeeds as $aid => $a) {
            $need = $minPages - $a['pub'];
            if ($need <= 0) {
                continue;
            }
            // Closeness (all candidates linked to this article, even if it cannot be completed yet).
            foreach ($candidates as $c) {
                if (isset($a['subjects'][(int) $c['id']])) {
                    $closeMap[(int) $c['id']] = max($closeMap[(int) $c['id']] ?? 0.0, $need <= 1 ? 1.0 : 0.5);
                }
            }
            $linked = [];
            foreach ($candidates as $c) {
                if (isset($a['subjects'][(int) $c['id']])) {
                    $linked[] = (int) $c['id'];
                }
            }
            if (count($linked) < $need) {
                continue; // cannot be completed yet (a linked page is blocked), so do not rush the others
            }
            sort($linked);
            foreach (array_slice($linked, 0, $need) as $sid) {
                if (!isset($unlockers[$sid]) || [$need, $aid] < [$unlockers[$sid]['need'], $unlockers[$sid]['aid']]) {
                    $unlockers[$sid] = ['need' => $need, 'aid' => $aid, 'title' => $a['title']];
                }
            }
        }

        // URGENT: is any needed-by deadline out of slack at this slot? Count the dated, unpinned pages due on or
        // before each date and compare with the slots left before it (earliest-deadline-first scheduling). When one
        // is, every page due on or before the tightest such date is urgent and goes first, soonest date first.
        $dueDates = [];
        foreach ($candidates as $c) {
            if ($c['needed_by'] !== null && $c['pinned_at'] === null) {
                $dueDates[$c['needed_by']] = ($dueDates[$c['needed_by']] ?? 0) + 1;
            }
        }
        ksort($dueDates);
        $urgentUpTo = null; // pages due on or before this date are urgent
        $cum = 0;
        foreach ($dueDates as $d => $n) {
            $cum += $n;
            if ($slot > 0) {
                $last = strtotime($d) - DRIP_URGENT_MARGIN_DAYS * 86400; // last slot we want to use for this date
                $slotsLeft = $last >= $at ? intdiv($last - $at, $slot) + 1 : 0;
            } else {
                $slotsLeft = 0; // paused: nothing is released, so treat every dated page as urgent in the display
            }
            if ($cum >= $slotsLeft) {
                $urgentUpTo = $d; // the tightest date wins; later dates cannot be tighter than their own count
                break;
            }
        }

        $best = null;
        foreach ($candidates as $i => $c) {
            $cc = $c['country_code'];
            $fair = count($byCountry[$cc]) / $remaining;
            $actual = $recentTotal > 0 ? (($recent[$cc] ?? 0) / $recentTotal) : 0.0;
            $countryPart = max(0.0, min(1.0, (($fair - $actual) + 1) / 2));
            $rank = array_search((int) $c['id'], $byCountry[$cc], true); // candidates are in id order
            $orderPart = count($byCountry[$cc]) > 1 ? 1 - $rank / (count($byCountry[$cc]) - 1) : 1.0;
            $demandPart = $maxRaw > 0 ? log(1 + $c['raw_demand']) / log(1 + $maxRaw) : 0.0;
            $freshPart = (int) $c['has_fresh_figure'] ? 1.0 : 0.0;
            $closePart = DRIP_WEIGHT_CLOSE * ($closeMap[(int) $c['id']] ?? 0.0);
            $score = DRIP_WEIGHT_DEMAND * $demandPart + DRIP_WEIGHT_COUNTRY * $countryPart
                   + DRIP_WEIGHT_ORDER * $orderPart + DRIP_WEIGHT_FRESH * $freshPart + $closePart;

            // Tier: pinned beats urgent beats scored.
            $tier = 'scored';
            $daysLeft = null;
            if ($c['needed_by'] !== null) {
                $daysLeft = (int) floor((strtotime($c['needed_by']) - strtotime(date('Y-m-d', $at))) / 86400);
            }
            if ($c['pinned_at'] !== null) {
                $tier = 'pinned';
            } elseif ($urgentUpTo !== null && $c['needed_by'] !== null && $c['needed_by'] <= $urgentUpTo) {
                $tier = 'urgent';
            } elseif (isset($unlockers[(int) $c['id']])) {
                $tier = 'unlock';
            }
            // Sort key: tier first, then within the tier (pin time / needed-by date / pages still needed and
            // article age / score). Every key has four parts so PHP compares them part by part.
            $unl = $unlockers[(int) $c['id']] ?? null;
            $key = match ($tier) {
                'pinned' => [0, strtotime($c['pinned_at']), 0, 0],
                'urgent' => [1, strtotime($c['needed_by']), -$score, 0],
                // Same score as the scored pages (closeness included), less the same-country penalty, so countries mix.
                'unlock' => [2, -($score
                                  - ($cc === $runCountry ? ($runLen >= 2 ? DRIP_RUN_PENALTY_CAP : DRIP_RUN_PENALTY_ONE) : 0.0)),
                             (int) $c['id'], 0],
                default  => [3, -$score, (int) $c['id'], 0],
            };
            if ($best === null || $key < $best['key']) {
                $best = ['i' => $i, 'key' => $key, 'tier' => $tier, 'score' => $score, 'days_left' => $daysLeft,
                         'unlock_title' => $unl['title'] ?? null,
                         'parts' => ['demand' => $demandPart, 'country' => $countryPart, 'order' => $orderPart,
                                     'fresh' => $freshPart, 'fair' => $fair, 'actual' => $actual,
                                     // Closeness bonus (already inside the score), shown on the admin page.
                                     'close' => $closePart]];
            }
        }

        $c = $candidates[$best['i']];
        array_splice($candidates, $best['i'], 1);
        // The simulated release counts as a published page for every article that links to it.
        foreach ($articleNeeds as $aid => $a) {
            if (isset($a['subjects'][(int) $c['id']])) {
                $articleNeeds[$aid]['pub']++;
            }
        }
        $items[] = [
            'id' => (int) $c['id'], 'name' => $c['name'], 'slug' => $c['slug'], 'url' => $c['url'],
            'country_code' => $c['country_code'], 'country_name' => $c['country_name'],
            'at' => $at, 'tier' => $best['tier'], 'score' => $best['score'], 'parts' => $best['parts'],
            'needed_by' => $c['needed_by'], 'days_left' => $best['days_left'],
            'priority_reason' => $c['priority_reason'], 'topic_impr' => (int) $c['topic_impr'],
            'why' => dripWhy($best, $c),
        ];
        $history[] = [$at, $c['country_code']];
        $runLen = ($c['country_code'] === $runCountry) ? $runLen + 1 : 1;
        $runCountry = $c['country_code'];
        // A paused drip has no slot; space the simulated list a day apart so it still reads in order.
        $at += $slot > 0 ? $slot : 86400;
    }

    return ['per_day' => $perDay, 'slot' => $slot, 'now' => $now, 'next_due' => $nextDue, 'items' => $items,
            'blocked' => $blocked, 'countries' => array_values($countries)];
}

/**
 * When the next release is due. Measured from the drip's own last release when recorded, otherwise from the
 * newest published page in a live country (so switching from the old per-country jobs does not cause a burst).
 */
function dripNextDue(PDO $pdo, array $rows, int $now, int $slot): int
{
    if ($slot === 0) {
        return $now;
    }
    $stmt = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = :k');
    $stmt->execute(['k' => DRIP_LAST_RELEASE_SETTING]);
    $last = $stmt->fetchColumn();
    $lastTs = $last ? strtotime((string) $last) : false;
    if ($lastTs === false) {
        foreach ($rows as $r) {
            if ($r['status'] === 'published' && (int) $r['is_active'] && $r['published_at'] !== null) {
                $lastTs = max((int) $lastTs, strtotime($r['published_at']));
            }
        }
    }
    return $lastTs ? $lastTs + $slot : $now;
}

/** One plain sentence on why this page is where it is. */
function dripWhy(array $best, array $c): string
{
    $bits = [];
    if ($best['tier'] === 'pinned') {
        $bits[] = 'Pinned' . ($c['priority_reason'] ? ': ' . $c['priority_reason'] : '');
    } elseif ($best['tier'] === 'unlock') {
        $bits[] = 'Lets the article "' . $best['unlock_title'] . '" out (it needs published fact pages to link to)';
    } elseif ($best['tier'] === 'urgent') {
        $d = $best['days_left'];
        $bits[] = 'Needed by ' . date('j M Y', strtotime($c['needed_by']))
            . ($d < 0 ? ' (overdue)' : ' (' . $d . ' day' . ($d === 1 ? '' : 's') . ')')
            . ($c['priority_reason'] ? ': ' . $c['priority_reason'] : '');
    } else {
        $p = $best['parts'];
        if ($p['demand'] >= 0.5) {
            $bits[] = 'search demand from live pages';
        }
        if ($p['country'] >= 0.55) {
            $bits[] = $c['country_name'] . ' is behind its share';
        } elseif ($p['country'] <= 0.4) {
            $bits[] = $c['country_name'] . ' is ahead of its share';
        }
        if ($p['order'] >= 0.99) {
            $bits[] = 'next in its content map';
        }
        if ($p['fresh'] > 0) {
            $bits[] = 'current-year figures';
        }
        if (!$bits) {
            $bits[] = 'balanced score';
        }
        $bits[0] = ucfirst($bits[0]);
    }
    return implode('; ', $bits);
}

/** 200000 seconds -> "2d 7h"; 5400 -> "1h 30m". For notes people read. */
function dripDuration(int $seconds): string
{
    $days = intdiv($seconds, 86400);
    $hours = intdiv($seconds % 86400, 3600);
    $minutes = intdiv($seconds % 3600, 60);

    if ($days > 0) {
        return $days . 'd ' . $hours . 'h';
    }
    if ($hours > 0) {
        return $hours . 'h ' . $minutes . 'm';
    }
    return max(1, $minutes) . 'm';
}
