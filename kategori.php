<?php
// =========================================================
// CRUD kategori: tambah, tampilkan, ubah nama, hapus
// =========================================================

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');

    try {
        if ($aksi === 'tambah' || $aksi === 'ubah') {
            if ($nama === '' || mb_strlen($nama) > 60) {
                flash('error', 'Nama kategori wajib diisi, maksimal 60 karakter.');
            } elseif ($aksi === 'tambah') {
                db()->prepare('INSERT INTO kategori (user_id, nama) VALUES (?, ?)')->execute([$user['id'], $nama]);
                flash('sukses', 'Kategori "' . $nama . '" ditambahkan.');
            } else {
                db()->prepare('UPDATE kategori SET nama = ? WHERE id = ? AND user_id = ?')->execute([$nama, $id, $user['id']]);
                flash('sukses', 'Nama kategori diubah menjadi "' . $nama . '".');
            }
        } elseif ($aksi === 'hapus') {
            // Foto di kategori ini otomatis jadi "Tanpa kategori" (ON DELETE SET NULL)
            db()->prepare('DELETE FROM kategori WHERE id = ? AND user_id = ?')->execute([$id, $user['id']]);
            flash('sukses', 'Kategori dihapus. Fotonya sekarang tanpa kategori.');
        }
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            flash('error', 'Kategori "' . $nama . '" sudah ada.'); // melanggar UNIQUE (user_id, nama)
        } else {
            error_log('Kategori gagal: ' . $error->getMessage());
            flash('error', 'Kategori gagal disimpan. Coba lagi.');
        }
    }
    redirect('kategori.php'); // pola POST-Redirect-GET supaya form tidak terkirim dua kali
}

// Daftar kategori beserta jumlah fotonya
$query = db()->prepare(
    'SELECT k.id, k.nama, COUNT(f.id) AS jumlah
     FROM kategori k
     LEFT JOIN foto f ON f.kategori_id = k.id
     WHERE k.user_id = ?
     GROUP BY k.id, k.nama
     ORDER BY k.nama'
);
$query->execute([$user['id']]);
$daftar = $query->fetchAll();

awal_halaman('Kategori', 'kategori');
?>
<div class="page-head">
  <div>
    <h1>Kategori</h1>
    <p class="soft"><?= count($daftar) ?> kategori</p>
  </div>
  <form class="filters" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="tambah">
    <label class="sr-only" for="namaBaru">Nama kategori baru</label>
    <input class="input" id="namaBaru" name="nama" maxlength="60" placeholder="Nama kategori baru" required>
    <button class="button dark" type="submit">Tambah</button>
  </form>
</div>

<?php if (!$daftar): ?>
  <div class="empty"><p>Belum ada kategori. Tambahkan lewat form di atas.</p></div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Nama kategori</th><th>Jumlah foto</th><th><span class="sr-only">Aksi</span></th></tr>
      </thead>
      <tbody>
        <?php foreach ($daftar as $item): ?>
          <tr>
            <td>
              <form class="inline-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="ubah">
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                <input class="input" name="nama" maxlength="60" value="<?= e($item['nama']) ?>" aria-label="Nama kategori <?= e($item['nama']) ?>" required>
                <button class="button grey small" type="submit">Simpan</button>
              </form>
            </td>
            <td><a href="galeri.php?kategori=<?= (int) $item['id'] ?>"><?= (int) $item['jumlah'] ?> foto</a></td>
            <td class="right">
              <form method="post" data-confirm="Hapus kategori &quot;<?= e($item['nama']) ?>&quot;? Fotonya tidak ikut terhapus.">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                <button class="button danger small" type="submit">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php akhir_halaman(); ?>
