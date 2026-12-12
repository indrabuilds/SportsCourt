<?php
declare(strict_types=1);

// Cegah akses langsung via HTTP ke file lapisan database
if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

/**
 * SportsCourt — Koneksi Database & Helper Prepared Statement (MySQLi)
 * Seluruh query parameter wajib memakai prepared statement untuk mencegah SQL Injection.
 */
require_once __DIR__ . '/config.php';

// Aktifkan mode strict exception agar setiap kegagalan SQL langsung terdeteksi dan dapat di-rollback
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/**
 * Mengembalikan instance koneksi tunggal (singleton) mysqli.
 */
function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    // Gunakan UNIX socket bila dikonfigurasi, atau koneksi TCP ke DB_HOST:DB_PORT
    $host = DB_SOCKET !== '' ? 'localhost' : DB_HOST;
    $socket = DB_SOCKET !== '' ? DB_SOCKET : null;

    // Paksa charset utf8mb4 dan zona waktu koneksi UTC (+00:00) agar konsisten dengan PHP
    $conn = new mysqli($host, DB_USER, DB_PASS, DB_NAME, DB_PORT, $socket);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+00:00'");

    return $conn;
}

/**
 * Menjalankan prepared statement dan mengembalikan mysqli_stmt yang sudah dieksekusi.
 *
 * @param array<int, mixed> $params
 */
function db_prepare_exec(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($types !== '' && $params !== []) {
        $values = array_values($params);
        $stmt->bind_param($types, ...$values);
    }
    $stmt->execute();
    return $stmt;
}

/**
 * Mengambil seluruh baris hasil SELECT sebagai array asosiatif.
 *
 * @param array<int, mixed> $params
 * @return array<int, array<string, mixed>>
 */
function db_query_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_prepare_exec($sql, $types, $params);
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

/**
 * Mengambil satu baris pertama hasil SELECT, atau null bila tidak ditemukan.
 *
 * @param array<int, mixed> $params
 * @return array<string, mixed>|null
 */
function db_query_one(string $sql, string $types = '', array $params = []): ?array
{
    $stmt = db_prepare_exec($sql, $types, $params);
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

/**
 * Mengambil nilai kolom pertama dari baris pertama (misal COUNT(*) atau MAX()).
 *
 * @param array<int, mixed> $params
 */
function db_scalar(string $sql, string $types = '', array $params = []): mixed
{
    $row = db_query_one($sql, $types, $params);
    if ($row === null) {
        return null;
    }
    return reset($row);
}

/**
 * Menjalankan INSERT / UPDATE / DELETE menggunakan prepared statement.
 * Mengembalikan insert_id (jika INSERT auto-increment) atau affected_rows.
 *
 * @param array<int, mixed> $params
 */
function db_execute(string $sql, string $types = '', array $params = []): int
{
    $stmt = db_prepare_exec($sql, $types, $params);
    $insertId = (int) $stmt->insert_id;
    $affected = (int) $stmt->affected_rows;
    $stmt->close();
    return $insertId > 0 ? $insertId : $affected;
}

/**
 * Menjalankan blok fungsi di dalam transaksi ACID InnoDB dengan retry otomatis jika terjadi deadlock.
 */
function db_transaction(callable $callback, int $maxAttempts = 3): mixed
{
    $conn = db();
    $attempt = 0;

    while (true) {
        $attempt++;
        $conn->begin_transaction();
        try {
            $result = $callback($conn);
            $conn->commit();
            return $result;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            // Retry jika terjadi InnoDB deadlock (1213) atau lock wait timeout (1205)
            if ($attempt < $maxAttempts && in_array($e->getCode(), [1205, 1213], true)) {
                usleep(40000 * $attempt);
                continue;
            }
            throw $e;
        } catch (Throwable $e) {
            $conn->rollback();
            throw $e;
        }
    }
}
