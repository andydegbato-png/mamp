<?php
// includes/config.php
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'EpcgMamprobi');  // Change to your database name
define('DB_USER', 'root');       // Change to your database user
define('DB_PASS', '');           // Change to your database password

define('SITE_NAME', 'Evangelical Presbyterian Church, Ghana - Mamprobi');
define('SITE_TAGLINE', 'Bringing Light To Where Theres Darkness');
define('SITE_DESCRIPTION', 'Faith Meets Service');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function generateReceiptNumber() {
    return 'RCP-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>