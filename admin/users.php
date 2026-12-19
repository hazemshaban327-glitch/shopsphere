<?php
$pageTitle = 'Users'; $adminPage = 'users';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if ($id === (int)$_SESSION['user_id']) flash('error', 'You cannot change your own account here.');
    elseif (($_POST['action'] ?? '') === 'role') {                                           // UPDATE role
        $pdo->prepare("UPDATE users SET role = IF(role = 'admin','customer','admin') WHERE id = ?")->execute([$id]); flash('success', 'Role updated.');
    } elseif (($_POST['action'] ?? '') === 'delete') {                                       // DELETE
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]); flash('success', 'User deleted.');
    }
    redirect('/admin/users.php');
}
$users = $pdo->query('SELECT u.id,u.name,u.email,u.role,u.created_at,(SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders FROM users u ORDER BY u.id')->fetchAll();
require __DIR__ . '/_top.php';
?>
<h1>Users</h1>
<div class="table-wrap"><table><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Orders</th><th>Joined</th><th></th></tr>
<?php foreach ($users as $u): $self = (int)$u['id'] === (int)$_SESSION['user_id']; ?>
<tr><td><?= $u['id'] ?></td><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><span class="badge <?= $u['role'] === 'admin' ? 'shipped' : '' ?>"><?= e($u['role']) ?></span></td><td><?= $u['orders'] ?></td><td><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
<td><?php if (!$self): ?><div class="actions">
<form method="post" data-confirm="Change this user's role?"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-ghost"><?= $u['role'] === 'admin' ? 'Make customer' : 'Make admin' ?></button></form>
<form method="post" data-confirm="Delete this user and all their data?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form></div><?php else: ?><small class="muted">You</small><?php endif; ?></td></tr>
<?php endforeach; ?></table></div>
<?php require __DIR__ . '/_bottom.php'; ?>
