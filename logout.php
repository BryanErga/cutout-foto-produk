<?php
require_once __DIR__ . '/includes/auth.php';

// Keluar hanya lewat form (POST + token), supaya tidak bisa dipicu dari link luar
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
cek_csrf();

$_SESSION = [];
session_destroy();
redirect('login.php');
