<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

// --- Konfigurasi Koneksi Database ---
$servername = "localhost";
$username_db = "root"; 
$password_db = "";     
$dbname = "toko_baru";
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// --- Logika Menentukan View yang Ditampilkan ---

// Daftar Master Utama yang memiliki tombol navigasi
$master_nav = [
    'v_barang' => 'Data Barang',
    'v_satuan' => 'Data Satuan',
    'v_vendor' => 'Data Vendor',
];

// Menentukan master yang saat ini aktif (default ke 'v_barang')
$current_master_key = isset($_GET['master']) ? $_GET['master'] : 'v_barang';

// Logika Toggle untuk Barang Aktif/Nonaktif (Hanya berlaku jika master='v_barang')
$status_key = isset($_GET['status']) ? strtolower($_GET['status']) : 'aktif'; // default 'aktif'
$view_name_for_query = $current_master_key;
$page_title = 'Data Master';
$error = '';


// --- 1. Tentukan Query Berdasarkan Master yang Dipilih ---
$data = [];
$columns = [];

if ($current_master_key == 'v_barang') {
    // Jika master adalah BARANG, kita harus membuat kueri JOIN manual 
    // agar kolom nama_satuan muncul di kedua status (Aktif/Nonaktif)
    
    $where_clause = ($status_key == 'nonaktif') ? "WHERE b.status = 'Nonaktif'" : "WHERE b.status = 'Aktif'";
    $page_title = "Data Barang " . (($status_key == 'nonaktif') ? 'Nonaktif' : 'Aktif');

    $sql = "
        SELECT 
            b.id_barang, 
            b.nama_barang, 
            s.nama_satuan, 
            b.stok, 
            b.harga_beli, 
            b.harga_jual, 
            (b.harga_jual - b.harga_beli) AS laba_per_unit,
            b.status
        FROM barang b
        JOIN satuan s ON b.id_satuan = s.id_satuan
        $where_clause
        ORDER BY b.id_barang ASC
    ";

} elseif ($current_master_key == 'v_satuan') {
    $page_title = 'Data Satuan';
    $sql = "SELECT * FROM v_satuan";
} elseif ($current_master_key == 'v_vendor') {
    $page_title = 'Data Vendor';
    $sql = "SELECT * FROM v_vendor";
} else {
    // Jika user mengklik view lain dari dashboard (misal v_margin_penjualan)
    // Kita gunakan nama view dari parameter master. Tambahkan pengamanan untuk SQL Injection
    $safe_view_name = $conn->real_escape_string($current_master_key);
    $page_title = str_replace(['v_', '_'], ['View ', ' '], $current_master_key);
    $sql = "SELECT * FROM `$safe_view_name`";
}


// --- 2. Eksekusi Kueri dan Ambil Data ---
if (isset($sql)) {
    $result = $conn->query($sql);

    if ($result) {
        if ($result->num_rows > 0) {
            // Ambil nama kolom
            $finfo = $result->fetch_fields();
            foreach ($finfo as $val) {
                $columns[] = $val->name;
            }
            // Ambil data baris
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
    } else {
        $error = "Gagal mengambil data dari database: " . $conn->error;
    }
} else {
    $error = "Parameter Master tidak valid.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background-color: #f8f9fa; }
        .nav-master a { margin-right: 15px; text-decoration: none; padding: 8px 15px; border: 1px solid #ccc; border-radius: 4px; color: #333; }
        .nav-master a.active { background-color: #007bff; color: white; border-color: #007bff; }
        .content-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #ddd; padding-bottom: 10px; }
        .content-title { font-size: 1.5em; margin: 0; }

        /* Gaya Toggle Switch */
        .toggle-container { display: flex; align-items: center; }
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        input:checked + .slider { background-color: #2196F3; }
        input:checked + .slider:before { transform: translateX(26px); }
        .toggle-label { margin-left: 10px; font-weight: bold; color: #555; }

        /* Tabel Gaya */
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; text-transform: capitalize; }
        .status-aktif { color: green; font-weight: bold; }
        .status-nonaktif { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <a href="dashboard.php">← Kembali ke Dashboard</a>

    <div style="margin-top: 20px;">
        <h2>Navigasi Master</h2>
        <div class="nav-master">
            <?php 
            // Tampilkan tombol navigasi utama (Barang, Satuan, Vendor)
            foreach ($master_nav as $key => $title) {
                $active = ($key == $current_master_key) ? 'active' : '';
                echo '<a href="?master=' . $key . '" class="' . $active . '">' . $title . '</a>';
            }
            ?>
        </div>
    </div>

    <div class="content-header">
        <h1 class="content-title"><?php echo $page_title; ?></h1>
        
        <?php if ($current_master_key == 'v_barang'): ?>
            <div class="toggle-container">
                <span class="toggle-label">Barang Nonaktif</span>
                <label class="toggle-switch">
                    <input type="checkbox" id="statusToggle" 
                        <?php echo ($status_key == 'aktif') ? 'checked' : ''; ?> 
                        onchange="toggleStatus()">
                    <span class="slider"></span>
                </label>
                <span class="toggle-label">Barang Aktif</span>
            </div>
        <?php endif; ?>
    </div>

    <div class="container">
        <?php if (isset($error) && $error): ?>
            <p style="color: red;"><?php echo $error; ?></p>
        <?php elseif (empty($data)): ?>
            <p>Tidak ada data ditemukan dalam tampilan ini.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <?php foreach ($columns as $col): ?>
                            <th><?php echo str_replace(['_'], ' ', $col); ?></th>
                        <?php endforeach; ?>
                        </tr>
                </thead>
                <tbody>
                    <?php foreach ($data as $row): ?>
                        <tr>
                            <?php foreach ($columns as $col): ?>
                                <?php 
                                    $cell_content = $row[$col];
                                    $cell_class = '';
                                    
                                    // Beri warna pada kolom status
                                    if ($current_master_key == 'v_barang' && $col == 'status') {
                                        $cell_class = ($cell_content == 'Aktif') ? 'status-aktif' : 'status-nonaktif';
                                    }
                                ?>
                                <td class="<?php echo $cell_class; ?>"><?php echo $cell_content; ?></td>
                            <?php endforeach; ?>
                            </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <script>
        function toggleStatus() {
            const isChecked = document.getElementById('statusToggle').checked;
            let status = isChecked ? 'aktif' : 'nonaktif';
            
            // Dapatkan URL saat ini dan hapus parameter status yang lama
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.delete('status');
            
            // Tambahkan parameter status baru
            currentUrl.searchParams.set('status', status);
            
            // Pastikan parameter master=v_barang tetap ada
            if (!currentUrl.searchParams.has('master')) {
                 currentUrl.searchParams.set('master', 'v_barang');
            }
            
            // Redirect ke URL baru
            window.location.href = currentUrl.toString();
        }
    </script>

</body>
</html>