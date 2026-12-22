<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$allowedStatuses = ['Menunggu Konfirmasi', 'Diproses', 'Selesai', 'Dibatalkan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Token keamanan tidak valid.');
        header('Location: ' . base_url('admin/orders.php'));
        exit;
    }

    if ((string) ($_POST['action'] ?? '') === 'update_status') {
        $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT) ?: 0;
        $newStatus = trim((string) ($_POST['status'] ?? ''));

        if ($orderId > 0 && in_array($newStatus, $allowedStatuses, true)) {
            $stmt = $pdo->prepare("UPDATE orders SET status = :status WHERE id = :id");
            $stmt->execute([':status' => $newStatus, ':id' => $orderId]);
            set_flash('success', 'Status pesanan berhasil diperbarui menjadi "' . $newStatus . '".');
        } else {
            set_flash('danger', 'Status pesanan tidak valid.');
        }
        header('Location: ' . base_url('admin/orders.php'));
        exit;
    }
}

$pageTitle = 'Manajemen Pesanan';
require_once __DIR__ . '/../includes/header.php';

$statusFilter = isset($_GET['status']) ? trim((string) $_GET['status']) : '';
$sql = "SELECT o.*, u.email AS user_email FROM orders o JOIN users u ON o.user_id = u.id";
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= " WHERE o.status = :status";
    $params[':status'] = $statusFilter;
}
$sql .= " ORDER BY o.created_at DESC, o.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$itemsByOrder = [];
if (!empty($orders)) {
    $orderIds = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemStmt = $pdo->prepare("SELECT order_id, product_name, unit_price, quantity, subtotal FROM order_items WHERE order_id IN ({$placeholders}) ORDER BY id ASC");
    $itemStmt->execute($orderIds);
    foreach ($itemStmt->fetchAll() as $row) {
        $itemsByOrder[(int) $row['order_id']][] = $row;
    }
}

function admin_order_badge(string $status): string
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
                <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-gauge" style="width: 18px;"></i><span>Dashboard</span></a>
                <a href="<?= e(base_url('admin/products.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-burger" style="width: 18px;"></i><span>Manajemen Makanan</span></a>
                <a href="<?= e(base_url('admin/categories.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-tags" style="width: 18px;"></i><span>Manajemen Kategori</span></a>
                <a href="<?= e(base_url('admin/orders.php')) ?>" class="foodgo-nav-link active d-flex align-items-center gap-2"><i class="fa-solid fa-receipt" style="width: 18px;"></i><span>Manajemen Pesanan</span></a>
                <hr class="my-2">
                <a href="<?= e(base_url('index.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-store" style="width: 18px;"></i><span>Lihat Website</span></a>
                <a href="<?= e(base_url('logout.php')) ?>" class="foodgo-nav-link text-danger d-flex align-items-center gap-2"><i class="fa-solid fa-right-from-bracket" style="width: 18px;"></i><span>Logout</span></a>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="cream-box mb-4">
            <h1 class="h4 fw-bold mb-1">Manajemen Pesanan</h1>
            <p class="text-muted small mb-0">Periksa pesanan masuk, rincian item, dan perbarui status pengiriman.</p>
        </div>

        <div class="category-scroll mb-4">
            <a href="<?= e(base_url('admin/orders.php')) ?>" class="category-pill <?= ($statusFilter === '') ? 'active' : '' ?>">Semua Pesanan</a>
            <?php foreach ($allowedStatuses as $st): ?>
                <a href="<?= e(base_url('admin/orders.php?status=' . urlencode($st))) ?>" class="category-pill <?= ($statusFilter === $st) ? 'active' : '' ?>"><?= e($st) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($orders)): ?>
            <div class="soft-card text-center py-5 text-muted">Tidak ada pesanan pada filter status ini.</div>
        <?php else: ?>
            <div class="d-flex flex-column gap-4">
                <?php foreach ($orders as $ord): ?>
                    <?php $oid = (int) $ord['id']; $ordItems = $itemsByOrder[$oid] ?? []; ?>
                    <div class="soft-card">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 mb-3 border-bottom">
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-bold"><?= e($ord['order_code']) ?></span>
                                    <span class="status-badge <?= e(admin_order_badge($ord['status'])) ?>"><?= e($ord['status']) ?></span>
                                </div>
                                <div class="text-muted small mt-1">
                                    <?= e(date('d M Y, H:i', strtotime($ord['created_at']))) ?> WIB &bull; Akun: <?= e($ord['user_email']) ?>
                                </div>
                            </div>

                            <form action="<?= e(base_url('admin/orders.php')) ?>" method="post" class="d-flex align-items-center gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?= $oid ?>">
                                <select name="status" class="form-select form-select-sm rounded-pill" style="min-width: 195px;">
                                    <?php foreach ($allowedStatuses as $stOption): ?>
                                        <option value="<?= e($stOption) ?>" <?= ($ord['status'] === $stOption) ? 'selected' : '' ?>><?= e($stOption) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn-foodgo py-1 px-3" style="font-size: 0.82rem;">Simpan</button>
                            </form>
                        </div>

                        <div class="table-responsive mb-3">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr class="text-muted small">
                                        <th>Makanan</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Harga</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ordItems as $it): ?>
                                        <tr>
                                            <td class="small fw-medium"><?= e($it['product_name']) ?></td>
                                            <td class="text-center small"><?= (int) $it['quantity'] ?></td>
                                            <td class="text-end small"><?= e(format_rupiah($it['unit_price'])) ?></td>
                                            <td class="text-end small fw-semibold"><?= e(format_rupiah($it['subtotal'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" class="text-end small">Total Pembayaran (<?= e($ord['payment_method']) ?>):</th>
                                        <th class="text-end fw-bold" style="color: var(--fg-primary);"><?= e(format_rupiah($ord['total_amount'])) ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="p-3 rounded-3 small" style="background-color: var(--fg-cream);">
                            <strong>Penerima:</strong> <?= e($ord['customer_name']) ?> (<?= e($ord['customer_phone']) ?>)<br>
                            <strong>Alamat:</strong> <?= e($ord['shipping_address']) ?>
                            <?php if (!empty($ord['notes'])): ?><br><strong>Catatan:</strong> <?= e($ord['notes']) ?><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>