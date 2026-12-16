# SIPENAL — Sistem Peminjaman Peralatan Kelompok Nelayan

Proyek Penilaian Akhir Semester (PAS) Mata Kuliah **Rekayasa Perangkat Lunak (26TJ453025)**  
Program Studi Sarjana Teknik Komputer, Fakultas Teknik, Universitas Borneo Tarakan (2026).

* **Nama Mahasiswa:** Dede Kurnia Pratiwi
* **NPM:** 2440304028 (Pemetaan Proyek No. 8 — Tema 2: Pesisir, Perbatasan, dan Layanan Publik)
* **Dosen Pengampu:** Kharis Hudaiby Hanif, S.Pd., M.Kom.

## Fitur Utama (Sesuai Functional Requirements)
1. **Autentikasi & Hak Akses Berbasis Peran (`FR-01`, `NFR-02`):** Login dengan enkripsi Bcrypt untuk 3 peran (*Anggota Kelompok*, *Pengurus Kelompok*, *Administrator*).
2. **Manajemen Akun Pengguna (`FR-02`):** Penambahan dan penghapusan akun oleh Administrator.
3. **Inventaris & Katalog Peralatan (`FR-03`, `FR-04`):** Pengelolaan stok total, stok tersedia, stok rusak, dan status kondisi alat.
4. **Pengajuan Peminjaman & Validasi Stok (`FR-05`, `NFR-03`):** Anggota mengajukan pinjaman; sistem otomatis menolak jika jumlah pinjam melebihi stok tersedia atau tanggal kembali tidak valid.
5. **Verifikasi Pengurus (`FR-06`):** Persetujuan atau penolakan pengajuan dengan pengurangan stok otomatis saat disetujui.
6. **Pengembalian & Pencatatan Kondisi (`FR-07`):** Pembaruan stok otomatis ke *stok tersedia* (jika kondisi Baik) atau *stok rusak* (jika kondisi Rusak).
7. **Riwayat & Rekap Laporan (`FR-08`):** Filter laporan transaksi berdasarkan rentang tanggal serta fitur cetak laporan.

## Cara Menjalankan Aplikasi Secara Lokal
1. Pastikan **Apache** (Laragon/XAMPP) dan **MySQL Server** (port `3306`) sudah aktif.
2. Buat database `db_sipenal` dan jalankan skrip SQL yang tersedia pada folder dokumentasi/database.
3. Sesuaikan konfigurasi koneksi pada file `config/koneksi.php` (`$host`, `$port`, `$user`, `$pass`).
4. Letakkan folder proyek `sipenal` di dalam direktori `www` (Laragon) atau `htdocs` (XAMPP).
5. Buka browser dan akses `http://localhost/sipenal/`.

## Akun Uji Coba (Dummy Accounts)
* **Administrator:** `admin` / Password: `123456`
* **Pengurus Kelompok:** `pengurus` / Password: `123456`
* **Anggota Nelayan:** `anggota1` / Password: `123456`