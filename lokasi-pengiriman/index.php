<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect ke login jika belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Set timezone ke WIB
date_default_timezone_set('Asia/Jakarta');

// Debug mode (matikan di production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ambil data pengiriman
$query = "SELECT * FROM pengiriman ORDER BY tanggal DESC";
$result = mysqli_query($conn, $query);

// Inisialisasi variabel error
$error = '';

// Tangani form tambah data
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $no_resi = mysqli_real_escape_string($conn, $_POST['no_resi']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $gudang = mysqli_real_escape_string($conn, $_POST['gudang']);
    
    // **FIX 1: Validasi input kosong**
    if (empty($no_resi) || empty($lokasi) || empty($gudang)) {
        $error = "Semua field harus diisi!";
    } else {
        // **FIX 2: CEK DUPLIKASI NO RESI dengan cara yang lebih baik**
        $cek_duplikat = "SELECT id FROM pengiriman WHERE no_resi = '$no_resi'";
        $result_cek = mysqli_query($conn, $cek_duplikat);
        
        if (!$result_cek) {
            $error = "Error checking duplicate: " . mysqli_error($conn);
        } elseif (mysqli_num_rows($result_cek) > 0) {
            $error = "Error: Nomor Resi <strong>'$no_resi'</strong> sudah ada dalam database!";
        } else {
            // **FIX 3: GENERATE ID PENERIMA YANG UNIK**
            $prefix = date('Y');
            
            // Cari ID maksimum untuk tahun ini
            $query_id = "SELECT MAX(CAST(SUBSTRING(id_penerima, 5) AS UNSIGNED)) as max_id 
                        FROM pengiriman WHERE id_penerima LIKE '$prefix%'";
            $result_id = mysqli_query($conn, $query_id);
            
            if ($result_id && mysqli_num_rows($result_id) > 0) {
                $row = mysqli_fetch_assoc($result_id);
                $next_id = ($row['max_id'] ?? 0) + 1;
            } else {
                $next_id = 1;
            }
            
            // Format: YYYYJIXXXX
            $id_penerima = $prefix . "JI" . str_pad($next_id, 4, '0', STR_PAD_LEFT);
            
            // **FIX 4: DOUBLE CHECK ID PENERIMA TIDAK DUPLIKAT**
            $counter = 0;
            while (true) {
                $check_id_query = "SELECT id FROM pengiriman WHERE id_penerima = '$id_penerima'";
                $check_id_result = mysqli_query($conn, $check_id_query);
                
                if (mysqli_num_rows($check_id_result) == 0) {
                    // ID unik, keluar dari loop
                    break;
                }
                
                // Jika duplikat, increment dan coba lagi
                $next_id++;
                $id_penerima = $prefix . "JI" . str_pad($next_id, 4, '0', STR_PAD_LEFT);
                $counter++;
                
                if ($counter > 100) {
                    // Emergency fallback: gunakan timestamp
                    $id_penerima = $prefix . "JI" . date('His');
                    break;
                }
            }
            
            // **FIX 5: INSERT dengan try-catch untuk error handling**
            $query_insert = "INSERT INTO pengiriman (no_resi, lokasi_penerima, id_penerima, gudang, status) 
                            VALUES ('$no_resi', '$lokasi', '$id_penerima', '$gudang', 'pending')";
            
            try {
                if (mysqli_query($conn, $query_insert)) {
                    $_SESSION['success'] = "Data berhasil ditambahkan! (ID: $id_penerima)";
                    header("Location: index.php");
                    exit();
                } else {
                    throw new Exception(mysqli_error($conn));
                }
            } catch (Exception $e) {
                $error = "Gagal menambahkan data: " . $e->getMessage();
            }
        }
    }
}

// Hitung statistik
$query_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'proses' THEN 1 ELSE 0 END) as proses,
    SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai
    FROM pengiriman";
