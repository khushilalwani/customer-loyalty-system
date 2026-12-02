
<?php

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_POST['csrf'] ?? '';

        if (
            !is_string($sent) ||
            !hash_equals($_SESSION['csrf'] ?? '', $sent)
        ) {
            http_response_code(419);
            exit('Invalid or expired form token. Refresh and try again.');
        }
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = [$type, $message];
}

function show_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        [$type, $message] = $_SESSION['flash'];
        unset($_SESSION['flash']);

        echo '<div class="alert alert-' . e($type) .
            ' alert-dismissible fade show">' .
            e($message) .
            '<button class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// Customer authentication.
function customer(): array
{
    global $pdo;

    $userId = filter_var(
        $_SESSION['user_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$userId || $userId < 1) {
        unset($_SESSION['user_id'], $_SESSION['user_name']);
        redirect('../index.php');
    }

    $stmt = $pdo->prepare(
        "SELECT * FROM users
         WHERE user_id = ? AND account_status = 'active'
         LIMIT 1"
    );

    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['user_name']);
        session_regenerate_id(true);
        redirect('../index.php');
    }

    return $user;
}

// Admin authentication.
function admin_user(): array
{
    global $pdo;

    $adminId = filter_var(
        $_SESSION['admin_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$adminId || $adminId < 1) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name']);
        redirect('login.php');
    }

    $stmt = $pdo->prepare(
        "SELECT * FROM admins
         WHERE admin_id = ? AND status = 'active'
         LIMIT 1"
    );

    $stmt->execute([$adminId]);
    $admin = $stmt->fetch();

    if (!$admin) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name']);
        session_regenerate_id(true);
        redirect('login.php');
    }

    return $admin;
}

function points_balance(int $userId): int
{
    global $pdo;

    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(points), 0)
         FROM reward_transactions
         WHERE user_id = ?'
    );

    $stmt->execute([$userId]);

    return (int)$stmt->fetchColumn();
}

function audit(
    string $action,
    string $description = '',
    ?int $userId = null,
    ?int $adminId = null,
    string $status = 'success'
): void {
    global $pdo;

    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs
        (user_id, admin_id, action, description, ip_address, status)
        VALUES (?, ?, ?, ?, ?, ?)'
    );

    $stmt->execute([
        $userId,
        $adminId,
        $action,
        $description,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $status
    ]);
}

function hmac_code(string $code): string
{
    return hash_hmac(
        'sha256',
        strtoupper(trim($code)),
        CODE_HMAC_SECRET
    );
}

function make_reference(): string
{
    return 'LR-' . strtoupper(bin2hex(random_bytes(5)));
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('dashboard.php');
    }

    verify_csrf();
}

function page_start(
    string $title,
    string $panel,
    string $active
): void {
    $GLOBALS['pageTitle'] = $title;
    $GLOBALS['panel'] = $panel;
    $GLOBALS['active'] = $active;

    include __DIR__ . '/head.php';
    include __DIR__ . '/header.php';

    show_flash();
}

function page_end(): void
{
    include __DIR__ . '/footer.php';
}

function admin_nav_link(
    string $name,
    string $file,
    string $active
): string {
    return '<a class="nav-link ' .
        ($active === $file ? 'active' : '') .
        '" href="' . e($file) . '">' .
        e($name) .
        '</a>';
}

function status_badge(string $status): string
{
    $class = in_array(
        $status,
        ['active', 'available', 'approved', 'delivered', 'success'],
        true
    ) ? 'green' : (
        in_array(
            $status,
            ['requested', 'processing', 'pending', 'inactive'],
            true
        ) ? 'orange' : 'purple'
    );

    return '<span class="badge-soft ' . $class . '">' .
        e(ucfirst($status)) .
        '</span>';
}
