</div><!-- /.container -->
</main>

<footer class="tnv-footer py-4 mt-5">
    <div class="container">
        <div class="row gy-3 align-items-center">
            <div class="col-md-5">
                <h5 class="text-white fw-bold mb-1">
                    <i class="bi bi-bag-check-fill text-info me-1"></i><?= e(SITE_NAME) ?>
                </h5>
                <p class="small mb-0 text-secondary">
                    Reliable, fast, and secure e-commerce platform built with Core PHP, MySQL &amp; Bootstrap 5.
                </p>
            </div>
            <div class="col-md-4">
                <ul class="list-inline mb-0 small">
                    <li class="list-inline-item me-3"><a href="<?= BASE_URL ?>/index.php">Home</a></li>
                    <li class="list-inline-item me-3"><a href="<?= BASE_URL ?>/products.php">Products</a></li>
                    <li class="list-inline-item me-3"><a href="<?= BASE_URL ?>/cart.php">Cart</a></li>
                    <li class="list-inline-item"><a href="<?= BASE_URL ?>/my-orders.php">Orders</a></li>
                </ul>
            </div>
            <div class="col-md-3 text-md-end small text-secondary">
                &copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All rights reserved.
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>