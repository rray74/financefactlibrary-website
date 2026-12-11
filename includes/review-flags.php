<?php
/**
 * Review flags (page-writing procedure, step 5): which written pages need
 * another look, and why.
 *
 * Only pages with an explanation are flagged; pages without one are listed on
 * the dashboard as pages without an explanation instead. Worked out live from the database each time,
 * so a flag disappears as soon as its cause is dealt with. The reasons:
 *
 *   figure_changed  a figure on the page changed after the text was last
 *                   reviewed (subjects.text_reviewed_at, migration 014).
 *                   Placeholders update themselves, but the sentences
 *                   around them may not still be right. Rates (checked
 *                   every 42 days or less) are left out: they change all
 *                   the time and the house style keeps them out of the text.
 *                   Only for a page that has been reviewed: a never-reviewed page has
 *                   no "last review" to compare with.
 *   ai_findings     the latest AI check of the saved text found problems: a
 *                   figure or sentence that contradicts the source or looks
 *                   wrong (only when that check was of the text as saved, and
 *                   its findings have not been recorded as handled: from 11 Dec
 *                   2026 a handled check clears both this flag and ai_notes)
 *   ai_notes        the same check has only notes: a condition left out or a
 *                   heading that doesn't quite match its section
 *                   (TEXT_CHECK_NOTE_KINDS). The text is not wrong, so this
 *                   ranks below the reasons above it. A page with both kinds
 *                   of finding shows ai_findings only. A review (a save in
 *                   the editor) after the check clears it, since a note can't
 *                   be dismissed; a newer check with notes flags it again.
 *   placeholder     a placeholder in the saved text no longer works, e.g.
 *                   its fact was retired, so readers see nothing there
 *   search_listing  shown in search often, near the top, but hardly ever
 *                   clicked: the meta title and description need work
 *   yearly          a year since the text was last reviewed, or a published page
 *                   never reviewed. A hidden draft never reviewed is not flagged:
 *                   it is read before it goes live.
 *
 * Saving the page details in the editor marks the text as reviewed, which
 * clears figure_changed, yearly and ai_notes (when the check is older than
 * the save), and holds off search_listing for SEARCH_FLAG_QUIET_DAYS so a new
 * title has time to show results. The other two clear when the problem is
 * fixed and checked again.
 */

require_once __DIR__ . '/admin-queries.php'; // getSubjectTextCheck(), search data
require_once __DIR__ . '/text-checks.php';   // textCheckHash(), RATE_REVIEW_DAYS

/** search_listing: at least this many impressions in the 28-day period... */
const SEARCH_FLAG_MIN_IMPRESSIONS = 100;
/** ...fewer clicks than this share of them... */
const SEARCH_FLAG_MAX_CTR = 0.01;
/** ...and an average position this good or better. Lower in the results,
 *  few clicks is a ranking problem, not a title problem. */
const SEARCH_FLAG_MAX_POSITION = 20;
/** Days after a save before search_listing can flag the page again. */
const SEARCH_FLAG_QUIET_DAYS = 28;

/** Days after the last review before the yearly review is due. */
const YEARLY_REVIEW_DAYS = 365;

/** Labels for each reason, in order of importance. */
const REVIEW_FLAG_LABELS = [
    'ai_findings'    => 'AI check found problems',
    'placeholder'    => 'Placeholder not working',
    'figure_changed' => 'Figure changed',
    'ai_notes'       => 'AI check has notes',
    'search_listing' => 'Search listing not clicked',
    'yearly'         => 'Yearly review due',
];

/**
 * Every written page that needs a look, most important first: pages with
 * more serious reasons first, then the most-searched. Each item:
 *   id, name, status, impressions, text_reviewed_at
 *   reasons  list of ['kind' => key of REVIEW_FLAG_LABELS, 'detail' => sentence]
 */
