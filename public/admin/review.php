<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/fact-writer.php';
require_once __DIR__ . '/../../includes/admin-auth.php';
// getCountryCodesBySubjectId(), for the flag beside each page name.
require_once __DIR__ . '/../../includes/admin-queries.php';

// Must be first: sends anyone not logged in to /admin/login.php. It also
// starts the admin session that the code below uses.
requireAdmin();

// Session is used for a CSRF token (so another site can't submit these
// forms on your behalf while you're logged in) and for the one-off
// message shown after an action.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// ------------------------------------------------------------
// Actions. Both go through fact-writer.php, so every value change
// writes a fact_history row, which editing in phpMyAdmin wouldn't.
// After handling, redirect back (Post/Redirect/Get) so refreshing the
// page can't resubmit the form.
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $factId = (int) ($_POST['fact_id'] ?? 0);
    $changeId = (int) ($_POST['change_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    try {
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            throw new RuntimeException('Form expired. Please try again.');
        }

        $pdo = getDbConnection();

        if ($action === 'approve_change' || $action === 'reject_change') {
            // Held changes from the pipeline (see "Held for review" below).
            $stmt = $pdo->prepare("SELECT * FROM fact_changes WHERE id = :id AND status = 'held'");
            $stmt->execute(['id' => $changeId]);
            $change = $stmt->fetch();
            if (!$change) {
                throw new RuntimeException('That change has already been dealt with.');
            }

            if ($action === 'approve_change') {
                // Publish through updateFactValue(), so it's recorded in the
                // fact's history and linked back to this proposal.
                withTransaction($pdo, function () use ($pdo, $change) {
                    // The proposal's effective date and tax year go with it
                    // (AI proposals read them from the source page). A date
                    // still in the future is refused by updateFactValue(),
                    // with a message saying to approve it once it's in effect.
                    updateFactValue($pdo, (int) $change['fact_id'], $change['proposed_value'], [
                        'change_source'  => 'pipeline',
                        'fact_change_id' => (int) $change['id'],
                        'effective_from' => $change['effective_from'],
                        'tax_year'       => $change['tax_year'],
                        'note'           => 'Approved on the review page',
                    ]);
                    // Approved means checked against the source, so the
                    // figure also leaves "Needs a look".
                    markFactVerified($pdo, (int) $change['fact_id']);
                    $pdo->prepare(
                        "UPDATE fact_changes SET status = 'applied', decided_at = NOW(), applied_at = NOW() WHERE id = :id"
                    )->execute(['id' => $change['id']]);
                });
                $_SESSION['flash'] = ['type' => 'success', 'text' => 'Change approved and published.'];
            } else {
                $pdo->prepare("UPDATE fact_changes SET status = 'rejected', decided_at = NOW() WHERE id = :id")
                    ->execute(['id' => $change['id']]);
                $_SESSION['flash'] = ['type' => 'info', 'text' => 'Change rejected. The current figure stays.'];
            }

            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
            exit;
        }

        if ($factId <= 0) {
            throw new RuntimeException('No fact selected.');
        }

        if ($action === 'verify') {
            // Figure checked and still correct, so just reset the review window.
            markFactVerified($pdo, $factId);
            $_SESSION['flash'] = ['type' => 'success', 'text' => 'Marked as verified.'];

        } elseif ($action === 'update') {
            $newValue = trim($_POST['new_value'] ?? '');
            $effectiveFrom = trim($_POST['effective_from'] ?? '');

            if ($newValue === '') {
                throw new RuntimeException('Enter the new value.');
            }
            if ($effectiveFrom !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveFrom)) {
                throw new RuntimeException('Effective date must be a valid date.');
            }

            $changed = updateFactValue($pdo, $factId, $newValue, [
                'change_source'  => 'manual',
                'effective_from' => $effectiveFrom ?: null,
                'note'           => 'Updated from the review page',
            ]);

            $_SESSION['flash'] = $changed
                ? ['type' => 'success', 'text' => 'Value updated and recorded in history.']
                : ['type' => 'info', 'text' => 'Same value as before, so it was marked as verified instead.'];

        } else {
            throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $e) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => $e->getMessage()];
    }

    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// The message from the last action ($_SESSION['flash']) is now shown by
// includes/admin-nav.php, which every admin page shares.

