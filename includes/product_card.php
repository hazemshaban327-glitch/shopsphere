<?php // Reusable product card. Expects $p (product row) and $wish (array of wishlisted ids).
$inWish = in_array((int)$p['id'], $wish, true); $disc = discount_pct($p); ?>
<article class="card">
  <div class="card-media">
    <a href="<?= BASE_URL ?>/product.php?id=<?= $p['id'] ?>"><?= product_img($p) ?></a>
    <?php if ($disc): ?><span class="badge-sale">-<?= $disc ?>%</span><?php endif; ?>
    <?php if ($p['stock'] <= 0): ?><span class="badge-out">Sold out</span><?php endif; ?>
    <button type="button" class="wish-btn <?= $inWish ? 'on' : '' ?>" data-id="<?= $p['id'] ?>" aria-label="Add to wishlist">♥</button>
  </div>
  <div class="card-body">
    <span class="tag"><?= e($p['icon']) ?> <?= e($p['category']) ?></span>
    <h3><a href="<?= BASE_URL ?>/product.php?id=<?= $p['id'] ?>"><?= e($p['name']) ?></a></h3>
    <div class="rating"><?= stars($p['avg_rating']) ?> <small>(<?= (int)$p['review_count'] ?>)</small></div>
    <div class="price-row"><span class="price"><?= money($p['price']) ?></span><?php if ($disc): ?><s class="old"><?= money($p['old_price']) ?></s><?php endif; ?></div>
    <?php if ($p['stock'] > 0): ?>
      <button type="button" class="btn btn-block add-to-cart" data-id="<?= $p['id'] ?>">Add to cart</button>
    <?php else: ?><button type="button" class="btn btn-block" disabled>Out of stock</button><?php endif; ?>
  </div>
</article>
