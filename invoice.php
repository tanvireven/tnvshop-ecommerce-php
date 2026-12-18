<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId <= 0) {
    setFlash('warning', 'Invalid order ID.');
    redirect(isAdmin() ? 'admin/orders.php' : 'my-orders.php');
}

// Fetch order along with account holder details
$orderStmt = $pdo->prepare(
    "SELECT o.*, u.name AS account_name, u.email AS account_email
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     WHERE o.id = ?
     LIMIT 1"
);
$orderStmt->execute([$orderId]);
$order = $orderStmt->fetch();

if (!$order) {
    setFlash('warning', 'Invoice not found.');
    redirect(isAdmin() ? 'admin/orders.php' : 'my-orders.php');
}

// Authorization check (Prevents IDOR: customers can ONLY view their own invoices)
if (!isAdmin() && (int)$order['user_id'] !== currentUserId()) {
    setFlash('danger', 'Access denied. You are not authorized to view this invoice.');
    redirect('my-orders.php');
}

// Fetch purchased line items
$itemsStmt = $pdo->prepare(
    "SELECT oi.quantity, oi.price, p.name AS product_name
     FROM order_items oi
     INNER JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?
     ORDER BY oi.id ASC"
);
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$backUrl = isAdmin() ? BASE_URL . '/admin/orders.php' : BASE_URL . '/my-orders.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= e($order['order_number']) ?> | <?= e(SITE_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f1f5f9;
            color: #1e293b;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
        }
        .invoice-wrapper {
            max-width: 820px;
            margin: 2rem auto;
        }
        .invoice-paper {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 2.5rem;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06);
        }
        .brand-accent {
            color: #0f766e;
        }
        .invoice-header {
            border-bottom: 2px solid #0f766e;
            padding-bottom: 1.25rem;
            margin-bottom: 1.5rem;
        }
        .table thead th {
            background-color: #f0fdfa !important;
            color: #0f766e;
            border-bottom: 2px solid #ccfbf1;
            font-weight: 600;
        }
        .summary-box {
            max-width: 300px;
            margin-left: auto;
        }
        .btn-teal {
            background-color: #0f766e;
            border-color: #0f766e;
            color: #ffffff;
        }
        .btn-teal:hover {
            background-color: #115e59;
            border-color: #115e59;
            color: #ffffff;
        }

        /* Clean A4 PDF / Print Styles */
        @page {
            size: A4;
            margin: 12mm;
        }
        @media print {
            body {
                background-color: #ffffff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .invoice-wrapper {
                max-width: 100%;
                margin: 0;
            }
            .invoice-paper {
                border: none;
                border-radius: 0;
                box-shadow: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>

<div class="invoice-wrapper px-3">
    <!-- Action Toolbar (Hidden when printed / saved as PDF) -->
    <div class="no-print d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="<?= e($backUrl) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Orders
        </a>
        <div class="d-flex gap-2">
            <button type="button" onclick="window.print()" class="btn btn-teal btn-sm px-3 fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i>Print / Save as PDF
            </button>
        </div>
    </div>

    <!-- Printable Invoice Sheet -->
    <div class="invoice-paper">
        <!-- Header -->
        <div class="invoice-header d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h1 class="h3 fw-bold brand-accent mb-1">
                    <i class="bi bi-bag-check-fill me-1"></i><?= e(SITE_NAME) ?>
                </h1>
                <p class="small text-muted mb-0">
                    Online E-Commerce Store<br>
                    PSTU Campus, Dumki, Patuakhali, Bangladesh<br>
                    Support: support@tnvshop.com
                </p>
            </div>
            <div class="text-md-end">
                <div class="text-uppercase fw-bold fs-4 text-dark">Invoice</div>
                <div class="small mt-1">
                    <strong>Invoice No:</strong> <span class="brand-accent fw-semibold"><?= e($order['order_number']) ?></span><br>
                    <strong>Date:</strong> <?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?><br>
                    <strong>Status:</strong>
                    <span class="badge <?= e(getOrderStatusBadge($order['status'])) ?>">
                        <?= e($order['status']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Billing & Shipping Info -->
        <div class="row g-4 mb-4 small">
            <div class="col-sm-6">
                <div class="text-uppercase text-muted fw-semibold mb-1">Billed To</div>
                <div class="fw-bold text-dark fs-6"><?= e($order['account_name']) ?></div>
                <div><?= e($order['account_email']) ?></div>
                <div class="mt-2">
                    <strong>Payment Method:</strong> <?= e($order['payment_method']) ?>
                </div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div class="text-uppercase text-muted fw-semibold mb-1">Shipped To</div>
                <div class="fw-bold text-dark fs-6"><?= e($order['shipping_name']) ?></div>
                <div>Phone: <?= e($order['shipping_phone']) ?></div>
                <div><?= nl2br(e($order['shipping_address'])) ?></div>
            </div>
        </div>

        <!-- Order Items Table -->
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 55px;" class="text-center">#</th>
                        <th>Product Description</th>
                        <th class="text-end" style="width: 140px;">Unit Price</th>
                        <th class="text-center" style="width: 80px;">Qty</th>
                        <th class="text-end" style="width: 150px;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rowNum = 1; ?>
                    <?php foreach ($items as $item): ?>
                        <?php $lineTotal = (float)$item['price'] * (int)$item['quantity']; ?>
                        <tr>
                            <td class="text-center text-muted"><?= $rowNum++ ?></td>
                            <td class="fw-medium"><?= e($item['product_name']) ?></td>
                            <td class="text-end"><?= e(formatPrice($item['price'])) ?></td>
                            <td class="text-center"><?= (int)$item['quantity'] ?></td>
                            <td class="text-end fw-semibold"><?= e(formatPrice($lineTotal)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Totals -->
        <div class="summary-box">
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Subtotal</span>
                <span><?= e(formatPrice($order['total_amount'])) ?></span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Delivery Charge</span>
                <span class="text-success fw-medium">Free</span>
            </div>
            <hr class="my-2">
            <div class="d-flex justify-content-between py-1 fs-5 fw-bold">
                <span>Grand Total</span>
                <span class="brand-accent"><?= e(formatPrice($order['total_amount'])) ?></span>
            </div>
        </div>

        <!-- Footer Note -->
        <div class="mt-5 pt-3 border-top text-center small text-muted">
            <p class="mb-1 fw-medium text-dark">Thank you for shopping with <?= e(SITE_NAME) ?>!</p>
            <p class="mb-0">This is a computer-generated invoice and does not require a physical signature.</p>
        </div>
    </div>
</div>

</body>
</html>