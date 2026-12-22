<?php
$pageTitle = 'Menu Makanan';
require_once __DIR__ . '/includes/header.php';

$selectedCategory = isset($_GET['category']) ? trim((string) $_GET['category']) : '';
$searchQuery = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$categories = $pdo->query("SELECT id, name, slug, icon FROM categories ORDER BY id ASC")->fetchAll();

$sql = "
    SELECT p.id, p.name, p.description, p.price, p.image, p.is_popular, c.name AS category_name, c.slug AS category_slug
    FROM products p JOIN categories c ON p.category_id = c.id
    WHERE p.is_available = 1
";
$params = [];

if ($selectedCategory !== '' && $selectedCategory !== 'all') {
    $sql .= " AND c.slug = :category_slug";
    $params[':category_slug'] = $selectedCategory;
}
if ($searchQuery !== '') {
    $sql .= " AND (p.name LIKE :q_name OR p.description LIKE :q_desc)";
    $params[':q_name'] = '%' . $searchQuery . '%';
    $params[':q_desc'] = '%' . $searchQuery . '%';
}
$sql .= " ORDER BY p.is_popular DESC, p.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$foods = $stmt->fetchAll();
?>

<div class="cream-box mb-4">
    <div class="row align-items-center gy-3">
        <div class="col-md-6">
            <h1 class="h3 fw-bold mb-1">Menu Makanan FoodGo</h1>
            <p class="text-muted small mb-0">Pilih makanan favoritmu, atur jumlah di keranjang, lalu pesan dengan COD.</p>
        </div>
        <div class="col-md-6">
            <form action="<?= e(base_url('menu.php')) ?>" method="get" class="d-flex gap-2">
                <?php if ($selectedCategory !== ''): ?>
                    <input type="hidden" name="category" value="<?= e($selectedCategory) ?>">
                <?php endif; ?>
                <input type="text" name="q" value="<?= e($searchQuery) ?>" class="form-control rounded-pill px-3" placeholder="Cari nama atau deskripsi makanan...">
                <button type="submit" class="btn-foodgo">Cari</button>
                <?php if ($searchQuery !== '' || $selectedCategory !== ''): ?>
                    <a href="<?= e(base_url('menu.php')) ?>" class="btn-foodgo-outline bg-white">Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<div class="category-scroll mb-4">
    <a href="<?= e(base_url('menu.php' . ($searchQuery !== '' ? '?q=' . urlencode($searchQuery) : ''))) ?>"
       class="category-pill <?= ($selectedCategory === '' || $selectedCategory === 'all') ? 'active' : '' ?>">
        <i class="fa-solid fa-border-all"></i>
        <span>Semua</span>
    </a>
    <?php foreach ($categories as $cat): ?>
        <?php
        $queryArr = ['category' => $cat['slug']];
        if ($searchQuery !== '') { $queryArr['q'] = $searchQuery; }
        $catUrl = base_url('menu.php?' . http_build_query($queryArr));
        ?>
        <a href="<?= e($catUrl) ?>" class="category-pill <?= ($selectedCategory === $cat['slug']) ? 'active' : '' ?>">
            <i class="fa-solid <?= e($cat['icon']) ?>"></i>
            <span><?= e($cat['name']) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php if (empty($foods)): ?>
    <div class="soft-card text-center py-5">
        <i class="fa-solid fa-magnifying-glass fa-2x mb-3" style="color: var(--fg-secondary);"></i>
        <h2 class="h5 fw-semibold">Makanan tidak ditemukan</h2>
        <p class="text-muted small mb-3">Coba gunakan kata kunci lain atau pilih kategori "Semua".</p>
        <a href="<?= e(base_url('menu.php')) ?>" class="btn-foodgo">Tampilkan Semua Menu</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($foods as $food): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="food-card">
                    <div class="food-card-img-wrap">
                        <img src="<?= e(food_image_url($food['image'])) ?>" alt="<?= e($food['name']) ?>">
                        <span class="food-cat-badge"><?= e($food['category_name']) ?></span>
                    </div>
                    <div class="food-card-body">
                        <h2 class="food-title"><?= e($food['name']) ?></h2>
                        <p class="food-desc"><?= e($food['description']) ?></p>
                        <div class="food-card-footer">
                            <span class="food-price"><?= e(format_rupiah($food['price'])) ?></span>
                            <form action="<?= e(base_url('customer/cart.php')) ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int) $food['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? 'menu.php') ?>">
                                <button type="submit" class="btn-foodgo py-2 px-3" style="font-size: 0.82rem;">
                                    <i class="fa-solid fa-cart-plus"></i>
                                    <span>Tambah</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>