<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Pengaturan Profil & Keamanan Password (profile.php)
 */
require_once __DIR__ . '/includes/auth.php';

// Wajib login; halaman profil dapat diakses oleh seluruh peran (customer, owner, admin)
$user = require_login();
$userId = (int) $user['id'];

$profileStatus = null;
$passwordStatus = null;
$profileErrors = [];
$passwordErrors = [];

$nameValue = (string) $user['name'];
$phoneValue = (string) ($user['phone'] ?? '');

// Tangani pengiriman dua formulir terpisah pada halaman profil: ubah identitas dan ubah password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['form_action'] ?? '');

    // 1. Pembaruan nama lengkap dan nomor HP pengguna
    if ($action === 'update_profile') {
        $nameValue = trim((string) ($_POST['name'] ?? ''));
        $phoneValue = trim((string) ($_POST['phone'] ?? ''));

        if ($nameValue === '' || mb_strlen($nameValue) > 120) {
            $profileErrors['name'] = 'Nama lengkap wajib diisi (maksimal 120 karakter).';
        }
        if ($phoneValue !== '' && !preg_match('/^\+?[0-9]{8,20}$/', $phoneValue)) {
            $profileErrors['phone'] = 'Nomor HP harus berupa 8–20 digit angka.';
        }

        if ($profileErrors === []) {
            $nowUtc = gmdate('Y-m-d H:i:s');
            db_execute(
                'UPDATE users SET name = ?, phone = ?, updated_at = ? WHERE id = ?',
                'sssi',
                [$nameValue, $phoneValue !== '' ? $phoneValue : null, $nowUtc, $userId]
            );
            $user = current_user(true) ?? $user;
            $profileStatus = ['type' => 'success', 'message' => 'Profil berhasil diperbarui.'];
        }
    // 2. Pembaruan password dengan verifikasi password lama, regenerasi sesi, dan pembaruan fingerprint
    } elseif ($action === 'update_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['password_confirmation'] ?? '');

        $row = db_query_one('SELECT password FROM users WHERE id = ? LIMIT 1', 'i', [$userId]);
        if ($row === null || $currentPassword === '' || !password_verify($currentPassword, (string) $row['password'])) {
            $passwordErrors['current_password'] = 'Password saat ini tidak sesuai.';
        }

        $pwErr = validate_password_strength($newPassword);
        if ($pwErr !== null) {
            $passwordErrors['password'] = $pwErr;
        } elseif ($newPassword !== $confirmPassword) {
            $passwordErrors['password_confirmation'] = 'Konfirmasi password baru tidak cocok.';
        }

        if ($passwordErrors === []) {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $nowUtc = gmdate('Y-m-d H:i:s');
            db_execute('UPDATE users SET password = ?, updated_at = ? WHERE id = ?', 'ssi', [$hash, $nowUtc, $userId]);
            if (!headers_sent()) {
                session_regenerate_id(true);
            }
            $_SESSION['pw_hash_fp'] = hash('sha256', $hash);
            $_SESSION['last_activity'] = time();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $passwordStatus = ['type' => 'success', 'message' => 'Password berhasil diubah.'];
        }
    }
}

$pageTitle = 'Profil';
$compactMain = true;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/account/profile.php';
require __DIR__ . '/includes/footer.php';
