<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$st = $pdo->prepare(PRODUCT_SELECT . ' JOIN wishlist w ON w.product_id = p.id WHERE w.user_id = ? ORDER BY w.id DESC');
$st->execute([$_SESSION['user_id']]);
$products = $st->fetchAll();
$wish = wishlist_ids($pdo);
$pageTitle = 'Wishlist';
include __DIR__ . '/includes/header.php';
?>
<h1>♡ My wishlist</h1>
<?php if (!$products): ?>
  <div class="empty"><div class="big-emoji">💜</div><h3>Your wishlist is empty</h3><p class="muted">Tap the heart on any product to save it for later.</p><a class="btn" href="index.php">Browse products</a></div>
<?php else: ?>
  <div class="grid" data-remove-on-unwish><?php foreach ($products as $p) include __DIR__ . '/includes/product_card.php'; ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
