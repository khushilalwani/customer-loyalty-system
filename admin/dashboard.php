
<?php
require_once __DIR__ . '/../config.php';

$admin = admin_user();

$counts = [
    'Total Customers' => "SELECT COUNT(*) FROM users",
    'Active Customers' => "SELECT COUNT(*) FROM users WHERE account_status='active'",
    'Products' => "SELECT COUNT(*) FROM products",
    'Production Batches' => "SELECT COUNT(*) FROM product_batches",
    'Product Codes' => "SELECT COUNT(*) FROM product_codes",
    'Available Codes' => "SELECT COUNT(*) FROM product_codes WHERE code_status='available'",
    'Reward Items' => "SELECT COUNT(*) FROM rewards",
    'Reward Stock' => "SELECT COALESCE(SUM(stock_quantity),0) FROM rewards WHERE status='available'",
    'Total Redemptions' => "SELECT COUNT(*) FROM redemptions",
    'Pending Redemptions' => "SELECT COUNT(*) FROM redemptions WHERE status='requested'"
];

$stats = [];

foreach ($counts as $label => $query) {
    $stats[$label] = (int)$pdo->query($query)->fetchColumn();
}

$earned = (int)$pdo->query(
    "SELECT COALESCE(SUM(points),0)
     FROM reward_transactions WHERE points > 0"
)->fetchColumn();

$spent = abs((int)$pdo->query(
    "SELECT COALESCE(SUM(points),0)
     FROM reward_transactions WHERE points < 0"
)->fetchColumn());

$customers = $pdo->query(
    "SELECT full_name,email,phone,account_status,created_at
     FROM users ORDER BY user_id DESC LIMIT 10"
)->fetchAll();

$redemptions = $pdo->query(
    "SELECT r.redemption_code,r.status,r.points_used,
            u.full_name,rw.reward_name
     FROM redemptions r
     JOIN users u ON u.user_id=r.user_id
     JOIN rewards rw ON rw.reward_id=r.reward_id
     ORDER BY r.redemption_id DESC LIMIT 10"
)->fetchAll();

$transactions = $pdo->query(
    "SELECT t.points,t.description,t.created_at,u.full_name
     FROM reward_transactions t
     JOIN users u ON u.user_id=t.user_id
     ORDER BY t.created_at DESC LIMIT 10"
)->fetchAll();

page_start('Admin Dashboard', 'admin', 'dashboard');
?>

<div class="heading">
    <div>
        <div class="eyebrow">Administration</div>
        <h2>Welcome, <?= e($admin['full_name']) ?></h2>
        <p>Complete overview of your loyalty reward system.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($stats as $label => $value): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="dark-card stat h-100">
                <div class="stat-label"><?= e($label) ?></div>
                <div class="stat-value"><?= number_format($value) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="dark-card stat">
            <div class="stat-label">Points Issued</div>
            <div class="stat-value"><?= number_format($earned) ?></div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="dark-card stat">
            <div class="stat-label">Points Redeemed</div>
            <div class="stat-value"><?= number_format($spent) ?></div>
        </div>
    </div>
</div>

<div class="dark-card mb-4">
    <div class="panel-head">
        <h5>Latest Customers</h5>
        <a href="customers.php">View all</a>
    </div>

    <div class="table-wrap">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Registered</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?= e($customer['full_name']) ?></td>
                        <td><?= e($customer['email']) ?></td>
                        <td><?= e($customer['phone'] ?: '-') ?></td>
                        <td><?= status_badge($customer['account_status']) ?></td>
                        <td><?= e($customer['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$customers): ?>
                    <tr><td colspan="5">No customers registered yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="dark-card mb-4">
    <div class="panel-head">
        <h5>Latest Reward Redemptions</h5>
        <a href="redemptions.php">Manage redemptions</a>
    </div>

    <div class="table-wrap">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Reward</th>
                    <th>Points</th>
                    <th>Reference</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($redemptions as $r): ?>
                    <tr>
                        <td><?= e($r['full_name']) ?></td>
                        <td><?= e($r['reward_name']) ?></td>
                        <td><?= number_format((int)$r['points_used']) ?></td>
                        <td><?= e($r['redemption_code']) ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$redemptions): ?>
                    <tr><td colspan="5">No redemptions yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="dark-card">
    <div class="panel-head">
        <h5>Recent Points Activity</h5>
        <a href="reports.php">View reports</a>
    </div>

    <div class="table-wrap">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Description</th>
                    <th>Date</th>
                    <th>Points</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td><?= e($t['full_name']) ?></td>
                        <td><?= e($t['description']) ?></td>
                        <td><?= e($t['created_at']) ?></td>
                        <td><?= number_format((int)$t['points']) ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$transactions): ?>
                    <tr><td colspan="4">No points activity yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_end(); ?>
