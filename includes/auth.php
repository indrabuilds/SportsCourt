<?php
declare(strict_types=1);

// Cegah akses langsung via HTTP ke modul autentikasi
if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — Autentikasi, Manajemen Session, Proteksi CSRF & Otorisasi Peran
 */
require_once __DIR__ . '/helpers.php';

/**
 * Inisialisasi PHP session dengan atribut cookie aman (HttpOnly + SameSite=Lax) serta idle timeout.
 */
function init_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

        session_name('sportscourt_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    // Terapkan idle timeout: cabut sesi login bila pengguna tidak aktif melebihi batas konfigurasi
    if (PHP_SAPI !== 'cli') {
        $now = time();
        $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
        if (!empty($_SESSION['user_id']) && $lastActivity > 0 && ($now - $lastActivity) > SESSION_IDLE_TIMEOUT_SECONDS) {
            $_SESSION = [];
            if (!headers_sent()) {
                session_regenerate_id(true);
            }
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            set_flash('error', 'Sesi Anda telah berakhir karena tidak aktif. Silakan masuk kembali.');
        }
        $_SESSION['last_activity'] = $now;
    }
}

// Inisialisasi sesi secara otomatis setiap kali modul autentikasi dimuat
init_session();

/**
 * Menghasilkan token CSRF per sesi pengguna.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Input hidden CSRF untuk setiap form HTML POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memverifikasi token CSRF pada setiap request POST untuk mencegah serangan Cross-Site Request Forgery.
 */
function verify_csrf(): void
{
    $sent = (string) ($_POST['csrf_token'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        set_flash('error', 'Sesi formulir telah kedaluwarsa. Silakan ulangi kembali.');
        $back = $_SERVER['HTTP_REFERER'] ?? base_url('index.php');
        redirect(parse_url($back, PHP_URL_PATH) ? basename((string) parse_url($back, PHP_URL_PATH)) : 'index.php');
    }
}

/**
 * Mengambil data pengguna yang sedang login langsung dari database (source of truth).
 * Jika akun ditangguhkan admin (suspended), sesi otomatis dicabut.
 *
 * @return array<string, mixed>|null
 */
function current_user(bool $refresh = false): ?array
{
    static $cached = false;
    static $user = null;

    if ($cached && !$refresh) {
        return $user;
    }
    $cached = true;

    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        $user = null;
        return null;
    }

    $row = db_query_one(
        'SELECT id, name, email, phone, password, role, status, created_at FROM users WHERE id = ? LIMIT 1',
        'i',
        [$userId]
    );

    if ($row === null || $row['status'] !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['pw_hash_fp']);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $user = null;
        if ($row !== null && $row['status'] === 'suspended') {
            set_flash('error', 'Akun Anda sedang ditangguhkan oleh admin.');
        }
        return null;
    }

    // Validasi fingerprint hash password agar sesi lama otomatis gugur saat password diubah
    $currentFp = hash('sha256', (string) $row['password']);
    $sessionFp = (string) ($_SESSION['pw_hash_fp'] ?? '');
    if ($sessionFp !== '' && !hash_equals($sessionFp, $currentFp)) {
        unset($_SESSION['user_id'], $_SESSION['pw_hash_fp']);
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        set_flash('error', 'Sesi berakhir karena password akun telah diperbarui. Silakan masuk kembali.');
        $user = null;
        return null;
    }
    if ($sessionFp === '') {
        $_SESSION['pw_hash_fp'] = $currentFp;
    }

    unset($row['password']);
    $user = $row;
    return $user;
}

/**
 * Rute beranda default sesuai peran pengguna.
 */
function home_route_for_role(string $role): string
{
    return match ($role) {
        'owner' => 'owner.php',
        'admin' => 'admin.php',
        default => 'dashboard.php',
    };
}

/**
 * Mewajibkan pengguna sudah login sebelum mengakses halaman.
 *
 * @return array<string, mixed>
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        $reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $returnTo = basename(parse_url($reqUri, PHP_URL_PATH) ?: 'index.php');
        $qs = parse_url($reqUri, PHP_URL_QUERY);
        if ($qs) {
            $returnTo .= '?' . $qs;
        }
        redirect('login.php?redirect=' . urlencode($returnTo));
    }
    return $user;
}

/**
 * Mencegah pengguna yang sudah login membuka halaman khusus tamu (Login / Register).
 */
