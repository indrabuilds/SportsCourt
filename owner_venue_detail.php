<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Detail Manajemen Venue Owner (owner_venue_detail.php)
 * Mengelola:
 *  - Informasi venue & pengajuan ulang otomatis bila sebelumnya ditolak (rejected -> pending_verification)
 *  - Status aktif/nonaktif publikasi venue
 *  - Galeri foto venue (maksimal 5 foto, kunci FOR UPDATE)
 *  - Jam operasional mingguan (7 hari ISO)
 *  - Daftar lapangan (courts) & blokir jadwal pemeliharaan (court_blocks)
 *  - Penghapusan venue secara soft-delete (dikunci FOR UPDATE, diblokir bila ada booking aktif)
 *  - Proteksi penuh: venue berstatus suspended diblokir dari seluruh mutasi owner.
 */
require_once __DIR__ . '/includes/booking_service.php';

// Pastikan pengguna adalah pemilik sah venue (cegah IDOR lintas owner)
$owner = require_role('owner');
sweep_due_bookings();

$ownerId = (int) $owner['id'];
$venueId = (int) ($_GET['id'] ?? $_POST['venue_id'] ?? 0);

$venue = $venueId > 0
    ? db_query_one('SELECT * FROM venues WHERE id = ? AND owner_id = ? AND deleted_at IS NULL LIMIT 1', 'ii', [$venueId, $ownerId])
    : null;

if ($venue === null) {
    render_error_page(
        404,
        'Venue tidak ditemukan',
        'Venue ini tidak ada atau bukan milik akun Anda.',
        'owner_venues.php',
        'Kembali ke daftar venue'
    );
}

$isSuspended = ($venue['status'] === 'suspended');

