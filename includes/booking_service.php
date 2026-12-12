<?php
declare(strict_types=1);

// Cegah akses langsung via HTTP ke modul layanan booking
if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — Layanan Domain Booking, Ketersediaan Slot & Locking Konkurensi (MySQLi)
 *
 * Prinsip Keamanan & Integritas Data:
 *  - Harga (price_per_hour & total_price) selalu dihitung ulang di server menggunakan bcmul().
 *  - Mutasi jadwal wajib mengunci baris courts (SELECT ... FOR UPDATE) di dalam transaksi InnoDB
 *    dengan urutan kunci konsisten (courts -> bookings) agar bebas double-booking dan deadlock.
 *  - Seluruh interval waktu disimpan dalam UTC setengah-terbuka [start_at, end_at).
 */
require_once __DIR__ . '/auth.php';

/**
 * Menyapu otomatis booking pending yang melewati expires_at -> expired,
 * serta booking confirmed yang melewati end_at -> completed.
 */
function sweep_due_bookings(): void
{
    static $swept = false;
    if ($swept) {
        return;
    }
    $swept = true;

    $nowUtc = gmdate('Y-m-d H:i:s');

    // 1. Transisi otomatis booking pending yang melewati expires_at menjadi expired
    $dueExpired = db_query_all(
        'SELECT id FROM bookings WHERE status = "pending" AND expires_at IS NOT NULL AND expires_at <= ? LIMIT 100',
        's',
        [$nowUtc]
    );
    foreach ($dueExpired as $row) {
        $bid = (int) $row['id'];
        db_transaction(static function () use ($bid, $nowUtc): void {
            $locked = db_query_one('SELECT id, status, expires_at FROM bookings WHERE id = ? FOR UPDATE', 'i', [$bid]);
            if ($locked && $locked['status'] === 'pending' && $locked['expires_at'] !== null && $locked['expires_at'] <= $nowUtc) {
                db_execute('UPDATE bookings SET status = "expired", expires_at = NULL, updated_at = ? WHERE id = ?', 'si', [$nowUtc, $bid]);
                record_booking_history($bid, 'pending', 'expired', null, 'Kedaluwarsa otomatis');
            }
        });
    }

    // 2. Transisi otomatis booking confirmed yang jam selesainya (end_at) sudah lewat menjadi completed
    $dueCompleted = db_query_all(
        'SELECT id FROM bookings WHERE status = "confirmed" AND end_at <= ? LIMIT 100',
        's',
        [$nowUtc]
    );
    foreach ($dueCompleted as $row) {
        $bid = (int) $row['id'];
        db_transaction(static function () use ($bid, $nowUtc): void {
            $locked = db_query_one('SELECT id, status, end_at FROM bookings WHERE id = ? FOR UPDATE', 'i', [$bid]);
            if ($locked && $locked['status'] === 'confirmed' && $locked['end_at'] <= $nowUtc) {
                db_execute('UPDATE bookings SET status = "completed", updated_at = ? WHERE id = ?', 'si', [$nowUtc, $bid]);
                record_booking_history($bid, 'confirmed', 'completed', null, 'Jadwal selesai');
            }
        });
    }
}

/**
 * Mencatat riwayat perubahan status booking ke tabel booking_status_histories.
 */
function record_booking_history(int $bookingId, ?string $fromStatus, string $toStatus, ?int $actorId, ?string $reason): void
{
    $nowUtc = gmdate('Y-m-d H:i:s');
    $cleanReason = ($reason !== null && trim($reason) !== '') ? mb_substr(trim($reason), 0, 500) : null;
    db_execute(
        'INSERT INTO booking_status_histories (booking_id, from_status, to_status, changed_by, reason, created_at)
         VALUES (?, ?, ?, ?, ?, ?)',
        'ississ',
        [$bookingId, $fromStatus, $toStatus, $actorId, $cleanReason, $nowUtc]
    );
}

/**
 * Menghasilkan kode booking unik berformat SC-XXXXXXXX.
 */
