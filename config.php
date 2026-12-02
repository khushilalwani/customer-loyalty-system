
<?php

// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'customer_loyalty_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Security secret
define(
    'CODE_HMAC_SECRET',
    getenv('LOYALTY_CODE_HMAC_SECRET')
        ?: 'CHANGE_THIS_TO_A_LONG_RANDOM_SECRET_BEFORE_PRODUCTION_9f6b1a2c'
);

// Start shared session
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('loyalty_session');

    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);

    session_start();
}

// PDO options
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

// Database connection
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST .
        ';dbname=' . DB_NAME .
        ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        $options
    );

} catch (PDOException $e) {

    error_log('Database connection failed: ' . $e->getMessage());

    http_response_code(500);

    exit(
        'Database connection failed. '
        . 'Check your database settings and make sure MySQL is running.'
    );
}

// Include common functions
require_once __DIR__ . '/includes/functions.php';
