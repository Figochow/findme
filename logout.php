<?php
session_start();

// Cek apakah user sudah login
$was_logged_in = isset($_SESSION['user_id']);
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';

// Hapus semua data session
session_unset();

// Hancurkan session
session_destroy();

// Redirect dengan pesan (opsional)
if ($was_logged_in) {
    // Dengan pesan sukses (menggunakan session flash)
    session_start();
    $_SESSION['logout_message'] = "Anda telah berhasil logout. Sampai jumpa kembali!";
    $_SESSION['logout_status'] = "success";
    header("Location: login.php?logout=success");
} else {
    header("Location: login.php");
}
exit();
?>