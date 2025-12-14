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

// 1. Ambil data Pengadaan yang BELUM ADA di tabel Penerimaan
// Tujuannya adalah memastikan setiap pengadaan hanya bisa diterima sekali.
$pengadaan_sql = "SELECT p.id_pengadaan, p.tgl_pengadaan, v.nama_vendor 
                  FROM pengadaan p 
                  JOIN vendor v ON p.id_vendor = v.id_vendor 
                  LEFT JOIN penerimaan pr ON p.id_pengadaan = pr.id_pengadaan
                  WHERE pr.id_penerimaan IS NULL 
                  ORDER BY p.tgl_pengadaan DESC";
$pengadaan_result = $conn->query($pengadaan_sql);

// 2. Ambil data barang (Hanya untuk contoh sederhana. Seharusnya diambil dari detail_pengadaan)
$barang_result = $conn->query("SELECT id_barang, nama_barang FROM barang WHERE status = 'Aktif'");


// --- Logika Penerimaan Barang ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pengadaan = (int)$_POST['id_pengadaan'];
    $tgl = date('Y-m-d'); // Tanggal Penerimaan hari ini
    $id_user = $_SESSION['id_user'];
    $id_barang = (int)$_POST['id_barang']; // Ambil dari Detail Pengadaan yang sesuai
    $qty = (int)$_POST['qty'];

    // Panggil Stored Procedure sp_penerimaan
    // CALL sp_penerimaan(p_id_pengadaan, p_tgl, p_id_user, p_id_barang, p_qty)
    // PERHATIAN: Implementasi nyata harus memproses SEMUA item dari detail_pengadaan.
    $stmt = $conn->prepare("CALL sp_penerimaan(?, ?, ?, ?, ?)");
    
    // Bind parameter: (i: integer, s: string/date, i: integer, i: integer, i: integer)
    $stmt->bind_param("isiii", $id_pengadaan, $tgl, $id_user, $id_barang, $qty);

    if ($stmt->execute()) {
        $message = "Penerimaan barang dari Pengadaan ID **#$id_pengadaan** sejumlah **$qty** berhasil diproses. Stok dan Kartu Stok telah diperbarui.";
    } else {
        $error = "Gagal memproses penerimaan: " . $stmt->error;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Penerimaan Barang</title>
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
            background-color: #ffc107; 
            color: #333; 
            padding: 12px 20px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-size: 16px;
            float: right;
            font-weight: bold;
        }
        input[type="submit"]:hover { background-color: #e0a800; }
        .success { color: green; font-weight: bold; padding: 10px; background-color: #e6ffe6; border: 1px solid #00cc00; border-radius: 4px; margin-bottom: 15px; }
        .error { color: red; font-weight: bold; padding: 10px; background-color: #ffe6e6; border: 1px solid #ff0000; border-radius: 4px; margin-bottom: 15px; }
        .nav-back { display: block; margin-bottom: 20px; color: #007bff; text-decoration: none; }
    </style>
</head>
<body>
    <a href="dashboard.php" class="nav-back">&larr; Kembali ke Dashboard</a>

    <div class="container">
        <h2>Konfirmasi Penerimaan Barang</h2>
        
        <?php if ($message): ?>
            <p class="success"><?php echo $message; ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="">
            
            <label for="id_pengadaan">Pilih Nomor Pengadaan Yang Diterima:</label>
            <select id="id_pengadaan" name="id_pengadaan" required>
                <option value="">-- Pilih Pengadaan --</option>
                <?php while ($row = $pengadaan_result->fetch_assoc()): ?>
                    <option value="<?php echo $row['id_pengadaan']; ?>">
                        #<?php echo $row['id_pengadaan']; ?> (<?php echo $row['tgl_pengadaan']; ?>) - Vendor: <?php echo htmlspecialchars($row['nama_vendor']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <p style="margin-top: 20px; color: #555; border-top: 1px dashed #ccc; padding-top: 10px;">
                *Catatan: Formulir ini hanya untuk tujuan demonstrasi satu item. Dalam aplikasi nyata, Anda harus memuat semua item dari Pengadaan yang dipilih.
            </p>

            <label for="id_barang">Barang Diterima (Contoh Item):</label>
            <select id="id_barang" name="id_barang" required>
                <option value="">-- Pilih Barang --</option>
                <?php $barang_result->data_seek(0); // Reset pointer
                while ($row = $barang_result->fetch_assoc()): ?>
                    <option value="<?php echo $row['id_barang']; ?>">
                        <?php echo htmlspecialchars($row['nama_barang']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            
            <label for="qty">Jumlah Diterima (QTY):</label>
            <input type="number" id="qty" name="qty" required min="1">
            
            <input type="submit" value="Konfirmasi Penerimaan dan Update Stok">
        </form>
    </div>

</body>
</html>

<?php
$conn->close();
?>