<?php
/**
 * Fungsi-fungsi helper untuk aplikasi
 */

/**
 * Generate ID Penerima otomatis
 */
function generateIDPenerima($conn, $prefix = null) {
    if (!$prefix) {
        $prefix = date('Y');
    }
    
    $query = "SELECT MAX(CAST(SUBSTRING(id_penerima, 5) AS UNSIGNED)) as max_id 
              FROM pengiriman 
              WHERE id_penerima LIKE '$prefix%'";
    
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    $next_id = ($row['max_id'] ?? 0) + 1;
    return $prefix . "JI" . str_pad($next_id, 4, '0', STR_PAD_LEFT);
}

/**
 * Format tanggal Indonesia
 */
function formatTanggalIndonesia($date) {
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    $tanggal = date('j', strtotime($date));
    $bulan_ini = $bulan[(int)date('n', strtotime($date))];
    $tahun = date('Y', strtotime($date));
    
    return $tanggal . ' ' . $bulan_ini . ' ' . $tahun;
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status) {
    $colors = [
        'pending' => 'danger',
        'proses' => 'warning',
        'selesai' => 'success'
    ];
    
    $color = $colors[$status] ?? 'secondary';
    return '<span class="status-badge ' . $status . '">' . ucfirst($status) . '</span>';
}

/**
 * Validate No Resi format
 */
function validateNoResi($no_resi) {
    $pattern = '/^Resi\d{4}[A-Z]{2,3}\d{4,5}$/';
    return preg_match($pattern, $no_resi);
}
/**
 * Fungsi-fungsi helper untuk aplikasi
 */

/**
 * Cek apakah user sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Redirect jika belum login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Cek role user
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] == $role;
}

/**
 * Redirect jika tidak punya akses
 */
function requireRole($role) {
    requireLogin();
    
    if (!hasRole($role)) {
        header("Location: index.php");
        exit();
    }
}

/**
 * Get user info
 */
function getUserInfo($conn, $user_id) {
    $query = "SELECT * FROM users WHERE id = '$user_id'";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) == 1) {
        return mysqli_fetch_assoc($result);
    }
    
    return null;
}

/**
 * Log activity
 */
function logActivity($conn, $user_id, $action, $description = '') {
    $query = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
              VALUES ('$user_id', '$action', '$description', 
              '{$_SERVER['REMOTE_ADDR']}', '{$_SERVER['HTTP_USER_AGENT']}')";
    
    return mysqli_query($conn, $query);
}

// Fungsi-fungsi yang sudah ada sebelumnya...
// ... [fungsi-fungsi yang sudah ada]
?>