function generate_booking_code(): string
{
    $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    do {
        $chars = '';
        for ($i = 0; $i < 8; $i++) {
            $chars .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $code = 'SC-' . $chars;
    } while ((int) db_scalar('SELECT COUNT(*) FROM bookings WHERE code = ?', 's', [$code]) > 0);

    return $code;
}

/**
 * Menghitung matriks ketersediaan slot per jam untuk satu court pada tanggal lokal venue.
 *
 * @return array{ok: bool, is_closed?: bool, slots?: array<int, array<string, mixed>>, error?: string}
 */
function compute_court_availability(int $courtId, int $venueId, string $timezone, string $date): array
{
    sweep_due_bookings();

    $tzName = isset(VENUE_TIMEZONES[$timezone]) ? $timezone : 'Asia/Jakarta';
    $day = venue_local_day($date, $tzName);
    if ($day === null) {
        return ['ok' => false, 'error' => 'Format tanggal tidak valid.'];
    }

    // Validasi rentang tanggal booking (tidak boleh di masa lalu atau melebihi H+BOOKING_MAX_DAYS_AHEAD)
    $tz = new DateTimeZone($tzName);
    $today = (new DateTimeImmutable('now', $tz))->setTime(0, 0, 0);
    $maxDay = $today->modify('+' . BOOKING_MAX_DAYS_AHEAD . ' days');
    if ($day < $today) {
        return ['ok' => false, 'error' => 'Tanggal sudah lewat. Pilih hari ini atau tanggal mendatang.'];
    }
    if ($day > $maxDay) {
        return ['ok' => false, 'error' => 'Jadwal hanya dibuka hingga ' . BOOKING_MAX_DAYS_AHEAD . ' hari ke depan.'];
    }

    // Ambil jam operasional venue untuk hari ISO (1=Senin..7=Minggu) dan konversi jendela buka ke UTC
    $isoDay = (int) $day->format('N');
    $op = db_query_one(
        'SELECT is_closed, open_hour, close_hour FROM operating_hours WHERE venue_id = ? AND day_of_week = ? LIMIT 1',
        'ii',
        [$venueId, $isoDay]
    );

    if ($op === null || !empty($op['is_closed']) || $op['open_hour'] === null || $op['close_hour'] === null) {
        return ['ok' => true, 'is_closed' => true, 'slots' => []];
    }

    $openHour = (int) $op['open_hour'];
    $closeHour = (int) $op['close_hour'];
    if ($closeHour <= $openHour) {
        return ['ok' => true, 'is_closed' => true, 'slots' => []];
    }

    $rangeStartUtc = to_utc_sql($day->setTime($openHour, 0, 0));
    $rangeEndUtc = to_utc_sql($day->setTime(0, 0, 0)->modify('+' . $closeHour . ' hours'));
    $nowUtc = gmdate('Y-m-d H:i:s');

    // Muat seluruh court_blocks dan booking aktif (confirmed / pending belum kedaluwarsa) yang beririsan
    $blocks = db_query_all(
        'SELECT start_at, end_at FROM court_blocks WHERE court_id = ? AND start_at < ? AND end_at > ?',
        'iss',
        [$courtId, $rangeEndUtc, $rangeStartUtc]
    );

    $bookings = db_query_all(
        'SELECT start_at, end_at FROM bookings
         WHERE court_id = ?
           AND (status = "confirmed" OR (status = "pending" AND expires_at > ?))
           AND start_at < ? AND end_at > ?',
        'isss',
        [$courtId, $nowUtc, $rangeEndUtc, $rangeStartUtc]
    );

    // Bangun daftar slot per jam dengan prioritas status: past -> blocked -> booked -> available
    $slots = [];
    for ($hour = $openHour; $hour < $closeHour; $hour++) {
        $slotStart = $day->setTime($hour, 0, 0);
        $slotEnd = $day->setTime(0, 0, 0)->modify('+' . ($hour + 1) . ' hours');
        $sUtc = to_utc_sql($slotStart);
        $eUtc = to_utc_sql($slotEnd);

        $status = 'available';
        if ($sUtc <= $nowUtc) {
            $status = 'past';
        } else {
            foreach ($blocks as $bl) {
                if ($bl['start_at'] < $eUtc && $bl['end_at'] > $sUtc) {
                    $status = 'blocked';
                    break;
                }
            }
            if ($status === 'available') {
                foreach ($bookings as $bk) {
                    if ($bk['start_at'] < $eUtc && $bk['end_at'] > $sUtc) {
                        $status = 'booked';
                        break;
                    }
                }
            }
        }

        $slots[] = [
            'start_hour' => $hour,
            'label'      => sprintf('%02d:00', $hour),
            'status'     => $status,
        ];
    }

    return ['ok' => true, 'is_closed' => false, 'slots' => $slots];
}

/**
 * Membuat booking baru dengan penguncian baris courts (SELECT ... FOR UPDATE) di dalam transaksi InnoDB.
 *
 * @param array<string, mixed> $customer
 * @param array<string, mixed> $input
 * @return array{ok: bool, booking?: array<string, mixed>, error?: string}
 */
function create_booking_locked(array $customer, array $input): array
{
    $courtId = (int) ($input['court_id'] ?? 0);
    $date = trim((string) ($input['date'] ?? ''));
    $startHour = (int) ($input['start_hour'] ?? -1);
    $duration = (int) ($input['duration_hours'] ?? 0);
    $notes = trim((string) ($input['notes'] ?? ''));

    // Validasi awal input sebelum membuka transaksi database
    if ($courtId <= 0 || $startHour < 0 || $startHour > 23) {
        return ['ok' => false, 'error' => 'Pilihan lapangan atau jam mulai tidak valid.'];
    }
    if ($duration < BOOKING_MIN_HOURS || $duration > BOOKING_MAX_HOURS) {
        return ['ok' => false, 'error' => 'Durasi booking harus antara ' . BOOKING_MIN_HOURS . ' sampai ' . BOOKING_MAX_HOURS . ' jam.'];
    }
    if (mb_strlen($notes) > 500) {
        return ['ok' => false, 'error' => 'Catatan maksimal 500 karakter.'];
    }

    return db_transaction(static function () use ($customer, $courtId, $date, $startHour, $duration, $notes): array {
        // 1. Kunci baris court terlebih dahulu untuk serialisasi request paralel
        $court = db_query_one(
            'SELECT id, venue_id, sport_id, name, price_per_hour, is_active, deleted_at
             FROM courts WHERE id = ? FOR UPDATE',
            'i',
            [$courtId]
        );
        if ($court === null || $court['deleted_at'] !== null || empty($court['is_active'])) {
            return ['ok' => false, 'error' => 'Lapangan tidak tersedia untuk dipesan.'];
        }

        $venue = db_query_one(
            'SELECT v.id, v.name, v.slug, v.timezone, v.status, v.is_active, v.deleted_at, u.status AS owner_status, s.is_active AS sport_active
             FROM venues v
             INNER JOIN users u ON u.id = v.owner_id
             INNER JOIN sports s ON s.id = ?
             WHERE v.id = ? LIMIT 1',
            'ii',
            [(int) $court['sport_id'], (int) $court['venue_id']]
        );
        if (
            $venue === null
            || $venue['deleted_at'] !== null
            || $venue['status'] !== 'approved'
            || empty($venue['is_active'])
            || $venue['owner_status'] !== 'active'
            || empty($venue['sport_active'])
        ) {
            return ['ok' => false, 'error' => 'Lapangan pada venue ini sedang tidak bisa dipesan.'];
        }

        $tzName = (string) $venue['timezone'];
        $day = venue_local_day($date, $tzName);
        if ($day === null) {
            return ['ok' => false, 'error' => 'Tanggal booking tidak valid.'];
        }

        $tz = new DateTimeZone(isset(VENUE_TIMEZONES[$tzName]) ? $tzName : 'Asia/Jakarta');
        $today = (new DateTimeImmutable('now', $tz))->setTime(0, 0, 0);
        $maxDay = $today->modify('+' . BOOKING_MAX_DAYS_AHEAD . ' days');
        if ($day < $today) {
            return ['ok' => false, 'error' => 'Tanggal booking sudah lewat.'];
        }
        if ($day > $maxDay) {
            return ['ok' => false, 'error' => 'Tanggal booking melebihi batas ' . BOOKING_MAX_DAYS_AHEAD . ' hari ke depan.'];
        }

        $endHour = $startHour + $duration;
        if ($endHour > 24) {
            return ['ok' => false, 'error' => 'Booking tidak boleh melewati tengah malam.'];
        }

        $op = db_query_one(
            'SELECT is_closed, open_hour, close_hour FROM operating_hours WHERE venue_id = ? AND day_of_week = ? LIMIT 1',
            'ii',
            [(int) $venue['id'], (int) $day->format('N')]
        );
        if (
            $op === null
            || !empty($op['is_closed'])
            || $op['open_hour'] === null
            || $op['close_hour'] === null
            || $startHour < (int) $op['open_hour']
            || $endHour > (int) $op['close_hour']
        ) {
            return ['ok' => false, 'error' => 'Jam booking berada di luar jam operasional venue.'];
        }

        $startLocal = $day->setTime($startHour, 0, 0);
        $endLocal = $day->setTime(0, 0, 0)->modify('+' . $endHour . ' hours');
        $startUtc = to_utc_sql($startLocal);
        $endUtc = to_utc_sql($endLocal);
        $nowUtcObj = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $nowUtc = $nowUtcObj->format('Y-m-d H:i:s');

        if ($startUtc <= $nowUtc) {
            return ['ok' => false, 'error' => 'Jam mulai sudah lewat.'];
        }

        // 2. Cek bentrok blokir jadwal
        $hasBlock = (int) db_scalar(
            'SELECT COUNT(*) FROM court_blocks WHERE court_id = ? AND start_at < ? AND end_at > ?',
            'iss',
            [$courtId, $endUtc, $startUtc]
        );
        if ($hasBlock > 0) {
            return ['ok' => false, 'error' => 'Jam tersebut sedang diblokir oleh pemilik venue.'];
        }

        // 3. Cek bentrok booking aktif dengan FOR UPDATE
        $conflict = db_query_one(
            'SELECT id FROM bookings
             WHERE court_id = ?
               AND (status = "confirmed" OR (status = "pending" AND expires_at > ?))
               AND start_at < ? AND end_at > ?
             LIMIT 1 FOR UPDATE',
            'isss',
            [$courtId, $nowUtc, $endUtc, $startUtc]
        );
        if ($conflict !== null) {
            return ['ok' => false, 'error' => 'Slot jam tersebut sudah dipesan pelanggan lain.'];
        }

        // 4. Kalkulasi tarif server-side menggunakan bcmul
        $pricePerHour = number_format((float) $court['price_per_hour'], 2, '.', '');
        $totalPrice = bcmul($pricePerHour, (string) $duration, 2);

        // Hitung batas konfirmasi pending (expires_at), dibatasi maksimal hingga jam mulai bermain
        $expiresObj = $nowUtcObj->modify('+' . BOOKING_PENDING_TTL_MINUTES . ' minutes');
        $expiresUtc = $expiresObj->format('Y-m-d H:i:s');
        if ($expiresUtc > $startUtc) {
            $expiresUtc = $startUtc;
        }

        // Simpan record booking baru dan catat audit trail status awal (NULL -> pending)
        $code = generate_booking_code();
        $notesVal = $notes !== '' ? $notes : null;

        $bookingId = db_execute(
            'INSERT INTO bookings
             (code, user_id, court_id, start_at, end_at, price_per_hour, total_price, status, expires_at, notes, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, "pending", ?, ?, ?, ?)',
            'siissssssss',
            [$code, (int) $customer['id'], $courtId, $startUtc, $endUtc, $pricePerHour, $totalPrice, $expiresUtc, $notesVal, $nowUtc, $nowUtc]
        );

        record_booking_history($bookingId, null, 'pending', (int) $customer['id'], null);

        return [
            'ok'      => true,
            'booking' => [
                'id'             => $bookingId,
                'code'           => $code,
                'status'         => 'pending',
                'total_price'    => $totalPrice,
                'price_per_hour' => $pricePerHour,
                'local'          => format_booking_local($startUtc, $endUtc, $tzName),
                'venue_name'     => $venue['name'],
                'court_name'     => $court['name'],
            ],
        ];
    });
}

/**
 * Mengecek apakah pengguna (customer atau owner) berhak membatalkan sebuah booking saat ini.
 *
 * @param array<string, mixed> $user
 * @param array<string, mixed> $booking
 */
function can_user_cancel_booking(array $user, array $booking): bool
{
    $nowUtc = gmdate('Y-m-d H:i:s');
    $status = (string) $booking['status'];

    // Aturan pembatalan untuk pelanggan (pending sebelum kedaluwarsa, confirmed maksimal H-24 jam)
    if ((int) $user['id'] === (int) $booking['user_id']) {
        if ($booking['start_at'] <= $nowUtc) {
            return false;
        }
        if ($status === 'pending') {
            return $booking['expires_at'] === null || $booking['expires_at'] > $nowUtc;
        }
        if ($status === 'confirmed') {
            $cutoff = (new DateTimeImmutable((string) $booking['start_at'], new DateTimeZone('UTC')))
                ->modify('-' . BOOKING_CANCEL_CUTOFF_HOURS . ' hours')
                ->format('Y-m-d H:i:s');
            return $nowUtc <= $cutoff;
        }
        return false;
    }

    // Aturan pembatalan untuk pemilik venue (hanya booking confirmed sebelum jadwal dimulai)
    if ($user['role'] === 'owner' && (int) ($booking['owner_id'] ?? 0) === (int) $user['id']) {
        return $status === 'confirmed' && $booking['start_at'] > $nowUtc;
    }

    return false;
}

/**
 * Konfirmasi booking pending oleh pemilik venue (urutan kunci courts -> bookings).
 *
 * @return array{ok: bool, error?: string}
 */
function confirm_booking_by_owner(int $ownerId, int $bookingId): array
{
    return db_transaction(static function () use ($ownerId, $bookingId): array {
        $meta = db_query_one('SELECT court_id FROM bookings WHERE id = ? LIMIT 1', 'i', [$bookingId]);
        if ($meta === null) {
            return ['ok' => false, 'error' => 'Booking tidak ditemukan.'];
        }

        // Kunci court terlebih dahulu agar selaras dengan create_booking_locked & blokir jadwal
        $court = db_query_one('SELECT id, venue_id, deleted_at FROM courts WHERE id = ? FOR UPDATE', 'i', [(int) $meta['court_id']]);
        $locked = db_query_one('SELECT * FROM bookings WHERE id = ? FOR UPDATE', 'i', [$bookingId]);
        if ($court === null || $locked === null) {
            return ['ok' => false, 'error' => 'Booking tidak ditemukan.'];
        }

        $venue = db_query_one('SELECT id, owner_id, status, deleted_at FROM venues WHERE id = ? LIMIT 1', 'i', [(int) $court['venue_id']]);
        if ($venue === null || (int) $venue['owner_id'] !== $ownerId) {
            return ['ok' => false, 'error' => 'Booking tidak ditemukan.'];
        }
        if ($court['deleted_at'] !== null || $venue['deleted_at'] !== null || $venue['status'] !== 'approved') {
            return ['ok' => false, 'error' => 'Venue sedang tidak aktif atau ditangguhkan admin.'];
        }
        if ($locked['status'] !== 'pending') {
            return ['ok' => false, 'error' => 'Hanya booking berstatus menunggu yang dapat dikonfirmasi.'];
        }

        $nowUtc = gmdate('Y-m-d H:i:s');
        if ($locked['expires_at'] !== null && $locked['expires_at'] <= $nowUtc) {
            return ['ok' => false, 'error' => 'Booking ini sudah melewati batas waktu konfirmasi.'];
        }

        db_execute(
            'UPDATE bookings SET status = "confirmed", expires_at = NULL, updated_at = ? WHERE id = ?',
            'si',
            [$nowUtc, $bookingId]
        );
        record_booking_history($bookingId, 'pending', 'confirmed', $ownerId, null);

        return ['ok' => true];
    });
}

/**
 * Penolakan booking pending oleh pemilik venue.
 *
 * @return array{ok: bool, error?: string}
 */
function reject_booking_by_owner(int $ownerId, int $bookingId, ?string $reason): array
{
    return db_transaction(static function () use ($ownerId, $bookingId, $reason): array {
        $locked = db_query_one(
            'SELECT b.*, v.owner_id
             FROM bookings b
             INNER JOIN courts c ON c.id = b.court_id
             INNER JOIN venues v ON v.id = c.venue_id
             WHERE b.id = ? FOR UPDATE',
            'i',
            [$bookingId]
        );
        if ($locked === null || (int) $locked['owner_id'] !== $ownerId) {
            return ['ok' => false, 'error' => 'Booking tidak ditemukan.'];
        }
        $nowUtc = gmdate('Y-m-d H:i:s');
        if ($locked['status'] !== 'pending' || ($locked['expires_at'] !== null && $locked['expires_at'] <= $nowUtc)) {
            return ['ok' => false, 'error' => 'Booking ini sudah tidak dapat ditolak.'];
        }

        db_execute(
            'UPDATE bookings SET status = "rejected", expires_at = NULL, updated_at = ? WHERE id = ?',
            'si',
            [$nowUtc, $bookingId]
        );
        record_booking_history($bookingId, 'pending', 'rejected', $ownerId, $reason);

        return ['ok' => true];
    });
}

/**
 * Pembatalan booking confirmed oleh pemilik venue (alasan wajib).
 *
 * @return array{ok: bool, error?: string}
 */
function cancel_booking_by_owner(int $ownerId, int $bookingId, string $reason): array
{
    $clean = trim($reason);
    if ($clean === '') {
        return ['ok' => false, 'error' => 'Alasan pembatalan wajib diisi oleh pemilik venue.'];
    }

    return db_transaction(static function () use ($ownerId, $bookingId, $clean): array {
        $locked = db_query_one(
            'SELECT b.*, v.owner_id
             FROM bookings b
             INNER JOIN courts c ON c.id = b.court_id
             INNER JOIN venues v ON v.id = c.venue_id
             WHERE b.id = ? FOR UPDATE',
            'i',
            [$bookingId]
        );
        if ($locked === null || (int) $locked['owner_id'] !== $ownerId) {
            return ['ok' => false, 'error' => 'Booking tidak ditemukan.'];
        }
        $nowUtc = gmdate('Y-m-d H:i:s');
        if ($locked['status'] !== 'confirmed' || $locked['start_at'] <= $nowUtc) {
            return ['ok' => false, 'error' => 'Booking confirmed hanya dapat dibatalkan sebelum jam mulai.'];
        }

        db_execute(
            'UPDATE bookings SET status = "cancelled", expires_at = NULL, updated_at = ? WHERE id = ?',
            'si',
            [$nowUtc, $bookingId]
        );
        record_booking_history($bookingId, 'confirmed', 'cancelled', $ownerId, $clean);

        return ['ok' => true];
    });
}

/**
 * Pembatalan booking oleh pelanggan (pending kapan saja; confirmed maksimal H-24 jam).
 *
 * @return array{ok: bool, error?: string}
 */
function cancel_booking_by_customer(int $customerId, int $bookingId, ?string $reason): array
{
    return db_transaction(static function () use ($customerId, $bookingId, $reason): array {
        $locked = db_query_one(
            'SELECT b.*, v.timezone
             FROM bookings b
             INNER JOIN courts c ON c.id = b.court_id
             INNER JOIN venues v ON v.id = c.venue_id
             WHERE b.id = ? FOR UPDATE',
            'i',
            [$bookingId]
        );
        if ($locked === null || (int) $locked['user_id'] !== $customerId) {
            return ['ok' => false, 'error' => 'Booking tidak ditemukan.'];
        }

        $nowUtc = gmdate('Y-m-d H:i:s');
        $from = (string) $locked['status'];
        if (!in_array($from, ['pending', 'confirmed'], true) || $locked['start_at'] <= $nowUtc) {
            return ['ok' => false, 'error' => 'Booking ini sudah tidak bisa dibatalkan.'];
        }
        if ($from === 'pending' && $locked['expires_at'] !== null && $locked['expires_at'] <= $nowUtc) {
            return ['ok' => false, 'error' => 'Booking ini sudah kedaluwarsa.'];
        }
        if ($from === 'confirmed') {
            $cutoffObj = (new DateTimeImmutable((string) $locked['start_at'], new DateTimeZone('UTC')))
                ->modify('-' . BOOKING_CANCEL_CUTOFF_HOURS . ' hours');
            if ($nowUtc > $cutoffObj->format('Y-m-d H:i:s')) {
                $tz = new DateTimeZone(isset(VENUE_TIMEZONES[$locked['timezone']]) ? (string) $locked['timezone'] : 'Asia/Jakarta');
                return [
                    'ok'    => false,
                    'error' => 'Batas waktu pembatalan telah lewat (maksimal ' . $cutoffObj->setTimezone($tz)->format('d M Y H:i') . ').',
                ];
            }
        }

        db_execute(
            'UPDATE bookings SET status = "cancelled", expires_at = NULL, updated_at = ? WHERE id = ?',
            'si',
            [$nowUtc, $bookingId]
        );
        record_booking_history($bookingId, $from, 'cancelled', $customerId, $reason);

        return ['ok' => true];
    });
}

/**
 * Membuat blokir jadwal lapangan (CourtBlock) setelah mengunci baris court dan memastikan bebas booking aktif.
 *
 * @return array{ok: bool, error?: string}
 */
function create_court_block_locked(int $ownerId, int $courtId, string $date, int $startHour, int $endHour, string $reason): array
{
    $cleanReason = trim($reason);
    if ($cleanReason === '' || mb_strlen($cleanReason) > 255) {
        return ['ok' => false, 'error' => 'Alasan blokir jadwal wajib diisi (maksimal 255 karakter).'];
    }
    if ($startHour < 0 || $startHour > 23 || $endHour < 1 || $endHour > 24 || $endHour <= $startHour) {
        return ['ok' => false, 'error' => 'Jam selesai harus lebih besar dari jam mulai (00–24).'];
    }

    return db_transaction(static function () use ($ownerId, $courtId, $date, $startHour, $endHour, $cleanReason): array {
        // Kunci baris court (FOR UPDATE) agar tidak berbenturan dengan pengajuan booking paralel
        $court = db_query_one(
            'SELECT c.id, c.venue_id, c.deleted_at, v.owner_id, v.timezone, v.status AS venue_status
             FROM courts c
             INNER JOIN venues v ON v.id = c.venue_id
             WHERE c.id = ? FOR UPDATE',
            'i',
            [$courtId]
        );
        if ($court === null || $court['deleted_at'] !== null || (int) $court['owner_id'] !== $ownerId) {
            return ['ok' => false, 'error' => 'Lapangan tidak ditemukan.'];
        }
        if ($court['venue_status'] === 'suspended') {
            return ['ok' => false, 'error' => 'Venue sedang ditangguhkan admin dan tidak dapat diubah.'];
        }

        $day = venue_local_day($date, (string) $court['timezone']);
        if ($day === null) {
            return ['ok' => false, 'error' => 'Tanggal blokir tidak valid.'];
        }

        $startUtc = to_utc_sql($day->setTime($startHour, 0, 0));
        $endUtc = to_utc_sql($day->setTime(0, 0, 0)->modify('+' . $endHour . ' hours'));
        $nowUtc = gmdate('Y-m-d H:i:s');

        // Pastikan rentang blokir tidak menabrak booking aktif (confirmed atau pending belum kedaluwarsa)
        $conflict = db_query_one(
            'SELECT id FROM bookings
             WHERE court_id = ?
               AND (status = "confirmed" OR (status = "pending" AND expires_at > ?))
               AND start_at < ? AND end_at > ?
             LIMIT 1 FOR UPDATE',
            'isss',
            [$courtId, $nowUtc, $endUtc, $startUtc]
        );
        if ($conflict !== null) {
            return ['ok' => false, 'error' => 'Terdapat booking aktif pada jam tersebut. Batalkan atau tolak booking terlebih dahulu.'];
        }

        db_execute(
            'INSERT INTO court_blocks (court_id, start_at, end_at, reason, created_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'isssiss',
            [$courtId, $startUtc, $endUtc, $cleanReason, $ownerId, $nowUtc, $nowUtc]
        );

        return ['ok' => true];
    });
}
