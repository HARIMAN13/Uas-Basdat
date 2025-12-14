<?php
session_start();

// Cek apakah user sudah login. Jika belum, arahkan kembali ke halaman login.
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

// --- 1. Konfigurasi Koneksi Database ---
$servername = "localhost";
$username_db = "root"; 
$password_db = "";     
$dbname = "toko_baru";

$conn = new mysqli($servername, $username_db, $password_db, $dbname);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// --- 2. Data Master yang Ada di Database ---
// Daftarkan semua views yang tersedia untuk navigasi
$all_views = [
    'v_barang' => 'Daftar Barang Lengkap',
    'v_barang_aktif' => 'Barang Aktif',
    'v_barang_nonaktif' => 'Barang Nonaktif',
    'v_margin_aktif' => 'Margin Barang Aktif',
    'v_margin_penjualan' => 'Margin Penjualan',
    'v_role' => 'Data Role Pengguna',
    'v_satuan' => 'Daftar Satuan',
    'v_satuan_aktif' => 'Satuan Aktif',
    'v_user' => 'Daftar Pengguna',
    'v_vendor' => 'Daftar Vendor',
    'v_vendor_aktif' => 'Vendor Aktif',
];

// --- 3. Fungsi untuk Mengambil Data Ringkasan (diulang agar file lengkap) ---

function getTotalNilaiStok($conn) {
    $sql = "SELECT fn_total_nilai_stok() AS total_nilai_stok";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        return number_format($row['total_nilai_stok'], 2, ',', '.');
    }
    return '0,00';
}

function getTotalLabaPenjualan($conn) {
    $sql = "SELECT fn_total_laba_penjualan() AS total_laba";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        return number_format($row['total_laba'], 2, ',', '.');
    }
    return '0,00';
}

function getTotalBarangAktif($conn) {
    $sql = "SELECT COUNT(id_barang) AS total_barang FROM v_barang_aktif";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        return $row['total_barang'];
    }
    return 0;
}

function getStokTerendah($conn, $limit = 10) { 
    $sql = "
        SELECT 
            b.nama_barang, 
            b.stok, 
            s.nama_satuan 
        FROM barang b
        JOIN satuan s ON b.id_satuan = s.id_satuan
        WHERE b.status = 'Aktif'
        ORDER BY b.stok ASC 
        LIMIT $limit";
    return $conn->query($sql);
}