function require_guest(): void
{
    $user = current_user();
    if ($user !== null) {
        redirect(home_route_for_role((string) $user['role']));
    }
}

/**
 * Mewajibkan pengguna memiliki salah satu role yang diizinkan (RBAC).
 *
 * @return array<string, mixed>
 */
function require_role(string ...$allowedRoles): array
{
    $user = require_login();
    if (!in_array((string) $user['role'], $allowedRoles, true)) {
        render_error_page(
            403,
            'Akses ditolak',
            'Akun Anda (' . role_label((string) $user['role']) . ') tidak memiliki izin untuk membuka halaman ini.',
            home_route_for_role((string) $user['role']),
            'Kembali ke Dashboard',
            true,
            '403 Forbidden'
        );
    }
    return $user;
}

/**
 * Normalisasi email login termasuk dukungan alias demo (@demo.test -> @sportscourt.test) jika aktif.
 */
function canonical_login_email(string $email): string
{
    $clean = strtolower(trim($email));
    if (!APP_DEMO_ALIASES) {
        return $clean;
    }
    $aliases = [
        'andi@demo.test'  => 'andi@sportscourt.test',
        'bima@demo.test'  => 'bima@sportscourt.test',
        'sari@demo.test'  => 'sari@sportscourt.test',
        'raka@demo.test'  => 'raka@sportscourt.test',
        'admin@demo.test' => 'admin@sportscourt.test',
    ];
    return $aliases[$clean] ?? $clean;
}

/**
 * Mengelola hitungan rate limit login lintas sesi berbasis file lock (per IP / per IP+email).
 */
function login_rate_limit_store(string $bucketKey, string $mode = 'check'): bool
{
    $path = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR
        . 'sportscourt_rl_' . hash('sha256', $bucketKey) . '.json';

    if ($mode === 'clear') {
        if (is_file($path)) {
            @unlink($path);
        }
        return false;
    }

    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        return false;
    }

    // Gunakan file lock eksklusif (LOCK_EX) agar pencatatan percobaan login paralel tetap atomik
    $now = time();
    $blocked = false;
    if (flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        $timestamps = is_array($decoded) ? $decoded : [];
        $timestamps = array_values(array_filter(
            $timestamps,
            static fn (mixed $ts): bool => is_int($ts) && ($now - $ts) < LOGIN_WINDOW_SECONDS
        ));

        if ($mode === 'hit') {
            $timestamps[] = $now;
        }
        $blocked = count($timestamps) >= LOGIN_MAX_ATTEMPTS;

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, (string) json_encode($timestamps));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);

    return $blocked;
}

/**
 * Memproses autentikasi login email & password menggunakan bcrypt + rate limit lintas sesi.
 *
 * @return array{ok: bool, user?: array<string, mixed>, error?: string}
 */
