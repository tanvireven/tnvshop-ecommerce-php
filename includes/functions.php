<?php
// ==========================================================
// TNVShop - Reusable Helper & Security Functions
// ==========================================================

/**
 * Escape output to prevent XSS (Cross-Site Scripting).
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a path relative to BASE_URL and stop script execution.
 */
function redirect(string $path): void
{
    $url = BASE_URL . '/' . ltrim($path, '/');
    header("Location: {$url}");
    exit;
}

/**
 * Store a one-time flash message in the session.
 * Types: success, danger, warning, info
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Render and clear the current flash message as a Bootstrap 5 alert.
 */
function displayFlash(): void
{
    if (!empty($_SESSION['flash'])) {
        $type = e($_SESSION['flash']['type']);
        $message = e($_SESSION['flash']['message']);
        echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                {$message}
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
              </div>";
        unset($_SESSION['flash']);
    }
}

/**
 * Generate (or reuse) a CSRF token for the current session.
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF input field inside HTML forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(generateCsrfToken()) . '">';
}

/**
 * Verify a submitted CSRF token using timing-safe comparison.
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format currency consistently across the app.
 */
function formatPrice(float|int|string $amount): string
{
    return CURRENCY_SYMBOL . number_format((float)$amount, 2);
}

/**
 * Convert a string like "Wireless Headphones!" into "wireless-headphones".
 */
function generateSlug(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug ?: 'item-' . time();
}

/**
 * Return the public URL for a product image, with a clean SVG fallback if missing.
 */
function getProductImageUrl(?string $filename): string
{
    if (!empty($filename) && $filename !== 'default-product.png') {
        $diskPath = ROOT_PATH . '/uploads/products/' . basename($filename);
        if (file_exists($diskPath)) {
            return BASE_URL . '/uploads/products/' . rawurlencode(basename($filename));
        }
    }

    // Inline clean placeholder SVG so sample products never show broken images
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300" viewBox="0 0 400 300">'
         . '<rect width="400" height="300" fill="#eef2f6"/>'
         . '<text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" '
         . 'font-family="Arial, sans-serif" font-size="20" fill="#64748b">TNVShop Product</text>'
         . '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}

/**
 * Validate and upload a product image securely.
 * Returns ['success' => bool, 'filename' => ?string, 'error' => ?string]
 */
function uploadProductImage(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => null, 'error' => 'File upload failed. Please try again.'];
    }

    // Max size: 2 MB
    $maxSize = 2 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'filename' => null, 'error' => 'Image size must not exceed 2 MB.'];
    }

    // Validate real MIME type (not just file extension)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!array_key_exists($mimeType, $allowedTypes)) {
        return ['success' => false, 'filename' => null, 'error' => 'Only JPG, PNG, and WEBP images are allowed.'];
    }

    $uploadDir = ROOT_PATH . '/uploads/products/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newFilename = 'prod_' . bin2hex(random_bytes(8)) . '.' . $allowedTypes[$mimeType];
    $destination = $uploadDir . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'filename' => null, 'error' => 'Could not save uploaded image to server.'];
    }

    return ['success' => true, 'filename' => $newFilename, 'error' => null];
}

/**
 * Return total quantity of items in a logged-in user's cart.
 */
function getCartCount(PDO $pdo, ?int $userId): int
{
    if (!$userId) {
        return 0;
    }
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Return Bootstrap badge color class for an order status.
 */
function getOrderStatusBadge(string $status): string
{
    return match ($status) {
        'Pending'    => 'bg-warning text-dark',
        'Processing' => 'bg-info text-dark',
        'Shipped'    => 'bg-primary',
        'Delivered'  => 'bg-success',
        'Cancelled'  => 'bg-danger',
        default      => 'bg-secondary',
    };
}