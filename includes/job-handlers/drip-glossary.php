<?php
/**
 * Glossary page drip: releases glossary term pages slowly, like the fact-page drip (decided 4 Dec 2026).
 *
 * JOB TYPE   drip_glossary     PAYLOAD  {} (none: the pace is the 'glossary_pages_per_day' setting, set on /admin/drip.php)
 *
 * A term shows on its country's A-Z page as soon as it is imported. Its OWN page (/xx/glossary/<term>/), its sitemap entry
 * and the auto-link to it wait for this job, which stamps glossary_terms.page_released_at. Only terms that already meet the
 * quality bar (body, source, at least GLOSSARY_PAGE_MIN_LINKS related published pages or terms) are released; the order is
 * in glossaryReleaseQueue(): scored like the pages drip (fact pages that use the term, country share, related terms), so countries mix.
 *
 * EACH RUN
 *   1. Pages a day is 0?  Paused. Check again in 6 hours.
 *   2. Last release less than one slot ago (24h / pages a day)?  Wait out the rest of the slot.
 *   3. Take the first term in the queue. None?  Check again in 6 hours.
 *   4. Release it (one UPDATE that only touches a term still held back), record the time, wait one slot.
 *
 * START IT    php scripts/run-jobs.php --enqueue=drip_glossary --payload='{}' --unique=drip_glossary
 * PREVIEW IT  php scripts/run-jobs.php --dry-run
 * PAUSE IT    set glossary pages a day to 0 on /admin/drip.php (or --cancel=drip_glossary)
 */

// The pace setting and its helpers live in includes/glossary.php so the admin page can use them without loading the job runner.
require_once __DIR__ . '/../glossary.php';
require_once __DIR__ . '/../drip-plan.php'; // dripDuration()

const GLOSSARY_IDLE_RECHECK_SECONDS = 21600; // 6 hours

registerJobHandler('drip_glossary', 'handleDripGlossary');

function handleDripGlossary(PDO $pdo, array $payload, array $job, array $context): ?string
{
    $dryRun = !empty($context['dry_run']);
    $perDay = getGlossaryPerDay($pdo);
    if ($perDay === 0) {
        return glossaryDripWait($dryRun, GLOSSARY_IDLE_RECHECK_SECONDS, 'Paused: glossary pages a day is 0 (set it on /admin/drip.php).');
    }

    $slot = (int) round(86400 / $perDay);
    $since = glossarySecondsSinceRelease($pdo);
    if ($since !== null && $since < $slot) {
        return glossaryDripWait($dryRun, $slot - $since, 'Next slot in ' . dripDuration($slot - $since) . ' (' . $perDay . ' a day).');
    }

    $queue = glossaryReleaseQueue($pdo);
    if (!$queue) {
        return glossaryDripWait($dryRun, GLOSSARY_IDLE_RECHECK_SECONDS, 'No term is waiting for a page (see /admin/drip.php).');
    }

    $next = $queue[0];
    $why = $next['page_count'] . ' published fact page(s), ' . $next['related_count'] . ' related term(s), score ' . number_format($next['score'], 2);
    if ($dryRun) {
        return 'WOULD release the page for "' . $next['term'] . '" (' . $next['code'] . '): ' . $why . '. Then wait ' . dripDuration($slot) . '.';
    }

    // Only a term still held back is touched, so two runs can never release the same one twice.
    $update = $pdo->prepare('UPDATE glossary_terms SET page_released_at = NOW() WHERE id = :id AND page_released_at IS NULL');
    $update->execute(['id' => $next['id']]);
    if ($update->rowCount() !== 1) {
        throw new JobDeferred(60, 'Term ' . $next['id'] . ' changed while releasing; will look again.');
    }
    $pdo->prepare(
        "INSERT INTO app_settings (setting_key, setting_value) VALUES (:k, NOW())
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    )->execute(['k' => GLOSSARY_LAST_RELEASE_SETTING]);

    throw new JobDeferred($slot, 'Released the page for "' . $next['term'] . '" (' . $next['code'] . '): ' . $why
        . '. Next slot in ' . dripDuration($slot) . '. ' . (count($queue) - 1) . ' more waiting.');
}

function glossaryDripWait(bool $dryRun, int $seconds, string $reason): string
{
    if ($dryRun) {
        return 'WOULD wait: ' . $reason;
    }
    throw new JobDeferred($seconds, $reason);
}
