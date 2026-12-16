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

// Fitur Export langsung ke file Excel (.xls) yang sudah rapi (ada kop, border, dan lebar kolom)
if (isset($_GET['export']) && ($_GET['export'] === 'csv' || $_GET['export'] === 'xls')) {
    $filename = 'Laporan_SIPENAL_' . $tgl_awal . '_sd_' . $tgl_akhir . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $res_xls = mysqli_query($conn, $sql);
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <style>
            table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11pt; }
            th { background-color: #0d6efd; color: #ffffff; font-weight: bold; border: 1px solid #000000; padding: 8px; text-align: center; }
            td { border: 1px solid #000000; padding: 6px; vertical-align: middle; }
            .judul { font-size: 14pt; font-weight: bold; text-align: center; border: none; }
            .subjudul { font-size: 11pt; text-align: center; border: none; padding-bottom: 12px; }
        </style>
    </head>
    <body>
        <table>
            <tr>
                <td colspan="11" class="judul">LAPORAN REKAPITULASI PEMINJAMAN PERALATAN NELAYAN (SIPENAL)</td>
            </tr>
            <tr>
                <td colspan="11" class="subjudul">Periode: <?= e($tgl_awal) ?> s/d <?= e($tgl_akhir) ?></td>
            </tr>
            <tr>
                <th width="45">No</th>
                <th width="150">Kode Transaksi</th>
                <th width="170">Nama Peminjam</th>
                <th width="100">Kode Alat</th>
                <th width="210">Nama Alat</th>
                <th width="80">Jumlah</th>
                <th width="120">Tgl Pinjam</th>
                <th width="130">Rencana Kembali</th>
                <th width="140">Tgl Dikembalikan</th>
                <th width="150">Status Akhir</th>
                <th width="140">Kondisi Kembali</th>
            </tr>
            <?php
            $no_xls = 1;
            if (mysqli_num_rows($res_xls) === 0): ?>
                <tr>
                    <td colspan="11" style="text-align:center; padding:12px;">Tidak ada data transaksi pada periode ini.</td>
                </tr>
            <?php else:
                while ($row = mysqli_fetch_assoc($res_xls)): ?>
                <tr>
                    <td style="text-align:center;"><?= $no_xls++ ?></td>
                    <td><?= e($row['kode_transaksi']) ?></td>
                    <td><?= e($row['nama_lengkap']) ?></td>
                    <td style="text-align:center;"><?= e($row['kode_alat']) ?></td>
                    <td><?= e($row['nama_alat']) ?></td>
                    <td style="text-align:center;"><?= (int) $row['jumlah_pinjam'] ?></td>
                    <td style="text-align:center;"><?= e($row['tanggal_pinjam']) ?></td>
                    <td style="text-align:center;"><?= e($row['rencana_kembali']) ?></td>
                    <td style="text-align:center;"><?= e($row['tanggal_dikembalikan'] ?? '-') ?></td>
                    <td style="text-align:center;"><?= e($row['status']) ?></td>
                    <td style="text-align:center;"><?= e($row['kondisi_kembali']) ?></td>
                </tr>
                <?php endwhile;
            endif; ?>
        </table>
    </body>
    </html>
    <?php
    exit;
}

$laporan = mysqli_query($conn, $sql);

include '../includes/header.php';
?>
<style>
    @media print {
        /* Sembunyikan navbar, form filter, dan tombol saat dicetak/simpan PDF */
        .navbar, .no-print {
            display: none !important;
        }
        body {
            background-color: #fff !important;
        }
        .card {
            box-shadow: none !important;
            border: none !important;
        }
        .kop-cetak {
            display: block !important;
        }
    }
    .kop-cetak {
        display: none;
    }
</style>

<!-- Kop resmi yang hanya muncul saat dicetak / Save as PDF -->
<div class="kop-cetak text-center border-bottom border-dark pb-3 mb-4">
    <h4 class="fw-bold mb-1">LAPORAN REKAPITULASI PEMINJAMAN PERALATAN NELAYAN (SIPENAL)</h4>
    <p class="mb-0">Periode: <strong><?= e($tgl_awal) ?></strong> s/d <strong><?= e($tgl_akhir) ?></strong></p>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="fw-bold mb-0">Riwayat & Rekapitulasi Peminjaman</h4>
    <div class="dropdown">
        <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
            📄 Export / Cetak Dokumen
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><button class="dropdown-item" onclick="window.print()">🖨️ Cetak / Simpan sebagai PDF</button></li>
            <li><a class="dropdown-item" href="?tgl_awal=<?= urlencode($tgl_awal) ?>&tgl_akhir=<?= urlencode($tgl_akhir) ?>&export=csv">📊 Unduh Dokumen Excel (.CSV)</a></li>
        </ul>
    </div>
</div>

<div class="card shadow-sm border-0 mb-3 no-print">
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
                    <?php
                $teks_kondisi_lap = $r['kondisi_kembali'];
                if ($r['status'] === 'Dikembalikan') {
                    if (preg_match('/(\d+\s*dalam kondisi baik,\s*\d+\s*rusak)/i', (string) ($r['catatan_pengurus'] ?? ''), $m)) {
                        $teks_kondisi_lap = $m[1];
                    } elseif ($r['kondisi_kembali'] === 'Baik') {
                        $teks_kondisi_lap = (int) $r['jumlah_pinjam'] . " dalam kondisi baik";
                    } elseif ($r['kondisi_kembali'] === 'Rusak') {
                        $teks_kondisi_lap = (int) $r['jumlah_pinjam'] . " rusak";
                    }
                }
                ?>
                <td><?= e($teks_kondisi_lap) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/footer.php'; ?>