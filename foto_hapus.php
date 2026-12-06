<?php
// =========================================================
// DELETE: menghapus foto dari database beserta filenya
// =========================================================

require_once __DIR__ . '/includes/auth.php';

$user = wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('galeri.php');
}
cek_csrf();

$id = (int) ($_POST['id'] ?? 0);

try {
    $query = db()->prepare('SELECT nama_produk, file_asli, file_hasil FROM foto WHERE id = ? AND user_id = ?');
    $query->execute([$id, $user['id']]);
    $foto = $query->fetch();

    if (!$foto) {
        flash('error', 'Foto tidak ditemukan.');
        redirect('galeri.php');
    }

    db()->prepare('DELETE FROM foto WHERE id = ? AND user_id = ?')->execute([$id, $user['id']]);
    hapus_file($foto['file_asli']);
    hapus_file($foto['file_hasil']);
    flash('sukses', 'Foto "' . $foto['nama_produk'] . '" dihapus.');
} catch (PDOException $error) {
    error_log('Hapus foto gagal: ' . $error->getMessage());
    flash('error', 'Foto gagal dihapus. Coba lagi.');
}

redirect('galeri.php');
