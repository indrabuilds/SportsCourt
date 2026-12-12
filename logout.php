<?php
declare(strict_types=1);

/**
 * SportsCourt — Endpoint Keluar Sesi (logout.php)
 * Wajib menggunakan metode POST + token CSRF untuk mencegah serangan forced-logout.
 */
require_once __DIR__ . '/includes/auth.php';

// Tolak permintaan GET untuk mencegah logout paksa via tautan atau tag <img> pihak ketiga
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// Verifikasi token CSRF lalu hancurkan sesi dan cookie login secara bersih
verify_csrf();
logout_user();
redirect('login.php');
