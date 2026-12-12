<?php
declare(strict_types=1);

// Cegah akses langsung via HTTP ke file utilitas internal
if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — Fungsi Utilitas Umum, Sanitasi Output, Zona Waktu & Media Upload
 */
require_once __DIR__ . '/db.php';

/**
 * Mengirim HTTP security headers standar (CSP ketat tanpa unsafe-inline, anti-clickjacking, nosniff).
 */
function send_security_headers(): void
{
    static $sent = false;
    if ($sent || PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    $sent = true;

    // Terapkan kebijakan CSP ketat, proteksi clickjacking, MIME sniffing, dan pembatasan sensor perangkat
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    // Aktifkan HSTS hanya saat request datang melalui HTTPS
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

// Kirim security headers segera saat file helper dimuat pada request HTTP
send_security_headers();

/**
 * Escape string untuk mencegah Cross-Site Scripting (XSS) saat menampilkan data ke HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Menghasilkan URL relatif yang bekerja baik di XAMPP (/sportscourt/...) maupun php -S (/).
 */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        // Normalisasi hasil dirname() ke forward slash agar tidak menghasilkan '\' di Windows (php -S)
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        $base = ($dir === '' || $dir === '.') ? '' : $dir;
    }
    if ($path === '') {
        return $base !== '' ? $base . '/' : '/';
    }
    return $base . '/' . ltrim($path, '/');
}

/**
 * Redirect aman ke halaman internal aplikasi (menolak skema eksternal, //evil.com, dan CRLF).
 */
function redirect(string $path): never
{
    // Tolak karakter kontrol CRLF/NUL dan URL eksternal (mencegah open redirect & header injection)
    $hasControlChars = preg_match('/[\r\n\0]/', $path) === 1;
    $clean = trim($path);
    $isUnsafe = $hasControlChars
        || $clean === ''
        || preg_match('#^(?:[a-z][a-z0-9+.-]*:|//|\\\\)#i', $clean) === 1;
    $target = $isUnsafe
        ? base_url('index.php')
        : (str_starts_with($clean, '/') ? $clean : base_url($clean));
    header('Location: ' . $target);
    exit;
}

/**
 * Merender halaman error HTTP (403 / 404) secara seragam menggunakan template views/errors/error.php.
 */
function render_error_page(
    int $status,
    string $title,
    string $message,
    string $backUrl,
    string $backLabel,
    bool $centered = false,
    string $badge = ''
): never {
    http_response_code($status);
    $pageTitle = $title;
    $compactMain = $centered;
    $errorStatus = $status;
    $errorBadge = $badge;
    $errorHeading = $title;
    $errorMessage = $message;
    $errorBackUrl = $backUrl;
    $errorBackLabel = $backLabel;
    $errorCentered = $centered;

    require __DIR__ . '/header.php';
    require dirname(__DIR__) . '/views/errors/error.php';
    require __DIR__ . '/footer.php';
    exit;
}

/**
 * Menyimpan pesan notifikasi satu-kali-tampil (flash message) di session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Mengambil sekaligus menghapus flash message dari session.
 *
 * @return array{type: string, message: string}|null
 */
function pull_flash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Format angka mata uang Rupiah (IDR).
 */
function format_idr(int|float|string|null $amount): string
{
    $num = (float) ($amount ?? 0);
    return 'Rp ' . number_format($num, 0, ',', '.');
}

/**
 * Label status booking dalam Bahasa Indonesia.
 */
function booking_status_label(string $status): string
{
    return match ($status) {
        'pending'   => 'Menunggu konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'rejected'  => 'Ditolak',
        'cancelled' => 'Dibatalkan',
        'completed' => 'Selesai',
        'expired'   => 'Kedaluwarsa',
        default     => ucfirst($status),
    };
}

/**
 * HTML badge status booking dengan warna Court Club.
 */
function booking_badge_html(string $status): string
{
    $tone = match ($status) {
        'confirmed', 'completed' => 'sc-badge-open',
        'pending'                => 'sc-badge-wait',
        'rejected', 'cancelled'  => 'sc-badge-taken',
        default                  => 'sc-badge-quiet',
    };
    return '<span class="sc-badge ' . $tone . '">' . e(booking_status_label($status)) . '</span>';
}

