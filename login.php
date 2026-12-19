<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('/index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // basic brute-force protection: max 5 failed attempts, then wait 60 seconds
    if (($_SESSION['fails'] ?? 0) >= 5 && time() - ($_SESSION['fail_time'] ?? 0) < 60) {
        $error = 'Too many failed attempts. Please wait a minute and try again.';
    } else {
        $email = trim($_POST['email'] ?? ''); $pass = $_POST['password'] ?? '';
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?'); $st->execute([$email]);
        $user = $st->fetch();
        if ($user && password_verify($pass, $user['password'])) {
            session_regenerate_id(true);                         // prevents session fixation
            $_SESSION = ['user_id' => $user['id'], 'name' => $user['name'], 'role' => $user['role']];
            flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect($user['role'] === 'admin' ? '/admin/index.php' : '/index.php');
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1; $_SESSION['fail_time'] = time();
        $error = 'Wrong email or password.';
    }
}
$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>
<div class="form-box">
  <h1>Welcome back 👋</h1><p class="muted">Log in to continue shopping.</p>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" data-validate novalidate>
    <?= csrf_field() ?>
    <label>Email</label><input type="email" name="email" data-rule="required|email">
    <label>Password</label><input type="password" name="password" data-rule="required">
    <button class="btn btn-block">Log in</button>
  </form>
  <p class="muted" style="text-align:center;margin-bottom:0">New here? <a href="register.php" style="color:var(--primary)">Create an account</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
