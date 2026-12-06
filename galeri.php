<?php
// =========================================================
// READ: menampilkan, mencari, dan memfilter foto
// =========================================================

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = wajib_login();
$kategori = daftar_kategori($user['id']);

$cari = trim($_GET['cari'] ?? '');
$filter = (string) ($_GET['kategori'] ?? ''); // '' = semua, '0' = tanpa kategori, angka = id kategori

// Query disusun bertahap, nilainya tetap dikirim lewat prepared statement
$sql = 'SELECT f.id, f.nama_produk, f.file_hasil, f.warna_bg, f.dibuat_pada, k.nama AS kategori
        FROM foto f
        LEFT JOIN kategori k ON k.id = f.kategori_id
        WHERE f.user_id = ?';
$nilai = [$user['id']];

if ($cari !== '') {
    $sql .= ' AND f.nama_produk LIKE ?';
    $nilai[] = '%' . $cari . '%';
}
if ($filter === '0') {
    $sql .= ' AND f.kategori_id IS NULL';
} elseif (ctype_digit($filter)) {
    $sql .= ' AND f.kategori_id = ?';
    $nilai[] = (int) $filter;
}
$sql .= ' ORDER BY f.dibuat_pada DESC, f.id DESC';

$query = db()->prepare($sql);
$query->execute($nilai);
$daftarFoto = $query->fetchAll();
$sedangMencari = $cari !== '' || $filter !== '';

awal_halaman('Galeri', 'galeri');
?>
<div class="page-head">
  <div>
    <h1>Galeri</h1>
    <p class="soft"><?= count($daftarFoto) ?> foto<?= $sedangMencari ? ' ditemukan' : '' ?></p>
  </div>
  <form class="filters" method="get" role="search">
    <label class="sr-only" for="cari">Cari nama produk</label>
    <input class="input" id="cari" name="cari" type="search" placeholder="Cari nama produk" value="<?= e($cari) ?>">
    <label class="sr-only" for="kategori">Kategori</label>
    <select class="input" id="kategori" name="kategori">
      <option value="">Semua kategori</option>
      <option value="0"<?= $filter === '0' ? ' selected' : '' ?>>Tanpa kategori</option>
      <?php foreach ($kategori as $item): ?>
        <option value="<?= (int) $item['id'] ?>"<?= $filter === (string) $item['id'] ? ' selected' : '' ?>><?= e($item['nama']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="button dark" type="submit">Cari</button>
    <?php if ($sedangMencari): ?><a class="button grey" href="galeri.php">Reset</a><?php endif; ?>
  </form>
</div>

<?php if (!$daftarFoto): ?>
  <div class="empty">
    <?php if ($sedangMencari): ?>
      <p>Tidak ada foto yang cocok.</p>
    <?php else: ?>
      <p>Belum ada foto tersimpan.</p>
      <a class="button lime" href="index.php">Hapus background foto pertama</a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="grid">
    <?php foreach ($daftarFoto as $foto): ?>
      <article class="card">
        <a class="card-img<?= $foto['warna_bg'] ? '' : ' checker' ?>" href="foto_edit.php?id=<?= (int) $foto['id'] ?>"<?= $foto['warna_bg'] ? ' style="background-color: ' . e($foto['warna_bg']) . '"' : '' ?>>
          <img src="<?= e($foto['file_hasil']) ?>" alt="<?= e($foto['nama_produk']) ?>" loading="lazy">
        </a>
        <div class="card-body">
          <h2><?= e($foto['nama_produk']) ?></h2>
          <p class="soft"><?= e($foto['kategori'] ?? 'Tanpa kategori') ?> · <?= e(tanggal($foto['dibuat_pada'])) ?></p>
        </div>
        <div class="card-actions">
          <a class="button grey small" href="foto_edit.php?id=<?= (int) $foto['id'] ?>">Edit</a>
          <form method="post" action="foto_hapus.php" data-confirm="Hapus foto &quot;<?= e($foto['nama_produk']) ?>&quot;? Foto tidak bisa dikembalikan.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $foto['id'] ?>">
            <button class="button danger small" type="submit">Hapus</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php akhir_halaman(); ?>
