<?php
session_start();
// Amankan halaman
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

$message = '';
$error = '';

// --- PERBAIKAN DI SINI (Mengganti v_barang WHERE status='Aktif' dengan JOIN langsung) ---
$barang_sql = "
    SELECT 
        b.id_barang, 
        b.nama_barang, 
        b.stok, 
        b.harga_jual, 
        s.nama_satuan 
    FROM barang b
    JOIN satuan s ON b.id_satuan = s.id_satuan
    WHERE b.status = 'Aktif'
";
$barang_result = $conn->query($barang_sql);
// ------------------------------------------------------------------------------------------


// --- Logika Penjualan Barang ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tgl = date('Y-m-d'); 
    $id_user = $_SESSION['id_user'];
    $id_barang = (int)$_POST['id_barang'];
    $qty = (int)$_POST['qty'];
    $harga = (float)$_POST['harga']; 

    try {
        // Panggil Stored Procedure sp_penjualan
        $stmt = $conn->prepare("CALL sp_penjualan(?, ?, ?, ?, ?)");
        $stmt->bind_param("siiid", $tgl, $id_user, $id_barang, $qty, $harga);

        if ($stmt->execute()) {
            $message = "Transaksi Penjualan berhasil dicatat! Stok barang ID **#$id_barang** telah dikurangi, dan Kartu Stok diperbarui.";
        } else {
            // Menangkap error dari trigger SQLSTATE '45000'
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
    <title>Input Transaksi Penjualan</title>
    <style>
        /* ... (Styling seperti sebelumnya) ... */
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
            background-color: #dc3545; 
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
        .stok-info { margin-top: -10px; margin-bottom: 10px; font-size: 0.9em; color: #555; }
    </style>
    <script>
        // Skrip sederhana untuk menampilkan stok dan harga jual
        const barangData = {};
        <?php 
            // Reset pointer dan muat data barang ke dalam JavaScript
            $barang_result->data_seek(0);
            while ($row = $barang_result->fetch_assoc()) {
                // Pastikan kolom yang dibutuhkan ada setelah perbaikan kueri
                echo "barangData[{$row['id_barang']}] = {stok: {$row['stok']}, harga: {$row['harga_jual']}, satuan: '{$row['nama_satuan']}'};\n";
            }
        ?>

        function updateBarangInfo() {
            const id_barang = document.getElementById('id_barang').value;
            const stokInfo = document.getElementById('stok_info');
            const hargaInput = document.getElementById('harga');

            if (barangData[id_barang]) {
                const data = barangData[id_barang];
                stokInfo.innerHTML = `Stok Tersedia: **${data.stok}** ${data.satuan}`;
                hargaInput.value = data.harga;
            } else {
                stokInfo.innerHTML = 'Pilih barang untuk melihat stok.';
                hargaInput.value = '';
            }
        }
        
        // Panggil saat halaman dimuat
        window.onload = updateBarangInfo; 
    </script>
</head>
<body>
    <a href="dashboard.php" class="nav-back">&larr; Kembali ke Dashboard</a>

    <div class="container">
        <h2>Input Penjualan Baru</h2>
        
        <?php if ($message): ?>
            <p class="success"><?php echo $message; ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="">
            
            <label for="id_barang">Pilih Barang:</label>
            <select id="id_barang" name="id_barang" required onchange="updateBarangInfo()">
                <option value="">-- Pilih Barang --</option>
                <?php 
                $barang_result->data_seek(0);
                while ($row = $barang_result->fetch_assoc()): ?>
                    <option value="<?php echo $row['id_barang']; ?>">
                        <?php echo htmlspecialchars($row['nama_barang']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <div id="stok_info" class="stok-info">Pilih barang untuk melihat stok.</div>
            
            <label for="qty">Jumlah Dijual (QTY):</label>
            <input type="number" id="qty" name="qty" required min="1">
            
            <label for="harga">Harga Jual per Unit:</label>
            <input type="number" id="harga" name="harga" step="0.01" required min="0" readonly>
            <div class="stok-info">(*Harga diisi otomatis sesuai harga jual di master.)</div>
            
            <input type="submit" value="Catat Transaksi Penjualan">
        </form>
    </div>

</body>
</html>

<?php
$conn->close();
?>