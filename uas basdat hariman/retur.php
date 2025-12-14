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

$message = '';
$error = '';

// 1. Ambil data Penerimaan yang sudah dilakukan (untuk di-retur)
$penerimaan_sql = "
    SELECT 
        pr.id_penerimaan, 
        pr.tgl_penerimaan, 
        v.nama_vendor,
        p.id_pengadaan
    FROM penerimaan pr
    JOIN pengadaan p ON pr.id_pengadaan = p.id_pengadaan
    JOIN vendor v ON p.id_vendor = v.id_vendor
    -- Boleh ditambahkan LEFT JOIN retur untuk mengecek apakah sudah di retur
    ORDER BY pr.tgl_penerimaan DESC";
$penerimaan_result = $conn->query($penerimaan_sql);

// 2. Ambil data barang yang aktif
$barang_sql = "
    SELECT 
        b.id_barang, 
        b.nama_barang, 
        b.stok, 
        s.nama_satuan 
    FROM barang b
    JOIN satuan s ON b.id_satuan = s.id_satuan
    WHERE b.status = 'Aktif'
";
$barang_result = $conn->query($barang_sql);


// --- Logika Retur Barang ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_penerimaan = (int)$_POST['id_penerimaan'];
    $tgl = date('Y-m-d'); // Tanggal Retur hari ini
    $id_user = $_SESSION['id_user'];
    $id_barang = (int)$_POST['id_barang']; 
    $qty = (int)$_POST['qty'];

    // PERHATIAN: Dalam sistem nyata, perlu validasi apakah QTY retur tidak melebihi QTY yang diterima
    
    try {
        // Panggil Stored Procedure sp_retur
        // CALL sp_retur(p_id_penerimaan, p_tgl, p_id_user, p_id_barang, p_qty)
        $stmt = $conn->prepare("CALL sp_retur(?, ?, ?, ?, ?)");
        
        // Bind parameter: (i: integer, s: string/date, i: integer, i: integer, i: integer)
        $stmt->bind_param("isiii", $id_penerimaan, $tgl, $id_user, $id_barang, $qty);

        if ($stmt->execute()) {
            $message = "Retur barang sejumlah **$qty** untuk Penerimaan ID **#$id_penerimaan** berhasil dicatat. Stok barang telah dikurangi, dan Kartu Stok diperbarui.";
        } else {
            // Menangkap error jika ada masalah dari database
            throw new Exception("Transaksi Gagal: " . $stmt->error);
        }

        $stmt->close();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Retur Barang</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background-color: #f8f9fa; }
        .container { max-width: 600px; margin: auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        h2 { border-bottom: 2px solid #ccc; padding-bottom: 10px; margin-bottom: 20px; }
        input[type="number"], select { 
            width: 100%; 
            padding: 10px; 
            margin: 8px 0 15px 0; 
            display: inline-block; 
            border: 1px solid #ccc; 
            border-radius: 4px; 
            box-sizing: border-box; 
        }
        input[type="submit"] { 
            background-color: #dc3545; /* Merah untuk menunjukkan pengurangan stok/keluar */
            color: white; 
            padding: 12px 20px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-size: 16px;
            float: right;
            font-weight: bold;
        }
        input[type="submit"]:hover { background-color: #c82333; }
        .success { color: green; font-weight: bold; padding: 10px; background-color: #e6ffe6; border: 1px solid #00cc00; border-radius: 4px; margin-bottom: 15px; }
        .error { color: red; font-weight: bold; padding: 10px; background-color: #ffe6e6; border: 1px solid #ff0000; border-radius: 4px; margin-bottom: 15px; }
        .nav-back { display: block; margin-bottom: 20px; color: #007bff; text-decoration: none; }
        .info { font-size: 0.9em; color: #555; }
    </style>
</head>
<body>
    <a href="dashboard.php" class="nav-back">&larr; Kembali ke Dashboard</a>

    <div class="container">
        <h2>Input Retur Barang ke Vendor</h2>
        
        <?php if ($message): ?>
            <p class="success"><?php echo $message; ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="">
            
            <label for="id_penerimaan">Pilih Penerimaan Asal Retur:</label>
            <select id="id_penerimaan" name="id_penerimaan" required>
                <option value="">-- Pilih Nomor Penerimaan --</option>
                <?php while ($row = $penerimaan_result->fetch_assoc()): ?>
                    <option value="<?php echo $row['id_penerimaan']; ?>">
                        #<?php echo $row['id_penerimaan']; ?> (Tgl: <?php echo $row['tgl_penerimaan']; ?>) - Vendor: <?php echo htmlspecialchars($row['nama_vendor']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <p class="info">Pilih dokumen Penerimaan yang barangnya akan diretur.</p>
            
            <label for="id_barang">Barang yang Diretur:</label>
            <select id="id_barang" name="id_barang" required>
                <option value="">-- Pilih Barang --</option>
                <?php while ($row = $barang_result->fetch_assoc()): ?>
                    <option value="<?php echo $row['id_barang']; ?>">
                        <?php echo htmlspecialchars($row['nama_barang']); ?> (Stok: <?php echo $row['stok']; ?> <?php echo $row['nama_satuan']; ?>)
                    </option>
                <?php endwhile; ?>
            </select>
            
            <label for="qty">Jumlah Retur (QTY):</label>
            <input type="number" id="qty" name="qty" required min="1">
            <p class="info">Jumlah ini akan mengurangi stok di gudang Anda.</p>
            
            <input type="submit" value="Catat Retur Barang">
        </form>
    </div>

</body>
</html>

<?php
$conn->close();
?>