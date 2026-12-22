<?php
require_once __DIR__ . '/includes/auth.php';
$_SESSION['user'] = null;
unset($_SESSION['user']);
if (session_status() === PHP_SESSION_ACTIVE) {
    session_regenerate_id(true);
}
set_flash('info', 'Anda telah berhasil logout.');
header('Location: ' . base_url('login.php'));
exit;