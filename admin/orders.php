<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$pageTitle = 'Manage Orders';
$allowedStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

// Handle Order Status Update (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect('admin/orders.php');
    }

    $orderId   = (int)($_POST['order_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');

    if ($orderId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
        setFlash('danger', 'Invalid order or status selected.');
        redirect('admin/orders.php');
    }

    try {
        $pdo->beginTransaction();

        $ordStmt = $pdo->prepare('SELECT id, order_number, status FROM orders WHERE id = ? FOR UPDATE');
        $ordStmt->execute([$orderId]);
        $order = $ordStmt->fetch();

        if (!$order) {
            throw new RuntimeException('Order not found.');
        }

        $oldStatus = $order['status'];

        if ($oldStatus !== $newStatus) {
            // If cancelling an active order, restore stock to products
            if ($oldStatus !== 'Cancelled' && $newStatus === 'Cancelled') {
                $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
                $itemsStmt->execute([$orderId]);
                $restockStmt = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');

                foreach ($itemsStmt->fetchAll() as $item) {
                    $restockStmt->execute([$item['quantity'], $item['product_id']]);
                }
            }

            // If reactivating a previously cancelled order, verify and deduct stock again
            if ($oldStatus === 'Cancelled' && $newStatus !== 'Cancelled') {
                $itemsStmt = $pdo->prepare(
                    'SELECT oi.product_id, oi.quantity, p.name, p.stock
                     FROM order_items oi
                     INNER JOIN products p ON p.id = oi.product_id
                     WHERE oi.order_id = ?
                     FOR UPDATE'
                );
                $itemsStmt->execute([$orderId]);
                $items = $itemsStmt->fetchAll();

                foreach ($items as $item) {
                    if ((int)$item['stock'] < (int)$item['quantity']) {
                        throw new RuntimeException('Cannot reactivate order: insufficient stock for "' . $item['name'] . '".');
                    }
                }

                $deductStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
                foreach ($items as $item) {
                    $deductStmt->execute([$item['quantity'], $item['product_id']]);
                }
            }

            $updStmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $updStmt->execute([$newStatus, $orderId]);
        }

        $pdo->commit();
        setFlash('success', 'Order ' . $order['order_number'] . ' status updated to ' . $newStatus . '.');
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('warning', $e->getMessage());
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Failed to update order status.');
    }

    $redirectParams = [];
    $redirectFilter = trim($_POST['current_filter'] ?? '');
    $redirectSearch = trim($_POST['current_search'] ?? '');
    if ($redirectFilter !== '') {
        $redirectParams['status'] = $redirectFilter;
    }
    if ($redirectSearch !== '') {
        $redirectParams['q'] = $redirectSearch;
    }
    $queryString = !empty($redirectParams) ? '?' . http_build_query($redirectParams) : '';
    redirect('admin/orders.php' . $queryString);
}

// Read Status Filter & Search Query
$statusFilter = trim($_GET['status'] ?? '');
$search       = trim($_GET['q'] ?? '');

$whereClauses = [];
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $whereClauses[] = 'o.status = ?';
    $params[] = $statusFilter;
} else {
    $statusFilter = '';
}

