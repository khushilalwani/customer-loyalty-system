
<?php
require_once __DIR__ . '/../config.php';

$u = customer();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['full_name'] ?? '');
    $phone = preg_replace('/\D/', '', trim($_POST['phone'] ?? ''));
    $pw = $_POST['new_password'] ?? '';

    if ($name === '') {
        $error = 'Name is required.';
    } elseif (strlen($name) > 100) {
        $error = 'Name cannot exceed 100 characters.';
    } elseif ($phone !== '' && strlen($phone) !== 10) {
        $error = 'Phone number must contain exactly 10 digits.';
    } elseif ($pw !== '' && strlen($pw) < 8) {
        $error = 'New password must be at least 8 characters.';
    } else {
        try {
            // Check whether the phone number is already used by another user.
            if ($phone !== '') {
                $check = $pdo->prepare(
                    'SELECT user_id FROM users
                     WHERE phone = ? AND user_id != ?
                     LIMIT 1'
                );
                $check->execute([$phone, $u['user_id']]);

                if ($check->fetch()) {
                    throw new RuntimeException(
                        'This phone number is already registered.'
                    );
                }
            }

            // Update password only if a new password was entered.
            if ($pw !== '') {
                $stmt = $pdo->prepare(
                    'UPDATE users
                     SET full_name = ?, phone = ?, password_hash = ?
                     WHERE user_id = ?'
                );

                $stmt->execute([
                    $name,
                    $phone !== '' ? $phone : null,
                    password_hash($pw, PASSWORD_DEFAULT),
                    $u['user_id']
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE users
                     SET full_name = ?, phone = ?
                     WHERE user_id = ?'
                );

                $stmt->execute([
                    $name,
                    $phone !== '' ? $phone : null,
                    $u['user_id']
                ]);
            }

            // Update the session name.
            $_SESSION['user_name'] = $name;

            flash('success', 'Profile updated successfully.');
            redirect('profile.php');
            exit;

        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

page_start('My profile', 'customer', 'profile');
?>

<div class="dark-card p-4" style="max-width:700px">

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>

        <!-- Full Name -->
        <label class="form-label">Full name</label>
        <input
            type="text"
            class="form-control mb-3"
            name="full_name"
            value="<?= e($u['full_name']) ?>"
            maxlength="100"
            required
        >

        <!-- Email -->
        <label class="form-label">Email</label>
        <input
            type="email"
            class="form-control mb-3"
            value="<?= e($u['email']) ?>"
            disabled
        >

        <!-- Phone -->
        <label class="form-label">Phone number</label>
        <input
            type="tel"
            class="form-control mb-3"
            name="phone"
            value="<?= e($u['phone'] ?? '') ?>"
            maxlength="10"
            minlength="10"
            inputmode="numeric"
            pattern="[0-9]{10}"
            placeholder="Enter 10-digit phone number"
        >

        <!-- New Password -->
        <label class="form-label">
            New password
            <small class="text-secondary">
                (Leave blank to keep your current password)
            </small>
        </label>

        <div class="password-wrap mb-3">
            <input
                type="password"
                class="form-control"
                name="new_password"
                id="new_password"
                minlength="8"
                placeholder="Enter new password"
                autocomplete="new-password"
            >

            <button
                type="button"
                class="password-toggle"
                data-toggle-password="new_password"
                aria-label="Show password"
            >
                <i class="bi bi-eye"></i>
            </button>
        </div>

        <button type="submit" class="btn btn-primary">
            Save changes
        </button>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const phoneInput = document.querySelector('input[name="phone"]');

    if (phoneInput) {
        phoneInput.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 10);
        });
    }
});
</script>

<?php page_end(); ?>
