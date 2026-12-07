<?php
/**
 * Preview an article (guide) exactly as the public site would show it, for review.
 *
 * WHY IT EXISTS. An article has no public page until the articles drip releases it, and the drip only releases a reviewed one,
 * so a reviewer would have no way to read it first. This renders the public template (public/guide.php) in preview mode for any
 * article, whatever its status or release. Same idea as public/admin/preview.php for fact pages.
 *
 * SAFETY. requireAdmin() comes first, so only a logged-in admin can see it, and the page is sent noindex. The public route never
 * defines FFL_PREVIEW, so visitors still get a 404 for a draft or a waiting article.
 *
 * Usage: /admin/preview-guide.php?id=<article id>   (or ?country=uk&slug=<slug>)
 */
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin-auth.php';

// Must be first: sends anyone not logged in to /admin/login.php.
requireAdmin();

$pdo = getDbConnection();
if (!empty($_GET['id'])) {
    $stmt = $pdo->prepare(
        'SELECT a.slug, j.url_prefix FROM article_templates a JOIN jurisdictions j ON j.id = a.jurisdiction_id WHERE a.id = :id'
    );
    $stmt->execute(['id' => (int) $_GET['id']]);
    $found = $stmt->fetch();
    if (!$found) {
        showErrorPage(404, 'Article not found.');
    }
    $_GET['country'] = $found['url_prefix'];
    $_GET['slug'] = $found['slug'];
}
define('FFL_PREVIEW', true);
require __DIR__ . '/../guide.php';
