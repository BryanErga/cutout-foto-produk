<?php
// =========================================================
// Fungsi bantu yang dipakai di banyak halaman
// =========================================================

// Amankan teks sebelum ditampilkan di HTML (mencegah XSS)
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

// Kirim jawaban JSON lalu berhenti (dipakai simpan.php)
function json_out(int $status, string $pesan, array $tambahan = []): never
{
    http_response_code($status);
    echo json_encode(['ok' => $status < 400, 'pesan' => $pesan] + $tambahan);
    exit;
}

// Pesan singkat yang muncul sekali setelah pindah halaman
function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function tampilkan_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $kelas = $flash['tipe'] === 'error' ? 'error' : 'flash';
    echo '<p class="' . $kelas . '" role="status">' . e($flash['pesan']) . '</p>';
}

function tanggal(?string $waktu): string
{
    if (!$waktu) {
        return '–';
    }
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($waktu);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y, H:i', $t);
}

// Daftar kategori milik user, diurutkan berdasarkan nama
function daftar_kategori(int $userId): array
{
    $query = db()->prepare('SELECT id, nama FROM kategori WHERE user_id = ? ORDER BY nama');
    $query->execute([$userId]);
    return $query->fetchAll();
}

// Cek kategori dari form. Hasil: null (tanpa kategori), id, atau false (tidak valid)
function cek_kategori(string $nilai, int $userId): int|false|null
{
    if ($nilai === '') {
        return null;
    }
    if (!ctype_digit($nilai)) {
        return false;
    }
    // Pastikan kategori itu milik user yang sedang login
    $query = db()->prepare('SELECT id FROM kategori WHERE id = ? AND user_id = ?');
    $query->execute([(int) $nilai, $userId]);
    return $query->fetch() ? (int) $nilai : false;
}

// Cek warna dari form. Hasil: null (transparan), '#rrggbb', atau false (tidak valid)
function cek_warna(string $nilai): string|false|null
{
    if ($nilai === '') {
        return null;
    }
    return preg_match('/^#[0-9a-fA-F]{6}$/', $nilai) ? strtolower($nilai) : false;
}

// Hapus file foto, hanya kalau letaknya benar-benar di folder uploads
function hapus_file(string $jalur): void
{
    $folder = realpath(UPLOAD_DIR);
    $file = realpath(__DIR__ . '/../' . $jalur);
    if ($folder && $file && str_starts_with($file, $folder . DIRECTORY_SEPARATOR) && is_file($file)) {
        unlink($file);
    }
}