$pageTitle = 'Facts Due for Review';
$noindex = true; // admin page, keep it out of search results
$adminSection = 'review';
$dueFacts = getFactsDueForReview();
$heldChanges = getHeldChanges();
$needsAttention = getFactsNeedingAttention();
$overlaps = getOverlappingSubjects(0.5);

// A small flag before a page or fact name, found from the subject id (the lists here carry the id, not the country).
// Decorative: the page's name is beside it. Shows nothing for an unknown subject.
$countryCodeBySubject = getCountryCodesBySubjectId();
$subjectFlag = fn($subjectId): string => flag($countryCodeBySubject[(int) $subjectId] ?? '', 'size-4 inline-block align-[-0.2em] mr-1.5');

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/admin-nav.php'; // shared admin links, log out and messages
?>

<section class="mb-8">
    <h1 class="font-display text-3xl font-semibold mb-2">Facts Due for Review</h1>
    <p class="opacity-80 max-w-xl">
        Facts not checked within their own <code class="font-mono text-sm">review_frequency_days</code>
        window, most overdue first. Being listed here means it's time to check the
        figure against its source — not necessarily that it's wrong.
    </p>
</section>

<?php // Changes the pipeline found but didn't publish, because they failed a safety check. ?>
<?php if (!empty($heldChanges)): ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Held for review</h2>
    <p class="opacity-80 max-w-xl mb-4">
        New figures the automated checks didn't publish, usually because the change was unusually
        large. Check the source, then approve to publish or reject to keep the current figure.
    </p>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Fact</th>
                    <th>Current</th>
                    <th>Proposed</th>
                    <th>Why held</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($heldChanges as $change): ?>
                <tr class="align-top">
                    <td>
                        <?= $subjectFlag($change['primary_subject_id']) ?><a href="<?= e(subjectUrlById((int) $change['primary_subject_id'])) ?>" target="_blank" class="link link-hover">
                            <?= e($change['label']) ?>
                        </a>
                        <?php if ($change['source_url']): ?>
                        <a href="<?= e($change['source_url']) ?>" target="_blank" rel="noopener"
                            class="block text-xs link"><?= e($change['source_name'] ?? 'Source') ?> &#8599;</a>
                        <?php endif; ?>
                    </td>
                    <td class="tabular-nums"><?= e(formatFactValue($change)) ?></td>
                    <td class="tabular-nums font-semibold">
                        <?= e(formatFactValue(['value' => $change['proposed_value'], 'value_numeric' => $change['proposed_value_numeric'],
                            'value_type' => $change['value_type'], 'unit' => $change['unit'], 'value_display' => null])) ?>
                    </td>
                    <td class="text-xs opacity-80">
                        <?= e($change['status_reason'] ?? '') ?>
                        <span class="block opacity-70 mt-1"><?= e($change['evidence_snippet'] ?? '') ?></span>
                    </td>
                    <td>
                        <form method="post" class="flex gap-1">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="change_id" value="<?= (int) $change['id'] ?>">
                            <button type="submit" name="action" value="approve_change" class="btn btn-xs btn-primary"><?= icon('check', 'size-3.5') ?>Approve</button>
                            <button type="submit" name="action" value="reject_change" class="btn btn-xs btn-outline"><?= icon('x', 'size-3.5') ?>Reject</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php // Figures the source check couldn't find on their source page (scripts/check-sources.php, run daily). ?>
