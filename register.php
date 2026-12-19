<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('/index.php');
$errors = []; $name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? ''; $confirm = $_POST['confirm'] ?? '';
    if (mb_strlen($name) < 3) $errors[] = 'Name must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pass !== $confirm) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?'); $st->execute([$email]);
        if ($st->fetch()) $errors[] = 'This email is already registered.';
    }
    if (!$errors) {
        $pdo->prepare('INSERT INTO users (name,email,password) VALUES (?,?,?)')
            ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        flash('success', 'Account created successfully. Please log in.');
        redirect('/login.php');
    }
}
$pageTitle = 'Sign up';
include __DIR__ . '/includes/header.php';
?>
<div class="form-box">
  <h1>Create your account</h1><p class="muted">Join ShopSphere to save favourites and track orders.</p>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" data-validate novalidate>
    <?= csrf_field() ?>
    <label>Full name</label><input type="text" name="name" value="<?= e($name) ?>" data-rule="required|min:3">
    <label>Email</label><input type="email" name="email" value="<?= e($email) ?>" data-rule="required|email">
    <label>Password</label><input type="password" name="password" id="password" data-rule="required|min:6">
    <label>Confirm password</label><input type="password" name="confirm" data-rule="required|match:password">
    <button class="btn btn-block">Create account</button>
  </form>
  <p class="muted" style="text-align:center;margin-bottom:0">Already registered? <a href="login.php" style="color:var(--primary)">Log in</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
