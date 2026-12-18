<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$pageTitle = 'Manage Customers';

// Handle Account Status Toggle (Active <-> Inactive)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect('admin/customers.php');
    }

    $customerId = (int)($_POST['customer_id'] ?? 0);

    $stmt = $pdo->prepare("SELECT id, name, status FROM users WHERE id = ? AND role = 'customer' LIMIT 1");
    $stmt->execute([$customerId]);
    $customer = $stmt->fetch();

    if (!$customer) {
        setFlash('warning', 'Customer account not found.');
        redirect('admin/customers.php');
    }

    $newStatus = $customer['status'] === 'active' ? 'inactive' : 'active';
    $updStmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'customer'");
    $updStmt->execute([$newStatus, $customerId]);

    setFlash('success', 'Customer "' . $customer['name'] . '" has been set to ' . ucfirst($newStatus) . '.');
    redirect('admin/customers.php');
}

// Optional Search Filter
$search = trim($_GET['q'] ?? '');
$params = [];
$searchSql = '';

if ($search !== '') {
    $searchSql = 'AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

// Fetch all customers with aggregated order counts & non-cancelled spending
$sql = "SELECT u.id, u.name, u.email, u.phone, u.address, u.status, u.created_at,
               COUNT(o.id) AS total_orders,
               COALESCE(SUM(CASE WHEN o.status != 'Cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_spent
        FROM users u
        LEFT JOIN orders o ON o.user_id = u.id
        WHERE u.role = 'customer' {$searchSql}
        GROUP BY u.id
        ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 fw-bold mb-0">Registered Customers (<?= count($customers) ?>)</h1>
</div>

<!-- Search Bar -->
<div class="card p-3 mb-4">
    <form method="GET" action="<?= BASE_URL ?>/admin/customers.php" class="row g-2 align-items-center">
        <div class="col-md-6">
            <input type="search" name="q" class="form-control form-control-sm"
                   placeholder="Search by customer name, email, or phone..." value="<?= e($search) ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-teal btn-sm">Search</button>
            <?php if ($search !== ''): ?>
                <a href="<?= BASE_URL ?>/admin/customers.php" class="btn btn-outline-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card overflow-hidden">
    <?php if (empty($customers)): ?>
        <div class="card-body text-center py-5 text-muted">No customers found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Joined</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $cust): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($cust['name']) ?></div>
                                <div class="small text-muted"><?= e($cust['email']) ?></div>
                            </td>
                            <td class="small">
                                <div><?= e($cust['phone'] ?: '—') ?></div>
                                <div class="text-muted text-truncate" style="max-width: 220px;" title="<?= e($cust['address'] ?? '') ?>">
                                    <?= e($cust['address'] ?: 'No address') ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-dark">
                                    <?= (int)$cust['total_orders'] ?>
                                </span>
                            </td>
                            <td class="fw-semibold"><?= e(formatPrice($cust['total_spent'])) ?></td>
                            <td class="small text-muted">
                                <?= e(date('d M Y', strtotime($cust['created_at']))) ?>
                            </td>
                            <td>
                                <span class="badge <?= $cust['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= e(ucfirst($cust['status'])) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="<?= BASE_URL ?>/admin/customers.php"
                                      data-confirm="<?= $cust['status'] === 'active' ? 'Deactivate' : 'Activate' ?> account for <?= e($cust['name']) ?>?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="customer_id" value="<?= (int)$cust['id'] ?>">
                                    <?php if ($cust['status'] === 'active'): ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            Deactivate
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-outline-success btn-sm">
                                            Activate
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>