<?php if (!empty($needsAttention)): ?>
<section class="mb-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Needs a look</h2>
    <p class="opacity-80 max-w-xl mb-4">
        The source check couldn't find these figures on their source pages, usually because the page
        now shows a new value. Open the source, then confirm the figure or enter the new one.
    </p>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Fact</th>
                    <th>Current value</th>
                    <th>Problem</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($needsAttention as $fact): ?>
                <tr class="align-top">
                    <td>
                        <?= $subjectFlag($fact['primary_subject_id']) ?><a href="<?= e(subjectUrlById((int) $fact['primary_subject_id'])) ?>" target="_blank" class="link link-hover">
                            <?= e($fact['label']) ?>
                        </a>
                        <span class="block font-mono text-xs opacity-70"><?= e($fact['fact_key']) ?></span>
                        <?php if ($fact['source_url']): ?>
                        <a href="<?= e($fact['source_url']) ?>" target="_blank" rel="noopener"
                            class="block text-xs link"><?= e($fact['source_name'] ?? 'Source') ?> &#8599;</a>
                        <?php endif; ?>
                    </td>
                    <td class="tabular-nums font-semibold"><?= e(formatFactValue($fact)) ?></td>
                    <td class="text-xs">
                        <?php if ($fact['check_result'] === 'source_error' && $fact['check_note'] === 'blocked'): ?>
                        The source site has blocked or not answered our automatic check for <?= (int) ($fact['blocked_days'] ?? 0) ?> days. Read it by hand
                        <?php elseif ($fact['check_result'] === 'source_error'): ?>
                        Source page could not be opened
                        <?php elseif ($fact['check_note'] === 'tax_year_ended'): ?>
                        <?php // Year-specific figures need the new year's value, and often a new source page. ?>
                        Tax year <?= e((string) $fact['tax_year']) ?> has ended. Enter the new year's figure
                        <?php else: ?>
                        Not found on the source page
                        <?php endif; ?>
                        <span class="block opacity-70"><?= date('j M Y', strtotime($fact['checked_at'])) ?></span>
                        <?php // Note set on the figure (migration 053): why it stays flagged and when to look again. ?>
                        <?php if (!empty($fact['review_note']) || !empty($fact['review_note_date'])): ?>
                        <?php $noteDue = !empty($fact['review_note_date']) && $fact['review_note_date'] <= date('Y-m-d'); ?>
                        <div class="mt-2 rounded-box border p-2 <?= $noteDue ? 'border-warning bg-warning/10' : 'border-base-content/20 bg-base-200' ?>">
                            <?php if (!empty($fact['review_note'])): ?>
                            <p><?= e($fact['review_note']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($fact['review_note_date'])): ?>
                            <p class="font-semibold <?= empty($fact['review_note']) ? '' : 'mt-1' ?>">
                                <?= $noteDue ? 'Check due since' : 'Check again from' ?>
                                <?= e(date('j M Y', strtotime($fact['review_note_date']))) ?>
                            </p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" class="mb-2">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="fact_id" value="<?= (int) $fact['id'] ?>">
                            <input type="hidden" name="action" value="verify">
                            <button type="submit" class="btn btn-xs btn-outline"><?= icon('circle-check', 'size-3.5') ?>Still correct</button>
                        </form>
                        <form method="post" class="flex flex-wrap gap-1 items-center">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="fact_id" value="<?= (int) $fact['id'] ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="text" name="new_value" placeholder="New value" required
                                class="input input-xs w-24">
                            <input type="date" name="effective_from" title="Effective from (optional)"
                                class="input input-xs">
                            <button type="submit" class="btn btn-xs btn-primary"><?= icon('refresh-cw', 'size-3.5') ?>Update</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php // Figures whose source has blocked our automatic check, or is down, for less than ADMIN_BLOCKED_DAYS (getFactsBlocked()). ?>
<?php $blockedFacts = getFactsBlocked(); ?>
<?php if (!empty($blockedFacts)): ?>
<section class="mb-12">
    <details class="collapse collapse-arrow border border-base-300 bg-base-100">
        <summary class="collapse-title font-display text-xl font-semibold">
            Couldn't be checked (<?= count($blockedFacts) ?>)
        </summary>
        <div class="collapse-content">
            <p class="opacity-80 max-w-xl mb-4">
                The source site is blocking our automatic check (its firewall) or is down (for example for maintenance), so these figures could not be
                compared with their pages. They are not counted under Needs a look or emailed until the
                block has lasted <?= (int) ADMIN_BLOCKED_DAYS ?> days. A block or outage usually lifts by itself; the figure can be read by hand
                from a browser in the meantime.
            </p>
            <div class="overflow-x-auto rounded-box border border-base-300">
                <table class="table table-sm">
                    <thead>
                        <tr class="text-left font-mono text-xs uppercase tracking-wide">
                            <th>Fact</th>
                            <th>Current value</th>
                            <th>Blocked for</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($blockedFacts as $fact): ?>
                        <tr class="align-top">
                            <td>
                                <?= $subjectFlag($fact['primary_subject_id']) ?><a href="<?= e(subjectUrlById((int) $fact['primary_subject_id'])) ?>" target="_blank" class="link link-hover">
                                    <?= e($fact['label']) ?>
                                </a>
                                <span class="block font-mono text-xs opacity-70"><?= e($fact['fact_key']) ?></span>
                                <?php if ($fact['source_url']): ?>
                                <a href="<?= e($fact['source_url']) ?>" target="_blank" rel="noopener"
                                    class="block text-xs link"><?= e($fact['source_name'] ?? 'Source') ?> &#8599;</a>
                                <?php endif; ?>
                            </td>
                            <td class="tabular-nums font-semibold"><?= e(formatFactValue($fact)) ?></td>
                            <td class="whitespace-nowrap"><?= (int) $fact['blocked_days'] ?> days</td>
                            <td>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="fact_id" value="<?= (int) $fact['id'] ?>">
                                    <input type="hidden" name="action" value="verify">
                                    <button type="submit" class="btn btn-xs btn-outline"><?= icon('circle-check', 'size-3.5') ?>Still correct</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </details>
