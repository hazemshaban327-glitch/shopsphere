<?php
// Run ONCE after importing schema.sql. Creates the admin + demo accounts (hashed passwords) and sample reviews.
require_once __DIR__ . '/includes/functions.php';

$accounts = [
    ['Admin',        'admin@shopsphere.com', 'Admin@123', 'admin'],
    ['Sara Ahmed',   'sara@shopsphere.com',  'Demo@123',  'customer'],
    ['Omar Hassan',  'omar@shopsphere.com',  'Demo@123',  'customer'],
    ['Mona Ibrahim', 'mona@shopsphere.com',  'Demo@123',  'customer'],
];
$check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$ins   = $pdo->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)');
foreach ($accounts as $a) {
    $check->execute([$a[1]]);
    if (!$check->fetch()) $ins->execute([$a[0], $a[1], password_hash($a[2], PASSWORD_DEFAULT), $a[3]]);
}
if ((int)$pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn() === 0) {
    $uid = $pdo->query("SELECT id FROM users WHERE role='customer' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
    $rev = $pdo->prepare('INSERT IGNORE INTO reviews (product_id,user_id,rating,comment) VALUES (?,?,?,?)');
    $samples = [
        [1,0,5,'Amazing sound and the noise cancelling really works.'], [1,1,4,'Very comfortable, battery lasts for days.'],
        [2,0,4,'Great watch for the price.'], [2,2,5,'Accurate tracking and a beautiful screen.'],
        [3,1,5,'Charged my phone four times on one charge!'], [5,2,4,'Nice fit and good quality denim.'],
        [6,0,5,'Super light, perfect for running.'], [6,1,4,'Comfortable but runs slightly small.'],
        [11,2,5,'Perfect for beginners, clear examples.'], [12,0,5,'A must-read for every developer.'],
        [8,1,3,'Pretty mugs but a little small.'],
    ];
    foreach ($samples as $s) $rev->execute([$s[0], $uid[$s[1]], $s[2], $s[3]]);
}
?>
<!DOCTYPE html><meta charset="utf-8"><title>Install</title>
<body style="font-family:system-ui;max-width:560px;margin:60px auto;line-height:1.6">
<h2>✅ ShopSphere installed</h2>
<p><b>Admin:</b> admin@shopsphere.com / Admin@123<br><b>Customer:</b> sara@shopsphere.com / Demo@123</p>
<p style="color:#b91c1c"><b>Now delete install.php</b> from the project folder.</p>
<p><a href="index.php">Go to the shop →</a></p>
