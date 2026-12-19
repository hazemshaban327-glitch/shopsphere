<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$uid = $_SESSION['user_id']; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'details') {                                   // UPDATE profile
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? ''); $address = trim($_POST['address'] ?? '');
        if (mb_strlen($name) < 3) $errors[] = 'Name must be at least 3 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,15}$/', $phone)) $errors[] = 'Enter a valid phone number.';
        if (!$errors) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?'); $dup->execute([$email, $uid]);
            if ($dup->fetch()) $errors[] = 'That email is used by another account.';
        }
        if (!$errors) {
            $pdo->prepare('UPDATE users SET name=?, email=?, phone=?, address=? WHERE id=?')
                ->execute([$name, $email, $phone ?: null, $address ?: null, $uid]);
            $_SESSION['name'] = $name;
            flash('success', 'Profile updated.'); redirect('/profile.php');
        }
    } elseif (($_POST['action'] ?? '') === 'password') {                            // change password
        $cur = $pdo->prepare('SELECT password FROM users WHERE id = ?'); $cur->execute([$uid]);
        if (!password_verify($_POST['current'] ?? '', $cur->fetchColumn())) $errors[] = 'Current password is incorrect.';
        if (strlen($_POST['new'] ?? '') < 6) $errors[] = 'New password must be at least 6 characters.';
        if (($_POST['new'] ?? '') !== ($_POST['confirm'] ?? '')) $errors[] = 'New passwords do not match.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password changed.'); redirect('/profile.php');
        }
    }
}
$st = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$uid]); $u = $st->fetch();
$orders = $pdo->prepare('SELECT COUNT(*), COALESCE(SUM(total),0) FROM orders WHERE user_id = ? AND status <> \'cancelled\'');
$orders->execute([$uid]); [$oc, $spent] = $orders->fetch(PDO::FETCH_NUM);

$pageTitle = 'My profile';
include __DIR__ . '/includes/header.php';
?>
<h1>My profile</h1>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<div class="stats" style="max-width:520px"><div class="stat"><span class="ico">📦</span><b><?= (int)$oc ?></b>Orders placed</div><div class="stat"><span class="ico">💳</span><b><?= money($spent) ?></b>Total spent</div></div>
<div class="two-col" style="grid-template-columns:1fr 1fr">
  <form method="post" class="form-box wide" data-validate novalidate>
    <h3>Personal details</h3><?= csrf_field() ?><input type="hidden" name="action" value="details">
    <label>Full name</label><input type="text" name="name" value="<?= e($u['name']) ?>" data-rule="required|min:3">
    <label>Email</label><input type="email" name="email" value="<?= e($u['email']) ?>" data-rule="required|email">
    <label>Phone</label><input type="text" name="phone" value="<?= e($u['phone']) ?>" data-rule="phone">
    <label>Delivery address</label><input type="text" name="address" value="<?= e($u['address']) ?>">
    <button class="btn">Save changes</button>
  </form>
  <form method="post" class="form-box wide" data-validate novalidate>
    <h3>Change password</h3><?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label>Current password</label><input type="password" name="current" data-rule="required">
    <label>New password</label><input type="password" name="new" id="newpass" data-rule="required|min:6">
    <label>Confirm new password</label><input type="password" name="confirm" data-rule="required|match:newpass">
    <button class="btn">Update password</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
