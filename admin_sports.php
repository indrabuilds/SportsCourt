<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Manajemen Master Kategori Olahraga Admin (admin_sports.php)
 * Kategori yang dinonaktifkan disembunyikan dari filter pencarian publik tanpa menghapus relasi FK court lama.
 */
require_once __DIR__ . '/includes/auth.php';

// Hanya admin yang boleh mengelola data master kategori olahraga
require_role('admin');

// Tangani aksi POST: tambah kategori baru, ubah nama kategori, atau aktif/nonaktifkan kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['form_action'] ?? '');

    // Aksi 1: Tambah kategori olahraga baru dengan slug unik dan validasi duplikat nama
    if ($action === 'create_sport') {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 50) {
            set_flash('error', 'Nama kategori olahraga wajib diisi (maksimal 50 karakter).');
            redirect('admin_sports.php');
        }

        $baseSlug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($baseSlug === '') {
            $baseSlug = 'sport';
        }
        $slug = $baseSlug;
        $i = 2;
        while ((int) db_scalar('SELECT COUNT(*) FROM sports WHERE slug = ?', 's', [$slug]) > 0) {
            $slug = $baseSlug . '-' . $i;
            $i++;
        }

        if ((int) db_scalar('SELECT COUNT(*) FROM sports WHERE LOWER(name) = LOWER(?)', 's', [$name]) > 0) {
            set_flash('error', 'Kategori olahraga dengan nama tersebut sudah ada.');
            redirect('admin_sports.php');
        }

        $nowUtc = gmdate('Y-m-d H:i:s');
        db_execute(
            'INSERT INTO sports (name, slug, is_active, created_at, updated_at) VALUES (?, ?, 1, ?, ?)',
            'ssss',
            [$name, $slug, $nowUtc, $nowUtc]
        );
        set_flash('success', 'Kategori olahraga "' . $name . '" berhasil ditambahkan.');
        redirect('admin_sports.php');
    }

    // Aksi 2: Ubah nama kategori olahraga (slug tetap stabil agar tautan tidak rusak)
    if ($action === 'rename_sport') {
        $sportId = (int) ($_POST['sport_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($sportId <= 0 || $name === '' || mb_strlen($name) > 50) {
            set_flash('error', 'Nama olahraga wajib diisi (maksimal 50 karakter).');
            redirect('admin_sports.php');
        }
        $dup = (int) db_scalar('SELECT COUNT(*) FROM sports WHERE LOWER(name) = LOWER(?) AND id <> ?', 'si', [$name, $sportId]);
        if ($dup > 0) {
            set_flash('error', 'Nama kategori olahraga sudah digunakan.');
            redirect('admin_sports.php');
        }

        $nowUtc = gmdate('Y-m-d H:i:s');
        db_execute('UPDATE sports SET name = ?, updated_at = ? WHERE id = ?', 'ssi', [$name, $nowUtc, $sportId]);
        set_flash('success', 'Nama kategori olahraga diperbarui.');
        redirect('admin_sports.php');
    }

    // Aksi 3: Toggle status aktif/nonaktif tanpa menghapus relasi lapangan lama
    if ($action === 'toggle_sport') {
        $sportId = (int) ($_POST['sport_id'] ?? 0);
        $row = db_query_one('SELECT id, is_active FROM sports WHERE id = ? LIMIT 1', 'i', [$sportId]);
        if ($row !== null) {
            $next = empty($row['is_active']) ? 1 : 0;
            $nowUtc = gmdate('Y-m-d H:i:s');
            db_execute('UPDATE sports SET is_active = ?, updated_at = ? WHERE id = ?', 'isi', [$next, $nowUtc, $sportId]);
            set_flash('success', $next === 1 ? 'Kategori diaktifkan.' : 'Kategori dinonaktifkan.');
        }
        redirect('admin_sports.php');
    }
}

// Muat seluruh master kategori olahraga beserta jumlah lapangan aktif yang memakainya
$sports = db_query_all(
    'SELECT s.*,
            (SELECT COUNT(*) FROM courts c WHERE c.sport_id = s.id AND c.deleted_at IS NULL) AS courts_count
     FROM sports s
     ORDER BY s.name ASC'
);

$pageTitle = 'Kategori olahraga';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/admin/sports.php';
require __DIR__ . '/includes/footer.php';
