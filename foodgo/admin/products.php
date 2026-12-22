<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

function handle_food_image_upload(array $file, ?string &$errorMsg): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'Terjadi kesalahan saat mengunggah gambar.';
        return null;
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        $errorMsg = 'Ukuran gambar maksimal 2 MB.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowedMimes[$mime])) {
        $errorMsg = 'Format gambar harus JPG, PNG, atau WEBP.';
        return null;
    }

    $uploadDir = __DIR__ . '/../assets/images/foods/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $newFilename = 'food-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $allowedMimes[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newFilename)) {
        $errorMsg = 'Gagal menyimpan file gambar ke server.';
        return null;
    }
    return $newFilename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Token keamanan tidak valid.');
        header('Location: ' . base_url('admin/products.php'));
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: 0;
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = (float) ($_POST['price'] ?? 0);
        $isPopular = isset($_POST['is_popular']) ? 1 : 0;
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        $errors = [];
        if ($categoryId <= 0) { $errors[] = 'Kategori makanan wajib dipilih.'; }
        if ($name === '') { $errors[] = 'Nama makanan wajib diisi.'; }
        if ($price <= 0) { $errors[] = 'Harga makanan harus lebih dari 0.'; }

        $uploadError = null;
        $uploadedFilename = null;
        if (empty($errors) && isset($_FILES['image'])) {
            $uploadedFilename = handle_food_image_upload($_FILES['image'], $uploadError);
            if ($uploadError !== null) { $errors[] = $uploadError; }
        }

        if (!empty($errors)) {
            set_flash('danger', implode(' ', $errors));
            $redirect = ($action === 'update' && $id > 0) ? 'admin/products.php?edit=' . $id : 'admin/products.php';
            header('Location: ' . base_url($redirect));
            exit;
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare("
                INSERT INTO products (category_id, name, description, price, image, is_popular, is_available)
                VALUES (:category_id, :name, :description, :price, :image, :is_popular, :is_available)
            ");
            $stmt->execute([
                ':category_id'  => $categoryId,
                ':name'         => $name,
                ':description'  => $description !== '' ? $description : null,
                ':price'        => $price,
                ':image'        => $uploadedFilename ?? 'default-food.png',
                ':is_popular'   => $isPopular,
                ':is_available' => $isAvailable,
            ]);
            set_flash('success', 'Makanan "' . $name . '" berhasil ditambahkan.');
        } else {
            $oldStmt = $pdo->prepare("SELECT image FROM products WHERE id = :id LIMIT 1");
            $oldStmt->execute([':id' => $id]);
            $oldProd = $oldStmt->fetch();
            if ($oldProd) {
                $stmt = $pdo->prepare("
                    UPDATE products SET category_id = :category_id, name = :name, description = :description,
                    price = :price, image = :image, is_popular = :is_popular, is_available = :is_available WHERE id = :id
                ");
                $stmt->execute([
                    ':category_id'  => $categoryId,
                    ':name'         => $name,
                    ':description'  => $description !== '' ? $description : null,
                    ':price'        => $price,
                    ':image'        => $uploadedFilename ?? $oldProd['image'],
                    ':is_popular'   => $isPopular,
                    ':is_available' => $isAvailable,
                    ':id'           => $id,
                ]);
                set_flash('success', 'Data makanan "' . $name . '" berhasil diperbarui.');
            }
        }
        header('Location: ' . base_url('admin/products.php'));
        exit;
    }

    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        if ($id > 0) {
            $usedStmt = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = :id");
            $usedStmt->execute([':id' => $id]);
            if ((int) $usedStmt->fetchColumn() > 0) {
                $pdo->prepare("UPDATE products SET is_available = 0 WHERE id = :id")->execute([':id' => $id]);
                set_flash('warning', 'Makanan sudah tercatat dalam riwayat pesanan, sehingga statusnya diubah menjadi Nonaktif.');
            } else {
                $pdo->prepare("DELETE FROM products WHERE id = :id")->execute([':id' => $id]);
                set_flash('info', 'Makanan berhasil dihapus.');
            }
        }
        header('Location: ' . base_url('admin/products.php'));
        exit;
    }
}

