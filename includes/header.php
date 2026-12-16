<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPENAL — Sistem Peminjaman Peralatan Kelompok Nelayan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar-sipenal {
            padding-top: 0.75rem !important;
            padding-bottom: 0 !important;
            border-bottom: none !important;
            box-shadow: none !important; /* Menghilangkan garis belahan di bawah tab */
        }
        .navbar-sipenal .navbar-brand {
            font-size: 1.65rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            padding-top: 0;
            padding-bottom: 0.65rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .navbar-sipenal .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            padding: 0.7rem 1.2rem !important;
            border-radius: 12px 12px 0 0;
            transition: background-color 0.2s ease, color 0.2s ease;
            white-space: nowrap;
            font-weight: 500;
            margin-right: 4px;
            margin-bottom: 0 !important;
        }
        .navbar-sipenal .nav-link:hover,
        .navbar-sipenal .nav-link.active {
            background-color: #f8f9fa !important; /* Menyatu mulus dengan warna body */
            color: #0d6efd !important;
            font-weight: 700;
        }
        .navbar-right-area {
            padding-bottom: 0.65rem;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 navbar-sipenal">
  <div class="container align-items-end">
    <a class="navbar-brand me-4" href="dashboard.php">
        <span style="font-size: 1.85rem; line-height: 1;">⚓</span> SIPENAL
    </a>
    <button class="navbar-toggler mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
            <a class="nav-link <?= ($halaman_aktif === 'dashboard.php') ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($halaman_aktif === 'peralatan.php') ? 'active' : '' ?>" href="peralatan.php">Inventaris Alat</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($halaman_aktif === 'peminjaman.php') ? 'active' : '' ?>" href="peminjaman.php">Transaksi Peminjaman</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($halaman_aktif === 'laporan.php') ? 'active' : '' ?>" href="laporan.php">Riwayat & Laporan</a>
        </li>
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <li class="nav-item">
            <a class="nav-link <?= ($halaman_aktif === 'users.php') ? 'active' : '' ?>" href="users.php">Kelola Pengguna</a>
        </li>
        <?php endif; ?>
      </ul>
      <div class="d-flex align-items-center navbar-right-area">
        <a href="../auth/logout.php" class="btn btn-outline-light btn-sm px-3 text-nowrap">Logout</a>
      </div>
    </div>
  </div>
</nav>
<div class="container pb-5">