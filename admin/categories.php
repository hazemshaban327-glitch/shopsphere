<?php
$pageTitle = 'Categories'; $adminPage = 'categories';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? ''; $name = trim($_POST['name'] ?? ''); $icon = trim($_POST['icon'] ?? '') ?: '🛍️'; $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'create' && $name !== '') {                                            // CREATE
            $pdo->prepare('INSERT INTO categories (name, icon) VALUES (?, ?)')->execute([$name, $icon]); flash('success', 'Category added.');
        } elseif ($action === 'update' && $name !== '') {                                      // UPDATE
            $pdo->prepare('UPDATE categories SET name = ?, icon = ? WHERE id = ?')->execute([$name, $icon, $id]); flash('success', 'Category updated.');
        } elseif ($action === 'delete') {                                                      // DELETE
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]); flash('success', 'Category deleted.');
        }
    } catch (PDOException $ex) { flash('error', 'Could not complete: the name already exists or the category still has products.'); }
    redirect('/admin/categories.php');
}
$cats = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS cnt FROM categories c ORDER BY name')->fetchAll();   // READ
require __DIR__ . '/_top.php';
?>
<h1>Categories</h1>
<form method="post" class="panel inline-form" data-validate novalidate style="margin-bottom:16px"><?= csrf_field() ?><input type="hidden" name="action" value="create">
  <input type="text" name="icon" placeholder="🛍️" maxlength="4" style="max-width:80px;text-align:center"><input type="text" name="name" placeholder="New category name" data-rule="required"><button class="btn">Add</button></form>
<div class="table-wrap"><table><tr><th>Category</th><th>Products</th><th>Actions</th></tr>
<?php foreach ($cats as $c): ?>
<tr><td><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= $c['id'] ?>">
  <input type="text" name="icon" value="<?= e($c['icon']) ?>" maxlength="4" style="max-width:70px;text-align:center"><input type="text" name="name" value="<?= e($c['name']) ?>" required><button class="btn btn-sm">Save</button></form></td>
<td><?= $c['cnt'] ?></td>
<td><form method="post" data-confirm="Delete this category?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php require __DIR__ . '/_bottom.php'; ?>
