<?php
// Konfigurasi Database
$host = 'localhost';
$username = 'root';
$password = '';  // Coba juga '' atau 'root' tergantung XAMPP/WAMP
$database = 'lokasi_pengiriman';

// Koneksi ke database
$conn = mysqli_connect($host, $username, $password, $database);

// Cek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, 'utf8');

// Debug: tampilkan pesan sukses (matikan di production)
echo "<!-- Database connected successfully -->";
?>