$pageTitle = 'Manajemen Makanan';
require_once __DIR__ . '/../includes/header.php';

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0;
$editProduct = null;
if ($editId > 0) {
    $eStmt = $pdo->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
    $eStmt->execute([':id' => $editId]);
    $editProduct = $eStmt->fetch() ?: null;
}

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
$products = $pdo->query("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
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
                <a href="<?= e(base_url('admin/products.php')) ?>" class="foodgo-nav-link active d-flex align-items-center gap-2"><i class="fa-solid fa-burger" style="width: 18px;"></i><span>Manajemen Makanan</span></a>
                <a href="<?= e(base_url('admin/categories.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-tags" style="width: 18px;"></i><span>Manajemen Kategori</span></a>
                <a href="<?= e(base_url('admin/orders.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-receipt" style="width: 18px;"></i><span>Manajemen Pesanan</span></a>
                <hr class="my-2">
                <a href="<?= e(base_url('index.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-store" style="width: 18px;"></i><span>Lihat Website</span></a>
                <a href="<?= e(base_url('logout.php')) ?>" class="foodgo-nav-link text-danger d-flex align-items-center gap-2"><i class="fa-solid fa-right-from-bracket" style="width: 18px;"></i><span>Logout</span></a>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="cream-box mb-4">
            <h1 class="h4 fw-bold mb-1">Manajemen Makanan</h1>
            <p class="text-muted small mb-0">Tambah menu baru, perbarui harga dan foto, atau hapus makanan.</p>
        </div>

        <div class="soft-card mb-4">
            <h2 class="h6 fw-bold mb-3"><?= $editProduct ? 'Edit Makanan: ' . e($editProduct['name']) : 'Tambah Makanan Baru' ?></h2>
            <form action="<?= e(base_url('admin/products.php')) ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editProduct ? 'update' : 'create' ?>">
                <?php if ($editProduct): ?><input type="hidden" name="id" value="<?= (int) $editProduct['id'] ?>"><?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label small fw-medium">Nama Makanan <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="<?= e($editProduct['name'] ?? '') ?>" class="form-control rounded-3" placeholder="Contoh: Nasi Goreng Spesial" required>
                    </div>
                    <div class="col-md-3">
                        <label for="category_id" class="form-label small fw-medium">Kategori <span class="text-danger">*</span></label>
                        <select id="category_id" name="category_id" class="form-select rounded-3" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= ((int) ($editProduct['category_id'] ?? 0) === (int) $cat['id']) ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="price" class="form-label small fw-medium">Harga (Rp) <span class="text-danger">*</span></label>
                        <input type="number" id="price" name="price" step="500" min="500" value="<?= e($editProduct ? (int) $editProduct['price'] : '') ?>" class="form-control rounded-3" placeholder="25000" required>
                    </div>
                    <div class="col-md-7">
                        <label for="description" class="form-label small fw-medium">Deskripsi Singkat</label>
                        <textarea id="description" name="description" rows="2" class="form-control rounded-3" placeholder="Jelaskan komposisi atau kelezatan makanan..."><?= e($editProduct['description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-5">
                        <label for="image" class="form-label small fw-medium">Foto Makanan (JPG/PNG/WEBP, Maks 2MB)</label>
                        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" class="form-control rounded-3">
                        <?php if ($editProduct): ?><div class="text-muted mt-1" style="font-size: 0.75rem;">Kosongkan jika tidak ingin mengganti foto.</div><?php endif; ?>
                    </div>
                    <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3 pt-2">
                        <div class="d-flex gap-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_popular" name="is_popular" <?= ((int) ($editProduct['is_popular'] ?? 0) === 1) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="is_popular">Tampilkan di Makanan Populer</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_available" name="is_available" <?= (!isset($editProduct) || (int) $editProduct['is_available'] === 1) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="is_available">Tersedia untuk Dipesan</label>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <?php if ($editProduct): ?><a href="<?= e(base_url('admin/products.php')) ?>" class="btn-foodgo-outline py-2">Batal</a><?php endif; ?>
                            <button type="submit" class="btn-foodgo py-2">
                                <i class="fa-solid fa-floppy-disk"></i>
                                <span><?= $editProduct ? 'Simpan Perubahan' : 'Tambah Makanan' ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="soft-card">
            <h2 class="h6 fw-bold mb-3">Daftar Menu Makanan (<?= count($products) ?>)</h2>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="text-muted small">
                            <th>Menu</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $prod): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= e(food_image_url($prod['image'], 120, 120)) ?>" alt="<?= e($prod['name']) ?>" style="width: 54px; height: 54px; object-fit: cover; border-radius: 12px;">
                                        <div>
                                            <div class="fw-semibold small">
                                                <?= e($prod['name']) ?>
                                                <?php if ((int) $prod['is_popular'] === 1): ?><span class="badge rounded-pill ms-1" style="background-color: var(--fg-primary-soft); color: var(--fg-primary); font-size: 0.68rem;">Populer</span><?php endif; ?>
                                            </div>
                                            <div class="text-muted" style="font-size: 0.76rem; max-width: 280px;"><?= e($prod['description'] ?? '-') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small"><?= e($prod['category_name']) ?></td>
                                <td class="fw-semibold small"><?= e(format_rupiah($prod['price'])) ?></td>
                                <td>
                                    <?php if ((int) $prod['is_available'] === 1): ?><span class="status-badge status-selesai">Aktif</span>
                                    <?php else: ?><span class="status-badge status-dibatalkan">Nonaktif</span><?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="<?= e(base_url('admin/products.php?edit=' . (int) $prod['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                        <form action="<?= e(base_url('admin/products.php')) ?>" method="post" class="m-0" onsubmit="return confirm('Yakin ingin menghapus makanan ini?');">
                                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $prod['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>