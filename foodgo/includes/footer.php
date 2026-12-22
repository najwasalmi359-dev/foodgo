<?php
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$ordersMobileHref = is_admin() ? base_url('admin/orders.php') : base_url('customer/orders.php');
$accountMobileHref = is_logged_in() ? (is_admin() ? base_url('admin/dashboard.php') : base_url('customer/orders.php')) : base_url('login.php');
?>
</main>

<footer class="foodgo-footer">
    <div class="container">
        <div class="row align-items-center gy-3">
            <div class="col-md-4">
                <a href="<?= e(base_url('index.php')) ?>" class="brand-logo mb-1">
                    <span class="brand-icon"><i class="fa-solid fa-bowl-food"></i></span>
                    <span>Food<span style="color: var(--fg-primary);">Go</span></span>
                </a>
                <p class="text-muted small mb-0">Fresh Food, Fast Delivery. Pesan lebih mudah, hidup lebih praktis.</p>
            </div>
            <div class="col-md-5 text-md-center">
                <div class="d-inline-flex flex-wrap gap-3 footer-links">
                    <a href="<?= e(base_url('index.php')) ?>">Tentang Kami</a>
                    <a href="<?= e(base_url('menu.php')) ?>">Menu</a>
                    <a href="<?= e(base_url('customer/cart.php')) ?>">Keranjang</a>
                    <a href="<?= e($ordersMobileHref) ?>">Pesanan</a>
                </div>
            </div>
            <div class="col-md-3 text-md-end">
                <p class="text-muted small mb-0">&copy; <?= date('Y') ?> FoodGo. Semua hak dilindungi.</p>
            </div>
        </div>
    </div>
</footer>

<nav class="mobile-bottom-nav" aria-label="Navigasi Mobile">
    <a href="<?= e(base_url('index.php')) ?>" class="<?= ($currentScript === 'index.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-house"></i>
        <span>Home</span>
    </a>
    <a href="<?= e(base_url('menu.php')) ?>" class="<?= ($currentScript === 'menu.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-utensils"></i>
        <span>Menu</span>
    </a>
    <a href="<?= e(base_url('customer/cart.php')) ?>" class="<?= ($currentScript === 'cart.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-bag-shopping"></i>
        <span>Keranjang<?php if (cart_total_qty() > 0): ?> (<?= cart_total_qty() ?>)<?php endif; ?></span>
    </a>
    <a href="<?= e($ordersMobileHref) ?>" class="<?= ($currentScript === 'orders.php') ? 'active' : '' ?>">
        <i class="fa-solid fa-receipt"></i>
        <span>Pesanan</span>
    </a>
    <a href="<?= e($accountMobileHref) ?>" class="<?= ($currentScript === 'login.php' || $currentScript === 'register.php' || $currentScript === 'dashboard.php') ? 'active' : '' ?>">
        <i class="fa-regular fa-user"></i>
        <span><?= is_logged_in() ? 'Akun' : 'Login' ?></span>
    </a>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>