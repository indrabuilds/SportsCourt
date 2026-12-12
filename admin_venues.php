<?php
declare(strict_types=1);

/**
 * SportsCourt — Halaman Verifikasi & Moderasi Venue oleh Admin (admin_venues.php)
 * Mendukung daftar filter (nama, kota, status) serta aksi state-machine terproteksi transaksi:
 *  - approve    (pending_verification / rejected -> approved)
 *  - reject     (pending_verification -> rejected, alasan wajib)
 *  - suspend    (approved -> suspended, alasan wajib)
 *  - reactivate (suspended -> approved)
 */
require_once __DIR__ . '/includes/auth.php';

// Pastikan hanya admin yang dapat memoderasi dan memverifikasi venue
$admin = require_role('admin');
$adminId = (int) $admin['id'];

// Mode tampilan ganda: detail moderasi satu venue (?id=...) atau daftar antrean venue
$detailId = (int) ($_GET['id'] ?? $_POST['venue_id'] ?? 0);

if ($detailId > 0) {
    // Proses transisi state-machine moderasi venue secara atomik (FOR UPDATE)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $kind = (string) ($_POST['form_action'] ?? '');
        $reason = trim((string) ($_POST['reason'] ?? ''));

        if (in_array($kind, ['reject', 'suspend'], true) && $reason === '') {
            set_flash('error', 'Alasan wajib diisi untuk menolak atau menangguhkan venue.');
            redirect('admin_venues.php?id=' . $detailId);
        }

        $modRes = db_transaction(static function () use ($detailId, $adminId, $kind, $reason): array {
            $locked = db_query_one('SELECT * FROM venues WHERE id = ? AND deleted_at IS NULL FOR UPDATE', 'i', [$detailId]);
            if ($locked === null) {
                return ['ok' => false, 'error' => 'Venue tidak ditemukan.'];
            }

            $cur = (string) $locked['status'];
            $nowUtc = gmdate('Y-m-d H:i:s');
            $cleanReason = mb_substr($reason, 0, 500);

            if ($kind === 'approve') {
                if (!in_array($cur, ['pending_verification', 'rejected'], true)) {
                    return ['ok' => false, 'error' => 'Hanya venue menunggu verifikasi atau ditolak yang dapat disetujui.'];
                }
                db_execute(
                    'UPDATE venues SET status = "approved", status_reason = NULL, verified_at = ?, verified_by = ?, updated_at = ? WHERE id = ?',
                    'sisi',
                    [$nowUtc, $adminId, $nowUtc, $detailId]
                );
                return ['ok' => true, 'message' => 'Venue berhasil disetujui dan tampil di katalog publik.'];
            }

            if ($kind === 'reject') {
                if ($cur !== 'pending_verification') {
                    return ['ok' => false, 'error' => 'Hanya venue berstatus menunggu verifikasi yang dapat ditolak.'];
                }
                db_execute(
                    'UPDATE venues SET status = "rejected", status_reason = ?, updated_at = ? WHERE id = ?',
                    'ssi',
                    [$cleanReason, $nowUtc, $detailId]
                );
                return ['ok' => true, 'message' => 'Venue ditolak beserta catatan untuk pemilik.'];
            }

            if ($kind === 'suspend') {
                if ($cur !== 'approved') {
                    return ['ok' => false, 'error' => 'Hanya venue berstatus disetujui yang dapat ditangguhkan.'];
                }
                db_execute(
                    'UPDATE venues SET status = "suspended", status_reason = ?, updated_at = ? WHERE id = ?',
                    'ssi',
                    [$cleanReason, $nowUtc, $detailId]
                );
                return ['ok' => true, 'message' => 'Venue ditangguhkan dari halaman publik.'];
            }

            if ($kind === 'reactivate') {
                if ($cur !== 'suspended') {
                    return ['ok' => false, 'error' => 'Hanya venue yang sedang ditangguhkan yang dapat diaktifkan kembali.'];
                }
                db_execute(
                    'UPDATE venues SET status = "approved", status_reason = NULL, updated_at = ? WHERE id = ?',
                    'si',
                    [$nowUtc, $detailId]
                );
                return ['ok' => true, 'message' => 'Venue berhasil diaktifkan kembali.'];
            }

            return ['ok' => false, 'error' => 'Aksi moderasi tidak dikenali.'];
        });

        set_flash($modRes['ok'] ? 'success' : 'error', $modRes['message'] ?? $modRes['error'] ?? 'Perubahan status gagal.');
        redirect('admin_venues.php?id=' . $detailId);
    }

    // Muat detail lengkap venue, pemilik, daftar lapangan, galeri foto, dan jam operasional
    $venue = db_query_one(
        'SELECT v.*, u.name AS owner_name, u.email AS owner_email, u.phone AS owner_phone
         FROM venues v
         INNER JOIN users u ON u.id = v.owner_id
         WHERE v.id = ? AND v.deleted_at IS NULL
         LIMIT 1',
        'i',
        [$detailId]
    );

    if ($venue === null) {
        render_error_page(
            404,
            'Venue tidak ditemukan',
            '',
            'admin_venues.php',
            'Kembali ke daftar'
        );
    }

    $courts = db_query_all(
        'SELECT c.*, s.name AS sport_name
         FROM courts c
         INNER JOIN sports s ON s.id = c.sport_id
         WHERE c.venue_id = ? AND c.deleted_at IS NULL
         ORDER BY c.name ASC',
        'i',
        [$detailId]
    );
    $images = db_query_all('SELECT id, path FROM venue_images WHERE venue_id = ? ORDER BY sort_order ASC, id ASC', 'i', [$detailId]);
    $hours = db_query_all('SELECT * FROM operating_hours WHERE venue_id = ? ORDER BY day_of_week ASC', 'i', [$detailId]);

    $pageTitle = 'Periksa ' . $venue['name'];
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/views/admin/venue_detail.php';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Tampilan daftar venue moderasi
$allowedStatuses = ['', 'pending_verification', 'approved', 'rejected', 'suspended'];
$filterStatus = in_array((string) ($_GET['status'] ?? ''), $allowedStatuses, true)
    ? (string) ($_GET['status'] ?? '')
    : '';
