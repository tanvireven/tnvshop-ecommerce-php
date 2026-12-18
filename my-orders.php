<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$userId          = currentUserId();
$pageTitle       = 'My Orders';
$allowedStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

$search       = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$whereClauses = ['o.user_id = ?'];
$params = [$userId];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $whereClauses[] = 'o.status = ?';
    $params[] = $statusFilter;
} else {
    $statusFilter = '';
}

if ($search !== '') {
    $whereClauses[] = "(o.order_number LIKE ?
                        OR o.shipping_name LIKE ?
                        OR o.payment_method LIKE ?
                        OR EXISTS (
                            SELECT 1
                            FROM order_items oi
                            INNER JOIN products p ON p.id = oi.product_id
                            WHERE oi.order_id = o.id AND p.name LIKE ?
                        ))";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

// Fetch filtered customer orders
$ordersStmt = $pdo->prepare(
    'SELECT o.* FROM orders o WHERE ' . implode(' AND ', $whereClauses) . ' ORDER BY o.created_at DESC'
);
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll();

// Batch-fetch all items belonging to these orders
$orderItemsByOrder = [];
if (!empty($orders)) {
    $orderIds = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $itemsStmt = $pdo->prepare(
        "SELECT oi.order_id, oi.quantity, oi.price,
                p.name AS product_name, p.slug AS product_slug, p.image AS product_image
         FROM order_items oi
         INNER JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id IN ({$placeholders})
         ORDER BY oi.id ASC"
    );
    $itemsStmt->execute($orderIds);

    foreach ($itemsStmt->fetchAll() as $row) {
        $orderItemsByOrder[$row['order_id']][] = $row;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h3 fw-bold mb-0">My Orders</h1>
    <a href="<?= BASE_URL ?>/products.php" class="btn btn-outline-teal btn-sm">
        <i class="bi bi-bag me-1"></i>Shop More
    </a>
</div>

<!-- Search & Status Filter Bar -->
<div class="card p-3 mb-4">
    <form method="GET" action="<?= BASE_URL ?>/my-orders.php" class="row g-2 align-items-center">
        <div class="col-md-6">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="search" name="q" class="form-control"
                       placeholder="Search by order number or product name..."
                       value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <?php foreach ($allowedStatuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                        <?= e($st) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-teal btn-sm flex-grow-1">Search</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="<?= BASE_URL ?>/my-orders.php" class="btn btn-outline-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if (empty($orders)): ?>
    <div class="card p-5 text-center">
        <i class="bi bi-box-seam fs-1 text-muted mb-2"></i>
        <?php if ($search !== '' || $statusFilter !== ''): ?>
            <h2 class="h5 fw-semibold">No matching orders found</h2>
            <p class="text-muted mb-3">Try a different order number, product keyword, or clear your status filter.</p>
            <div>
                <a href="<?= BASE_URL ?>/my-orders.php" class="btn btn-outline-teal px-4">Reset Search</a>
            </div>
        <?php else: ?>
            <h2 class="h5 fw-semibold">No orders placed yet</h2>
            <p class="text-muted mb-3">Once you complete a checkout, your order history and tracking status will appear here.</p>
            <div>
                <a href="<?= BASE_URL ?>/products.php" class="btn btn-teal px-4">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-4">
        <?php foreach ($orders as $order): ?>
            <?php $items = $orderItemsByOrder[$order['id']] ?? []; ?>
            <div class="card overflow-hidden">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="fw-bold text-teal"><?= e($order['order_number']) ?></span>
                        <span class="text-muted small ms-2">
                            <i class="bi bi-calendar3 me-1"></i><?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?>
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2 gap-sm-3">
                        <span class="badge <?= e(getOrderStatusBadge($order['status'])) ?> px-3 py-2">
                            <?= e($order['status']) ?>
                        </span>
                        <span class="fw-bold fs-6"><?= e(formatPrice($order['total_amount'])) ?></span>
                        <a href="<?= BASE_URL ?>/invoice.php?id=<?= (int)$order['id'] ?>"
                           target="_blank" class="btn btn-outline-teal btn-sm">
                            <i class="bi bi-printer me-1"></i>Invoice
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row g-3 mb-3 small text-muted">
                        <div class="col-md-4">
                            <strong class="text-dark">Recipient:</strong> <?= e($order['shipping_name']) ?>
                        </div>
                        <div class="col-md-4">
                            <strong class="text-dark">Phone:</strong> <?= e($order['shipping_phone']) ?>
                        </div>
                        <div class="col-md-4">
                            <strong class="text-dark">Payment:</strong> <?= e($order['payment_method']) ?>
                        </div>
                        <div class="col-12">
                            <strong class="text-dark">Shipping Address:</strong> <?= e($order['shipping_address']) ?>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Unit Price</th>
                                    <th>Qty</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= e(getProductImageUrl($item['product_image'])) ?>"
                                                     alt="<?= e($item['product_name']) ?>"
                                                     class="rounded border"
                                                     style="width: 40px; height: 40px; object-fit: cover;">
                                                <a href="<?= BASE_URL ?>/product-details.php?slug=<?= urlencode($item['product_slug']) ?>"
                                                   class="text-decoration-none text-dark fw-medium">
                                                    <?= e($item['product_name']) ?>
                                                </a>
                                            </div>
                                        </td>
                                        <td><?= e(formatPrice($item['price'])) ?></td>
                                        <td><?= (int)$item['quantity'] ?></td>
                                        <td class="text-end fw-semibold">
                                            <?= e(formatPrice((float)$item['price'] * (int)$item['quantity'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>