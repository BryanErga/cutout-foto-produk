<?php
// =========================================================
// UPDATE: mengubah nama produk, kategori, dan warna latar
// =========================================================

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = wajib_login();
$id = (int) ($_GET['id'] ?? 0);

// Ambil foto, hanya kalau milik user yang sedang login
$query = db()->prepare(
    'SELECT f.*, k.nama AS kategori FROM foto f
     LEFT JOIN kategori k ON k.id = f.kategori_id
     WHERE f.id = ? AND f.user_id = ?'
);
$query->execute([$id, $user['id']]);
$foto = $query->fetch();

if (!$foto) {
    http_response_code(404);
    awal_halaman('Foto tidak ditemukan', 'galeri');
    echo '<div class="empty"><p>Foto tidak ditemukan.</p><a class="button grey" href="galeri.php">Kembali ke galeri</a></div>';
    akhir_halaman();
    exit;
}

$errors = [];
$nama = $foto['nama_produk'];
$kategoriId = $foto['kategori_id'] === null ? '' : (string) $foto['kategori_id'];
$warna = $foto['warna_bg'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nama = trim($_POST['nama_produk'] ?? '');
    $kategoriId = (string) ($_POST['kategori_id'] ?? '');
    $pakaiWarna = ($_POST['latar'] ?? '') === 'warna';
    $warna = $pakaiWarna ? cek_warna((string) ($_POST['warna'] ?? '')) : null;

    if ($nama === '' || mb_strlen($nama) > 120) {
        $errors[] = 'Nama produk wajib diisi, maksimal 120 karakter.';
    }
    $kategoriValid = cek_kategori($kategoriId, $user['id']);
    if ($kategoriValid === false) {
        $errors[] = 'Kategori tidak ditemukan.';
    }
    if ($pakaiWarna && !$warna) {
        $errors[] = 'Pilih warna latar yang valid.';
    }

    if (!$errors) {
        try {
            db()->prepare('UPDATE foto SET nama_produk = ?, kategori_id = ?, warna_bg = ? WHERE id = ? AND user_id = ?')
                ->execute([$nama, $kategoriValid, $warna, $id, $user['id']]);
            flash('sukses', 'Perubahan "' . $nama . '" tersimpan.');
            redirect('galeri.php');
        } catch (PDOException $error) {
            error_log('Ubah foto gagal: ' . $error->getMessage());
            $errors[] = 'Perubahan gagal disimpan. Coba lagi.';
        }
    }
}

awal_halaman('Edit ' . $foto['nama_produk'], 'galeri');
?>
<div class="page-head">
  <div>
    <a class="back" href="galeri.php">← Galeri</a>
    <h1>Edit foto</h1>
  </div>
</div>

<div class="edit">
  <div class="preview<?= $warna ? '' : ' checker' ?>" id="preview"<?= $warna ? ' style="background-color: ' . e($warna) . '"' : '' ?>>
    <img id="previewImg" src="<?= e($foto['file_hasil']) ?>" alt="<?= e($foto['nama_produk']) ?>" width="<?= (int) $foto['lebar'] ?>" height="<?= (int) $foto['tinggi'] ?>">
  </div>

  <div class="panel">
    <?php if ($errors): ?>
      <div class="error" role="alert"><?php foreach ($errors as $pesan): ?><p><?= e($pesan) ?></p><?php endforeach; ?></div>
    <?php endif; ?>

    <form class="stack" method="post" id="editForm">
      <?= csrf_field() ?>
      <label class="field">Nama produk
        <input class="input" name="nama_produk" maxlength="120" value="<?= e($nama) ?>" required>
      </label>
      <label class="field">Kategori
        <select class="input" name="kategori_id">
          <option value="">Tanpa kategori</option>
          <?php foreach (daftar_kategori($user['id']) as $item): ?>
            <option value="<?= (int) $item['id'] ?>"<?= $kategoriId === (string) $item['id'] ? ' selected' : '' ?>><?= e($item['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <fieldset class="field latar">
        <legend>Warna latar</legend>
        <label class="choice"><input type="radio" name="latar" value="transparan"<?= $warna ? '' : ' checked' ?>> Transparan</label>
        <label class="choice"><input type="radio" name="latar" value="warna"<?= $warna ? ' checked' : '' ?>> Warna
          <input type="color" name="warna" id="warna" value="<?= e($warna ?: '#ffffff') ?>" aria-label="Pilih warna latar">
        </label>
      </fieldset>
      <button class="button lime" type="submit">Simpan perubahan</button>
    </form>

    <button class="button grey" type="button" id="unduh" data-nama="<?= e($foto['nama_produk']) ?>">Unduh PNG</button>

    <dl class="meta">
      <div><dt>Ukuran</dt><dd><?= (int) $foto['lebar'] ?> × <?= (int) $foto['tinggi'] ?></dd></div>
      <div><dt>Dibuat</dt><dd><?= e(tanggal($foto['dibuat_pada'])) ?></dd></div>
      <div><dt>Diubah</dt><dd><?= e(tanggal($foto['diubah_pada'])) ?></dd></div>
      <div><dt>Foto asli</dt><dd><a href="<?= e($foto['file_asli']) ?>" target="_blank" rel="noopener">Lihat</a></dd></div>
    </dl>

    <form method="post" action="foto_hapus.php" data-confirm="Hapus foto ini? Foto tidak bisa dikembalikan.">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $foto['id'] ?>">
      <button class="button danger full" type="submit">Hapus foto</button>
    </form>
  </div>
</div>
<?php akhir_halaman(); ?>
