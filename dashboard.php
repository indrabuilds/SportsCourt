<?php
declare(strict_types=1);

/**
 * SportsCourt — Dashboard Pelanggan (dashboard.php)
 * Menampilkan ringkasan statistik jadwal aktif, jadwal mendatang, dan riwayat booking terakhir.
 */
require_once __DIR__ . '/includes/booking_service.php';

// Pastikan hanya pelanggan yang mengakses dan sinkronkan status booking kedaluwarsa/selesai
$customer = require_role('customer');
sweep_due_bookings();

$customerId = (int) $customer['id'];
$nowUtc = gmdate('Y-m-d H:i:s');

// 1. Hitung ringkasan jumlah booking mendatang dan booking yang masih menunggu konfirmasi
$upcomingCount = (int) db_scalar(
    'SELECT COUNT(*) FROM bookings
     WHERE user_id = ?
       AND end_at > ?
       AND (status = "confirmed" OR (status = "pending" AND (expires_at IS NULL OR expires_at > ?)))',
    'iss',
    [$customerId, $nowUtc, $nowUtc]
);

$pendingCount = (int) db_scalar(
    'SELECT COUNT(*) FROM bookings
     WHERE user_id = ?
       AND status = "pending"
       AND (expires_at IS NULL OR expires_at > ?)',
    'is',
    [$customerId, $nowUtc]
);

// Gunakan JOIN tanpa filter deleted_at agar riwayat booking pada lapangan soft-deleted tetap tampil utuh
$upcomingBookings = db_query_all(
    'SELECT b.*, c.name AS court_name, v.name AS venue_name, v.timezone
     FROM bookings b
     INNER JOIN courts c ON c.id = b.court_id
     INNER JOIN venues v ON v.id = c.venue_id
     WHERE b.user_id = ?
       AND b.end_at > ?
       AND (b.status = "confirmed" OR (b.status = "pending" AND (b.expires_at IS NULL OR b.expires_at > ?)))
     ORDER BY b.start_at ASC
     LIMIT 5',
    'iss',
    [$customerId, $nowUtc, $nowUtc]
);

// 2. Ambil 5 riwayat pengajuan booking terbaru untuk tabel ringkasan
$recentBookings = db_query_all(
    'SELECT b.*, c.name AS court_name, v.name AS venue_name, v.timezone
     FROM bookings b
     INNER JOIN courts c ON c.id = b.court_id
     INNER JOIN venues v ON v.id = c.venue_id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC, b.id DESC
     LIMIT 5',
    'i',
    [$customerId]
);

// 3. Bangun inisial 2 huruf dari nama pelanggan untuk avatar kartu profil
$words = preg_split('/\s+/', trim((string) $customer['name'])) ?: [];
$initials = '';
foreach (array_slice($words, 0, 2) as $w) {
    if ($w !== '') {
        $initials .= mb_strtoupper(mb_substr($w, 0, 1));
    }
}
if ($initials === '') {
    $initials = 'SC';
}

$pageTitle = 'Dashboard';
$compactMain = true;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/customer/dashboard.php';
require __DIR__ . '/includes/footer.php';