/**
 * Label status verifikasi venue dalam Bahasa Indonesia.
 */
function venue_status_label(string $status): string
{
    return match ($status) {
        'pending_verification' => 'Menunggu verifikasi',
        'approved'             => 'Disetujui',
        'rejected'             => 'Ditolak',
        'suspended'            => 'Ditangguhkan',
        default                => ucfirst($status),
    };
}

/**
 * HTML badge status venue.
 */
function venue_badge_html(string $status): string
{
    $tone = match ($status) {
        'approved'             => 'sc-badge-open',
        'pending_verification' => 'sc-badge-wait',
        'rejected', 'suspended'=> 'sc-badge-taken',
        default                => 'sc-badge-quiet',
    };
    return '<span class="sc-badge ' . $tone . '">' . e(venue_status_label($status)) . '</span>';
}

/**
 * Label peran pengguna.
 */
function role_label(string $role): string
{
    return match ($role) {
        'customer' => 'Pelanggan',
        'owner'    => 'Pemilik Venue',
        'admin'    => 'Admin',
        default    => ucfirst($role),
    };
}

/**
 * Escape karakter wildcard LIKE (% _ \) pada MariaDB/MySQL.
 */
function escape_like(string $term): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
}

/**
 * Resolusi URL gambar sampul venue (prioritas: unggahan owner -> katalog bawaan -> ilustrasi futsal).
 *
 * @param array<string, mixed> $venue
 * @param array<int, string>   $sportSlugs
 * @return array{url: ?string, is_illustration: bool}
 */
function resolve_venue_cover(array $venue, array $sportSlugs = []): array
{
    if (!empty($venue['cover_path'])) {
        return ['url' => base_url('assets/uploads/' . ltrim((string) $venue['cover_path'], '/')), 'is_illustration' => false];
    }

    $catalog = [
        'champion-futsal-cilandak',
        'grand-futsal-lebak-bulus',
        'gor-bulutangkis-senayan',
        'metropolitan-sport-hall',
        'the-cage-arena-kebayoran',
        'tunas-badminton-hall-fatmawati',
    ];
    $slug = (string) ($venue['slug'] ?? '');
    if (in_array($slug, $catalog, true)) {
        return ['url' => base_url('assets/img/venues/' . $slug . '.webp'), 'is_illustration' => false];
    }

    if (in_array('futsal', $sportSlugs, true)) {
        return ['url' => base_url('assets/img/court-illustration.webp'), 'is_illustration' => true];
    }

    return ['url' => null, 'is_illustration' => false];
}

/**
 * Merender komponen visual sampul venue.
 *
 * @param array<string, mixed> $venue
 * @param array<int, string>   $sportSlugs
 */
function render_venue_cover_html(array $venue, array $sportSlugs = [], string $extraClass = 'aspect-[16/9]', bool $eager = false): string
{
    $resolved = resolve_venue_cover($venue, $sportSlugs);
    $loading = $eager ? 'eager' : 'lazy';
    $html = '<div class="relative grid w-full place-items-center overflow-hidden bg-panel ' . e($extraClass) . '">';
    if ($resolved['url'] !== null) {
        $html .= '<img src="' . e($resolved['url']) . '" alt="" class="absolute inset-0 size-full object-cover" loading="' . $loading . '">';
        if ($resolved['is_illustration']) {
            $html .= '<span class="absolute right-3 bottom-3 rounded-full bg-surface px-2.5 py-1 text-[11px] font-medium text-ink">Ilustrasi</span>';
        }
    } else {
        $html .= '<div class="flex items-center gap-2 text-sm text-ink-soft">Foto belum tersedia</div>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Konversi tanggal lokal YYYY-MM-DD pada zona waktu venue ke awal hari (00:00:00).
 */
function venue_local_day(string $date, string $timezone): ?DateTimeImmutable
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return null;
    }
    $tz = new DateTimeZone(isset(VENUE_TIMEZONES[$timezone]) ? $timezone : 'Asia/Jakarta');
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $tz);
    if (!$dt || $dt->format('Y-m-d') !== $date) {
        return null;
    }
    return $dt;
}

