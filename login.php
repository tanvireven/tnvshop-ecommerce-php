<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'index.php');
}

$pageTitle = 'Login';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $result = loginUser($pdo, $email, $password);

        if ($result['success']) {
            setFlash('success', 'Welcome back, ' . ($_SESSION['user_name'] ?? 'User') . '!');
            redirect($result['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
        } else {
            $error = $result['error'];
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card p-4 shadow-sm">
            <h1 class="h4 fw-bold text-center mb-1">Welcome Back</h1>
            <p class="text-muted text-center small mb-4">Sign in to your <?= e(SITE_NAME) ?> account</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/login.php" novalidate>
                <?= csrfField() ?>

                <div class="mb-3">
                    <label for="email" class="form-label fw-medium">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?= e($email) ?>" required autofocus>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-medium">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-teal w-100 py-2 fw-semibold">Login</button>
            </form>

            <p class="text-center small text-muted mt-3 mb-0">
                New to <?= e(SITE_NAME) ?>?
                <a href="<?= BASE_URL ?>/register.php" class="text-teal fw-semibold text-decoration-none">Create an account</a>
            </p>
        </div>

        <!-- Helpful demo credentials for testing & presentation -->
        <div class="card p-3 mt-3 bg-teal-soft border-0 small">
            <div class="fw-semibold text-teal mb-1"><i class="bi bi-info-circle me-1"></i>Demo Accounts</div>
            <div><strong>Customer:</strong> customer@tnvshop.com / <code>password</code></div>
            <div><strong>Admin:</strong> admin@tnvshop.com / <code>password</code></div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>