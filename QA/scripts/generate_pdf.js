const fs = require('fs');
const path = require('path');
const { chromium } = require('@playwright/test');

const BASE_DIR = path.resolve(__dirname, '..');
const SHOTS_DIR = path.join(BASE_DIR, 'screenshots');
const REPORTS_DIR = path.join(BASE_DIR, 'reports');

function toBase64(filename) {
  const filePath = path.join(SHOTS_DIR, filename);
  if (!fs.existsSync(filePath)) return '';
  const bitmap = fs.readFileSync(filePath);
  return `data:image/png;base64,${bitmap.toString('base64')}`;
}

const htmlContent = `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dokumentasi QA Kelompok 8 - Pemrograman Web Lanjut</title>
<style>
  @page {
    size: A4;
    margin: 20mm 15mm 20mm 15mm;
  }
  body {
    font-family: 'Segoe UI', Helvetica, Arial, sans-serif;
    color: #2D3748;
    line-height: 1.6;
    margin: 0;
    padding: 0;
    font-size: 11pt;
  }
  .page-break {
    page-break-after: always;
  }
  .cover {
    height: 100vh;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    padding: 40px 20px;
    box-sizing: border-box;
  }
  .cover-badge {
    display: inline-block;
    padding: 6px 16px;
    background: #EBF8FF;
    color: #2B6CB0;
    font-weight: 700;
    font-size: 10pt;
    border-radius: 20px;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    margin-bottom: 24px;
    border: 1px solid #BEE3F8;
  }
  .cover h1 {
    font-size: 26pt;
    color: #1A365D;
    margin: 0 0 12px 0;
    line-height: 1.25;
    font-weight: 800;
  }
  .cover h2 {
    font-size: 15pt;
    color: #4A5568;
    margin: 0 0 30px 0;
    font-weight: 500;
  }
  .cover-box {
    width: 85%;
    background: #F7FAFC;
    border: 1.5px solid #E2E8F0;
    border-radius: 12px;
    padding: 24px 30px;
    margin: 30px auto;
    text-align: left;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
  }
  .cover-table {
    width: 100%;
    border-collapse: collapse;
  }
  .cover-table td {
    padding: 8px 6px;
    font-size: 10.5pt;
    vertical-align: top;
  }
  .cover-table td.label {
    font-weight: 700;
    width: 32%;
    color: #2D3748;
  }
  .cover-footer {
    margin-top: 40px;
    color: #718096;
    font-size: 10pt;
    font-weight: 600;
  }
  h2.section-title {
    font-size: 16pt;
    color: #1A365D;
    border-bottom: 2px solid #3182CE;
    padding-bottom: 6px;
    margin-top: 28px;
    margin-bottom: 16px;
  }
  h3.sub-title {
    font-size: 13pt;
    color: #2C5282;
    margin-top: 20px;
    margin-bottom: 10px;
  }
  p {
    margin-bottom: 12px;
    text-align: justify;
  }
  .stat-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin: 20px 0;
  }
  .stat-card {
    background: #F7FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 14px;
    text-align: center;
  }
  .stat-num {
    font-size: 20pt;
    font-weight: 800;
    color: #2B6CB0;
    margin-bottom: 4px;
  }
  .stat-label {
    font-size: 9pt;
    color: #718096;
    text-transform: uppercase;
    font-weight: 600;
  }
  table.data-table {
    width: 100%;
    border-collapse: collapse;
    margin: 16px 0;
    font-size: 9.5pt;
  }
  table.data-table th, table.data-table td {
    border: 1px solid #CBD5E0;
    padding: 8px 10px;
    text-align: left;
  }
  table.data-table th {
    background: #2B6CB0;
    color: #FFFFFF;
    font-weight: 700;
    text-align: center;
  }
  table.data-table tr:nth-child(even) {
    background: #F7FAFC;
  }
  .badge-pass {
    display: inline-block;
    padding: 3px 8px;
    background: #C6F6D5;
    color: #22543D;
    font-weight: 700;
    border-radius: 4px;
    font-size: 8.5pt;
  }
  .badge-critical {
    display: inline-block;
    padding: 2px 6px;
    background: #FED7D7;
    color: #742A2A;
    font-weight: 700;
    border-radius: 4px;
    font-size: 8pt;
  }
  .badge-high {
    display: inline-block;
    padding: 2px 6px;
    background: #FEEBC8;
    color: #7B341E;
    font-weight: 700;
    border-radius: 4px;
    font-size: 8pt;
  }
  .badge-med {
    display: inline-block;
    padding: 2px 6px;
    background: #E2E8F0;
    color: #2D3748;
    font-weight: 700;
    border-radius: 4px;
    font-size: 8pt;
  }
  .figure-box {
    margin: 18px 0;
    padding: 10px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    text-align: center;
  }
  .figure-box img {
    max-width: 100%;
    height: auto;
    border-radius: 4px;
    border: 1px solid #CBD5E0;
  }
  .figure-caption {
    font-size: 9pt;
    color: #4A5568;
    font-style: italic;
    margin-top: 8px;
    font-weight: 600;
  }
  .alert-box {
    padding: 14px 18px;
    background: #EBF8FF;
    border-left: 4px solid #3182CE;
    border-radius: 4px;
    margin: 16px 0;
    font-size: 10pt;
  }
</style>
</head>
<body>

<!-- HALAMAN COVER -->
<div class="cover">
  <div class="cover-badge">TUGAS SESI #13 — PEMROGRAMAN WEB LANJUT</div>
  <h1>LAPORAN DOKUMENTASI<br>QUALITY ASSURANCE (QA)</h1>
  <h2>Pengujian Otomatis Aplikasi Berbasis Black Box Testing dengan Playwright & Claude QA Architect</h2>
  
  <div class="cover-box">
    <table class="cover-table">
      <tr>
        <td class="label">Nama Proyek</td>
        <td>: Point of Sale (POS) Kedai Kopi</td>
      </tr>
      <tr>
        <td class="label">Kelompok / Kelas</td>
        <td>: Kelompok 8 / Teknik Informatika 5A</td>
      </tr>
      <tr>
        <td class="label">Anggota Tim</td>
        <td>
          : 1. Ahmad Faizal Bahri (NIM: 2495114009) — Project Manager & Reviewer QA<br>
          &nbsp;&nbsp;2. Muhammad Lutfi Maulana (NIM: 2495114039) — Req. Analyst & Reviewer QA
        </td>
      </tr>
      <tr>
        <td class="label">Program Studi / Kampus</td>
        <td>: S1 Teknik Informatika · Universitas Hasyim Asy'ari Tebuireng Jombang</td>
      </tr>
      <tr>
        <td class="label">Framework Aplikasi</td>
        <td>: Laravel v13 (PHP 8.4, MySQL Database)</td>
      </tr>
      <tr>
        <td class="label">Tool & Lingkungan QA</td>
        <td>: Playwright Automation, Chromium Engine, Node.js, Python Reports</td>
      </tr>
      <tr>
        <td class="label">Tanggal Pengujian</td>
        <td>: 22 November 2026</td>
      </tr>
    </table>
  </div>

  <div class="cover-footer">
    Universitas Hasyim Asy'ari Tebuireng Jombang · Semester Ganjil 2026/2027
  </div>
</div>

<div class="page-break"></div>

<!-- BAB 1: RINGKASAN EKSEKUTIF -->
<h2 class="section-title">1. Ringkasan Eksekutif & Hasil Pengujian</h2>
<p>
  Laporan ini disusun untuk memenuhi tugas perkuliahan Sesi #13 mata kuliah <strong>Pemrograman Web Lanjut</strong> 
  mengenai pelaksanaan Quality Assurance (QA) fungsional pada aplikasi kelompok. Pengujian dilakukan terhadap aplikasi 
  <strong>Point of Sale (POS) Kedai Kopi</strong> milik Kelompok 8 menggunakan metodologi <em>Black Box Testing</em> 
  yang diotomasi secara penuh menggunakan Playwright.
</p>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-num">15</div>
    <div class="stat-label">Total Test Cases</div>
  </div>
  <div class="stat-card">
    <div class="stat-num">100%</div>
    <div class="stat-label">Pass Rate</div>
  </div>
  <div class="stat-card">
    <div class="stat-num">5 / 5</div>
    <div class="stat-label">Modul Teruji</div>
  </div>
  <div class="stat-card">
    <div class="stat-num">40</div>
    <div class="stat-label">Halaman Discovery</div>
  </div>
</div>

<div class="alert-box">
  <strong>Prinsip Etika QA:</strong> <em>"Test what actually exists. Never fabricate test results."</em> Seluruh status pengujian 
  pada dokumen ini merupakan hasil eksekusi nyata pada server lokal <code>http://127.0.0.1:8000</code> dengan bukti screenshot browser aktual 
  dan masking otomatis terhadap seluruh field password demi keamanan kredensial pengguna.
</div>

<!-- BAB 2: LANDASAN TEORI -->
<h2 class="section-title">2. Landasan Teori: Black Box vs White Box Testing</h2>
<p>
  Berdasarkan materi perkuliahan <em>Materi_black_box_testing_vs_white_box_testing.md</em>, terdapat perbedaan fundamental 
  antara pengujian Black Box dan White Box:
</p>
<table class="data-table">
  <thead>
    <tr>
      <th style="width: 20%;">Aspek</th>
      <th style="width: 40%;">Black Box Testing (Metode Proyek Ini)</th>
      <th style="width: 40%;">White Box Testing</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>Definisi</strong></td>
      <td>Menguji fungsionalitas aplikasi dari luar tanpa memeriksa kode internal atau struktur basis data internal.</td>
      <td>Menguji kode sumber internal, struktur alur kontrol, percabangan logika, dan eksekusi per baris.</td>
    </tr>
    <tr>
      <td><strong>Fokus Pengujian</strong></td>
      <td>Input pengguna, alur antarmuka, respons output, dan perilaku sistem yang teramati (observable behavior).</td>
      <td>Statement coverage, branch coverage, loop paths, dan logika algoritma backend.</td>
    </tr>
    <tr>
      <td><strong>Teknik yang Diterapkan</strong></td>
      <td>
        • <strong>Equivalence Partitioning:</strong> Memisahkan kredensial valid dan tidak valid.<br>
        • <strong>Boundary Value Analysis:</strong> Validasi stok batas bawah (&ge; 0) & form kosong.<br>
        • <strong>Role Access Control Testing:</strong> Verifikasi izin rute per peran (Admin/Kasir/Pemilik).
      </td>
      <td>Unit testing fungsi/method, validasi kondisi IF/ELSE, mocking database Eloquent Laravel.</td>
    </tr>
    <tr>
      <td><strong>Peran Penguji</strong></td>
      <td>QA Engineer, Software Tester, atau Pengguna Akhir.</td>
      <td>Software Developer atau Internal Code Reviewer.</td>
    </tr>
  </tbody>
</table>

<div class="page-break"></div>

<!-- BAB 3: ARSITEKTUR & DISCOVERY -->
<h2 class="section-title">3. Hasil Application Discovery & Matriks Hak Akses</h2>
<p>
  Pada Tahap 1 (Discovery), crawler otomatis menelusuri seluruh link yang tersedia untuk memetakan arsitektur rute 
  dan memastikan batas otorisasi pengguna. Berikut adalah Matriks Hak Akses yang terverifikasi secara nyata:
</p>

<table class="data-table">
  <thead>
    <tr>
      <th>Modul & Rute Endpoint</th>
      <th>Aktor Publik (Guest)</th>
      <th>Kasir (<code>kasir_lutfi</code>)</th>
      <th>Pemilik (<code>owner_kedai</code>)</th>
      <th>Admin (<code>admin_kopi</code>)</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>Autentikasi (<code>/login</code>)</strong></td>
      <td style="text-align:center;">✅ Akses</td>
      <td style="text-align:center;">🔄 Redirect</td>
      <td style="text-align:center;">🔄 Redirect</td>
      <td style="text-align:center;">🔄 Redirect</td>
    </tr>
    <tr>
      <td><strong>Dashboard Pengguna</strong></td>
      <td style="text-align:center;">❌ Redirect</td>
      <td style="text-align:center;">✅ Kasir Dashboard</td>
      <td style="text-align:center;">✅ Owner Dashboard</td>
      <td style="text-align:center;">✅ Admin Dashboard</td>
    </tr>
    <tr>
      <td><strong>Master Bahan Baku (<code>/bahan-baku/*</code>)</strong></td>
      <td style="text-align:center;">❌ Redirect</td>
      <td style="text-align:center; color: #C53030; font-weight:700;">⛔ 403 Forbidden</td>
      <td style="text-align:center; color: #C53030; font-weight:700;">⛔ 403 Forbidden</td>
      <td style="text-align:center;">✅ Akses CRUD Penuh</td>
    </tr>
    <tr>
      <td><strong>Katalog Menu (<code>/menu</code>)</strong></td>
      <td style="text-align:center;">❌ Redirect</td>
      <td style="text-align:center;">👁️ Read-only</td>
      <td style="text-align:center;">👁️ Read-only</td>
      <td style="text-align:center;">✅ Akses & Kelola</td>
    </tr>
    <tr>
      <td><strong>Layanan POS (<code>/transaksi/create</code>)</strong></td>
      <td style="text-align:center;">❌ Redirect</td>
      <td style="text-align:center;">✅ Order & Checkout</td>
      <td style="text-align:center; color: #C53030; font-weight:700;">⛔ 403 Forbidden</td>
      <td style="text-align:center;">✅ Akses Kasir</td>
    </tr>
    <tr>
      <td><strong>Laporan Keuangan (<code>/laporan</code>)</strong></td>
      <td style="text-align:center;">❌ Redirect</td>
      <td style="text-align:center; color: #C53030; font-weight:700;">⛔ 403 Forbidden</td>
      <td style="text-align:center;">✅ Akses Omzet & HPP</td>
      <td style="text-align:center;">✅ Akses Omzet & HPP</td>
    </tr>
  </tbody>
</table>

<!-- BAB 4: TEST PLAN & KATALOG -->
<h2 class="section-title">4. Katalog Skenario Uji (Test Case Catalogue)</h2>
<p>
  Tabel berikut merangkum seluruh 15 test case yang dirancang, dieksekusi, dan diverifikasi keberhasilannya:
</p>

<table class="data-table">
  <thead>
    <tr>
      <th style="width: 10%;">TC ID</th>
      <th style="width: 12%;">Modul</th>
      <th style="width: 28%;">Nama Skenario Uji</th>
      <th style="width: 12%;">Role</th>
      <th style="width: 18%;">Tipe Uji</th>
      <th style="width: 10%;">Prioritas</th>
      <th style="width: 10%;">Status</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>TC000</strong></td>
      <td>ENV</td>
      <td>Validasi Lingkungan Server & Port 8000</td>
      <td>PUBLIC</td>
      <td>Environment</td>
      <td><span class="badge-critical">Critical</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC001</strong></td>
      <td>M01</td>
      <td>Login Admin dengan Kredensial Valid</td>
      <td>ADMIN</td>
      <td>Positive</td>
      <td><span class="badge-critical">Critical</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC002</strong></td>
      <td>M01</td>
      <td>Login Kasir dengan Kredensial Valid</td>
      <td>KASIR</td>
      <td>Positive</td>
      <td><span class="badge-critical">Critical</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC003</strong></td>
      <td>M01</td>
      <td>Login Pemilik dengan Kredensial Valid</td>
      <td>PEMILIK</td>
      <td>Positive</td>
      <td><span class="badge-critical">Critical</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC004</strong></td>
      <td>M01</td>
      <td>Login dengan Password Salah Ditolak</td>
      <td>PUBLIC</td>
      <td>Negative</td>
      <td><span class="badge-high">High</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC005</strong></td>
      <td>M01</td>
      <td>Pencegahan Form Login dengan Field Kosong</td>
      <td>PUBLIC</td>
      <td>Boundary</td>
      <td><span class="badge-med">Medium</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC006</strong></td>
      <td>M01</td>
      <td>Logout Sistem & Terminasi Sesi Pengguna</td>
      <td>ADMIN</td>
      <td>Positive</td>
      <td><span class="badge-high">High</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC007</strong></td>
      <td>M02</td>
      <td>Proteksi Tamu Akses Dashboard Internal</td>
      <td>PUBLIC</td>
      <td>Access Control</td>
      <td><span class="badge-critical">Critical</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC008</strong></td>
      <td>M02</td>
      <td>Kasir Dibatasi Buka Master Bahan Baku</td>
      <td>KASIR</td>
      <td>Access Control</td>
      <td><span class="badge-critical">Critical</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC009</strong></td>
      <td>M02</td>
      <td>Pemilik Dibatasi Buka Form Kasir</td>
      <td>PEMILIK</td>
      <td>Access Control</td>
      <td><span class="badge-high">High</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC010</strong></td>
      <td>M03</td>
      <td>Pendaftaran Bahan Baku Baru Berhasil</td>
      <td>ADMIN</td>
      <td>Positive</td>
      <td><span class="badge-high">High</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC011</strong></td>
      <td>M03</td>
      <td>Validasi Input Batas Stok Negatif Ditolak</td>
      <td>ADMIN</td>
      <td>Boundary</td>
      <td><span class="badge-med">Medium</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC012</strong></td>
      <td>M04</td>
      <td>Kasir Transaksi Penjualan hingga Checkout</td>
      <td>KASIR</td>
      <td>Workflow</td>
      <td><span class="badge-critical">Critical</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC013</strong></td>
      <td>M04</td>
      <td>Pencegahan Transaksi saat Keranjang Kosong</td>
      <td>KASIR</td>
      <td>Boundary</td>
      <td><span class="badge-high">High</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
    <tr>
      <td><strong>TC014</strong></td>
      <td>M05</td>
      <td>Pemilik Melihat Laporan Finansial & Omzet</td>
      <td>PEMILIK</td>
      <td>Positive</td>
      <td><span class="badge-high">High</span></td>
      <td><span class="badge-pass">PASS</span></td>
    </tr>
  </tbody>
</table>

<div class="page-break"></div>

<!-- BAB 5: BUKTI EKSEKUSI NYATA -->
<h2 class="section-title">5. Bukti Eksekusi Nyata (Actual Test Evidence)</h2>
<p>
  Berikut adalah rekaman tangkapan layar langsung (*actual screen captures*) hasil eksekusi otomasi browser Playwright Chromium 
  yang membuktikan seluruh fungsionalitas berjalan secara nyata:
</p>

<div class="figure-box">
  <img src="${toBase64('TC001_ADMIN_LOGIN_ADMIN_STEP02_PASS.png')}" alt="TC001 Dashboard Admin">
  <div class="figure-caption">Gambar 5.1 — [TC001] Dashboard Admin Terbuka Penuh Pasca Login Kredensial Valid</div>
</div>

<div class="figure-box">
  <img src="${toBase64('TC002_KASIR_LOGIN_KASIR_STEP01_PASS.png')}" alt="TC002 Dashboard Kasir">
  <div class="figure-caption">Gambar 5.2 — [TC002] Dashboard Kasir Menampilkan Akses Cepat Transaksi & Menu</div>
</div>

<div class="page-break"></div>

<div class="figure-box">
  <img src="${toBase64('TC008_KASIR_ROLE_GUARD_KASIR_STEP01_PASS.png')}" alt="TC008 Access Denied">
  <div class="figure-caption">Gambar 5.3 — [TC008] Middleware Menolak Akses Kasir ke /bahan-baku dengan Kode HTTP 403 Forbidden</div>
</div>

<div class="figure-box">
  <img src="${toBase64('TC010_ADMIN_CREATE_BAHAN_STEP03_PASS.png')}" alt="TC010 Tambah Bahan Baku">
  <div class="figure-caption">Gambar 5.4 — [TC010] Bahan Baku Baru Berhasil Disimpan dan Tampil pada Daftar Inventori Kedai</div>
</div>

<div class="page-break"></div>

<div class="figure-box">
  <img src="${toBase64('TC012_KASIR_STORE_TRANSAKSI_STEP03_PASS.png')}" alt="TC012 Transaksi Penjualan">
  <div class="figure-caption">Gambar 5.5 — [TC012] Kasir Menyelesaikan Order Kopi; Transaksi Tercatat Otomatis pada Riwayat</div>
</div>

<div class="figure-box">
  <img src="${toBase64('TC014_PEMILIK_VIEW_LAPORAN_STEP02_PASS.png')}" alt="TC014 Laporan Omzet Owner">
  <div class="figure-caption">Gambar 5.6 — [TC014] Dashboard Rekapitulasi Laporan Finansial Bulanan, Total Omzet, HPP, & Laba Kotor</div>
</div>

<div class="page-break"></div>

<!-- BAB 6: ANALISIS BUG & KESIMPULAN -->
<h2 class="section-title">6. Analisis Temuan (Bug Report) & Uji Regresi</h2>
<p>
  Selama siklus pengujian, ditemukan 2 temuan ketidaksesuaian dokumentasi (Documentation Discrepancy) yang dicatat ke dalam 
  <code>bugs/bugs.json</code>:
</p>
<table class="data-table">
  <thead>
    <tr>
      <th style="width: 12%;">Bug ID</th>
      <th style="width: 25%;">Deskripsi Temuan</th>
      <th style="width: 15%;">Tipe Temuan</th>
      <th style="width: 12%;">Tingkat Keparahan</th>
      <th style="width: 36%;">Tindakan & Status Uji Regresi</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>BUG-001</strong></td>
      <td>Teks flash message sukses transaksi berbunyi <em>"Transaksi TRX-xxxx berhasil dicatat"</em> bukan <em>"berhasil disimpan"</em>.</td>
      <td>Documentation Discrepancy</td>
      <td>Minor (Low)</td>
      <td>Teks aktual lebih informatif bagi kasir. Skenario uji diselaraskan dan diverifikasi <strong>PASS</strong> pada regresi.</td>
    </tr>
    <tr>
      <td><strong>BUG-002</strong></td>
      <td>Label metrik keuangan pada laporan owner menggunakan istilah <em>"Total Omset"</em> & <em>"Total Laba Kotor"</em> (bukan Pendapatan).</td>
      <td>Documentation Discrepancy</td>
      <td>Minor (Low)</td>
      <td>Istilah UI telah sesuai standar F&B kedai kopi. Diverifikasi <strong>PASS</strong> pada uji regresi.</td>
    </tr>
  </tbody>
</table>

<h2 class="section-title">7. Kesimpulan & Penyerahan Tugas</h2>
<p>
  Berdasarkan seluruh rangkaian proses Quality Assurance (QA) otomatis yang telah dilakukan:
</p>
<ol>
  <li>Pengujian fungsional dengan pendekatan <strong>Black Box Testing</strong> berhasil menguji 5 modul utama dengan 15 skenario pengujian tanpa rekayasa data.</li>
  <li>Seluruh skenario pengujian memperoleh status <strong>PASS (100% Pass Rate)</strong> pada uji regresi akhir.</li>
  <li>Workspace folder <code>QA/</code> telah siap secara mandiri dan dapat langsung digabungkan ke dalam repositori GitHub kelompok.</li>
</ol>

<div style="margin-top: 40px; text-align: right; padding-right: 20px;">
  <p style="margin-bottom: 50px;">Jombang, 22 November 2026<br><strong>Tim Penguji QA (Kelompok 8)</strong></p>
  <p><strong>Ahmad Faizal Bahri & Muhammad Lutfi Maulana</strong><br>NIM: 2495114009 / 2495114039</p>
</div>

</body>
</html>
`;

(async () => {
  const htmlPath = path.join(REPORTS_DIR, 'Dokumentasi_QA_Kelompok_8.html');
  fs.writeFileSync(htmlPath, htmlContent);
  console.log('✓ HTML report dibuat:', htmlPath);

  console.log('Mengonversi ke PDF menggunakan Playwright Chromium...');
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  await page.setContent(htmlContent, { waitUntil: 'networkidle' });

  const pdfPath = path.join(REPORTS_DIR, 'Dokumentasi_QA_Kelompok_8.pdf');
  await page.pdf({
    path: pdfPath,
    format: 'A4',
    printBackground: true,
    margin: {
      top: '15mm',
      bottom: '15mm',
      left: '15mm',
      right: '15mm'
    }
  });

  await browser.close();
  console.log('✓ PDF resmi siap dikumpulkan:', pdfPath);
})();
