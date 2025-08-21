<?php
/*
 * Skrip Otentikasi Admin
 * File ini disertakan di setiap halaman admin yang dilindungi untuk memastikan
 * bahwa hanya pengguna yang sudah login yang dapat mengaksesnya.
 * Jika pengguna belum login, skrip akan mengalihkannya ke halaman login.
 */

// Sertakan file config untuk memastikan sesi dimulai.
// Path disesuaikan karena file ini ada di dalam folder /admin.
require_once '../config.php';

// Periksa apakah variabel sesi 'admin_logged_in' tidak ada atau tidak bernilai true.
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Jika tidak, alihkan pengguna ke halaman login.
    header('Location: login.php');
    // Hentikan eksekusi skrip lebih lanjut.
    exit;
}
?>
