
<?php
require_once __DIR__ . '/../config.php';

if (!empty($_SESSION['admin_id'])) {
    try {
        audit(
            'admin_logout',
            'Administrator signed out',
            null,
            (int)$_SESSION['admin_id']
        );
    } catch (Throwable $e) {
        error_log('Admin logout audit failed: ' . $e->getMessage());
    }
}

unset($_SESSION['admin_id'], $_SESSION['admin_name']);

session_regenerate_id(true);

redirect('login.php');
