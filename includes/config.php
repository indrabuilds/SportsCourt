<?php
declare(strict_types=1);

// Cegah akses langsung via HTTP ke file konfigurasi internal
if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — Konfigurasi Aplikasi & Aturan Bisnis
 * Backend: Pure PHP (No Frameworks) + MySQLi
 * Seluruh penyimpanan DATETIME di database menggunakan standar UTC.
 */
date_default_timezone_set('UTC');

// Muat override lokal opsional (misal includes/config.local.php) jika tersedia.
$localConfigFile = __DIR__ . '/config.local.php';
$localOverrides = is_file($localConfigFile) ? (array) require $localConfigFile : [];

// Helper pembaca konfigurasi dengan prioritas: config.local.php -> environment variable -> nilai default
$cfg = static function (string $key, mixed $default) use ($localOverrides): mixed {
    if (array_key_exists($key, $localOverrides)) {
        return $localOverrides[$key];
    }
    $env = getenv($key);
    return ($env !== false && $env !== '') ? $env : $default;
};

// Mode aplikasi & fitur keamanan (override via env atau includes/config.local.php)
define('APP_DEBUG', filter_var($cfg('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN));
define('APP_DEMO_ALIASES', filter_var($cfg('APP_DEMO_ALIASES', true), FILTER_VALIDATE_BOOLEAN));
define('SESSION_IDLE_TIMEOUT_SECONDS', max(300, (int) $cfg('SESSION_IDLE_TIMEOUT_SECONDS', 1800)));
define('LOGIN_MAX_ATTEMPTS', max(3, (int) $cfg('LOGIN_MAX_ATTEMPTS', 8)));
define('LOGIN_WINDOW_SECONDS', max(30, (int) $cfg('LOGIN_WINDOW_SECONDS', 60)));

// Sembunyikan stack trace & error mentah pada mode web non-debug
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', APP_DEBUG ? '1' : '0');
    ini_set('display_startup_errors', APP_DEBUG ? '1' : '0');
    ini_set('log_errors', '1');

    // Tangani exception tak tertangkap agar informasi internal server tidak bocor ke browser
    if (!APP_DEBUG) {
        set_exception_handler(static function (Throwable $e): void {
            error_log('[SportsCourt] Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=UTF-8');
                header('X-Content-Type-Options: nosniff');
                header('X-Frame-Options: DENY');
            }
            echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">'
                . '<title>Kesalahan Server — SportsCourt</title></head>'
                . '<body><main><h1>Terjadi kesalahan pada server</h1>'
                . '<p>Permintaan Anda belum dapat diproses saat ini. Silakan coba beberapa saat lagi.</p>'
                . '</main></body></html>';
            exit(1);
        });
    }
}

// Koneksi MySQL / MariaDB (default mengikuti instalasi standar XAMPP lokal)
define('DB_HOST', (string) $cfg('DB_HOST', '127.0.0.1'));
define('DB_PORT', (int) $cfg('DB_PORT', 3306));
define('DB_NAME', (string) $cfg('DB_NAME', 'sportscourt'));
define('DB_USER', (string) $cfg('DB_USER', 'root'));
// DB_PASS dibaca terpisah dari $cfg agar password kosong (standar XAMPP) tetap diterima sebagai nilai valid.
define('DB_PASS', (string) ($localOverrides['DB_PASS'] ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '')));
define('DB_SOCKET', (string) $cfg('DB_SOCKET', ''));

// Aturan bisnis pemesanan & unggahan media
define('APP_NAME', 'SportsCourt');
define('BOOKING_MIN_HOURS', 1);
define('BOOKING_MAX_HOURS', 4);
define('BOOKING_MAX_DAYS_AHEAD', 30);
define('BOOKING_PENDING_TTL_MINUTES', 120);
define('BOOKING_CANCEL_CUTOFF_HOURS', 24);
define('VENUE_MAX_IMAGES', 5);
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 MB
define('UPLOAD_MAX_DIMENSION', 4000);

// Daftar zona waktu resmi Indonesia yang didukung venue
const VENUE_TIMEZONES = [
    'Asia/Jakarta'  => 'WIB · Jakarta, Bandung, Medan',
    'Asia/Makassar' => 'WITA · Makassar, Bali, Balikpapan',
    'Asia/Jayapura' => 'WIT · Jayapura, Ambon',
];

// Daftar fasilitas venue yang diizinkan (allowlist server-side)
const VENUE_FACILITIES = [
    'parking'  => 'Parkir',
    'toilet'   => 'Toilet',
    'shower'   => 'Ruang bilas',
    'canteen'  => 'Kantin',
    'musholla' => 'Musholla',
    'wifi'     => 'Wi-Fi',
    'locker'   => 'Loker',
];

// Nama hari ISO-8601 (1 = Senin .. 7 = Minggu)
const DAY_NAMES_ID = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu',
];
