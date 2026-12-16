<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPENAL — Sistem Peminjaman Peralatan Kelompok Nelayan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="dashboard.php">⚓ SIPENAL</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="peralatan.php">Inventaris Alat</a></li>
        <li class="nav-item"><a class="nav-link" href="peminjaman.php">Transaksi Peminjaman</a></li>
        <li class="nav-item"><a class="nav-link" href="laporan.php">Riwayat & Laporan</a></li>
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <li class="nav-item"><a class="nav-link" href="users.php">Kelola Pengguna</a></li>
        <?php endif; ?>
      </ul>
      <span class="navbar-text text-white me-3">
        Halo, <strong><?= e($_SESSION['nama_lengkap']) ?></strong> (<?= strtoupper(e($_SESSION['role'])) ?>)
      </span>
      <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>
<div class="container pb-5">