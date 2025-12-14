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

// Ambil data Satuan untuk dropdown
// Menggunakan v_satuan_aktif agar hanya satuan yang aktif yang muncul
$satuan_result = $conn->query("SELECT id_satuan, nama_satuan FROM v_satuan_aktif");

// --- Logika Input Barang ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize input
    $nama_barang = $conn->real_escape_string($_POST['nama_barang']);
    $id_satuan = (int)$_POST['id_satuan'];
    $harga_beli = (float)$_POST['harga_beli'];
    $harga_jual = (float)$_POST['harga_jual'];

    // Panggil Stored Procedure sp_insert_barang
    // CALL sp_insert_barang(p_nama_barang, p_id_satuan, p_harga_beli, p_harga_jual)
    $stmt = $conn->prepare("CALL sp_insert_barang(?, ?, ?, ?)");
    
    // Bind parameter: (s: string, i: integer, d: decimal/double)
    $stmt->bind_param("sidd", $nama_barang, $id_satuan, $harga_beli, $harga_jual);

    if ($stmt->execute()) {
        $message = "Barang **$nama_barang** berhasil ditambahkan. Stok awal adalah 0.";
    } else {
        $error = "Gagal menambahkan barang: " . $stmt->error;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Barang Baru</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background-color: #f8f9fa; }
        .container { max-width: 600px; margin: auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        h2 { border-bottom: 2px solid #ccc; padding-bottom: 10px; margin-bottom: 20px; }
        input[type="text"], input[type="number"], select { 
            width: 100%; 
            padding: 10px; 
            margin: 8px 0 15px 0; 
            display: inline-block; 
            border: 1px solid #ccc; 
            border-radius: 4px; 
            box-sizing: border-box; 
        }
        input[type="submit"] { 
            background-color: #007bff; 
            color: white; 
            padding: 12px 20px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-size: 16px;
            float: right;
        }
        input[type="submit"]:hover { background-color: #0056b3; }
        .success { color: green; font-weight: bold; padding: 10px; background-color: #e6ffe6; border: 1px solid #00cc00; border-radius: 4px; margin-bottom: 15px; }
        .error { color: red; font-weight: bold; padding: 10px; background-color: #ffe6e6; border: 1px solid #ff0000; border-radius: 4px; margin-bottom: 15px; }
        .nav-back { display: block; margin-bottom: 20px; color: #007bff; text-decoration: none; }
    </style>
</head>
<body>
    <a href="dashboard.php" class="nav-back">&larr; Kembali ke Dashboard</a>

    <div class="container">
        <h2>Tambah Barang Baru</h2>
        
        <?php if ($message): ?>
            <p class="success"><?php echo $message; ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="">
            <label for="nama_barang">Nama Barang:</label>
            <input type="text" id="nama_barang" name="nama_barang" required>
            
            <label for="id_satuan">Satuan:</label>
            <select id="id_satuan" name="id_satuan" required>
                <option value="">-- Pilih Satuan --</option>
                <?php while ($row = $satuan_result->fetch_assoc()): ?>
                    <option value="<?php echo $row['id_satuan']; ?>">
                        <?php echo $row['nama_satuan']; ?>
                    </option>
                <?php endwhile; ?>
            </select>
            
            <label for="harga_beli">Harga Beli (HPP):</label>
            <input type="number" id="harga_beli" name="harga_beli" step="0.01" required min="0">
            
            <label for="harga_jual">Harga Jual:</label>
            <input type="number" id="harga_jual" name="harga_jual" step="0.01" required min="0">
            
            <input type="submit" value="Simpan Barang">
        </form>
    </div>

</body>
</html>

<?php
$conn->close();
?>