<?php
/**
 * Articles drip: releases articles (guides) slowly, like the fact-page drip and the glossary drip (decided 7 Dec 2026).
 *
 * JOB TYPE   drip_articles     PAYLOAD  {} (none: the pace is the 'articles_per_day' setting, set on /admin/drip.php)
 *
 * An article is imported as a draft or published row and has no page until this job stamps article_templates.released_at.
 * That also brings its sitemap entry and the "Further reading" links on the fact pages it supports. Only a READY article is
 * released (includes/articles.php, articleReleaseQueue()): published, reviewed by a person, with its text, meta fields,
 * a source and at least two published fact pages. Release order is scored (includes/articles.php) so the countries mix.
 *
 * EACH RUN
 *   1. Articles a day is 0?  Paused. Check again in 6 hours.
 *   2. Last release less than one slot ago (24h / articles a day)?  Wait out the rest of the slot.
 *   3. Take the first article in the queue. None?  Check again in 6 hours.
 *   4. Release it (one UPDATE that only touches an article still held back), record the time, wait one slot.
 *
 * START IT    php scripts/run-jobs.php --enqueue=drip_articles --payload='{}' --unique=drip_articles
 * PREVIEW IT  php scripts/run-jobs.php --dry-run
 * PAUSE IT    set articles a day to 0 on /admin/drip.php (or --cancel=drip_articles)
 */

require_once __DIR__ . '/../articles.php';
require_once __DIR__ . '/../drip-plan.php'; // dripDuration()

const ARTICLES_IDLE_RECHECK_SECONDS = 21600; // 6 hours

registerJobHandler('drip_articles', 'handleDripArticles');

function handleDripArticles(PDO $pdo, array $payload, array $job, array $context): ?string
{
    $dryRun = !empty($context['dry_run']);
    $perDay = getArticlesPerDay($pdo);
    if ($perDay === 0) {
        return articlesDripWait($dryRun, ARTICLES_IDLE_RECHECK_SECONDS, 'Paused: articles a day is 0 (set it on /admin/drip.php).');
    }

    $slot = (int) round(86400 / $perDay);
    $since = articlesSecondsSinceRelease($pdo);
    if ($since !== null && $since < $slot) {
        return articlesDripWait($dryRun, $slot - $since, 'Next slot in ' . dripDuration($slot - $since) . ' (' . $perDay . ' a day).');
    }

    $queue = articleReleaseQueue($pdo);
    if (!$queue) {
        return articlesDripWait($dryRun, ARTICLES_IDLE_RECHECK_SECONDS, 'No article is ready and waiting (see /admin/drip.php).');
    }

    $next = $queue[0];
    $why = $next['page_count'] . ' published fact page(s) linked, score ' . number_format($next['score'], 2);
    if ($dryRun) {
        return 'WOULD release "' . $next['title'] . '" (' . $next['code'] . '): ' . $why . '. Then wait ' . dripDuration($slot) . '.';
    }

    // Only an article still held back is touched, so two runs can never release the same one twice.
    $update = $pdo->prepare('UPDATE article_templates SET released_at = NOW() WHERE id = :id AND released_at IS NULL');
    $update->execute(['id' => $next['id']]);
    if ($update->rowCount() !== 1) {
        throw new JobDeferred(60, 'Article ' . $next['id'] . ' changed while releasing; will look again.');
    }
    $pdo->prepare(
        "INSERT INTO app_settings (setting_key, setting_value) VALUES (:k, NOW())
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    )->execute(['k' => ARTICLES_LAST_RELEASE_SETTING]);

    throw new JobDeferred($slot, 'Released "' . $next['title'] . '" (' . $next['code'] . '): ' . $why
        . '. Next slot in ' . dripDuration($slot) . '. ' . (count($queue) - 1) . ' more waiting.');
}

function articlesDripWait(bool $dryRun, int $seconds, string $reason): string
{
    if ($dryRun) {
        return 'WOULD wait: ' . $reason;
    }
    throw new JobDeferred($seconds, $reason);
}
