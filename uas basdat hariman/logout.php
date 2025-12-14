<?php
// Mulai sesi agar PHP dapat mengakses data sesi saat ini
session_start();

// Hancurkan semua data yang ada dalam array sesi ($_SESSION)
$_SESSION = array();

// Jika ingin menghapus cookie sesi, hapus juga cookie-nya.
// Perlu diingat, ini akan menghancurkan sesi, bukan hanya data sesi.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan sesi
session_destroy();

// Arahkan (redirect) pengguna kembali ke halaman login
header("Location: login.php");
exit();
?>