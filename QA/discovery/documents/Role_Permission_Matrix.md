# Role Permission Matrix — POS Kedai Kopi

Berikut adalah matriks hak akses hasil verifikasi Discovery dan Automated Testing:

| Fitur / Halaman | Endpoint | Publik (Guest) | Kasir (`kasir_lutfi`) | Pemilik (`owner_kedai`) | Admin (`admin_kopi`) |
|---|---|:---:|:---:|:---:|:---:|
| Halaman Login | `/login` | ✅ Akses | 🔄 Redirect | 🔄 Redirect | 🔄 Redirect |
| Dashboard Admin | `/admin/dashboard` | ❌ Redirect | ⛔ 403 Forbidden | ⛔ 403 Forbidden | ✅ Akses Penuh |
| Dashboard Kasir | `/kasir/dashboard` | ❌ Redirect | ✅ Akses Penuh | ⛔ 403 Forbidden | ⛔ 403 Forbidden |
| Dashboard Pemilik | `/pemilik/dashboard` | ❌ Redirect | ⛔ 403 Forbidden | ✅ Akses Penuh | ⛔ 403 Forbidden |
| Master Bahan Baku | `/bahan-baku/*` | ❌ Redirect | ⛔ 403 Forbidden | ⛔ 403 Forbidden | ✅ CRUD Penuh |
| Katalog Menu | `/menu` | ❌ Redirect | 👁️ Lihat Menu | 👁️ Lihat Menu | ✅ Akses & CRUD |
| Form Tambah Menu | `/menu/create` | ❌ Redirect | ⛔ 403 Forbidden | ⛔ 403 Forbidden | ✅ Akses Penuh |
| Riwayat Transaksi | `/transaksi` | ❌ Redirect | ✅ Akses | ⛔ 403 Forbidden | ✅ Akses Penuh |
| Catat Transaksi Baru | `/transaksi/create` | ❌ Redirect | ✅ Akses & Checkout | ⛔ 403 Forbidden | ✅ Akses Penuh |
| Laporan Finansial | `/laporan` | ❌ Redirect | ⛔ 403 Forbidden | ✅ Akses & Rekap | ✅ Akses Penuh |

**Keterangan:**
- ✅ **Akses Penuh / Akses**: Diizinkan sesuai tugas operasional.
- 👁️ **Lihat Menu**: Izin baca (*read-only*) untuk memeriksa ketersediaan menu.
- ⛔ **403 Forbidden**: Middleware Laravel `CheckRole` memblokir akses dan menghentikan eksekusi dengan status HTTP 403.
- 🔄 / ❌ **Redirect**: Tamu dialihkan secara aman kembali ke rute `/login`.
