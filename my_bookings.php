<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Daftar & Pembatalan Booking Pelanggan (my_bookings.php)
 */
require_once __DIR__ . '/includes/booking_service.php';

// Pastikan hanya pelanggan yang mengakses dan perbarui booking pending/confirmed yang jatuh tempo
$customer = require_role('customer');
sweep_due_bookings();

$customerId = (int) $customer['id'];

// 1. Tangani aksi pembatalan booking oleh pelanggan (CSRF + aturan H-24 jam untuk status confirmed)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['form_action'] ?? '');
    if ($action === 'cancel_booking') {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $reason = trim((string) ($_POST['reason'] ?? ''));

        $res = cancel_booking_by_customer($customerId, $bookingId, $reason !== '' ? $reason : null);
        if ($res['ok']) {
            set_flash('success', 'Booking berhasil dibatalkan.');
        } else {
            set_flash('error', $res['error'] ?? 'Booking gagal dibatalkan.');
        }

        $returnQuery = [];
        if (!empty($_POST['return_status'])) {
            $returnQuery['status'] = (string) $_POST['return_status'];
        }
        if (!empty($_POST['return_period'])) {
            $returnQuery['period'] = (string) $_POST['return_period'];
        }
        redirect('my_bookings.php' . ($returnQuery !== [] ? '?' . http_build_query($returnQuery) : ''));
    }
}

// 2. Validasi filter status dan periode (allowlist) dari parameter GET
$allowedStatuses = ['', 'pending', 'confirmed', 'rejected', 'cancelled', 'completed', 'expired'];
$statusFilter = in_array((string) ($_GET['status'] ?? ''), $allowedStatuses, true)
    ? (string) ($_GET['status'] ?? '')
    : '';

$allowedPeriods = ['', 'upcoming', 'past'];
$periodFilter = in_array((string) ($_GET['period'] ?? ''), $allowedPeriods, true)
    ? (string) ($_GET['period'] ?? '')
    : '';

$nowUtc = gmdate('Y-m-d H:i:s');

// 3. Hitung metrik ringkasan jadwal aktif dan menunggu konfirmasi milik pelanggan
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

// 4. Susun filter dinamis, paginasi 10 baris/halaman, dan muat daftar booking pelanggan
$where = ['b.user_id = ?'];
$types = 'i';
$params = [$customerId];

if ($statusFilter !== '') {
    $where[] = 'b.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}
if ($periodFilter === 'upcoming') {
    $where[] = 'b.end_at > ?';
    $types .= 's';
    $params[] = $nowUtc;
} elseif ($periodFilter === 'past') {
    $where[] = 'b.end_at <= ?';
    $types .= 's';
    $params[] = $nowUtc;
}

$whereSql = implode(' AND ', $where);
$perPage = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$totalRows = (int) db_scalar("SELECT COUNT(*) FROM bookings b WHERE {$whereSql}", $types, $params);
$lastPage = max(1, (int) ceil($totalRows / $perPage));
if ($currentPage > $lastPage) {
    $currentPage = $lastPage;
}
$offset = ($currentPage - 1) * $perPage;

$bookings = db_query_all(
    "SELECT b.*, c.name AS court_name, v.name AS venue_name, v.timezone, v.owner_id
     FROM bookings b
     INNER JOIN courts c ON c.id = b.court_id
     INNER JOIN venues v ON v.id = c.venue_id
     WHERE {$whereSql}
     ORDER BY b.start_at DESC, b.id DESC
     LIMIT ? OFFSET ?",
    $types . 'ii',
    array_merge($params, [$perPage, $offset])
);

// Helper pembangun URL filter dan paginasi tanpa menghilangkan parameter aktif lainnya
$buildMyBookingsUrl = static function (array $overrides = []) use ($statusFilter, $periodFilter, $currentPage): string {
    $q = [
        'status' => $overrides['status'] ?? $statusFilter,
        'period' => $overrides['period'] ?? $periodFilter,
        'page'   => $overrides['page'] ?? $currentPage,
    ];
    $filtered = [];
    if ($q['status'] !== '') {
        $filtered['status'] = $q['status'];
    }
    if ($q['period'] !== '') {
        $filtered['period'] = $q['period'];
    }
    if ((int) $q['page'] > 1) {
        $filtered['page'] = (string) $q['page'];
    }
    return base_url('my_bookings.php' . ($filtered !== [] ? '?' . http_build_query($filtered) : ''));
};

$pageTitle = 'Booking saya';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/customer/my_bookings.php';
require __DIR__ . '/includes/footer.php';
