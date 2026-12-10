<?php
declare(strict_types=1);

/**
 * SportsCourt — Endpoint Keluar Sesi (logout.php)
 * Wajib menggunakan metode POST + token CSRF untuk mencegah serangan forced-logout.
 */
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verify_csrf();
logout_user();
redirect('login.php');
