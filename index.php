<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Home';

// Fetch categories with active product counts
$categoriesStmt = $pdo->query(
    "SELECT c.id, c.name, c.slug, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active'
     GROUP BY c.id, c.name, c.slug
     ORDER BY c.name ASC"
);
$categories = $categoriesStmt->fetchAll();

// Fetch latest 8 active products
$productsStmt = $pdo->query(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.status = 'active'
     ORDER BY p.created_at DESC
     LIMIT 8"
);
$latestProducts = $productsStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner -->
<section class="hero-banner p-4 p-md-5 mb-5 shadow-sm">
    <div class="row align-items-center gy-4">
        <div class="col-lg-8">
            <span class="badge bg-light text-teal mb-2 px-3 py-2">Welcome to <?= e(SITE_NAME) ?></span>
            <h1 class="display-5 fw-bold mb-3">Quality Products, Delivered Simply.</h1>
            <p class="lead mb-4 opacity-75">
                Explore electronics, fashion, books, and everyday home essentials with transparent pricing and fast Cash on Delivery.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/products.php" class="btn btn-light text-teal fw-semibold px-4 py-2">
                    <i class="bi bi-grid me-1"></i>Shop All Products
                </a>
                <?php if (!isLoggedIn()): ?>
                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-outline-light px-4 py-2">
                        Create Account
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-4 text-lg-end d-none d-lg-block">
            <i class="bi bi-shop-window" style="font-size: 7.5rem; opacity: 0.25;"></i>
        </div>
    </div>
</section>

<!-- Shop by Category -->
<section class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 fw-bold mb-0">Shop by Category</h2>
        <a href="<?= BASE_URL ?>/products.php" class="text-teal text-decoration-none small fw-semibold">
            View All <i class="bi bi-arrow-right"></i>
        </a>
    </div>
    <div class="row g-3">
        <?php foreach ($categories as $cat): ?>
            <div class="col-6 col-md-3">
                <a href="<?= BASE_URL ?>/products.php?category=<?= urlencode($cat['slug']) ?>"
                   class="text-decoration-none text-reset">
                    <div class="card category-card h-100 p-3 text-center">
                        <div class="text-teal fs-3 mb-2">
                            <i class="bi bi-tag"></i>
                        </div>
                        <h3 class="h6 fw-semibold mb-1"><?= e($cat['name']) ?></h3>
                        <span class="small text-muted">
                            <?= (int)$cat['product_count'] ?> <?= (int)$cat['product_count'] === 1 ? 'item' : 'items' ?>
                        </span>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Latest Products -->
<section class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 fw-bold mb-0">Latest Products</h2>
        <a href="<?= BASE_URL ?>/products.php" class="text-teal text-decoration-none small fw-semibold">
            Browse Catalog <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <?php if (empty($latestProducts)): ?>
        <div class="alert alert-info">No products are available yet.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($latestProducts as $product): ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="card product-card h-100">
                        <a href="<?= BASE_URL ?>/product-details.php?slug=<?= urlencode($product['slug']) ?>"
                           class="product-img-wrap text-decoration-none">
                            <img src="<?= e(getProductImageUrl($product['image'])) ?>"
                                 alt="<?= e($product['name']) ?>">
                        </a>
                        <div class="card-body d-flex flex-column">
                            <span class="small text-teal fw-medium mb-1"><?= e($product['category_name']) ?></span>
                            <h3 class="h6 fw-semibold mb-2">
                                <a href="<?= BASE_URL ?>/product-details.php?slug=<?= urlencode($product['slug']) ?>"
                                   class="text-decoration-none text-dark">
                                    <?= e($product['name']) ?>
                                </a>
                            </h3>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="fs-5 fw-bold text-dark"><?= e(formatPrice($product['price'])) ?></span>
                                    <?php if ((int)$product['stock'] > 0): ?>
                                        <span class="badge bg-success-subtle text-success">In Stock</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="<?= BASE_URL ?>/product-details.php?slug=<?= urlencode($product['slug']) ?>"
                                       class="btn btn-outline-secondary btn-sm flex-grow-1">Details</a>
                                    <?php if ((int)$product['stock'] > 0): ?>
                                        <form action="<?= BASE_URL ?>/cart.php" method="POST" class="flex-grow-1">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="add">
                                            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-teal btn-sm w-100">
                                                <i class="bi bi-cart-plus"></i> Add
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Trust Highlights -->
<section class="row g-3 text-center">
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <i class="bi bi-truck fs-2 text-teal mb-2"></i>
            <h3 class="h6 fw-semibold">Nationwide Delivery</h3>
            <p class="small text-muted mb-0">Fast doorstep delivery with order status tracking.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <i class="bi bi-shield-check fs-2 text-teal mb-2"></i>
            <h3 class="h6 fw-semibold">Secure Accounts</h3>
            <p class="small text-muted mb-0">Encrypted passwords and protected customer checkout.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <i class="bi bi-cash-coin fs-2 text-teal mb-2"></i>
            <h3 class="h6 fw-semibold">Cash on Delivery</h3>
            <p class="small text-muted mb-0">Pay conveniently when your order arrives at your door.</p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>