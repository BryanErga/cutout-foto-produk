<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = wajib_login();
$kategori = daftar_kategori($user['id']);

kepala_html('Cutout: hapus background foto');
?>
  <main class="app">
    <header class="top">
      <?php logo(); ?>
      <?php navigasi('index'); ?>
      <button type="button" class="button dark" data-pick>Pilih foto</button>
    </header>

    <!-- 1. Layar awal: pilih foto -->
    <section class="start" id="start">
      <div class="intro">
        <div class="intro-top">
          <?php logo('p'); ?>
          <?php navigasi('index'); ?>
        </div>
        <div class="intro-text">
          <p class="lead">Pilih foto,</p>
          <h1>hapus background</h1>
          <p class="soft">Otomatis, langsung di browser.</p>
          <?php tampilkan_flash(); ?>
          <p class="error" id="error" role="alert" hidden></p>
        </div>
        <p class="soft">Memakai <a href="https://github.com/imgly/background-removal-js" target="_blank" rel="noopener">IMG.LY Background Removal</a></p>
      </div>

      <!-- Gambar kanan: assets/apel.webp -->
      <label class="drop" id="drop">
        <input class="sr-only" type="file" id="file" accept="image/png,image/jpeg,image/webp">
        <img src="assets/apel.webp" alt="">
        <span class="pick">
          <span class="button lime">Pilih foto</span>
          <span class="pick-hint">Tarik atau tempel foto JPG, PNG, atau WebP</span>
        </span>
      </label>
    </section>

    <!-- 2. Layar editor -->
    <section class="editor" id="editor" hidden>
      <fieldset class="tools" id="tools">
        <legend>Background baru</legend>
        <div class="swatches">
          <button type="button" class="swatch clear" data-bg="none" aria-label="Transparan" title="Transparan" aria-pressed="true"></button>
          <button type="button" class="swatch" data-bg="#ffffff" aria-label="Putih" title="Putih" aria-pressed="false"></button>
          <button type="button" class="swatch" data-bg="#111111" aria-label="Hitam" title="Hitam" aria-pressed="false"></button>
          <button type="button" class="swatch" data-bg="#c62828" aria-label="Merah pas foto" title="Merah pas foto" aria-pressed="false"></button>
          <button type="button" class="swatch" data-bg="#1565c0" aria-label="Biru pas foto" title="Biru pas foto" aria-pressed="false"></button>
          <button type="button" class="swatch" data-bg="#ffc53d" aria-label="Kuning" title="Kuning" aria-pressed="false"></button>
        </div>
        <label class="tile" id="colorTile">Warna lain <input type="color" id="color" value="#7cc6a4"></label>
        <div class="other">
          <p class="label">Gambar</p>
          <label class="tile" id="imageTile">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="m4 18 6-5 4 3 3-2.500 4 3.500"/></svg>
            Pakai gambar sendiri
            <input class="sr-only" type="file" id="bgFile" accept="image/png,image/jpeg,image/webp">
          </label>
        </div>
        <p class="error" id="panelError" role="alert" hidden></p>
      </fieldset>

      <div class="center">
        <div class="stage">
          <div class="photo" id="photo">
            <canvas id="result" aria-label="Hasil foto tanpa background" role="img"></canvas>
            <canvas id="before" aria-hidden="true"></canvas>
            <span class="chip left" id="chipBefore">Sebelum</span>
            <span class="chip right" id="chipAfter">Sesudah</span>
            <div class="divider" aria-hidden="true">
              <span><svg class="icon" viewBox="0 0 24 24"><path d="m9 7-5 5 5 5M15 7l5 5-5 5"/></svg></span>
            </div>
            <input class="compare" id="compare" type="range" min="0" max="100" value="50" aria-label="Geser untuk membandingkan foto asli dan hasil">
          </div>
          <div class="progress" id="progress" role="status">
            <p id="progressText">Menyiapkan…</p>
            <div class="bar"><div id="bar"></div></div>
            <p class="soft">Pemakaian pertama perlu mengunduh model AI, jadi agak lama.</p>
          </div>
        </div>
        <div class="toolbar">
          <button type="button" class="button grey" id="again">Mulai lagi</button>
          <div class="downloads" id="downloads">
            <button type="button" class="button grey" id="jpg">Unduh JPG</button>
            <button type="button" class="button lime" id="png">Unduh PNG
              <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11m-5-4.500 5 5 5-5M4 16v4h16v-4"/></svg>
            </button>
          </div>
          <p class="soft" id="jpgNote">JPG tidak bisa transparan, jadi latarnya putih.</p>
        </div>
      </div>

      <aside class="info">
        <div class="thumbs">
          <canvas id="thumb" role="img" aria-label="Foto yang sedang dibuka"></canvas>
          <button type="button" class="add" data-pick aria-label="Ganti foto" title="Ganti foto">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
          </button>
        </div>
        <dl>
          <div><dt>Nama</dt><dd id="metaName"></dd></div>
          <div><dt>Ukuran</dt><dd id="metaSize"></dd></div>
        </dl>

        <!-- Simpan hasil ke database (Create) -->
        <form class="save" id="saveForm">
          <p class="label">Simpan ke galeri</p>
          <label class="field">Nama produk
            <input class="input" id="saveName" name="nama_produk" maxlength="120" required>
          </label>
          <label class="field">Kategori
            <select class="input" name="kategori_id">
              <option value="">Tanpa kategori</option>
              <?php foreach ($kategori as $item): ?>
                <option value="<?= (int) $item['id'] ?>"><?= e($item['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <button type="submit" class="button lime" id="saveButton">Simpan ke galeri</button>
          <p class="soft">Yang disimpan: objek tanpa background dan warna latarnya.</p>
          <p class="soft" id="saveStatus" role="status"></p>
          <p class="error" id="saveError" role="alert" hidden></p>
        </form>
      </aside>
    </section>
  </main>

  <script>const CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;</script>
  <script src="js/app.js?v=<?= VERSI_ASET ?>"></script>
</body>
</html>
