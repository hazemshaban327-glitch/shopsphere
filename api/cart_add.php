<?php
// AJAX endpoint: add a product to the logged-in user's cart. Returns JSON.
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');
function reply($data, $code = 200) { http_response_code($code); echo json_encode($data); exit; }

if (!is_logged_in()) reply(['ok' => false, 'login' => true, 'msg' => 'Please log in first.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''))
    reply(['ok' => false, 'msg' => 'Bad request.'], 400);

$pid = (int)($_POST['product_id'] ?? 0);
$qty = max(1, (int)($_POST['quantity'] ?? 1));

$st = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
$st->execute([$pid]);
$stock = $st->fetchColumn();
if ($stock === false) reply(['ok' => false, 'msg' => 'Product not found.']);

$st = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
$st->execute([$_SESSION['user_id'], $pid]);
$have = (int)$st->fetchColumn();
if ($have + $qty > $stock) reply(['ok' => false, 'msg' => 'Sorry, not enough stock available.']);

$pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?,?,?)
               ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)')
    ->execute([$_SESSION['user_id'], $pid, $qty]);

reply(['ok' => true, 'msg' => 'Added to your cart 🛒', 'count' => cart_count($pdo)]);
