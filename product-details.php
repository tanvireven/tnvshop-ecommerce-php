<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$slug = trim($_GET['slug'] ?? '');
$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($slug !== '') {
    $stmt = $pdo->prepare(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.slug = ? AND p.status = 'active'
         LIMIT 1"
    );
    $stmt->execute([$slug]);
} elseif ($id > 0) {
    $stmt = $pdo->prepare(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.id = ? AND p.status = 'active'
         LIMIT 1"
    );
    $stmt->execute([$id]);
} else {
    setFlash('warning', 'Product not found.');
    redirect('products.php');
}

$product = $stmt->fetch();

if (!$product) {
    setFlash('warning', 'The requested product is not available.');
    redirect('products.php');
}

$pageTitle = $product['name'];

// Fetch up to 4 related products from the same category
$relatedStmt = $pdo->prepare(
    "SELECT id, name, slug, price, stock, image
     FROM products
     WHERE category_id = ? AND id != ? AND status = 'active'
     ORDER BY created_at DESC
     LIMIT 4"
);
$relatedStmt->execute([$product['category_id'], $product['id']]);
$relatedProducts = $relatedStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-teal text-decoration-none">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/products.php" class="text-teal text-decoration-none">Products</a></li>
        <li class="breadcrumb-item">
            <a href="<?= BASE_URL ?>/products.php?category=<?= urlencode($product['category_slug']) ?>"
               class="text-teal text-decoration-none"><?= e($product['category_name']) ?></a>
        </li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($product['name']) ?></li>
    </ol>
</nav>

<div class="card p-4 mb-5">
    <div class="row g-4 align-items-start">
        <div class="col-md-5">
            <img src="<?= e(getProductImageUrl($product['image'])) ?>"
                 alt="<?= e($product['name']) ?>"
                 class="product-detail-img border">
        </div>
        <div class="col-md-7">
            <span class="badge bg-teal-soft text-teal mb-2 px-3 py-2"><?= e($product['category_name']) ?></span>
            <h1 class="h3 fw-bold mb-2"><?= e($product['name']) ?></h1>
            <p class="fs-3 fw-bold text-teal mb-3"><?= e(formatPrice($product['price'])) ?></p>

            <div class="mb-3">
                <?php if ((int)$product['stock'] > 0): ?>
                    <span class="badge bg-success-subtle text-success px-3 py-2">
                        <i class="bi bi-check-circle me-1"></i>In Stock (<?= (int)$product['stock'] ?> available)
                    </span>
                <?php else: ?>
                    <span class="badge bg-danger-subtle text-danger px-3 py-2">
                        <i class="bi bi-x-circle me-1"></i>Currently Out of Stock
                    </span>
                <?php endif; ?>
            </div>

            <h2 class="h6 fw-semibold mt-4">Product Description</h2>
            <p class="text-muted mb-4"><?= nl2br(e($product['description'])) ?></p>

            <?php if ((int)$product['stock'] > 0): ?>
                <form action="<?= BASE_URL ?>/cart.php" method="POST" class="row g-2 align-items-end">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

                    <div class="col-4 col-sm-3">
                        <label for="quantity" class="form-label small fw-semibold">Quantity</label>
                        <input type="number" id="quantity" name="quantity" class="form-control"
                               value="1" min="1" max="<?= (int)$product['stock'] ?>" required>
                    </div>
                    <div class="col-8 col-sm-6">
                        <button type="submit" class="btn btn-teal w-100 py-2 fw-semibold">
                            <i class="bi bi-cart-plus me-1"></i>Add to Cart
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <button class="btn btn-secondary" disabled>Out of Stock</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Related Products -->
<?php if (!empty($relatedProducts)): ?>
    <section>
        <h2 class="h5 fw-bold mb-3">Related Products</h2>
        <div class="row g-4">
            <?php foreach ($relatedProducts as $rel): ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="card product-card h-100">
                        <a href="<?= BASE_URL ?>/product-details.php?slug=<?= urlencode($rel['slug']) ?>"
                           class="product-img-wrap text-decoration-none">
                            <img src="<?= e(getProductImageUrl($rel['image'])) ?>" alt="<?= e($rel['name']) ?>">
                        </a>
                        <div class="card-body d-flex flex-column">
                            <h3 class="h6 fw-semibold mb-2">
                                <a href="<?= BASE_URL ?>/product-details.php?slug=<?= urlencode($rel['slug']) ?>"
                                   class="text-decoration-none text-dark"><?= e($rel['name']) ?></a>
                            </h3>
                            <p class="fw-bold text-teal mt-auto mb-0"><?= e(formatPrice($rel['price'])) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>