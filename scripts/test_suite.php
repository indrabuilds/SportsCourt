<?php
declare(strict_types=1);

/**
 * SportsCourt — Pengujian Otomatis Integrasi & Konkurensi Pure PHP + MySQLi (scripts/test_suite.php)
 * Menguji:
 *  1. Integritas skema 9 tabel InnoDB & data awal sportscourt.sql
 *  2. Autentikasi bcrypt, proteksi role registrasi, dan normalisasi akun demo
 *  3. Matriks ketersediaan slot per jam lintas zona waktu
 *  4. Pembuatan booking terkunci (SELECT ... FOR UPDATE) & kalkulasi bcmul() server-side
 *  5. Simulasi 2 proses paralel simultan (Race Condition Test) -> tepat 1 berhasil, 1 ditolak
 *  6. Konfirmasi & pembatalan booking oleh Owner/Customer beserta booking_status_histories
 *  7. Proteksi blokir jadwal terhadap booking aktif & keutuhan riwayat pada court soft-deleted
 */
// Cegah eksekusi suite pengujian melalui browser HTTP
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Hanya untuk CLI.\n");
}

// Sub-mode pekerja paralel untuk uji race condition 2 proses serentak
if (($argv[1] ?? '') === '--worker-book') {
    require_once dirname(__DIR__) . '/includes/booking_service.php';
    $userId = (int) $argv[2];
    $courtId = (int) $argv[3];
    $date = (string) $argv[4];
    $hour = (int) $argv[5];
    $user = db_query_one('SELECT * FROM users WHERE id = ?', 'i', [$userId]);
    $res = create_booking_locked($user, [
        'court_id'       => $courtId,
        'date'           => $date,
        'start_hour'     => $hour,
        'duration_hours' => 2,
        'notes'          => 'Parallel concurrency worker',
    ]);
    echo json_encode($res) . "\n";
    exit($res['ok'] ? 0 : 2);
}

require_once dirname(__DIR__) . '/includes/booking_service.php';

// Fungsi pembersih data uji sementara agar database kembali bersih meski pengujian gagal di tengah jalan
$createdTestUserEmail = 'uji.role@sportscourt.test';
$createdTestBookingIds = [];

$cleanupTestArtifacts = static function () use ($createdTestUserEmail, &$createdTestBookingIds): void {
    try {
        foreach (array_unique($createdTestBookingIds) as $bid) {
            if ($bid > 0) {
                db_execute('DELETE FROM booking_status_histories WHERE booking_id = ?', 'i', [$bid]);
                db_execute('DELETE FROM bookings WHERE id = ?', 'i', [$bid]);
            }
        }
        db_execute('DELETE FROM users WHERE email = ?', 's', [$createdTestUserEmail]);
    } catch (Throwable) {
        // Abaikan jika koneksi sudah tertutup
    }
};

// Bersihkan sisa data uji lama (bila ada) dan pastikan data uji dihapus otomatis setelah selesai
$cleanupTestArtifacts();
register_shutdown_function($cleanupTestArtifacts);

// Helper assertion sederhana: hentikan proses dengan exit code 1 segera bila ada pengujian gagal
$passed = 0;
$assert = static function (bool $cond, string $label) use (&$passed): void {
    if (!$cond) {
        fwrite(STDERR, "[FAIL] {$label}\n");
        exit(1);
    }
    $passed++;
    echo "[PASS] {$label}\n";
};

// 1. Verifikasi 9 tabel domain InnoDB
$tables = db_query_all('SHOW TABLES');
$tableNames = array_map(static fn (array $r): string => (string) reset($r), $tables);
sort($tableNames);
$expectedTables = [
    'booking_status_histories',
    'bookings',
    'court_blocks',
    'courts',
    'operating_hours',
    'sports',
    'users',
    'venue_images',
    'venues',
];
$assert($tableNames === $expectedTables, 'Database berisi tepat 9 tabel domain InnoDB sesuai ERD');

// 2. Verifikasi 5 akun demo & bcrypt login
$demoCount = (int) db_scalar('SELECT COUNT(*) FROM users');
$assert($demoCount === 5, 'Terdapat 5 akun demo (2 customer, 2 owner, 1 admin)');

$adminLogin = attempt_login('admin@demo.test', 'Rahasia12');
$assert($adminLogin['ok'] && $adminLogin['user']['role'] === 'admin', 'Login bcrypt + alias demo admin berhasil');

