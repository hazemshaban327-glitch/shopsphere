<?php
$pageTitle = 'Orders'; $adminPage = 'orders';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$statuses = ['pending', 'shipped', 'delivered', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (in_array($_POST['status'] ?? '', $statuses, true) && set_order_status($pdo, (int)$_POST['id'], $_POST['status']))
        flash('success', 'Order #' . (int)$_POST['id'] . ' is now ' . $_POST['status'] . '.');
    else flash('error', 'Status was not changed (cancelled orders are final).');
    redirect('/admin/orders.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}
$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$st = $pdo->prepare('SELECT o.*, u.name AS customer, u.email FROM orders o JOIN users u ON u.id = o.user_id ' . ($filter ? 'WHERE o.status = ? ' : '') . 'ORDER BY o.id DESC');
$st->execute($filter ? [$filter] : []);
$orders = $st->fetchAll();
$itemSt = $pdo->prepare('SELECT oi.quantity, oi.price, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?');
require __DIR__ . '/_top.php';
?>
<h1>Orders</h1>
<div class="catnav" style="padding:0 0 12px"><a href="orders.php" class="<?= $filter ? '' : 'active' ?>">All</a>
  <?php foreach ($statuses as $s): ?><a href="?status=<?= $s ?>" class="<?= $filter === $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a><?php endforeach; ?></div>
<div class="table-wrap"><table>
<tr><th>#</th><th>Customer</th><th>Total</th><th>Date</th><th>Details</th><th>Status</th></tr>
<?php foreach ($orders as $o): $itemSt->execute([$o['id']]); ?>
<tr><td><strong>#<?= $o['id'] ?></strong></td><td><?= e($o['customer']) ?><br><small class="muted"><?= e($o['email']) ?></small></td>
<td><strong><?= money($o['total']) ?></strong><br><small class="muted"><?= $o['payment_method'] === 'cod' ? 'COD' : 'Card' ?></small></td>
<td><?= e(date('M j, H:i', strtotime($o['created_at']))) ?></td>
<td><details class="od"><summary>View</summary><?php foreach ($itemSt->fetchAll() as $it): ?><div><small><?= e($it['name']) ?> × <?= $it['quantity'] ?> — <?= money($it['price']) ?></small></div><?php endforeach; ?>
<div><small class="muted">📍 <?= e($o['address']) ?> · <?= e($o['phone']) ?></small></div></details></td>
<td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>">
<select name="status" <?= $o['status'] === 'cancelled' ? 'disabled' : '' ?> onchange="this.form.submit()"><?php foreach ($statuses as $s): ?><option <?= $o['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></form></td></tr>
<?php endforeach; ?>
<?php if (!$orders): ?><tr><td colspan="6" class="muted">No orders found.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_bottom.php'; ?>
