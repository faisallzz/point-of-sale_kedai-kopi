# ☕ Point of Sale (POS) Kedai Kopi
> **Tugas Praktikum Sesi #13 — Pemrograman Web Lanjut**  
> **Topik:** Quality Assurance (QA) Automation & Black Box Testing pada Aplikasi Kelompok  
> **Kelompok:** Kelompok 8 · Kelas Teknik Informatika 5A  
> **Institusi:** Program Studi S1 Teknik Informatika · Universitas Hasyim Asy'ari Tebuireng Jombang

![Build Status](https://img.shields.io/badge/QA%20Automation-Playwright-2EAD33?style=flat-square&logo=playwright&logoColor=white)
![Test Status](https://img.shields.io/badge/Tests-15%20Passed%20%2F%200%20Failed-success?style=flat-square)
![Pass Rate](https://img.shields.io/badge/Pass%20Rate-100%25-brightgreen?style=flat-square)
![Testing Type](https://img.shields.io/badge/Methodology-Black%20Box%20Testing-blue?style=flat-square)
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

**Point of Sale (POS) Kedai Kopi** adalah sistem manajemen penjualan dan persediaan bahan baku terpadu yang dirancang untuk kebutuhan operasional kedai kopi. Sistem mengimplementasikan **Role-Based Access Control (RBAC)** berlapis dengan 3 peran pengguna:

1. **👑 Admin (`admin_kopi`)**: Manajemen akun pengguna, master data bahan baku (satuan, stok awal, harga beli per unit), resep komposisi menu, riwayat transaksi, dan rekapitulasi finansial.
2. **☕ Kasir (`kasir_lutfi`)**: Katalog menu interaktif, pencatatan pesanan kasir, perhitungan subtotal dan diskon/metode bayar, pencatatan transaksi penjualan, serta **pengurangan stok bahan baku secara otomatis** sesuai resep menu yang terjual.
3. **📊 Pemilik / Owner (`owner_kedai`)**: Dashboard pemantauan bisnis, rekapitulasi laporan bulanan, analisis omzet penjualan, total pengeluaran modal bahan (HPP), laba bersih, serta persentase margin keuntungan.

---

## 🧪 Quality Assurance (QA) Automation Suite (Sesi #13)

Sesuai materi perkuliahan **Black Box Testing vs White Box Testing**, repositori ini dilengkapi dengan **Workspace QA Otomatis** pada direktori [`QA/`](QA/) menggunakan engine **Playwright (Chromium)**.

### 📌 Metodologi: Black Box Testing
Pengujian dievaluasi secara independen dari sisi antarmuka pengguna luar (*end-to-end / user journey*) tanpa mengubah atau memanipulasi kode internal controller Laravel:
* **Equivalence Partitioning**: Pemisahan input valid vs input salah pada form autentikasi.
* **Boundary Value Analysis (BVA)**: Pengujian batas bawah stok bahan baku (mencegah stok bernilai negatif `< 0`), batas minimal porsi menu, dan pencegahan checkout transaksi saat keranjang belanja kosong.
* **Role-Based Access Control (RBAC) Testing**: Memastikan middleware Laravel `CheckRole` menolak akses rute yang bukan haknya dengan kode **HTTP 403 Forbidden**.
* **Traceability & Masking**: Seluruh tangkapan layar bukti uji (*screen capture*) menerapkan masking otomatis pada input password demi keamanan kredensial pengguna.

---

### 📊 Rekapitulasi Hasil Pengujian (15/15 Passed)

| Test Case ID | Modul | Skenario Pengujian | Aktor | Tipe Uji | Prioritas | Status |
|:---:|:---:|---|:---:|:---:|:---:|:---:|
| **TC000** | ENV | Validasi Ketersediaan Server & Port 8000 | PUBLIC | Environment | Critical | **PASS** |
| **TC001** | M01 | Login Admin dengan Kredensial Valid | ADMIN | Positive | Critical | **PASS** |
| **TC002** | M01 | Login Kasir dengan Kredensial Valid | KASIR | Positive | Critical | **PASS** |
| **TC003** | M01 | Login Pemilik dengan Kredensial Valid | PEMILIK | Positive | Critical | **PASS** |
| **TC004** | M01 | Login dengan Password Salah Ditolak | PUBLIC | Negative | High | **PASS** |
| **TC005** | M01 | Form Login Wajib Mengisi Field Kosong | PUBLIC | Boundary | Medium | **PASS** |
| **TC006** | M01 | Logout Sesi Pengguna Mengembalikan ke Login | ADMIN | Positive | High | **PASS** |
| **TC007** | M02 | Pengunjung Tanpa Login Dialihkan ke Login | PUBLIC | Access Control | Critical | **PASS** |
| **TC008** | M02 | Kasir Dibatasi dari Akses Master Bahan Baku | KASIR | Access Control | Critical | **PASS (403)** |
| **TC009** | M02 | Pemilik Dibatasi dari Form Transaksi Kasir | PEMILIK | Access Control | High | **PASS (403)** |
| **TC010** | M03 | Pendaftaran Bahan Baku Baru Berhasil Disimpan | ADMIN | Positive | High | **PASS** |
| **TC011** | M03 | Validasi Input Batas Stok Negatif Ditolak | ADMIN | Boundary | Medium | **PASS** |
| **TC012** | M04 | Kasir Menyelesaikan Order Kopi & Checkout | KASIR | Workflow | Critical | **PASS** |
| **TC013** | M04 | Pencegahan Transaksi saat Keranjang Kosong | KASIR | Boundary | High | **PASS** |
| **TC014** | M05 | Pemilik Memantau Omzet & Laporan Bulanan | PEMILIK | Positive | High | **PASS** |

---

## 📂 Berkas & Laporan Pengujian (Deliverables Sesi 13)

Dokumentasi lengkap hasil pengujian telah di-generate ke dalam folder [`QA/reports/`](QA/reports/):

* 📄 **[Dokumentasi_QA_Kelompok_8.pdf](QA/reports/Dokumentasi_QA_Kelompok_8.pdf)**: Laporan resmi format PDF lengkap dengan cover, landasan teori Black Box vs White Box, matriks hak akses, katalog test case, tangkapan layar bukti eksekusi, analisis bug/discrepancy, dan tanda tangan pengesahan.
* 📝 **[Website_QA_Testing_Report.docx](QA/reports/Website_QA_Testing_Report.docx)**: Salinan laporan dalam format dokumen Microsoft Word.
* 📊 **[Test_Case_Catalogue.xlsx](QA/reports/Test_Case_Catalogue.xlsx)**: Rekapitulasi katalog test case lengkap dalam format Microsoft Excel.
* 📸 **[QA/screenshots/](QA/screenshots/)**: Direktori berisi tangkapan layar aktual berlabel format standar `TCxxx_ROLE_FEATURE_STEPxx_STATUS.png`.
* 🗺️ **[QA/discovery/](QA/discovery/)**: Hasil crawling 40 halaman aplikasi, data JSON per peran, dan diagram alur sistem Mermaid.
* 🐛 **[QA/bugs/bugs.json](QA/bugs/bugs.json)**: Catatan evaluasi temuan dan discrepancy hasil pengujian.

---

## 🗂️ Struktur Direktori Proyek

```text
point-of-service_kedai-kopi/
├── app/                      # Controller, Model Eloquent, Middleware Laravel
├── bootstrap/                # Inisialisasi framework
├── config/                   # Konfigurasi aplikasi
├── database/                 # Migrasi & Seeder (UserSeeder, MenuSeeder, BahanBakuSeeder)
├── public/                   # Asset publik & direktori unggahan gambar menu
├── resources/                # View Blade template & Tailwind CSS
├── routes/                   # Definisi rute web & proteksi middleware
├── QA/                       # WORKSPACE QUALITY ASSURANCE (SESI #13)
│   ├── tests/                # Spec pengujian Playwright (01-auth s.d. 05-laporan)
│   ├── reports/              # Dokumen Laporan (PDF, DOCX, XLSX)
│   ├── screenshots/          # Bukti tangkapan layar aktual (PASS/FAIL)
│   ├── discovery/            # Data crawler, diagram, dan dokumen discovery
│   ├── bugs/                 # bugs.json (analisis temuan uji)
│   ├── lib/                  # Fixture bukti, reporter, dan environment loader
│   ├── scripts/              # Skrip otomasi crawler, PDF generator, & report builder
│   ├── package.json          # Dependensi Playwright
│   └── playwright.config.js  # Konfigurasi headless testing Playwright
├── README.md                 # Dokumentasi utama proyek & pengujian
└── composer.json             # Dependensi Laravel
```

---

## 🚀 Panduan Menjalankan Aplikasi & Pengujian

### 1. Menjalankan Aplikasi Laravel
```bash
# Salin konfigurasi environment & sesuaikan basis data
cp .env.example .env

# Jalankan migrasi dan seeder awal
php artisan migrate:fresh --seed

# Nyalakan server lokal pada port 8000
php artisan serve
```

### 2. Akun Uji Coba Bawaan (*Seeder*)
* **Admin:** `admin_kopi` / `admin123`
* **Kasir:** `kasir_lutfi` / `kasir123`
* **Pemilik:** `owner_kedai` / `owner123`

### 3. Menjalankan QA Automation (Playwright)
Buka terminal baru di direktori `QA/`:
```bash
cd QA

# Pasang dependensi pengujian
npm install
npx playwright install chromium

# Jalankan seluruh skenario pengujian otomatis
npm test

# (Opsional) Jalankan mode visual / browser terbuka
npm run test:headed

# (Opsional) Buka laporan HTML interaktif Playwright
npm run report:html
```

---
*© 2026 Kelompok 8 — Pemrograman Web Lanjut · Program Studi Teknik Informatika · Universitas Hasyim Asy'ari Tebuireng Jombang*