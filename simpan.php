<?php
// =========================================================
// CREATE: menyimpan foto hasil hapus background
// Dipanggil oleh js/app.js (fetch), menjawab dalam format JSON.
// =========================================================

require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = wajib_login(true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(405, 'Metode tidak diizinkan.');
}
cek_csrf();

// 1. Validasi data teks
$nama = trim($_POST['nama_produk'] ?? '');
if ($nama === '' || mb_strlen($nama) > 120) {
    json_out(422, 'Nama produk wajib diisi, maksimal 120 karakter.');
}
$kategoriId = cek_kategori((string) ($_POST['kategori_id'] ?? ''), $user['id']);
if ($kategoriId === false) {
    json_out(422, 'Kategori tidak ditemukan.');
}
$warna = cek_warna((string) ($_POST['warna_bg'] ?? ''));
if ($warna === false) {
    json_out(422, 'Format warna tidak valid.');
}

// 2. Validasi file gambar
function terima_gambar(string $nama, array $jenisBoleh): array
{
    $file = $_FILES[$nama] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        json_out(422, 'File foto tidak terkirim dengan benar.');
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        json_out(413, 'Foto terlalu besar. Maksimal 20 MB.');
    }
    // Cek isi file yang sebenarnya, bukan hanya nama/ekstensinya
    $jenis = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ukuran = getimagesize($file['tmp_name']);
    if (!in_array($jenis, $jenisBoleh, true) || $ukuran === false) {
        json_out(415, 'Jenis file tidak didukung.');
    }
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$jenis];
    return ['tmp' => $file['tmp_name'], 'ekstensi' => $ekstensi, 'lebar' => $ukuran[0], 'tinggi' => $ukuran[1]];
}

$asli = terima_gambar('asli', ['image/jpeg', 'image/png', 'image/webp']);
$hasil = terima_gambar('hasil', ['image/png']);

// 3. Pindahkan file ke folder uploads dengan nama acak
$kode = bin2hex(random_bytes(16));
$fileAsli = 'uploads/asli/' . $kode . '.' . $asli['ekstensi'];
$fileHasil = 'uploads/hasil/' . $kode . '.png';

if (!move_uploaded_file($asli['tmp'], __DIR__ . '/' . $fileAsli)
    || !move_uploaded_file($hasil['tmp'], __DIR__ . '/' . $fileHasil)) {
    hapus_file($fileAsli);
    json_out(500, 'Foto gagal disimpan di server. Cek izin tulis folder uploads.');
}

// 4. Simpan datanya ke database
try {
    $query = db()->prepare(
        'INSERT INTO foto (user_id, kategori_id, nama_produk, file_asli, file_hasil, warna_bg, lebar, tinggi)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $query->execute([$user['id'], $kategoriId, $nama, $fileAsli, $fileHasil, $warna, $hasil['lebar'], $hasil['tinggi']]);
} catch (PDOException $error) {
    // Kalau database gagal, file yang sudah terlanjur disimpan ikut dihapus
    hapus_file($fileAsli);
    hapus_file($fileHasil);
    error_log('Simpan foto gagal: ' . $error->getMessage());
    json_out(500, 'Data gagal disimpan ke database.');
}

json_out(201, 'Foto tersimpan.', ['id' => (int) db()->lastInsertId()]);
