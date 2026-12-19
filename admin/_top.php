<?php // Admin layout (top part): guard + site header + sidebar. Set $pageTitle and $adminPage before including.
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$wide = true;
include __DIR__ . '/../includes/header.php';
$links = ['index' => ['📊', 'Dashboard'], 'products' => ['🛍️', 'Products'], 'categories' => ['🗂️', 'Categories'],
          'orders' => ['📦', 'Orders'], 'reviews' => ['⭐', 'Reviews'], 'users' => ['👥', 'Users']];
?>
<div class="admin-layout">
  <aside class="admin-side"><h4>Administration</h4>
    <?php foreach ($links as $key => $l): ?><a class="<?= ($adminPage ?? '') === $key ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/<?= $key ?>.php"><?= $l[0] ?> <?= $l[1] ?></a><?php endforeach; ?>
    <a href="<?= BASE_URL ?>/index.php">↩ View store</a>
  </aside>
  <section>
