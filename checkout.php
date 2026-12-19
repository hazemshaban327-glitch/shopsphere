<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$uid = $_SESSION['user_id'];

$st = $pdo->prepare('SELECT ci.product_id, ci.quantity, p.name, p.price, p.stock FROM cart_items ci
                     JOIN products p ON p.id = ci.product_id WHERE ci.user_id = ?');
$st->execute([$uid]);
$items = $st->fetchAll();
if (!$items) { flash('error', 'Your cart is empty.'); redirect('/cart.php'); }
$subtotal = 0; foreach ($items as $i) $subtotal += $i['price'] * $i['quantity'];
$shipping = shipping_cost($subtotal); $total = $subtotal + $shipping;

$me = $pdo->prepare('SELECT phone, address FROM users WHERE id = ?'); $me->execute([$uid]); $me = $me->fetch();
$address = $_POST['address'] ?? $me['address'] ?? ''; $phone = $_POST['phone'] ?? $me['phone'] ?? '';
$payment = $_POST['payment'] ?? 'cod';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $address = trim($address); $phone = trim($phone);
    if (mb_strlen($address) < 8) $errors[] = 'Please enter your full delivery address.';
    if (!preg_match('/^[0-9+\-\s]{8,15}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (!in_array($payment, ['cod', 'card'], true)) $errors[] = 'Choose a payment method.';
    foreach ($items as $i) if ($i['quantity'] > $i['stock']) $errors[] = $i['name'] . ' has only ' . $i['stock'] . ' left in stock.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();                                     // all-or-nothing
            $pdo->prepare('INSERT INTO orders (user_id,subtotal,shipping,total,payment_method,address,phone) VALUES (?,?,?,?,?,?,?)')
                ->execute([$uid, $subtotal, $shipping, $total, $payment, $address, $phone]);
            $orderId = $pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO order_items (order_id,product_id,quantity,price) VALUES (?,?,?,?)');
            $upd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($items as $i) {
                $ins->execute([$orderId, $i['product_id'], $i['quantity'], $i['price']]);
                $upd->execute([$i['quantity'], $i['product_id'], $i['quantity']]);
                if ($upd->rowCount() === 0) throw new Exception('Stock just changed for ' . $i['name']);
            }
            $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$uid]);
            $pdo->prepare('UPDATE users SET phone = ?, address = ? WHERE id = ?')->execute([$phone, $address, $uid]);
            $pdo->commit();
            flash('success', '🎉 Order #' . $orderId . ' placed successfully! Thank you for shopping with us.');
            redirect('/orders.php');
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Could not place your order: ' . $ex->getMessage();
        }
    }
}
$pageTitle = 'Checkout';
include __DIR__ . '/includes/header.php';
?>
<h1>Checkout</h1>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<div class="two-col">
  <form method="post" class="panel" data-validate novalidate>
    <?= csrf_field() ?>
    <h3>📍 Delivery details</h3>
    <label>Delivery address</label><input type="text" name="address" value="<?= e($address) ?>" data-rule="required|min:8" placeholder="Street, building, city">
    <label>Phone number</label><input type="text" name="phone" value="<?= e($phone) ?>" data-rule="required|phone" placeholder="01xxxxxxxxx">
    <h3 style="margin-top:24px">💳 Payment method</h3>
    <label class="radio-card"><input type="radio" name="payment" value="cod" <?= $payment === 'cod' ? 'checked' : '' ?>> 💵 Cash on delivery</label>
    <label class="radio-card"><input type="radio" name="payment" value="card" <?= $payment === 'card' ? 'checked' : '' ?>> 💳 Credit / debit card <small class="muted">(demo – no real payment)</small></label>
    <button class="btn btn-block">Place order · <?= money($total) ?></button>
  </form>
  <div class="panel"><h3>Order summary</h3>
    <?php foreach ($items as $i): ?><div class="sum-row"><span><?= e($i['name']) ?> × <?= $i['quantity'] ?></span><span><?= money($i['price'] * $i['quantity']) ?></span></div><?php endforeach; ?>
    <div class="sum-row" style="border-top:1px solid var(--border);margin-top:8px"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
    <div class="sum-row"><span>Shipping</span><span><?= $shipping ? money($shipping) : 'Free' ?></span></div>
    <div class="sum-row total"><span>Total</span><span><?= money($total) ?></span></div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
