<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Dashboard Admin';
require_once __DIR__ . '/../includes/header.php';

$totalOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalProducts = (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalSales = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'Dibatalkan'")->fetchColumn();
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Menunggu Konfirmasi'")->fetchColumn();

$recentOrders = $pdo->query("
    SELECT id, order_code, customer_name, customer_phone, total_amount, status, created_at
    FROM orders ORDER BY created_at DESC, id DESC LIMIT 6
")->fetchAll();

function admin_dash_status_badge(string $status): string
{
    return match ($status) {
        'Menunggu Konfirmasi' => 'status-menunggu',
        'Diproses'            => 'status-diproses',
        'Selesai'             => 'status-selesai',
        'Dibatalkan'          => 'status-dibatalkan',
        default               => 'status-menunggu',
    };
}
?>

<div class="row g-4">
    <div class="col-lg-3">
        <div class="soft-card p-3">
            <div class="px-2 pb-2 mb-2 border-bottom">
                <div class="fw-bold" style="color: var(--fg-primary);">Panel Admin FoodGo</div>
                <div class="text-muted small">Kelola toko & pesanan</div>
            </div>
            <div class="nav flex-column nav-pills gap-1">
                <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="foodgo-nav-link active d-flex align-items-center gap-2"><i class="fa-solid fa-gauge" style="width: 18px;"></i><span>Dashboard</span></a>
                <a href="<?= e(base_url('admin/products.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-burger" style="width: 18px;"></i><span>Manajemen Makanan</span></a>
                <a href="<?= e(base_url('admin/categories.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-tags" style="width: 18px;"></i><span>Manajemen Kategori</span></a>
                <a href="<?= e(base_url('admin/orders.php')) ?>" class="foodgo-nav-link d-flex align-items-center justify-content-between">
                    <span class="d-flex align-items-center gap-2"><i class="fa-solid fa-receipt" style="width: 18px;"></i><span>Manajemen Pesanan</span></span>
                    <?php if ($pendingOrders > 0): ?><span class="badge rounded-pill" style="background-color: var(--fg-primary);"><?= $pendingOrders ?></span><?php endif; ?>
                </a>
                <hr class="my-2">
                <a href="<?= e(base_url('index.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-store" style="width: 18px;"></i><span>Lihat Website</span></a>
                <a href="<?= e(base_url('logout.php')) ?>" class="foodgo-nav-link text-danger d-flex align-items-center gap-2"><i class="fa-solid fa-right-from-bracket" style="width: 18px;"></i><span>Logout</span></a>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="cream-box mb-4">
            <h1 class="h4 fw-bold mb-1">Dashboard Admin</h1>
            <p class="text-muted small mb-0">Ringkasan operasional pemesanan makanan online FoodGo.</p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="soft-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Jumlah Pesanan</span>
                        <span class="brand-icon" style="width: 36px; height: 36px;"><i class="fa-solid fa-receipt"></i></span>
                    </div>
                    <div class="h3 fw-bold mb-1"><?= $totalOrders ?></div>
                    <div class="text-muted" style="font-size: 0.78rem;"><?= $pendingOrders ?> menunggu konfirmasi</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="soft-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Jumlah Makanan</span>
                        <span class="brand-icon" style="width: 36px; height: 36px;"><i class="fa-solid fa-bowl-food"></i></span>
                    </div>
                    <div class="h3 fw-bold mb-1"><?= $totalProducts ?></div>
                    <div class="text-muted" style="font-size: 0.78rem;">Total menu terdaftar</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="soft-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Total Penjualan</span>
                        <span class="brand-icon" style="width: 36px; height: 36px;"><i class="fa-solid fa-wallet"></i></span>
                    </div>
                    <div class="h4 fw-bold mb-1" style="color: var(--fg-primary);"><?= e(format_rupiah($totalSales)) ?></div>
                    <div class="text-muted" style="font-size: 0.78rem;">Tidak termasuk pesanan dibatalkan</div>
                </div>
            </div>
        </div>

        <div class="soft-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">Pesanan Terbaru</h2>
                <a href="<?= e(base_url('admin/orders.php')) ?>" class="section-link">Kelola Semua <i class="fa-solid fa-arrow-right ms-1"></i></a>
            </div>
            <?php if (empty($recentOrders)): ?>
                <p class="text-muted small mb-0">Belum ada pesanan masuk.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="text-muted small">
                                <th>No. Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $ord): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= e($ord['order_code']) ?></td>
                                    <td class="small">
                                        <div><?= e($ord['customer_name']) ?></div>
                                        <div class="text-muted" style="font-size: 0.76rem;"><?= e($ord['customer_phone']) ?></div>
                                    </td>
                                    <td class="fw-semibold small"><?= e(format_rupiah($ord['total_amount'])) ?></td>
                                    <td><span class="status-badge <?= e(admin_dash_status_badge($ord['status'])) ?>"><?= e($ord['status']) ?></span></td>
                                    <td class="text-muted small"><?= e(date('d M Y, H:i', strtotime($ord['created_at']))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>