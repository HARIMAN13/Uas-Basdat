<?php
session_start();
// Hapus sesi yang mungkin ada jika user mencoba akses lagi
if (isset($_SESSION['id_user'])) {
    session_unset();
    session_destroy();
}

// --- Konfigurasi Koneksi Database ---
$servername = "localhost";
$username_db = "root"; // Ganti dengan username database Anda
$password_db = "";     // Ganti dengan password database Anda
$dbname = "toko_baru";

$error = ''; // Variabel untuk pesan error

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Buat koneksi
    $conn = new mysqli($servername, $username_db, $password_db, $dbname);
    
    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }

    $username_input = $_POST['username'];
    $password_input = $_POST['password'];

    // Gunakan Prepared Statement untuk keamanan (mencegah SQL Injection)
    // PERHATIAN: Skema Anda tidak memiliki kolom 'password' di tabel 'user'.
    // Saya berasumsi ada kolom 'password' dan 'status' di tabel 'user'.
    $stmt = $conn->prepare("SELECT id_user, username, nama_lengkap, id_role FROM user WHERE username = ? AND password = ?");
    
    // Asumsi: Password disimpan dalam bentuk teks biasa (TIDAK disarankan di produksi!)
    // Di produksi, Anda harus menggunakan hashing (seperti password_hash/verify)
    $stmt->bind_param("ss", $username_input, $password_input); 
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        // Buat Sesi Login
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['id_role'] = $user['id_role'];
        
        // Arahkan ke dashboard
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Username atau Password salah.";
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login Toko Baru</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 300px; }
        h2 { text-align: center; margin-bottom: 20px; }
        input[type="text"], input[type="password"] { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        input[type="submit"] { width: 100%; background-color: #5cb85c; color: white; padding: 10px; border: none; border-radius: 4px; cursor: pointer; }
        input[type="submit"]:hover { background-color: #4cae4c; }
        .error { color: red; text-align: center; margin-bottom: 10px; }
    </style>
</head>
<body>

    <div class="login-box">
        <h2>Login Sistem Toko</h2>
        
        <?php if ($error): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" action="">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
            
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
            
            <input type="submit" value="Login">
        </form>
    </div>

</body>
</html>