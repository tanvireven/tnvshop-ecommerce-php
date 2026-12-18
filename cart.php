<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$userId    = currentUserId();$pageTitle = 'Shopping Cart';

// Handle Cart Actions (POST-Redirect-GET pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect('cart.php');
    }

    $action =$_POST['action'] ?? '';

    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $quantity  = max(1, (int)($_POST['quantity'] ?? 1));

        $prodStmt =$pdo->prepare("SELECT id, name, stock, status FROM products WHERE id = ? AND status = 'active' LIMIT 1");
        $prodStmt->execute([$productId]);
        $product =$prodStmt->fetch();

        if (!$product) {
            setFlash('danger', 'Selected product was not found.');
            redirect('products.php');
        }

        if ((int)$product['stock'] <= 0) {
            setFlash('warning', 'Sorry, this product is currently out of stock.');
            redirect('products.php');
        }

        // Check if product already exists in user's cart
        $existingStmt =$pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ? LIMIT 1');
        $existingStmt->execute([$userId,$productId]);
        $existingItem =$existingStmt->fetch();

        $availableStock = (int)$product['stock'];

        if ($existingItem) {
            $newQty = min($availableStock, (int)$existingItem['quantity'] +$quantity);
            $updStmt =$pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?');
            $updStmt->execute([$newQty, $existingItem['id'],$userId]);
        } else {
            $newQty = min($availableStock,$quantity);
            $insStmt =$pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)');
            $insStmt->execute([$userId, $productId,$newQty]);
        }

        setFlash('success', '"' . $product['name'] . '" was added to your cart.');
        redirect('cart.php');
    }

    if ($action === 'update') {
        $cartItemId = (int)($_POST['cart_item_id'] ?? 0);
        $quantity   = (int)($_POST['quantity'] ?? 1);

        if ($quantity <= 0) {
            $delStmt =$pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
            $delStmt->execute([$cartItemId,$userId]);
            setFlash('info', 'Item removed from your cart.');
            redirect('cart.php');
        }

        $itemStmt =$pdo->prepare(
            "SELECT ci.id, p.name, p.stock
             FROM cart_items ci
             INNER JOIN products p ON p.id = ci.product_id
             WHERE ci.id = ? AND ci.user_id = ?
             LIMIT 1"
        );
        $itemStmt->execute([$cartItemId,$userId]);
        $item =$itemStmt->fetch();

        if ($item) {
            $maxStock = (int)$item['stock'];
            if ($maxStock <= 0) {$pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?')->execute([$cartItemId,$userId]);
                setFlash('warning', '"' . $item['name'] . '" is now out of stock and was removed.');
            } else {
                $finalQty = min($maxStock, $quantity);$pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?')
                    ->execute([$finalQty, $cartItemId,$userId]);

                if ($quantity >$maxStock) {
                    setFlash('warning', 'Quantity adjusted to maximum available stock (' . $maxStock . ').');
                } else {
                    setFlash('success', 'Cart updated.');
                }
            }
        }
        redirect('cart.php');
    }

    if ($action === 'remove') {
        $cartItemId = (int)($_POST['cart_item_id'] ?? 0);
        $delStmt =$pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
        $delStmt->execute([$cartItemId,$userId]);
        setFlash('info', 'Item removed from cart.');
        redirect('cart.php');
    }

    if ($action === 'clear') {
        $clearStmt =$pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
        $clearStmt->execute([$userId]);
        setFlash('info', 'Your shopping cart has been cleared.');
        redirect('cart.php');
    }
}

// Fetch user's cart items with live product details
$cartStmt =$pdo->prepare(
    "SELECT ci.id AS cart_item_id, ci.quantity,
            p.id AS product_id, p.name, p.slug, p.price, p.stock, p.image, p.status
     FROM cart_items ci
     INNER JOIN products p ON p.id = ci.product_id
     WHERE ci.user_id = ?
     ORDER BY ci.created_at DESC"
);
$cartStmt->execute([$userId]);
$cartItems =$cartStmt->fetchAll();

