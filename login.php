<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Masuk Akun (login.php)
 * Autentikasi berbasis PHP Session + password_verify() (bcrypt) + proteksi CSRF.
 */
require_once __DIR__ . '/includes/auth.php';

// Pengguna yang sudah login langsung diarahkan ke dashboard sesuai perannya
require_guest();

// Validasi parameter redirect agar hanya mengizinkan rute file PHP internal (anti open redirect)
$rawRedirect = trim((string) ($_GET['redirect'] ?? $_POST['redirect'] ?? ''));
$safeRedirect = '';
if ($rawRedirect !== '' && preg_match('/^[a-z0-9_]+\.php(\?[A-Za-z0-9_=&%\-\.]*)?$/i', $rawRedirect)) {
    $safeRedirect = $rawRedirect;
}

$formError = null;
$emailValue = '';

// Proses autentikasi POST dengan verifikasi CSRF dan pengalihan berbasis peran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $res = attempt_login($emailValue, $password);
    if ($res['ok']) {
        $role = (string) $res['user']['role'];
        $target = ($safeRedirect !== '' && ($role === 'customer' || !str_starts_with($safeRedirect, 'booking_new.php')))
            ? $safeRedirect
            : home_route_for_role($role);
        redirect($target);
    }
    $formError = $res['error'] ?? 'Gagal masuk. Periksa kembali data Anda.';
}

$pageTitle = 'Masuk';
$compactMain = true;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/auth/login.php';
require __DIR__ . '/includes/footer.php';
