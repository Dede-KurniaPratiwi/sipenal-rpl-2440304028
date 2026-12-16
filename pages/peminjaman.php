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
    $cek_alat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_alat, stok_tersedia, keterangan FROM peralatan WHERE id_alat = $id_alat"));

    if (!$cek_alat) {
        $pesan = "<div class='alert alert-danger'>Alat tidak ditemukan!</div>";
    } elseif ($jumlah_pinjam <= 0) {
        $pesan = "<div class='alert alert-danger'>Validasi Gagal: Jumlah pinjam minimal 1 unit!</div>";
    } elseif ($jumlah_pinjam > $cek_alat['stok_tersedia']) {
        $pesan = "<div class='alert alert-danger'><strong>Pengajuan Ditolak Sistem:</strong> Stok tersedia untuk <em>" . e($cek_alat['nama_alat']) . "</em> hanya <strong>" . $cek_alat['stok_tersedia'] . " unit</strong> (Anda meminta $jumlah_pinjam unit).</div>";
    } elseif ($rencana_kembali < $tanggal_pinjam) {
        $pesan = "<div class='alert alert-danger'>Validasi Gagal: Rencana tanggal kembali tidak boleh lebih awal dari tanggal pinjam!</div>";
    } else {
        $kode_trx = "TRX-" . date("Ymd") . "-" . rand(100, 999);
        $ket_alat = trim((string) ($cek_alat['keterangan'] ?? ''));
        $catatan_awal = $ket_alat !== '' ? "Info Alat: " . $ket_alat : "Pengajuan peminjaman " . $cek_alat['nama_alat'];
        $catatan_awal_sql = mysqli_real_escape_string($conn, $catatan_awal);

        $sql = "INSERT INTO peminjaman (kode_transaksi, id_user, id_alat, jumlah_pinjam, tanggal_pinjam, rencana_kembali, status, catatan_pengurus) 
                VALUES ('$kode_trx', $id_user, $id_alat, $jumlah_pinjam, '$tanggal_pinjam', '$rencana_kembali', 'Menunggu Persetujuan', '$catatan_awal_sql')";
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
    $catatan   = trim((string) ($_POST['catatan_pengurus'] ?? ''));

    $trx = mysqli_fetch_assoc(mysqli_query($conn, "SELECT p.*, a.nama_alat, a.stok_tersedia, a.keterangan FROM peminjaman p JOIN peralatan a ON p.id_alat = a.id_alat WHERE p.id_pinjam = $id_pinjam"));

    if ($trx && $trx['status'] === 'Menunggu Persetujuan') {
        if ($aksi === 'setuju') {
            if ($trx['jumlah_pinjam'] > $trx['stok_tersedia']) {
                $pesan = "<div class='alert alert-danger'>Gagal Menyetujui: Stok alat saat ini sudah tidak mencukupi!</div>";
            } else {
                $ket_barang = trim((string) ($trx['keterangan'] ?? ''));
                $info_unit  = $trx['nama_alat'] . " (" . $trx['jumlah_pinjam'] . " unit)" . ($ket_barang !== '' ? " - " . $ket_barang : "");
                $catatan_final = $catatan !== '' ? $catatan . " | " . $info_unit : "Disetujui: " . $info_unit;
                $catatan_sql   = mysqli_real_escape_string($conn, $catatan_final);

                mysqli_query($conn, "UPDATE peminjaman SET status = 'Dipinjam', catatan_pengurus = '$catatan_sql' WHERE id_pinjam = $id_pinjam");
                mysqli_query($conn, "UPDATE peralatan SET stok_tersedia = stok_tersedia - {$trx['jumlah_pinjam']} WHERE id_alat = {$trx['id_alat']}");
                $pesan = "<div class='alert alert-success'>Peminjaman disetujui! Status berubah menjadi <strong>Dipinjam</strong> dan stok otomatis berkurang.</div>";
            }
        } else {
            $catatan_final = $catatan !== '' ? $catatan : "Ditolak oleh pengurus tanpa keterangan tambahan.";
            $catatan_sql   = mysqli_real_escape_string($conn, $catatan_final);
            mysqli_query($conn, "UPDATE peminjaman SET status = 'Ditolak', catatan_pengurus = '$catatan_sql' WHERE id_pinjam = $id_pinjam");
            $pesan = "<div class='alert alert-warning'>Pengajuan peminjaman telah <strong>Ditolak</strong>.</div>";
        }
    }
}

