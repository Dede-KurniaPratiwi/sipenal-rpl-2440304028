<?php
require_once '../config/koneksi.php';
cek_login();

// Statistik ringkas
$q_alat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total, SUM(stok_tersedia) as tersedia, SUM(stok_rusak) as rusak FROM peralatan"));
$q_pinjam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as aktif FROM peminjaman WHERE status = 'Dipinjam'"));
$q_tunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as tunggu FROM peminjaman WHERE status = 'Menunggu Persetujuan'"));

include '../includes/header.php';
?>
<div class="mb-4">
    <h3 class="fw-bold mb-1">Dashboard Utama</h3>
    <p class="fs-5 text-secondary mb-0">
        Halo, <strong class="text-dark"><?= e($_SESSION['nama_lengkap']) ?></strong> 
        <span class="badge bg-primary align-middle ms-1"><?= strtoupper(e($_SESSION['role'])) ?></span>
    </p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body">
                <h6 class="card-title">Jenis Peralatan</h6>
                <h2 class="fw-bold mb-0"><?= $q_alat['total'] ?? 0 ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-success text-white">
            <div class="card-body">
                <h6 class="card-title">Unit Tersedia</h6>
                <h2 class="fw-bold mb-0"><?= $q_alat['tersedia'] ?? 0 ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-warning text-dark">
            <div class="card-body">
                <h6 class="card-title">Menunggu Persetujuan</h6>
                <h2 class="fw-bold mb-0"><?= $q_tunggu['tunggu'] ?? 0 ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-info text-dark">
            <div class="card-body">
                <h6 class="card-title">Sedang Dipinjam</h6>
                <h2 class="fw-bold mb-0"><?= $q_pinjam['aktif'] ?? 0 ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4 p-md-5">
        <h4 class="fw-bold mb-3">Selamat Datang di SIPENAL</h4>
        <p class="fs-5 text-muted mb-3">Anda login sebagai <strong><?= strtoupper(e($_SESSION['role'])) ?></strong>. Gunakan menu navigasi di atas untuk mengakses fitur sesuai hak akses Anda:</p>
        <ul class="fs-5 mb-0">
            <?php if ($_SESSION['role'] === 'anggota'): ?>
                <li class="mb-2"><strong>Inventaris Alat:</strong> Melihat katalog peralatan nelayan yang tersedia.</li>
                <li class="mb-2"><strong>Transaksi Peminjaman:</strong> Mengajukan peminjaman alat dan memantau status persetujuan.</li>
                <li><strong>Riwayat & Laporan:</strong> Melihat riwayat peminjaman pribadi Anda.</li>
            <?php elseif ($_SESSION['role'] === 'pengurus'): ?>
                <li class="mb-2"><strong>Inventaris Alat:</strong> Menambah, mengubah, atau menghapus data peralatan dan kondisi fisik.</li>
                <li class="mb-2"><strong>Transaksi Peminjaman:</strong> Menyetujui/menolak pengajuan serta mencatat pengembalian alat.</li>
                <li><strong>Riwayat & Laporan:</strong> Melihat dan mencetak rekap seluruh transaksi peminjaman.</li>
            <?php else: ?>
                <li class="mb-2"><strong>Kelola Pengguna:</strong> Menambah akun anggota/pengurus baru dan mengatur hak akses (role).</li>
                <li><strong>Pemantauan Data:</strong> Mengawasi data inventaris, transaksi, dan rekap laporan sistem.</li>
            <?php endif; ?>
        </ul>
    </div>
</div>
<?php include '../includes/footer.php'; ?>