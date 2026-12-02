<?php
require_once __DIR__ . '/../config.php';

$admin = admin_user();
$error = '';
$editReward = null;

// Save a new reward or update an existing reward.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $rewardId = (int) ($_POST['reward_id'] ?? 0);
        $name = trim((string) ($_POST['reward_name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $requiredPoints = filter_var(
            $_POST['required_points'] ?? null,
            FILTER_VALIDATE_INT
        );
        $stockQuantity = filter_var(
            $_POST['stock_quantity'] ?? null,
            FILTER_VALIDATE_INT
        );
        $status = (string) ($_POST['status'] ?? 'available');

        if ($name === '' || mb_strlen($name) > 150) {
            throw new RuntimeException('Enter a reward name (maximum 150 characters).');
        }

        if ($requiredPoints === false || $requiredPoints < 1) {
            throw new RuntimeException('Points required must be at least 1.');
        }

        if ($stockQuantity === false || $stockQuantity < 0) {
            throw new RuntimeException('Stock quantity cannot be negative.');
        }

        if (!in_array($status, ['available', 'unavailable'], true)) {
            throw new RuntimeException('Choose a valid reward status.');
        }

        if ($rewardId > 0) {
            $stmt = $pdo->prepare(
                'UPDATE rewards
                 SET reward_name = ?, description = ?, required_points = ?,
                     stock_quantity = ?, status = ?
                 WHERE reward_id = ?'
            );
            $stmt->execute([
                $name,
                $description,
                $requiredPoints,
                $stockQuantity,
                $status,
                $rewardId,
            ]);

            audit('reward_updated', 'Updated reward: ' . $name, null, (int) $admin['admin_id']);
            flash('success', 'Reward updated successfully.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO rewards
                    (reward_name, description, required_points, stock_quantity, status)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $name,
                $description,
                $requiredPoints,
                $stockQuantity,
                $status,
            ]);

            audit('reward_created', 'Created reward: ' . $name, null, (int) $admin['admin_id']);
            flash('success', 'Reward added successfully.');
        }

        redirect('rewards.php');
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

// Load a reward into the form when the admin selects Edit.
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM rewards WHERE reward_id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $editReward = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editReward) {
        flash('danger', 'The selected reward could not be found.');
        redirect('rewards.php');
    }
}

// Search and list rewards.
$search = trim((string) ($_GET['search'] ?? ''));

if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT * FROM rewards
         WHERE reward_name LIKE ? OR description LIKE ?
         ORDER BY created_at DESC'
    );
    $term = '%' . $search . '%';
    $stmt->execute([$term, $term]);
} else {
    $stmt = $pdo->query('SELECT * FROM rewards ORDER BY created_at DESC');
}

$rewards = $stmt->fetchAll(PDO::FETCH_ASSOC);

page_start('Rewards', 'admin', 'rewards');
?>

<div class="heading">
    <div>
        <div class="eyebrow">Management</div>
        <h2>Rewards</h2>
        <p>Manage rewards available in the customer catalogue.</p>
    </div>
    <a class="btn btn-primary" href="rewards.php#reward-form">
        <i class="bi bi-plus-lg me-2"></i>Add reward
    </a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<section class="dark-card p-4 mb-4" id="reward-form">
    <h5 class="mb-4"><?= $editReward ? 'Edit reward' : 'Add new reward' ?></h5>

    <form method="post" action="rewards.php" class="row g-3">
        <?= csrf_field() ?>
        <input
            type="hidden"
            name="reward_id"
            value="<?= (int) ($editReward['reward_id'] ?? 0) ?>"
        >

        <div class="col-md-6">
            <label class="form-label" for="reward_name">Reward name</label>
            <input
                class="form-control"
                id="reward_name"
                name="reward_name"
                maxlength="150"
                value="<?= e($editReward['reward_name'] ?? '') ?>"
                placeholder="e.g. Gift Voucher"
                required
            >
        </div>

        <div class="col-md-3">
            <label class="form-label" for="required_points">Points required</label>
            <input
                class="form-control"
                id="required_points"
                name="required_points"
                type="number"
                min="1"
                value="<?= e($editReward['required_points'] ?? 100) ?>"
                required
            >
        </div>

        <div class="col-md-3">
            <label class="form-label" for="stock_quantity">Stock quantity</label>
            <input
                class="form-control"
                id="stock_quantity"
                name="stock_quantity"
                type="number"
                min="0"
                value="<?= e($editReward['stock_quantity'] ?? 0) ?>"
                required
            >
        </div>

        <div class="col-md-8">
            <label class="form-label" for="description">Description</label>
            <textarea
                class="form-control"
                id="description"
                name="description"
                rows="3"
                placeholder="Describe this reward"
            ><?= e($editReward['description'] ?? '') ?></textarea>
        </div>

        <div class="col-md-4">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option
                    value="available"
                    <?= ($editReward['status'] ?? 'available') === 'available' ? 'selected' : '' ?>
                >Available</option>
                <option
                    value="unavailable"
                    <?= ($editReward['status'] ?? '') === 'unavailable' ? 'selected' : '' ?>
                >Unavailable</option>
            </select>
        </div>

        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-save me-2"></i>
                <?= $editReward ? 'Update reward' : 'Save reward' ?>
            </button>
            <?php if ($editReward): ?>
                <a class="btn btn-outline-light" href="rewards.php">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="dark-card">
    <div class="panel-head">
        <h5>Rewards list</h5>
        <form method="get" action="rewards.php">
            <input
                class="form-control form-control-sm"
                type="search"
                name="search"
                value="<?= e($search) ?>"
                placeholder="Search rewards..."
                aria-label="Search rewards"
            >
        </form>
    </div>

    <div class="table-wrap">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Reward</th>
                    <th>Points required</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rewards): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4">No rewards found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rewards as $reward): ?>
                        <tr>
                            <td>
                                <strong><?= e($reward['reward_name']) ?></strong>
                                <?php if (!empty($reward['description'])): ?>
                                    <small class="d-block muted">
                                        <?= e($reward['description']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format((int) $reward['required_points']) ?></td>
                            <td><?= number_format((int) $reward['stock_quantity']) ?></td>
                            <td><?= status_badge($reward['status']) ?></td>
                            <td>
                                <a
                                    class="btn btn-sm btn-outline-light"
                                    href="rewards.php?edit=<?= (int) $reward['reward_id'] ?>#reward-form"
                                >
                                    <i class="bi bi-pencil me-1"></i>Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="panel-body muted">
        Total rewards: <?= count($rewards) ?>
    </div>
</section>

<?php page_end(); ?>
