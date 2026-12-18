<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$pageTitle = 'Manage Categories';
$error = '';

// Check if editing an existing category (?edit=ID)
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editCategory = null;

if ($editId > 0) {
    $editStmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $editStmt->execute([$editId]);
    $editCategory = $editStmt->fetch() ?: null;
}

// Handle Create / Update / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect('admin/categories.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);

        if (strlen($name) < 2) {
            $error = 'Category name must be at least 2 characters.';
        } else {
            $slug = generateSlug($name);

            // Check duplicate name or slug
            if ($action === 'create') {
                $dupStmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? OR slug = ? LIMIT 1');
                $dupStmt->execute([$name, $slug]);
            } else {
                $dupStmt = $pdo->prepare('SELECT id FROM categories WHERE (name = ? OR slug = ?) AND id != ? LIMIT 1');
                $dupStmt->execute([$name, $slug, $categoryId]);
            }

            if ($dupStmt->fetch()) {
                $error = 'A category with this name already exists.';
            } elseif ($action === 'create') {
                $insStmt = $pdo->prepare('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)');
                $insStmt->execute([$name, $slug, $description ?: null]);
                setFlash('success', 'Category "' . $name . '" created successfully.');
                redirect('admin/categories.php');
            } else {
                $updStmt = $pdo->prepare('UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?');
                $updStmt->execute([$name, $slug, $description ?: null, $categoryId]);
                setFlash('success', 'Category "' . $name . '" updated successfully.');
                redirect('admin/categories.php');
            }
        }
    } elseif ($action === 'delete') {
        $categoryId = (int)($_POST['category_id'] ?? 0);

        // Check if any product belongs to this category
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $countStmt->execute([$categoryId]);

        if ((int)$countStmt->fetchColumn() > 0) {
            setFlash('warning', 'Cannot delete this category because products are still assigned to it. Reassign or delete those products first.');
            redirect('admin/categories.php');
        }

        $delStmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
        $delStmt->execute([$categoryId]);
        setFlash('success', 'Category deleted successfully.');
        redirect('admin/categories.php');
    }
}

// Optional Search Filter
$search = trim($_GET['q'] ?? '');
$params = [];
$whereSql = '';

if ($search !== '') {
    $whereSql = 'WHERE c.name LIKE ? OR c.slug LIKE ? OR c.description LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

// Fetch categories with total product counts
$stmt = $pdo->prepare(
    "SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     {$whereSql}
     GROUP BY c.id
     ORDER BY c.name ASC"
);
$stmt->execute($params);
$categories = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 fw-bold mb-0">Categories (<?= count($categories) ?>)</h1>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Add / Edit Category Form -->
    <div class="col-lg-4">
        <div class="card p-4">
            <h2 class="h6 fw-bold mb-3">
                <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
            </h2>

            <form method="POST" action="<?= BASE_URL ?>/admin/categories.php<?= $editCategory ? '?edit=' . (int)$editCategory['id'] : '' ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
                <?php if ($editCategory): ?>
                    <input type="hidden" name="category_id" value="<?= (int)$editCategory['id'] ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label for="name" class="form-label fw-medium">Category Name *</label>
                    <input type="text" id="name" name="name" class="form-control"
                           value="<?= e($_POST['name'] ?? ($editCategory['name'] ?? '')) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label fw-medium">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="3"><?= e($_POST['description'] ?? ($editCategory['description'] ?? '')) ?></textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-teal flex-grow-1 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>
                        <?= $editCategory ? 'Update Category' : 'Add Category' ?>
                    </button>
                    <?php if ($editCategory): ?>
                        <a href="<?= BASE_URL ?>/admin/categories.php" class="btn btn-outline-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Category List & Search -->
    <div class="col-lg-8">
        <!-- Search Bar -->
        <div class="card p-3 mb-3">
            <form method="GET" action="<?= BASE_URL ?>/admin/categories.php" class="row g-2 align-items-center">
                <div class="col-sm-8">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="search" name="q" class="form-control"
                               placeholder="Search categories by name, slug, or description..."
                               value="<?= e($search) ?>">
                    </div>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="submit" class="btn btn-teal btn-sm px-3">Search</button>
                    <?php if ($search !== ''): ?>
                        <a href="<?= BASE_URL ?>/admin/categories.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card overflow-hidden">
            <?php if (empty($categories)): ?>
                <div class="card-body text-center py-5 text-muted">
                    <?php if ($search !== ''): ?>
                        No categories found matching "<strong><?= e($search) ?></strong>".
                    <?php else: ?>
                        No categories created yet.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name &amp; Slug</th>
                                <th>Description</th>
                                <th>Products</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($cat['name']) ?></div>
                                        <code class="small text-muted"><?= e($cat['slug']) ?></code>
                                    </td>
                                    <td class="small text-muted">
                                        <?= e($cat['description'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-dark">
                                            <?= (int)$cat['product_count'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?= BASE_URL ?>/admin/categories.php?edit=<?= (int)$cat['id'] ?>"
                                               class="btn btn-outline-teal btn-sm" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="POST" action="<?= BASE_URL ?>/admin/categories.php"
                                                  data-confirm="Delete category '<?= e($cat['name']) ?>'?">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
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
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>