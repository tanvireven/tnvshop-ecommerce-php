<?php
// ==========================================================
// TNVShop - Database Configuration & Global Constants
// ==========================================================

// Start session once across the entire application
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Default configuration (Local XAMPP)
$config = [
    'site_name'       => 'TNVShop',
    'base_url'        => '/tnvshop', // Set to '' (empty string) on a live root domain
    'currency_symbol' => '৳',
    'db_host'         => getenv('DB_HOST') ?: '127.0.0.1',
    'db_port'         => getenv('DB_PORT') ?: '3306',
    'db_name'         => getenv('DB_NAME') ?: 'tnvshop_db',
    'db_user'         => getenv('DB_USER') ?: 'root',
    'db_pass'         => getenv('DB_PASS') ?: '',
    'db_charset'      => 'utf8mb4',
];

// Optional production override file (excluded from Git via .gitignore)
$envFile = __DIR__ . '/env.php';
if (file_exists($envFile)) {
    $customConfig = require $envFile;
    if (is_array($customConfig)) {
        $config = array_merge($config, $customConfig);
    }
}

// Project-wide constants
define('SITE_NAME', $config['site_name']);
define('BASE_URL', rtrim($config['base_url'], '/'));
define('ROOT_PATH', dirname(__DIR__));
define('CURRENCY_SYMBOL', $config['currency_symbol']);

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $config['db_host'],
    $config['db_port'],
    $config['db_name'],
    $config['db_charset']
);

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], $options);
} catch (PDOException $e) {
    die('Database connection failed. Please verify your database credentials and server status.');
}