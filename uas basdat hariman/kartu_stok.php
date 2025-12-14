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

$selected_barang_id = null;
$kartu_stok_result = null;
$barang_detail = null;

// 1. Ambil daftar semua barang yang aktif untuk dropdown
$barang_list_sql = "
    SELECT 
        b.id_barang, 
        b.nama_barang, 
        b.stok, 
        s.nama_satuan 
    FROM barang b
    JOIN satuan s ON b.id_satuan = s.id_satuan
    WHERE b.status = 'Aktif'
    ORDER BY b.nama_barang ASC
";
$barang_list_result = $conn->query($barang_list_sql);

// 2. Logika Mengambil Data Kartu Stok
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_barang'])) {
    $selected_barang_id = (int)$_POST['id_barang'];

    // Ambil detail barang yang dipilih
    $stmt_detail = $conn->prepare("
        SELECT b.nama_barang, b.stok, s.nama_satuan 
        FROM barang b 
        JOIN satuan s ON b.id_satuan = s.id_satuan
        WHERE b.id_barang = ?
    ");
    $stmt_detail->bind_param("i", $selected_barang_id);
    $stmt_detail->execute();
    $barang_detail_result = $stmt_detail->get_result();
    $barang_detail = $barang_detail_result->fetch_assoc();
    $stmt_detail->close();

    // Ambil semua mutasi stok untuk barang yang dipilih
    $stmt_kartu = $conn->prepare("
        SELECT 
            tanggal, 
            keterangan, 
            masuk, 
            keluar, 
            saldo
        FROM kartu_stok
        WHERE id_barang = ?
        ORDER BY tanggal ASC, id_kartu ASC
    ");
    $stmt_kartu->bind_param("i", $selected_barang_id);
    $stmt_kartu->execute();
    $kartu_stok_result = $stmt_kartu->get_result();
    $stmt_kartu->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kartu Stok</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background-color: #f8f9fa; }
        .container { max-width: 900px; margin: auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        h2 { border-bottom: 2px solid #ccc; padding-bottom: 10px; margin-bottom: 20px; }
        select { 
            padding: 10px; 
            margin-right: 15px;
            border: 1px solid #ccc; 
            border-radius: 4px; 
        }
        input[type="submit"] { 
            background-color: #17a2b8; 
            color: white; 
            padding: 10px 15px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-weight: bold;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #e9ecef; }
        .nav-back { display: block; margin-bottom: 20px; color: #007bff; text-decoration: none; }
        .detail-box { 
            background-color: #f2f9ff; 
            padding: 15px; 
            border: 1px solid #b3d7ff; 
            border-radius: 4px; 
            margin-bottom: 20px; 
        }
    </style>
</head>
<body>
    <a href="dashboard.php" class="nav-back">&larr; Kembali ke Dashboard</a>

    <div class="container">
        <h2>Laporan Kartu Stok Barang</h2>
        
        <form method="POST" action="">
            <label for="id_barang">Pilih Barang:</label>
            <select id="id_barang" name="id_barang" required>
                <option value="">-- Pilih Barang --</option>
                <?php $current_selected = 0; // Inisialisasi
                if ($barang_detail) $current_selected = $selected_barang_id;
                
                $barang_list_result->data_seek(0); // Reset pointer
                while ($row = $barang_list_result->fetch_assoc()): ?>
                    <option value="<?php echo $row['id_barang']; ?>"
                        <?php echo ($row['id_barang'] == $current_selected) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($row['nama_barang']); ?> (Stok Saat Ini: <?php echo $row['stok']; ?>)
                    </option>
                <?php endwhile; ?>
            </select>
            
            <input type="submit" value="Lihat Kartu Stok">
        </form>

        <?php if ($barang_detail): ?>
            <div class="detail-box" style="margin-top: 25px;">
                <h4>Kartu Stok untuk: **<?php echo htmlspecialchars($barang_detail['nama_barang']); ?>**</h4>
                <p>Stok Akhir Saat Ini: **<?php echo $barang_detail['stok']; ?>** <?php echo htmlspecialchars($barang_detail['nama_satuan']); ?></p>
            </div>

            <?php if ($kartu_stok_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Saldo Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $kartu_stok_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['tanggal']; ?></td>
                                <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                                <td style="color: green; font-weight: bold;"><?php echo ($row['masuk'] > 0) ? $row['masuk'] : '-'; ?></td>
                                <td style="color: red; font-weight: bold;"><?php echo ($row['keluar'] > 0) ? $row['keluar'] : '-'; ?></td>
                                <td><?php echo $row['saldo']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Tidak ada riwayat pergerakan stok (Kartu Stok) untuk barang ini.</p>
            <?php endif; ?>
        <?php endif; ?>

    </div>

</body>
</html>