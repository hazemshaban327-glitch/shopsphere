<?php
require_once __DIR__ . '/includes/functions.php';

// ---- read filters from the URL ----
$q    = trim($_GET['q'] ?? '');
$cat  = (int)($_GET['category'] ?? 0);
$min  = $_GET['min'] ?? '';
$max  = $_GET['max'] ?? '';
$sale = isset($_GET['sale']);
$sortOptions = [
    'new'        => ['Newest',            'p.id DESC'],
    'price_asc'  => ['Price: low → high', 'p.price ASC'],
    'price_desc' => ['Price: high → low', 'p.price DESC'],
    'rating'     => ['Best rated',        'avg_rating DESC, review_count DESC'],
    'name'       => ['Name A–Z',          'p.name ASC'],
];
$sort = array_key_exists($_GET['sort'] ?? '', $sortOptions) ? $_GET['sort'] : 'new';

// ---- build the WHERE part with placeholders (prepared statement) ----
$where = ['1=1']; $params = [];
if ($q !== '')  { $where[] = '(p.name LIKE ? OR p.description LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($cat > 0)   { $where[] = 'p.category_id = ?'; $params[] = $cat; }
if (is_numeric($min)) { $where[] = 'p.price >= ?'; $params[] = $min; }
if (is_numeric($max)) { $where[] = 'p.price <= ?'; $params[] = $max; }
if ($sale)      { $where[] = 'p.old_price IS NOT NULL AND p.old_price > p.price'; }
$whereSql = implode(' AND ', $where);

// ---- pagination ----
$cnt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql"); $cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$pages = max(1, (int)ceil($total / PER_PAGE));
$page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * PER_PAGE;

$st = $pdo->prepare(PRODUCT_SELECT . " WHERE $whereSql ORDER BY {$sortOptions[$sort][1]} LIMIT " . PER_PAGE . " OFFSET $offset");
$st->execute($params);
$products = $st->fetchAll();
$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$wish = wishlist_ids($pdo);
$filtering = $q !== '' || $cat || $min !== '' || $max !== '' || $sale || $page > 1;
function page_url($n) { return '?' . http_build_query(array_merge($_GET, ['page' => $n])); }

$pageTitle = 'Shop';
include __DIR__ . '/includes/header.php';
?>
<?php if (!$filtering): ?>
<section class="hero">
  <h1>Everything you need, in one sphere.</h1>
  <p>Discover quality products at fair prices, with fast delivery and real customer reviews.</p>
  <a class="btn" href="?sale=1">Shop today's deals →</a>
  <div class="perks"><span>🚚 Free shipping over <?= money(FREE_SHIPPING) ?></span><span>🔒 Secure checkout</span><span>⭐ Verified reviews</span></div>
</section>
<?php endif; ?>

<div class="shop">
  <aside class="sidebar">
    <form method="get">
      <h4>Filters</h4>
      <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
      <label>Category</label>
      <select name="category"><option value="0">All categories</option>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['icon'] . ' ' . $c['name']) ?></option><?php endforeach; ?>
      </select>
      <label>Price range ($)</label>
      <div class="form-row"><input type="number" name="min" min="0" placeholder="Min" value="<?= e($min) ?>"><input type="number" name="max" min="0" placeholder="Max" value="<?= e($max) ?>"></div>
      <label class="check"><input type="checkbox" name="sale" value="1" <?= $sale ? 'checked' : '' ?>> On sale only</label>
      <input type="hidden" name="sort" value="<?= e($sort) ?>">
      <button class="btn btn-block">Apply filters</button>
      <?php if ($filtering): ?><a class="btn btn-ghost btn-block" style="margin-top:8px" href="index.php">Clear all</a><?php endif; ?>
    </form>
  </aside>

  <section>
    <div class="toolbar">
      <div><strong><?= $total ?></strong> <span class="muted">product<?= $total === 1 ? '' : 's' ?><?= $q !== '' ? ' for “' . e($q) . '”' : '' ?></span></div>
      <form method="get"><?php foreach ($_GET as $k => $v) if ($k !== 'sort' && $k !== 'page' && !is_array($v)) echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">'; ?>
        <select name="sort" onchange="this.form.submit()"><?php foreach ($sortOptions as $k => $o): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $o[0] ?></option><?php endforeach; ?></select></form>
    </div>

    <?php if (!$products): ?>
      <div class="empty"><div class="big-emoji">🔎</div><h3>No products found</h3><p class="muted">Try a different search or clear your filters.</p><a class="btn" href="index.php">View all products</a></div>
    <?php else: ?>
      <div class="grid"><?php foreach ($products as $p) include __DIR__ . '/includes/product_card.php'; ?></div>
      <?php if ($pages > 1): ?>
      <nav class="pagination">
        <?php if ($page > 1): ?><a href="<?= page_url($page - 1) ?>">← Prev</a><?php endif; ?>
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <?= $i === $page ? '<span class="current">' . $i . '</span>' : '<a href="' . page_url($i) . '">' . $i . '</a>' ?>
        <?php endfor; ?>
        <?php if ($page < $pages): ?><a href="<?= page_url($page + 1) ?>">Next →</a><?php endif; ?>
      </nav>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
