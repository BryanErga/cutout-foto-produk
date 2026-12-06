<?php
// =========================================================
// Sesi login dan perlindungan form
// File ini dipanggil paling awal di setiap halaman.
// =========================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Data user yang sedang login, atau null kalau belum login
function user(): ?array
{
    static $user = null;
    if ($user === null && !empty($_SESSION['user_id'])) {
        $query = db()->prepare('SELECT id, nama, email FROM users WHERE id = ?');
        $query->execute([$_SESSION['user_id']]);
        $user = $query->fetch() ?: null;
        if ($user === null) {
            unset($_SESSION['user_id']); // akunnya sudah tidak ada
        }
    }
    return $user;
}

// Halaman yang wajib login memanggil fungsi ini
function wajib_login(bool $json = false): array
{
    $user = user();
    if ($user === null) {
        if ($json) {
            json_out(401, 'Sesi login sudah habis. Silakan masuk lagi.');
        }
        redirect('login.php');
    }
    $user['id'] = (int) $user['id'];
    return $user;
}

function masuk_sebagai(int $userId): void
{
    session_regenerate_id(true); // cegah session fixation
    $_SESSION['user_id'] = $userId;
}

// Token CSRF: memastikan form benar-benar dikirim dari halaman kita
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function cek_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Sesi form tidak valid. Muat ulang halaman, lalu coba lagi.');
    }
}
