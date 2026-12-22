<?php
require_once __DIR__ . '/../includes/auth.php';
require_login('login.php');

$pageTitle = 'Riwayat Pesanan';
require_once __DIR__ . '/../includes/header.php';

$user = current_user();
$userId = (int) $user['id'];
$highlightCode = isset($_GET['order']) ? trim((string) $_GET['order']) : '';

$stmt = $pdo->prepare("
    SELECT id, order_code, customer_name, customer_phone, shipping_address,
           payment_method, total_amount, status, notes, created_at
    FROM orders WHERE user_id = :user_id ORDER BY created_at DESC, id DESC
");
$stmt->execute([':user_id' => $userId]);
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

function order_status_badge_class(string $status): string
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

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Riwayat Pesanan Saya</h1>
        <p class="text-muted small mb-0">Pantau status pesanan dan rincian item makanan yang telah dipesan.</p>
    </div>
    <a href="<?= e(base_url('menu.php')) ?>" class="btn-foodgo">
        <i class="fa-solid fa-utensils"></i>
        <span>Pesan Lagi</span>
    </a>
</div>

<?php if (empty($orders)): ?>
    <div class="soft-card text-center py-5">
        <i class="fa-solid fa-receipt fa-3x mb-3 text-muted"></i>
        <h2 class="h5 fw-bold">Belum ada pesanan</h2>
        <p class="text-muted small mb-4">Kamu belum pernah membuat pesanan di FoodGo.</p>
        <a href="<?= e(base_url('menu.php')) ?>" class="btn-foodgo">Mulai Pesan Makanan</a>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-4">
        <?php foreach ($orders as $order): ?>
            <?php
            $oid = (int) $order['id'];
            $orderItems = $itemsByOrder[$oid] ?? [];
            $isHighlighted = ($highlightCode !== '' && $highlightCode === $order['order_code']);
            ?>
            <div class="soft-card" style="<?= $isHighlighted ? 'border-color: var(--fg-primary); border-width: 2px;' : '' ?>">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 mb-3 border-bottom">
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold fs-6"><?= e($order['order_code']) ?></span>
                            <span class="status-badge <?= e(order_status_badge_class($order['status'])) ?>"><?= e($order['status']) ?></span>
                        </div>
                        <div class="text-muted small mt-1">
                            <i class="fa-regular fa-clock me-1"></i><?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?> WIB
                            &bull; Pembayaran: <strong><?= e($order['payment_method']) ?></strong>
                        </div>
                    </div>
                    <div class="text-md-end">
                        <div class="text-muted small">Total Pembayaran</div>
                        <div class="fw-bold fs-5" style="color: var(--fg-primary);"><?= e(format_rupiah($order['total_amount'])) ?></div>
                    </div>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr class="text-muted small">
                                <th>Item Makanan</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderItems as $it): ?>
                                <tr>
                                    <td class="fw-medium small"><?= e($it['product_name']) ?></td>
                                    <td class="text-center small"><?= (int) $it['quantity'] ?></td>
                                    <td class="text-end small"><?= e(format_rupiah($it['unit_price'])) ?></td>
                                    <td class="text-end fw-semibold small"><?= e(format_rupiah($it['subtotal'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="p-3 rounded-3 small" style="background-color: var(--fg-cream);">
                    <div class="fw-semibold mb-1">Tujuan Pengiriman:</div>
                    <div class="text-muted"><?= e($order['customer_name']) ?> (<?= e($order['customer_phone']) ?>) &mdash; <?= e($order['shipping_address']) ?></div>
                    <?php if (!empty($order['notes'])): ?>
                        <div class="text-muted mt-1"><strong>Catatan:</strong> <?= e($order['notes']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>