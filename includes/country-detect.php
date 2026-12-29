<?php
/**
 * countryDetectScript() is the one copy of "which country is this visitor's?", used by the suggestion on "/" and by the
 * order of the sections on How we check. It runs in the browser only: nothing is sent to the server, and no page is
 * redirected. The privacy page describes it, so keep the two in step.
 *
 * It defines window.fflDetectCountry(), which returns {prefix: 'au', reason: 'chosen'} for the country picked last time
 * (saved by src/main.js), else {prefix, reason: 'guess'} from the device's time zone, else null.
 *
 * Print it before the inline script that calls it.
 */
function countryDetectScript(): string
{
    // URL prefix => time zone pattern, from 'time_zones' in COUNTRY_WORDING (includes/functions.php).
    $zones = json_encode((object) countryDetails('time_zones'), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES);
    return <<<HTML
<script>
window.fflDetectCountry = function () {
    var zones = $zones;
    var saved = null;
    try { saved = localStorage.getItem('ffl-country'); } catch (e) {}
    // Only a country that is still live (and so in the list) counts.
    if (saved && zones.hasOwnProperty(saved)) { return { prefix: saved, reason: 'chosen' }; }
    var zone = '';
    try { zone = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
    for (var prefix in zones) {
        if (new RegExp(zones[prefix]).test(zone)) { return { prefix: prefix, reason: 'guess' }; }
    }
    return null;
};
</script>
HTML;
}
