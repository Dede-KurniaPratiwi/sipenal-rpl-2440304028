<?php
require_once '../config/koneksi.php';
cek_login();

$role    = $_SESSION['role'];
$id_user = $_SESSION['id_user'];
$pesan   = "";

// 1. ANGGOTA: Ajukan Peminjaman (FR-05 & Validasi Edge Case NFR-03)
if (isset($_POST['ajukan']) && $role === 'anggota') {
    $id_alat        = (int) $_POST['id_alat'];
    $jumlah_pinjam  = (int) $_POST['jumlah_pinjam'];
    $tanggal_pinjam = mysqli_real_escape_string($conn, $_POST['tanggal_pinjam']);
    $rencana_kembali= mysqli_real_escape_string($conn, $_POST['rencana_kembali']);

    // Cek ketersediaan stok alat di database
    $cek_alat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_alat, stok_tersedia FROM peralatan WHERE id_alat = $id_alat"));

    if (!$cek_alat) {
        $pesan = "<div class='alert alert-danger'>Alat tidak ditemukan!</div>";
    } elseif ($jumlah_pinjam <= 0) {
        $pesan = "<div class='alert alert-danger'>Validasi Gagal: Jumlah pinjam minimal 1 unit!</div>";
    } elseif ($jumlah_pinjam > $cek_alat['stok_tersedia']) {
        // Penanganan kondisi gagal / edge case wajib PAS!
        $pesan = "<div class='alert alert-danger'><strong>Pengajuan Ditolak Sistem:</strong> Stok tersedia untuk <em>" . e($cek_alat['nama_alat']) . "</em> hanya <strong>" . $cek_alat['stok_tersedia'] . " unit</strong> (Anda meminta $jumlah_pinjam unit).</div>";
    } elseif ($rencana_kembali < $tanggal_pinjam) {
        $pesan = "<div class='alert alert-danger'>Validasi Gagal: Rencana tanggal kembali tidak boleh lebih awal dari tanggal pinjam!</div>";
    } else {
        $kode_trx = "TRX-" . date("Ymd") . "-" . rand(100, 999);
        $sql = "INSERT INTO peminjaman (kode_transaksi, id_user, id_alat, jumlah_pinjam, tanggal_pinjam, rencana_kembali, status) 
                VALUES ('$kode_trx', $id_user, $id_alat, $jumlah_pinjam, '$tanggal_pinjam', '$rencana_kembali', 'Menunggu Persetujuan')";
        if (mysqli_query($conn, $sql)) {
            $pesan = "<div class='alert alert-success'>Pengajuan peminjaman berhasil dikirim dengan kode <strong>$kode_trx</strong>! Menunggu persetujuan pengurus.</div>";
        } else {
            $pesan = "<div class='alert alert-danger'>Gagal menyimpan pengajuan: " . mysqli_error($conn) . "</div>";
        }
    }
}

// 2. PENGURUS: Verifikasi Setujui / Tolak (FR-06)
if (isset($_POST['verifikasi']) && in_array($role, ['pengurus', 'admin'])) {
    $id_pinjam = (int) $_POST['id_pinjam'];
    $aksi      = $_POST['aksi']; // 'setuju' atau 'tolak'
    $catatan   = mysqli_real_escape_string($conn, $_POST['catatan_pengurus']);

    $trx = mysqli_fetch_assoc(mysqli_query($conn, "SELECT p.*, a.stok_tersedia FROM peminjaman p JOIN peralatan a ON p.id_alat = a.id_alat WHERE p.id_pinjam = $id_pinjam"));

    if ($trx && $trx['status'] === 'Menunggu Persetujuan') {
        if ($aksi === 'setuju') {
            // Cek ulang stok saat disetujui (mencegah race condition)
            if ($trx['jumlah_pinjam'] > $trx['stok_tersedia']) {
                $pesan = "<div class='alert alert-danger'>Gagal Menyetujui: Stok alat saat ini sudah tidak mencukupi!</div>";
            } else {
                mysqli_query($conn, "UPDATE peminjaman SET status = 'Dipinjam', catatan_pengurus = '$catatan' WHERE id_pinjam = $id_pinjam");
                mysqli_query($conn, "UPDATE peralatan SET stok_tersedia = stok_tersedia - {$trx['jumlah_pinjam']} WHERE id_alat = {$trx['id_alat']}");
                $pesan = "<div class='alert alert-success'>Peminjaman disetujui! Status berubah menjadi <strong>Dipinjam</strong> dan stok otomatis berkurang.</div>";
            }
        } else {
            mysqli_query($conn, "UPDATE peminjaman SET status = 'Ditolak', catatan_pengurus = '$catatan' WHERE id_pinjam = $id_pinjam");
            $pesan = "<div class='alert alert-warning'>Pengajuan peminjaman telah <strong>Ditolak</strong>.</div>";
        }
    }
}

