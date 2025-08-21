<?php
/*
 * Skrip Logout Admin
 * File ini bertanggung jawab untuk mengakhiri sesi admin yang sedang login.
 * Ini akan menghapus semua data sesi dan mengalihkan pengguna kembali
 * ke halaman login.
 */

// Mulai sesi untuk dapat mengakses variabel sesi.
session_start();

// Hapus semua variabel sesi.
$_SESSION = [];

// Hancurkan sesi.
session_destroy();

// Alihkan ke halaman login.
header('Location: login.php');
exit;
?>