// 3. PENGURUS: Catat Pengembalian & Kondisi Alat (FR-07)
if (isset($_POST['kembalikan']) && in_array($role, ['pengurus', 'admin'])) {
    $id_pinjam   = (int) $_POST['id_pinjam'];
    $jml_baik    = max(0, (int) ($_POST['jml_baik'] ?? 0));
    $jml_rusak   = max(0, (int) ($_POST['jml_rusak'] ?? 0));
    $catatan_kbl = trim((string) ($_POST['catatan_kembali'] ?? ''));
    $tgl_kembali = date('Y-m-d');

    $trx = mysqli_fetch_assoc(mysqli_query($conn, "SELECT p.*, a.nama_alat, a.keterangan FROM peminjaman p JOIN peralatan a ON p.id_alat = a.id_alat WHERE p.id_pinjam = $id_pinjam"));

    if ($trx && $trx['status'] === 'Dipinjam') {
        $jumlah_pinjam = (int) $trx['jumlah_pinjam'];
        $id_alat       = (int) $trx['id_alat'];

        if (($jml_baik + $jml_rusak) !== $jumlah_pinjam) {
            $pesan = "<div class='alert alert-danger'>Total kondisi kembali (<strong>" . ($jml_baik + $jml_rusak) . " unit</strong>) harus sama dengan jumlah pinjam (<strong>{$jumlah_pinjam} unit</strong>).</div>";
        } else {
            if ($jml_rusak === 0) {
                $kondisi_db = 'Baik';
            } elseif ($jml_baik === 0) {
                $kondisi_db = 'Rusak';
            } else {
                $kondisi_db = 'Rusak';
            }

            $ringkasan_kondisi = ($jml_baik > 0 && $jml_rusak > 0)
                ? "{$jml_baik} dalam kondisi baik, {$jml_rusak} rusak"
                : (($jml_baik > 0) ? "{$jml_baik} dalam kondisi baik" : "{$jml_rusak} rusak");

            $ket_alat = trim((string) ($trx['keterangan'] ?? ''));
            $detail_barang = $trx['nama_alat'] . ($ket_alat !== '' ? " ({$ket_alat})" : "");
            $penjelasan_kembali = $catatan_kbl !== ''
                ? "{$detail_barang} dikembalikan: {$ringkasan_kondisi} ({$catatan_kbl})"
                : "{$detail_barang} dikembalikan: {$ringkasan_kondisi}";

            $catatan_sql = mysqli_real_escape_string($conn, $penjelasan_kembali);

            mysqli_query($conn, "UPDATE peminjaman SET status = 'Dikembalikan', tanggal_dikembalikan = '$tgl_kembali', kondisi_kembali = '$kondisi_db', catatan_pengurus = '$catatan_sql' WHERE id_pinjam = $id_pinjam");

            if ($jml_baik > 0) {
                mysqli_query($conn, "UPDATE peralatan SET stok_tersedia = stok_tersedia + $jml_baik WHERE id_alat = $id_alat");
            }
            if ($jml_rusak > 0) {
                mysqli_query($conn, "UPDATE peralatan SET stok_rusak = stok_rusak + $jml_rusak WHERE id_alat = $id_alat");
            }

            if ($jml_baik > 0 && $jml_rusak > 0) {
                $pesan = "<div class='alert alert-warning'>Pengembalian tercatat: <strong>{$jml_baik} dalam kondisi baik</strong> (masuk stok tersedia) dan <strong>{$jml_rusak} rusak</strong> (masuk stok rusak).</div>";
            } elseif ($jml_baik > 0) {
                $pesan = "<div class='alert alert-success'>Seluruh alat (<strong>{$jml_baik} dalam kondisi baik</strong>) dikembalikan. Stok tersedia telah ditambahkan kembali.</div>";
            } else {
                $pesan = "<div class='alert alert-warning'>Seluruh alat (<strong>{$jml_rusak} rusak</strong>) dicatat kembali. Unit dipindahkan ke stok rusak.</div>";
            }
        }
    }
}