/**
 * Mengambil tanggal hari ini dalam zona waktu lokal venue (YYYY-MM-DD).
 */
function venue_today_date(string $timezone = 'Asia/Jakarta'): string
{
    $tz = new DateTimeZone(isset(VENUE_TIMEZONES[$timezone]) ? $timezone : 'Asia/Jakarta');
    return (new DateTimeImmutable('now', $tz))->format('Y-m-d');
}

/**
 * Mengonversi DateTimeImmutable ke string DATETIME UTC untuk query MySQL.
 */
function to_utc_sql(DateTimeImmutable $dt): string
{
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

/**
 * Mengonversi start_at dan end_at UTC dari database ke tampilan waktu lokal venue.
 *
 * @return array{date: string, start: string, end: string, timezone: string}
 */
function format_booking_local(string $utcStart, string $utcEnd, string $timezone): array
{
    $tzName = isset(VENUE_TIMEZONES[$timezone]) ? $timezone : 'Asia/Jakarta';
    $utc = new DateTimeZone('UTC');
    $localTz = new DateTimeZone($tzName);

    $start = (new DateTimeImmutable($utcStart, $utc))->setTimezone($localTz);
    $end = (new DateTimeImmutable($utcEnd, $utc))->setTimezone($localTz);

    return [
        'date'     => $start->format('Y-m-d'),
        'start'    => $start->format('H:i'),
        'end'      => $end->format('H:i'),
        'timezone' => $tzName,
    ];
}

/**
 * Mengecek apakah venue sedang buka sekarang berdasarkan jam operasional & zona waktu venue.
 *
 * @param array<int, array<string, mixed>> $hours
 * @return array{today_day: int, is_open: bool, label: string}
 */
function venue_clock_status(array $hours, string $timezone): array
{
    $tz = new DateTimeZone(isset(VENUE_TIMEZONES[$timezone]) ? $timezone : 'Asia/Jakarta');
    $now = new DateTimeImmutable('now', $tz);
    $todayIso = (int) $now->format('N');
    $currentHour = (int) $now->format('G');

    foreach ($hours as $h) {
        if ((int) $h['day_of_week'] === $todayIso) {
            if (!empty($h['is_closed']) || $h['open_hour'] === null || $h['close_hour'] === null) {
                return ['today_day' => $todayIso, 'is_open' => false, 'label' => 'Tutup hari ini'];
            }
            $isOpen = $currentHour >= (int) $h['open_hour'] && $currentHour < (int) $h['close_hour'];
            return [
                'today_day' => $todayIso,
                'is_open'   => $isOpen,
                'label'     => $isOpen ? 'Buka sekarang' : 'Sedang tutup',
            ];
        }
    }

    return ['today_day' => $todayIso, 'is_open' => false, 'label' => 'Sedang tutup'];
}

/**
 * Membuat slug unik untuk venue baru (termasuk memperhitungkan baris soft-deleted).
 */
function unique_venue_slug(string $name): string
{
    $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
    if ($slug === '') {
        $slug = 'venue';
    }
    $base = substr($slug, 0, 150);
    $candidate = $base;
    $suffix = 2;

    while (db_scalar('SELECT COUNT(*) FROM venues WHERE slug = ?', 's', [$candidate]) > 0) {
        $candidate = $base . '-' . $suffix;
        $suffix++;
    }
    return $candidate;
}

/**
 * Menyimpan ulang gambar via GD agar metadata EXIF/GPS terhapus dan file polyglot ternetralisir.
 */
function reencode_uploaded_image(string $srcPath, string $destPath, string $mime): bool
{
    if (!extension_loaded('gd')) {
        return false;
    }

    $img = match ($mime) {
        'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($srcPath) : false,
        'image/png'  => function_exists('imagecreatefrompng') ? @imagecreatefrompng($srcPath) : false,
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($srcPath) : false,
        default      => false,
    };

    if ($img === false) {
        return false;
    }

    if ($mime === 'image/png' || $mime === 'image/webp') {
        imagealphablending($img, false);
        imagesavealpha($img, true);
    }

    $saved = match ($mime) {
        'image/jpeg' => function_exists('imagejpeg') ? @imagejpeg($img, $destPath, 88) : false,
        'image/png'  => function_exists('imagepng') ? @imagepng($img, $destPath, 6) : false,
        'image/webp' => function_exists('imagewebp') ? @imagewebp($img, $destPath, 88) : false,
        default      => false,
    };

    imagedestroy($img);
    return $saved;
}

/**
 * Memvalidasi dan menyimpan file foto unggahan (JPG/PNG/WebP <= 2 MB, bukan SVG).
 *
 * @param array<string, mixed> $file
 * @return array{ok: bool, path?: string, error?: string}
 */
function save_uploaded_image(array $file, string $subdir): array
{
    // 1. Validasi status unggahan PHP dan batas ukuran file (maksimal 2 MB)
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File foto gagal diunggah atau ukuran melebihi batas.'];
    }
    if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    // 2. Pastikan subdirektori tujuan hanya karakter aman (anti path traversal) dan file benar hasil HTTP upload
    $relDir = trim($subdir, '/');
    if ($relDir === '' || !preg_match('/^[a-z0-9_-]+$/i', $relDir)) {
        return ['ok' => false, 'error' => 'Direktori unggahan tidak valid.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'File unggahan tidak valid.'];
    }

    // 3. Periksa MIME asli dari isi biner (bukan ekstensi nama file) dan dimensi piksel maksimum
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmpPath);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Format foto harus JPG, PNG, atau WebP (SVG ditolak).'];
    }

    $dims = @getimagesize($tmpPath);
    if ($dims === false || $dims[0] < 1 || $dims[1] < 1 || $dims[0] > UPLOAD_MAX_DIMENSION || $dims[1] > UPLOAD_MAX_DIMENSION) {
        return ['ok' => false, 'error' => 'Dimensi gambar tidak valid (maksimal 4000x4000 piksel).'];
    }

    // 4. Generate nama file acak kriptografis dan lakukan re-encode GD untuk menghapus EXIF/payload berbahaya
    $ext = $allowedMimes[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $targetDir = dirname(__DIR__) . '/assets/uploads/' . $relDir;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $dest = $targetDir . '/' . $filename;
    if (extension_loaded('gd')) {
        if (!reencode_uploaded_image($tmpPath, $dest, $mime)) {
            return ['ok' => false, 'error' => 'File gambar rusak atau gagal diproses server.'];
        }
    } elseif (!move_uploaded_file($tmpPath, $dest)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file foto ke server.'];
    }

    return ['ok' => true, 'path' => $relDir . '/' . $filename];
}

