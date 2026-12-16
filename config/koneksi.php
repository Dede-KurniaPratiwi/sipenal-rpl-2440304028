<?php
session_start();

$host = "127.0.0.1";
$port = 3306; // Sesuaikan jika port MySQL Workbench berbeda
$user = "root";
$pass = "";   // Isi jika MySQL Workbench kamu memakai password
$db   = "db_sipenal";

$conn = mysqli_connect($host, $user, $pass, $db, $port);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Helper untuk mencegah XSS
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Helper proteksi halaman (NFR-02: Role-Based Access Control)
function cek_login($allowed_roles = []) {
    if (!isset($_SESSION['id_user'])) {
        header("Location: ../auth/login.php");
        exit;
    }
    if (!empty($allowed_roles) && !in_array($_SESSION['role'], $allowed_roles)) {
        echo "<script>alert('Akses ditolak! Anda tidak memiliki izin membuka halaman ini.'); window.location='dashboard.php';</script>";
        exit;
    }
}
?>