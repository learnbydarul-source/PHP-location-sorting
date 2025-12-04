<?php
require_once 'config/database.php';

$username = 'admin123';
$input_password = 'admin123';

// Cari user
$query = "SELECT * FROM users WHERE username = '$username' LIMIT 1";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    
    echo "Username: " . $user['username'] . "<br>";
    echo "Password hash di DB: " . $user['password'] . "<br>";
    echo "Input password: " . $input_password . "<br>";
    
    if (password_verify($input_password, $user['password'])) {
        echo "<span style='color: green;'>✓ Password COCOK!</span>";
    } else {
        echo "<span style='color: red;'>✗ Password TIDAK cocok!</span>";
        
        // Coba hash ulang
        $new_hash = password_hash($input_password, PASSWORD_DEFAULT);
        echo "<br><br>Hash baru untuk '$input_password':<br>";
        echo $new_hash;
        
        // Update password
        $update = "UPDATE users SET password = '$new_hash' WHERE username = '$username'";
        if (mysqli_query($conn, $update)) {
            echo "<br><span style='color: green;'>✓ Password diupdate!</span>";
        }
    }
} else {
    echo "User tidak ditemukan!";
}
?>