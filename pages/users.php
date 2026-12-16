<?php
require_once '../config/koneksi.php';
cek_login(['admin']); // Proteksi ketat hanya Admin

$pesan = "";
if (isset($_POST['tambah_user'])) {
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT); // Enkripsi Bcrypt (NFR-02)
    $role     = mysqli_real_escape_string($conn, $_POST['role']);
    $no_hp    = mysqli_real_escape_string($conn, $_POST['no_hp']);

    $sql = "INSERT INTO users (nama_lengkap, username, password, role, no_hp) VALUES ('$nama', '$username', '$password', '$role', '$no_hp')";
    if (mysqli_query($conn, $sql)) {
        $pesan = "<div class='alert alert-success'>Akun pengguna berhasil dibuat!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal membuat akun: " . mysqli_error($conn) . "</div>";
    }
}

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    if ($id != $_SESSION['id_user']) { // Cegah hapus diri sendiri
        mysqli_query($conn, "DELETE FROM users WHERE id_user = $id");
    }
    header("Location: users.php");
    exit;
}

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY id_user ASC");
include '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Manajemen Akun Pengguna</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalUser">+ Tambah Pengguna</button>
</div>

<?= $pesan ?>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Peran (Role)</th>
                    <th>No. HP</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($u = mysqli_fetch_assoc($users)): ?>
                <tr>
                    <td><?= $u['id_user'] ?></td>
                    <td><?= e($u['nama_lengkap']) ?></td>
                    <td><?= e($u['username']) ?></td>
                    <td><span class="badge bg-secondary"><?= strtoupper(e($u['role'])) ?></span></td>
                    <td><?= e($u['no_hp']) ?></td>
                    <td>
                        <?php if ($u['id_user'] != $_SESSION['id_user']): ?>
                            <a href="?hapus=<?= $u['id_user'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus pengguna ini?')">Hapus</a>
                        <?php else: ?>
                            <span class="text-muted small">Akun Aktif</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah User -->
<div class="modal fade" id="modalUser" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Akun Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-2">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="nama_lengkap" class="form-control" required>
        </div>
        <div class="mb-2">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required>
        </div>
        <div class="mb-2">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <div class="mb-2">
            <label class="form-label">Role</label>
            <select name="role" class="form-select">
                <option value="anggota">Anggota Kelompok Nelayan</option>
                <option value="pengurus">Pengurus Kelompok</option>
                <option value="admin">Administrator</option>
            </select>
        </div>
        <div class="mb-2">
            <label class="form-label">No. HP</label>
            <input type="text" name="no_hp" class="form-control">
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="tambah_user" class="btn btn-primary">Simpan Akun</button>
      </div>
    </form>
  </div>
</div>

<?php include '../includes/footer.php'; ?>