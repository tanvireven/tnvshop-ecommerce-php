<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('warning', 'Product not found.');
    redirect('admin/products.php');
}

$pageTitle = 'Edit Product';
$error = '';
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$formData = [
    'name'        => $product['name'],
    'category_id' => (int)$product['category_id'],
    'price'       => $product['price'],
    'stock'       => (string)$product['stock'],
    'status'      => $product['status'],
    'description' => $product['description'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['name']        = trim($_POST['name'] ?? '');
    $formData['category_id'] = (int)($_POST['category_id'] ?? 0);
    $formData['price']       = trim($_POST['price'] ?? '');
    $formData['stock']       = trim($_POST['stock'] ?? '');
    $formData['status']      = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $formData['description'] = trim($_POST['description'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif (strlen($formData['name']) < 2) {
        $error = 'Product name must be at least 2 characters.';
    } elseif ($formData['category_id'] <= 0) {
        $error = 'Please select a valid category.';
    } elseif (!is_numeric($formData['price']) || (float)$formData['price'] <= 0) {
        $error = 'Price must be a positive number.';
    } elseif (!ctype_digit($formData['stock']) && $formData['stock'] !== '0') {
        $error = 'Stock must be a non-negative whole number.';
    } elseif (strlen($formData['description']) < 5) {
        $error = 'Please enter a short product description.';
    } else {
        $uploadResult = uploadProductImage($_FILES['image'] ?? []);

        if (!$uploadResult['success']) {
            $error = $uploadResult['error'];
        } else {
            $newImage = $uploadResult['filename'];
            $finalImage = $newImage ?? $product['image'];

            // Regenerate unique slug if product name changed
            $slug = $product['slug'];
            if ($formData['name'] !== $product['name']) {
                $baseSlug = generateSlug($formData['name']);
                $slug = $baseSlug;
                $counter = 2;
                $slugCheck = $pdo->prepare('SELECT id FROM products WHERE slug = ? AND id != ? LIMIT 1');
                while (true) {
                    $slugCheck->execute([$slug, $productId]);
                    if (!$slugCheck->fetch()) {
                        break;
                    }
                    $slug = $baseSlug . '-' . $counter++;
                }
            }

            $updStmt = $pdo->prepare(
                'UPDATE products
                 SET category_id = ?, name = ?, slug = ?, description = ?, price = ?, stock = ?, image = ?, status = ?
                 WHERE id = ?'
            );
            $updStmt->execute([
                $formData['category_id'],
                $formData['name'],
                $slug,
                $formData['description'],
                (float)$formData['price'],
                (int)$formData['stock'],
                $finalImage,
                $formData['status'],
                $productId,
            ]);

            // Remove old image file if replaced with a new upload
            if ($newImage !== null && !empty($product['image']) && $product['image'] !== 'default-product.png') {
                $oldPath = ROOT_PATH . '/uploads/products/' . basename($product['image']);
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }

            setFlash('success', 'Product "' . $formData['name'] . '" updated successfully.');
            redirect('admin/products.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 fw-bold mb-0">Edit Product #<?= (int)$product['id'] ?></h1>
    <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Products
    </a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card p-4">
    <form method="POST" action="<?= BASE_URL ?>/admin/edit-product.php?id=<?= (int)$product['id'] ?>" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="row g-3">
            <div class="col-md-8">
                <label for="name" class="form-label fw-medium">Product Name *</label>
                <input type="text" id="name" name="name" class="form-control"
                       value="<?= e($formData['name']) ?>" required>
            </div>

            <div class="col-md-4">
                <label for="category_id" class="form-label fw-medium">Category *</label>
                <select id="category_id" name="category_id" class="form-select" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>"
                                <?= (int)$formData['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="price" class="form-label fw-medium">Price (<?= e(CURRENCY_SYMBOL) ?>) *</label>
                <input type="number" step="0.01" min="0.01" id="price" name="price" class="form-control"
                       value="<?= e($formData['price']) ?>" required>
            </div>

            <div class="col-md-4">
                <label for="stock" class="form-label fw-medium">Stock Quantity *</label>
                <input type="number" min="0" id="stock" name="stock" class="form-control"
                       value="<?= e($formData['stock']) ?>" required>
            </div>

            <div class="col-md-4">
                <label for="status" class="form-label fw-medium">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active (Visible)</option>
                    <option value="inactive" <?= $formData['status'] === 'inactive' ? 'selected' : '' ?>>Inactive (Hidden)</option>
                </select>
            </div>

            <div class="col-md-8">
                <label for="image" class="form-label fw-medium">Replace Product Image (Optional — JPG, PNG, WEBP, Max 2 MB)</label>
                <input type="file" id="image" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <div class="col-md-4 d-flex align-items-end">
                <div class="d-flex align-items-center gap-2">
                    <img src="<?= e(getProductImageUrl($product['image'])) ?>"
                         alt="<?= e($product['name']) ?>"
                         class="rounded border"
                         style="width: 56px; height: 56px; object-fit: cover;">
                    <span class="small text-muted">Current image</span>
                </div>
            </div>

            <div class="col-12">
                <label for="description" class="form-label fw-medium">Description *</label>
                <textarea id="description" name="description" class="form-control" rows="4" required><?= e($formData['description']) ?></textarea>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-teal px-4 fw-semibold">
                <i class="bi bi-save me-1"></i>Update Product
            </button>
            <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>