// Router aksi POST manajemen venue (diblokir seluruhnya jika venue berstatus suspended)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['form_action'] ?? '');

    if ($isSuspended) {
        set_flash('error', 'Venue ini sedang ditangguhkan oleh admin dan tidak dapat diubah.');
        redirect('owner_venue_detail.php?id=' . $venueId);
    }

    // Aksi 1: Perbarui profil venue (status rejected otomatis diajukan ulang ke pending_verification)
    if ($action === 'update_venue') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $city = trim((string) ($_POST['city'] ?? ''));
        $province = trim((string) ($_POST['province'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $timezone = trim((string) ($_POST['timezone'] ?? 'Asia/Jakarta'));
        $description = trim((string) ($_POST['description'] ?? ''));

        $rawFacilities = isset($_POST['facilities']) && is_array($_POST['facilities']) ? $_POST['facilities'] : [];
        $cleanFacilities = [];
        foreach ($rawFacilities as $fKey) {
            if (is_string($fKey) && isset(VENUE_FACILITIES[$fKey])) {
                $cleanFacilities[] = $fKey;
            }
        }
        $cleanFacilities = array_values(array_unique($cleanFacilities));

        if ($name === '' || mb_strlen($name) > 150 || $address === '' || mb_strlen($address) > 255 || $city === '' || mb_strlen($city) > 100 || $province === '' || mb_strlen($province) > 100 || $description === '' || mb_strlen($description) > 2000) {
            set_flash('error', 'Nama, deskripsi, alamat, kota, dan provinsi venue wajib diisi dengan benar.');
            redirect('owner_venue_detail.php?id=' . $venueId);
        }
        if ($phone === '' || !preg_match('/^\+?[0-9]{8,20}$/', $phone)) {
            set_flash('error', 'Nomor telepon venue wajib diisi (8–20 digit angka).');
            redirect('owner_venue_detail.php?id=' . $venueId);
        }
        if (!isset(VENUE_TIMEZONES[$timezone])) {
            set_flash('error', 'Zona waktu tidak valid.');
            redirect('owner_venue_detail.php?id=' . $venueId);
        }

        $nextStatus = $venue['status'] === 'rejected' ? 'pending_verification' : (string) $venue['status'];
        $nextReason = $venue['status'] === 'rejected' ? null : $venue['status_reason'];
        $nowUtc = gmdate('Y-m-d H:i:s');

        db_execute(
            'UPDATE venues
             SET name = ?, description = ?, address = ?, city = ?, province = ?, phone = ?, timezone = ?, facilities = ?, status = ?, status_reason = ?, updated_at = ?
             WHERE id = ? AND owner_id = ?',
            'sssssssssssii',
            [
                $name,
                $description,
                $address,
                $city,
                $province,
                $phone,
                $timezone,
                json_encode($cleanFacilities, JSON_UNESCAPED_UNICODE),
                $nextStatus,
                $nextReason,
                $nowUtc,
                $venueId,
                $ownerId,
            ]
        );

        $msg = $venue['status'] === 'rejected'
            ? 'Informasi venue diperbarui dan diajukan ulang untuk verifikasi admin.'
            : 'Informasi venue berhasil diperbarui.';
        set_flash('success', $msg);
        redirect('owner_venue_detail.php?id=' . $venueId);
    }

    // Aksi 2: Toggle visibilitas publikasi venue (aktif/nonaktif)
    if ($action === 'toggle_active') {
        $nextActive = empty($venue['is_active']) ? 1 : 0;
        $nowUtc = gmdate('Y-m-d H:i:s');
        db_execute('UPDATE venues SET is_active = ?, updated_at = ? WHERE id = ? AND owner_id = ?', 'isii', [$nextActive, $nowUtc, $venueId, $ownerId]);
        set_flash('success', $nextActive === 1 ? 'Venue diaktifkan.' : 'Venue dinonaktifkan dari halaman publik.');
        redirect('owner_venue_detail.php?id=' . $venueId);
    }

    // Aksi 3: Unggah foto galeri baru (dikunci FOR UPDATE agar tidak melebihi batas VENUE_MAX_IMAGES)
    if ($action === 'upload_image') {
        if (!isset($_FILES['image'])) {
            set_flash('error', 'Pilih file foto terlebih dahulu.');
            redirect('owner_venue_detail.php?id=' . $venueId);
        }
        $upload = save_uploaded_image($_FILES['image'], 'venues');
        if (!$upload['ok']) {
            set_flash('error', $upload['error'] ?? 'Gagal mengunggah foto.');
            redirect('owner_venue_detail.php?id=' . $venueId);
        }

        $savedPath = (string) $upload['path'];
        $inserted = db_transaction(static function () use ($venueId, $ownerId, $savedPath): bool {
            $lockedVenue = db_query_one('SELECT id, status FROM venues WHERE id = ? AND owner_id = ? AND deleted_at IS NULL FOR UPDATE', 'ii', [$venueId, $ownerId]);
            if ($lockedVenue === null || $lockedVenue['status'] === 'suspended') {
                return false;
            }
            $count = (int) db_scalar('SELECT COUNT(*) FROM venue_images WHERE venue_id = ?', 'i', [$venueId]);
            if ($count >= VENUE_MAX_IMAGES) {
                return false;
            }
            $nextSort = (int) db_scalar('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM venue_images WHERE venue_id = ?', 'i', [$venueId]);
            $nowUtc = gmdate('Y-m-d H:i:s');
            db_execute(
                'INSERT INTO venue_images (venue_id, path, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?)',
                'isiss',
                [$venueId, $savedPath, $nextSort, $nowUtc, $nowUtc]
            );
            return true;
        });

        if (!$inserted) {
            delete_uploaded_image($savedPath);
            set_flash('error', 'Maksimal ' . VENUE_MAX_IMAGES . ' foto per venue.');
        } else {
            set_flash('success', 'Foto venue berhasil diunggah.');
        }
        redirect('owner_venue_detail.php?id=' . $venueId);
    }

    // Aksi 4: Hapus foto galeri dari database sekaligus bersihkan file fisik di disk
    if ($action === 'delete_image') {
        $imageId = (int) ($_POST['image_id'] ?? 0);
        $img = db_query_one('SELECT id, path FROM venue_images WHERE id = ? AND venue_id = ? LIMIT 1', 'ii', [$imageId, $venueId]);
        if ($img !== null) {
            db_execute('DELETE FROM venue_images WHERE id = ? AND venue_id = ?', 'ii', [$imageId, $venueId]);
            delete_uploaded_image((string) $img['path']);
            set_flash('success', 'Foto venue dihapus.');
        }
        redirect('owner_venue_detail.php?id=' . $venueId);
    }

    // Aksi 5: Simpan konfigurasi jam operasional 7 hari (Senin-Minggu) secara atomik
    if ($action === 'save_hours') {
        $hoursInput = isset($_POST['hours']) && is_array($_POST['hours']) ? $_POST['hours'] : [];
        $parsed = [];
        for ($d = 1; $d <= 7; $d++) {
            $row = isset($hoursInput[$d]) && is_array($hoursInput[$d]) ? $hoursInput[$d] : [];
            $isClosed = !empty($row['is_closed']) ? 1 : 0;
            if ($isClosed === 1) {
                $parsed[$d] = ['is_closed' => 1, 'open_hour' => null, 'close_hour' => null];
            } else {
                $openH = (int) ($row['open_hour'] ?? 8);
                $closeH = (int) ($row['close_hour'] ?? 22);
                if ($openH < 0 || $openH > 23 || $closeH < 1 || $closeH > 24 || $closeH <= $openH) {
                    set_flash('error', 'Jam tutup pada hari ' . DAY_NAMES_ID[$d] . ' harus lebih besar dari jam buka.');
                    redirect('owner_venue_detail.php?id=' . $venueId . '#jadwal');
                }
                $parsed[$d] = ['is_closed' => 0, 'open_hour' => $openH, 'close_hour' => $closeH];
            }
        }

        db_transaction(static function () use ($venueId, $parsed): void {
            $nowUtc = gmdate('Y-m-d H:i:s');
            foreach ($parsed as $day => $h) {
                $existing = db_scalar('SELECT id FROM operating_hours WHERE venue_id = ? AND day_of_week = ? LIMIT 1', 'ii', [$venueId, $day]);
                if ($existing !== null) {
                    db_execute(
                        'UPDATE operating_hours SET open_hour = ?, close_hour = ?, is_closed = ?, updated_at = ? WHERE id = ?',
                        'iiisi',
                        [$h['open_hour'], $h['close_hour'], $h['is_closed'], $nowUtc, (int) $existing]
                    );
                } else {
                    db_execute(
                        'INSERT INTO operating_hours (venue_id, day_of_week, open_hour, close_hour, is_closed, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?)',
                        'iiiiiss',
                        [$venueId, $day, $h['open_hour'], $h['close_hour'], $h['is_closed'], $nowUtc, $nowUtc]
                    );
                }
            }
        });

        set_flash('success', 'Jam operasional berhasil disimpan.');
        redirect('owner_venue_detail.php?id=' . $venueId . '#jadwal');
    }

    // Aksi 6: Tambah blokir jadwal pemeliharaan lapangan (cek konflik booking aktif via locking)
    if ($action === 'create_block') {
        $blockCourtId = (int) ($_POST['court_id'] ?? 0);
        $blockDate = trim((string) ($_POST['block_date'] ?? ''));
        $startHour = (int) ($_POST['start_hour'] ?? 0);
        $endHour = (int) ($_POST['end_hour'] ?? 0);
        $reason = trim((string) ($_POST['reason'] ?? ''));

        $ownsCourt = (int) db_scalar(
            'SELECT COUNT(*) FROM courts WHERE id = ? AND venue_id = ? AND deleted_at IS NULL',
            'ii',
            [$blockCourtId, $venueId]
        );
        if ($ownsCourt === 0) {
            set_flash('error', 'Pilih lapangan yang valid.');
            redirect('owner_venue_detail.php?id=' . $venueId . '#blokir');
        }

        $res = create_court_block_locked($ownerId, $blockCourtId, $blockDate, $startHour, $endHour, $reason);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Blokir jadwal berhasil ditambahkan.' : ($res['error'] ?? 'Gagal membuat blokir jadwal.'));
        redirect('owner_venue_detail.php?id=' . $venueId . '#blokir');
    }

    // Aksi 7: Hapus blokir jadwal milik venue ini
    if ($action === 'delete_block') {
        $blockId = (int) ($_POST['block_id'] ?? 0);
        $row = db_query_one(
            'SELECT cb.id FROM court_blocks cb INNER JOIN courts c ON c.id = cb.court_id WHERE cb.id = ? AND c.venue_id = ? LIMIT 1',
            'ii',
            [$blockId, $venueId]
        );
        if ($row !== null) {
            db_execute('DELETE FROM court_blocks WHERE id = ?', 'i', [$blockId]);
            set_flash('success', 'Blokir jadwal dihapus.');
        }
        redirect('owner_venue_detail.php?id=' . $venueId . '#blokir');
    }

    // Aksi 8: Soft-delete venue dan seluruh court anaknya bila tidak ada booking aktif mendatang
    if ($action === 'delete_venue') {
        $delRes = db_transaction(static function () use ($venueId, $ownerId): array {
            $lockedV = db_query_one('SELECT id, status FROM venues WHERE id = ? AND owner_id = ? AND deleted_at IS NULL FOR UPDATE', 'ii', [$venueId, $ownerId]);
            if ($lockedV === null) {
                return ['ok' => false, 'error' => 'Venue tidak ditemukan.'];
            }
            if ($lockedV['status'] === 'suspended') {
                return ['ok' => false, 'error' => 'Venue yang ditangguhkan tidak dapat dihapus.'];
            }

            // Kunci seluruh baris courts anak agar tidak ada booking baru paralel saat pengecekan
            db_query_all('SELECT id FROM courts WHERE venue_id = ? FOR UPDATE', 'i', [$venueId]);
            $nowUtc = gmdate('Y-m-d H:i:s');

            $activeBookings = (int) db_scalar(
                'SELECT COUNT(*)
                 FROM bookings b
                 INNER JOIN courts c ON c.id = b.court_id
                 WHERE c.venue_id = ?
                   AND b.end_at > ?
                   AND (b.status = "confirmed" OR (b.status = "pending" AND (b.expires_at IS NULL OR b.expires_at > ?)))',
                'iss',
                [$venueId, $nowUtc, $nowUtc]
            );
            if ($activeBookings > 0) {
                return ['ok' => false, 'error' => 'Venue tidak dapat dihapus karena masih memiliki booking aktif mendatang.'];
            }

            db_execute('UPDATE courts SET is_active = 0, deleted_at = ?, updated_at = ? WHERE venue_id = ? AND deleted_at IS NULL', 'ssi', [$nowUtc, $nowUtc, $venueId]);
            db_execute('UPDATE venues SET is_active = 0, deleted_at = ?, updated_at = ? WHERE id = ?', 'ssi', [$nowUtc, $nowUtc, $venueId]);

            return ['ok' => true];
        });

        if ($delRes['ok']) {
            set_flash('success', 'Venue berhasil dihapus.');
            redirect('owner_venues.php');
        }
        set_flash('error', $delRes['error'] ?? 'Venue gagal dihapus.');
        redirect('owner_venue_detail.php?id=' . $venueId);
    }
}

// Muat data terkait untuk tampilan manajemen venue
$images = db_query_all('SELECT id, path, sort_order FROM venue_images WHERE venue_id = ? ORDER BY sort_order ASC, id ASC', 'i', [$venueId]);

$courts = db_query_all(
    'SELECT c.*, s.name AS sport_name
     FROM courts c
     INNER JOIN sports s ON s.id = c.sport_id
     WHERE c.venue_id = ? AND c.deleted_at IS NULL
     ORDER BY c.name ASC, c.id ASC',
    'i',
    [$venueId]
);

$hoursRows = db_query_all('SELECT * FROM operating_hours WHERE venue_id = ? ORDER BY day_of_week ASC', 'i', [$venueId]);
$hoursByDay = [];
foreach ($hoursRows as $hr) {
    $hoursByDay[(int) $hr['day_of_week']] = $hr;
}
for ($d = 1; $d <= 7; $d++) {
    if (!isset($hoursByDay[$d])) {
        $hoursByDay[$d] = ['day_of_week' => $d, 'open_hour' => 8, 'close_hour' => 22, 'is_closed' => 0];
    }
}

$nowUtc = gmdate('Y-m-d H:i:s');
$blocks = db_query_all(
    'SELECT cb.*, c.name AS court_name
     FROM court_blocks cb
     INNER JOIN courts c ON c.id = cb.court_id
     WHERE c.venue_id = ? AND c.deleted_at IS NULL AND cb.end_at >= ?
     ORDER BY cb.start_at ASC
     LIMIT 30',
    'is',
    [$venueId, $nowUtc]
);

$rawFacilities = json_decode((string) ($venue['facilities'] ?? '[]'), true);
$selectedFacilities = is_array($rawFacilities) ? $rawFacilities : [];

$pageTitle = (string) $venue['name'];

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/owner/venue_detail.php';
require __DIR__ . '/includes/footer.php';
