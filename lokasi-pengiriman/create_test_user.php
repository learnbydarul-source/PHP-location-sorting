<?php
require_once 'config/database.php';

// Buat user test baru
$username = 'test';
$plain_password = 'test123';
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

$query = "INSERT INTO users (username, password, nama_lengkap, role, status) 
          VALUES ('$username', '$hashed_password', 'Test User', 'staff', 'active')";

if (mysqli_query($conn, $query)) {
    echo "User test berhasil dibuat!<br>";
    echo "Username: test<br>";
    echo "Password: test123<br>";
    echo '<a href="login.php">Login sekarang</a>';
} else {
    echo "Error: " . mysqli_error($conn);
}
?>