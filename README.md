# Cutout: pengelola foto produk tanpa background

Aplikasi web untuk pelaku UMKM: hapus background foto produk secara otomatis, lalu simpan,
cari, ubah, dan hapus hasilnya di galeri yang tersimpan di database MySQL.

- **Teknologi:** PHP Native (PDO), MySQL/MariaDB, HTML, CSS, JavaScript
- **AI hapus background:** [IMG.LY Background Removal](https://github.com/imgly/background-removal-js), berjalan di browser
- **CRUD:** foto (galeri) dan kategori

## Cara menjalankan di XAMPP (macOS)

1. Salin folder proyek ini ke `/Applications/XAMPP/htdocs/cutout`.
2. Izinkan Apache menulis ke folder foto:
   ```bash
   chmod -R 777 /Applications/XAMPP/htdocs/cutout/uploads
   ```
3. Buka **XAMPP manager-osx**, lalu jalankan **Apache** dan **MySQL Database**.
4. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu import `database/cutout.sql`.
5. Buka `http://localhost/cutout`.

Kalau MySQL di XAMPP tidak mau jalan, kemungkinan port 3306 sudah dipakai MySQL lain
(misalnya MySQL dari installer resmi). Matikan dulu lewat **System Settings → MySQL → Stop**.

> Butuh internet saat menghapus background, karena library dan model AI diunduh dari internet.
> Pemakaian pertama agak lama; setelah itu model tersimpan di browser.

## Akun demo

| Email | Password | Isi |
|---|---|---|
| demo@cutout.test | demo12345 | 4 foto, 3 kategori |
| sari@cutout.test | sari12345 | 1 kategori, belum ada foto |

## Struktur folder

```text
cutout/
├── index.php          Halaman utama: pilih foto, hapus background, simpan (Create)
├── galeri.php         Daftar foto, cari, filter kategori (Read)
├── foto_edit.php      Ubah nama, kategori, warna latar (Update)
├── foto_hapus.php     Hapus foto dan filenya (Delete)
├── kategori.php       CRUD kategori
├── simpan.php         Menerima foto dari JavaScript, menyimpan file + data
├── login.php, register.php, logout.php
├── config/
│   ├── config.php     Pengaturan koneksi database
│   └── database.php   Membuat koneksi PDO + penanganan error
├── includes/
│   ├── auth.php       Sesi login, token CSRF
│   ├── helpers.php    Fungsi bantu (escape HTML, validasi)
│   └── layout.php     Potongan tampilan (header, menu)
├── css/style.css
├── js/app.js          Hapus background, editor, kirim ke simpan.php
├── js/halaman.js      Konfirmasi hapus, pratinjau warna di halaman edit
├── assets/            Logo dan gambar
├── uploads/asli/      Foto asli
├── uploads/hasil/     Foto tanpa background (PNG transparan)
└── database/cutout.sql  Struktur tabel, relasi, dan data contoh
```

## Database

```text
users (1) ──< kategori (N)
users (1) ──< foto (N)
kategori (1) ──< foto (N)   kategori boleh kosong
```

| Tabel | Primary key | Foreign key |
|---|---|---|
| users | id | – |
| kategori | id | user_id → users.id (ON DELETE CASCADE) |
| foto | id | user_id → users.id (ON DELETE CASCADE), kategori_id → kategori.id (ON DELETE SET NULL) |

Kalau kategori dihapus, fotonya tidak ikut hilang dan menjadi "Tanpa kategori".

## Keamanan dasar

- Semua query memakai **prepared statement** (PDO), aman dari SQL injection.
- Password disimpan sebagai **hash** (`password_hash`).
- Semua teks dari pengguna di-escape (`htmlspecialchars`), aman dari XSS.
- Semua form memakai **token CSRF**.
- Setiap query dibatasi `user_id`, jadi pengguna hanya bisa melihat dan mengubah datanya sendiri.
- File upload dicek isi aslinya (MIME dan ukuran gambar), diberi nama acak, dan folder `uploads`
  tidak bisa menjalankan skrip.
- Error database dicatat di log, bukan ditampilkan ke pengguna.
