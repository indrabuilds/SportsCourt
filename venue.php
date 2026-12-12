<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Detail Venue Publik & Matriks Ketersediaan Slot (venue.php)
 * Hanya menampilkan venue yang telah disetujui admin (approved), aktif, dan milik owner aktif.
 */
require_once __DIR__ . '/includes/booking_service.php';

// Ambil data venue publik yang terverifikasi, aktif, dan pemiliknya tidak ditangguhkan
$venueId = (int) ($_GET['id'] ?? 0);
$venue = null;

if ($venueId > 0) {
    $venue = db_query_one(
        'SELECT v.*
         FROM venues v
         INNER JOIN users u ON u.id = v.owner_id
         WHERE v.id = ?
           AND v.deleted_at IS NULL
           AND v.status = "approved"
           AND v.is_active = 1
           AND u.status = "active"
         LIMIT 1',
        'i',
        [$venueId]
    );
}

// Tampilkan halaman 404 standar bila venue tidak ditemukan atau tidak tayang publik
if ($venue === null) {
    render_error_page(
        404,
        'Venue tidak tersedia',
        'Venue ini belum disetujui, sedang ditutup, atau tidak ada.',
        'explore.php',
        'Kembali ke jelajah'
    );
}

$pageTitle = (string) $venue['name'];

// 1. Foto galeri venue
$images = db_query_all(
    'SELECT id, path, sort_order FROM venue_images WHERE venue_id = ? ORDER BY sort_order ASC, id ASC',
    'i',
    [$venueId]
);
$venue['cover_path'] = $images[0]['path'] ?? null;
$remainingImages = array_slice($images, 1);

// 2. Daftar lapangan aktif pada venue (dengan kategori olahraga aktif)
$courts = db_query_all(
    'SELECT c.id, c.name, c.price_per_hour, c.description, c.image_path,
            s.id AS sport_id, s.name AS sport_name, s.slug AS sport_slug
     FROM courts c
     INNER JOIN sports s ON s.id = c.sport_id
     WHERE c.venue_id = ?
       AND c.deleted_at IS NULL
       AND c.is_active = 1
       AND s.is_active = 1
     ORDER BY c.name ASC, c.id ASC',
    'i',
    [$venueId]
);

$sportSlugs = array_values(array_unique(array_map(static fn (array $c): string => (string) $c['sport_slug'], $courts)));

// 3. Jam operasional mingguan
$operatingHours = db_query_all(
    'SELECT day_of_week, is_closed, open_hour, close_hour
     FROM operating_hours
     WHERE venue_id = ?
     ORDER BY day_of_week ASC',
    'i',
    [$venueId]
);

// 4. Fasilitas venue (disimpan sebagai JSON array di kolom facilities)
$rawFacilities = json_decode((string) ($venue['facilities'] ?? '[]'), true);
$facilities = [];
if (is_array($rawFacilities)) {
    foreach ($rawFacilities as $fKey) {
        if (is_string($fKey) && isset(VENUE_FACILITIES[$fKey])) {
            $facilities[] = $fKey;
        }
    }
}

// 5. Lapangan & tanggal terpilih untuk matriks slot per jam
$requestedCourtId = (int) ($_GET['court'] ?? 0);
$selectedCourt = null;
foreach ($courts as $c) {
    if ((int) $c['id'] === $requestedCourtId) {
        $selectedCourt = $c;
        break;
    }
}
if ($selectedCourt === null && $courts !== []) {
    $selectedCourt = $courts[0];
}

$timezone = (string) $venue['timezone'];
$selectedDate = isset($_GET['date']) && trim((string) $_GET['date']) !== ''
    ? trim((string) $_GET['date'])
    : venue_today_date($timezone);

// Hitung matriks ketersediaan slot per jam dan status buka/tutup real-time sesuai zona waktu venue
$availability = null;
if ($selectedCourt !== null) {
    $availability = compute_court_availability((int) $selectedCourt['id'], $venueId, $timezone, $selectedDate);
}

$clockStatus = $operatingHours !== [] ? venue_clock_status($operatingHours, $timezone) : null;
$timezoneLabel = VENUE_TIMEZONES[$timezone] ?? $timezone;
$cleanTel = !empty($venue['phone']) ? preg_replace('/[^+\d]/', '', (string) $venue['phone']) : '';
$phoneHref = ($cleanTel !== null && $cleanTel !== '') ? 'tel:' . $cleanTel : null;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/public/venue.php';
require __DIR__ . '/includes/footer.php';
