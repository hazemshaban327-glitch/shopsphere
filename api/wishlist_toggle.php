<?php
// AJAX endpoint: add/remove a product from the wishlist. Returns JSON.
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');
function reply($data, $code = 200) { http_response_code($code); echo json_encode($data); exit; }

if (!is_logged_in()) reply(['ok' => false, 'login' => true], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''))
    reply(['ok' => false, 'msg' => 'Bad request.'], 400);

$uid = $_SESSION['user_id']; $pid = (int)($_POST['product_id'] ?? 0);
$st = $pdo->prepare('SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?');
$st->execute([$uid, $pid]);

if ($st->fetch()) {
    $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?')->execute([$uid, $pid]);
    $state = false; $msg = 'Removed from wishlist';
} else {
    $exists = $pdo->prepare('SELECT id FROM products WHERE id = ?'); $exists->execute([$pid]);
    if (!$exists->fetch()) reply(['ok' => false, 'msg' => 'Product not found.']);
    $pdo->prepare('INSERT INTO wishlist (user_id, product_id) VALUES (?,?)')->execute([$uid, $pid]);
    $state = true; $msg = 'Saved to wishlist ♥';
}
$c = $pdo->prepare('SELECT COUNT(*) FROM wishlist WHERE user_id = ?'); $c->execute([$uid]);
reply(['ok' => true, 'state' => $state, 'msg' => $msg, 'count' => (int)$c->fetchColumn()]);
