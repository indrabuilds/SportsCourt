<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Pemantauan Booking Global (Read-Only) oleh Admin (admin_bookings.php)
 * Menampilkan seluruh booking beserta lini masa audit booking_status_histories.
 */
require_once __DIR__ . '/includes/booking_service.php';

// Halaman pantauan bersifat read-only khusus admin dengan status booking tersinkronisasi
require_role('admin');
sweep_due_bookings();

// Mode detail booking (?id=...): tampilkan informasi lengkap beserta audit trail perubahan status
$detailId = (int) ($_GET['id'] ?? 0);

if ($detailId > 0) {
    $booking = db_query_one(
        'SELECT b.*, c.name AS court_name, v.id AS venue_id, v.name AS venue_name, v.timezone,
                u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
         FROM bookings b
         INNER JOIN courts c ON c.id = b.court_id
         INNER JOIN venues v ON v.id = c.venue_id
         INNER JOIN users u ON u.id = b.user_id
         WHERE b.id = ?
         LIMIT 1',
        'i',
        [$detailId]
    );

    if ($booking === null) {
        render_error_page(
            404,
            'Booking tidak ditemukan',
            '',
            'admin_bookings.php',
            'Kembali ke pantauan'
        );
    }

    $histories = db_query_all(
        'SELECT h.*, u.name AS actor_name
         FROM booking_status_histories h
         LEFT JOIN users u ON u.id = h.changed_by
         WHERE h.booking_id = ?
         ORDER BY h.created_at ASC, h.id ASC',
        'i',
        [$detailId]
    );

    $pageTitle = 'Booking ' . $booking['code'];
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/views/admin/booking_detail.php';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Mode daftar global: validasi filter status, venue, serta rentang tanggal lokal -> UTC
$allowedStatuses = ['', 'pending', 'confirmed', 'rejected', 'cancelled', 'completed', 'expired'];
$filterStatus = in_array((string) ($_GET['status'] ?? ''), $allowedStatuses, true)
    ? (string) ($_GET['status'] ?? '')
    : '';
$filterVenueId = (int) ($_GET['venue_id'] ?? 0);
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));

$allVenues = db_query_all('SELECT id, name, timezone FROM venues ORDER BY name ASC');
$filterTz = 'Asia/Jakarta';
foreach ($allVenues as $av) {
    if ((int) $av['id'] === $filterVenueId) {
        $filterTz = (string) $av['timezone'];
        break;
    }
}

// Susun klausa WHERE dinamis dan paginasi 15 baris per halaman
$where = ['1 = 1'];
$types = '';
$params = [];

if ($filterStatus !== '') {
    $where[] = 'b.status = ?';
    $types .= 's';
    $params[] = $filterStatus;
}
if ($filterVenueId > 0) {
    $where[] = 'v.id = ?';
    $types .= 'i';
    $params[] = $filterVenueId;
}
if ($dateFrom !== '') {
    $dFrom = venue_local_day($dateFrom, $filterTz);
    if ($dFrom !== null) {
        $where[] = 'b.start_at >= ?';
        $types .= 's';
        $params[] = to_utc_sql($dFrom);
    }
}
if ($dateTo !== '') {
    $dTo = venue_local_day($dateTo, $filterTz);
    if ($dTo !== null) {
        $where[] = 'b.start_at < ?';
        $types .= 's';
        $params[] = to_utc_sql($dTo->modify('+1 day'));
    }
}

$whereSql = implode(' AND ', $where);
$perPage = 15;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$totalRows = (int) db_scalar(
    "SELECT COUNT(*)
     FROM bookings b
     INNER JOIN courts c ON c.id = b.court_id
     INNER JOIN venues v ON v.id = c.venue_id
     WHERE {$whereSql}",
    $types,
    $params
);
$lastPage = max(1, (int) ceil($totalRows / $perPage));
if ($currentPage > $lastPage) {
    $currentPage = $lastPage;
}
$offset = ($currentPage - 1) * $perPage;

$bookings = db_query_all(
    "SELECT b.*, c.name AS court_name, v.name AS venue_name, v.timezone,
            u.name AS customer_name
     FROM bookings b
     INNER JOIN courts c ON c.id = b.court_id
     INNER JOIN venues v ON v.id = c.venue_id
     INNER JOIN users u ON u.id = b.user_id
     WHERE {$whereSql}
     ORDER BY b.start_at DESC, b.id DESC
     LIMIT ? OFFSET ?",
    $types . 'ii',
    array_merge($params, [$perPage, $offset])
);

$buildAdminBookingsUrl = static function (int $targetPage) use ($filterStatus, $filterVenueId, $dateFrom, $dateTo): string {
    $q = [];
    if ($filterStatus !== '') {
        $q['status'] = $filterStatus;
    }
    if ($filterVenueId > 0) {
        $q['venue_id'] = (string) $filterVenueId;
    }
    if ($dateFrom !== '') {
        $q['date_from'] = $dateFrom;
    }
    if ($dateTo !== '') {
        $q['date_to'] = $dateTo;
    }
    if ($targetPage > 1) {
        $q['page'] = (string) $targetPage;
    }
    return base_url('admin_bookings.php' . ($q !== [] ? '?' . http_build_query($q) : ''));
};

$pageTitle = 'Pantauan booking';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/admin/bookings.php';
require __DIR__ . '/includes/footer.php';
