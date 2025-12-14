<?php
session_start();
// Amankan halaman
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

// --- Konfigurasi Koneksi Database ---
$servername = "localhost";
$username_db = "root"; // Ganti jika perlu
$password_db = "";     // Ganti jika perlu
$dbname = "toko_baru";
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// --- 1. Ambil Total Laba Kotor Keseluruhan ---
function getTotalLabaPenjualan($conn) {
    $sql = "SELECT fn_total_laba_penjualan() AS total_laba";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        return $row['total_laba'];
    }
    return 0;
}
$total_laba_kotor = getTotalLabaPenjualan($conn);

// --- 2. Ambil Detail Laba per Item Penjualan dari View v_margin_penjualan ---
// View ini menghitung (harga jual di detail penjualan - harga beli di master barang) * qty
$detail_laba_sql = "
    SELECT 
        dp.id_detail_penjualan, 
        b.nama_barang, 
        p.tgl_penjualan, 
        dp.qty, 
        dp.harga AS harga_jual,
        b.harga_beli,
        (dp.harga - b.harga_beli) AS laba_unit,
        ((dp.harga - b.harga_beli) * dp.qty) AS laba_total_item
    FROM detail_penjualan dp
    JOIN penjualan p ON dp.id_penjualan = p.id_penjualan
    JOIN barang b ON dp.id_barang = b.id_barang
    ORDER BY p.tgl_penjualan DESC, dp.id_detail_penjualan DESC
";
// CATATAN: Karena v_margin_penjualan tidak memuat tgl_penjualan, kita JOIN manual untuk kelengkapan laporan.

$detail_laba_result = $conn->query($detail_laba_sql);

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Laba Penjualan</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background-color: #f8f9fa; }
        .container { max-width: 1000px; margin: auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        h2 { border-bottom: 2px solid #17a2b8; padding-bottom: 10px; margin-bottom: 20px; color: #17a2b8; }
        .nav-back { display: block; margin-bottom: 20px; color: #007bff; text-decoration: none; }
        
        /* Box Laba Total */
        .laba-box {
            background-color: #e6ffe6; 
            padding: 20px; 
            border: 2px solid #28a745; 
            border-radius: 6px; 
            text-align: center;
            margin-bottom: 30px;
        }
        .laba-box h4 { margin: 0; color: #28a745; }
        .laba-box h1 { margin-top: 10px; font-size: 2.5em; color: #28a745; }

        /* Tabel Detail */
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 0.9em; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; }
        .text-right { text-align: right; }
        .profit { color: green; font-weight: bold; }
        .loss { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <a href="dashboard.php" class="nav-back">&larr; Kembali ke Dashboard</a>

    <div class="container">
        <h2>Laporan Analisis Laba Kotor Penjualan</h2>

        <div class="laba-box">
            <h4>TOTAL LABA KOTOR KESELURUHAN</h4>
            <h1>Rp <?php echo number_format($total_laba_kotor, 2, ',', '.'); ?></h1>
        </div>
        
        <h3>Detail Laba per Item Penjualan</h3>
        
        <?php if ($detail_laba_result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID Detail</th>
                        <th>Tanggal Jual</th>
                        <th>Nama Barang</th>
                        <th class="text-right">Hrg Beli (HPP)</th>
                        <th class="text-right">Hrg Jual</th>
                        <th class="text-right">QTY</th>
                        <th class="text-right">Laba/Unit</th>
                        <th class="text-right">Total Laba Item</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $detail_laba_result->fetch_assoc()): ?>
                        <?php 
                            $laba_total_item = $row['laba_total_item'];
                            $class_color = ($laba_total_item >= 0) ? 'profit' : 'loss';
                        ?>
                        <tr>
                            <td><?php echo $row['id_detail_penjualan']; ?></td>
                            <td><?php echo $row['tgl_penjualan']; ?></td>
                            <td><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                            <td class="text-right">Rp <?php echo number_format($row['harga_beli'], 2, ',', '.'); ?></td>
                            <td class="text-right">Rp <?php echo number_format($row['harga_jual'], 2, ',', '.'); ?></td>
                            <td class="text-right"><?php echo $row['qty']; ?></td>
                            <td class="text-right <?php echo $class_color; ?>">Rp <?php echo number_format($row['laba_unit'], 2, ',', '.'); ?></td>
                            <td class="text-right <?php echo $class_color; ?>">Rp <?php echo number_format($laba_total_item, 2, ',', '.'); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Belum ada data detail penjualan yang tersedia untuk dihitung labanya.</p>
        <?php endif; ?>

    </div>

</body>
</html>