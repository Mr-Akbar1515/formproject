<?php
/*
 * Konfigurasi Database dan Koneksi PDO
 * File ini bertanggung jawab untuk membuat koneksi ke database MySQL menggunakan PDO.
 * Pastikan untuk mengganti kredensial database (host, dbname, user, pass)
 * dengan kredensial yang sesuai untuk lingkungan server Anda.
 */

// Kredensial untuk koneksi ke database
define('DB_HOST', 'localhost'); // Ganti dengan host database Anda
define('DB_NAME', 'qcform_db');   // Ganti dengan nama database Anda
define('DB_USER', 'root');      // Ganti dengan username database Anda
define('DB_PASS', '');          // Ganti dengan password database Anda

// Opsi untuk koneksi PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Mengaktifkan mode error exception
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Mengatur mode fetch default ke associative array
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Menonaktifkan emulasi prepared statements
];

// Blok try-catch untuk menangani error koneksi
try {
    // Membuat instance PDO baru untuk koneksi database
    // DSN (Data Source Name) string untuk koneksi
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Menangkap dan menampilkan pesan error jika koneksi gagal
    // Sebaiknya error ini dicatat (logged) dan tidak ditampilkan secara langsung di lingkungan produksi.
    die("Koneksi ke database gagal: " . $e->getMessage());
}

// Mengatur zona waktu default untuk aplikasi
date_default_timezone_set('Asia/Jakarta');

// Memulai session untuk menangani notifikasi dan state pengguna
// Pengecekan ini untuk menghindari warning jika session sudah dimulai di file lain.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
