CREATE DATABASE IF NOT EXISTS db_sipenal;
USE db_sipenal;

-- 1. Tabel Pengguna (Untuk FR-01, FR-02, NFR-02)
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, -- Wajib pakai password_hash() PHP
    role ENUM('anggota', 'pengurus', 'admin') NOT NULL,
    no_hp VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabel Peralatan (Untuk FR-03, FR-04)
CREATE TABLE peralatan (
    id_alat INT AUTO_INCREMENT PRIMARY KEY,
    kode_alat VARCHAR(20) NOT NULL UNIQUE,
    nama_alat VARCHAR(100) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    stok_total INT NOT NULL DEFAULT 0,
    stok_tersedia INT NOT NULL DEFAULT 0,
    stok_rusak INT NOT NULL DEFAULT 0,
    kondisi_umum ENUM('Baik', 'Perlu Perbaikan', 'Rusak Berat') DEFAULT 'Baik',
    keterangan TEXT
);

-- 3. Tabel Peminjaman (Untuk FR-05, FR-06, FR-07, FR-08)
CREATE TABLE peminjaman (
    id_pinjam INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
    id_user INT NOT NULL,
    id_alat INT NOT NULL,
    jumlah_pinjam INT NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    rencana_kembali DATE NOT NULL,
    tanggal_dikembalikan DATE NULL,
    status ENUM('Menunggu Persetujuan', 'Dipinjam', 'Ditolak', 'Dikembalikan') DEFAULT 'Menunggu Persetujuan',
    kondisi_kembali ENUM('Belum Kembali', 'Baik', 'Rusak') DEFAULT 'Belum Kembali',
    catatan_pengurus TEXT NULL,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_alat) REFERENCES peralatan(id_alat) ON DELETE CASCADE
);

-- Data Contoh Awal (Dummy Data yang wajar, sesuai aturan panduan)
-- Password semua akun contoh di bawah ini adalah: 123456
INSERT INTO users (nama_lengkap, username, password, role, no_hp) VALUES
('Administrator Sistem', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '081200000001'),
('Budi Santoso (Pengurus)', 'pengurus', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pengurus', '081200000002'),
('Ahmad Nelayan', 'anggota1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'anggota', '081200000003');

INSERT INTO peralatan (kode_alat, nama_alat, kategori, stok_total, stok_tersedia, stok_rusak, kondisi_umum, keterangan) VALUES
('ALT-001', 'Jaring Insang (Gillnet) 50m', 'Alat Tangkap', 10, 10, 0, 'Baik', 'Ukuran mata jaring 3 inci'),
('ALT-002', 'GPS Garmin eTrex 10', 'Navigasi', 4, 4, 0, 'Baik', 'Termasuk baterai cadangan'),
('ALT-003', 'Coolbox Ikan Kapasitas 100L', 'Penyimpanan', 6, 5, 1, 'Baik', '1 unit engsel tutup patah'),
('ALT-004', 'Jaket Pelampung (Life Jacket)', 'Keselamatan', 15, 15, 0, 'Baik', 'Standar keselamatan melaut');