// Query Daftar Transaksi (Anggota hanya melihat miliknya, Pengurus/Admin melihat semua)
if ($role === 'anggota') {
    $sql_list = "SELECT p.*, a.nama_alat, a.kode_alat, a.keterangan AS ket_alat, u.nama_lengkap 
                 FROM peminjaman p 
                 JOIN peralatan a ON p.id_alat = a.id_alat 
                 JOIN users u ON p.id_user = u.id_user 
                 WHERE p.id_user = $id_user ORDER BY p.id_pinjam DESC";
} else {
    $sql_list = "SELECT p.*, a.nama_alat, a.kode_alat, a.keterangan AS ket_alat, u.nama_lengkap 
                 FROM peminjaman p 
                 JOIN peralatan a ON p.id_alat = a.id_alat 
                 JOIN users u ON p.id_user = u.id_user 
                 ORDER BY p.id_pinjam DESC";
}
$list_pinjam = mysqli_query($conn, $sql_list);
$list_alat   = mysqli_query($conn, "SELECT * FROM peralatan ORDER BY nama_alat ASC");

include '../includes/header.php';
?>

<style>
    .tabel-sipenal {
        border-collapse: separate;
        border-spacing: 0;
    }
    .tabel-sipenal thead th {
        background: linear-gradient(180deg, #eef4ff 0%, #dce8fc 100%);
        color: #1e293b;
        font-weight: 700;
        border-bottom: 2px solid #93c5fd !important;
        border-right: 1px solid #cbd5e1;
        padding: 0.75rem 0.65rem;
        vertical-align: middle;
    }
    .tabel-sipenal thead th:last-child {
        border-right: none;
    }
    .tabel-sipenal tbody tr:nth-child(odd) {
        background-color: #ffffff;
    }
    .tabel-sipenal tbody tr:nth-child(even) {
        background-color: #f8fafc;
    }
    .tabel-sipenal tbody td {
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #edf2f7;
        padding: 0.7rem 0.65rem;
        vertical-align: middle;
    }
    .tabel-sipenal tbody td:last-child {
        border-right: none;
    }
    .tabel-sipenal tbody tr:hover td {
        background-color: #eff6ff;
    }
    .kolom-tanggal {
        background-color: rgba(13, 110, 253, 0.04);
        font-weight: 500;
        white-space: nowrap;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Transaksi Peminjaman & Pengembalian</h4>
    <?php if ($role === 'anggota'): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPinjam">+ Ajukan Peminjaman</button>
    <?php endif; ?>
</div>

<?= $pesan ?>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table align-middle mb-0 tabel-sipenal">
            <thead>
                <tr>
                    <th>Kode Trx</th>
                    <th>Peminjam</th>
                    <th>Peralatan</th>
                    <th>Jumlah</th>
                    <th>Tgl Pinjam / Rencana Kembali</th>
                    <th>Status</th>
                    <th>Kondisi Kembali</th>
                    <?php if (in_array($role, ['pengurus', 'admin'])): ?><th>Aksi Pengurus</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($list_pinjam) === 0): ?>
                    <tr><td colspan="8" class="text-center text-muted py-3">Belum ada data transaksi peminjaman.</td></tr>
                <?php endif; ?>
                <?php while ($row = mysqli_fetch_assoc($list_pinjam)): ?>
                <?php
                $teks_kondisi = $row['kondisi_kembali'];
                if ($row['status'] === 'Dikembalikan') {
                    if (preg_match('/(\d+\s*dalam kondisi baik,\s*\d+\s*rusak)/i', (string) ($row['catatan_pengurus'] ?? ''), $m)) {
                        $teks_kondisi = $m[1];
                    } elseif ($row['kondisi_kembali'] === 'Baik') {
                        $teks_kondisi = (int) $row['jumlah_pinjam'] . " dalam kondisi baik";
                    } elseif ($row['kondisi_kembali'] === 'Rusak') {
                        $teks_kondisi = (int) $row['jumlah_pinjam'] . " rusak";
                    }
                }
                ?>
                <tr>
                    <td class="fw-bold"><?= e($row['kode_transaksi']) ?></td>
                    <td><?= e($row['nama_lengkap']) ?></td>
                    <td><?= e($row['kode_alat']) ?> - <?= e($row['nama_alat']) ?></td>
                    <td><?= (int) $row['jumlah_pinjam'] ?> unit</td>
                    <td class="kolom-tanggal"><small><?= e($row['tanggal_pinjam']) ?> s/d <?= e($row['rencana_kembali']) ?></small></td>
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
                    <td><?= e($teks_kondisi) ?></td>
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
                                       Alat: <strong><?= e($row['nama_alat']) ?> (<?= (int) $row['jumlah_pinjam'] ?> unit)</strong><br>
                                       <?php if (!empty($row['ket_alat'])): ?>
                                       <span class="text-muted small">Keterangan barang: <?= e($row['ket_alat']) ?></span>
                                       <?php endif; ?>
                                    </p>
                                    <div class="mb-2">
                                        <label class="form-label">Keputusan</label>
                                        <select name="aksi" class="form-select" required>
                                            <option value="setuju">Setujui Peminjaman</option>
                                            <option value="tolak">Tolak Peminjaman</option>
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Catatan Pengurus</label>
                                        <input type="text" name="catatan_pengurus" class="form-control" placeholder="Opsional (otomatis terisi info barang jika dikosongkan)">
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
                                    <p>Konfirmasi pengembalian <strong><?= e($row['nama_alat']) ?> (<?= (int) $row['jumlah_pinjam'] ?> unit)</strong> oleh <strong><?= e($row['nama_lengkap']) ?></strong>.<br>
                                       <?php if (!empty($row['ket_alat'])): ?>
                                       <span class="text-muted small">Keterangan barang: <?= e($row['ket_alat']) ?></span>
                                       <?php endif; ?>
                                    </p>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label small fw-bold text-success">Jumlah Kondisi Baik</label>
                                            <input type="number" name="jml_baik" class="form-control" min="0" max="<?= (int) $row['jumlah_pinjam'] ?>" value="<?= (int) $row['jumlah_pinjam'] ?>" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-bold text-danger">Jumlah Kondisi Rusak</label>
                                            <input type="number" name="jml_rusak" class="form-control" min="0" max="<?= (int) $row['jumlah_pinjam'] ?>" value="0" required>
                                        </div>
                                    </div>
                                    <small class="text-muted d-block mb-2">Total unit Baik + Rusak harus sama dengan jumlah pinjam (<?= (int) $row['jumlah_pinjam'] ?> unit).</small>
                                    <div class="mb-2">
                                        <label class="form-label small">Penjelasan Barang / Kondisi Pengembalian</label>
                                        <input type="text" name="catatan_kembali" class="form-control" placeholder="Contoh: 2 dalam kondisi baik, 1 rusak (tali sobek)">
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
                        <?= e($a['kode_alat']) ?> - <?= e($a['nama_alat']) ?> (Tersedia: <?= (int) $a['stok_tersedia'] ?>)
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