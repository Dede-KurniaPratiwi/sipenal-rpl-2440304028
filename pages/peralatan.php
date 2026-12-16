<?php
require_once '../config/koneksi.php';
cek_login();

$role = $_SESSION['role'];
$pesan = "";

// Tambah Alat (Khusus Pengurus & Admin)
if (isset($_POST['tambah']) && in_array($role, ['pengurus', 'admin'])) {
    $kode     = mysqli_real_escape_string($conn, $_POST['kode_alat']);
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_alat']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $stok     = (int) $_POST['stok_total'];
    $kondisi  = mysqli_real_escape_string($conn, $_POST['kondisi_umum']);
    $ket      = mysqli_real_escape_string($conn, $_POST['keterangan']);

    $sql = "INSERT INTO peralatan (kode_alat, nama_alat, kategori, stok_total, stok_tersedia, stok_rusak, kondisi_umum, keterangan) 
            VALUES ('$kode', '$nama', '$kategori', $stok, $stok, 0, '$kondisi', '$ket')";
    if (mysqli_query($conn, $sql)) {
        $pesan = "<div class='alert alert-success'>Peralatan berhasil ditambahkan!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menambah alat: " . mysqli_error($conn) . "</div>";
    }
}

// Hapus Alat (Khusus Pengurus & Admin)
if (isset($_GET['hapus']) && in_array($role, ['pengurus', 'admin'])) {
    $id = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM peralatan WHERE id_alat = $id");
    header("Location: peralatan.php");
    exit;
}

$data_alat = mysqli_query($conn, "SELECT * FROM peralatan ORDER BY id_alat DESC");
include '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Katalog & Inventaris Peralatan</h4>
    <?php if (in_array($role, ['pengurus', 'admin'])): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Tambah Alat</button>
    <?php endif; ?>
</div>

<?= $pesan ?>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Nama Peralatan</th>
                    <th>Kategori</th>
                    <th>Stok Total</th>
                    <th>Tersedia</th>
                    <th>Rusak</th>
                    <th>Status Ketersediaan</th>
                    <th>Keterangan</th>
                    <?php if (in_array($role, ['pengurus', 'admin'])): ?><th>Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($data_alat)): ?>
                <tr>
                    <td class="fw-bold"><?= e($row['kode_alat']) ?></td>
                    <td><?= e($row['nama_alat']) ?></td>
                    <td><?= e($row['kategori']) ?></td>
                    <td><?= $row['stok_total'] ?></td>
                    <td class="fw-bold text-success"><?= $row['stok_tersedia'] ?></td>
                    <td class="text-danger"><?= $row['stok_rusak'] ?></td>
                    <td>
                        <?php if ($row['stok_tersedia'] > 0): ?>
                            <span class="badge bg-success">Tersedia</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Tidak Tersedia</span>
                        <?php endif; ?>
                    </td>
                    <td><small class="text-muted"><?= e($row['keterangan']) ?></small></td>
                    <?php if (in_array($role, ['pengurus', 'admin'])): ?>
                    <td>
                        <a href="?hapus=<?= $row['id_alat'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus peralatan ini?')">Hapus</a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (in_array($role, ['pengurus', 'admin'])): ?>
<!-- Modal Tambah Alat -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Inventaris Peralatan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-2">
            <label class="form-label">Kode Alat</label>
            <input type="text" name="kode_alat" class="form-control" placeholder="Contoh: ALT-005" required>
        </div>
        <div class="mb-2">
            <label class="form-label">Nama Peralatan</label>
            <input type="text" name="nama_alat" class="form-control" required>
        </div>
        <div class="mb-2">
            <label class="form-label">Kategori</label>
            <select name="kategori" class="form-select">
                <option value="Alat Tangkap">Alat Tangkap</option>
                <option value="Navigasi">Navigasi</option>
                <option value="Penyimpanan">Penyimpanan</option>
                <option value="Keselamatan">Keselamatan</option>
                <option value="Mesin & Perahu">Mesin & Perahu</option>
            </select>
        </div>
        <div class="mb-2">
            <label class="form-label">Jumlah Stok Awal (Unit Baik)</label>
            <input type="number" name="stok_total" class="form-control" min="1" required>
        </div>
        <div class="mb-2">
            <label class="form-label">Kondisi Umum</label>
            <select name="kondisi_umum" class="form-select">
                <option value="Baik">Baik</option>
                <option value="Perlu Perbaikan">Perlu Perbaikan</option>
            </select>
        </div>
        <div class="mb-2">
            <label class="form-label">Keterangan</label>
            <textarea name="keterangan" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>