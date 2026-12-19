<?php
$pageTitle = 'Reviews'; $adminPage = 'reviews';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {            // moderate: delete inappropriate reviews
    csrf_check();
    $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([(int)$_POST['id']]);
    flash('success', 'Review deleted.'); redirect('/admin/reviews.php');
}
$reviews = $pdo->query('SELECT r.*, u.name AS user, p.name AS product FROM reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id ORDER BY r.id DESC')->fetchAll();
require __DIR__ . '/_top.php';
?>
<h1>Reviews</h1>
<div class="table-wrap"><table><tr><th>Product</th><th>User</th><th>Rating</th><th>Comment</th><th></th></tr>
<?php foreach ($reviews as $r): ?>
<tr><td><?= e($r['product']) ?></td><td><?= e($r['user']) ?></td><td><?= stars($r['rating']) ?></td><td><?= e($r['comment']) ?></td>
<td><form method="post" data-confirm="Delete this review?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$reviews): ?><tr><td colspan="5" class="muted">No reviews yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_bottom.php'; ?>
