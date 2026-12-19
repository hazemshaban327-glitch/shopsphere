<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'update') {                                     // UPDATE quantities
        foreach (($_POST['qty'] ?? []) as $cartId => $q) {
            if ((int)$q < 1) continue;
            $pdo->prepare('UPDATE cart_items ci JOIN products p ON p.id = ci.product_id
                           SET ci.quantity = LEAST(?, p.stock) WHERE ci.id = ? AND ci.user_id = ?')
                ->execute([(int)$q, (int)$cartId, $uid]);
        }
    } elseif (($_POST['action'] ?? '') === 'remove') {                               // DELETE item
        $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?')->execute([(int)$_POST['cart_id'], $uid]);
        flash('success', 'Item removed from your cart.');
    }
    redirect('/cart.php');
}

$st = $pdo->prepare('SELECT ci.id, ci.quantity, p.id AS pid, p.name, p.price, p.stock, p.image, c.icon
                     FROM cart_items ci JOIN products p ON p.id = ci.product_id JOIN categories c ON c.id = p.category_id
                     WHERE ci.user_id = ? ORDER BY ci.id DESC');
$st->execute([$uid]);
$items = $st->fetchAll();
$subtotal = 0; foreach ($items as $i) $subtotal += $i['price'] * $i['quantity'];
$shipping = shipping_cost($subtotal);
$left = max(0, FREE_SHIPPING - $subtotal);

$pageTitle = 'Cart';
include __DIR__ . '/includes/header.php';
?>
<h1>🛒 Shopping cart</h1>
<?php if (!$items): ?>
  <div class="empty"><div class="big-emoji">🛒</div><h3>Your cart is empty</h3><p class="muted">Looks like you haven't added anything yet.</p><a class="btn" href="index.php">Start shopping</a></div>
<?php else: ?>
<div class="two-col">
  <div class="panel">
    <form method="post" data-autosubmit id="cartForm"><?= csrf_field() ?><input type="hidden" name="action" value="update">
    <?php foreach ($items as $i): ?>
      <div class="line">
        <a href="product.php?id=<?= $i['pid'] ?>"><?= product_img(['image' => $i['image'], 'name' => $i['name'], 'icon' => $i['icon']], 'thumb') ?></a>
        <div class="info"><a href="product.php?id=<?= $i['pid'] ?>"><strong><?= e($i['name']) ?></strong></a><br><span class="muted"><?= money($i['price']) ?> each</span></div>
        <div class="stepper"><button type="button" data-step="-1">−</button><input type="number" name="qty[<?= $i['id'] ?>]" value="<?= $i['quantity'] ?>" min="1" max="<?= $i['stock'] ?>"><button type="button" data-step="1">+</button></div>
        <strong style="min-width:80px;text-align:right"><?= money($i['price'] * $i['quantity']) ?></strong>
        <button class="btn btn-sm btn-danger" form="rm<?= $i['id'] ?>" title="Remove">✕</button>
      </div>
    <?php endforeach; ?>
    </form>
    <?php foreach ($items as $i): ?>
      <form id="rm<?= $i['id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="cart_id" value="<?= $i['id'] ?>"></form>
    <?php endforeach; ?>
  </div>
  <div class="panel">
    <h3>Order summary</h3>
    <?php if ($left > 0): ?><small class="muted">Add <b><?= money($left) ?></b> more for free shipping</small><?php else: ?><small class="stock-ok">🎉 You got free shipping!</small><?php endif; ?>
    <div class="progress"><div style="width:<?= min(100, $subtotal / FREE_SHIPPING * 100) ?>%"></div></div>
    <div class="sum-row"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
    <div class="sum-row"><span>Shipping</span><span><?= $shipping ? money($shipping) : 'Free' ?></span></div>
    <div class="sum-row total"><span>Total</span><span><?= money($subtotal + $shipping) ?></span></div>
    <a class="btn btn-block" style="margin-top:16px" href="checkout.php">Proceed to checkout →</a>
    <a class="btn btn-ghost btn-block" style="margin-top:8px" href="index.php">Continue shopping</a>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
