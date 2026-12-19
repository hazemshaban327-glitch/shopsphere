<?php
// Shared helpers: sessions, auth guards, flash messages, CSRF, uploads, formatting.
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

// Base query used everywhere products are listed (adds category + rating info)
const PRODUCT_SELECT = 'SELECT p.*, c.name AS category, c.icon,
    (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
    (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
    FROM products p JOIN categories c ON c.id = p.category_id';

// ---------- output / navigation ----------
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }     // XSS protection
function redirect($path) { header('Location: ' . BASE_URL . $path); exit; }
function money($n) { return '$' . number_format((float)$n, 2); }
function discount_pct($p) {
    return ($p['old_price'] && $p['old_price'] > $p['price']) ? (int)round((1 - $p['price'] / $p['old_price']) * 100) : 0;
}
function shipping_cost($subtotal) { return $subtotal >= FREE_SHIPPING || $subtotal == 0 ? 0 : SHIPPING_FEE; }

function product_img($p, $cls = '') {
    if (!empty($p['image']))
        return '<img class="' . $cls . '" src="' . UPLOAD_URL . e($p['image']) . '" alt="' . e($p['name']) . '" loading="lazy">';
    return '<div class="ph ' . $cls . '">' . e($p['icon'] ?? '🛍️') . '</div>';
}
function stars($avg) {
    $full = (int)round((float)$avg); $out = '';
    for ($i = 1; $i <= 5; $i++) $out .= '<span class="star' . ($i <= $full ? ' on' : '') . '">★</span>';
    return '<span class="stars" title="' . e($avg ?: 'No ratings yet') . '">' . $out . '</span>';
}

// ---------- auth ----------
function is_logged_in() { return isset($_SESSION['user_id']); }
function is_admin() { return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin'; }
function require_login() {
    if (!is_logged_in()) { flash('error', 'Please log in to continue.'); redirect('/login.php'); }
}
function require_admin() {
    if (!is_admin()) { flash('error', 'This area is for administrators only.'); redirect('/index.php'); }
}

// ---------- flash messages ----------
function flash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function get_flash() { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

// ---------- CSRF ----------
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid CSRF token.'); }
}

// ---------- cart / wishlist ----------
function cart_count($pdo) {
    if (!is_logged_in()) return 0;
    $st = $pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE user_id = ?');
    $st->execute([$_SESSION['user_id']]);
    return (int)$st->fetchColumn();
}
function wishlist_ids($pdo) {
    static $ids = null;
    if ($ids !== null) return $ids;
    if (!is_logged_in()) return $ids = [];
    $st = $pdo->prepare('SELECT product_id FROM wishlist WHERE user_id = ?');
    $st->execute([$_SESSION['user_id']]);
    return $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

// ---------- orders ----------
// Changes an order's status. Cancelling an order puts the items back into stock.
function set_order_status(PDO $pdo, $id, $new) {
    $st = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
    $st->execute([$id]);
    $old = $st->fetchColumn();
    if ($old === false || $old === 'cancelled' || $old === $new) return false;
    try {
        $pdo->beginTransaction();
        if ($new === 'cancelled') {
            $pdo->prepare('UPDATE products p JOIN order_items oi ON oi.product_id = p.id
                           SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?')->execute([$id]);
        }
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$new, $id]);
        $pdo->commit();
        return true;
    } catch (Exception $ex) { $pdo->rollBack(); return false; }
}

// ---------- image upload (validated by real image type, not by file name) ----------
function save_upload(array $f, &$err) {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) { $err = 'Image upload failed.'; return null; }
    if ($f['size'] > 2 * 1024 * 1024) { $err = 'Image must be smaller than 2 MB.'; return null; }
    $info = @getimagesize($f['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($allowed[$info[2]])) { $err = 'Only JPG, PNG or WEBP images are allowed.'; return null; }
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) { $err = 'Could not save the image.'; return null; }
    return $name;
}
function delete_upload($name) {
    if ($name && is_file(UPLOAD_DIR . $name)) @unlink(UPLOAD_DIR . $name);
}