function attempt_login(string $email, string $password): array
{
    $now = time();
    $canonical = canonical_login_email($email);
    $clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
    $ipBucket = 'ip:' . $clientIp;
    $pairBucket = 'pair:' . $clientIp . '|' . $canonical;

    // Cek batas rate limit pada session, IP klien, serta pasangan IP+email sebelum menyentuh database
    $attempts = $_SESSION['login_attempts'] ?? [];
    $attempts = array_values(array_filter($attempts, static fn (int $ts): bool => ($now - $ts) < LOGIN_WINDOW_SECONDS));
    if (
        count($attempts) >= LOGIN_MAX_ATTEMPTS
        || login_rate_limit_store($ipBucket, 'check')
        || ($canonical !== '' && login_rate_limit_store($pairBucket, 'check'))
    ) {
        $_SESSION['login_attempts'] = $attempts;
        return ['ok' => false, 'error' => 'Terlalu banyak percobaan login. Silakan tunggu 1 menit.'];
    }

    if ($canonical === '' || $password === '') {
        return ['ok' => false, 'error' => 'Email dan password wajib diisi.'];
    }

    $row = db_query_one(
        'SELECT id, name, email, phone, password, role, status FROM users WHERE email = ? LIMIT 1',
        's',
        [$canonical]
    );

    // Jalankan password_verify terhadap hash dummy bila akun tidak ditemukan untuk mencegah timing enumeration.
    $dummyHash = '$2y$12$000000000000000000000uQfK6R3O6P5O2jQ3V5U9eS0rV5qJ9e9a';
    $storedHash = $row !== null ? (string) $row['password'] : $dummyHash;
    $passwordOk = password_verify($password, $storedHash);

    if ($row === null || !$passwordOk) {
        $attempts[] = $now;
        $_SESSION['login_attempts'] = $attempts;
        login_rate_limit_store($ipBucket, 'hit');
        login_rate_limit_store($pairBucket, 'hit');
        return ['ok' => false, 'error' => 'Email atau password tidak sesuai.'];
    }

    if ($row['status'] !== 'active') {
        return ['ok' => false, 'error' => 'Akun Anda sedang ditangguhkan oleh admin.'];
    }

    // Bersihkan catatan gagal login, regenerasi ID sesi (anti session fixation), dan rotasi token CSRF
    unset($_SESSION['login_attempts']);
    login_rate_limit_store($pairBucket, 'clear');
    if (!headers_sent()) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = (int) $row['id'];
    $_SESSION['pw_hash_fp'] = hash('sha256', $storedHash);
    $_SESSION['last_activity'] = $now;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    unset($row['password']);
    current_user(true);

    return ['ok' => true, 'user' => $row];
}

/**
 * Validasi aturan password standar (8-72 karakter, wajib kombinasi huruf dan angka).
 */
function validate_password_strength(string $password): ?string
{
    $len = strlen($password);
    if ($len < 8) {
        return 'Password minimal 8 karakter.';
    }
    if ($len > 72) {
        return 'Password maksimal 72 karakter.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password wajib mengandung kombinasi huruf dan angka.';
    }
    return null;
}

/**
 * Registrasi akun baru (hanya role customer atau owner; admin tidak pernah bisa dari form publik).
 *
 * @param array<string, mixed> $input
 * @return array{ok: bool, user?: array<string, mixed>, errors?: array<string, string>}
 */
function register_account(array $input): array
{
    $name = trim((string) ($input['name'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $phone = trim((string) ($input['phone'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    $confirm = (string) ($input['password_confirmation'] ?? '');
    $role = ($input['account_type'] ?? 'customer') === 'owner' ? 'owner' : 'customer';

    // Validasi seluruh field registrasi di sisi server termasuk keunikan email dan kekuatan password
    $errors = [];
    if ($name === '' || mb_strlen($name) > 120) {
        $errors['name'] = 'Nama lengkap wajib diisi (maksimal 120 karakter).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors['email'] = 'Format alamat email tidak valid.';
    } elseif ((int) db_scalar('SELECT COUNT(*) FROM users WHERE email = ?', 's', [$email]) > 0) {
        $errors['email'] = 'Email ini sudah terdaftar.';
    }
    if ($phone !== '' && !preg_match('/^\+?[0-9]{8,20}$/', $phone)) {
        $errors['phone'] = 'Nomor HP harus berupa 8–20 digit angka.';
    }
    $pwErr = validate_password_strength($password);
    if ($pwErr !== null) {
        $errors['password'] = $pwErr;
    } elseif ($password !== $confirm) {
        $errors['password_confirmation'] = 'Konfirmasi password tidak cocok.';
    }

    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    // Hash password dengan bcrypt lalu simpan akun baru dan langsung buat sesi terautentikasi
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $phoneVal = $phone !== '' ? $phone : null;
    $nowUtc = gmdate('Y-m-d H:i:s');

    $newId = db_execute(
        'INSERT INTO users (name, email, phone, password, role, status, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, "active", ?, ?)',
        'sssssss',
        [$name, $email, $phoneVal, $hash, $role, $nowUtc, $nowUtc]
    );

    if (!headers_sent()) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = $newId;
    $_SESSION['pw_hash_fp'] = hash('sha256', $hash);
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $user = current_user(true);

    return ['ok' => true, 'user' => $user ?? ['id' => $newId, 'role' => $role]];
}

/**
 * Mengakhiri sesi login pengguna secara bersih.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => (bool) $p['secure'],
            'httponly' => (bool) $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}
