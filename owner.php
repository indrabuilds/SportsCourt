<?php
declare(strict_types=1);

/**
 * SportsCourt — Dashboard Pemilik Venue (owner.php)
 * Menampilkan metrik venue & lapangan aktif, antrean pesanan masuk, serta 5 booking terbaru.
 */
require_once __DIR__ . '/includes/booking_service.php';

// Pastikan hanya pemilik venue yang mengakses dan sinkronkan status booking jatuh tempo
$owner = require_role('owner');
sweep_due_bookings();

$ownerId = (int) $owner['id'];
$nowUtc = gmdate('Y-m-d H:i:s');

// 1. Hitung ringkasan KPI pemilik: jumlah venue, lapangan, pesanan pending, dan pesanan confirmed mendatang
$venuesCount = (int) db_scalar(
    'SELECT COUNT(*) FROM venues WHERE owner_id = ? AND deleted_at IS NULL',
    'i',
    [$ownerId]
);

$courtsCount = (int) db_scalar(
    'SELECT COUNT(*)
     FROM courts c
     INNER JOIN venues v ON v.id = c.venue_id
     WHERE v.owner_id = ? AND v.deleted_at IS NULL AND c.deleted_at IS NULL',
    'i',
    [$ownerId]
);

$pendingBookingsCount = (int) db_scalar(
    'SELECT COUNT(*)
     FROM bookings b
     INNER JOIN courts c ON c.id = b.court_id
     INNER JOIN venues v ON v.id = c.venue_id
     WHERE v.owner_id = ?
       AND b.status = "pending"
       AND (b.expires_at IS NULL OR b.expires_at > ?)',
    'is',
    [$ownerId, $nowUtc]
);

$confirmedUpcomingCount = (int) db_scalar(
    'SELECT COUNT(*)
     FROM bookings b
     INNER JOIN courts c ON c.id = b.court_id
     INNER JOIN venues v ON v.id = c.venue_id
     WHERE v.owner_id = ?
       AND b.status = "confirmed"
       AND b.end_at > ?',
    'is',
    [$ownerId, $nowUtc]
);

// Termasuk riwayat dari lapangan soft-deleted agar histori pesanan tidak hilang
$recentBookings = db_query_all(
    'SELECT b.*, c.name AS court_name, v.name AS venue_name, v.timezone,
            u.name AS customer_name, u.phone AS customer_phone
     FROM bookings b
     INNER JOIN courts c ON c.id = b.court_id
     INNER JOIN venues v ON v.id = c.venue_id
     INNER JOIN users u ON u.id = b.user_id
     WHERE v.owner_id = ?
     ORDER BY b.created_at DESC, b.id DESC
     LIMIT 5',
    'i',
    [$ownerId]
);

$pageTitle = 'Dashboard pemilik venue';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/owner/dashboard.php';
require __DIR__ . '/includes/footer.php';
