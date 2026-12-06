<?php
// =========================================================
// Pengaturan aplikasi Cutout
// Sesuaikan bagian database dengan XAMPP/Laragon kamu.
// =========================================================

// Koneksi database (bawaan XAMPP: user root tanpa password)
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'cutout');
define('DB_USER', 'root');
define('DB_PASS', '');

// Folder tempat foto disimpan
define('UPLOAD_DIR', __DIR__ . '/../uploads');

// Ukuran maksimal satu file foto: 20 MB
define('MAX_UPLOAD_BYTES', 20 * 1024 * 1024);

// Tampilkan error PHP hanya saat pengembangan
ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Jakarta');
