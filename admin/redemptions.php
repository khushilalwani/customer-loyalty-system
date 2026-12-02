
<?php
require_once __DIR__ . '/../config.php';

$admin = admin_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    $allowed = [
        'approved',
        'processing',
        'delivered',
        'rejected',
        'cancelled'
    ];

    try {
        if (!in_array($newStatus, $allowed, true)) {
            throw new RuntimeException('Invalid status.');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT * FROM redemptions
             WHERE redemption_id = ? FOR UPDATE"
        );
        $stmt->execute([$id]);
        $redemption = $stmt->fetch();

        if (!$redemption) {
            throw new RuntimeException('Redemption not found.');
        }

        $oldStatus = $redemption['status'];

        if (in_array($oldStatus, ['rejected', 'cancelled', 'delivered'], true)) {
            throw new RuntimeException('This redemption is already closed.');
        }

        // Refund points and restore stock only when rejecting/cancelling.
        if (in_array($newStatus, ['rejected', 'cancelled'], true)) {
            $stmt = $pdo->prepare(
                "INSERT INTO reward_transactions
                (user_id, redemption_id, transaction_type, points, description)
                VALUES (?, ?, 'refund', ?, ?)"
            );

            $stmt->execute([
                $redemption['user_id'],
                $id,
                (int)$redemption['points_used'],
                'Refund for ' . $redemption['redemption_code']
            ]);

            $stmt = $pdo->prepare(
                "UPDATE rewards
                 SET stock_quantity = stock_quantity + 1
                 WHERE reward_id = ?"
            );
            $stmt->execute([$redemption['reward_id']]);
        }

        $notes = trim($_POST['admin_notes'] ?? '');

        if ($newStatus === 'delivered') {
            $notes = 'Your reward is collected! ' . $notes;
        }

        $stmt = $pdo->prepare(
            "UPDATE redemptions
             SET status = ?, admin_id = ?, admin_notes = ?
             WHERE redemption_id = ?"
        );

        $stmt->execute([
            $newStatus,
            $admin['admin_id'],
            $notes ?: null,
            $id
        ]);

        audit(
            'redemption_status_changed',
            $redemption['redemption_code'] . ' => ' . $newStatus,
            null,
            (int)$admin['admin_id']
        );

        $pdo->commit();

        flash(
            'success',
            $newStatus === 'delivered'
                ? 'Reward marked as collected. Customer can now see the collection message.'
                : 'Redemption status updated successfully.'
        );

        redirect('redemptions.php');

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $e->getMessage();
    }
}

$rows = $pdo->query(
    "SELECT r.*, u.full_name, u.email, u.phone,
            rw.reward_name
     FROM redemptions r
     JOIN users u ON u.user_id = r.user_id
     JOIN rewards rw ON rw.reward_id = r.reward_id
     ORDER BY r.requested_at DESC"
)->fetchAll();

page_start('Redemptions', 'admin', 'redemptions');
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="dark-card">
    <div class="panel-head">
        <h5>Customer Reward Requests</h5>
        <span class="muted"><?= count($rows) ?> records</span>
    </div>

    <div class="table-wrap">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Customer</th>
                    <th>Reward</th>
                    <th>Points</th>
                    <th>Status</th>
                    <th>Update</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['redemption_code']) ?></td>

                    <td>
                        <?= e($row['full_name']) ?>
                        <small class="d-block muted">
                            <?= e($row['email']) ?>
                        </small>
                        <small class="d-block muted">
                            <?= e($row['phone'] ?: '-') ?>
                        </small>
                    </td>

                    <td><?= e($row['reward_name']) ?></td>

                    <td>
                        <?= number_format((int)$row['points_used']) ?>
                    </td>

                    <td>
                        <?= status_badge($row['status']) ?>

                        <?php if ($row['status'] === 'delivered'): ?>
                            <small class="d-block text-success mt-1">
                                Your reward is collected!
                            </small>
                        <?php endif; ?>
                    </td>

                    <td>
                        <form method="POST" class="d-flex flex-column gap-2">
                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int)$row['redemption_id'] ?>"
                            >

                            <select class="form-select form-select-sm" name="status">
                                <?php foreach ($allowed as $status): ?>
                                    <option
                                        value="<?= e($status) ?>"
                                        <?= $row['status'] === $status ? 'selected' : '' ?>
                                    >
                                        <?= e(ucfirst($status)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <input
                                type="text"
                                name="admin_notes"
                                class="form-control form-control-sm"
                                placeholder="Admin note"
                            >

                            <button class="btn btn-primary btn-sm">
                                Update
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$rows): ?>
                <tr>
                    <td colspan="6">No reward requests yet.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_end(); ?>
