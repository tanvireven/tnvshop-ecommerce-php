<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Create Account';
$error = '';
$formData = [
    'name'    => '',
    'email'   => '',
    'phone'   => '',
    'address' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['name']    = trim($_POST['name'] ?? '');
    $formData['email']   = trim($_POST['email'] ?? '');
    $formData['phone']   = trim($_POST['phone'] ?? '');
    $formData['address'] = trim($_POST['address'] ?? '');
    $password            = $_POST['password'] ?? '';
    $confirmPassword     = $_POST['confirm_password'] ?? '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $result = registerUser(
            $pdo,
            $formData['name'],
            $formData['email'],
            $password,
            $formData['phone'],
            $formData['address']
        );

        if ($result['success']) {
            setFlash('success', 'Account created successfully! Please log in.');
            redirect('login.php');
        } else {
            $error = $result['error'];
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card p-4 shadow-sm">
            <h1 class="h4 fw-bold text-center mb-1">Create Your Account</h1>
            <p class="text-muted text-center small mb-4">Join <?= e(SITE_NAME) ?> to place orders and track deliveries</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/register.php" novalidate>
                <?= csrfField() ?>

                <div class="mb-3">
                    <label for="name" class="form-label fw-medium">Full Name *</label>
                    <input type="text" id="name" name="name" class="form-control"
                           value="<?= e($formData['name']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-medium">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?= e($formData['email']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label fw-medium">Phone Number</label>
                    <input type="text" id="phone" name="phone" class="form-control"
                           placeholder="e.g. 017XXXXXXXX" value="<?= e($formData['phone']) ?>">
                </div>

                <div class="mb-3">
                    <label for="address" class="form-label fw-medium">Delivery Address</label>
                    <textarea id="address" name="address" class="form-control" rows="2"><?= e($formData['address']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-medium">Password *</label>
                    <input type="password" id="password" name="password" class="form-control" minlength="6" required>
                    <div class="form-text">Minimum 6 characters.</div>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label fw-medium">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
                </div>

                <button type="submit" class="btn btn-teal w-100 py-2 fw-semibold">Register</button>
            </form>

            <p class="text-center small text-muted mt-3 mb-0">
                Already have an account?
                <a href="<?= BASE_URL ?>/login.php" class="text-teal fw-semibold text-decoration-none">Log in here</a>
            </p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>