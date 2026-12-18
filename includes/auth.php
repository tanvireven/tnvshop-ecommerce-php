<?php
// ==========================================================
// TNVShop - Authentication & Authorization Functions
// ==========================================================

/**
 * Check if any user is currently logged in.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if the logged-in user has the admin role.
 */
function isAdmin(): bool
{
    return isLoggedIn() && (($_SESSION['user_role'] ?? '') === 'admin');
}

/**
 * Get the logged-in user's ID, or null if guest.
 */
function currentUserId(): ?int
{
    return isLoggedIn() ? (int)$_SESSION['user_id'] : null;
}

/**
 * Fetch the fresh user record from the database for the current session.
 */
function getCurrentUser(PDO $pdo): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, name, email, phone, address, role, status, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        logoutUser();
        return null;
    }

    return $user;
}

/**
 * Require authentication to access customer-only pages (cart, checkout, profile, orders).
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

/**
 * Protect all admin pages from guests and regular customers.
 */
function requireAdmin(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in with an administrator account.');
        redirect('login.php');
    }

    if (!isAdmin()) {
        setFlash('danger', 'Access denied. Administrator privileges are required.');
        redirect('index.php');
    }
}

/**
 * Authenticate a user by email and password.
 * Returns ['success' => bool, 'error' => ?string, 'role' => ?string]
 */
function loginUser(PDO $pdo, string $email, string $password): array
{
    $email = trim(strtolower($email));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        return ['success' => false, 'error' => 'Please enter a valid email and password.', 'role' => null];
    }

    $stmt = $pdo->prepare('SELECT id, name, email, password, role, status FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Verify user exists and hashed password matches
    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'error' => 'Invalid email or password.', 'role' => null];
    }

    if ($user['status'] !== 'active') {
        return ['success' => false, 'error' => 'Your account has been deactivated. Please contact support.', 'role' => null];
    }

    // Prevent session fixation attacks
    session_regenerate_id(true);

    $_SESSION['user_id']    = (int)$user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role']  = $user['role'];

    return ['success' => true, 'error' => null, 'role' => $user['role']];
}

/**
 * Register a new customer account with bcrypt password hashing.
 * Returns ['success' => bool, 'error' => ?string]
 */
function registerUser(
    PDO $pdo,
    string $name,
    string $email,
    string $password,
    string $phone = '',
    string $address = ''
): array {
    $name = trim($name);
    $email = trim(strtolower($email));
    $phone = trim($phone);
    $address = trim($address);

    if (strlen($name) < 2) {
        return ['success' => false, 'error' => 'Full name must be at least 2 characters.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Please enter a valid email address.'];
    }

    if (strlen($password) < 6) {
        return ['success' => false, 'error' => 'Password must be at least 6 characters long.'];
    }

    // Check if email already exists
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        return ['success' => false, 'error' => 'An account with this email already exists.'];
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password, phone, address, role, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$name, $email, $hashedPassword, $phone ?: null, $address ?: null, 'customer', 'active']);

    return ['success' => true, 'error' => null];
}

/**
 * Safely clear session data and destroy the session.
 */
function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}