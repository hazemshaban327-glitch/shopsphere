<?php
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);

// ---- review actions (create/update/delete own review) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login(); csrf_check();
    $pid = (int)($_POST['product_id'] ?? 0); $uid = $_SESSION['user_id'];
    if (($_POST['action'] ?? '') === 'review') {
        $rating = (int)($_POST['rating'] ?? 0); $comment = trim($_POST['comment'] ?? '');
        if ($rating < 1 || $rating > 5) flash('error', 'Please choose a rating from 1 to 5.');
        elseif (mb_strlen($comment) > 500) flash('error', 'Comment is too long (max 500 characters).');
        else {
            $pdo->prepare('INSERT INTO reviews (product_id,user_id,rating,comment) VALUES (?,?,?,?)
                           ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)')
                ->execute([$pid, $uid, $rating, $comment ?: null]);
            flash('success', 'Thanks! Your review has been saved.');
        }
    } elseif (($_POST['action'] ?? '') === 'delete_review') {
        $pdo->prepare('DELETE FROM reviews WHERE product_id = ? AND user_id = ?')->execute([$pid, $uid]);
        flash('success', 'Your review was deleted.');
    }
    redirect('/product.php?id=' . $pid . '#reviews');
}

$st = $pdo->prepare(PRODUCT_SELECT . ' WHERE p.id = ?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { http_response_code(404); include __DIR__ . '/404.php'; exit; }

$rv = $pdo->prepare('SELECT r.*, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC');
$rv->execute([$id]);
$reviews = $rv->fetchAll();
$mine = null; foreach ($reviews as $r) if (is_logged_in() && (int)$r['user_id'] === (int)$_SESSION['user_id']) $mine = $r;
$dist = array_fill(1, 5, 0); foreach ($reviews as $r) $dist[(int)$r['rating']]++;

$rel = $pdo->prepare(PRODUCT_SELECT . ' WHERE p.category_id = ? AND p.id <> ? ORDER BY p.id DESC LIMIT 4');
$rel->execute([$p['category_id'], $id]);
$related = $rel->fetchAll();
$wish = wishlist_ids($pdo);
$disc = discount_pct($p);

$pageTitle = $p['name'];
include __DIR__ . '/includes/header.php';
?>
<div class="breadcrumb"><a href="index.php">Home</a> › <a href="index.php?category=<?= $p['category_id'] ?>"><?= e($p['category']) ?></a> › <?= e($p['name']) ?></div>

<div class="detail">
  <div><?= product_img($p, 'big') ?></div>
  <div>
    <span class="tag"><?= e($p['icon']) ?> <?= e($p['category']) ?></span>
    <h1><?= e($p['name']) ?></h1>
    <div class="rating"><?= stars($p['avg_rating']) ?> <a href="#reviews" class="muted"><?= $p['avg_rating'] ? e($p['avg_rating']) . ' · ' : '' ?><?= (int)$p['review_count'] ?> review<?= $p['review_count'] == 1 ? '' : 's' ?></a></div>
    <div class="price-row"><span class="price big-price"><?= money($p['price']) ?></span>
      <?php if ($disc): ?><s class="old"><?= money($p['old_price']) ?></s><span class="tag" style="background:#fee2e2;color:#991b1b">Save <?= $disc ?>%</span><?php endif; ?></div>
    <p><?= nl2br(e($p['description'])) ?></p>
    <?php if ($p['stock'] > 5): ?><p class="stock-ok">✔ In stock</p>
    <?php elseif ($p['stock'] > 0): ?><p class="stock-low">⚠ Only <?= $p['stock'] ?> left — order soon</p>
    <?php else: ?><p class="stock-out">✖ Out of stock</p><?php endif; ?>
    <p class="muted">🚚 <?= money(SHIPPING_FEE) ?> shipping, free over <?= money(FREE_SHIPPING) ?></p>
    <?php if ($p['stock'] > 0): ?>
    <div class="buy-row">
      <div class="stepper"><button type="button" data-step="-1">−</button><input type="number" id="qty" value="1" min="1" max="<?= $p['stock'] ?>"><button type="button" data-step="1">+</button></div>
      <button type="button" class="btn add-to-cart" data-id="<?= $p['id'] ?>">🛒 Add to cart</button>
      <button type="button" class="btn btn-outline wish-btn-inline wish-btn <?= in_array((int)$p['id'], $wish, true) ? 'on' : '' ?>" data-id="<?= $p['id'] ?>" style="position:static;width:auto;height:auto;border-radius:10px;padding:11px 18px;font-size:1rem;box-shadow:none;background:transparent;border:1.5px solid var(--primary)">♥ Wishlist</button>
    </div>
    <?php endif; ?>
  </div>
</div>

<section class="section" id="reviews">
  <h2>Customer reviews</h2>
  <div class="reviews">
    <div>
      <div class="panel" style="margin-bottom:16px">
        <div style="font-size:2.4rem;font-weight:800"><?= $p['avg_rating'] ? e($p['avg_rating']) : '–' ?> <small class="muted" style="font-size:1rem">/ 5</small></div>
        <?= stars($p['avg_rating']) ?>
        <?php for ($i = 5; $i >= 1; $i--): $pc = $reviews ? round($dist[$i] / count($reviews) * 100) : 0; ?>
          <div style="display:flex;align-items:center;gap:8px;font-size:.85rem;margin-top:6px"><span><?= $i ?>★</span><div class="progress" style="flex:1;margin:0"><div style="width:<?= $pc ?>%"></div></div><span class="muted"><?= $dist[$i] ?></span></div>
        <?php endfor; ?>
      </div>
      <?php if (is_logged_in()): ?>
      <form method="post" class="panel" data-validate novalidate>
        <h3><?= $mine ? 'Edit your review' : 'Write a review' ?></h3>
        <?= csrf_field() ?><input type="hidden" name="action" value="review"><input type="hidden" name="product_id" value="<?= $p['id'] ?>">
        <div class="star-input"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="s<?= $i ?>" name="rating" value="<?= $i ?>" <?= ($mine['rating'] ?? 0) == $i ? 'checked' : '' ?>><label for="s<?= $i ?>">★</label><?php endfor; ?></div>
        <textarea name="comment" rows="3" maxlength="500" placeholder="Share your experience (optional)"><?= e($mine['comment'] ?? '') ?></textarea>
        <button class="btn btn-sm"><?= $mine ? 'Update review' : 'Submit review' ?></button>
      </form>
      <?php else: ?><div class="panel"><a class="btn btn-sm" href="login.php">Log in</a> to write a review.</div><?php endif; ?>
    </div>
    <div>
      <?php if (!$reviews): ?><div class="empty"><div class="big-emoji">💬</div><p class="muted">No reviews yet. Be the first!</p></div><?php endif; ?>
      <?php foreach ($reviews as $r): ?>
      <div class="review">
        <div class="review-head"><strong><?= e($r['name']) ?></strong><span class="muted"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></span></div>
        <?= stars($r['rating']) ?>
        <?php if ($r['comment']): ?><p style="margin:6px 0 0"><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
        <?php if ($mine && (int)$r['id'] === (int)$mine['id']): ?>
          <form method="post" data-confirm="Delete your review?" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="action" value="delete_review"><input type="hidden" name="product_id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($related): ?>
<section class="section"><h2>You may also like</h2>
  <div class="grid"><?php foreach ($related as $p) include __DIR__ . '/includes/product_card.php'; ?></div>
</section>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