function getReviewFlags(): array
{
    $pdo = getDbConnection();
    $pages = $pdo->query(
        "SELECT s.id, s.name, s.status, s.intro, s.explanation, s.meta_title, s.meta_description,
                s.text_reviewed_at
         FROM subjects s
         WHERE s.status IN ('published', 'draft') AND COALESCE(s.explanation, '') <> ''"
    )->fetchAll();

    $flagged = [];
    foreach ($pages as $page) {
        $reasons = reviewFlagReasons($pdo, $page);
        if ($reasons) {
            $flagged[] = $page + ['reasons' => $reasons,
                'impressions' => (int) (getSearchStatsForPath(subjectUrlById((int) $page['id']))['impressions'] ?? 0)];
        }
    }

    // Most important reason first, then the most-searched page.
    $rank = array_flip(array_keys(REVIEW_FLAG_LABELS));
    usort($flagged, fn($a, $b) =>
        [$rank[$a['reasons'][0]['kind']], $b['impressions'], $a['name']]
        <=> [$rank[$b['reasons'][0]['kind']], $a['impressions'], $b['name']]);
    return $flagged;
}

/** The reasons one page is flagged, most important first (empty if none). */
function getReviewFlagsForSubject(int $subjectId): array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT id, name, status, intro, explanation, meta_title, meta_description, text_reviewed_at
         FROM subjects WHERE id = :id'
    );
    $stmt->execute(['id' => $subjectId]);
    $page = $stmt->fetch();
    return ($page && trim((string) $page['explanation']) !== '') ? reviewFlagReasons($pdo, $page) : [];
}

