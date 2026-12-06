<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

if (user()) {
    redirect('index.php');
}

$nama = '';
$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $ulang = (string) ($_POST['password_ulang'] ?? '');

    // Validasi input
    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
        $errors[] = 'Nama harus 2–100 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors[] = 'Format email tidak valid.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $ulang) {
        $errors[] = 'Ulangi password dengan benar.';
    }

    if (!$errors) {
        $cek = db()->prepare('SELECT id FROM users WHERE email = ?');
        $cek->execute([$email]);
        if ($cek->fetch()) {
            $errors[] = 'Email ini sudah terdaftar. Silakan masuk.';
        }
    }

    if (!$errors) {
        $pdo = db();
        try {
            // Transaksi: akun dan kategori awal dibuat bersamaan, atau tidak sama sekali
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users (nama, email, password_hash) VALUES (?, ?, ?)')
                ->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) $pdo->lastInsertId();

            $tambahKategori = $pdo->prepare('INSERT INTO kategori (user_id, nama) VALUES (?, ?)');
            foreach (['Makanan & Minuman', 'Pakaian', 'Lainnya'] as $kategori) {
                $tambahKategori->execute([$userId, $kategori]);
            }
            $pdo->commit();

            masuk_sebagai($userId);
            flash('sukses', 'Akun berhasil dibuat. Selamat datang!');
            redirect('index.php');
        } catch (PDOException $error) {
            $pdo->rollBack();
            error_log('Daftar gagal: ' . $error->getMessage());
            $errors[] = 'Akun gagal dibuat. Coba lagi sebentar lagi.';
        }
    }
}

kepala_html('Daftar · Cutout');
?>
  <main class="app paper">
    <section class="start">
      <div class="intro">
        <?php logo('p'); ?>
        <div class="intro-text">
          <p class="lead">Daftar akun baru,</p>
          <h1>mulai rapikan foto produk</h1>
          <?php if ($errors): ?>
            <div class="error" role="alert"><?php foreach ($errors as $pesan): ?><p><?= e($pesan) ?></p><?php endforeach; ?></div>
          <?php endif; ?>
          <form class="auth-form" method="post" novalidate>
            <?= csrf_field() ?>
            <label class="sr-only" for="nama">Nama toko atau nama kamu</label>
            <input class="input" id="nama" name="nama" placeholder="Nama toko atau nama kamu" autocomplete="name" value="<?= e($nama) ?>" required>
            <label class="sr-only" for="email">Email</label>
            <input class="input" id="email" name="email" type="email" placeholder="Email" autocomplete="email" value="<?= e($email) ?>" required>
            <label class="sr-only" for="password">Password</label>
            <input class="input" id="password" name="password" type="password" placeholder="Password (minimal 8 karakter)" autocomplete="new-password" required>
            <label class="sr-only" for="password_ulang">Ulangi password</label>
            <input class="input" id="password_ulang" name="password_ulang" type="password" placeholder="Ulangi password" autocomplete="new-password" required>
            <button class="button dark" type="submit">Daftar</button>
          </form>
          <p class="soft switch">Sudah punya akun? <a href="login.php">Masuk</a></p>
        </div>
        <p class="soft">Memakai <a href="https://github.com/imgly/background-removal-js" target="_blank" rel="noopener">IMG.LY Background Removal</a></p>
      </div>
      <div class="art"><img src="assets/apel.webp" alt=""></div>
    </section>
  </main>
</body>
</html>
