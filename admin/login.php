
<?php
require_once __DIR__ . '/../config.php';

// Already logged in? Verify the account and go to dashboard.
if (!empty($_SESSION['admin_id'])) {
    $stmt = $pdo->prepare(
        "SELECT admin_id FROM admins
         WHERE admin_id = ? AND status = 'active'
         LIMIT 1"
    );

    $stmt->execute([(int)$_SESSION['admin_id']]);

    if ($stmt->fetchColumn()) {
        redirect('dashboard.php');
    }

    unset($_SESSION['admin_id'], $_SESSION['admin_name']);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $password === ''
    ) {
        $error = 'Enter your valid admin email and password.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT admin_id, full_name, email, password_hash
             FROM admins
             WHERE LOWER(email) = ? AND status = 'active'
             LIMIT 1"
        );

        $stmt->execute([$email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $admin &&
            password_verify($password, $admin['password_hash'])
        ) {
            session_regenerate_id(true);

            $_SESSION['admin_id'] = (int)$admin['admin_id'];
            $_SESSION['admin_name'] = $admin['full_name'];

            unset($_SESSION['user_id'], $_SESSION['user_name']);

            // Audit failure should not prevent a valid login.
            try {
                audit(
                    'admin_login',
                    'Administrator signed in',
                    null,
                    (int)$admin['admin_id']
                );
            } catch (Throwable $e) {
                error_log('Admin login audit failed: ' . $e->getMessage());
            }

            redirect('dashboard.php');
        }

        $error = 'Invalid admin email or password.';
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Admin Login - Loyalty Rewards</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <link href="../assets/css/style.css" rel="stylesheet">
</head>

<body>

<div class="auth">

    <section class="auth-art">
        <div class="brand">
            <span class="brand-icon"><i class="bi bi-stars"></i></span>
            <span>LOYALTY<small>REWARDS CLUB</small></span>
        </div>

        <div>
            <div class="eyebrow">Administrator access</div>
            <h1>Manage your <span class="text-purple">loyalty rewards.</span></h1>
            <p>Manage customers, products, batches, QR codes, rewards and redemption requests.</p>
        </div>

        <small class="muted">© <?= date('Y') ?> Loyalty Rewards</small>
    </section>

    <section class="auth-form">
        <div class="auth-box">

            <div class="brand">
                <span class="brand-icon"><i class="bi bi-stars"></i></span>
                <span>LOYALTY<small>REWARDS CLUB</small></span>
            </div>

            <div class="eyebrow mt-4">Admin portal</div>
            <h2>Administrator login</h2>
            <p class="muted mb-4">Sign in using your administrator credentials.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php" autocomplete="on">
                <?= csrf_field() ?>

                <label class="form-label" for="email">Admin email address</label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    class="form-control mb-3"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    autocomplete="username"
                    required
                >

                <label class="form-label" for="password">Password</label>

                <div class="password-wrap mb-3">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Enter admin password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        data-toggle-password="password"
                        aria-label="Show password"
                    >
                        <i class="bi bi-eye"></i>
                    </button>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Admin Sign in
                </button>
            </form>

            <p class="muted text-center mt-4">
                <a href="../index.php" class="text-purple">
                    Back to customer login
                </a>
            </p>

        </div>
    </section>

</div>

<script src="../assets/js/app.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
