<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {            // customer cancels own pending order (stock is restored)
    csrf_check();
    $oid = (int)($_POST['order_id'] ?? 0);
    $own = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ? AND status = 'pending'");
    $own->execute([$oid, $_SESSION['user_id']]);
    if ($own->fetch() && set_order_status($pdo, $oid, 'cancelled')) flash('success', 'Order #' . $oid . ' was cancelled.');
    else flash('error', 'This order can no longer be cancelled.');
    redirect('/orders.php');
}
$st = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$st->execute([$_SESSION['user_id']]);
$orders = $st->fetchAll();
$itemSt = $pdo->prepare('SELECT oi.product_id, oi.quantity, oi.price, p.name, p.image, c.icon FROM order_items oi
                         JOIN products p ON p.id = oi.product_id JOIN categories c ON c.id = p.category_id WHERE oi.order_id = ?');
$flow = ['pending' => 'Order placed', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];

$pageTitle = 'My orders';
include __DIR__ . '/includes/header.php';
?>
<h1>📦 My orders</h1>
<?php if (!$orders): ?><div class="empty"><div class="big-emoji">📭</div><h3>No orders yet</h3><p class="muted">When you place an order it will show up here.</p><a class="btn" href="index.php">Start shopping</a></div><?php endif; ?>
<?php foreach ($orders as $o): $itemSt->execute([$o['id']]); $items = $itemSt->fetchAll(); $reached = array_search($o['status'], array_keys($flow)); ?>
<div class="order">
  <div class="order-head">
    <div><strong>Order #<?= $o['id'] ?></strong><br><small class="muted"><?= e(date('M j, Y · H:i', strtotime($o['created_at']))) ?></small></div>
    <span class="badge <?= e($o['status']) ?>"><?= e($o['status']) ?></span>
    <div style="text-align:right"><strong><?= money($o['total']) ?></strong><br><small class="muted"><?= $o['payment_method'] === 'cod' ? 'Cash on delivery' : 'Card (demo)' ?></small></div>
  </div>
  <?php if ($o['status'] !== 'cancelled'): ?>
  <div class="timeline"><?php $n = 0; foreach ($flow as $key => $label): ?>
    <div class="step <?= $n <= $reached ? 'done' : '' ?>"><i><?= $n <= $reached ? '✓' : $n + 1 ?></i><?= $label ?></div><?php $n++; endforeach; ?></div>
  <?php endif; ?>
  <?php foreach ($items as $it): ?>
    <div class="line">
      <?= product_img(['image' => $it['image'], 'name' => $it['name'], 'icon' => $it['icon']], 'thumb') ?>
      <div class="info"><a href="product.php?id=<?= $it['product_id'] ?>"><strong><?= e($it['name']) ?></strong></a><br><span class="muted"><?= money($it['price']) ?> × <?= $it['quantity'] ?></span></div>
      <?php if ($o['status'] === 'delivered'): ?><a class="btn btn-sm btn-ghost" href="product.php?id=<?= $it['product_id'] ?>#reviews">★ Review</a><?php endif; ?>
    </div>
  <?php endforeach; ?>
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <small class="muted">📍 <?= e($o['address']) ?> · <?= e($o['phone']) ?> · Shipping: <?= $o['shipping'] > 0 ? money($o['shipping']) : 'Free' ?></small>
    <?php if ($o['status'] === 'pending'): ?>
      <form method="post" data-confirm="Cancel this order?"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>"><button class="btn btn-sm btn-danger">Cancel order</button></form>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
