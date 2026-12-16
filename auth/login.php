<?php
require_once '../config/koneksi.php';

if (isset($_SESSION['id_user'])) {
    header("Location: ../pages/dashboard.php");
    exit;
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = trim($_POST['password']);

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' LIMIT 1");
    if ($row = mysqli_fetch_assoc($query)) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['id_user']      = $row['id_user'];
            $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
            $_SESSION['role']         = $row['role'];
            header("Location: ../pages/dashboard.php");
            exit;
        } else {
            $error = "Password salah! Silakan coba lagi.";
        }
    } else {
        $error = "Username '$username' tidak ditemukan di database!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SIPENAL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h4 class="text-center fw-bold text-primary mb-1">⚓ SIPENAL</h4>
                    <p class="text-center text-muted small mb-4">Sistem Peminjaman Peralatan Kelompok Nelayan</p>
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
                    <?php endif; ?>
                    <form method="POST" autocomplete="off">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" autocomplete="new-password" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" autocomplete="new-password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Masuk</button>
                    </form>
                    <hr>
                    <small class="text-muted d-block text-center">Akun Uji: admin / pengurus / anggota1 (Pass: 123456)</small>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>