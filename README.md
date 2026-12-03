# Sistem Informasi Koperasi Simpan Pinjam (KSP) & Akuntansi Terintegrasi

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![CodeIgniter 4](https://img.shields.io/badge/CodeIgniter-4.x-EF4223?style=for-the-badge&logo=codeigniter&logoColor=white)
![MySQL / MariaDB](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-InnoDB%20ACID-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap 5](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)

Sistem informasi manajemen operasional dan akuntansi berbasis web untuk **Koperasi Simpan Pinjam (KSP)**. Aplikasi ini dirancang menggunakan pendekatan *Service-Oriented Architecture* di atas **CodeIgniter 4** dengan integrasi penuh antara transaksi operasional (keanggotaan, simpanan, pinjaman, angsuran, denda) dan mesin pembukuan berpasangan otomatis (*Automatic Double-Entry Accounting Engine*).

---

## 1. Latar Belakang & Permasalahan yang Diselesaikan

Banyak koperasi simpan pinjam skala kecil hingga menengah masih menghadapi kendala pencatatan manual atau terpisah antara kasir (*front-office*) dan bagian pembukuan (*back-office*), yang berisiko menimbulkan:
- Selisih saldo antara buku kas/simpanan operasional dan laporan keuangan.
- Kesalahan perhitungan bunga pinjaman (Flat maupun Anuitas), jadwal angsuran, serta denda keterlambatan.
- Lemahnya pemisahan wewenang (*Segregation of Duties*) dan jejak audit (*Audit Trail*).
- Proses penyusunan **Neraca Saldo**, **Buku Besar**, dan **Laporan Sisa Hasil Usaha (SHU)** yang memakan waktu lama.

Aplikasi ini menyelesaikan seluruh permasalahan tersebut dengan mengunci setiap transaksi keuangan dalam satu transaksi basis data atomik (`ACID Transaction`) sehingga setiap mutasi operasional langsung membentuk jurnal akuntansi yang seimbang (`Debit = Kredit`).

---

## 2. Fitur Utama & Keunggulan Teknis

### A. Mesin Akuntansi Otomatis & Integritas Data (*Core Accounting*)
- **Automatic Double-Entry Journal:** Setiap setoran simpanan, penarikan, pencairan pinjaman, potongan biaya administrasi, pembayaran angsuran, hingga denda otomatis membentuk pasangan jurnal seimbang tanpa input manual.
- **Immutable Ledger & Reversal Mechanism:** Transaksi berstatus `posted` terkunci permanen dari penyuntingan maupun penghapusan. Koreksi kesalahan hanya dapat dilakukan melalui mekanisme **Jurnal Pembalik (*Reversal / Void*)** agar jejak audit tetap utuh.
- **Tutup Periode Akuntansi:** Mencegah perubahan atau penambahan jurnal pada periode buku bulanan yang sudah berstatus `closed`.
- **Presisi Keuangan (`DECIMAL(19,2)`):** Seluruh kalkulasi nominal menggunakan tipe data desimal presisi tinggi untuk menghindari *floating-point rounding error*.

### B. Operasional Simpanan & Pinjaman Lengkap
- **Manajemen Keanggotaan:** Pengelolaan data anggota, validasi keunikan NIK/nomor anggota, serta pencatatan histori perubahan status keanggotaan.
- **Simpanan Multi-Jenis:** Mendukung **Simpanan Pokok (2104)**, **Simpanan Wajib (2105)**, dan **Simpanan Sukarela (2101)** dengan penguncian baris saldo (*row-level locking / `FOR UPDATE`*) untuk mencegah *race condition* atau saldo negatif saat penarikan bersamaan.
- **Siklus Pinjaman End-to-End:** Pengajuan pinjaman, simulasi angsuran (**Bunga Flat** & **Bunga Anuitas**), persetujuan berjenjang oleh Ketua/Manajer, pencairan bersih dengan potongan biaya administrasi otomatis, serta pembuatan jadwal angsuran bulanan.
- **Alokasi Pembayaran & Denda Anti-Duplikat:** Pembayaran angsuran dialokasikan otomatis secara berurutan ke **Denda → Bunga → Pokok**, dilengkapi pembangkit denda harian yang dilengkapi `period_key` unik agar tidak terjadi penagihan denda ganda.

### C. Keamanan & Kontrol Akses 4 Peran (RBAC + Anti-IDOR)
- **Role-Based Access Control (RBAC):** Validasi hak akses berlapis di tingkat *Router Filter* (`PermissionFilter`) dan tampilan *Sidebar*.
- **Perlindungan Anti-IDOR pada Portal Anggota:** Halaman anggota mengunci kueri langsung pada `member_id` yang terikat pada sesi login aktif sehingga anggota tidak dapat mengakses data milik anggota lain melalui manipulasi URL.
- **Audit Trail Lengkap:** Seluruh aktivitas penting (login, transaksi, persetujuan, *reversal*, perubahan pengaturan) direkam otomatis bersama ID pelaku, waktu, modul, dan alamat IP secara *read-only*.

### D. Pelaporan Keuangan & Ekspor Dokumen
- **Laporan Real-Time:** Dashboard ringkasan eksekutif, Jurnal Umum, Buku Besar (*Running Balance*), Neraca Saldo, Laba Rugi / SHU, dan Mutasi Simpanan Anggota.
- **Ekspor PDF & Excel:** Seluruh laporan utama dan mutasi anggota dapat diekspor ke format **PDF** dan **Excel** lengkap dengan kop surat resmi yang dikelola secara dinamis melalui menu **Pengaturan Koperasi**.

---

## 3. Arsitektur Sistem & Struktur Direktori

Aplikasi menerapkan pemisahan tanggung jawab (*Separation of Concerns*) agar kode mudah dipelihara dan diuji:

```text
koperasi-ksp/
├── app/
│   ├── Config/             # Konfigurasi Routes, Filters (Auth & Permission), dan Database
│   ├── Controllers/        # HTTP Request/Response Handler (Auth, Savings, Loans, Accounting, Reports)
│   ├── Database/
│   │   ├── Migrations/     # Skema 26 tabel relasional, index unik, dan foreign key constraints
│   │   └── Seeds/          # Data awal RBAC, Bagan Akun (COA), pemetaan jurnal, dan pengaturan
│   ├── Filters/            # Middleware autentikasi sesi dan validasi permission per rute
│   ├── Services/           # Logika bisnis inti, kalkulasi finansial, & transaksi ACID DB
│   └── Views/              # Antarmuka responsif Bootstrap 5 & template cetakan laporan
├── docs/                   # Dokumentasi spesifikasi teknis & arsitektur sistem (SRDS PDF)
├── public/                 # Document root publik (entry point index.php & aset statis)
└── writable/               # Penyimpanan cache, session, dan log sistem
```

---

## 4. Panduan Akses Demo 1-Klik (*Portfolio Showcase*)

Untuk mempermudah pengujian seluruh alur kerja lintas peran, halaman Login dilengkapi fitur **Akses Cepat Mode Demo (1-Klik)** yang dikendalikan melalui variabel `APP_DEMO_MODE = true` pada berkas `.env`:

| Peran (*Role*) | Tombol Demo | Wewenang & Ruang Lingkup Pengujian |
| :--- | :--- | :--- |
| **Admin** | `Admin` | Pengaturan identitas koperasi, data anggota, manajemen pengguna & *role*, produk pinjaman, Bagan Akun (COA), dan *Audit Trail*. |
| **Ketua / Manajer** | `Ketua / Manajer` | Dashboard eksekutif, persetujuan (*approval*) pengajuan pinjaman, eksekusi *Reversal / Void*, tutup periode, dan seluruh laporan keuangan. |
| **Teller / Kasir** | `Teller / Kasir` | Operasional harian: setoran & penarikan simpanan, input pengajuan pinjaman, pencairan pinjaman, serta penerimaan pembayaran angsuran. |
| **Anggota** | `Anggota` | Portal pribadi anggota: melihat saldo simpanan, status pinjaman aktif, jadwal angsuran berikutnya, dan ekspor mutasi simpanan. |

---

## 5. Galeri Tangkapan Layar (*Screenshots*)

> *Tempatkan tangkapan layar aplikasi pada folder `docs/screenshots/` untuk melengkapi tampilan portofolio repositori:*

| Halaman Login & Demo 1-Klik | Dashboard Eksekutif |
| :---: | :---: |
| ![Login Page](docs/screenshots/01-login-demo.png) | ![Dashboard](docs/screenshots/02-dashboard.png) |

| Neraca Saldo Seimbang (`Debit = Kredit`) | Portal Mandiri Anggota |
| :---: | :---: |
| ![Trial Balance](docs/screenshots/03-neraca-saldo.png) | ![Member Portal](docs/screenshots/04-portal-anggota.png) |

---

## 6. Panduan Instalasi Lokal (*Local Setup*)

### Prasyarat Sistem
- **PHP** versi `8.2` atau lebih baru (dengan ekstensi `intl`, `mbstring`, `mysqli`, `json`, `gd`).
- **Composer** (manajer paket PHP).
- **MySQL 8.0+** atau **MariaDB 10.6+**.

### Langkah Instalasi
1. **Clone repositori ini:**
   ```bash
   git clone https://github.com/username/koperasi-ksp.git
   cd koperasi-ksp
   ```
2. **Instal dependensi PHP:**
   ```bash
   composer install
   ```
3. **Konfigurasi environment:**
   Salin file `env` menjadi `.env`, lalu sesuaikan koneksi database dan aktifkan mode demo:
   ```env
   CI_ENVIRONMENT = development
   APP_DEMO_MODE = true

   app.baseURL = 'http://localhost:8080/'

   database.default.hostname = localhost
   database.default.database = koperasi_db
   database.default.username = root
   database.default.password =
   database.default.DBDriver = MySQLi
   ```
4. **Jalankan migrasi dan seeder awal:**
   ```bash
   php spark migrate
   php spark db:seed DatabaseSeeder
   ```
5. **Jalankan server pengembangan lokal:**
   ```bash
   php spark serve
   ```
   Buka browser dan akses `http://localhost:8080/login`.

---

## 7. Dokumentasi Teknis & Pengembang

- **Dokumen Spesifikasi Sistem & Arsitektur (SRDS):** Tersedia pada berkas `Spesifikasi_Sistem_dan_Arsitektur_Koperasi_KSP_Ilyas_Taufiqur_Rahman.pdf` yang mencakup desain 26 tabel database, matriks pemetaan jurnal COA, diagram alur kerja, serta laporan hasil pengujian rekonsiliasi saldo.
- **Pengembang:** **Ilyas Taufiqur Rahman**

---

*Lisensi: Proyek ini dikembangkan sebagai sistem informasi operasional koperasi simpan pinjam dan portofolio rekayasa perangkat lunak.*
