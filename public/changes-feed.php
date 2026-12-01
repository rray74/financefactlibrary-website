<?php
/**
 * Atom feed of a country's recent changes, at /uk/changes/feed.xml (routed by public/.htaccess). The same list as
 * the Recent changes page (changes.php), newest first, at most 50 entries, so a feed reader can follow the site's
 * figures. Each entry links to the page the figure belongs to; its id is the entry's address on the Recent changes
 * page, so it stays the same however often the feed is fetched.
 */
require_once __DIR__ . '/../includes/functions.php';
// SITE_NAME is used before header.php loads it, so load it here (require_once is safe to repeat).
require_once __DIR__ . '/../includes/site-info.php';

$country = resolveCountryFromRequest();
if (!$country) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit("Not found.\n");
}

$adjective = countryAdjective($country);
$changes = array_slice(getRecentChangesForCountry((int) $country['id']), 0, 50);
$pagePath = changesUrl($country['url_prefix']);
$feedPath = changesFeedUrl($country['url_prefix']);

/** Escape text for XML. */
$x = fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
/** A date as an Atom timestamp (midnight UTC; the history records days, not times). */
$stamp = fn(string $date): string => date('Y-m-d', strtotime($date)) . 'T00:00:00Z';

// The feed's own "updated" is the newest entry's, or the start of time for an empty feed (which Atom still requires).
$updated = $changes ? $stamp(max(array_column($changes, 'recorded_on'))) : '1970-01-01T00:00:00Z';

header('Content-Type: application/atom+xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<feed xmlns="http://www.w3.org/2005/Atom" xml:lang="<?= $x($country['locale'] ?? 'en') ?>">
  <title><?= $x(SITE_NAME . ': ' . $adjective . ' figure changes') ?></title>
  <subtitle><?= $x('Recorded changes to ' . $adjective . ' figures, with the date each took effect.') ?></subtitle>
  <link rel="self" type="application/atom+xml" href="<?= $x(absoluteUrl($feedPath)) ?>"/>
  <link rel="alternate" type="text/html" href="<?= $x(absoluteUrl($pagePath)) ?>"/>
  <id><?= $x(absoluteUrl($pagePath)) ?></id>
  <updated><?= $x($updated) ?></updated>
  <author><name><?= $x(SITE_NAME) ?></name></author>
<?php foreach ($changes as $change):
    $title = $change['label'] . ' ' . changeVerb($change) . ' from ' . formatHistoryValue($change, 'old')
        . ' to ' . formatHistoryValue($change, 'new');
    $summary = $change['subject_name'] . ': ' . $title . ', from ' . date('j F Y', strtotime($change['changed_on'])) . '.';
    $link = absoluteUrl(subjectUrl($change['country_prefix'], $change['category_slug'], $change['subcategory_slug'], $change['subject_slug']));
?>
  <entry>
    <title><?= $x($title) ?></title>
    <link rel="alternate" type="text/html" href="<?= $x($link) ?>"/>
    <id><?= $x(absoluteUrl($pagePath) . '#change-' . (int) $change['history_id']) ?></id>
    <updated><?= $x($stamp($change['recorded_on'])) ?></updated>
    <summary><?= $x($summary) ?></summary>
  </entry>
<?php endforeach; ?>
</feed>
