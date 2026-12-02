
<?php
require_once __DIR__ . '/../config.php';

$user = customer();
$balance = points_balance((int)$user['user_id']);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $rewardId = (int)($_POST['reward_id'] ?? 0);
    $address = trim($_POST['delivery_address'] ?? '');

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT * FROM rewards
             WHERE reward_id = ?
             AND status = 'available'
             AND stock_quantity > 0
             FOR UPDATE"
        );

        $stmt->execute([$rewardId]);
        $reward = $stmt->fetch();

        if (!$reward) {
            throw new RuntimeException('This gift is currently unavailable.');
        }

        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(points), 0)
             FROM reward_transactions
             WHERE user_id = ?"
        );

        $stmt->execute([$user['user_id']]);
        $currentBalance = (int)$stmt->fetchColumn();

        if ($currentBalance < (int)$reward['required_points']) {
            throw new RuntimeException('You do not have enough points.');
        }

        $reference = make_reference();

        $stmt = $pdo->prepare(
            "INSERT INTO redemptions
            (user_id, reward_id, points_used, redemption_code,
             status, delivery_address)
            VALUES (?, ?, ?, ?, 'requested', ?)"
        );

        $stmt->execute([
            $user['user_id'],
            $rewardId,
            $reward['required_points'],
            $reference,
            $address ?: null
        ]);

        $redemptionId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare(
            "INSERT INTO reward_transactions
            (user_id, redemption_id, transaction_type,
             points, description)
            VALUES (?, ?, 'redeem', ?, ?)"
        );

        $stmt->execute([
            $user['user_id'],
            $redemptionId,
            -(int)$reward['required_points'],
            'Redeemed gift: ' . $reward['reward_name']
        ]);

        $stmt = $pdo->prepare(
            "UPDATE rewards
             SET stock_quantity = stock_quantity - 1
             WHERE reward_id = ? AND stock_quantity > 0"
        );

        $stmt->execute([$rewardId]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Gift is out of stock.');
        }

        audit(
            'reward_requested',
            $reference,
            (int)$user['user_id']
        );

        $pdo->commit();

        flash(
            'success',
            'Your gift redemption request has been submitted! Reference: ' . $reference
        );

        redirect('redemptions.php');

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $e->getMessage();
    }
}

// Show only gifts available for customers.
$stmt = $pdo->query(
    "SELECT * FROM rewards
     WHERE status = 'available'
     AND stock_quantity > 0
     ORDER BY required_points ASC"
);

$rewards = $stmt->fetchAll();

page_start('Gift Rewards', 'customer', 'rewards');
?>

<div class="heading">
    <div>
        <div class="eyebrow">Customer Gift Store</div>
        <h2>Redeem Your Points for Gifts</h2>
        <p>Choose a gift and redeem your loyalty points.</p>
    </div>

    <div class="dark-card p-3">
        <div class="muted">Your points balance</div>
        <h3 class="mb-0">
            <?= number_format($balance) ?> Points
        </h3>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<div class="row g-4">

<?php foreach ($rewards as $reward): ?>

    <?php
    $canRedeem = $balance >= (int)$reward['required_points'];
    ?>

    <div class="col-md-6 col-lg-4">

        <div class="dark-card h-100 p-4">

            <div class="reward-art">
                <i class="bi bi-gift-fill"></i>
            </div>

            <div class="pt-3">

                <span class="badge-soft green">
                    Available Gift
                </span>

                <h4 class="mt-3">
                    <?= e($reward['reward_name']) ?>
                </h4>

                <p class="muted">
                    <?= e($reward['description'] ?: 'Redeem your points for this gift.') ?>
                </p>

                <h3 class="text-purple">
                    <?= number_format((int)$reward['required_points']) ?>
                    Points
                </h3>

                <p class="muted">
                    Available stock:
                    <?= (int)$reward['stock_quantity'] ?>
                </p>

                <?php if ($canRedeem): ?>

                    <form method="POST">
                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="reward_id"
                            value="<?= (int)$reward['reward_id'] ?>"
                        >

                        <label class="form-label">
                            Delivery / Collection Address
                        </label>

                        <textarea
                            name="delivery_address"
                            class="form-control mb-3"
                            rows="2"
                            placeholder="Enter address if required"
                        ></textarea>

                        <button class="btn btn-primary w-100">
                            Redeem This Gift
                        </button>
                    </form>

                <?php else: ?>

                    <button class="btn btn-outline-light w-100" disabled>
                        Not Enough Points
                    </button>

                <?php endif; ?>

            </div>
        </div>
    </div>

<?php endforeach; ?>

<?php if (!$rewards): ?>

    <div class="col-12">
        <div class="dark-card p-4 text-center">
            <i class="bi bi-gift fs-1"></i>
            <h4 class="mt-3">No Gifts Available</h4>
            <p class="muted">
                New gifts will appear here when they become available.
            </p>
        </div>
    </div>

<?php endif; ?>

</div>

<?php page_end(); ?>
