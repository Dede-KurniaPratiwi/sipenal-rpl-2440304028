<?php
require_once '../config/koneksi.php';
cek_login();

$role    = $_SESSION['role'];
$id_user = $_SESSION['id_user'];

$tgl_awal  = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');

$where_user = ($role === 'anggota') ? "AND p.id_user = $id_user" : "";

$sql = "SELECT p.*, a.kode_alat, a.nama_alat, u.nama_lengkap 
        FROM peminjaman p 
        JOIN peralatan a ON p.id_alat = a.id_alat 
        JOIN users u ON p.id_user = u.id_user 
        WHERE p.tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir' $where_user
        ORDER BY p.tanggal_pinjam DESC";
$laporan = mysqli_query($conn, $sql);

include '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Riwayat & Rekapitulasi Peminjaman</h4>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">🖨️ Cetak Laporan</button>
</div>

<div class="card shadow-sm border-0 mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">Dari Tanggal</label>
                <input type="date" name="tgl_awal" class="form-control form-control-sm" value="<?= e($tgl_awal) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small">Sampai Tanggal</label>
                <input type="date" name="tgl_akhir" class="form-control form-control-sm" value="<?= e($tgl_akhir) ?>">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary btn-sm">Filter Periode</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Kode Transaksi</th>
                    <th>Nama Peminjam</th>
                    <th>Alat Dipinjam</th>
                    <th>Jumlah</th>
                    <th>Tgl Pinjam</th>
                    <th>Tgl Dikembalikan</th>
                    <th>Status Akhir</th>
                    <th>Kondisi Kembali</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($laporan) === 0): ?>
                    <tr><td colspan="9" class="text-center text-muted py-3">Tidak ada data transaksi pada periode ini.</td></tr>
                <?php endif; ?>
                <?php $no = 1; while ($r = mysqli_fetch_assoc($laporan)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= e($r['kode_transaksi']) ?></td>
                    <td><?= e($r['nama_lengkap']) ?></td>
                    <td><?= e($r['kode_alat']) ?> - <?= e($r['nama_alat']) ?></td>
                    <td><?= $r['jumlah_pinjam'] ?></td>
                    <td><?= $r['tanggal_pinjam'] ?></td>
                    <td><?= $r['tanggal_dikembalikan'] ?? '-' ?></td>
                    <td><?= e($r['status']) ?></td>
                    <td><?= e($r['kondisi_kembali']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/footer.php'; ?>