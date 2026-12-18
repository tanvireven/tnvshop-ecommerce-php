<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$userId    = currentUserId();
$user      = getCurrentUser($pdo);
$pageTitle = 'Checkout';
$error     = '';

// Fetch cart items for display
$cartStmt = $pdo->prepare(
    "SELECT ci.id AS cart_item_id, ci.quantity,
            p.id AS product_id, p.name, p.price, p.stock, p.status
     FROM cart_items ci
     INNER JOIN products p ON p.id = ci.product_id
     WHERE ci.user_id = ?
     ORDER BY ci.created_at DESC"
);
$cartStmt->execute([$userId]);
$cartItems = $cartStmt->fetchAll();

if (empty($cartItems)) {
    setFlash('warning', 'Your cart is empty. Add products before checking out.');
    redirect('cart.php');
}

$totalAmount = 0.0;
foreach ($cartItems as $item) {
    $totalAmount += (float)$item['price'] * (int)$item['quantity'];
}

$allowedPayments = ['Cash on Delivery', 'bKash', 'Nagad'];

$formData = [
    'shipping_name'    => $user['name'] ?? '',
    'shipping_phone'   => $user['phone'] ?? '',
    'shipping_address' => $user['address'] ?? '',
    'payment_method'   => 'Cash on Delivery',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['shipping_name']    = trim($_POST['shipping_name'] ?? '');
    $formData['shipping_phone']   = trim($_POST['shipping_phone'] ?? '');
    $formData['shipping_address'] = trim($_POST['shipping_address'] ?? '');
    $formData['payment_method']   = trim($_POST['payment_method'] ?? 'Cash on Delivery');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif (strlen($formData['shipping_name']) < 2) {
        $error = 'Please enter the recipient full name.';
    } elseif (strlen($formData['shipping_phone']) < 7) {
        $error = 'Please enter a valid contact phone number.';
    } elseif (strlen($formData['shipping_address']) < 5) {
        $error = 'Please enter a complete delivery address.';
    } elseif (!in_array($formData['payment_method'], $allowedPayments, true)) {
        $error = 'Invalid payment method selected.';
    } else {
        try {
            // Start atomic MySQL transaction
            $pdo->beginTransaction();

            // Re-read cart items & lock product rows to prevent overselling
            $lockStmt = $pdo->prepare(
                "SELECT ci.product_id, ci.quantity, p.name, p.price, p.stock, p.status
                 FROM cart_items ci
                 INNER JOIN products p ON p.id = ci.product_id
                 WHERE ci.user_id = ?
                 FOR UPDATE"
            );
            $lockStmt->execute([$userId]);
            $lockedItems = $lockStmt->fetchAll();

            if (empty($lockedItems)) {
                throw new RuntimeException('Your cart is empty.');
            }

            $calculatedTotal = 0.0;
            foreach ($lockedItems as $item) {
                if ($item['status'] !== 'active') {
                    throw new RuntimeException('"' . $item['name'] . '" is no longer available.');
                }
                if ((int)$item['stock'] < (int)$item['quantity']) {
                    throw new RuntimeException('Insufficient stock for "' . $item['name'] . '". Available: ' . (int)$item['stock'] . '.');
                }
                $calculatedTotal += (float)$item['price'] * (int)$item['quantity'];
            }

            // Generate unique order number (e.g., TNV-20261218-A3F9C1)
            $orderNumber = 'TNV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            // 1. Insert master order record
            $orderStmt = $pdo->prepare(
                "INSERT INTO orders
                 (user_id, order_number, total_amount, shipping_name, shipping_phone, shipping_address, payment_method, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')"
            );
            $orderStmt->execute([
                $userId,
                $orderNumber,
                $calculatedTotal,
                $formData['shipping_name'],
                $formData['shipping_phone'],
                $formData['shipping_address'],
                $formData['payment_method'],
            ]);
            $orderId = (int)$pdo->lastInsertId();

            // 2. Insert order_items & deduct product stock
            $itemInsertStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)'
            );
            $stockUpdateStmt = $pdo->prepare(
                'UPDATE products SET stock = stock - ? WHERE id = ?'
            );

            foreach ($lockedItems as $item) {
                $itemInsertStmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price'],
                ]);
                $stockUpdateStmt->execute([
                    $item['quantity'],
                    $item['product_id'],
                ]);
            }

            // 3. Clear user's cart
            $clearStmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
            $clearStmt->execute([$userId]);

            // Commit all changes together
            $pdo->commit();

            setFlash('success', "Order {$orderNumber} placed successfully! Thank you for shopping with " . SITE_NAME . ".");
            redirect('my-orders.php');
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Could not place your order right now. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">Checkout</h1>
    <a href="<?= BASE_URL ?>/cart.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Cart
    </a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Shipping & Payment Form -->
    <div class="col-lg-7">
        <div class="card p-4">
            <h2 class="h5 fw-bold mb-3">Shipping Information</h2>
            <form method="POST" action="<?= BASE_URL ?>/checkout.php">
                <?= csrfField() ?>

                <div class="mb-3">
                    <label for="shipping_name" class="form-label fw-medium">Recipient Full Name *</label>
                    <input type="text" id="shipping_name" name="shipping_name" class="form-control"
                           value="<?= e($formData['shipping_name']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="shipping_phone" class="form-label fw-medium">Phone Number *</label>
                    <input type="text" id="shipping_phone" name="shipping_phone" class="form-control"
                           placeholder="e.g. 017XXXXXXXX" value="<?= e($formData['shipping_phone']) ?>" required>
                </div>

                <div class="mb-4">
                    <label for="shipping_address" class="form-label fw-medium">Full Delivery Address *</label>
                    <textarea id="shipping_address" name="shipping_address" class="form-control" rows="3"
                              placeholder="House, Road, Area, District" required><?= e($formData['shipping_address']) ?></textarea>
                </div>

                <h2 class="h5 fw-bold mb-3">Payment Method</h2>
                <div class="mb-4">
                    <?php foreach ($allowedPayments as $index => $method): ?>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="payment_method"
                                   id="pay_<?= $index ?>" value="<?= e($method) ?>"
                                   <?= $formData['payment_method'] === $method ? 'checked' : '' ?>>
                            <label class="form-check-label" for="pay_<?= $index ?>">
                                <?= e($method) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="submit" class="btn btn-teal btn-lg w-100 fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i>Place Order (<?= e(formatPrice($totalAmount)) ?>)
                </button>
            </form>
        </div>
    </div>

    <!-- Order Summary -->
    <div class="col-lg-5">
        <div class="card p-4">
            <h2 class="h5 fw-bold mb-3">Order Summary</h2>
            <ul class="list-group list-group-flush mb-3">
                <?php foreach ($cartItems as $item): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-start">
                        <div class="me-3">
                            <div class="fw-medium"><?= e($item['name']) ?></div>
                            <small class="text-muted">
                                Qty: <?= (int)$item['quantity'] ?> &times; <?= e(formatPrice($item['price'])) ?>
                            </small>
                        </div>
                        <span class="fw-semibold">
                            <?= e(formatPrice((float)$item['price'] * (int)$item['quantity'])) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Delivery Charge</span>
                <span class="text-success fw-medium">Free</span>
            </div>
            <hr>
            <div class="d-flex justify-content-between fs-5 fw-bold">
                <span>Grand Total</span>
                <span class="text-teal"><?= e(formatPrice($totalAmount)) ?></span>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>