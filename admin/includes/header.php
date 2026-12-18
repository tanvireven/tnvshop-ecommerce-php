<?php
// Fetch categories for navbar dropdown
$navCategories = $pdo->query('SELECT id, name, slug FROM categories ORDER BY name ASC')->fetchAll();
$cartItemCount = getCartCount($pdo, currentUserId());
$currentPage   = basename($_SERVER['PHP_SELF']);
$pageTitle     = isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME . ' - Online Store';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <!-- Bootstrap 5 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg tnv-navbar sticky-top py-2">
    <div class="container">
        <a class="navbar-brand fs-4 d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
            <i class="bi bi-bag-check-fill"></i>
            <span><?= e(SITE_NAME) ?></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active fw-semibold text-teal' : '' ?>"
                       href="<?= BASE_URL ?>/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'products.php' ? 'active fw-semibold text-teal' : '' ?>"
                       href="<?= BASE_URL ?>/products.php">Products</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Categories
                    </a>
                    <ul class="dropdown-menu shadow-sm">
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/products.php">All Categories</a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <?php foreach ($navCategories as $navCat): ?>
                            <li>
                                <a class="dropdown-item"
                                   href="<?= BASE_URL ?>/products.php?category=<?= urlencode($navCat['slug']) ?>">
                                    <?= e($navCat['name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            </ul>

            <!-- Live AJAX Search Form -->
            <form class="live-search-wrapper me-lg-3 my-2 my-lg-0"
                  action="<?= BASE_URL ?>/products.php"
                  method="GET"
                  role="search">
                <div class="input-group input-group-sm">
                    <input type="search"
                           id="liveSearchInput"
                           name="q"
                           class="form-control"
                           placeholder="Search products..."
                           value="<?= e($_GET['q'] ?? '') ?>"
                           autocomplete="off"
                           aria-label="Search products"
                           data-endpoint="<?= BASE_URL ?>/search-suggestions.php"
                           data-results-url="<?= BASE_URL ?>/products.php">
                    <button class="btn btn-teal" type="submit" aria-label="Search">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
                <div id="liveSearchDropdown" class="live-search-dropdown d-none" role="listbox" aria-label="Search suggestions"></div>
            </form>

            <!-- Right Actions -->
            <ul class="navbar-nav align-items-lg-center gap-1">
                <li class="nav-item">
                    <a class="nav-link position-relative d-inline-flex align-items-center gap-1"
                       href="<?= BASE_URL ?>/cart.php">
                        <i class="bi bi-cart3 fs-5"></i>
                        <span>Cart</span>
                        <?php if ($cartItemCount > 0): ?>
                            <span class="badge rounded-pill bg-teal ms-1"><?= $cartItemCount ?></span>
                        <?php endif; ?>
                    </a>
                </li>

                <?php if (isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-1 fw-medium"
                           href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-5 text-teal"></i>
                            <span><?= e($_SESSION['user_name'] ?? 'Account') ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <?php if (isAdmin()): ?>
                                <li>
                                    <a class="dropdown-item fw-semibold text-teal" href="<?= BASE_URL ?>/admin/dashboard.php">
                                        <i class="bi bi-speedometer2 me-2"></i>Admin Dashboard
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li>
                                <a class="dropdown-item" href="<?= BASE_URL ?>/profile.php">
                                    <i class="bi bi-person me-2"></i>My Profile
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= BASE_URL ?>/my-orders.php">
                                    <i class="bi bi-box-seam me-2"></i>My Orders
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-outline-teal btn-sm px-3" href="<?= BASE_URL ?>/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-teal btn-sm px-3" href="<?= BASE_URL ?>/register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="py-4">
    <div class="container">
        <?php displayFlash(); ?>