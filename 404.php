<?php
require_once __DIR__ . '/includes/functions.php';
http_response_code(404);
$pageTitle = 'Page not found';
include __DIR__ . '/includes/header.php';
?>
<div class="empty"><div class="big-emoji">🧭</div><h2>Page not found</h2><p class="muted">The page you are looking for doesn't exist or was moved.</p><a class="btn" href="<?= BASE_URL ?>/index.php">Back to the shop</a></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