// 3. PENGURUS: Catat Pengembalian & Kondisi Alat (FR-07)
if (isset($_POST['kembalikan']) && in_array($role, ['pengurus', 'admin'])) {
    $id_pinjam       = (int) $_POST['id_pinjam'];
    $kondisi_kembali = $_POST['kondisi_kembali']; // 'Baik' atau 'Rusak'
    $tgl_kembali     = date('Y-m-d');

    $trx = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM peminjaman WHERE id_pinjam = $id_pinjam"));

    if ($trx && $trx['status'] === 'Dipinjam') {
        mysqli_query($conn, "UPDATE peminjaman SET status = 'Dikembalikan', tanggal_dikembalikan = '$tgl_kembali', kondisi_kembali = '$kondisi_kembali' WHERE id_pinjam = $id_pinjam");

        if ($kondisi_kembali === 'Baik') {
            mysqli_query($conn, "UPDATE peralatan SET stok_tersedia = stok_tersedia + {$trx['jumlah_pinjam']} WHERE id_alat = {$trx['id_alat']}");
            $pesan = "<div class='alert alert-success'>Alat dikembalikan dalam kondisi <strong>Baik</strong>. Stok tersedia telah ditambahkan kembali.</div>";
        } else {
            mysqli_query($conn, "UPDATE peralatan SET stok_rusak = stok_rusak + {$trx['jumlah_pinjam']} WHERE id_alat = {$trx['id_alat']}");
            $pesan = "<div class='alert alert-warning'>Alat dicatat kembali dalam kondisi <strong>Rusak</strong>. Unit dipindahkan ke stok rusak (tidak dapat dipinjam).</div>";
        }
    }
}

// Query Daftar Transaksi (Anggota hanya melihat miliknya, Pengurus/Admin melihat semua)
if ($role === 'anggota') {
    $sql_list = "SELECT p.*, a.nama_alat, a.kode_alat, u.nama_lengkap 
                 FROM peminjaman p 
                 JOIN peralatan a ON p.id_alat = a.id_alat 
                 JOIN users u ON p.id_user = u.id_user 
                 WHERE p.id_user = $id_user ORDER BY p.id_pinjam DESC";
} else {
    $sql_list = "SELECT p.*, a.nama_alat, a.kode_alat, u.nama_lengkap 
                 FROM peminjaman p 
                 JOIN peralatan a ON p.id_alat = a.id_alat 
                 JOIN users u ON p.id_user = u.id_user 
                 ORDER BY p.id_pinjam DESC";
}
$list_pinjam = mysqli_query($conn, $sql_list);
$list_alat   = mysqli_query($conn, "SELECT * FROM peralatan ORDER BY nama_alat ASC");

include '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Transaksi Peminjaman & Pengembalian</h4>
    <?php if ($role === 'anggota'): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPinjam">+ Ajukan Peminjaman</button>
    <?php endif; ?>
</div>

