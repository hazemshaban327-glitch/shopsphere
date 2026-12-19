<?php
$pageTitle = 'Dashboard'; $adminPage = 'index';
require __DIR__ . '/_top.php';

$one = fn($sql) => $pdo->query($sql)->fetchColumn();
$stats = [
  ['💰', 'Revenue',     money($one("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled'"))],
  ['📦', 'Orders',      $one('SELECT COUNT(*) FROM orders')],
  ['🛍️', 'Products',    $one('SELECT COUNT(*) FROM products')],
  ['👥', 'Customers',   $one("SELECT COUNT(*) FROM users WHERE role = 'customer'")],
  ['⏳', 'Pending',     $one("SELECT COUNT(*) FROM orders WHERE status = 'pending'")],
];

// revenue per day for the last 7 days (fill missing days with 0)
$rows = $pdo->query("SELECT DATE(created_at) d, SUM(total) t FROM orders WHERE status <> 'cancelled'
                     AND created_at >= CURDATE() - INTERVAL 6 DAY GROUP BY DATE(created_at)")->fetchAll(PDO::FETCH_KEY_PAIR);
$chart = [];
for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $chart[] = ['label' => date('D', strtotime($d)), 'value' => (float)($rows[$d] ?? 0)]; }

$top = $pdo->query("SELECT p.name, SUM(oi.quantity) q FROM order_items oi JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
                    JOIN products p ON p.id = oi.product_id GROUP BY p.id, p.name ORDER BY q DESC LIMIT 5")->fetchAll();
$low = $pdo->query('SELECT id, name, stock FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 6')->fetchAll();
$recent = $pdo->query('SELECT o.id, o.total, o.status, u.name FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 6')->fetchAll();
?>
<h1>Dashboard</h1>
<div class="stats"><?php foreach ($stats as $s): ?><div class="stat"><span class="ico"><?= $s[0] ?></span><b><?= e($s[2]) ?></b><?= $s[1] ?></div><?php endforeach; ?></div>
<div class="grid-2">
  <div class="panel"><h3>Revenue — last 7 days</h3><div class="chart" data-chart="<?= e(json_encode($chart)) ?>"></div></div>
  <div class="panel"><h3>🏆 Top selling</h3>
    <?php if (!$top): ?><p class="muted">No sales yet.</p><?php endif; ?>
    <?php foreach ($top as $t): ?><div class="sum-row"><span><?= e($t['name']) ?></span><strong><?= $t['q'] ?> sold</strong></div><?php endforeach; ?>
  </div>
</div>
<div class="grid-2" style="margin-top:20px">
  <div class="panel"><h3>Recent orders</h3>
    <?php foreach ($recent as $r): ?><div class="sum-row"><span>#<?= $r['id'] ?> · <?= e($r['name']) ?></span><span><span class="badge <?= $r['status'] ?>"><?= $r['status'] ?></span> <strong><?= money($r['total']) ?></strong></span></div><?php endforeach; ?>
    <?php if (!$recent): ?><p class="muted">No orders yet.</p><?php endif; ?>
    <a class="btn btn-sm btn-ghost" href="orders.php" style="margin-top:10px">Manage orders</a></div>
  <div class="panel"><h3>⚠️ Low stock</h3>
    <?php if (!$low): ?><p class="muted">All products are well stocked.</p><?php endif; ?>
    <?php foreach ($low as $l): ?><div class="sum-row"><a href="products.php?edit=<?= $l['id'] ?>"><?= e($l['name']) ?></a><strong class="<?= $l['stock'] ? 'stock-low' : 'stock-out' ?>"><?= $l['stock'] ?> left</strong></div><?php endforeach; ?></div>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
