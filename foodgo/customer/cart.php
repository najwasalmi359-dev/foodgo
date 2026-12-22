<?php
require_once __DIR__ . '/../includes/auth.php';

function sanitize_return_url(string $url): string
{
    $url = trim($url);
    if ($url === '' || preg_match('#^https?://#i', $url)) {
        return base_url('menu.php');
    }
    return $url;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
        header('Location: ' . base_url('customer/cart.php'));
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add') {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
        $qty = max(1, min(99, filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?: 1));
        $returnTo = sanitize_return_url((string) ($_POST['return_to'] ?? ''));

        $stmt = $pdo->prepare("SELECT id, name, is_available FROM products WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $productId]);
        $prod = $stmt->fetch();

        if (!$prod || (int) $prod['is_available'] !== 1) {
            set_flash('danger', 'Makanan tidak ditemukan atau sedang tidak tersedia.');
        } else {
            cart_add_item($productId, $qty);
            set_flash('success', '"' . $prod['name'] . '" berhasil ditambahkan ke keranjang.');
        }
        header('Location: ' . $returnTo);
        exit;
    }

    if ($action === 'step') {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
        $delta = filter_input(INPUT_POST, 'delta', FILTER_VALIDATE_INT) ?: 0;
        if ($productId > 0 && isset($_SESSION['cart'][$productId])) {
            cart_set_qty($productId, (int) $_SESSION['cart'][$productId] + $delta);
            set_flash('success', 'Jumlah item diperbarui.');
        }
        header('Location: ' . base_url('customer/cart.php'));
        exit;
    }

    if ($action === 'update') {
        $quantities = $_POST['quantities'] ?? [];
        if (is_array($quantities)) {
            foreach ($quantities as $pid => $q) {
                cart_set_qty((int) $pid, (int) $q);
            }
            set_flash('success', 'Jumlah item di keranjang berhasil diperbarui.');
        }
        header('Location: ' . base_url('customer/cart.php'));
        exit;
    }

    if ($action === 'remove') {
        cart_remove_item(filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0);
        set_flash('info', 'Item dihapus dari keranjang.');
        header('Location: ' . base_url('customer/cart.php'));
        exit;
    }

    if ($action === 'clear') {
        cart_clear();
        set_flash('info', 'Keranjang belanja dikosongkan.');
        header('Location: ' . base_url('customer/cart.php'));
        exit;
    }
}

$pageTitle = 'Keranjang Belanja';
require_once __DIR__ . '/../includes/header.php';

$cartData = get_cart_items($pdo);
$cartItems = $cartData['items'];
$subtotal = $cartData['subtotal'];

if ($cartData['removed_notice']) {
    echo '<div class="alert alert-warning rounded-4 small">Beberapa item dihapus otomatis karena sudah tidak tersedia.</div>';
}
?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Keranjang Belanja</h1>
        <p class="text-muted small mb-0">Periksa kembali pesanan makananmu sebelum lanjut ke checkout.</p>
    </div>
    <a href="<?= e(base_url('menu.php')) ?>" class="btn-foodgo-outline">
        <i class="fa-solid fa-plus"></i>
        <span>Tambah Menu Lain</span>
    </a>
</div>

<?php if (empty($cartItems)): ?>
    <div class="soft-card text-center py-5">
        <i class="fa-solid fa-bag-shopping fa-3x mb-3" style="color: var(--fg-primary);"></i>
        <h2 class="h5 fw-bold">Keranjangmu masih kosong</h2>
        <p class="text-muted small mb-4">Yuk pilih makanan favoritmu terlebih dahulu.</p>
        <a href="<?= e(base_url('menu.php')) ?>" class="btn-foodgo">Jelajahi Menu</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <form action="<?= e(base_url('customer/cart.php')) ?>" method="post" class="soft-card">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="text-muted small border-bottom">
                                <th>Makanan</th>
                                <th>Harga</th>
                                <th style="width: 155px;">Jumlah</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= e(food_image_url($item['image'], 120, 120)) ?>" alt="<?= e($item['name']) ?>"
                                                 style="width: 60px; height: 60px; object-fit: cover; border-radius: 12px;" class="bg-light">
                                            <div>
                                                <div class="fw-semibold"><?= e($item['name']) ?></div>
                                                <div class="text-muted small"><?= e($item['category_name']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small fw-medium"><?= e(format_rupiah($item['unit_price'])) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <button type="submit" form="step-minus-<?= (int) $item['product_id'] ?>" class="btn btn-sm btn-outline-secondary rounded-circle" style="width:28px;height:28px;padding:0;">-</button>
                                            <input type="number" name="quantities[<?= (int) $item['product_id'] ?>]" value="<?= (int) $item['quantity'] ?>" min="0" max="99" class="form-control form-control-sm rounded-3 text-center" style="width: 56px;">
                                            <button type="submit" form="step-plus-<?= (int) $item['product_id'] ?>" class="btn btn-sm btn-outline-secondary rounded-circle" style="width:28px;height:28px;padding:0;">+</button>
                                        </div>
                                    </td>
                                    <td class="text-end fw-semibold"><?= e(format_rupiah($item['subtotal'])) ?></td>
                                    <td class="text-end">
                                        <button type="submit" form="remove-form-<?= (int) $item['product_id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill" title="Hapus item">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 mt-3 border-top">
                    <button type="submit" form="clear-cart-form" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <i class="fa-solid fa-broom me-1"></i> Kosongkan Keranjang
                    </button>
                    <button type="submit" class="btn-foodgo-outline py-2 px-3">
                        <i class="fa-solid fa-rotate"></i> Update Jumlah
                    </button>
                </div>
            </form>

            <?php foreach ($cartItems as $item): ?>
                <form id="step-minus-<?= (int) $item['product_id'] ?>" action="<?= e(base_url('customer/cart.php')) ?>" method="post" class="d-none">
                    <?= csrf_field() ?><input type="hidden" name="action" value="step"><input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>"><input type="hidden" name="delta" value="-1">
                </form>
                <form id="step-plus-<?= (int) $item['product_id'] ?>" action="<?= e(base_url('customer/cart.php')) ?>" method="post" class="d-none">
                    <?= csrf_field() ?><input type="hidden" name="action" value="step"><input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>"><input type="hidden" name="delta" value="1">
                </form>
                <form id="remove-form-<?= (int) $item['product_id'] ?>" action="<?= e(base_url('customer/cart.php')) ?>" method="post" class="d-none">
                    <?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                </form>
            <?php endforeach; ?>

            <form id="clear-cart-form" action="<?= e(base_url('customer/cart.php')) ?>" method="post" class="d-none">
                <?= csrf_field() ?><input type="hidden" name="action" value="clear">
            </form>
        </div>

        <div class="col-lg-4">
            <div class="cream-box">
                <h2 class="h5 fw-bold mb-3">Ringkasan Keranjang</h2>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Total Item</span>
                    <span class="fw-semibold"><?= (int) $cartData['total_qty'] ?> porsi</span>
                </div>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Subtotal</span>
                    <span class="fw-semibold"><?= e(format_rupiah($subtotal)) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 small">
                    <span class="text-muted">Metode Pembayaran</span>
                    <span class="fw-semibold">COD (Bayar di Tempat)</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="fw-bold">Total Pembayaran</span>
                    <span class="fs-5 fw-bold" style="color: var(--fg-primary);"><?= e(format_rupiah($subtotal)) ?></span>
                </div>
                <a href="<?= e(base_url('customer/checkout.php')) ?>" class="btn-foodgo w-100 py-2">
                    <span>Lanjut ke Checkout</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>