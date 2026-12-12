<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Manajemen Pesanan Masuk Pemilik Venue (owner_bookings.php)
 * Mendukung konfirmasi (confirm), penolakan (reject), dan pembatalan (cancel dengan alasan wajib).
 */
require_once __DIR__ . '/includes/booking_service.php';

// Pastikan hanya pemilik venue yang mengakses dan perbarui status booking jatuh tempo
$owner = require_role('owner');
sweep_due_bookings();

$ownerId = (int) $owner['id'];

// 1. Proses aksi transisi status booking oleh owner (confirm, reject, atau cancel dengan alasan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['form_action'] ?? '');
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));

    if ($action === 'confirm') {
        $res = confirm_booking_by_owner($ownerId, $bookingId);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Booking berhasil dikonfirmasi.' : ($res['error'] ?? 'Gagal mengonfirmasi booking.'));
    } elseif ($action === 'reject') {
        $res = reject_booking_by_owner($ownerId, $bookingId, $reason !== '' ? $reason : null);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Booking ditolak.' : ($res['error'] ?? 'Gagal menolak booking.'));
    } elseif ($action === 'cancel') {
        $res = cancel_booking_by_owner($ownerId, $bookingId, $reason);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Booking dibatalkan.' : ($res['error'] ?? 'Gagal membatalkan booking.'));
    }

    redirect('owner_bookings.php');
}

// 2. Muat daftar venue milik owner dan validasi filter venue/court/status/tanggal dari GET
$ownerVenues = db_query_all(
    'SELECT id, name, timezone FROM venues WHERE owner_id = ? AND deleted_at IS NULL ORDER BY name ASC',
    'i',
    [$ownerId]
);

$filterVenueId = (int) ($_GET['venue_id'] ?? 0);
$selectedVenueTz = 'Asia/Jakarta';
$ownsFilterVenue = false;
foreach ($ownerVenues as $ov) {
    if ((int) $ov['id'] === $filterVenueId) {
        $selectedVenueTz = (string) $ov['timezone'];
        $ownsFilterVenue = true;
        break;
    }
}
if (!$ownsFilterVenue) {
    $filterVenueId = 0;
}

$venueCourts = $filterVenueId > 0
    ? db_query_all('SELECT id, name FROM courts WHERE venue_id = ? AND deleted_at IS NULL ORDER BY name ASC', 'i', [$filterVenueId])
    : [];

$filterCourtId = (int) ($_GET['court_id'] ?? 0);
$allowedStatuses = ['', 'pending', 'confirmed', 'rejected', 'cancelled', 'completed', 'expired'];
$filterStatus = in_array((string) ($_GET['status'] ?? ''), $allowedStatuses, true)
    ? (string) ($_GET['status'] ?? '')
    : '';

$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));

// 3. Susun query filter dinamis (rentang tanggal lokal dikonversi ke UTC) dan paginasi 10 baris
$where = ['v.owner_id = ?'];
$types = 'i';
$params = [$ownerId];

if ($filterVenueId > 0) {
    $where[] = 'v.id = ?';
    $types .= 'i';
    $params[] = $filterVenueId;
}
if ($filterCourtId > 0) {
    $where[] = 'c.id = ?';
    $types .= 'i';
    $params[] = $filterCourtId;
}
if ($filterStatus !== '') {
    $where[] = 'b.status = ?';
    $types .= 's';
    $params[] = $filterStatus;
}
if ($dateFrom !== '') {
    $dFrom = venue_local_day($dateFrom, $selectedVenueTz);
    if ($dFrom !== null) {
        $where[] = 'b.start_at >= ?';
        $types .= 's';
        $params[] = to_utc_sql($dFrom);
    }
}
if ($dateTo !== '') {
    $dTo = venue_local_day($dateTo, $selectedVenueTz);
    if ($dTo !== null) {
        $where[] = 'b.start_at < ?';
        $types .= 's';
        $params[] = to_utc_sql($dTo->modify('+1 day'));
    }
}

$whereSql = implode(' AND ', $where);
$perPage = 10;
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
    "SELECT b.*, c.name AS court_name, c.deleted_at AS court_deleted_at,
            v.name AS venue_name, v.timezone, v.status AS venue_status, v.deleted_at AS venue_deleted_at, v.owner_id,
            u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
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

// Helper pembangun URL paginasi dengan mempertahankan seluruh filter pencarian aktif
$buildOwnerBookingsUrl = static function (int $targetPage) use ($filterVenueId, $filterCourtId, $filterStatus, $dateFrom, $dateTo): string {
    $q = [];
    if ($filterVenueId > 0) {
        $q['venue_id'] = (string) $filterVenueId;
    }
    if ($filterCourtId > 0) {
        $q['court_id'] = (string) $filterCourtId;
    }
    if ($filterStatus !== '') {
        $q['status'] = $filterStatus;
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
    return base_url('owner_bookings.php' . ($q !== [] ? '?' . http_build_query($q) : ''));
};

$pageTitle = 'Booking masuk';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/owner/bookings.php';
require __DIR__ . '/includes/footer.php';
