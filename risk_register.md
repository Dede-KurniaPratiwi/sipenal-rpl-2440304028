# Risk Register — SIPENAL

**Nama:** Dede Kurnia Pratiwi  
**NPM:** 2440304028  
**Mata Kuliah:** Rekayasa Perangkat Lunak (26TJ453025)

| ID | Kategori | Risiko | Dampak | Kemungkinan | Tindakan & Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| RSK-01 | Data & Stok | Ketidaksinkronan stok total, stok tersedia, dan stok rusak saat peminjaman diverifikasi atau unit dikembalikan dengan kondisi campuran (sebagian baik, sebagian rusak). | Tinggi | Sedang | Memperbarui logika pencatatan kondisi kembali serta menguji skenario rincian kondisi campuran pada transaksi peminjaman. **Status:** Termitigasi. |
| RSK-02 | Hak Akses | Perbedaan tampilan atau pembatasan aksi antar peran (`admin`, `pengurus`, `anggota1`) tidak sesuai alur yang diharapkan. | Tinggi | Rendah | Menguji tampilan dan aksi tiap peran pada halaman peralatan dan transaksi peminjaman di lingkungan lokal. **Status:** Terkendali. |
| RSK-03 | Validasi | Pengajuan peminjaman melebihi stok tersedia atau tanggal kembali tidak valid. | Sedang | Sedang | Menerapkan validasi jumlah pinjam dan tanggal pada alur pengajuan peminjaman. **Status:** Termitigasi. |
| RSK-04 | Lingkungan Lokal | Kendala koneksi database MySQL atau file skrip basis data belum di-import saat aplikasi dijalankan ulang. | Sedang | Sedang | Menyertakan file `database/db_sipenal.sql` pada repositori/paket kode sumber serta menuliskan panduan koneksi di `README.md`. **Status:** Termitigasi. |
| RSK-05 | Jadwal & Kondisi | Penyelesaian dokumentasi dan pengumpulan terhambat menjelang batas waktu karena kondisi tubuh sedang demam. | Tinggi | Sedang | Memfokuskan pengerjaan pada artefak inti, memakai draf siap pakai, dan menjaga batas waktu istirahat. **Status:** Berjalan. |