if ($search !== '') {
    $whereClauses[] = '(o.order_number LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR o.shipping_name LIKE ? OR o.shipping_phone LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$whereSql = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

$ordersStmt = $pdo->prepare(
    "SELECT o.*, u.name AS customer_name, u.email AS customer_email
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     {$whereSql}
     ORDER BY o.created_at DESC"
);
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll();

// Batch-fetch line items for all displayed orders
$orderItemsByOrder = [];
if (!empty($orders)) {
    $orderIds = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $itemsStmt = $pdo->prepare(
        "SELECT oi.order_id, oi.quantity, oi.price, p.name AS product_name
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
    <h1 class="h4 fw-bold mb-0">Orders (<?= count($orders) ?>)</h1>

    <!-- Status Filter Pills (Preserves active search term) -->
    <div class="d-flex flex-wrap gap-1">
        <?php
        $allUrl = BASE_URL . '/admin/orders.php' . ($search !== '' ? '?q=' . urlencode($search) : '');
        ?>
        <a href="<?= e($allUrl) ?>"
           class="btn btn-sm <?= $statusFilter === '' ? 'btn-teal' : 'btn-outline-secondary' ?>">All</a>
        <?php foreach ($allowedStatuses as $st): ?>
            <?php
            $pillParams = ['status' => $st];
            if ($search !== '') {
                $pillParams['q'] = $search;
            }
            $pillUrl = BASE_URL . '/admin/orders.php?' . http_build_query($pillParams);
            ?>
            <a href="<?= e($pillUrl) ?>"
               class="btn btn-sm <?= $statusFilter === $st ? 'btn-teal' : 'btn-outline-secondary' ?>">
                <?= e($st) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Search Bar -->
<div class="card p-3 mb-4">
    <form method="GET" action="<?= BASE_URL ?>/admin/orders.php" class="row g-2 align-items-center">
        <?php if ($statusFilter !== ''): ?>
            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
        <?php endif; ?>
        <div class="col-md-7">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="search" name="q" class="form-control"
                       placeholder="Search by order number (TNV-...), customer name, email, or phone..."
                       value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-teal btn-sm px-3">Search</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if (empty($orders)): ?>
    <div class="card p-5 text-center text-muted">
        <i class="bi bi-receipt fs-1 mb-2"></i>
        <p class="mb-2">No orders found matching your search or filter.</p>
        <?php if ($search !== '' || $statusFilter !== ''): ?>
            <div>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline-teal btn-sm">Show All Orders</a>
            </div>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($orders as $order): ?>
            <?php $items = $orderItemsByOrder[$order['id']] ?? []; ?>
            <div class="card overflow-hidden">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="fw-bold text-teal"><?= e($order['order_number']) ?></span>
                        <span class="badge <?= e(getOrderStatusBadge($order['status'])) ?> ms-2">
                            <?= e($order['status']) ?>
                        </span>
                        <div class="small text-muted mt-1">
                            Placed on <?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?>
                            by <strong><?= e($order['customer_name']) ?></strong> (<?= e($order['customer_email']) ?>)
                        </div>
                    </div>

                    <!-- Order Actions: Invoice + Status Update -->
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="<?= BASE_URL ?>/invoice.php?id=<?= (int)$order['id'] ?>"
                           target="_blank" class="btn btn-outline-teal btn-sm">
                            <i class="bi bi-printer me-1"></i>Invoice
                        </a>

                        <form method="POST" action="<?= BASE_URL ?>/admin/orders.php" class="d-flex align-items-center gap-2">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                            <input type="hidden" name="current_filter" value="<?= e($statusFilter) ?>">
                            <input type="hidden" name="current_search" value="<?= e($search) ?>">

                            <select name="status" class="form-select form-select-sm" style="width: auto;">
                                <?php foreach ($allowedStatuses as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>>
                                        <?= e($st) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-teal btn-sm">Update</button>
                        </form>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row g-2 small text-muted mb-3">
                        <div class="col-md-4">
                            <strong class="text-dark">Ship To:</strong> <?= e($order['shipping_name']) ?>
                        </div>
                        <div class="col-md-4">
                            <strong class="text-dark">Phone:</strong> <?= e($order['shipping_phone']) ?>
                        </div>
                        <div class="col-md-4">
                            <strong class="text-dark">Payment:</strong> <?= e($order['payment_method']) ?>
                        </div>
                        <div class="col-12">
                            <strong class="text-dark">Address:</strong> <?= e($order['shipping_address']) ?>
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
                                        <td class="fw-medium"><?= e($item['product_name']) ?></td>
                                        <td><?= e(formatPrice($item['price'])) ?></td>
                                        <td><?= (int)$item['quantity'] ?></td>
                                        <td class="text-end"><?= e(formatPrice((float)$item['price'] * (int)$item['quantity'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-light fw-bold">
                                    <td colspan="3" class="text-end">Order Total:</td>
                                    <td class="text-end text-teal"><?= e(formatPrice($order['total_amount'])) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>