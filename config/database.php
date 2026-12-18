<?php
/**
 * Koneksi database (PDO) untuk aplikasi karyawan-wa.
 * Sesuaikan nilai di bawah jika berbeda dengan instalasi XAMPP Anda.
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'db_karyawan');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default: password kosong

/**
 * Mengembalikan instance PDO (singleton).
 * Semua query di aplikasi ini memakai prepared statement.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Koneksi database gagal. Pastikan MySQL (XAMPP) berjalan dan database <b>db_karyawan</b> sudah diimpor dari database.sql.');
        }
    }

    return $pdo;
}
