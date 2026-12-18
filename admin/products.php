<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$pageTitle = 'Manage Products';

// Handle Product Deletion (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect('admin/products.php');
    }

    $productId = (int)($_POST['product_id'] ?? 0);

    $prodStmt = $pdo->prepare('SELECT id, name, image FROM products WHERE id = ? LIMIT 1');
    $prodStmt->execute([$productId]);
    $product = $prodStmt->fetch();

    if (!$product) {
        setFlash('warning', 'Product not found.');
        redirect('admin/products.php');
    }

    // Prevent deletion if product is linked to existing orders (FK RESTRICT protection)
    $orderRefStmt = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
    $orderRefStmt->execute([$productId]);

    if ((int)$orderRefStmt->fetchColumn() > 0) {
        setFlash('warning', 'Cannot delete "' . $product['name'] . '" because it exists in customer order history. Set its status to Inactive instead.');
        redirect('admin/products.php');
    }

    try {
        $delStmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $delStmt->execute([$productId]);

        // Clean up uploaded image file from disk if not default
        if (!empty($product['image']) && $product['image'] !== 'default-product.png') {
            $imgPath = ROOT_PATH . '/uploads/products/' . basename($product['image']);
            if (file_exists($imgPath)) {
                @unlink($imgPath);
            }
        }

        setFlash('success', 'Product "' . $product['name'] . '" deleted successfully.');
    } catch (PDOException $e) {
        setFlash('danger', 'Unable to delete product due to existing database references.');
    }

    redirect('admin/products.php');
}

// Optional Search Filter
$search = trim($_GET['q'] ?? '');
$params = [];
$whereSql = '';

if ($search !== '') {
    $whereSql = 'WHERE p.name LIKE ? OR c.name LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like];
}

$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     {$whereSql}
     ORDER BY p.created_at DESC"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h4 fw-bold mb-0">Products (<?= count($products) ?>)</h1>
    <a href="<?= BASE_URL ?>/admin/add-product.php" class="btn btn-teal btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Add New Product
    </a>
</div>

<!-- Search Bar -->
<div class="card p-3 mb-4">
    <form method="GET" action="<?= BASE_URL ?>/admin/products.php" class="row g-2 align-items-center">
        <div class="col-md-6">
            <input type="search" name="q" class="form-control form-control-sm"
                   placeholder="Search by product or category name..." value="<?= e($search) ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-teal btn-sm">Search</button>
            <?php if ($search !== ''): ?>
                <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card overflow-hidden">
    <?php if (empty($products)): ?>
        <div class="card-body text-center py-5 text-muted">
            No products found. <a href="<?= BASE_URL ?>/admin/add-product.php" class="text-teal">Add your first product</a>.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $prod): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e(getProductImageUrl($prod['image'])) ?>"
                                         alt="<?= e($prod['name']) ?>"
                                         class="rounded border"
                                         style="width: 50px; height: 50px; object-fit: cover;">
                                    <div>
                                        <div class="fw-semibold"><?= e($prod['name']) ?></div>
                                        <div class="small text-muted">ID #<?= (int)$prod['id'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($prod['category_name']) ?></td>
                            <td class="fw-semibold"><?= e(formatPrice($prod['price'])) ?></td>
                            <td>
                                <?php if ((int)$prod['stock'] <= 5): ?>
                                    <span class="badge bg-warning text-dark"><?= (int)$prod['stock'] ?></span>
                                <?php else: ?>
                                    <span><?= (int)$prod['stock'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $prod['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= e(ucfirst($prod['status'])) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= BASE_URL ?>/admin/edit-product.php?id=<?= (int)$prod['id'] ?>"
                                       class="btn btn-outline-teal btn-sm" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/products.php"
                                          data-confirm="Delete '<?= e($prod['name']) ?>'? This action cannot be undone.">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?= (int)$prod['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>