<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Registrasi Akun Baru (register.php)
 * Mengizinkan pendaftaran sebagai Customer atau Pemilik Venue (role Admin diblokir dari form publik).
 */
require_once __DIR__ . '/includes/auth.php';

require_guest();

$defaultType = (($_GET['type'] ?? '') === 'owner') ? 'owner' : 'customer';
$values = [
    'account_type' => $defaultType,
    'name'         => '',
    'email'        => '',
    'phone'        => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values = [
        'account_type' => (($_POST['account_type'] ?? 'customer') === 'owner') ? 'owner' : 'customer',
        'name'         => trim((string) ($_POST['name'] ?? '')),
        'email'        => trim((string) ($_POST['email'] ?? '')),
        'phone'        => trim((string) ($_POST['phone'] ?? '')),
    ];

    $res = register_account([
        'account_type'          => $values['account_type'],
        'name'                  => $values['name'],
        'email'                 => $values['email'],
        'phone'                 => $values['phone'],
        'password'              => (string) ($_POST['password'] ?? ''),
        'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
    ]);

    if ($res['ok']) {
        set_flash('success', 'Selamat datang di SportsCourt! Akun Anda berhasil dibuat.');
        redirect(home_route_for_role((string) $res['user']['role']));
    }
    $errors = $res['errors'] ?? [];
}

$pageTitle = 'Daftar Akun';
$compactMain = true;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/auth/register.php';
require __DIR__ . '/includes/footer.php';
