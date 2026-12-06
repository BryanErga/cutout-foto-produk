<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

if (user()) {
    redirect('index.php'); // sudah login
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    $query = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $query->execute([$email]);
    $akun = $query->fetch();

    if ($akun && password_verify($password, $akun['password_hash'])) {
        masuk_sebagai((int) $akun['id']);
        redirect('index.php');
    }
    $error = 'Email atau password salah.';
}

kepala_html('Masuk · Cutout');
?>
  <main class="app paper">
    <section class="start">
      <div class="intro">
        <?php logo('p'); ?>
        <div class="intro-text">
          <p class="lead">Masuk ke Cutout,</p>
          <h1>kelola foto produkmu</h1>
          <?php tampilkan_flash(); ?>
          <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
          <form class="auth-form" method="post" novalidate>
            <?= csrf_field() ?>
            <label class="sr-only" for="email">Email</label>
            <input class="input" id="email" name="email" type="email" placeholder="Email" autocomplete="email" value="<?= e($email) ?>" required>
            <label class="sr-only" for="password">Password</label>
            <input class="input" id="password" name="password" type="password" placeholder="Password" autocomplete="current-password" required>
            <button class="button dark" type="submit">Masuk</button>
          </form>
          <p class="soft switch">Belum punya akun? <a href="register.php">Daftar</a></p>
        </div>
        <p class="soft">Memakai <a href="https://github.com/imgly/background-removal-js" target="_blank" rel="noopener">IMG.LY Background Removal</a></p>
      </div>
      <div class="art"><img src="assets/apel.webp" alt=""></div>
    </section>
  </main>
</body>
</html>