/** Work out the reasons for one page row (see the top of this file). */
function reviewFlagReasons(PDO $pdo, array $page): array
{
    $subjectId = (int) $page['id'];
    $reviewedAt = $page['text_reviewed_at'] ? strtotime($page['text_reviewed_at']) : null;
    $fields = [
        'intro'            => $page['intro'],
        'explanation'      => $page['explanation'],
        'meta_title'       => $page['meta_title'],
        'meta_description' => $page['meta_description'],
    ];
    $reasons = [];

    // --- ai_findings: only a check of exactly the saved text counts. ---
    // Only findings about whether the text is right count. Style findings
    // (said twice, section not needed...) are shown in the editor, but a
    // finding can't be dismissed, so one you've decided to accept would flag
    // the page for good.
    $check = getSubjectTextCheck($subjectId);
    // A check whose findings Claude Code has already dealt with (scripts/mark-check-handled.php, from 1 Dec 2026) is not
    // flagged. Before 11 Dec 2026 this list ignored that record, so a page whose findings were read against the sources
    // and judged fine ("no change") stayed at the top of "Needs reviewing" for good. A fixed page needs no such
    // test: its text no longer matches the check, so it is not flagged either. The handled record counts only for
    // THIS check and THIS text (same rule as the nightly queue in includes/check-queue.php).
    $handledRow = null;
    if ($check) {
        $h = $pdo->prepare('SELECT handled_hash, check_checked_at FROM subject_check_handled WHERE subject_id = :id');
        $h->execute(['id' => $subjectId]);
        $handledRow = $h->fetch() ?: null;
    }
    $checkHandled = $check && $handledRow
        && $handledRow['check_checked_at'] === $check['checked_at']
        && $handledRow['handled_hash'] === textCheckHash($fields);
    if ($check && $check['findings'] && $check['text_hash'] === textCheckHash($fields) && !$checkHandled) {
        $accuracy = array_filter($check['findings'], fn($f) => !in_array($f['kind'], TEXT_CHECK_STYLE_KINDS, true));
        // Split what is left: real problems (contradicts the source, likely wrong...) and notes (something left
        // out, a heading that doesn't quite fit), which get the lighter flag.
        $notes = array_filter($accuracy, fn($f) => in_array($f['kind'], TEXT_CHECK_NOTE_KINDS, true));
        $problems = count($accuracy) - count($notes);
        $checkedOn = date('j M', strtotime($check['checked_at']));
        if ($problems > 0) {
            $reasons[] = ['kind' => 'ai_findings', 'detail' => "$problems problem" . ($problems === 1 ? '' : 's')
                . ' found on ' . $checkedOn . '.'];
        } elseif ($notes && (!$reviewedAt || strtotime($check['checked_at']) > $reviewedAt)) {
            // Notes can't be dismissed, so a review stands in for that: once the page has been reviewed (saved in
            // the editor, or stamped by mark-page-reviewed.php) after the check, its notes are taken as read. A
            // newer check that finds notes again flags the page again. Problems are not cleared this way.
            $reasons[] = ['kind' => 'ai_notes', 'detail' => count($notes) . ' note' . (count($notes) === 1 ? '' : 's')
                . ' on ' . $checkedOn . ': something left out or a heading that does not quite match. The text is not wrong.'];
        }
    }

    // --- placeholder: errors in the saved text. ---
    $placeholderErrors = checkPlaceholders($pdo, [
        'Intro' => $page['intro'], 'Explanation' => $page['explanation'],
        'Meta title' => $page['meta_title'], 'Meta description' => $page['meta_description'],
    ])['errors'];
    foreach ($placeholderErrors as $error) {
        $reasons[] = ['kind' => 'placeholder', 'detail' => $error];
    }

    // --- figure_changed: real changes since the last review, rates left out. ---
    $stmt = $pdo->prepare(
        "SELECT fh.old_value, fh.old_value_numeric, fh.new_value, fh.new_value_numeric, fh.changed_at,
                f.label, f.unit, f.value_type
         FROM fact_history fh
         JOIN facts f ON f.id = fh.fact_id AND f.status = 'published'
         JOIN subject_facts sf ON sf.fact_id = f.id AND sf.subject_id = :sid
         WHERE fh.old_value IS NOT NULL
           AND fh.changed_at > :reviewed
           AND f.review_frequency_days > :rate_days
           -- Same filter as the page's 'What's changed': rows where the value
           -- didn't actually change aren't changes.
           AND fh.old_value <> fh.new_value
           AND NOT (fh.old_value_numeric IS NOT NULL AND fh.new_value_numeric IS NOT NULL
                    AND fh.old_value_numeric = fh.new_value_numeric)
         ORDER BY fh.changed_at"
    );
    $stmt->execute([
        'sid'       => $subjectId,
        'reviewed'  => $reviewedAt ? date('Y-m-d H:i:s', $reviewedAt) : '1970-01-01',
        'rate_days' => RATE_REVIEW_DAYS,
    ]);
    // A page that has never been reviewed has no "last review" to compare with, and the history rows of a
    // new page are mostly the earlier figures recorded when it was imported (dated by when each took
    // effect), not changes made since anyone read the text. So only a reviewed page can be flagged here.
    foreach ($reviewedAt ? $stmt->fetchAll() : [] as $change) {
        $reasons[] = ['kind' => 'figure_changed', 'detail' => $change['label'] . ' changed from '
            . formatHistoryValue($change, 'old') . ' to ' . formatHistoryValue($change, 'new')
            . ' on ' . date('j M Y', strtotime($change['changed_at'])) . '. Check the sentences around it.'];
    }

    // --- search_listing: seen near the top but not clicked. ---
    $quiet = $reviewedAt && $reviewedAt > time() - SEARCH_FLAG_QUIET_DAYS * 86400;
    $search = getSearchStatsForPath(subjectUrlById($subjectId));
    if (!$quiet && $search
        && (int) $search['impressions'] >= SEARCH_FLAG_MIN_IMPRESSIONS
        && (float) $search['ctr'] < SEARCH_FLAG_MAX_CTR
        && (float) $search['position'] <= SEARCH_FLAG_MAX_POSITION) {
        $reasons[] = ['kind' => 'search_listing', 'detail' => number_format((int) $search['impressions'])
            . ' impressions but ' . (int) $search['clicks'] . ((int) $search['clicks'] === 1 ? ' click' : ' clicks')
            . ', at average position '
            . number_format((float) $search['position'], 1)
            . '. Rework the meta title and description around the top searches.'];
    }

    // --- yearly: a year since the last review. ---
    // A hidden draft that has never been reviewed is not flagged: it is not public yet, and it is read
    // before it goes live. Once it is published without a review it is flagged here as "never reviewed".
    $neverReviewedDraft = !$reviewedAt && ($page['status'] ?? '') === 'draft';
    if (!$neverReviewedDraft && (!$reviewedAt || $reviewedAt < time() - YEARLY_REVIEW_DAYS * 86400)) {
        $reasons[] = ['kind' => 'yearly', 'detail' => $reviewedAt
            ? 'Last reviewed ' . date('j M Y', $reviewedAt) . '.'
            : 'Not reviewed since the review date was introduced.'];
    }

    // Most important first, as REVIEW_FLAG_LABELS orders them.
    $rank = array_flip(array_keys(REVIEW_FLAG_LABELS));
    usort($reasons, fn($a, $b) => $rank[$a['kind']] <=> $rank[$b['kind']]);
    return $reasons;
}
