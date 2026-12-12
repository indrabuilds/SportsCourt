<?php
declare(strict_types=1);

/**
 * SportsCourt — Daftar Venue Milik Owner & Form Pendaftaran Venue Baru (owner_venues.php)
 * Venue baru otomatis berstatus pending_verification beserta jam operasional default 08:00–22:00.
 */
require_once __DIR__ . '/includes/auth.php';

// Hanya pemilik venue yang boleh mengelola daftar atau mendaftarkan venue baru
$owner = require_role('owner');
$ownerId = (int) $owner['id'];

// Mode tampilan ganda: formulir pendaftaran venue baru (?action=new / POST create_venue) atau daftar venue
$isNewForm = (($_GET['action'] ?? '') === 'new') || ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'create_venue');

if ($isNewForm) {
    $values = [
        'name'        => '',
        'description' => '',
        'address'     => '',
        'city'        => '',
        'province'    => '',
        'phone'       => '',
        'timezone'    => 'Asia/Jakarta',
        'facilities'  => [],
    ];
    $errors = [];

    // Validasi & simpan venue baru beserta 7 baris jam operasional default dalam satu transaksi ACID
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $rawFacilities = isset($_POST['facilities']) && is_array($_POST['facilities']) ? $_POST['facilities'] : [];
        $cleanFacilities = [];
        foreach ($rawFacilities as $fKey) {
            if (is_string($fKey) && isset(VENUE_FACILITIES[$fKey])) {
                $cleanFacilities[] = $fKey;
            }
        }
        $cleanFacilities = array_values(array_unique($cleanFacilities));

        $values = [
            'name'        => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'address'     => trim((string) ($_POST['address'] ?? '')),
            'city'        => trim((string) ($_POST['city'] ?? '')),
            'province'    => trim((string) ($_POST['province'] ?? '')),
            'phone'       => trim((string) ($_POST['phone'] ?? '')),
            'timezone'    => trim((string) ($_POST['timezone'] ?? 'Asia/Jakarta')),
            'facilities'  => $cleanFacilities,
        ];

        if ($values['name'] === '' || mb_strlen($values['name']) > 150) {
            $errors['name'] = 'Nama venue wajib diisi (maksimal 150 karakter).';
        }
        if ($values['address'] === '' || mb_strlen($values['address']) > 255) {
            $errors['address'] = 'Alamat lengkap wajib diisi (maksimal 255 karakter).';
        }
        if ($values['city'] === '' || mb_strlen($values['city']) > 100) {
            $errors['city'] = 'Kota wajib diisi (maksimal 100 karakter).';
        }
        if ($values['province'] === '' || mb_strlen($values['province']) > 100) {
            $errors['province'] = 'Provinsi wajib diisi (maksimal 100 karakter).';
        }
        if ($values['phone'] === '' || !preg_match('/^\+?[0-9]{8,20}$/', $values['phone'])) {
            $errors['phone'] = 'Nomor telepon venue wajib diisi (8–20 digit angka).';
        }
        if (!isset(VENUE_TIMEZONES[$values['timezone']])) {
            $errors['timezone'] = 'Pilih zona waktu Indonesia yang valid.';
        }
        if ($values['description'] === '' || mb_strlen($values['description']) > 2000) {
            $errors['description'] = 'Deskripsi venue wajib diisi (maksimal 2000 karakter).';
        }

        if ($errors === []) {
            $newVenueId = db_transaction(static function () use ($ownerId, $values): int {
                $slug = unique_venue_slug($values['name']);
                $nowUtc = gmdate('Y-m-d H:i:s');
                $facilitiesJson = json_encode($values['facilities'], JSON_UNESCAPED_UNICODE);

                $vid = db_execute(
                    'INSERT INTO venues
                     (owner_id, name, slug, description, address, city, province, phone, timezone, facilities, status, is_active, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending_verification", 1, ?, ?)',
                    'isssssssssss',
                    [
                        $ownerId,
                        $values['name'],
                        $slug,
                        $values['description'],
                        $values['address'],
                        $values['city'],
                        $values['province'],
                        $values['phone'],
                        $values['timezone'],
                        $facilitiesJson,
                        $nowUtc,
                        $nowUtc,
                    ]
                );

                for ($day = 1; $day <= 7; $day++) {
                    db_execute(
                        'INSERT INTO operating_hours (venue_id, day_of_week, open_hour, close_hour, is_closed, created_at, updated_at)
                         VALUES (?, ?, 8, 22, 0, ?, ?)',
                        'iiss',
                        [$vid, $day, $nowUtc, $nowUtc]
                    );
                }

                return $vid;
            });

            set_flash('success', 'Venue berhasil didaftarkan dan menunggu verifikasi admin. Silakan tambahkan lapangan dan foto.');
            redirect('owner_venue_detail.php?id=' . $newVenueId);
        }
    }

    $pageTitle = 'Tambah venue baru';
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/views/owner/venue_form.php';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Muat seluruh venue aktif (belum soft-delete) milik owner beserta jumlah lapangannya
$venues = db_query_all(
    'SELECT v.*,
            (SELECT COUNT(*) FROM courts c WHERE c.venue_id = v.id AND c.deleted_at IS NULL) AS courts_count
     FROM venues v
     WHERE v.owner_id = ? AND v.deleted_at IS NULL
     ORDER BY v.created_at DESC, v.id DESC',
    'i',
    [$ownerId]
);

$pageTitle = 'Venue saya';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/owner/venues.php';
require __DIR__ . '/includes/footer.php';
