<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Products';

// Read query filters
$selectedCategory = trim($_GET['category'] ?? '');
$searchQuery      = trim($_GET['q'] ?? '');
$sortOption       = $_GET['sort'] ?? 'newest';

// Fetch all categories with active product count for sidebar
$categories = $pdo->query(
    "SELECT c.id, c.name, c.slug, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active'
     GROUP BY c.id, c.name, c.slug
     ORDER BY c.name ASC"
)->fetchAll();

// Build dynamic WHERE clause safely using positional prepared parameters
$whereClauses = ["p.status = 'active'"];
$params = [];

if ($selectedCategory !== '') {
    $whereClauses[] = 'c.slug = ?';
    $params[] = $selectedCategory;
}

if ($searchQuery !== '') {
    $whereClauses[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $likeTerm = '%' . $searchQuery . '%';
    $params[] = $likeTerm;
    $params[] = $likeTerm;
}

// Strict whitelist for ORDER BY to prevent SQL injection
$orderBy = match ($sortOption) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name_asc'   => 'p.name ASC',
    default      => 'p.created_at DESC',
};

$sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        WHERE " . implode(' AND ', $whereClauses) . "
        ORDER BY {$orderBy}";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <!-- Sidebar Filters -->
    <aside class="col-lg-3">
        <div class="card p-3 mb-3">
            <h2 class="h6 fw-bold mb-3">Categories</h2>
            <div class="list-group list-group-flush">
                <a href="<?= BASE_URL ?>/products.php<?= $searchQuery !== '' ? '?q=' . urlencode($searchQuery) : '' ?>"
                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $selectedCategory === '' ? 'active bg-teal border-0' : '' ?>">
                    <span>All Products</span>
                </a>
                <?php foreach ($categories as $cat): ?>
                    <?php
                    $isActive = ($selectedCategory === $cat['slug']);
                    $catUrl = BASE_URL . '/products.php?category=' . urlencode($cat['slug']);
                    if ($searchQuery !== '') {
                        $catUrl .= '&q=' . urlencode($searchQuery);
                    }
                    ?>
                    <a href="<?= $catUrl ?>"
                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $isActive ? 'active bg-teal border-0' : '' ?>">
                        <span><?= e($cat['name']) ?></span>
                        <span class="badge rounded-pill <?= $isActive ? 'bg-light text-teal' : 'bg-secondary-subtle text-dark' ?>">
                            <?= (int)$cat['product_count'] ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </aside>

    <!-- Main Product Grid -->
    <section class="col-lg-9">
        <div class="card p-3 mb-4">
            <form method="GET" action="<?= BASE_URL ?>/products.php" class="row g-2 align-items-center">
                <?php if ($selectedCategory !== ''): ?>
                    <input type="hidden" name="category" value="<?= e($selectedCategory) ?>">
                <?php endif; ?>

                <div class="col-md-6">
                    <input type="search" name="q" class="form-control" placeholder="Search by product name or keyword..."
                           value="<?= e($searchQuery) ?>">
                </div>
                <div class="col-md-4">
                    <select name="sort" class="form-select" onchange="this.form.submit()">
                        <option value="newest" <?= $sortOption === 'newest' ? 'selected' : '' ?>>Sort: Newest First</option>
                        <option value="price_asc" <?= $sortOption === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_desc" <?= $sortOption === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="name_asc" <?= $sortOption === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-teal">Filter</button>
                </div>
            </form>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="mb-0 text-muted small">
                Showing <strong><?= count($products) ?></strong> <?= count($products) === 1 ? 'product' : 'products' ?>
                <?php if ($searchQuery !== ''): ?>
                    for "<strong><?= e($searchQuery) ?></strong>"
                <?php endif; ?>
            </p>
            <?php if ($selectedCategory !== '' || $searchQuery !== ''): ?>
                <a href="<?= BASE_URL ?>/products.php" class="btn btn-link btn-sm text-teal text-decoration-none p-0">
                    <i class="bi bi-x-circle me-1"></i>Clear Filters
                </a>
            <?php endif; ?>
        </div>

        <?php if (empty($products)): ?>
            <div class="card p-5 text-center">
                <i class="bi bi-search fs-1 text-muted mb-2"></i>
                <h3 class="h5">No products found</h3>
                <p class="text-muted mb-3">Try a different search keyword or browse all categories.</p>
                <div>
                    <a href="<?= BASE_URL ?>/products.php" class="btn btn-teal">View All Products</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($products as $product): ?>
                    <div class="col-sm-6 col-md-4">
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
                                        <span class="fs-5 fw-bold"><?= e(formatPrice($product['price'])) ?></span>
                                        <?php if ((int)$product['stock'] > 0): ?>
                                            <span class="badge bg-success-subtle text-success"><?= (int)$product['stock'] ?> left</span>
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
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>