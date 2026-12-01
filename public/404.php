<?php
/**
 * The site's own "Not found" page for any address that no rule or page claims, such as /xyz or /old-page.php.
 * public/.htaccess names it in an ErrorDocument line. Without that, the web server shows its own bare error page,
 * with no navigation and a way back that is easy to miss. Pages that do map to a script (such as /uk/zzz/) answer
 * 404 themselves through showErrorPage(); this is the same page for everything else. showErrorPage() sends the 404
 * status and marks the page noindex.
 */
require_once __DIR__ . '/../includes/functions.php';

showErrorPage(404, 'We could not find that page. It may have moved, or the address may be mistyped.');
