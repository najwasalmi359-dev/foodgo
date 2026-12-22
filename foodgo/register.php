<?php
$pageTitle = 'Daftar Akun';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . base_url(is_admin() ? 'admin/dashboard.php' : 'index.php'));
    exit;
}

$fullName = '';
$email = '';
$phone = '';
$address = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($fullName === '' || mb_strlen($fullName) < 3) {
            $errors[] = 'Nama lengkap minimal 3 karakter.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Alamat email tidak valid.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
            $errors[] = 'Nomor telepon tidak valid.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        if (empty($errors)) {
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $checkStmt->execute([':email' => $email]);
            if ($checkStmt->fetch()) {
                $errors[] = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
            }
        }

        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password, phone, address, role)
                VALUES (:full_name, :email, :password, :phone, :address, 'customer')
            ");
            $insertStmt->execute([
                ':full_name' => $fullName,
                ':email'     => $email,
                ':password'  => $hashedPassword,
                ':phone'     => $phone !== '' ? $phone : null,
                ':address'   => $address !== '' ? $address : null,
            ]);
            set_flash('success', 'Registrasi berhasil! Silakan login dengan akun Anda.');
            header('Location: ' . base_url('login.php'));
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-7 col-lg-6">
        <div class="soft-card">
            <div class="text-center mb-4">
                <h1 class="h4 fw-bold mb-1">Buat Akun Pelanggan</h1>
                <p class="text-muted small mb-0">Daftar untuk memesan makanan favorit di FoodGo.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger rounded-3 small">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?= e(base_url('register.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="full_name" class="form-label fw-medium small">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" id="full_name" name="full_name" value="<?= e($fullName) ?>" class="form-control rounded-3 py-2" placeholder="Contoh: Rizky Pratama" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="email" class="form-label fw-medium small">Email <span class="text-danger">*</span></label>
                        <input type="email" id="email" name="email" value="<?= e($email) ?>" class="form-control rounded-3 py-2" placeholder="nama@email.com" required>
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label fw-medium small">Nomor Telepon</label>
                        <input type="text" id="phone" name="phone" value="<?= e($phone) ?>" class="form-control rounded-3 py-2" placeholder="081234567890">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="address" class="form-label fw-medium small">Alamat Pengiriman Default</label>
                    <textarea id="address" name="address" rows="2" class="form-control rounded-3" placeholder="Jl. Melati Indah No. 24..."><?= e($address) ?></textarea>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="password" class="form-label fw-medium small">Password <span class="text-danger">*</span></label>
                        <input type="password" id="password" name="password" class="form-control rounded-3 py-2" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="col-md-6">
                        <label for="confirm_password" class="form-label fw-medium small">Konfirmasi Password <span class="text-danger">*</span></label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control rounded-3 py-2" placeholder="Ulangi password" required>
                    </div>
                </div>
                <button type="submit" class="btn-foodgo w-100 py-2 mt-2">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Daftar Akun</span>
                </button>
            </form>

            <div class="text-center mt-4 small text-muted">
                Sudah punya akun?
                <a href="<?= e(base_url('login.php')) ?>" class="fw-semibold" style="color: var(--fg-primary);">Login di sini</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>