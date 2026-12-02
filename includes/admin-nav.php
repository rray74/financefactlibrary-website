<?php
/*
 * Navigation bar and one-off message for admin pages. Include it straight
 * after header.php on any admin page.
 *
 * Variables a page can set before including this file:
 *   $adminSection   'dashboard', 'subjects', 'review', 'lessons', 'checks', 'drip' or 'costs', to highlight that link
 *
 * Shows the message saved with setAdminFlash() (if any) under the bar,
 * so pages don't each need their own flash markup.
 */
$adminSection = $adminSection ?? '';
$adminFlash = takeAdminFlash();

// Links in the order they appear.
$adminLinks = [
    'dashboard' => ['/admin/', 'Dashboard', 'layout-dashboard'],
    'subjects'  => ['/admin/subjects.php', 'Subjects', 'files'],
    'review'    => ['/admin/review.php', 'Review', 'clipboard-check'],
    // Rules for the AI learned from your edits (includes/lessons.php).
    'lessons'   => ['/admin/lessons.php', 'Lessons', 'lightbulb'],
    // The nightly AI check queue and the nightly number (includes/check-queue.php).
    'checks'    => ['/admin/checks.php', 'Checks', 'clock'],
    // The global drip: timeline, pages a day, pins (includes/drip-plan.php).
    'drip'      => ['/admin/drip.php', 'Drip', 'calendar-days'],
    // AI spend per day and key, from our own log, plus the balance (includes/ai-usage-log.php).
    'costs'     => ['/admin/costs.php', 'Costs', 'coins'],
];
?>
<?php
// Restyle Step 6: daisyUI tabs for the admin sections (Log out is above them, see below). The old <style> block that
// forced light text on alerts and buttons is gone: the daisyUI theme sets those colours, in light and dark.
?>
<?php
// Log out sits on its own line above the tabs, right-aligned (2 Dec 2026 change, at Richard's suggestion). Inside the tab row it
// wrapped onto a line of its own on tablets and phones; here it is in the same place at every width. min-h-11 = a 44px touch target.
?>
<div class="flex justify-end mt-2 -mb-2">
    <a href="/admin/logout.php" class="link link-hover inline-flex items-center gap-2 min-h-11 text-sm sm:text-base"><?= icon('log-out', 'size-4') ?>Log out</a>
</div>
<nav class="tabs tabs-border mb-8 items-center" aria-label="Admin">
    <?php // No visible "Admin" label: with seven section tabs plus Log out the row fills the page width, and the label pushed Log out onto its own line. The nav's aria-label still says "Admin". ?>
    <?php foreach ($adminLinks as $key => [$href, $text, $iconName]): ?>
    <a href="<?= e($href) ?>" class="tab gap-1.5 px-2 sm:gap-2 sm:px-3 text-sm sm:text-base text-base-content <?= $adminSection === $key ? 'tab-active font-semibold' : '' ?>"
        <?= $adminSection === $key ? 'aria-current="page"' : '' ?>><?= icon($iconName, 'size-4') ?><?= e($text) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($adminFlash): ?>
<?php // DaisyUI alert colour matches the outcome of the last action. ?>
<div class="alert <?= $adminFlash['type'] === 'error' ? 'alert-error' : ($adminFlash['type'] === 'info' ? 'alert-info' : 'alert-success') ?> mb-6">
    <?= icon($adminFlash['type'] === 'error' ? 'circle-x' : ($adminFlash['type'] === 'info' ? 'info' : 'circle-check'), 'size-5') ?>
    <span><?= e($adminFlash['text']) ?></span>
</div>
<?php endif; ?>
