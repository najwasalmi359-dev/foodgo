<?php
$pageTitle = 'Login';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . base_url(is_admin() ? 'admin/dashboard.php' : 'index.php'));
    exit;
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Email dan password wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        } else {
            $stmt = $pdo->prepare("SELECT id, full_name, email, password, phone, address, role FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $userRow = $stmt->fetch();

            if ($userRow && password_verify($password, $userRow['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'        => (int) $userRow['id'],
                    'full_name' => $userRow['full_name'],
                    'email'     => $userRow['email'],
                    'phone'     => $userRow['phone'] ?? '',
                    'address'   => $userRow['address'] ?? '',
                    'role'      => $userRow['role'],
                ];
                set_flash('success', 'Selamat datang kembali, ' . $userRow['full_name'] . '!');
                header('Location: ' . base_url($userRow['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php'));
                exit;
            } else {
                $error = 'Email atau password salah.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-6 col-lg-5">
        <div class="soft-card">
            <div class="text-center mb-4">
                <span class="brand-icon mx-auto mb-2" style="width: 48px; height: 48px; font-size: 1.3rem;">
                    <i class="fa-solid fa-bowl-food"></i>
                </span>
                <h1 class="h4 fw-bold mb-1">Masuk ke FoodGo</h1>
                <p class="text-muted small mb-0">Fresh Food, Fast Delivery.</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger rounded-3 small"><?= e($error) ?></div>
            <?php endif; ?>

            <form action="<?= e(base_url('login.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="email" class="form-label fw-medium small">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" class="form-control rounded-3 py-2" placeholder="nama@email.com" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label fw-medium small">Password</label>
                    <input type="password" id="password" name="password" class="form-control rounded-3 py-2" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn-foodgo w-100 py-2 mt-2">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Login</span>
                </button>
            </form>

            <div class="text-center mt-4 small text-muted">
                Belum punya akun pelanggan?
                <a href="<?= e(base_url('register.php')) ?>" class="fw-semibold" style="color: var(--fg-primary);">Daftar sekarang</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>