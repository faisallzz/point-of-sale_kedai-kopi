# Application Overview — POS Kedai Kopi
**Proyek:** Point of Sale (POS) Kedai Kopi  
**Kelompok:** Kelompok 8 (Ahmad Faizal Bahri & Muhammad Lutfi Maulana)  
**Mata Kuliah:** Pemrograman Web Lanjut (Sesi 13)  
**Lingkungan Uji:** Local (`http://127.0.0.1:8000`)  
**Metodologi Pengujian:** Black Box Testing (Automation via Playwright & Chromium)

---

## 1. Profil Aplikasi
Aplikasi Web Point of Sale (POS) Kedai Kopi merupakan sistem operasional penjualan dan manajemen persediaan bahan baku kedai kopi terintegrasi. Sistem menangani multi-role operasional kedai kopi:
1. **Admin (`admin_kopi`)**: Manajemen pengguna, data master bahan baku, resep menu, transaksi, dan laporan.
2. **Kasir (`kasir_lutfi`)**: Layanan pemesanan dan checkout transaksi penjualan dengan kalkulasi otomatis pemotongan stok bahan baku.
3. **Pemilik (`owner_kedai`)**: Pemantauan kinerja finansial, omzet, HPP, laba kotor, dan rekapitulasi data penjualan bulanan.

## 2. Arsitektur Modul & Endpoint Utama
| Modul ID | Nama Modul | Rute URL | Role Pengakses |
|---|---|---|---|
| M01 | Autentikasi & Sesi | `/login`, `/logout` | Publik, Admin, Kasir, Pemilik |
| M02 | Dashboard Pengguna | `/admin/dashboard`, `/kasir/dashboard`, `/pemilik/dashboard` | Admin, Kasir, Pemilik (sesuai peran) |
| M03 | Master Bahan Baku | `/bahan-baku`, `/bahan-baku/create`, `/bahan-baku/{id}/edit` | Khusus Admin |
| M04 | Master Menu & Resep | `/menu`, `/menu/create`, `/menu/{id}/edit` | Admin (CRUD), Kasir & Pemilik (Read-only) |
| M05 | POS & Transaksi | `/transaksi`, `/transaksi/create` | Kasir & Admin |
| M06 | Laporan Keuangan | `/laporan` | Pemilik & Admin |

## 3. Karakteristik & Keterbatasan Pengujian
- **Pengujian Fungsional Black Box:** Seluruh pengujian diverifikasi dari perspektif pengguna luar tanpa mengubah struktur internal model atau controller Laravel.
- **Isolasi Lingkungan:** Pengujian dijalankan pada server lokal port 8000.
- **Kerahasiaan Kredensial:** Seluruh password pada tangkapan layar otomatis ditutup (*masked*) menggunakan fixture Playwright.
