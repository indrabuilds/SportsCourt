<?php
declare(strict_types=1);

/**
 * SportsCourt — Dashboard Moderator / Admin Platform (admin.php)
 * Menampilkan metrik global pengguna, venue, lapangan, antrean verifikasi, dan distribusi status booking.
 */
require_once __DIR__ . '/includes/booking_service.php';

// Pastikan hanya admin yang mengakses dan jalankan sweep status booking jatuh tempo
$admin = require_role('admin');
sweep_due_bookings();

// 1. Kumpulkan statistik ringkas platform (pengguna, pemilik, venue disetujui/pending, lapangan)
$usersCount = (int) db_scalar('SELECT COUNT(*) FROM users');
$ownersCount = (int) db_scalar('SELECT COUNT(*) FROM users WHERE role = "owner"');
$approvedVenuesCount = (int) db_scalar('SELECT COUNT(*) FROM venues WHERE deleted_at IS NULL AND status = "approved"');
$pendingVenuesCount = (int) db_scalar('SELECT COUNT(*) FROM venues WHERE deleted_at IS NULL AND status = "pending_verification"');
$courtsCount = (int) db_scalar(
    'SELECT COUNT(*) FROM courts c INNER JOIN venues v ON v.id = c.venue_id WHERE c.deleted_at IS NULL AND v.deleted_at IS NULL'
);

// 2. Ambil maksimal 8 venue terlama yang menunggu antrean verifikasi admin (FIFO)
$pendingVenues = db_query_all(
    'SELECT v.id, v.name, v.city, v.created_at, u.name AS owner_name
     FROM venues v
     INNER JOIN users u ON u.id = v.owner_id
     WHERE v.deleted_at IS NULL AND v.status = "pending_verification"
     ORDER BY v.created_at ASC, v.id ASC
     LIMIT 8'
);

// 3. Agregasi jumlah booking berdasarkan 6 status siklus hidup booking
$bookingStatusRows = db_query_all('SELECT status, COUNT(*) AS total FROM bookings GROUP BY status');
$bookingsByStatus = [
    'pending'   => 0,
    'confirmed' => 0,
    'rejected'  => 0,
    'cancelled' => 0,
    'completed' => 0,
    'expired'   => 0,
];
foreach ($bookingStatusRows as $r) {
    $st = (string) $r['status'];
    if (array_key_exists($st, $bookingsByStatus)) {
        $bookingsByStatus[$st] = (int) $r['total'];
    }
}

$pageTitle = 'Dashboard admin';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/admin/dashboard.php';
require __DIR__ . '/includes/footer.php';
