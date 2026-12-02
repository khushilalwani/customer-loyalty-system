
<?php
require_once __DIR__ . '/config.php';

/*
 * Customer sign-in:
 * - Customer must already exist in the users table.
 * - Password must match the stored password_hash.
 * - Only active accounts can sign in.
 * - No demo/default customer login.
 */

// Check whether an existing session belongs to an active customer.
if (!empty($_SESSION['user_id'])) {
    $check = $pdo->prepare(
        "SELECT user_id
         FROM users
         WHERE user_id = ? AND account_status = 'active'
         LIMIT 1"
    );

    $check->execute([(int) $_SESSION['user_id']]);

    // Corrected typo: $check instead of $checAk.
    if ($check->fetchColumn()) {
        redirect('customer/dashboard.php');
        exit;
    }

    unset($_SESSION['user_id'], $_SESSION['user_name']);
}

$error = '';
$notice = '';

if (!empty($_SESSION['login_notice'])) {
    $notice = (string) $_SESSION['login_notice'];
    unset($_SESSION['login_notice']);
}

// Handle customer login.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (
        $email === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $password === ''
    ) {
        $error = 'Enter your registered email address and password.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT user_id, full_name, password_hash
             FROM users
             WHERE email = ? AND account_status = 'active'
             LIMIT 1"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Verify registered customer and password.
        if ($user && password_verify($password, $user['password_hash'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['user_name'] = $user['full_name'];

            unset($_SESSION['admin_id'], $_SESSION['admin_name']);

            audit(
                'customer_login',
                'Customer signed in',
                (int) $user['user_id']
            );

            redirect('customer/dashboard.php');
            exit;
        }

        $error = 'Account not found or email/password is incorrect. Please register first.';
    }
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Loyalty Rewards - Sign in</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>

<body>

<div class="auth">

    <!-- LEFT SIDE -->
    <section class="auth-art">

        <div class="brand">
            <span class="brand-icon">
                <i class="bi bi-stars"></i>
            </span>

            <span>
                LOYALTY
                <small>REWARDS CLUB</small>
            </span>
        </div>

        <div>
            <div class="eyebrow">
                A little reward goes a long way
            </div>

            <h1>
                Every purchase brings you
                <span class="text-purple">closer to more.</span>
            </h1>

            <p>
                Sign in to scan product codes, collect points and unlock rewards.
            </p>
        </div>

        <small class="muted">
            © <?= date('Y') ?> Loyalty Rewards
        </small>

    </section>


    <!-- RIGHT SIDE -->
    <section class="auth-form">

        <div class="auth-box">

            <div class="brand">
                <span class="brand-icon">
                    <i class="bi bi-stars"></i>
                </span>

                <span>
                    LOYALTY
                    <small>REWARDS CLUB</small>
                </span>
            </div>

            <div class="eyebrow mt-4">
                Welcome back
            </div>

            <h2>Sign in to your account</h2>

            <p class="muted mb-4">
                Use the email and password you registered with.
            </p>


            <!-- Success Message -->
            <?php if ($notice): ?>
                <div class="alert alert-success">
                    <?= e($notice) ?>
                </div>
            <?php endif; ?>


            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>


            <!-- LOGIN FORM -->
            <form method="post" action="index.php" autocomplete="on">

                <?= csrf_field() ?>

                <!-- Email -->
                <label class="form-label" for="email">
                    Email address
                </label>

                <input
                    id="email"
                    type="email"
                    name="email"
                    class="form-control mb-3"
                    autocomplete="username"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    required
                >


                <!-- Password -->
                <label class="form-label" for="password">
                    Password
                </label>

                <div class="password-wrap mb-3">

                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control"
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        required
                    >

                    <!-- Eye Toggle -->
                    <button
                        type="button"
                        class="password-toggle"
                        data-toggle-password="password"
                        aria-label="Show password"
                    >
                        <i class="bi bi-eye"></i>
                    </button>

                </div>


                <!-- Submit -->
                <button type="submit" class="btn btn-primary w-100">
                    Sign in
                </button>

            </form>


            <!-- Register Link -->
            <p class="muted text-center mt-4">
                New to rewards?

                <a href="customer/register.php" class="text-purple">
                    Create an account
                </a>
            </p>


            <!-- Admin Login -->
            <div class="text-center border-top border-secondary pt-3">
                <a href="admin/login.php" class="muted small">
                    Admin portal ↗
                </a>
            </div>

        </div>

    </section>

</div>


<!-- Custom JavaScript -->
<script src="assets/js/app.js"></script>

<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