$subtotal = 0.0;
$totalUnits = 0;
$hasStockIssue = false;

foreach ($cartItems as $item) {$subtotal += (float)$item['price'] * (int)$item['quantity'];
    $totalUnits += (int)$item['quantity'];
    if ($item['status'] !== 'active' || (int)$item['stock'] < (int)$item['quantity']) {$hasStockIssue = true;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Shopping Cart</h1>
    <a href="<?= BASE_URL ?>/products.php" class="btn btn-outline-teal btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Continue Shopping
    </a>
</div>

<?php if (empty($cartItems)): ?>
    <div class="card p-5 text-center">
        <i class="bi bi-cart-x fs-1 text-muted mb-2"></i>
        <h2 class="h5 fw-semibold">Your cart is empty</h2>
        <p class="text-muted mb-3">Browse our catalog and add items you would like to purchase.</p>
        <div>
            <a href="<?= BASE_URL ?>/products.php" class="btn btn-teal px-4">Explore Products</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <!-- Cart Items Table -->
        <div class="col-lg-8">
            <div class="card overflow-hidden">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th style="width: 170px;">Quantity</th>
                                <th>Subtotal</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as$item): ?>
                                <?php $lineTotal = (float)$item['price'] * (int)$item['quantity']; ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= e(getProductImageUrl($item['image'])) ?>"
                                                 alt="<?= e($item['name']) ?>"
                                                 class="rounded border"
                                                 style="width: 60px; height: 60px; object-fit: cover;">
                                            <div>
                                                <a href="<?= BASE_URL ?>/product-details.php?slug=<?= urlencode($item['slug']) ?>"
                                                   class="fw-semibold text-dark text-decoration-none">
                                                    <?= e($item['name']) ?>
                                                </a>
                                                <div class="small text-muted">Available: <?= (int)$item['stock'] ?></div>
                                                <?php if ($item['status'] !== 'active' || (int)$item['stock'] < (int)$item['quantity']): ?>
                                                    <span class="badge bg-danger mt-1">Stock/Availability Issue</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= e(formatPrice($item['price'])) ?></td>
                                    <td>
                                        <form method="POST" action="<?= BASE_URL ?>/cart.php" class="d-flex gap-1">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                                            <input type="number" name="quantity" class="form-control form-control-sm"
                                                   value="<?= (int)$item['quantity'] ?>"
                                                   min="1" max="<?= max(1, (int)$item['stock']) ?>" required>
                                            <button type="submit" class="btn btn-outline-teal btn-sm" title="Update quantity">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="fw-semibold"><?= e(formatPrice($lineTotal)) ?></td>
                                    <td class="text-end">
                                        <form method="POST" action="<?= BASE_URL ?>/cart.php"
                                              data-confirm="Remove this item from your cart?">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Remove">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white d-flex justify-content-end py-3">
                    <form method="POST" action="<?= BASE_URL ?>/cart.php"
                          data-confirm="Clear all items from your shopping cart?">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-trash3 me-1"></i>Clear Cart
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="col-lg-4">
            <div class="card p-4">
                <h2 class="h5 fw-bold mb-3">Order Summary</h2>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Items (<?= $totalUnits ?>)</span>
                    <span><?= e(formatPrice($subtotal)) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Shipping</span>
                    <span class="text-success fw-medium">Free</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between fs-5 fw-bold mb-4">
                    <span>Total</span>
                    <span class="text-teal"><?= e(formatPrice($subtotal)) ?></span>
                </div>

                <?php if ($hasStockIssue): ?>
                    <div class="alert alert-warning small mb-3">
                        Please adjust quantities or remove unavailable items before checking out.
                    </div>
                    <button class="btn btn-secondary w-100 py-2" disabled>Proceed to Checkout</button>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/checkout.php" class="btn btn-teal w-100 py-2 fw-semibold">
                        Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>