<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Pengajuan Booking Lapangan (booking_new.php)
 * Harga tidak pernah dipercaya dari form HTML; create_booking_locked() mengunci baris courts
 * menggunakan SELECT ... FOR UPDATE dan menghitung tarif di server dengan bcmul().
 */
require_once __DIR__ . '/includes/booking_service.php';

// Hanya pelanggan yang dapat mengajukan booking lapangan
$customer = require_role('customer');

// 1. Baca parameter pilihan lapangan, tanggal, dan jam mulai dari GET atau POST
$venueId = (int) ($_GET['venue'] ?? $_POST['venue'] ?? 0);
$courtId = (int) ($_GET['court'] ?? $_POST['court'] ?? 0);
$date = trim((string) ($_GET['date'] ?? $_POST['date'] ?? ''));
$rawHour = $_GET['hour'] ?? $_POST['hour'] ?? null;
$hour = ($rawHour !== null && preg_match('/^\d{1,2}$/', (string) $rawHour)) ? (int) $rawHour : -1;

$hasSelection = ($venueId > 0 && $courtId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && $hour >= 0 && $hour <= 23);

$venue = null;
$court = null;
$availability = null;
$formError = null;
$createdBooking = null;
$durationValue = (int) ($_POST['duration_hours'] ?? 1);
if ($durationValue < BOOKING_MIN_HOURS || $durationValue > BOOKING_MAX_HOURS) {
    $durationValue = 1;
}
$notesValue = trim((string) ($_POST['notes'] ?? ''));

// 2. Muat data venue & court aktif, proses pengajuan POST, lalu hitung ulang matriks ketersediaan slot
if ($hasSelection) {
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

    if ($venue !== null) {
        $court = db_query_one(
            'SELECT c.*, s.name AS sport_name
             FROM courts c
             INNER JOIN sports s ON s.id = c.sport_id
             WHERE c.id = ?
               AND c.venue_id = ?
               AND c.deleted_at IS NULL
               AND c.is_active = 1
               AND s.is_active = 1
             LIMIT 1',
            'ii',
            [$courtId, $venueId]
        );
    }

    // 3. Proses pembuatan booking terkunci (SELECT ... FOR UPDATE + kalkulasi harga server-side)
    if ($venue !== null && $court !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $res = create_booking_locked($customer, [
            'court_id'       => $courtId,
            'date'           => $date,
            'start_hour'     => $hour,
            'duration_hours' => $durationValue,
            'notes'          => $notesValue,
        ]);

        if ($res['ok']) {
            $createdBooking = $res['booking'];
        } else {
            $formError = $res['error'] ?? 'Booking gagal diajukan.';
        }
    }

    if ($venue !== null && $court !== null && $createdBooking === null) {
        $availability = compute_court_availability($courtId, $venueId, (string) $venue['timezone'], $date);
    }
}

$pageTitle = 'Ajukan booking';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/customer/booking_new.php';
require __DIR__ . '/includes/footer.php';
