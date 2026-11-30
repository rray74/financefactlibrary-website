<?php
/**
 * Global drip publisher: one job for every country, ordered by the rules in includes/drip-plan.php.
 *
 * JOB TYPE   drip_global      PAYLOAD  {} (none: the pace is the 'drip_per_day' setting, changed on /admin/drip.php)
 *
 * It replaces the four per-country jobs (drip_country, includes/job-handlers/drip.php, which stays for
 * reference and can still be used for a one-off country).
 *
 * EACH RUN
 *   1. Pages a day is 0?  Paused. Check again in 6 hours.
 *   2. Last release less than one slot ago (24h / pages a day)?  Wait out the rest of the slot.
 *   3. Take the first page of the plan (pinned, then urgent, then best score). None ready?  Check again in 6 hours.
 *   4. Publish it (a single UPDATE that only touches a page still marked 'draft'), record the release time, and
 *      wait one slot.
 * result_note always says what the job last decided: `php scripts/run-jobs.php --status`.
 *
 * START IT    php scripts/run-jobs.php --enqueue=drip_global --payload='{}' --unique=drip_global
 * PREVIEW IT  php scripts/run-jobs.php --dry-run
 * PAUSE IT    set pages a day to 0 on /admin/drip.php (or --cancel=drip_global)
 *
 * CUTOVER     cancel the four old jobs (--cancel=drip_country:AU, :NZ, :CA, :US) when you enqueue this one, or
 *             two jobs would publish at once. Keep exactly one worker row in cron.
 */

require_once __DIR__ . '/../drip-plan.php';

const DRIP_GLOBAL_IDLE_RECHECK_SECONDS = 21600; // 6 hours

registerJobHandler('drip_global', 'handleDripGlobal');

function handleDripGlobal(PDO $pdo, array $payload, array $job, array $context): ?string
{
    $dryRun = !empty($context['dry_run']);
    $plan = buildDripPlan($pdo);

    if ($plan['per_day'] === 0) {
        return dripGlobalWait($dryRun, DRIP_GLOBAL_IDLE_RECHECK_SECONDS, 'Paused: pages a day is 0 (set it on /admin/drip.php).');
    }

    $wait = $plan['next_due'] - $plan['now'];
    if ($wait > 0) {
        return dripGlobalWait($dryRun, $wait, 'Next slot in ' . dripDuration($wait) . ' (' . $plan['per_day'] . ' a day).');
    }

    if (!$plan['items']) {
        return dripGlobalWait($dryRun, DRIP_GLOBAL_IDLE_RECHECK_SECONDS,
            'No draft page is ready (' . count($plan['blocked']) . ' blocked; see /admin/drip.php).');
    }

    $next = $plan['items'][0];
    if ($dryRun) {
        return 'WOULD publish "' . $next['name'] . '" (' . $next['country_code'] . ', subject ' . $next['id'] . '): '
            . $next['why'] . '. Then wait ' . dripDuration($plan['slot']) . '.';
    }

    // published_at is set to NOW(): this IS the release moment (as in the per-country drip).
    $update = $pdo->prepare("UPDATE subjects SET status = 'published', published_at = NOW() WHERE id = :id AND status = 'draft'");
    $update->execute(['id' => $next['id']]);
    if ($update->rowCount() !== 1) {
        throw new JobDeferred(60, 'Page ' . $next['id'] . ' changed while publishing; will look again.');
    }
    recordDripRelease($pdo);
    // A pin is spent once the page is out; leave needed_by and the reason as a record.
    $pdo->prepare('UPDATE drip_priority SET pinned_at = NULL WHERE subject_id = :id')->execute(['id' => $next['id']]);

    throw new JobDeferred(
        $plan['slot'],
        'Published "' . $next['name'] . '" (' . $next['country_code'] . ', subject ' . $next['id'] . '): ' . $next['why']
        . '. Next slot in ' . dripDuration($plan['slot']) . '.'
    );
}

function dripGlobalWait(bool $dryRun, int $seconds, string $reason): string
{
    if ($dryRun) {
        return 'WOULD wait: ' . $reason;
    }
    throw new JobDeferred($seconds, $reason);
}
