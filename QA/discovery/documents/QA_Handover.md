# QA Handover Specification (Gate 5)

## 1. Status Kesiapan Aplikasi
Aplikasi POS Kedai Kopi telah melalui Tahap 1 Discovery dan siap diuji secara otomatis pada Tahap 2.
- **Kondisi Server:** Aktif pada `http://127.0.0.1:8000` (Laravel v13, PHP 8.4).
- **Koneksi Database:** MySQL operasional dengan seeder pengguna, menu, dan bahan baku aktif.
- **Jumlah Halaman Terpetakan:** 40 halaman/rute di seluruh role (Admin, Kasir, Pemilik, Publik).

## 2. Baseline Expected Behavior
1. **Autentikasi:** Sesi login hanya diberikan untuk kredensial valid; password salah memunculkan pesan peringatan; field kosong diblokir validasi formulir.
2. **Access Control:** Proteksi route via middleware `auth` dan `role` (Admin, Kasir, Pemilik) harus mengembalikan HTTP 403 bagi peran yang tidak berwenang.
3. **Master Data:** Input stok bahan baku tidak boleh negatif; form bahan baru tersimpan dan terhubung ke tabel relasional.
4. **Transaksi POS:** Transaksi memerlukan minimal 1 item pesanan terpilih; pesanan berhasil mengurangi stok bahan baku dan mencatat riwayat penjualan.
5. **Laporan Keuangan:** Rekapitulasi omzet dan margin laba ditampilkan secara akurat berdasarkan total transaksi yang tersimpan.

## 3. Konvensi Bukti & Kualitas Pengujian
- Setiap skenario uji menghasilkan tangkapan layar berlabel: `TCxxx_ROLE_FEATURE_STEPxx_STATUS.png`.
- Masking password wajib aktif pada seluruh input tipe password.
- Seluruh riwayat pengujian dicatat ke `results/test-results.json` dan `results/evidence.jsonl`.