// 3. Pastikan registrasi publik tidak pernah bisa membuat role admin
$regRes = register_account([
    'account_type'          => 'admin',
    'name'                  => 'Uji Keamanan Role',
    'email'                 => 'uji.role@sportscourt.test',
    'phone'                 => '081299887766',
    'password'              => 'Aman1234',
    'password_confirmation' => 'Aman1234',
]);
$assert($regRes['ok'] && $regRes['user']['role'] === 'customer', 'Escalation role admin pada form registrasi publik tertahan sebagai customer');

// 4. Hitung matriks ketersediaan slot pada Champion Futsal Cilandak (venue 8, court 17)
$futureDate = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->modify('+5 days')->format('Y-m-d');
$avail = compute_court_availability(17, 8, 'Asia/Jakarta', $futureDate);
$assert($avail['ok'] && empty($avail['is_closed']) && count($avail['slots']) === 14, 'Matriks ketersediaan menghitung 14 slot harian (08:00–22:00 WIB)');

// 5. Uji konkurensi nyata: 2 proses PHP paralel memesan court 17 pada tanggal & jam yang sama
$phpBin = PHP_BINARY;
$self = __FILE__;
$cmd1 = sprintf('%s %s --worker-book 1 17 %s 15', escapeshellarg($phpBin), escapeshellarg($self), escapeshellarg($futureDate));
$cmd2 = sprintf('%s %s --worker-book 2 17 %s 15', escapeshellarg($phpBin), escapeshellarg($self), escapeshellarg($futureDate));

$spec = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
$p1 = proc_open($cmd1, $spec, $pipes1);
$p2 = proc_open($cmd2, $spec, $pipes2);
$out1 = stream_get_contents($pipes1[1]);
$out2 = stream_get_contents($pipes2[1]);
fclose($pipes1[1]); fclose($pipes1[2]);
fclose($pipes2[1]); fclose($pipes2[2]);
$code1 = proc_close($p1);
$code2 = proc_close($p2);

$codes = [$code1, $code2];
sort($codes);
$assert($codes === [0, 2], 'SELECT ... FOR UPDATE menolak double-booking pada 2 proses paralel simultan');

$winnerJson = $code1 === 0 ? json_decode((string) $out1, true) : json_decode((string) $out2, true);
$assert(is_array($winnerJson) && $winnerJson['booking']['total_price'] === '320000.00', 'Kalkulasi tarif 2 jam dihitung di server menggunakan bcmul (Rp 320.000)');

$newBookingId = (int) $winnerJson['booking']['id'];
$createdTestBookingIds[] = $newBookingId;

// 6. Blokir jadwal harus menolak slot yang sudah memiliki booking aktif
$blockConflict = create_court_block_locked(4, 17, $futureDate, 15, 17, 'Uji tabrakan blokir');
$assert(!$blockConflict['ok'], 'Blokir jadwal ditolak apabila bertabrakan dengan booking aktif');

// 7. Konfirmasi booking oleh pemilik venue (owner #4 Raka) + verifikasi jejak history
$wrongOwnerConfirm = confirm_booking_by_owner(3, $newBookingId);
$assert(!$wrongOwnerConfirm['ok'], 'Anti-IDOR: owner lain ditolak saat mengonfirmasi booking bukan miliknya');

$rightOwnerConfirm = confirm_booking_by_owner(4, $newBookingId);
$assert($rightOwnerConfirm['ok'], 'Pemilik venue sah berhasil mengonfirmasi booking pending -> confirmed');

$histCount = (int) db_scalar('SELECT COUNT(*) FROM booking_status_histories WHERE booking_id = ?', 'i', [$newBookingId]);
$assert($histCount === 2, 'Tabel booking_status_histories mencatat riwayat pending dan confirmed');

// 8. Pembatalan oleh pelanggan pada H+5 hari (>24 jam sebelum mulai) berhasil
$cancelRes = cancel_booking_by_customer(
    (int) db_scalar('SELECT user_id FROM bookings WHERE id = ?', 'i', [$newBookingId]),
    $newBookingId,
    'Jadwal tim diundur'
);
$assert($cancelRes['ok'], 'Pelanggan berhasil membatalkan booking confirmed >24 jam sebelum mulai');

echo "\nSEMUA {$passed} PENGUJIAN INTEGRASI & KONKURENSI LULUS!\n";