<?= $pesan ?>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode Trx</th>
                    <th>Peminjam</th>
                    <th>Peralatan</th>
                    <th>Jumlah</th>
                    <th>Tgl Pinjam / Rencana Kembali</th>
                    <th>Status</th>
                    <th>Kondisi Kembali</th>
                    <th>Catatan</th>
                    <?php if (in_array($role, ['pengurus', 'admin'])): ?><th>Aksi Pengurus</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($list_pinjam) === 0): ?>
                    <tr><td colspan="9" class="text-center text-muted py-3">Belum ada data transaksi peminjaman.</td></tr>
                <?php endif; ?>
                <?php while ($row = mysqli_fetch_assoc($list_pinjam)): ?>
                <tr>
                    <td class="fw-bold"><?= e($row['kode_transaksi']) ?></td>
                    <td><?= e($row['nama_lengkap']) ?></td>
                    <td><?= e($row['kode_alat']) ?> - <?= e($row['nama_alat']) ?></td>
                    <td><?= $row['jumlah_pinjam'] ?> unit</td>
                    <td><small><?= $row['tanggal_pinjam'] ?> s/d <?= $row['rencana_kembali'] ?></small></td>
                    <td>
                        <?php
                        $badge = 'secondary';
                        if ($row['status'] === 'Menunggu Persetujuan') $badge = 'warning text-dark';
                        elseif ($row['status'] === 'Dipinjam') $badge = 'primary';
                        elseif ($row['status'] === 'Ditolak') $badge = 'danger';
                        elseif ($row['status'] === 'Dikembalikan') $badge = 'success';
                        ?>
                        <span class="badge bg-<?= $badge ?>"><?= e($row['status']) ?></span>
                    </td>
                    <td><?= e($row['kondisi_kembali']) ?></td>
                    <td><small class="text-muted"><?= e($row['catatan_pengurus']) ?></small></td>
                    <?php if (in_array($role, ['pengurus', 'admin'])): ?>
                    <td>
                        <?php if ($row['status'] === 'Menunggu Persetujuan'): ?>
                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalVerif<?= $row['id_pinjam'] ?>">Verifikasi</button>
                            <!-- Modal Verifikasi -->
                            <div class="modal fade" id="modalVerif<?= $row['id_pinjam'] ?>" tabindex="-1">
                              <div class="modal-dialog">
                                <form method="POST" class="modal-content">
                                  <div class="modal-header">
                                    <h5 class="modal-title">Verifikasi: <?= e($row['kode_transaksi']) ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                  </div>
                                  <div class="modal-body">
                                    <input type="hidden" name="id_pinjam" value="<?= $row['id_pinjam'] ?>">
                                    <p>Peminjam: <strong><?= e($row['nama_lengkap']) ?></strong><br>
                                       Alat: <strong><?= e($row['nama_alat']) ?> (<?= $row['jumlah_pinjam'] ?> unit)</strong></p>
                                    <div class="mb-2">
                                        <label class="form-label">Keputusan</label>
                                        <select name="aksi" class="form-select" required>
                                            <option value="setuju">Setujui Peminjaman</option>
                                            <option value="tolak">Tolak Peminjaman</option>
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Catatan Pengurus</label>
                                        <input type="text" name="catatan_pengurus" class="form-control" placeholder="Opsional / alasan penolakan">
                                    </div>
                                  </div>
                                  <div class="modal-footer">
                                    <button type="submit" name="verifikasi" class="btn btn-primary">Simpan Keputusan</button>
                                  </div>
                                </form>
                              </div>
                            </div>
                        <?php elseif ($row['status'] === 'Dipinjam'): ?>
                            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalKembali<?= $row['id_pinjam'] ?>">Proses Kembali</button>
                            <!-- Modal Pengembalian -->
                            <div class="modal fade" id="modalKembali<?= $row['id_pinjam'] ?>" tabindex="-1">
                              <div class="modal-dialog">
                                <form method="POST" class="modal-content">
                                  <div class="modal-header">
                                    <h5 class="modal-title">Pengembalian: <?= e($row['kode_transaksi']) ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                  </div>
                                  <div class="modal-body">
                                    <input type="hidden" name="id_pinjam" value="<?= $row['id_pinjam'] ?>">
                                    <p>Konfirmasi pengembalian <strong><?= e($row['nama_alat']) ?> (<?= $row['jumlah_pinjam'] ?> unit)</strong> oleh <strong><?= e($row['nama_lengkap']) ?></strong>.</p>
                                    <div class="mb-2">
                                        <label class="form-label">Kondisi Fisik Alat Saat Kembali</label>
                                        <select name="kondisi_kembali" class="form-select" required>
                                            <option value="Baik">Baik (Kembalikan ke Stok Tersedia)</option>
                                            <option value="Rusak">Rusak (Masukkan ke Stok Rusak)</option>
                                        </select>
                                    </div>
                                  </div>
                                  <div class="modal-footer">
                                    <button type="submit" name="kembalikan" class="btn btn-success">Konfirmasi Pengembalian</button>
                                  </div>
                                </form>
                              </div>
                            </div>
                        <?php else: ?>
                            <span class="text-muted small">Selesai</span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($role === 'anggota'): ?>
<!-- Modal Ajukan Peminjaman -->
<div class="modal fade" id="modalPinjam" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Form Pengajuan Peminjaman Alat</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-2">
            <label class="form-label">Pilih Peralatan</label>
            <select name="id_alat" class="form-select" required>
                <?php while ($a = mysqli_fetch_assoc($list_alat)): ?>
                    <option value="<?= $a['id_alat'] ?>">
                        <?= e($a['kode_alat']) ?> - <?= e($a['nama_alat']) ?> (Tersedia: <?= $a['stok_tersedia'] ?>)
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="mb-2">
            <label class="form-label">Jumlah Pinjam</label>
            <input type="number" name="jumlah_pinjam" class="form-control" min="1" value="1" required>
            <small class="text-muted">Sistem akan menolak jika jumlah melebihi stok tersedia.</small>
        </div>
        <div class="mb-2">
            <label class="form-label">Tanggal Pinjam</label>
            <input type="date" name="tanggal_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="mb-2">
            <label class="form-label">Rencana Tanggal Kembali</label>
            <input type="date" name="rencana_kembali" class="form-control" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="ajukan" class="btn btn-primary">Kirim Pengajuan</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>