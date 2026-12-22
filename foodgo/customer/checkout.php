<?php
require_once __DIR__ . '/../includes/auth.php';
require_login('login.php');

$cartData = get_cart_items($pdo);
if (empty($cartData['items'])) {
    set_flash('warning', 'Keranjang Anda kosong. Silakan pilih makanan terlebih dahulu.');
    header('Location: ' . base_url('menu.php'));
    exit;
}

$user = current_user();
$customerName = trim((string) ($user['full_name'] ?? ''));
$customerPhone = trim((string) ($user['phone'] ?? ''));
$shippingAddress = trim((string) ($user['address'] ?? ''));
$notes = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $customerName = trim((string) ($_POST['customer_name'] ?? ''));
        $customerPhone = trim((string) ($_POST['customer_phone'] ?? ''));
        $shippingAddress = trim((string) ($_POST['shipping_address'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        if ($customerName === '' || mb_strlen($customerName) < 3) {
            $errors[] = 'Nama pelanggan wajib diisi (minimal 3 karakter).';
        }
        if ($customerPhone === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $customerPhone)) {
            $errors[] = 'Nomor telepon wajib diisi dengan format yang valid.';
        }
        if ($shippingAddress === '' || mb_strlen($shippingAddress) < 8) {
            $errors[] = 'Alamat pengiriman wajib diisi secara lengkap.';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $productIds = array_column($cartData['items'], 'product_id');
                $placeholders = implode(',', array_fill(0, count($productIds), '?'));
                $prodStmt = $pdo->prepare("SELECT id, name, price, is_available FROM products WHERE id IN ({$placeholders})");
                $prodStmt->execute($productIds);
                $dbProducts = [];
                foreach ($prodStmt->fetchAll() as $pRow) {
                    $dbProducts[(int) $pRow['id']] = $pRow;
                }

                $verifiedItems = [];
                $serverTotal = 0.0;

                foreach ($cartData['items'] as $cItem) {
                    $pid = (int) $cItem['product_id'];
                    $qty = max(1, (int) $cItem['quantity']);
                    if (!isset($dbProducts[$pid]) || (int) $dbProducts[$pid]['is_available'] !== 1) {
                        throw new RuntimeException('Salah satu makanan pada pesanan sudah tidak tersedia.');
                    }
                    $dbPrice = (float) $dbProducts[$pid]['price'];
                    $lineSubtotal = $dbPrice * $qty;
                    $serverTotal += $lineSubtotal;
                    $verifiedItems[] = [
                        'product_id'   => $pid,
                        'product_name' => $dbProducts[$pid]['name'],
                        'unit_price'   => $dbPrice,
                        'quantity'     => $qty,
                        'subtotal'     => $lineSubtotal,
                    ];
                }

                $orderCode = 'FG-' . date('YmdHis') . '-' . random_int(100, 999);
                $insertOrder = $pdo->prepare("
                    INSERT INTO orders (
                        user_id, order_code, customer_name, customer_phone,
                        shipping_address, payment_method, total_amount, status, notes
                    ) VALUES (
                        :user_id, :order_code, :customer_name, :customer_phone,
                        :shipping_address, 'COD', :total_amount, 'Menunggu Konfirmasi', :notes
                    )
                ");
                $insertOrder->execute([
                    ':user_id'          => (int) $user['id'],
                    ':order_code'       => $orderCode,
                    ':customer_name'    => $customerName,
                    ':customer_phone'   => $customerPhone,
                    ':shipping_address' => $shippingAddress,
                    ':total_amount'     => $serverTotal,
                    ':notes'            => $notes !== '' ? $notes : null,
                ]);

                $orderId = (int) $pdo->lastInsertId();
                $insertItem = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, subtotal)
                    VALUES (:order_id, :product_id, :product_name, :unit_price, :quantity, :subtotal)
                ");
                foreach ($verifiedItems as $vItem) {
                    $insertItem->execute([
                        ':order_id'     => $orderId,
                        ':product_id'   => $vItem['product_id'],
                        ':product_name' => $vItem['product_name'],
                        ':unit_price'   => $vItem['unit_price'],
                        ':quantity'     => $vItem['quantity'],
                        ':subtotal'     => $vItem['subtotal'],
                    ]);
                }

                $pdo->commit();
                cart_clear();
                set_flash('success', 'Pesanan ' . $orderCode . ' berhasil dibuat dengan metode COD!');
                header('Location: ' . base_url('customer/orders.php?order=' . urlencode($orderCode)));
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'Gagal memproses pesanan: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Checkout Pesanan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Checkout Pesanan</h1>
    <p class="text-muted small mb-0">Lengkapi data pengiriman untuk menyelesaikan pesanan COD.</p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger rounded-4 small mb-4">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <form action="<?= e(base_url('customer/checkout.php')) ?>" method="post" class="soft-card">
            <?= csrf_field() ?>
            <h2 class="h5 fw-bold mb-3">Informasi Pengiriman</h2>
            <div class="mb-3">
                <label for="customer_name" class="form-label fw-medium small">Nama Pelanggan <span class="text-danger">*</span></label>
                <input type="text" id="customer_name" name="customer_name" value="<?= e($customerName) ?>" class="form-control rounded-3 py-2" required>
            </div>
            <div class="mb-3">
                <label for="customer_phone" class="form-label fw-medium small">Nomor Telepon <span class="text-danger">*</span></label>
                <input type="text" id="customer_phone" name="customer_phone" value="<?= e($customerPhone) ?>" class="form-control rounded-3 py-2" placeholder="081234567890" required>
            </div>
            <div class="mb-3">
                <label for="shipping_address" class="form-label fw-medium small">Alamat Pengiriman <span class="text-danger">*</span></label>
                <textarea id="shipping_address" name="shipping_address" rows="3" class="form-control rounded-3" placeholder="Nama jalan, nomor rumah, patokan, kecamatan..." required><?= e($shippingAddress) ?></textarea>
            </div>
            <div class="mb-4">
                <label for="notes" class="form-label fw-medium small">Catatan Tambahan (Opsional)</label>
                <input type="text" id="notes" name="notes" value="<?= e($notes) ?>" class="form-control rounded-3 py-2" placeholder="Contoh: Jangan terlalu pedas">
            </div>
            <div class="p-3 rounded-3 mb-4" style="background-color: var(--fg-cream); border: 1px solid var(--fg-border);">
                <div class="fw-semibold small mb-1"><i class="fa-solid fa-money-bill-wave me-2" style="color: var(--fg-primary);"></i>Metode Pembayaran: COD (Cash on Delivery)</div>
                <div class="text-muted small">Pembayaran dilakukan tunai kepada pengantar saat makanan tiba di alamat tujuan.</div>
            </div>
            <button type="submit" class="btn-foodgo w-100 py-2">
                <i class="fa-solid fa-check-circle"></i>
                <span>Buat Pesanan</span>
            </button>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="cream-box">
            <h2 class="h5 fw-bold mb-3">Ringkasan Pesanan</h2>
            <div class="list-group list-group-flush bg-transparent mb-3">
                <?php foreach ($cartData['items'] as $item): ?>
                    <div class="list-group-item bg-transparent px-0 d-flex justify-content-between align-items-start border-bottom">
                        <div class="pe-2">
                            <div class="fw-semibold small"><?= e($item['name']) ?></div>
                            <div class="text-muted" style="font-size: 0.78rem;"><?= (int) $item['quantity'] ?> x <?= e(format_rupiah($item['unit_price'])) ?></div>
                        </div>
                        <span class="fw-semibold small"><?= e(format_rupiah($item['subtotal'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-2">
                <span class="fw-bold">Total Pembayaran</span>
                <span class="fs-5 fw-bold" style="color: var(--fg-primary);"><?= e(format_rupiah($cartData['subtotal'])) ?></span>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>