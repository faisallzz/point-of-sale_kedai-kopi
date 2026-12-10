# ☕ Point of Sale (POS) Kedai Kopi
> **Proyek Kelompok — Pemrograman Web Lanjut**  
> **Kelompok:** Kelompok 8 · Kelas Teknik Informatika 5A  
> **Institusi:** Program Studi S1 Teknik Informatika · Universitas Hasyim Asy'ari Tebuireng Jombang

![Build Status](https://img.shields.io/badge/QA%20Automation-Playwright-2EAD33?style=flat-square&logo=playwright&logoColor=white)
![Test Status](https://img.shields.io/badge/Tests-15%20QA%20E2E%20%2B%20PHPUnit%20Feature%20Suite-success?style=flat-square)
![Testing Type](https://img.shields.io/badge/Methodology-Black%20Box%20%26%20Feature%20Testing-blue?style=flat-square)
![Framework](https://img.shields.io/badge/Framework-Laravel%20v13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Language](https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white)

---

## 👥 Profil Anggota Tim (Kelompok 8)

| No | Nama Mahasiswa | NIM | Peran dalam Proyek |
|:---:|---|:---:|---|
| 1 | **Ahmad Faizal Bahri** | `2495114009` | Project Manager, Fullstack Developer, Reviewer QA |
| 2 | **Muhammad Lutfi Maulana** | `2495114039` | Requirement Analyst, Backend Developer, Reviewer QA |

---

## 📖 Tentang Aplikasi

**Point of Sale (POS) Kedai Kopi** adalah aplikasi web manajemen operasional kedai kopi terpadu yang mencakup transaksi kasir, manajemen menu & resep HPP, pengendalian inventaris & kartu mutasi stok bahan baku, rekonsiliasi shift kasir, promo voucher, serta laporan keuangan laba-rugi.

Sistem menerapkan **Role-Based Access Control (RBAC)** berlapis menggunakan middleware `auth` dan `role` untuk 3 peran pengguna:

1. **👑 Admin (`admin_kopi`)**:
   * Manajemen akun pengguna (dengan proteksi hapus akun sendiri/transaksi serta konfirmasi penghapusan).
   * Manajemen master menu berkategori (`Kopi`, `Non-Kopi`, `Manual Brew`, `Makanan/Snack`), status aktif/nonaktif menu, foto produk, dan resep komposisi bahan baku dengan kalkulasi HPP & margin otomatis.
   * Manajemen bahan baku, batas **stok minimum kustom**, **Kartu Mutasi Stok**, **Restock Pembelian** (*moving average cost*), serta pencatatan **Waste / Bahan Rusak**.
   * Manajemen kode **Promo & Diskon** (persentase atau nominal).
   * Akses pemantauan transaksi, shift kasir, sinkronisasi/tutup buku laporan bulanan, serta ekspor CSV/PDF.
2. **☕ Kasir (`kasir_lutfi`)**:
   * Layar POS interaktif dengan **pencarian instan** & **filter kategori**, indikator sisa porsi riil, serta **catatan kustomisasi barista** (*Less Sugar*, *No Sugar*, *Less Ice*, *Hot*).
   * Penerapan **kode promo / voucher** secara *real-time*.
   * Pencatatan metode pembayaran riil (**Tunai** lengkap dengan kalkulator uang diterima & kembalian, atau **QRIS**) dan **pengurangan stok bahan baku + pencatatan mutasi otomatis**.
   * **Cetak Struk Thermal (58mm/80mm)** setelah transaksi maupun dari riwayat transaksi.
   * **Manajemen Shift Kasir** (*Open/Close Shift*) dengan rekonsiliasi uang tunai laci kas.
   * **Pelaporan Bahan Rusak / Tumpah / Basi (`Lapor Waste`)** melalui rute khusus `/waste` tanpa membuka akses ubah master bahan baku.
   * Filter riwayat transaksi (pencarian, metode, petugas, rentang tanggal) serta pembatalan transaksi (*void* dengan pengembalian stok otomatis selama belum tutup buku).
3. **📊 Pemilik / Owner (`owner_kedai`)**:
   * Dashboard eksekutif dengan ringkasan omset hari ini, 4 kartu metrik finansial, **peringatan stok bahan baku menipis/habis**, dan **Top 5 Menu Terlaris**.
   * Akses **Monitoring Stok Bahan Baku & Kartu Mutasi (Read-Only)** sesuai kebutuhan fungsional `F-07`.
   * Laporan Laba Rugi lintas tahun lengkap dengan **Sinkronisasi Otomatis & Tutup Buku Bulanan** (mengunci transaksi periode selesai), proporsi pembayaran Tunai vs QRIS, kerugian waste, analisis *Best Seller* & *Slow-Moving* (30 hari), **Export CSV (Excel)**, serta **Cetak Laporan Formal (PDF)**.
   * Pengawasan riwayat rekonsiliasi shift kasir.

---

## ✨ Fitur Utama & Pengembangan Lanjutan

| Kode | Modul / Fitur | Ringkasan Kemampuan | Aktor |
|:---:|---|---|---|
| **Core** | **RBAC & Manajemen Pengguna** | CRUD pengguna 3 peran (`admin`, `kasir`, `pemilik`), dialog konfirmasi hapus, proteksi akun aktif & integritas riwayat transaksi. | Admin |
| **M-01** | **Sinkronisasi & Tutup Buku Laporan + Snapshot HPP** | Rekap laporan otomatis saat transaksi/void, dukungan lintas tahun (`tahun` + `bulan`), snapshot harga jual & HPP pada `detail_transaksis`, serta fitur **Tutup Buku** untuk mengunci transaksi bulanan. | Admin, Pemilik |
| **M-02** | **Pembayaran Riil, Kembalian, & Struk Thermal** | Penyimpanan metode `Tunai`/`QRIS`, kalkulator uang diterima & tombol nominal cepat, perbaikan generator `nomor_transaksi` anti-duplikat harian, serta halaman **Cetak Struk Thermal (`@media print`)**. | Kasir, Admin |
| **M-03** | **Monitoring Stok Pemilik (F-07) & Alert Menipis** | Akses *read-only* `/bahan-baku` & kartu mutasi untuk Pemilik, ambang `stok_minimum` kustom per bahan, dan banner peringatan stok menipis/habis di Dashboard Admin & Pemilik. | Pemilik, Admin |
| **M-04** | **Kartu Mutasi Stok, Restock & Waste/Spoilage** | Audit trail lengkap (`mutasi_bahan_bakus`) untuk penjualan POS, void transaksi, koreksi opname, **Restock Pembelian** (update HPP rata-rata tertimbang), dan **Lapor Waste/Rusak** (termasuk form khusus `/waste` untuk Kasir & Admin). | Admin, Kasir (Waste), Pemilik (RO) |
| **M-05** | **Kategori Menu, Live Search POS & Catatan Barista** | Kategori & toggle aktif/nonaktif menu, *live search* & tab kategori di layar kasir, serta catatan pesanan per item yang tercetak di struk. | Admin, Kasir |
| **M-06** | **Analitik Produk, Filter Periode & Export CSV/PDF** | Top 5 *Best Seller*, daftar *Slow-Moving* (30 hari), proporsi Tunai vs QRIS, filter rentang tanggal pada transaksi & laporan, **Export CSV** kompatibel Excel, serta **Cetak Laporan PDF**. | Pemilik, Admin |
| **M-07** | **Manajemen Shift Kasir & Rekonsiliasi Laci Kas** | Buka shift (modal kas awal), akumulasi otomatis penjualan Tunai/QRIS per shift, dan tutup shift dengan penghitungan selisih uang fisik vs sistem. | Kasir, Admin, Pemilik |
| **M-08** | **Manajemen Kode Promo & Diskon Voucher** | CRUD voucher diskon persentase/nominal dengan syarat minimal belanja & masa berlaku, plus verifikasi kode promo instan di layar kasir. | Admin, Kasir |

---

## 🔐 Matriks Hak Akses (RBAC)

| Rute / Modul | Admin | Kasir | Pemilik |
|---|:---:|:---:|:---:|
| Dashboard Khusus Role (`/admin`, `/kasir`, `/pemilik`) | ✅ | ✅ | ✅ |
| Manajemen Pengguna (`/admin/users/*`) | ✅ CRUD | ❌ 403 | ❌ 403 |
| Manajemen Promo (`/admin/promos/*`) | ✅ CRUD | ❌ 403 | ❌ 403 |
| Master Menu (`/menu`) | ✅ CRUD | 👁️ Read | 👁️ Read |
| Stok Bahan Baku & Kartu Mutasi (`/bahan-baku`, `/mutasi`) | ✅ CRUD + Restock/Waste | ❌ 403 | 👁️ Read-Only (F-07) |
| POS Kasir, Struk, Cek Promo, Lapor Waste (`/transaksi/*`, `/promo/cek`, `/waste`) | ✅ Penuh | ✅ Penuh | ❌ 403 |
| Shift Kasir (`/shift-kasir`) | ✅ Kelola & Audit | ✅ Buka/Tutup Shift | 👁️ Audit Riwayat |
| Laporan, Tutup Buku, Export CSV & Cetak PDF (`/laporan/*`) | ✅ Penuh | ❌ 403 | ✅ Penuh |

---

## 🗄️ Skema Basis Data (Entitas Utama)

* **`users`**: Akun pengguna & peran (`admin`, `kasir`, `pemilik`).
* **`bahan_bakus`**: Master bahan mentah, `stok`, `satuan`, `harga_satuan` (modal), dan `stok_minimum`.
* **`mutasi_bahan_bakus`**: Log audit pergerakan stok (`restock_masuk`, `penjualan_pos`, `void_transaksi`, `waste_rusak`, `koreksi_opname`).
* **`menus`** & **`komposisi_menus`**: Katalog produk (`kategori`, `harga_jual`, `gambar`, `is_aktif`) dan tabel pivot resep bahan baku per porsi.
* **`promos`**: Master kode voucher promo (`kode_promo`, `tipe_potongan`, `nilai`, `minimal_belanja`, `berlaku_sampai`, `is_aktif`).
* **`shift_kasirs`**: Sesi operasional shift kasir (`modal_kas_awal`, `total_tunai_sistem`, `total_qris_sistem`, `uang_fisik_akhir`, `selisih_kas`, `status`).
* **`transaksi_penjualans`** & **`detail_transaksis`**: Header transaksi (`metode_pembayaran`, `subtotal_kotor`, `diskon_nominal`, `kode_promo`, `total_bayar`, `uang_diterima`, `uang_kembalian`, `shift_kasir_id`, `laporan_penjualan_id`) dan rincian item (`harga_satuan`, `hpp_satuan`, `subtotal`, `catatan_item`).
* **`laporan_penjualans`**: Rekapitulasi laba-rugi bulanan (`bulan`, `tahun`, `total_pendapatan`, `total_pengeluaran`, `total_keuntungan`, `total_transaksi`, `status_tutup_buku`).

---

## 🧪 Pengujian Aplikasi (PHPUnit & Playwright QA Suite)

### 1. Feature Testing (PHPUnit)
Pengujian otomatis berbasis Laravel `RefreshDatabase` (SQLite in-memory) mencakup:
* `tests/Feature/AdminMenuDanBahanBakuTest.php`: CRUD menu, resep, upload gambar, stok unit-aware, dan proteksi relasi.
* `tests/Feature/FiturLanjutanPosTest.php`: Transaksi promo & kembalian, cetak struk, auto-sync & tutup buku laporan bulanan, akses stok read-only Pemilik (F-07), restock *moving average* & waste, export CSV & cetak PDF, shift kasir, serta CRUD & verifikasi JSON promo.

### 2. Quality Assurance (QA) Automation Suite — Sesi #13 (Playwright)
Repositori ini tetap mempertahankan **Workspace QA Otomatis** pada direktori [`QA/`](QA/) menggunakan engine **Playwright (Chromium)** dengan metodologi *Black Box Testing* (Equivalence Partitioning, Boundary Value Analysis, RBAC Testing, serta Traceability & Masking):

| Test Case ID | Modul | Skenario Pengujian | Aktor | Tipe Uji | Status |
|:---:|:---:|---|:---:|:---:|:---:|
| **TC000** | ENV | Validasi Ketersediaan Server & Port 8000 | PUBLIC | Environment | **PASS** |
| **TC001–TC006** | M01 | Autentikasi Login Valid (Admin/Kasir/Pemilik), Negative, Boundary & Logout | ALL | Positive/Negative | **PASS** |
| **TC007–TC009** | M02 | RBAC: Guest ke Login, Kasir Ditolak di Bahan Baku, Pemilik Ditolak di POS | ALL | Access Control | **PASS (403)** |
| **TC010–TC011** | M03 | Pendaftaran Bahan Baku & Validasi Batas Stok Negatif | ADMIN | Positive/Boundary | **PASS** |
| **TC012–TC013** | M04 | Kasir Checkout Order Kopi & Pencegahan Keranjang Kosong | KASIR | Workflow/Boundary | **PASS** |
| **TC014** | M05 | Pemilik Memantau Omzet & Laporan Bulanan | PEMILIK | Positive | **PASS** |

Laporan deliverables QA Sesi #13 tersedia di direktori [`QA/reports/`](QA/reports/) (`Dokumentasi_QA_Kelompok_8.pdf`, `Website_QA_Testing_Report.docx`, `Test_Case_Catalogue.xlsx`), tangkapan layar di [`QA/screenshots/`](QA/screenshots/), hasil crawling di [`QA/discovery/`](QA/discovery/), serta catatan temuan di [`QA/bugs/bugs.json`](QA/bugs/bugs.json).

---

## 🗂️ Struktur Direktori Proyek

```text
point-of-service_kedai-kopi/
├── app/
│   ├── Http/Controllers/     # Auth, Dashboard, User, Menu, BahanBaku, Promo, ShiftKasir, Transaksi, Laporan
│   ├── Http/Middleware/      # CheckRole (RBAC Middleware)
│   ├── Models/               # User, Menu, BahanBaku, KomposisiMenu, MutasiBahanBaku, Promo, ShiftKasir, TransaksiPenjualan, DetailTransaksi, LaporanPenjualan
│   └── Services/             # LaporanService (Sinkronisasi & Tutup Buku Bulanan)
├── database/
│   ├── migrations/           # Skema awal + 7 migrasi fitur lanjutan
│   └── seeders/              # UserSeeder & DatabaseSeeder (menu, resep, mutasi awal, promo, laporan)
├── public/                   # Asset publik, build Vite, & unggahan gambar menu
├── resources/views/
│   ├── auth/                 # Halaman login
│   ├── bahan_bakus/          # Master stok, form tambah/edit, & kartu mutasi (restock/waste)
│   ├── dashboard/            # Dashboard Admin, Kasir, dan Pemilik
│   ├── laporans/             # Laporan analitik & template cetak PDF
│   ├── layouts/              # Template induk & navbar dinamis per peran
│   ├── menus/                # Master menu berkategori & resep
│   ├── promos/               # Manajemen kode promo & diskon
│   ├── shifts/               # Buka/tutup shift & rekonsiliasi laci kas
│   ├── transaksis/           # Layar POS kasir, riwayat berfilter, & cetak struk thermal
│   └── users/                # Manajemen akun pengguna sistem
├── routes/web.php            # Definisi rute web & pengelompokan middleware RBAC
├── tests/Feature/            # Feature tests PHPUnit (termasuk FiturLanjutanPosTest)
├── QA/                       # Workspace QA Automation Playwright (Sesi #13)
└── README.md                 # Dokumentasi proyek
```

---

## 🚀 Panduan Instalasi, Migrasi, & Pengujian

### 1. Menjalankan Aplikasi Laravel
```bash
# Salin konfigurasi environment & sesuaikan koneksi database pada .env
cp .env.example .env

# Pasang dependensi backend & frontend (jika baru clone)
composer install
npm install

# Kompilasi aset Tailwind CSS & JS
npm run build

# Jalankan migrasi & seeder (fresh untuk instalasi baru / reset data uji)
php artisan migrate:fresh --seed
# Atau jika ingin mempertahankan data lama di database:
# php artisan migrate

# Jalankan server lokal pada port 8000
php artisan serve
```

### 2. Akun Uji Coba Bawaan (*Seeder*)
* **Admin:** `admin_kopi` / `admin123`
* **Kasir:** `kasir_lutfi` / `kasir123`
* **Pemilik:** `owner_kedai` / `owner123`
* **Kode Promo Bawaan:** `NGOPI10` (Diskon 10%, min. Rp 30.000) & `HEMAT5K` (Potongan Rp 5.000, min. Rp 25.000)

### 3. Menjalankan Feature Test (PHPUnit)
```bash
php artisan test
```

### 4. Menjalankan QA Automation (Playwright)
Buka terminal baru di direktori `QA/` (pastikan server Laravel berjalan di `http://127.0.0.1:8000`):
```bash
cd QA
npm install
npx playwright install chromium
npm test
```

---
*© 2026 Kelompok 8 — Pemrograman Web Lanjut · Program Studi Teknik Informatika · Universitas Hasyim Asy'ari Tebuireng Jombang*
