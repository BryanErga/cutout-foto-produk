<?php
// =========================================================
// Koneksi ke database memakai PDO
// Dipanggil lewat fungsi db() di semua halaman.
// =========================================================

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null; // koneksi dibuat sekali, lalu dipakai ulang

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // error jadi exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // hasil berupa array asosiatif
                PDO::ATTR_EMULATE_PREPARES   => false,                  // prepared statement asli
            ]);
        } catch (PDOException $error) {
            // Detail error hanya dicatat di log, tidak ditampilkan ke pengguna
            error_log('Koneksi database gagal: ' . $error->getMessage());
            http_response_code(500);
            exit('Database belum bisa dihubungi. Pastikan MySQL di XAMPP sudah jalan dan database "cutout" sudah di-import.');
        }
    }

    return $pdo;
}
