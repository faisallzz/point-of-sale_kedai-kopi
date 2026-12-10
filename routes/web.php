<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BahanBakuController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ShiftKasirController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Redirect root ke halaman login atau dashboard sesuai status autentikasi
Route::get('/', function () {
    if (auth()->check()) {
        return match (auth()->user()->peran) {
            'admin' => redirect()->route('admin.dashboard'),
            'kasir' => redirect()->route('kasir.dashboard'),
            'pemilik' => redirect()->route('pemilik.dashboard'),
            default => redirect()->route('login'),
        };
    }

    return redirect()->route('login');
});

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Rute Role: ADMIN
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

    // Manajemen Pengguna (CRUD)
    Route::resource('users', UserController::class);

    // Manajemen Promo & Diskon (CRUD)
    Route::resource('promos', PromoController::class)->except(['show']);
});

// Modul Master Bahan Baku & Menu (Aksi Tulis/Mutasi Khusus Admin)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/bahan-baku/create', [BahanBakuController::class, 'create'])->name('bahan-baku.create');
    Route::post('/bahan-baku', [BahanBakuController::class, 'store'])->name('bahan-baku.store');
    Route::get('/bahan-baku/{bahan_baku}/edit', [BahanBakuController::class, 'edit'])->name('bahan-baku.edit');
    Route::put('/bahan-baku/{bahan_baku}', [BahanBakuController::class, 'update'])->name('bahan-baku.update');
    Route::delete('/bahan-baku/{bahan_baku}', [BahanBakuController::class, 'destroy'])->name('bahan-baku.destroy');
    Route::post('/bahan-baku/{bahan_baku}/restock', [BahanBakuController::class, 'restock'])->name('bahan-baku.restock');
    Route::post('/bahan-baku/{bahan_baku}/waste', [BahanBakuController::class, 'waste'])->name('bahan-baku.waste');

    Route::get('/menu/create', [MenuController::class, 'create'])->name('menus.create');
    Route::post('/menu', [MenuController::class, 'store'])->name('menus.store');
    Route::get('/menu/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
    Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');
});

// Rute Role: KASIR
Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'kasir'])->name('dashboard');
});

// Rute Role: PEMILIK
Route::middleware(['auth', 'role:pemilik'])->prefix('pemilik')->name('pemilik.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'pemilik'])->name('dashboard');
});

// Rute Berbagi Berdasarkan Matriks Hak Akses

// 1. Melihat Menu (Admin, Kasir, Pemilik)
Route::middleware(['auth', 'role:admin,kasir,pemilik'])->group(function () {
    Route::get('/menu', [MenuController::class, 'index'])->name('menus.index');
    Route::get('/shift-kasir', [ShiftKasirController::class, 'index'])->name('shift-kasir.index');
});

// 2. Monitoring Bahan Baku & Kartu Mutasi Stok (Admin penuh, Pemilik read-only sesuai F-07)
Route::middleware(['auth', 'role:admin,pemilik'])->group(function () {
    Route::get('/bahan-baku', [BahanBakuController::class, 'index'])->name('bahan-baku.index');
    Route::get('/bahan-baku/{bahan_baku}/mutasi', [BahanBakuController::class, 'mutasi'])->name('bahan-baku.mutasi');
});

// 3. Transaksi Penjualan, Struk, Promo Cek, Lapor Waste, & Operasional Shift (Admin & Kasir)
Route::middleware(['auth', 'role:admin,kasir'])->group(function () {
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('/transaksi/create', [TransaksiController::class, 'create'])->name('transaksi.create');
    Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
    Route::get('/transaksi/{transaksi}/struk', [TransaksiController::class, 'struk'])->name('transaksi.struk');
    Route::delete('/transaksi/{transaksi}', [TransaksiController::class, 'destroy'])->name('transaksi.destroy');

    Route::get('/waste', [BahanBakuController::class, 'wasteIndex'])->name('waste.index');
    Route::post('/waste', [BahanBakuController::class, 'wasteStore'])->name('waste.store');

    Route::get('/promo/cek', [PromoController::class, 'cek'])->name('promo.cek');

    Route::post('/shift-kasir/buka', [ShiftKasirController::class, 'buka'])->name('shift-kasir.buka');
    Route::post('/shift-kasir/{shiftKasir}/tutup', [ShiftKasirController::class, 'tutup'])->name('shift-kasir.tutup');
});

// 4. Laporan Penjualan, Sinkronisasi/Tutup Buku, Export CSV & Cetak PDF (Admin & Pemilik)
Route::middleware(['auth', 'role:admin,pemilik'])->group(function () {
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::post('/laporan/rekap', [LaporanController::class, 'rekap'])->name('laporan.rekap');
    Route::get('/laporan/export-csv', [LaporanController::class, 'exportCsv'])->name('laporan.export-csv');
    Route::get('/laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');
});