$stats_result = mysqli_query($conn, $query_stats);
$stats = $stats_result ? mysqli_fetch_assoc($stats_result) : ['total' => 0, 'pending' => 0, 'proses' => 0, 'selesai' => 0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Lang - Location Sorting Site</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Additional styles for better UX */
        .text-center {
            text-align: center;
        }
        
        .loading {
            display: none;
            color: #667eea;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="header-info">
            <div class="date-time">
                <h2>Today, <?php echo date('F j'); ?></h2>
                <p><?php echo date('g:i A'); ?></p>
                <?php if (isset($_SESSION['role'])): ?>
                    <small>Role: <?php echo htmlspecialchars($_SESSION['role']); ?></small>
                <?php endif; ?>
            </div>
            <div class="welcome">
                <h1>Hallo <?php echo isset($_SESSION['nama_lengkap']) ? htmlspecialchars($_SESSION['nama_lengkap']) : 'Admin'; ?>!</h1>
                <p>Welcome to E-Lang Location Sorting System</p>
            </div>
           
        </div>
        
        <!-- Statistics Cards -->
        
        
        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i>
                <?php 
                    echo $_SESSION['success']; 
                    unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i>
                <?php 
                    echo $_SESSION['error']; 
                    unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>
        
        <div class="main-content">
            <div class="table-container">
                <div class="table-header">
                    <h2><i class="fas fa-list"></i> Daftar Pengiriman</h2>
                    <div class="table-actions">
                        <button class="btn-refresh" onclick="location.reload()">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-check"></i></th>
                                <th>No Resi</th>
                                <th>Lokasi Penerima</th>
                                <th>ID Penerima</th>
                                <th>Gudang</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><i class="fas fa-check-circle success-icon"></i></td>
                                        <td><?php echo htmlspecialchars($row['no_resi']); ?></td>
                                        <td><?php echo htmlspecialchars($row['lokasi_penerima']); ?></td>
                                        <td><?php echo htmlspecialchars($row['id_penerima']); ?></td>
                                        <td><span class="gudang-badge"><?php echo htmlspecialchars($row['gudang']); ?></span></td>
                                        <td>
                                            <span class="status-badge <?php echo $row['status']; ?>">
                                                <?php echo ucfirst($row['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn-edit" onclick="editData(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-delete" onclick="deleteData(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">Tidak ada data pengiriman</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="form-container">
                <h2><i class="fas fa-plus-circle"></i> Tambah Data Lokasi</h2>
                <form method="POST" action="" class="add-form" id="addForm">
                    <div class="form-group">
                        <label for="no_resi"><i class="fas fa-barcode"></i> No Resi</label>
                        <input type="text" id="no_resi" name="no_resi" required 
                               placeholder="Contoh: Resi2025JI20001" 
                               pattern="Resi\d{4}[A-Z]{2}\d{4,5}"
                               oninput="checkResiAvailability(this.value)">
                        <small>Format: ResiYYYYJJNNNNN</small>
                        <div id="resi-status" class="loading"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="lokasi"><i class="fas fa-map-marker-alt"></i> Pilih Lokasi</label>
                        <select id="lokasi" name="lokasi" required onchange="updateGudang()">
                            <option value="">-- Pilih Lokasi --</option>
                            <option value="Bandung">Bandung</option>
                            <option value="Medan">Medan</option>
                            <option value="Semarang">Semarang</option>
                            <option value="Jakarta">Jakarta</option>
                            <option value="Surabaya">Surabaya</option>
                            <option value="Bali">Bali</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="gudang"><i class="fas fa-warehouse"></i> Gudang</label>
                        <select id="gudang" name="gudang" required>
                            <option value="">-- Pilih Gudang --</option>
                            <option value="Gudang A">Gudang A</option>
                            <option value="Gudang B">Gudang B</option>
                            <option value="Gudang C">Gudang C</option>
                            <option value="Gudang D">Gudang D</option>
                            <option value="Gudang E">Gudang E</option>
                            <option value="Gudang F">Gudang F</option>
                            <option value="Gudang G">Gudang G</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="tambah" class="btn-submit" id="submitBtn">
                        <i class="fas fa-plus"></i> Tambah Data
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script src="js/script.js"></script>
    <script>
        // Fungsi untuk check ketersediaan No Resi
        
        
        // Fungsi untuk auto-set gudang berdasarkan lokasi
        function updateGudang() {
            const lokasi = document.getElementById('lokasi').value;
            const gudangSelect = document.getElementById('gudang');
            
            const mapping = {
                'Bandung': 'Gudang A',
                'Medan': 'Gudang F',
                'Semarang': 'Gudang G',
                'Jakarta': 'Gudang B',
                'Surabaya': 'Gudang C',
                'Bali': 'Gudang E'
            };
            
            if (lokasi && mapping[lokasi]) {
                gudangSelect.value = mapping[lokasi];
            }
        }
        
        // Auto-generate No Resi berdasarkan lokasi
        function generateNoResi() {
            const lokasiSelect = document.getElementById('lokasi');
            const noResiInput = document.getElementById('no_resi');
            
            if (lokasiSelect.value && !noResiInput.value) {
                const lokasi = lokasiSelect.value;
                const tahun = new Date().getFullYear();
                
                // Mapping lokasi ke kode
                const kodeMapping = {
                    'Bandung': 'BDG',
                    'Medan': 'MDN',
                    'Semarang': 'SMG',
                    'Jakarta': 'JKT',
                    'Surabaya': 'SBY',
                    'Bali': 'BLI'
                };
                
                const kodeLokasi = kodeMapping[lokasi] || 'JI';
                
                // AJAX untuk mendapatkan nomor berikutnya
                fetch('get_next_resi.php?lokasi=' + encodeURIComponent(kodeLokasi) + '&tahun=' + tahun)
                    .then(response => response.text())
                    .then(nextNum => {
                        noResiInput.value = 'Resi' + tahun + kodeLokasi + nextNum;
                        checkResiAvailability(noResiInput.value);
                    });
            }
        }
        
        // Panggil generateNoResi saat lokasi berubah
        document.getElementById('lokasi').addEventListener('change', generateNoResi);
    </script>
</body>
</html>