/**
 * Menghapus file foto lama dari disk secara aman.
 */
function delete_uploaded_image(?string $relPath): void
{
    if ($relPath === null || $relPath === '' || str_contains($relPath, '..')) {
        return;
    }
    $full = dirname(__DIR__) . '/assets/uploads/' . ltrim($relPath, '/');
    if (is_file($full)) {
        @unlink($full);
    }
}

/**
 * Ikon SVG inline ringan (menggantikan paket ikon eksternal).
 */
function icon_svg(string $name, int $size = 18, string $class = ''): string
{
    $cls = $class !== '' ? ' class="' . e($class) . '"' : '';
    $attrs = 'width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"' . $cls;

    $paths = match ($name) {
        'arrow-right'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'arrow-left'     => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'arrow-up-right' => '<path d="M7 7h10v10"/><path d="M7 17 17 7"/>',
        'search'         => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'chevron-down'   => '<path d="m6 9 6 6 6-6"/>',
        'map-pin'        => '<path d="M20 10c0 5-8 12-8 12s-8-7-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'badge-check'    => '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m9 12 2 2 4-4"/>',
        'phone'          => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'clock'          => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'calendar'       => '<rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>',
        'check-circle'   => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
        'check'          => '<path d="M20 6 9 17l-5-5"/>',
        'plus'           => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'settings'       => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        default          => '<circle cx="12" cy="12" r="9"/>',
    };

    return '<svg ' . $attrs . '>' . $paths . '</svg>';
}
