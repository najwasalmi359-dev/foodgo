<?php
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';

$categories = $pdo->query("SELECT id, name, slug, icon FROM categories ORDER BY id ASC")->fetchAll();
$popularFoods = $pdo->query("
    SELECT p.id, p.name, p.description, p.price, p.image, c.name AS category_name
    FROM products p JOIN categories c ON p.category_id = c.id
    WHERE p.is_available = 1 AND p.is_popular = 1
    ORDER BY p.id ASC LIMIT 4
")->fetchAll();
$recommendedFoods = $pdo->query("
    SELECT p.id, p.name, p.description, p.price, p.image, c.name AS category_name
    FROM products p JOIN categories c ON p.category_id = c.id
    WHERE p.is_available = 1
    ORDER BY p.is_popular DESC, p.id DESC LIMIT 8
")->fetchAll();
?>

<section class="hero-section">
    <div class="row align-items-center gy-4">
        <div class="col-lg-7">
            <span class="hero-badge"><i class="fa-solid fa-bolt"></i> Fresh Food, Fast Delivery.</span>
            <h1 class="hero-title">Lapar? <span>Pesan makanan favoritmu.</span></h1>
            <p class="hero-subtitle">Nikmati hidangan lezat pilihan setiap hari dengan proses pemesanan cepat, harga transparan, dan pembayaran COD langsung di tempat.</p>
            <div class="d-flex flex-wrap gap-3">
                <a href="<?= e(base_url('menu.php')) ?>" class="btn-foodgo">
                    <span>Pesan Sekarang</span>
                    <i class="fa-solid fa-chevron-right" style="font-size: 0.8rem;"></i>
                </a>
                <a href="#rekomendasi" class="btn-foodgo-outline bg-white">Lihat Rekomendasi</a>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="hero-visual-card">
                <img src="<?= e(food_image_url('nasi-goreng-spesial.png', 480, 310)) ?>" alt="Nasi Goreng Spesial FoodGo">
                <div class="d-flex align-items-center justify-content-between mt-3 px-2 text-start">
                    <div>
                        <div class="fw-semibold small">Nasi Goreng Spesial</div>
                        <div class="text-muted" style="font-size: 0.78rem;">Favorit pelanggan hari ini</div>
                    </div>
                    <span class="fw-bold" style="color: var(--fg-primary);"><?= e(format_rupiah(25000)) ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mt-5">
    <div class="section-header">
        <h2 class="section-title">Kategori Makanan</h2>
        <a href="<?= e(base_url('menu.php')) ?>" class="section-link">Semua Menu <i class="fa-solid fa-arrow-right ms-1"></i></a>
    </div>
    <div class="category-scroll">
        <a href="<?= e(base_url('menu.php')) ?>" class="category-pill active">
            <i class="fa-solid fa-border-all"></i>
            <span>Semua</span>
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= e(base_url('menu.php?category=' . urlencode($cat['slug']))) ?>" class="category-pill">
                <i class="fa-solid <?= e($cat['icon']) ?>"></i>
                <span><?= e($cat['name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="mt-5">
    <div class="section-header">
        <h2 class="section-title">Makanan Populer</h2>
        <a href="<?= e(base_url('menu.php')) ?>" class="section-link">Lihat Semua <i class="fa-solid fa-arrow-right ms-1"></i></a>
    </div>
    <?php if (empty($popularFoods)): ?>
        <div class="soft-card text-center text-muted">Belum ada data makanan populer.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($popularFoods as $food): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="food-card">
                        <div class="food-card-img-wrap">
                            <img src="<?= e(food_image_url($food['image'])) ?>" alt="<?= e($food['name']) ?>">
                            <span class="food-cat-badge"><?= e($food['category_name']) ?></span>
                        </div>
                        <div class="food-card-body">
                            <h3 class="food-title"><?= e($food['name']) ?></h3>
                            <p class="food-desc"><?= e($food['description']) ?></p>
                            <div class="food-card-footer">
                                <span class="food-price"><?= e(format_rupiah($food['price'])) ?></span>
                                <form action="<?= e(base_url('customer/cart.php')) ?>" method="post" class="m-0">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= (int) $food['id'] ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">
                                    <button type="submit" class="btn-add-plus" title="Tambah ke Keranjang"><i class="fa-solid fa-plus"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section id="rekomendasi" class="mt-5">
    <div class="section-header">
        <h2 class="section-title">Rekomendasi Untukmu</h2>
        <a href="<?= e(base_url('menu.php')) ?>" class="section-link">Jelajahi Menu <i class="fa-solid fa-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-4">
        <?php foreach ($recommendedFoods as $food): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="food-card">
                    <div class="food-card-img-wrap">
                        <img src="<?= e(food_image_url($food['image'])) ?>" alt="<?= e($food['name']) ?>">
                        <span class="food-cat-badge"><?= e($food['category_name']) ?></span>
                    </div>
                    <div class="food-card-body">
                        <h3 class="food-title"><?= e($food['name']) ?></h3>
                        <p class="food-desc"><?= e($food['description']) ?></p>
                        <div class="food-card-footer">
                            <span class="food-price"><?= e(format_rupiah($food['price'])) ?></span>
                            <form action="<?= e(base_url('customer/cart.php')) ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int) $food['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">
                                <button type="submit" class="btn-add-plus" title="Tambah ke Keranjang"><i class="fa-solid fa-plus"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>