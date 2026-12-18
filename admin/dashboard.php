<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$pageTitle = 'Dashboard';

// KPI Statistics
$totalProducts  = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$totalOrders    = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalRevenue   = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'Cancelled'")->fetchColumn();

// Recent 5 Orders
$recentOrders = $pdo->query(
    "SELECT o.id, o.order_number, o.total_amount, o.status, o.created_at, u.name AS customer_name
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC
     LIMIT 5"
)->fetchAll();

// Low Stock Products (stock <= 5)
$lowStockProducts = $pdo->query(
    "SELECT id, name, stock, status
     FROM products
     WHERE stock <= 5
     ORDER BY stock ASC, name ASC
     LIMIT 6"
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted fw-medium">Total Products</div>
                    <div class="fs-3 fw-bold mt-1"><?= $totalProducts ?></div>
                </div>
                <span class="stat-icon bg-teal-soft text-teal">
                    <i class="bi bi-box-seam"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted fw-medium">Total Customers</div>
                    <div class="fs-3 fw-bold mt-1"><?= $totalCustomers ?></div>
                </div>
                <span class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-people"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted fw-medium">Total Orders</div>
                    <div class="fs-3 fw-bold mt-1"><?= $totalOrders ?></div>
                </div>
                <span class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-receipt"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted fw-medium">Total Revenue</div>
                    <div class="fs-3 fw-bold text-teal mt-1"><?= e(formatPrice($totalRevenue)) ?></div>
                </div>
                <span class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-cash-stack"></i>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="<?= BASE_URL ?>/admin/add-product.php" class="btn btn-teal btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Add New Product
    </a>
    <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-box-seam me-1"></i>Manage Products
    </a>
    <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-receipt me-1"></i>View All Orders
    </a>
</div>

<div class="row g-4">
    <!-- Recent Orders -->
    <div class="col-lg-8">
        <div class="card overflow-hidden h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Recent Orders</h2>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="small text-teal text-decoration-none fw-semibold">
                    View All <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <?php if (empty($recentOrders)): ?>
                <div class="card-body text-center text-muted py-4">No orders placed yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td class="fw-semibold text-teal"><?= e($order['order_number']) ?></td>
                                    <td><?= e($order['customer_name']) ?></td>
                                    <td class="fw-semibold"><?= e(formatPrice($order['total_amount'])) ?></td>
                                    <td>
                                        <span class="badge <?= e(getOrderStatusBadge($order['status'])) ?>">
                                            <?= e($order['status']) ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted">
                                        <?= e(date('d M Y', strtotime($order['created_at']))) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="col-lg-4">
        <div class="card overflow-hidden h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Low Stock Alerts (&le; 5)</h2>
            </div>
            <?php if (empty($lowStockProducts)): ?>
                <div class="card-body text-center text-muted py-4">
                    <i class="bi bi-check-circle text-success fs-3 d-block mb-1"></i>
                    All products have healthy stock levels.
                </div>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($lowStockProducts as $item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <a href="<?= BASE_URL ?>/admin/edit-product.php?id=<?= (int)$item['id'] ?>"
                               class="text-decoration-none text-dark fw-medium me-2">
                                <?= e($item['name']) ?>
                            </a>
                            <span class="badge <?= (int)$item['stock'] === 0 ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                <?= (int)$item['stock'] ?> left
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>