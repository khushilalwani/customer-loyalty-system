
<?php

require_once __DIR__ . '/../config.php';

// If customer is already logged in, redirect to dashboard.
if (!empty($_SESSION['user_id'])) {

    $check = $pdo->prepare(
        "SELECT user_id
         FROM users
         WHERE user_id = ?
         AND account_status = 'active'
         LIMIT 1"
    );

    $check->execute([(int)$_SESSION['user_id']]);

    if ($check->fetchColumn()) {
        redirect('dashboard.php');
        exit;
    }

    unset($_SESSION['user_id'], $_SESSION['user_name']);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    // Get form values.
    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    // Validate name.
    if (
        $name === '' ||
        mb_strlen($name) > 100
    ) {
        $error = 'Please enter a valid full name.';
    }

    // Validate email.
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Please enter a valid email address.';

    }

    // Phone is optional, but if entered it must be exactly 10 digits.
    elseif (
        $phone !== '' &&
        !preg_match('/^[0-9]{10}$/', $phone)
    ) {

        $error = 'Phone number must contain exactly 10 digits.';

    }

    // Validate password.
    elseif (strlen($password) < 8) {

        $error = 'Password must contain at least 8 characters.';

    }

    else {

        try {

            // Check duplicate email.
            $stmt = $pdo->prepare(
                "SELECT user_id
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->execute([$email]);

            if ($stmt->fetchColumn()) {

                $error = 'This email address is already registered.';

            } else {

                // Check duplicate phone only when provided.
                if ($phone !== '') {

                    $stmt = $pdo->prepare(
                        "SELECT user_id
                         FROM users
                         WHERE phone = ?
                         LIMIT 1"
                    );

                    $stmt->execute([$phone]);

                    if ($stmt->fetchColumn()) {
                        $error = 'This phone number is already registered.';
                    }
                }

                // Create customer account.
                if ($error === '') {

                    $passwordHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $pdo->prepare(
                        "INSERT INTO users
                        (
                            full_name,
                            email,
                            phone,
                            password_hash,
                            email_verified,
                            account_status
                        )
                        VALUES (?, ?, ?, ?, 1, 'active')"
                    );

                    $stmt->execute([
                        $name,
                        $email,
                        $phone !== '' ? $phone : null,
                        $passwordHash
                    ]);

                    $newUserId = (int)$pdo->lastInsertId();

                    // Record registration activity.
                    audit(
                        'customer_registered',
                        'New customer account created',
                        $newUserId
                    );

                    // Do not automatically log in after registration.
                    unset(
                        $_SESSION['user_id'],
                        $_SESSION['user_name']
                    );

                    $_SESSION['login_notice'] =
                        'Your account has been created successfully. Please sign in using your registered email and password.';

                    redirect('../index.php');
                    exit;
                }
            }

        } catch (PDOException $exception) {

            error_log(
                'Customer registration error: ' .
                $exception->getMessage()
            );

            if ($exception->getCode() === '23000') {

                $error = 'This email address or phone number is already registered.';

            } else {

                $error = 'Unable to create your account. Please try again.';

            }
        }
    }
}
?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Create Customer Account</title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <!-- Project CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">

</head>

<body>

<div class="auth">

    <!-- Left Section -->
    <section class="auth-art">

        <h1>Join the Rewards Club.</h1>

        <p>
            Create your account and start earning loyalty points
            whenever you purchase participating products.
        </p>

    </section>


    <!-- Registration Form -->
    <section class="auth-form">

        <div class="auth-box">

            <h2>Create Account</h2>

            <p class="muted">
                Register to become a member of our customer loyalty programme.
            </p>


            <!-- Error Message -->
            <?php if ($error !== ''): ?>

                <div class="alert alert-danger">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>


            <form
                method="POST"
                action="register.php"
                autocomplete="on"
            >

                <?= csrf_field() ?>


                <!-- Full Name -->
                <label
                    class="form-label"
                    for="full_name"
                >
                    Full Name
                </label>

                <input
                    id="full_name"
                    class="form-control mb-3"
                    type="text"
                    name="full_name"
                    placeholder="Enter your full name"
                    maxlength="100"
                    value="<?= e($_POST['full_name'] ?? '') ?>"
                    autocomplete="name"
                    required
                >


                <!-- Email -->
                <label
                    class="form-label"
                    for="email"
                >
                    Email Address
                </label>

                <input
                    id="email"
                    class="form-control mb-3"
                    type="email"
                    name="email"
                    placeholder="Enter your email"
                    maxlength="150"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    autocomplete="email"
                    required
                >


                <!-- Phone -->
                <label
                    class="form-label"
                    for="phone"
                >
                    Phone Number
                </label>

                <input
                    id="phone"
                    class="form-control mb-3"
                    type="tel"
                    name="phone"
                    placeholder="Enter 10-digit mobile number"
                    inputmode="numeric"
                    pattern="[0-9]{10}"
                    minlength="10"
                    maxlength="10"
                    value="<?= e($_POST['phone'] ?? '') ?>"
                    autocomplete="tel"
                >

                <small class="muted d-block mb-3">
                    Enter exactly 10 digits. Phone number is optional.
                </small>


                <!-- Password -->
                <label
                    class="form-label"
                    for="password"
                >
                    Password
                </label>

                <div class="password-wrap mb-2">

                    <input
                        id="password"
                        class="form-control"
                        type="password"
                        name="password"
                        placeholder="Minimum 8 characters"
                        minlength="8"
                        autocomplete="new-password"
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

                <small class="muted d-block mb-3">
                    Password must contain at least 8 characters.
                </small>


                <!-- Submit -->
                <button
                    type="submit"
                    class="btn btn-primary w-100"
                >
                    Create Account
                </button>

            </form>


            <!-- Login Link -->
            <p class="mt-3 text-center">

                Already registered?

                <a href="../index.php">
                    Sign in
                </a>

            </p>

        </div>

    </section>

</div>


<!-- Project JavaScript -->
<script src="../assets/js/app.js"></script>

<script>

// Allow only numeric digits and maximum 10 digits.
const phoneInput = document.getElementById('phone');

phoneInput.addEventListener('input', function () {

    this.value = this.value
        .replace(/[^0-9]/g, '')
        .slice(0, 10);

});

</script>

</body>
</html>
