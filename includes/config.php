<?php
declare(strict_types=1);

/**
 * SportsCourt — Konfigurasi Aplikasi & Aturan Bisnis
 * Backend: Pure PHP (No Frameworks) + MySQLi
 * Seluruh penyimpanan DATETIME di database menggunakan standar UTC.
 */
date_default_timezone_set('UTC');

// Muat override lokal opsional (misal includes/config.local.php) jika tersedia.
$localConfigFile = __DIR__ . '/config.local.php';
$localOverrides = is_file($localConfigFile) ? (array) require $localConfigFile : [];

$cfg = static function (string $key, mixed $default) use ($localOverrides): mixed {
    if (array_key_exists($key, $localOverrides)) {
        return $localOverrides[$key];
    }
    $env = getenv($key);
    return ($env !== false && $env !== '') ? $env : $default;
};

// Koneksi MySQL / MariaDB (default mengikuti instalasi standar XAMPP lokal)
define('DB_HOST', (string) $cfg('DB_HOST', '127.0.0.1'));
define('DB_PORT', (int) $cfg('DB_PORT', 3306));
define('DB_NAME', (string) $cfg('DB_NAME', 'sportscourt'));
define('DB_USER', (string) $cfg('DB_USER', 'root'));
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
