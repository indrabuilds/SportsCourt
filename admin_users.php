<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Moderasi Pengguna oleh Admin (admin_users.php)
 * Mengizinkan penangguhan (suspend) atau pengaktifan ulang (activate) akun Pelanggan & Pemilik Venue.
 * Akun Admin dilindungi agar tidak dapat ditangguhkan oleh diri sendiri maupun admin lain.
 */
require_once __DIR__ . '/includes/auth.php';

// Hanya admin yang dapat menangguhkan atau mengaktifkan ulang akun pengguna
$admin = require_role('admin');
$adminId = (int) $admin['id'];

// 1. Proses aksi POST moderasi akun (akun admin selalu dilindungi dari penangguhan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['form_action'] ?? '');
    $targetId = (int) ($_POST['user_id'] ?? 0);

    $target = $targetId > 0
        ? db_query_one('SELECT id, name, role, status FROM users WHERE id = ? LIMIT 1', 'i', [$targetId])
        : null;

    if ($target === null) {
        set_flash('error', 'Pengguna tidak ditemukan.');
    } elseif ((int) $target['id'] === $adminId || $target['role'] === 'admin') {
        set_flash('error', 'Akun administrator tidak dapat ditangguhkan.');
    } elseif ($action === 'suspend') {
        $nowUtc = gmdate('Y-m-d H:i:s');
        db_execute('UPDATE users SET status = "suspended", updated_at = ? WHERE id = ?', 'si', [$nowUtc, $targetId]);
        set_flash('success', 'Akun ' . $target['name'] . ' berhasil ditangguhkan.');
    } elseif ($action === 'activate') {
        $nowUtc = gmdate('Y-m-d H:i:s');
        db_execute('UPDATE users SET status = "active", updated_at = ? WHERE id = ?', 'si', [$nowUtc, $targetId]);
        set_flash('success', 'Akun ' . $target['name'] . ' berhasil diaktifkan kembali.');
    }

    redirect('admin_users.php');
}

// 2. Baca filter peran, status akun, dan kata kunci nama/email dari parameter GET
$filterRole = in_array((string) ($_GET['role'] ?? ''), ['customer', 'owner', 'admin'], true)
    ? (string) $_GET['role']
    : '';
$filterStatus = in_array((string) ($_GET['status'] ?? ''), ['active', 'suspended'], true)
    ? (string) $_GET['status']
    : '';
$filterQ = trim((string) ($_GET['q'] ?? ''));

// 3. Bangun query pencarian terproteksi escape_like() dengan paginasi 15 baris per halaman
$where = ['1 = 1'];
$types = '';
$params = [];

if ($filterRole !== '') {
    $where[] = 'role = ?';
    $types .= 's';
    $params[] = $filterRole;
}
if ($filterStatus !== '') {
    $where[] = 'status = ?';
    $types .= 's';
    $params[] = $filterStatus;
}
if ($filterQ !== '') {
    $escaped = '%' . escape_like($filterQ) . '%';
    $where[] = '(name LIKE ? ESCAPE "\\\\" OR email LIKE ? ESCAPE "\\\\")';
    $types .= 'ss';
    $params[] = $escaped;
    $params[] = $escaped;
}

$whereSql = implode(' AND ', $where);
$perPage = 15;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$totalRows = (int) db_scalar("SELECT COUNT(*) FROM users WHERE {$whereSql}", $types, $params);
$lastPage = max(1, (int) ceil($totalRows / $perPage));
if ($currentPage > $lastPage) {
    $currentPage = $lastPage;
}
$offset = ($currentPage - 1) * $perPage;

$users = db_query_all(
    "SELECT id, name, email, phone, role, status, created_at
     FROM users
     WHERE {$whereSql}
     ORDER BY created_at DESC, id DESC
     LIMIT ? OFFSET ?",
    $types . 'ii',
    array_merge($params, [$perPage, $offset])
);

$buildAdminUsersUrl = static function (int $targetPage) use ($filterRole, $filterStatus, $filterQ): string {
    $q = [];
    if ($filterRole !== '') {
        $q['role'] = $filterRole;
    }
    if ($filterStatus !== '') {
        $q['status'] = $filterStatus;
    }
    if ($filterQ !== '') {
        $q['q'] = $filterQ;
    }
    if ($targetPage > 1) {
        $q['page'] = (string) $targetPage;
    }
    return base_url('admin_users.php' . ($q !== [] ? '?' . http_build_query($q) : ''));
};

$pageTitle = 'Pengguna';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/admin/users.php';
require __DIR__ . '/includes/footer.php';
