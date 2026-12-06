<?php
// =========================================================
// Potongan tampilan yang sama di banyak halaman
// =========================================================

const VERSI_ASET = '14'; // naikkan angka ini kalau CSS/JS diubah, supaya browser tidak memakai versi lama

function kepala_html(string $judul): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?></title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='7' fill='%23121212'/><path transform='translate(1.800 -6.500) scale(.0655)' d='M180 158 330 188 380 292 268 303 270 262 220 250 165 335 190 408 250 420 280 370 385 388 282 522 108 485 65 320Z' fill='%23b4f84e'/></svg>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=EB+Garamond&family=Inter+Tight:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="css/style.css?v=<?= VERSI_ASET ?>">
</head>
<body>
    <?php
}

function logo(string $tag = 'a'): void
{
    $gambar = '<img src="assets/cutout_logo_web.png" alt="Cutout" width="900" height="181">';
    echo $tag === 'a' ? '<a class="logo" href="index.php">' . $gambar . '</a>' : '<p class="logo">' . $gambar . '</p>';
}

// Menu utama + tombol keluar
function navigasi(string $aktif): void
{
    $menu = ['index' => ['index.php', 'Hapus background'], 'galeri' => ['galeri.php', 'Galeri'], 'kategori' => ['kategori.php', 'Kategori']];
    echo '<nav class="nav" aria-label="Menu utama">';
    foreach ($menu as $kunci => [$link, $teks]) {
        $tanda = $kunci === $aktif ? ' aria-current="page"' : '';
        echo '<a href="' . $link . '"' . $tanda . '>' . $teks . '</a>';
    }
    echo '<form method="post" action="logout.php">' . csrf_field() . '<button type="submit" class="nav-button">Keluar</button></form>';
    echo '</nav>';
}

// Awal dan akhir halaman Galeri, Kategori, dan Edit foto
function awal_halaman(string $judul, string $aktif): void
{
    kepala_html($judul . ' · Cutout');
    echo '<main class="app">';
    echo '<header class="top">';
    logo();
    navigasi($aktif);
    echo '</header><div class="page-body">';
    tampilkan_flash();
}

function akhir_halaman(): void
{
    echo '</div></main>';
    echo '<script src="js/halaman.js?v=' . VERSI_ASET . '"></script>';
    echo '</body></html>';
}
