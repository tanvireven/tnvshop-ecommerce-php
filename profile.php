<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$userId    = currentUserId();
$user      = getCurrentUser($pdo);
$pageTitle = 'My Profile';

$profileError  = '';
$passwordError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Please try again.');
        redirect('profile.php');
    }

    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'update_profile') {
        $name    = trim($_POST['name'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (strlen($name) < 2) {
            $profileError = 'Full name must be at least 2 characters.';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?');
            $stmt->execute([$name, $phone ?: null, $address ?: null, $userId]);

            $_SESSION['user_name'] = $name;
            setFlash('success', 'Your profile details have been updated.');
            redirect('profile.php');
        }
    } elseif ($formType === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $passStmt = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $passStmt->execute([$userId]);
        $currentHash = $passStmt->fetchColumn();

        if (!$currentHash || !password_verify($currentPassword, $currentHash)) {
            $passwordError = 'Your current password is incorrect.';
        } elseif (strlen($newPassword) < 6) {
            $passwordError = 'New password must be at least 6 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $passwordError = 'New password and confirmation do not match.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $updStmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $updStmt->execute([$newHash, $userId]);

            setFlash('success', 'Your password has been changed successfully.');
            redirect('profile.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">My Profile</h1>
        <p class="text-muted small mb-0">
            Member since <?= e(date('d M Y', strtotime($user['created_at']))) ?> &middot;
            Account role: <span class="badge bg-teal-soft text-teal text-uppercase"><?= e($user['role']) ?></span>
        </p>
    </div>
    <a href="<?= BASE_URL ?>/my-orders.php" class="btn btn-outline-teal btn-sm">
        <i class="bi bi-box-seam me-1"></i>View My Orders
    </a>
</div>

<div class="row g-4">
    <!-- Personal Information -->
    <div class="col-lg-7">
        <div class="card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Personal Information</h2>

            <?php if ($profileError !== ''): ?>
                <div class="alert alert-danger"><?= e($profileError) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/profile.php">
                <?= csrfField() ?>
                <input type="hidden" name="form_type" value="update_profile">

                <div class="mb-3">
                    <label for="email" class="form-label fw-medium">Email Address</label>
                    <input type="email" id="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                    <div class="form-text">Email address cannot be changed.</div>
                </div>

                <div class="mb-3">
                    <label for="name" class="form-label fw-medium">Full Name *</label>
                    <input type="text" id="name" name="name" class="form-control"
                           value="<?= e($_POST['name'] ?? $user['name']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label fw-medium">Phone Number</label>
                    <input type="text" id="phone" name="phone" class="form-control"
                           value="<?= e($_POST['phone'] ?? ($user['phone'] ?? '')) ?>">
                </div>

                <div class="mb-4">
                    <label for="address" class="form-label fw-medium">Default Shipping Address</label>
                    <textarea id="address" name="address" class="form-control" rows="3"><?= e($_POST['address'] ?? ($user['address'] ?? '')) ?></textarea>
                </div>

                <button type="submit" class="btn btn-teal px-4 fw-semibold">Save Changes</button>
            </form>
        </div>
    </div>

    <!-- Change Password -->
    <div class="col-lg-5">
        <div class="card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Change Password</h2>

            <?php if ($passwordError !== ''): ?>
                <div class="alert alert-danger"><?= e($passwordError) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/profile.php">
                <?= csrfField() ?>
                <input type="hidden" name="form_type" value="change_password">

                <div class="mb-3">
                    <label for="current_password" class="form-label fw-medium">Current Password *</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label fw-medium">New Password *</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required>
                    <div class="form-text">Minimum 6 characters.</div>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label fw-medium">Confirm New Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
                </div>

                <button type="submit" class="btn btn-outline-teal px-4 fw-semibold">Update Password</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>