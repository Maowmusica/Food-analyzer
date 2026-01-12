<?php
// Database configuration
define('DB_HOST', 'db.fr-pari1.bengt.wasmernet.com');
define('DB_PORT', 10272);
define('DB_USER', 'f0eb797771b18000dfd4f6164ed9');
define('DB_PASS', '0693f0eb-7977-73b2-8000-39d44dfedd6a');
define('DB_NAME', 'database22');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>