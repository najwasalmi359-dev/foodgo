<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

function make_slug(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'kategori-' . time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Token keamanan tidak valid.');
        header('Location: ' . base_url('admin/categories.php'));
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $icon = trim((string) ($_POST['icon'] ?? 'fa-utensils'));
        if ($name === '') {
            set_flash('danger', 'Nama kategori wajib diisi.');
        } else {
            $slug = make_slug($name);
            $check = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = :slug");
            $check->execute([':slug' => $slug]);
            if ((int) $check->fetchColumn() > 0) { $slug .= '-' . random_int(10, 99); }
            if (!preg_match('/^fa-[a-z0-9\-]+$/', $icon)) { $icon = 'fa-utensils'; }

            $stmt = $pdo->prepare("INSERT INTO categories (name, slug, icon) VALUES (:name, :slug, :icon)");
            $stmt->execute([':name' => $name, ':slug' => $slug, ':icon' => $icon]);
            set_flash('success', 'Kategori "' . $name . '" berhasil ditambahkan.');
        }
        header('Location: ' . base_url('admin/categories.php'));
        exit;
    }

    if ($action === 'update') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $name = trim((string) ($_POST['name'] ?? ''));
        $icon = trim((string) ($_POST['icon'] ?? 'fa-utensils'));
        if ($id <= 0 || $name === '') {
            set_flash('danger', 'Data kategori tidak valid.');
        } else {
            if (!preg_match('/^fa-[a-z0-9\-]+$/', $icon)) { $icon = 'fa-utensils'; }
            $slug = make_slug($name);
            $check = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = :slug AND id != :id");
            $check->execute([':slug' => $slug, ':id' => $id]);
            if ((int) $check->fetchColumn() > 0) { $slug .= '-' . $id; }

            $stmt = $pdo->prepare("UPDATE categories SET name = :name, slug = :slug, icon = :icon WHERE id = :id");
            $stmt->execute([':name' => $name, ':slug' => $slug, ':icon' => $icon, ':id' => $id]);
            set_flash('success', 'Kategori berhasil diperbarui.');
        }
        header('Location: ' . base_url('admin/categories.php'));
        exit;
    }

    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        if ($id > 0) {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = :id");
            $countStmt->execute([':id' => $id]);
            if ((int) $countStmt->fetchColumn() > 0) {
                set_flash('danger', 'Kategori tidak dapat dihapus karena masih memiliki produk makanan.');
            } else {
                $delStmt = $pdo->prepare("DELETE FROM categories WHERE id = :id");
                $delStmt->execute([':id' => $id]);
                set_flash('info', 'Kategori berhasil dihapus.');
            }
        }
        header('Location: ' . base_url('admin/categories.php'));
        exit;
    }
}

$pageTitle = 'Manajemen Kategori';
require_once __DIR__ . '/../includes/header.php';

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0;
$editCategory = null;
if ($editId > 0) {
    $eStmt = $pdo->prepare("SELECT id, name, slug, icon FROM categories WHERE id = :id LIMIT 1");
    $eStmt->execute([':id' => $editId]);
    $editCategory = $eStmt->fetch() ?: null;
}

$categories = $pdo->query("
    SELECT c.id, c.name, c.slug, c.icon, COUNT(p.id) AS total_products
    FROM categories c LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id, c.name, c.slug, c.icon ORDER BY c.id ASC
")->fetchAll();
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
                <a href="<?= e(base_url('admin/categories.php')) ?>" class="foodgo-nav-link active d-flex align-items-center gap-2"><i class="fa-solid fa-tags" style="width: 18px;"></i><span>Manajemen Kategori</span></a>
                <a href="<?= e(base_url('admin/orders.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-receipt" style="width: 18px;"></i><span>Manajemen Pesanan</span></a>
                <hr class="my-2">
                <a href="<?= e(base_url('index.php')) ?>" class="foodgo-nav-link d-flex align-items-center gap-2"><i class="fa-solid fa-store" style="width: 18px;"></i><span>Lihat Website</span></a>
                <a href="<?= e(base_url('logout.php')) ?>" class="foodgo-nav-link text-danger d-flex align-items-center gap-2"><i class="fa-solid fa-right-from-bracket" style="width: 18px;"></i><span>Logout</span></a>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="cream-box mb-4">
            <h1 class="h4 fw-bold mb-1">Manajemen Kategori</h1>
            <p class="text-muted small mb-0">Tambah, ubah, atau hapus kategori menu makanan FoodGo.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-5">
                <div class="soft-card">
                    <h2 class="h6 fw-bold mb-3"><?= $editCategory ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h2>
                    <form action="<?= e(base_url('admin/categories.php')) ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
                        <?php if ($editCategory): ?><input type="hidden" name="id" value="<?= (int) $editCategory['id'] ?>"><?php endif; ?>

                        <div class="mb-3">
                            <label for="name" class="form-label small fw-medium">Nama Kategori <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" value="<?= e($editCategory['name'] ?? '') ?>" class="form-control rounded-3" placeholder="Contoh: Seafood" required>
                        </div>

                        <div class="mb-3">
                            <label for="icon" class="form-label small fw-medium">Ikon Font Awesome</label>
                            <select id="icon" name="icon" class="form-select rounded-3">
                                <?php
                                $iconOptions = [
                                    'fa-bowl-rice'      => 'Mangkuk Nasi (fa-bowl-rice)',
                                    'fa-bowl-food'      => 'Mangkuk Mie/Kuah (fa-bowl-food)',
                                    'fa-drumstick-bite' => 'Ayam/Daging (fa-drumstick-bite)',
                                    'fa-burger'         => 'Burger/Cepat Saji (fa-burger)',
                                    'fa-glass-water'    => 'Minuman (fa-glass-water)',
                                    'fa-mug-hot'        => 'Kopi/Minuman Hangat (fa-mug-hot)',
                                    'fa-cookie-bite'    => 'Snack/Dessert (fa-cookie-bite)',
                                    'fa-utensils'       => 'Umum (fa-utensils)',
                                ];
                                $selectedIcon = $editCategory['icon'] ?? 'fa-utensils';
                                foreach ($iconOptions as $val => $label):
                                ?>
                                    <option value="<?= e($val) ?>" <?= ($selectedIcon === $val) ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn-foodgo w-100 py-2"><?= $editCategory ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
                            <?php if ($editCategory): ?><a href="<?= e(base_url('admin/categories.php')) ?>" class="btn-foodgo-outline py-2">Batal</a><?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-md-7">
                <div class="soft-card">
                    <h2 class="h6 fw-bold mb-3">Daftar Kategori</h2>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th>Kategori</th>
                                    <th>Slug</th>
                                    <th class="text-center">Menu</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td class="fw-semibold small"><i class="fa-solid <?= e($cat['icon']) ?> me-2" style="color: var(--fg-primary);"></i><?= e($cat['name']) ?></td>
                                        <td class="text-muted small"><?= e($cat['slug']) ?></td>
                                        <td class="text-center small"><?= (int) $cat['total_products'] ?></td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-1">
                                                <a href="<?= e(base_url('admin/categories.php?edit=' . (int) $cat['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                                <form action="<?= e(base_url('admin/categories.php')) ?>" method="post" class="m-0" onsubmit="return confirm('Hapus kategori ini?');">
                                                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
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
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>