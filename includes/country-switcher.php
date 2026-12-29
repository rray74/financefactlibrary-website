<?php
/**
 * countrySwitcher() builds the header's country switcher: the current country's flag and a chevron, opening a daisyUI
 * dropdown (no JavaScript, like the mobile menu) that lists every live country with its flag.
 *
 * The list comes from getActiveCountries(), so a country appears here the moment it is marked is_active; nothing is
 * typed into this file. A last row, "All countries", goes to the main home page. Choosing a country goes to that country's home page (the same subject in another country
 * needs a mapping that does not exist yet; see docs/TODO.md).
 *
 * The caller passes the page's country and shows the switcher only on pages that have one (header.php): the landing
 * page already has country cards, and About, Privacy and error pages belong to no country.
 *
 * Width: a flag and chevron only on a phone, because the bar is already full at 320px; the short code ("UK", from
 * the URL prefix, which is how people say it) shows from sm up.
 */
function countrySwitcher(array $current): string
{
    $countries = getActiveCountries();
    // One live country: nothing to switch to, so draw nothing.
    if (count($countries) < 2) {
        return '';
    }

    $currentName = (string) $current['name'];
    $html  = '<div class="dropdown dropdown-end print:hidden">';
    // A div with role="button" and tabindex opens the dropdown on focus, the same pattern as the mobile menu.
    $html .= '<div tabindex="0" role="button" class="btn btn-ghost gap-0.5 px-1.5 sm:gap-1 sm:px-3" aria-label="Country: '
        . e($currentName) . '. Change country">';
    $html .= flag($current['code'], 'size-6');
    $html .= '<span class="hidden sm:inline font-mono text-sm uppercase">' . e($current['url_prefix']) . '</span>';
    $html .= icon('chevron-down', 'size-3.5 sm:size-4');
    $html .= '</div>';
    $html .= '<ul tabindex="0" class="menu dropdown-content bg-base-100 rounded-box z-10 mt-2 w-56 p-2 shadow-lg border border-base-300">';
    foreach ($countries as $c) {
        $isCurrent = (int) $c['id'] === (int) $current['id'];
        // data-country-choice: a click is remembered in the browser, so "/" can offer that country next time (src/main.js).
        $html .= '<li><a href="' . e(countryUrl($c['url_prefix'])) . '" data-country-choice="' . e($c['url_prefix']) . '"' . ($isCurrent ? ' aria-current="true" class="menu-active"' : '') . '>'
            . flag($c['code'], 'size-5') . '<span class="flex-1">' . e($c['name']) . '</span>'
            . ($isCurrent ? icon('check', 'size-4') : '') . '</a></li>';
    }
    // Back to the main home page (every country), below a divider. The empty <li> is daisyUI's menu divider.
    $html .= '<li></li><li><a href="/">All countries</a></li>';
    $html .= '</ul></div>';
    return $html;
}