</section>
<?php endif; ?>

<?php // Flagged figures that are only waiting for new data: not counted as needing a look (factWaitingUntil()). ?>
<?php $waitingFacts = getFactsWaiting(); ?>
<?php if (!empty($waitingFacts)): ?>
<section class="mb-12">
    <details class="collapse collapse-arrow border border-base-300 bg-base-100">
        <summary class="collapse-title font-display text-xl font-semibold">
            Waiting for new figures (<?= count($waitingFacts) ?>)
        </summary>
        <div class="collapse-content">
            <p class="opacity-80 max-w-xl mb-4">
                These figures are flagged only because their source has no new data yet. They are not counted
                under Needs a look, in the dashboard count or in the alert email. Each comes back on the day shown.
            </p>
            <div class="overflow-x-auto rounded-box border border-base-300">
                <table class="table table-sm">
                    <thead>
                        <tr class="text-left font-mono text-xs uppercase tracking-wide">
                            <th>Fact</th>
                            <th>Current value</th>
                            <th>Why it waits</th>
                            <th>Look again from</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($waitingFacts as $fact): ?>
                        <tr class="align-top">
                            <td>
                                <?= $subjectFlag($fact['primary_subject_id']) ?><a href="<?= e(subjectUrlById((int) $fact['primary_subject_id'])) ?>" target="_blank" class="link link-hover">
                                    <?= e($fact['label']) ?>
                                </a>
                                <span class="block font-mono text-xs opacity-70"><?= e($fact['fact_key']) ?></span>
                                <?php if ($fact['source_url']): ?>
                                <a href="<?= e($fact['source_url']) ?>" target="_blank" rel="noopener"
                                    class="block text-xs link"><?= e($fact['source_name'] ?? 'Source') ?> &#8599;</a>
                                <?php endif; ?>
                            </td>
                            <td class="tabular-nums font-semibold"><?= e(formatFactValue($fact)) ?></td>
                            <td class="text-xs max-w-sm"><?= e($fact['waiting_text']) ?></td>
                            <td class="whitespace-nowrap"><?= e(date('j M Y', strtotime($fact['waiting_until']))) ?></td>
                            <td>
                                <?php // The new figure can be entered early if the source publishes it sooner. ?>
                                <form method="post" class="flex flex-wrap gap-1 items-center">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="fact_id" value="<?= (int) $fact['id'] ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="text" name="new_value" placeholder="New value" required class="input input-xs w-24">
                                    <input type="date" name="effective_from" title="Effective from (optional)" class="input input-xs">
                                    <button type="submit" class="btn btn-xs btn-primary"><?= icon('refresh-cw', 'size-3.5') ?>Update</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </details>
</section>
<?php endif; ?>

<?php if (empty($dueFacts)): ?>
<p class="card card-border border-base-content/20 bg-base-100 p-6 opacity-70 font-display text-lg">
    Nothing due right now — every fact is within its review window.
