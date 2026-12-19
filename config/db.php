<?php
// ---- Database connection (PDO) -------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'shopsphere');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Application settings ------------------------------------------------------
define('APP_NAME', 'ShopSphere');
define('BASE_URL', '/shopsphere');                 // folder name inside htdocs ('' if using php -S)
define('UPLOAD_DIR', __DIR__ . '/../uploads/products/');
define('UPLOAD_URL', BASE_URL . '/uploads/products/');
define('PER_PAGE', 8);                             // products per page
define('FREE_SHIPPING', 50);                       // free shipping above this subtotal
define('SHIPPING_FEE', 5);

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real server-side prepared statements
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Is MySQL running and did you import database/schema.sql?');
}
