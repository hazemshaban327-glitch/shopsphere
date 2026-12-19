<?php
$pageTitle = 'Products'; $adminPage = 'products';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {                                                              // DELETE
        $img = $pdo->prepare('SELECT image FROM products WHERE id = ?'); $img->execute([$id]); $old = $img->fetchColumn();
        try { $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]); delete_upload($old); flash('success', 'Product deleted.'); }
        catch (PDOException $ex) { flash('error', 'Cannot delete: this product is part of past orders. Set its stock to 0 instead.'); }
        redirect('/admin/products.php');
    }
    $d = ['category_id' => (int)($_POST['category_id'] ?? 0), 'name' => trim($_POST['name'] ?? ''), 'description' => trim($_POST['description'] ?? ''),
          'price' => $_POST['price'] ?? '', 'old_price' => trim($_POST['old_price'] ?? ''), 'stock' => $_POST['stock'] ?? ''];
    if (mb_strlen($d['name']) < 2) $errors[] = 'Product name is required.';
    if ($d['category_id'] < 1) $errors[] = 'Choose a category.';
    if (!is_numeric($d['price']) || $d['price'] < 0) $errors[] = 'Price must be a positive number.';
    if ($d['old_price'] !== '' && (!is_numeric($d['old_price']) || $d['old_price'] <= $d['price'])) $errors[] = 'Old price must be higher than the price.';
    if (!ctype_digit((string)$d['stock'])) $errors[] = 'Stock must be a whole number.';
    $newImage = save_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], $uploadErr);
    if (!empty($uploadErr)) $errors[] = $uploadErr;

    if (!$errors) {
        $vals = [$d['category_id'], $d['name'], $d['description'], $d['price'], $d['old_price'] === '' ? null : $d['old_price'], $d['stock']];
        if ($action === 'create') {                                                          // CREATE
            $pdo->prepare('INSERT INTO products (category_id,name,description,price,old_price,stock,image) VALUES (?,?,?,?,?,?,?)')->execute(array_merge($vals, [$newImage]));
            flash('success', 'Product added.');
        } else {                                                                             // UPDATE
            $cur = $pdo->prepare('SELECT image FROM products WHERE id = ?'); $cur->execute([$id]); $old = $cur->fetchColumn();
            $image = $old;
            if ($newImage) { $image = $newImage; delete_upload($old); }
            elseif (!empty($_POST['remove_image'])) { $image = null; delete_upload($old); }
            $pdo->prepare('UPDATE products SET category_id=?,name=?,description=?,price=?,old_price=?,stock=?,image=? WHERE id=?')->execute(array_merge($vals, [$image, $id]));
            flash('success', 'Product updated.');
        }
        redirect('/admin/products.php');
    }
}
$edit = null;
if (isset($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch(); }
$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$s = trim($_GET['s'] ?? '');
$st = $pdo->prepare('SELECT p.*, c.name AS category, c.icon FROM products p JOIN categories c ON c.id = p.category_id WHERE p.name LIKE ? ORDER BY p.id DESC');   // READ
$st->execute(["%$s%"]);
$products = $st->fetchAll();
$f = $edit ?: ($_POST ?: ['category_id' => 0, 'name' => '', 'description' => '', 'price' => '', 'old_price' => '', 'stock' => '', 'image' => null]);

require __DIR__ . '/_top.php';
?>
<h1>Products</h1>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="form-box wide" data-validate novalidate>
  <h3><?= $edit ? 'Edit product #' . $edit['id'] : 'Add new product' ?></h3>
  <?= csrf_field() ?><input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>"><input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
  <div class="form-row">
    <div><label>Name</label><input type="text" name="name" value="<?= e($f['name']) ?>" data-rule="required|min:2"></div>
    <div><label>Category</label><select name="category_id" data-rule="required"><option value="">— choose —</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)$f['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['icon'] . ' ' . $c['name']) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="form-row" style="grid-template-columns:1fr 1fr 1fr">
    <div><label>Price ($)</label><input type="number" step="0.01" min="0" name="price" value="<?= e($f['price']) ?>" data-rule="required|number"></div>
    <div><label>Old price (optional, for sales)</label><input type="number" step="0.01" min="0" name="old_price" value="<?= e($f['old_price']) ?>"></div>
    <div><label>Stock</label><input type="number" min="0" name="stock" value="<?= e($f['stock']) ?>" data-rule="required|number"></div>
  </div>
  <label>Description</label><textarea name="description" rows="3"><?= e($f['description']) ?></textarea>
  <label>Product image (JPG / PNG / WEBP, max 2 MB)</label>
  <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="prev">
  <img id="prev" class="preview" style="display:none" alt="preview">
  <?php if (!empty($f['image'])): ?><img class="preview" src="<?= UPLOAD_URL . e($f['image']) ?>" alt=""><label class="check" style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="checkbox" name="remove_image" value="1" style="width:auto"> Remove current image</label><?php endif; ?>
  <button class="btn"><?= $edit ? 'Save changes' : 'Add product' ?></button>
  <?php if ($edit): ?><a class="btn btn-outline" href="products.php">Cancel</a><?php endif; ?>
</form>

<form class="inline-form" method="get"><input type="search" name="s" placeholder="Search products…" value="<?= e($s) ?>" style="max-width:300px"><button class="btn btn-sm">Search</button></form>
<div class="table-wrap"><table>
<tr><th></th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
<?php foreach ($products as $p): ?>
<tr><td><?= product_img($p, 'thumb') ?></td><td><strong><?= e($p['name']) ?></strong></td><td><?= e($p['icon'] . ' ' . $p['category']) ?></td>
<td><?= money($p['price']) ?><?= discount_pct($p) ? ' <s class="muted">' . money($p['old_price']) . '</s>' : '' ?></td>
<td class="<?= $p['stock'] == 0 ? 'stock-out' : ($p['stock'] <= 5 ? 'stock-low' : '') ?>"><?= $p['stock'] ?></td>
<td><div class="actions"><a class="btn btn-sm" href="?edit=<?= $p['id'] ?>#top">Edit</a>
<form method="post" data-confirm="Delete this product?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form></div></td></tr>
<?php endforeach; ?>
<?php if (!$products): ?><tr><td colspan="6" class="muted">No products found.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_bottom.php'; ?>
