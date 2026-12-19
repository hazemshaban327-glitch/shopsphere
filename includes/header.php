<?php
$flash = get_flash();
$cartCount = cart_count($pdo);
$wishCount = count(wishlist_ids($pdo));
$navCats = $pdo->query('SELECT id,name,icon FROM categories ORDER BY name')->fetchAll();
$activeCat = (int)($_GET['category'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?= csrf_token() ?>">
  <title><?= e($pageTitle ?? APP_NAME) ?> | <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <script>
    const BASE = '<?= BASE_URL ?>';
    try { const t = localStorage.getItem('theme'); if (t) document.documentElement.setAttribute('data-theme', t); } catch (e) {}
  </script>
  <script src="<?= BASE_URL ?>/assets/js/app.js" defer></script>
</head>
<body>
<div class="topbar">🚚 Free shipping on orders over <?= money(FREE_SHIPPING) ?> &nbsp;•&nbsp; 🔒 Secure checkout &nbsp;•&nbsp; ↩️ Easy cancellations</div>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="logo" href="<?= BASE_URL ?>/index.php"><span class="logo-mark">S</span>Shop<span>Sphere</span></a>
    <form class="search" action="<?= BASE_URL ?>/index.php" method="get">
      <input type="search" name="q" placeholder="Search for products…" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search">
      <button aria-label="Search">🔍</button>
    </form>
    <div class="header-actions">
      <button type="button" id="themeToggle" class="icon-btn" title="Toggle dark mode">🌓</button>
      <a class="icon-btn" href="<?= BASE_URL ?>/wishlist.php" title="Wishlist">♡<span id="wishCount" class="count <?= $wishCount ? '' : 'zero' ?>"><?= $wishCount ?></span></a>
      <a class="icon-btn" href="<?= BASE_URL ?>/cart.php" title="Cart">🛒<span id="cartCount" class="count <?= $cartCount ? '' : 'zero' ?>"><?= $cartCount ?></span></a>
      <?php if (is_logged_in()): ?>
        <details class="account">
          <summary><span class="avatar"><?= e(strtoupper(mb_substr($_SESSION['name'], 0, 1))) ?></span></summary>
          <div class="menu">
            <div class="menu-head"><strong><?= e($_SESSION['name']) ?></strong><small><?= is_admin() ? 'Administrator' : 'Customer' ?></small></div>
            <a href="<?= BASE_URL ?>/profile.php">👤 My profile</a>
            <a href="<?= BASE_URL ?>/orders.php">📦 My orders</a>
            <a href="<?= BASE_URL ?>/wishlist.php">♡ Wishlist</a>
            <?php if (is_admin()): ?><a href="<?= BASE_URL ?>/admin/index.php">⚙️ Admin panel</a><?php endif; ?>
            <a href="<?= BASE_URL ?>/logout.php" class="danger">⎋ Log out</a>
          </div>
        </details>
      <?php else: ?>
        <a class="btn btn-outline btn-sm hide-sm" href="<?= BASE_URL ?>/login.php">Log in</a>
        <a class="btn btn-sm" href="<?= BASE_URL ?>/register.php">Sign up</a>
      <?php endif; ?>
    </div>
  </div>
  <nav class="catnav container">
    <a href="<?= BASE_URL ?>/index.php" class="<?= !$activeCat && basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? 'active' : '' ?>">All products</a>
    <?php foreach ($navCats as $c): ?>
      <a href="<?= BASE_URL ?>/index.php?category=<?= $c['id'] ?>" class="<?= $activeCat === (int)$c['id'] ? 'active' : '' ?>"><?= e($c['icon']) ?> <?= e($c['name']) ?></a>
    <?php endforeach; ?>
    <a href="<?= BASE_URL ?>/index.php?sale=1" class="sale-link">🔥 Deals</a>
  </nav>
</header>
<main class="container <?= !empty($wide) ? 'wide' : '' ?>">
<?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
