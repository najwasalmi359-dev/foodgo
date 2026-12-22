<?php
require_once __DIR__ . '/auth.php';

$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$currentDir = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$flash = get_flash();
$cartQty = cart_total_qty();
$user = current_user();
$searchPrefill = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$ordersHref = is_admin() ? base_url('admin/orders.php') : base_url('customer/orders.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - FoodGo' : 'FoodGo - Fresh Food, Fast Delivery.' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>

<nav class="foodgo-navbar">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between gap-3">
            <a href="<?= e(base_url('index.php')) ?>" class="brand-logo">
                <span class="brand-icon"><i class="fa-solid fa-bowl-food"></i></span>
                <span>Food<span style="color: var(--fg-primary);">Go</span></span>
            </a>

            <div class="d-none d-lg-flex align-items-center gap-2">
                <a href="<?= e(base_url('index.php')) ?>" class="foodgo-nav-link <?= ($currentScript === 'index.php' && $currentDir !== 'admin' && $currentDir !== 'customer') ? 'active' : '' ?>">Home</a>
                <a href="<?= e(base_url('menu.php')) ?>" class="foodgo-nav-link <?= ($currentScript === 'menu.php') ? 'active' : '' ?>">Menu</a>
                <a href="<?= e($ordersHref) ?>" class="foodgo-nav-link <?= ($currentScript === 'orders.php') ? 'active' : '' ?>">Pesanan</a>
                <?php if (is_admin()): ?>
                    <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="foodgo-nav-link <?= ($currentDir === 'admin' && $currentScript !== 'orders.php') ? 'active' : '' ?>">Dashboard Admin</a>
                <?php endif; ?>
            </div>

            <form action="<?= e(base_url('menu.php')) ?>" method="get" class="d-none d-md-block search-box-wrap">
                <i class="fa-solid fa-magnifying-glass search-icon"></i>
                <input type="text" name="q" value="<?= e($searchPrefill) ?>" class="form-control" placeholder="Cari makanan...">
            </form>

            <div class="d-flex align-items-center gap-2">
                <a href="<?= e(base_url('customer/cart.php')) ?>" class="btn-foodgo-outline position-relative" title="Keranjang">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span class="d-none d-sm-inline">Keranjang</span>
                    <?php if ($cartQty > 0): ?>
                        <span class="badge rounded-pill" style="background-color: var(--fg-primary); color: #fff; font-size: 0.72rem;"><?= $cartQty ?></span>
                    <?php endif; ?>
                </a>

                <?php if ($user): ?>
                    <div class="dropdown">
                        <button class="btn-foodgo dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-regular fa-user"></i>
                            <span class="d-none d-sm-inline"><?= e(explode(' ', $user['full_name'])[0]) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-semibold small"><?= e($user['full_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= e(strtoupper($user['role'])) ?></div>
                            </li>
                            <?php if (is_admin()): ?>
                                <li><a class="dropdown-item py-2" href="<?= e(base_url('admin/dashboard.php')) ?>"><i class="fa-solid fa-gauge me-2 text-warning"></i>Dashboard Admin</a></li>
                                <li><a class="dropdown-item py-2" href="<?= e(base_url('admin/orders.php')) ?>"><i class="fa-solid fa-receipt me-2 text-warning"></i>Kelola Pesanan</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item py-2" href="<?= e(base_url('customer/orders.php')) ?>"><i class="fa-solid fa-receipt me-2 text-warning"></i>Riwayat Pesanan</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="<?= e(base_url('logout.php')) ?>"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= e(base_url('login.php')) ?>" class="btn-foodgo-outline d-none d-sm-inline-flex">Login</a>
                    <a href="<?= e(base_url('register.php')) ?>" class="btn-foodgo">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="container my-4">
    <?php if ($flash): ?>
        <?php
        $alertMap = ['success' => 'alert-success', 'danger' => 'alert-danger', 'warning' => 'alert-warning', 'info' => 'alert-info'];
        $bsClass = $alertMap[$flash['type']] ?? 'alert-info';
        ?>
        <div class="alert <?= $bsClass ?> alert-dismissible fade show rounded-4 auto-dismiss-alert mb-4" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>