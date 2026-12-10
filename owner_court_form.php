<?php
declare(strict_types=1);

/**
 * SportsCourt — Form Tambah & Ubah Lapangan Owner (owner_court_form.php)
 * Mendukung pembuatan court baru, pembaruan tarif & foto, aktivasi/nonaktif, serta soft-delete aman.
 */
require_once __DIR__ . '/includes/booking_service.php';

$owner = require_role('owner');
$ownerId = (int) $owner['id'];

$venueId = (int) ($_GET['venue_id'] ?? $_POST['venue_id'] ?? 0);
$courtId = (int) ($_GET['id'] ?? $_POST['court_id'] ?? 0);

$venue = $venueId > 0
    ? db_query_one('SELECT * FROM venues WHERE id = ? AND owner_id = ? AND deleted_at IS NULL LIMIT 1', 'ii', [$venueId, $ownerId])
    : null;

if ($venue === null) {
    http_response_code(404);
    $pageTitle = 'Venue tidak ditemukan';
    require __DIR__ . '/includes/header.php';
    echo '<div class="page-intro"><h1 class="page-title">Venue tidak ditemukan</h1>'
        . '<a href="' . e(base_url('owner_venues.php')) . '" class="mt-4 inline-flex text-sm font-medium text-primary hover:underline">Kembali</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$court = null;
if ($courtId > 0) {
    $court = db_query_one(
        'SELECT * FROM courts WHERE id = ? AND venue_id = ? AND deleted_at IS NULL LIMIT 1',
        'ii',
        [$courtId, $venueId]
    );
    if ($court === null) {
        http_response_code(404);
        $pageTitle = 'Lapangan tidak ditemukan';
        require __DIR__ . '/includes/header.php';
        echo '<div class="page-intro"><h1 class="page-title">Lapangan tidak ditemukan</h1>'
            . '<a href="' . e(base_url('owner_venue_detail.php?id=' . $venueId)) . '" class="mt-4 inline-flex text-sm font-medium text-primary hover:underline">Kembali ke venue</a></div>';
        require __DIR__ . '/includes/footer.php';
        exit;
    }
}

$isSuspended = ($venue['status'] === 'suspended');

// Daftar olahraga aktif (serta kategori lama court bila kebetulan sudah dinonaktifkan admin)
$sports = db_query_all(
    'SELECT id, name, is_active FROM sports WHERE is_active = 1 OR id = ? ORDER BY name ASC',
    'i',
    [(int) ($court['sport_id'] ?? 0)]
);

$values = [
    'name'           => (string) ($court['name'] ?? ''),
    'sport_id'       => (int) ($court['sport_id'] ?? ($sports[0]['id'] ?? 0)),
    'price_per_hour' => $court !== null ? (string) (int) (float) $court['price_per_hour'] : '150000',
    'description'    => (string) ($court['description'] ?? ''),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($isSuspended) {
        set_flash('error', 'Venue sedang ditangguhkan oleh admin dan tidak dapat diubah.');
        redirect('owner_venue_detail.php?id=' . $venueId);
    }

    $action = (string) ($_POST['form_action'] ?? 'save_court');

    if ($action === 'toggle_court' && $court !== null) {
        $next = empty($court['is_active']) ? 1 : 0;
        $nowUtc = gmdate('Y-m-d H:i:s');
        db_execute('UPDATE courts SET is_active = ?, updated_at = ? WHERE id = ? AND venue_id = ?', 'isii', [$next, $nowUtc, $courtId, $venueId]);
        set_flash('success', $next === 1 ? 'Lapangan diaktifkan.' : 'Lapangan dinonaktifkan.');
        redirect('owner_court_form.php?venue_id=' . $venueId . '&id=' . $courtId);
    }

    if ($action === 'delete_court' && $court !== null) {
        $delRes = db_transaction(static function () use ($courtId, $venueId): array {
            $lockedC = db_query_one('SELECT id FROM courts WHERE id = ? AND venue_id = ? AND deleted_at IS NULL FOR UPDATE', 'ii', [$courtId, $venueId]);
            if ($lockedC === null) {
                return ['ok' => false, 'error' => 'Lapangan tidak ditemukan.'];
            }
            $nowUtc = gmdate('Y-m-d H:i:s');
            $activeBookings = (int) db_scalar(
                'SELECT COUNT(*) FROM bookings
                 WHERE court_id = ?
                   AND end_at > ?
                   AND (status = "confirmed" OR (status = "pending" AND (expires_at IS NULL OR expires_at > ?)))',
                'iss',
                [$courtId, $nowUtc, $nowUtc]
            );
            if ($activeBookings > 0) {
                return ['ok' => false, 'error' => 'Lapangan tidak dapat dihapus karena masih memiliki booking aktif mendatang.'];
            }
            db_execute('UPDATE courts SET is_active = 0, deleted_at = ?, updated_at = ? WHERE id = ?', 'ssi', [$nowUtc, $nowUtc, $courtId]);
            return ['ok' => true];
        });

        if ($delRes['ok']) {
            set_flash('success', 'Lapangan berhasil dihapus.');
            redirect('owner_venue_detail.php?id=' . $venueId);
        }
        set_flash('error', $delRes['error'] ?? 'Gagal menghapus lapangan.');
        redirect('owner_court_form.php?venue_id=' . $venueId . '&id=' . $courtId);
    }

    if ($action === 'save_court') {
        $values = [
            'name'           => trim((string) ($_POST['name'] ?? '')),
            'sport_id'       => (int) ($_POST['sport_id'] ?? 0),
            'price_per_hour' => trim((string) ($_POST['price_per_hour'] ?? '')),
            'description'    => trim((string) ($_POST['description'] ?? '')),
        ];

        if ($values['name'] === '' || mb_strlen($values['name']) > 120) {
            $errors['name'] = 'Nama lapangan wajib diisi (maksimal 120 karakter).';
        }

        $sportRow = db_query_one('SELECT id, is_active FROM sports WHERE id = ? LIMIT 1', 'i', [$values['sport_id']]);
        if ($sportRow === null || (empty($sportRow['is_active']) && ($court === null || (int) $court['sport_id'] !== $values['sport_id']))) {
            $errors['sport_id'] = 'Pilih kategori olahraga yang aktif.';
        }

        $priceFloat = is_numeric($values['price_per_hour']) ? (float) $values['price_per_hour'] : -1.0;
        if ($priceFloat < 1000 || $priceFloat > 50000000) {
            $errors['price_per_hour'] = 'Tarif per jam harus antara Rp 1.000 sampai Rp 50.000.000.';
        }

        if (mb_strlen($values['description']) > 1000) {
            $errors['description'] = 'Deskripsi lapangan maksimal 1000 karakter.';
        }

        $newImagePath = $court['image_path'] ?? null;
        if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = save_uploaded_image($_FILES['image'], 'courts');
            if (!$up['ok']) {
                $errors['image'] = $up['error'] ?? 'Foto lapangan gagal diunggah.';
            } else {
                $newImagePath = $up['path'];
            }
        }

        if ($errors === []) {
            $nowUtc = gmdate('Y-m-d H:i:s');
            $formattedPrice = number_format($priceFloat, 2, '.', '');
            $descVal = $values['description'] !== '' ? $values['description'] : null;

            if ($court === null) {
                db_execute(
                    'INSERT INTO courts (venue_id, sport_id, name, description, price_per_hour, image_path, is_active, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)',
                    'iissssss',
                    [$venueId, $values['sport_id'], $values['name'], $descVal, $formattedPrice, $newImagePath, $nowUtc, $nowUtc]
                );
                set_flash('success', 'Lapangan baru berhasil ditambahkan.');
            } else {
                if ($newImagePath !== $court['image_path'] && !empty($court['image_path'])) {
                    delete_uploaded_image((string) $court['image_path']);
                }
                db_execute(
                    'UPDATE courts SET sport_id = ?, name = ?, description = ?, price_per_hour = ?, image_path = ?, updated_at = ?
                     WHERE id = ? AND venue_id = ?',
                    'isssssii',
                    [$values['sport_id'], $values['name'], $descVal, $formattedPrice, $newImagePath, $nowUtc, $courtId, $venueId]
                );
                set_flash('success', 'Data lapangan berhasil diperbarui.');
            }
            redirect('owner_venue_detail.php?id=' . $venueId);
        } elseif ($newImagePath !== ($court['image_path'] ?? null)) {
            delete_uploaded_image((string) $newImagePath);
        }
    }
}

$pageTitle = $court !== null ? 'Ubah ' . $court['name'] : 'Tambah lapangan';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/owner/court_form.php';
require __DIR__ . '/includes/footer.php';
