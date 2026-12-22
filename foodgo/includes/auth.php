<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pdo)) {
    require_once __DIR__ . '/../config/database.php';
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !is_string($sessionToken) || $token === '' || $sessionToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function food_image_url(string $filename, int $width = 400, int $height = 260): string
{
    $foodsDir = __DIR__ . '/../assets/images/foods/';
    $safeName = basename(trim($filename));
    $extensions = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'jfif', 'avif', 'bmp'];

    if ($safeName !== '' && is_dir($foodsDir)) {
        // 1. Cek nama file persis seperti di database
        $exactDisk = $foodsDir . $safeName;
        if (is_file($exactDisk)) {
            return base_url('assets/images/foods/' . rawurlencode($safeName));
        }

        // 2. Cek nama dasar + berbagai ekstensi umum
        $baseName = pathinfo($safeName, PATHINFO_FILENAME);
        if ($baseName !== '') {
            foreach ($extensions as $ext) {
                $candidate = $baseName . '.' . $ext;
                if (is_file($foodsDir . $candidate)) {
                    return base_url('assets/images/foods/' . rawurlencode($candidate));
                }
            }
        }

        // 3. Cocokkan nama yang mirip (abaikan huruf besar/kecil serta tanda - dan +)
        $normalize = static function (string $s): string {
            return strtolower(preg_replace('/[^a-z0-9]/i', '', $s) ?? '');
        };
        $targetNorm = $normalize($baseName !== '' ? $baseName : $safeName);

        if ($targetNorm !== '') {
            $entries = scandir($foodsDir);
            if (is_array($entries)) {
                foreach ($entries as $entry) {
                    if ($entry === '.' || $entry === '..') {
                        continue;
                    }
                    $fullEntry = $foodsDir . $entry;
                    if (!is_file($fullEntry)) {
                        continue;
                    }
                    $entryBase = pathinfo($entry, PATHINFO_FILENAME);
                    if ($normalize($entryBase) === $targetNorm) {
                        return base_url('assets/images/foods/' . rawurlencode($entry));
                    }
                }
            }
        }
    }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">'
         . '<rect width="' . $width . '" height="' . $height . '" fill="#FFF7EF"/>'
         . '<circle cx="' . (int) ($width / 2) . '" cy="' . (int) ($height * 0.44) . '" r="' . (int) (min($width, $height) * 0.2) . '" fill="#FFE3CC"/>'
         . '<text x="' . (int) ($width / 2) . '" y="' . (int) ($height * 0.48) . '" font-family="Poppins,sans-serif" font-size="' . max(16, (int) (min($width, $height) * 0.1)) . '" text-anchor="middle" fill="#FF6B16">FoodGo</text>'
         . '<text x="' . (int) ($width / 2) . '" y="' . (int) ($height * 0.76) . '" font-family="Poppins,sans-serif" font-size="' . max(12, (int) (min($width, $height) * 0.052)) . '" text-anchor="middle" fill="#777777">Fresh Food, Fast Delivery.</text>'
         . '</svg>';

    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']) && isset($_SESSION['user']['id']);
}

function is_admin(): bool
{
    return is_logged_in() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

function current_user(): ?array
{
    return is_logged_in() ? $_SESSION['user'] : null;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function require_login(string $redirectTo = 'login.php'): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk melanjutkan.');
        header('Location: ' . base_url($redirectTo));
        exit;
    }
}

function require_admin(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login sebagai admin untuk mengakses halaman ini.');
        header('Location: ' . base_url('login.php'));
        exit;
    }
    if (!is_admin()) {
        set_flash('danger', 'Akses ditolak! Halaman ini khusus untuk Admin FoodGo.');
        header('Location: ' . base_url('index.php'));
        exit;
    }
}

function cart_total_qty(): int
{
    $total = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $total += (int) $qty;
    }
    return $total;
}

function cart_add_item(int $productId, int $qty = 1): void
{
    if ($productId <= 0 || $qty <= 0) {
        return;
    }
    $current = (int) ($_SESSION['cart'][$productId] ?? 0);
    $_SESSION['cart'][$productId] = min(99, $current + $qty);
}

function cart_set_qty(int $productId, int $qty): void
{
    if ($productId <= 0) {
        return;
    }
    if ($qty <= 0) {
        unset($_SESSION['cart'][$productId]);
    } else {
        $_SESSION['cart'][$productId] = min(99, $qty);
    }
}

function cart_remove_item(int $productId): void
{
    unset($_SESSION['cart'][$productId]);
}

function cart_clear(): void
{
    $_SESSION['cart'] = [];
}

function get_cart_items(PDO $pdo): array
{
    if (empty($_SESSION['cart'])) {
        return ['items' => [], 'total_qty' => 0, 'subtotal' => 0.0, 'removed_notice' => false];
    }

    $productIds = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.price, p.image, p.is_available, c.name AS category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.id IN ({$placeholders})
    ");
    $stmt->execute($productIds);
    $rows = $stmt->fetchAll();

    $productsById = [];
    foreach ($rows as $row) {
        $productsById[(int) $row['id']] = $row;
    }

    $items = [];
    $totalQty = 0;
    $subtotal = 0.0;
    $removedNotice = false;

    foreach ($_SESSION['cart'] as $pid => $qty) {
        $pid = (int) $pid;
        $qty = (int) $qty;
        if (!isset($productsById[$pid]) || (int) $productsById[$pid]['is_available'] !== 1 || $qty <= 0) {
            unset($_SESSION['cart'][$pid]);
            $removedNotice = true;
            continue;
        }
        $prod = $productsById[$pid];
        $unitPrice = (float) $prod['price'];
        $itemSubtotal = $unitPrice * $qty;
        $items[] = [
            'product_id'    => $pid,
            'name'          => $prod['name'],
            'category_name' => $prod['category_name'],
            'image'         => $prod['image'],
            'unit_price'    => $unitPrice,
            'quantity'      => $qty,
            'subtotal'      => $itemSubtotal,
        ];
        $totalQty += $qty;
        $subtotal += $itemSubtotal;
    }

    return ['items' => $items, 'total_qty' => $totalQty, 'subtotal' => $subtotal, 'removed_notice' => $removedNotice];
}