</p>
<?php else: ?>
<div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
    <table class="table table-sm">
        <thead>
            <tr class="text-left font-mono text-xs uppercase tracking-wide">
                <th>Figure</th>
                <th>Current value</th>
                <th>Last checked</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($dueFacts as $fact): ?>
            <tr class="align-top">
                <td class="min-w-56">
                    <?php // The figure, then the page it belongs to and where to check it. ?>
                    <span class="font-semibold"><?= e($fact['label']) ?></span>
                    <span class="block font-mono text-xs opacity-70 break-all"><?= e($fact['fact_key']) ?></span>
                    <span class="block mt-1">
                        <?= $subjectFlag($fact['primary_subject_id']) ?><a href="<?= e(subjectUrlById((int) $fact['primary_subject_id'])) ?>" class="link link-hover" target="_blank"><?= e($fact['subject_name']) ?></a>
                    </span>
                    <span class="block text-xs mt-1">
                        <?php if ($fact['source_url']): ?>
                        <a href="<?= e($fact['source_url']) ?>" target="_blank" rel="noopener" class="link"><?= e($fact['source_name'] ?? 'Check source') ?> &#8599;</a>
                        <?php // Non-allowlisted sources will always need a human check once the pipeline runs. ?>
                        <?php if (!$fact['source_allowlisted']): ?>
                        <span class="font-mono opacity-70">not allowlisted</span>
                        <?php endif; ?>
                        <?php else: ?>
                        <span class="opacity-70">No source</span>
                        <?php endif; ?>
                    </span>
                </td>
                <td class="tabular-nums font-semibold">
                    <?= e(formatFactValue($fact)) ?>
                </td>
                <td class="whitespace-nowrap">
                    <span class="block opacity-70 mb-1"><?= date('j M Y', strtotime($fact['last_verified_at'] ?? $fact['last_updated'])) ?></span>
                    <span class="font-mono badge badge-sm badge-error whitespace-nowrap">
                        <?= icon('clock', 'size-3') ?><?= (int) $fact['days_overdue'] ?> days overdue
                    </span>
                </td>
                <td>
                    <?php // Figure is unchanged: one click resets its review window. ?>
                    <form method="post" class="mb-2">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="fact_id" value="<?= (int) $fact['id'] ?>">
                        <input type="hidden" name="action" value="verify">
                        <button type="submit" class="btn btn-xs btn-outline"><?= icon('circle-check', 'size-3.5') ?>Still correct</button>
                    </form>
                    <?php // Figure has changed: record the new value (and when it took effect, if known). ?>
                    <form method="post" class="flex flex-wrap gap-1 items-center">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="fact_id" value="<?= (int) $fact['id'] ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="text" name="new_value" placeholder="New value" required
                            class="input input-xs w-24">
                        <input type="date" name="effective_from" title="Effective from (optional)"
                            class="input input-xs w-32">
                        <button type="submit" class="btn btn-xs btn-primary"><?= icon('refresh-cw', 'size-3.5') ?>Update</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<p class="text-xs opacity-70 mt-6 font-mono">
    Use these buttons rather than editing values in phpMyAdmin. Changes made here are
    recorded in fact_history. The unit is optional when entering a new value, so 4.5 and 4.5% both work.
</p>
<?php endif; ?>

<?php // Pages sharing most of their facts compete for the same searches, so flag them. ?>
<section class="mt-12">
    <h2 class="font-display text-2xl font-semibold mb-2">Overlapping subjects</h2>
    <p class="opacity-80 max-w-xl mb-4">
        Pairs of published subjects sharing at least half their facts. Give each a distinct
        focus, or merge them, so they don't compete for the same searches.
    </p>
    <?php if (empty($overlaps)): ?>
    <p class="card card-border border-base-content/20 bg-base-100 p-6 opacity-70">No overlapping subjects.</p>
    <?php else: ?>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table table-sm">
            <thead>
                <tr class="text-left font-mono text-xs uppercase tracking-wide">
                    <th>Subject</th>
                    <th>Overlaps with</th>
                    <th>Shared facts</th>
                    <th>Overlap</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($overlaps as $pair): ?>
                <tr class="border-b border-base-300">
                    <td>
                        <?= $subjectFlag($pair['subject_a_id']) ?><a href="<?= e(subjectUrlById((int) $pair['subject_a_id'])) ?>" target="_blank" class="link link-hover">
                            <?= e($pair['subject_a_name']) ?>
                        </a>
                    </td>
                    <td>
                        <?= $subjectFlag($pair['subject_b_id']) ?><a href="<?= e(subjectUrlById((int) $pair['subject_b_id'])) ?>" target="_blank" class="link link-hover">
                            <?= e($pair['subject_b_name']) ?>
                        </a>
                    </td>
                    <td><?= (int) $pair['shared_facts'] ?></td>
                    <td class="font-mono"><?= round($pair['overlap'] * 100) ?>%</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>