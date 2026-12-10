<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\LaporanPenjualan;
use App\Models\Menu;
use App\Models\MutasiBahanBaku;
use App\Models\Promo;
use App\Models\ShiftKasir;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard untuk role Admin.
     */
    public function admin(): View
    {
        $totalUsers = User::count();
        $totalMenu = Menu::count();
        $totalBahanBaku = BahanBaku::count();
        $totalTransaksi = TransaksiPenjualan::count();
        $totalPromoAktif = Promo::where('is_aktif', true)->count();
        $shiftAktifCount = ShiftKasir::where('status', 'aktif')->count();

        $omsetHariIni = (float) TransaksiPenjualan::whereDate('tanggal_transaksi', today())->sum('total_bayar');
        $transaksiHariIni = TransaksiPenjualan::whereDate('tanggal_transaksi', today())->count();

        $bahanMenipis = BahanBaku::orderBy('stok', 'asc')
            ->get()
            ->filter(fn (BahanBaku $b): bool => in_array($b->status_kondisi_stok, ['Habis', 'Perlu Ditambah'], true))
            ->values();

        return view('dashboard.admin', compact(
            'totalUsers',
            'totalMenu',
            'totalBahanBaku',
            'totalTransaksi',
            'totalPromoAktif',
            'shiftAktifCount',
            'omsetHariIni',
            'transaksiHariIni',
            'bahanMenipis'
        ));
    }

    /**
     * Dashboard untuk role Kasir.
     */
    public function kasir(): View
    {
        $semuaMenu = Menu::with('komposisiMenus.bahanBaku')->where('is_aktif', true)->get();
        $totalMenu = $semuaMenu->filter(fn (Menu $m): bool => $m->is_tersedia)->count();
        $transaksiKasir = TransaksiPenjualan::where('user_id', auth()->id())->count();
        $omsetHariIni = (float) TransaksiPenjualan::where('user_id', auth()->id())
            ->whereDate('tanggal_transaksi', today())
            ->sum('total_bayar');
        $menus = $semuaMenu->take(6);
        $shiftAktif = ShiftKasir::aktifUntukUser(auth()->id());

        return view('dashboard.kasir', compact(
            'totalMenu',
            'transaksiKasir',
            'omsetHariIni',
            'menus',
            'shiftAktif'
        ));
    }

    /**
     * Dashboard untuk role Pemilik (dengan alert stok F-07, analitik best seller, & ringkasan hari ini).
     */
    public function pemilik(): View
    {
        $totalPendapatan = (float) LaporanPenjualan::sum('total_pendapatan');
        $totalPengeluaran = (float) LaporanPenjualan::sum('total_pengeluaran');
        $totalKeuntungan = (float) LaporanPenjualan::sum('total_keuntungan');
        $rataRataMargin = $totalPendapatan > 0 ? round(($totalKeuntungan / $totalPendapatan) * 100, 1) : 0;
        $totalTransaksi = TransaksiPenjualan::count();
        $laporans = LaporanPenjualan::orderBy('tahun', 'desc')->orderBy('bulan', 'desc')->take(5)->get();

        $omsetHariIni = (float) TransaksiPenjualan::whereDate('tanggal_transaksi', today())->sum('total_bayar');
        $transaksiHariIni = TransaksiPenjualan::whereDate('tanggal_transaksi', today())->count();
        $totalWasteBulanIni = (float) MutasiBahanBaku::where('jenis_mutasi', 'waste_rusak')
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->sum('biaya_total');

        $bahanMenipis = BahanBaku::orderBy('stok', 'asc')
            ->get()
            ->filter(fn (BahanBaku $b): bool => in_array($b->status_kondisi_stok, ['Habis', 'Perlu Ditambah'], true))
            ->values();

        $topMenus = DetailTransaksi::query()
            ->join('menus', 'menus.id', '=', 'detail_transaksis.menu_id')
            ->select(
                'menus.id',
                'menus.nama_menu',
                'menus.kategori',
                DB::raw('SUM(detail_transaksis.jumlah) as total_terjual'),
                DB::raw('SUM(detail_transaksis.subtotal) as total_omset')
            )
            ->groupBy('menus.id', 'menus.nama_menu', 'menus.kategori')
            ->orderByDesc('total_terjual')
            ->limit(5)
            ->get();

        return view('dashboard.pemilik', compact(
            'totalPendapatan',
            'totalPengeluaran',
            'totalKeuntungan',
            'rataRataMargin',
            'totalTransaksi',
            'laporans',
            'omsetHariIni',
            'transaksiHariIni',
            'totalWasteBulanIni',
            'bahanMenipis',
            'topMenus'
        ));
    }
}