$filterQ = trim((string) ($_GET['q'] ?? ''));
$filterCity = trim((string) ($_GET['city'] ?? ''));

// Bangun filter dinamis, paginasi 10 baris, dan prioritaskan antrean pending_verification di atas
$where = ['v.deleted_at IS NULL'];
$types = '';
$params = [];

if ($filterStatus !== '') {
    $where[] = 'v.status = ?';
    $types .= 's';
    $params[] = $filterStatus;
}
if ($filterQ !== '') {
    $where[] = 'v.name LIKE ? ESCAPE "\\\\"';
    $types .= 's';
    $params[] = '%' . escape_like($filterQ) . '%';
}
if ($filterCity !== '') {
    $where[] = 'v.city LIKE ? ESCAPE "\\\\"';
    $types .= 's';
    $params[] = '%' . escape_like($filterCity) . '%';
}

$whereSql = implode(' AND ', $where);
$perPage = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$totalRows = (int) db_scalar("SELECT COUNT(*) FROM venues v WHERE {$whereSql}", $types, $params);
$lastPage = max(1, (int) ceil($totalRows / $perPage));
if ($currentPage > $lastPage) {
    $currentPage = $lastPage;
}
$offset = ($currentPage - 1) * $perPage;

$venues = db_query_all(
    "SELECT v.*, u.name AS owner_name,
            (SELECT COUNT(*) FROM courts c WHERE c.venue_id = v.id AND c.deleted_at IS NULL) AS courts_count
     FROM venues v
     INNER JOIN users u ON u.id = v.owner_id
     WHERE {$whereSql}
     ORDER BY FIELD(v.status, 'pending_verification', 'approved', 'rejected', 'suspended'), v.created_at DESC, v.id DESC
     LIMIT ? OFFSET ?",
    $types . 'ii',
    array_merge($params, [$perPage, $offset])
);

$buildAdminVenuesUrl = static function (int $targetPage) use ($filterStatus, $filterQ, $filterCity): string {
    $q = [];
    if ($filterStatus !== '') {
        $q['status'] = $filterStatus;
    }
    if ($filterQ !== '') {
        $q['q'] = $filterQ;
    }
    if ($filterCity !== '') {
        $q['city'] = $filterCity;
    }
    if ($targetPage > 1) {
        $q['page'] = (string) $targetPage;
    }
    return base_url('admin_venues.php' . ($q !== [] ? '?' . http_build_query($q) : ''));
};

$pageTitle = 'Verifikasi venue';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/views/admin/venues.php';
require __DIR__ . '/includes/footer.php';
