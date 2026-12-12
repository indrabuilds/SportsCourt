<?php
declare(strict_types=1);

/**
 * SportsCourt — Skrip CLI Pembuat Akun Admin (scripts/create_admin.php)
 * Penggunaan:
 *   php scripts/create_admin.php "Admin SportsCourt" admin@sportscourt.test Rahasia12
 */
// Cegah eksekusi skrip CLI melalui HTTP/browser
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya boleh dijalankan melalui terminal CLI.\n");
}

require_once dirname(__DIR__) . '/includes/db.php';

// 1. Baca dan validasi argumen baris perintah (nama, email, dan kekuatan password)
$name = trim((string) ($argv[1] ?? ''));
$email = strtolower(trim((string) ($argv[2] ?? '')));
$password = (string) ($argv[3] ?? '');

if ($name === '' || $email === '' || $password === '') {
    fwrite(STDERR, "Penggunaan: php scripts/create_admin.php \"Nama Admin\" email@domain.com Password12\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Error: Format email tidak valid.\n");
    exit(1);
}

if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    fwrite(STDERR, "Error: Password minimal 8 karakter dengan kombinasi huruf dan angka.\n");
    exit(1);
}

// 2. Hash password dengan bcrypt lalu lakukan upsert akun admin (UPDATE jika email sudah ada, INSERT jika baru)
$hash = password_hash($password, PASSWORD_BCRYPT);
$nowUtc = gmdate('Y-m-d H:i:s');

$existing = db_query_one('SELECT id FROM users WHERE email = ? LIMIT 1', 's', [$email]);
if ($existing !== null) {
    db_execute(
        'UPDATE users SET name = ?, password = ?, role = "admin", status = "active", updated_at = ? WHERE id = ?',
        'sssi',
        [$name, $hash, $nowUtc, (int) $existing['id']]
    );
    echo "Akun admin diperbarui: {$email} (ID #" . (int) $existing['id'] . ")\n";
} else {
    $newId = db_execute(
        'INSERT INTO users (name, email, password, role, status, created_at, updated_at)
         VALUES (?, ?, ?, "admin", "active", ?, ?)',
        'sssss',
        [$name, $email, $hash, $nowUtc, $nowUtc]
    );
    echo "Akun admin baru berhasil dibuat: {$email} (ID #{$newId})\n";
}
