<?php
/**
 * Koneksi database terpusat (PDO + MySQL/MariaDB).
 *
 * Semua query di aplikasi ini memakai prepared statements asli (bukan emulasi),
 * sehingga nilai dari pengguna tidak pernah digabung ke dalam teks SQL.
 */
declare(strict_types=1);

defined('SLB_APP') || exit;

class SlbDbException extends RuntimeException
{
}

/**
 * Satu koneksi PDO bersama untuk seluruh permintaan.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c = (array) cfg('db', []);
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        (string) ($c['host'] ?? '127.0.0.1'),
        (int) ($c['port'] ?? 3306),
        (string) ($c['name'] ?? ''),
        (string) ($c['charset'] ?? 'utf8mb4')
    );

    try {
        $pdo = new PDO($dsn, (string) ($c['user'] ?? ''), (string) ($c['pass'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            // rowCount() = jumlah baris yang cocok (bukan hanya yang berubah)
            PDO::MYSQL_ATTR_FOUND_ROWS   => true,
        ]);
    } catch (PDOException $e) {
        throw new SlbDbException('Koneksi database gagal: ' . $e->getMessage(), 0, $e);
    }

    return $pdo;
}