// Ambil Data yang diperlukan untuk Dasbor
$nilai_stok = getTotalNilaiStok($conn);
$total_laba = getTotalLabaPenjualan($conn);
$barang_aktif = getTotalBarangAktif($conn);
$stok_terendah_result = getStokTerendah($conn, 10);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Toko Baru</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f8f9fa; }
        .header-bar { display: flex; justify-content: space-between; align-items: center; padding: 10px 20px; background-color: #fff; border-bottom: 1px solid #ddd; }
        h2 { margin: 0; }
        
        /* Gaya Kartu Ringkasan */
        .dashboard-container { display: flex; flex-wrap: wrap; gap: 20px; padding: 20px; }
        .card { 
            background: #fff; 
            padding: 20px; 
            border-radius: 8px; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1); 
            min-width: 250px;
            flex: 1;
        }

        /* Gaya Tombol Navigasi Baru */
        .middle-nav { 
            text-align: center; 
            padding: 30px 20px; 
            margin: 20px; 
            background-color: #e9ecef;
            border-radius: 8px;
        }
        .nav-group {
            display: inline-block;
            vertical-align: top;
            margin: 0 10px; /* Kurangi margin untuk menampung lebih banyak */
        }
        .nav-group h3 {
            margin-top: 0;
            color: #343a40;
            border-bottom: 2px solid #343a40;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }
        .nav-button {
            display: block;
            color: white;
            padding: 10px 15px;
            margin-bottom: 8px; /* Kurangi margin bawah */
            border-radius: 4px;
            text-decoration: none;
            transition: background-color 0.3s;
            font-weight: bold;
            font-size: 0.9em; /* Kecilkan font agar muat */
        }
        .nav-button:hover {
            opacity: 0.9;
        }
        
        /* Grup khusus untuk 10 Views */
        .views-group {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        .view-button {
            background-color: #6c757d; /* Warna abu-abu untuk Views */
            color: white;
            padding: 10px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.85em;
            flex: 0 0 calc(20% - 10px); /* 5 tombol per baris */
            min-width: 150px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .view-button:hover {
            background-color: #5a6268;
        }

        /* Gaya Tabel Stok */
        .low-stock-alert { color: red; font-weight: bold; }
        .table-container { padding: 0 20px 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #e9ecef; }
    </style>
</head>
<body>

    <div class="header-bar">
        <h2>Dashboard Toko Baru</h2>
        <div>
            Halo, **<?php echo $_SESSION['nama_lengkap']; ?>**! | 
            <a href="logout.php">Logout</a>
        </div>
    </div>
    
    <div class="dashboard-container">
        
        <div class="card" style="border-left: 5px solid #007bff;">
            <h3>💰 Total Nilai Stok</h3>
            <p>Nilai total persediaan saat ini (HPP)</p>
            <h2 style="color: #007bff;">Rp <?php echo $nilai_stok; ?></h2>
        </div>
        
        <div class="card" style="border-left: 5px solid #28a745;">
            <h3>📈 Total Laba Kotor</h3>
            <p>Total laba kotor dari semua penjualan</p>
            <h2 style="color: #28a745;">Rp <?php echo $total_laba; ?></h2>
        </div>
        
        <div class="card" style="border-left: 5px solid #ffc107;">
            <h3>📦 Barang Aktif</h3>
            <p>Jumlah item barang yang statusnya 'Aktif'</p>
            <h2 style="color: #ffc107;"><?php echo $barang_aktif; ?> Unit</h2>
        </div>
    </div>
    
    <div class="middle-nav">
        <h3>Menu Transaksi & Utama</h3>
        <div class="nav-group">
            <a href="input_barang.php" class="nav-button" style="background-color: #ffc107;">Input Barang Baru</a>
        </div>
        <div class="nav-group">
            <a href="penerimaan_barang.php" class="nav-button" style="background-color: #ffc107;">Penerimaan Stok</a>
        </div>
        <div class="nav-group">
            <a href="penjualan.php" class="nav-button" style="background-color: #dc3545;">Penjualan (Kasir)</a>
        </div>
        <div class="nav-group">
            <a href="retur.php" class="nav-button" style="background-color: #dc3545;">Retur Barang</a>
        </div>
        <div class="nav-group">
            <a href="kartu_stok.php" class="nav-button" style="background-color: #17a2b8;">Kartu Stok</a>
        </div>
        <div class="nav-group">
            <a href="laporan_laba.php" class="nav-button" style="background-color: #17a2b8;">Laba Penjualan</a>
        </div>
        
        
        <h3 style="margin-top: 30px;">Data Master & Laporan Detail (Berdasarkan Views)</h3>
        <div class="views-group">
            <?php 
            foreach ($all_views as $view_key => $view_title) {
                // Semua view akan diarahkan ke data_master.php dengan parameter 'view'
                echo '<a href="data_master.php?master=' . $view_key . '" class="view-button">' . $view_title . '</a>';
            }
            ?>
        </div>
    </div>

    <div class="table-container">
        <h2>⚠️ Peringatan Stok Rendah (Top 10)</h2>
        <?php if ($stok_terendah_result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Barang</th>
                        <th>Stok Saat Ini</th>
                        <th>Satuan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($row = $stok_terendah_result->fetch_assoc()): ?>
                    <tr class="low-stock-alert">
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['nama_barang']; ?></td>
                        <td><?php echo $row['stok']; ?></td>
                        <td><?php echo $row['nama_satuan']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Semua stok barang aman.</p>
        <?php endif; ?>
    </div>

</body>
</html>

<?php
// Tutup koneksi database
$conn->close();
?>