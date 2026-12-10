<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\LaporanPenjualan;
use App\Models\Menu;
use App\Models\MutasiBahanBaku;
use App\Models\TransaksiPenjualan;
use App\Services\LaporanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    /**
     * Menampilkan laporan penjualan, analitik menu terlaris, proporsi pembayaran, & kontrol tutup buku (Admin dan Pemilik).
     */
    public function index(Request $request): View
    {
        $tahunFilter = $request->filled('tahun') ? (int) $request->input('tahun') : null;
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalAkhir = $request->input('tanggal_akhir');

        $laporanQuery = LaporanPenjualan::query()
            ->when($tahunFilter, fn ($q) => $q->where('tahun', $tahunFilter))
            ->orderBy('tahun', 'desc')
            ->orderBy('bulan', 'desc');

        $laporans = (clone $laporanQuery)->paginate(10)->withQueryString();

        $totalOmset = (float) (clone $laporanQuery)->sum('total_pendapatan');
        $totalPengeluaran = (float) (clone $laporanQuery)->sum('total_pengeluaran');
        $totalKeuntungan = (float) (clone $laporanQuery)->sum('total_keuntungan');
        $rataRataMargin = $totalOmset > 0 ? round(($totalKeuntungan / $totalOmset) * 100, 1) : 0;

        // Ringkasan Hari Ini (Live)
        $omsetHariIni = (float) TransaksiPenjualan::whereDate('tanggal_transaksi', today())->sum('total_bayar');
        $transaksiHariIni = TransaksiPenjualan::whereDate('tanggal_transaksi', today())->count();

        // Filter query transaksi untuk analitik metode pembayaran, best seller, & waste
        $trxAnalyticsQuery = TransaksiPenjualan::query()
            ->when($tahunFilter, fn ($q) => $q->whereYear('tanggal_transaksi', $tahunFilter))
            ->when($tanggalMulai, fn ($q) => $q->whereDate('tanggal_transaksi', '>=', $tanggalMulai))
            ->when($tanggalAkhir, fn ($q) => $q->whereDate('tanggal_transaksi', '<=', $tanggalAkhir));

        $totalTunai = (float) (clone $trxAnalyticsQuery)->where('metode_pembayaran', 'tunai')->sum('total_bayar');
        $jumlahTunai = (clone $trxAnalyticsQuery)->where('metode_pembayaran', 'tunai')->count();
        $totalQris = (float) (clone $trxAnalyticsQuery)->where('metode_pembayaran', 'qris')->sum('total_bayar');
        $jumlahQris = (clone $trxAnalyticsQuery)->where('metode_pembayaran', 'qris')->count();
        $totalDiskonPeriode = (float) (clone $trxAnalyticsQuery)->sum('diskon_nominal');

        // Total kerugian bahan rusak / waste
        $totalWaste = (float) MutasiBahanBaku::query()
            ->where('jenis_mutasi', 'waste_rusak')
            ->when($tahunFilter, fn ($q) => $q->whereYear('created_at', $tahunFilter))
            ->when($tanggalMulai, fn ($q) => $q->whereDate('created_at', '>=', $tanggalMulai))
            ->when($tanggalAkhir, fn ($q) => $q->whereDate('created_at', '<=', $tanggalAkhir))
            ->sum('biaya_total');

        // Top 5 Menu Terlaris (Best Seller)
        $topMenus = DetailTransaksi::query()
            ->join('menus', 'menus.id', '=', 'detail_transaksis.menu_id')
            ->join('transaksi_penjualans', 'transaksi_penjualans.id', '=', 'detail_transaksis.transaksi_penjualan_id')
            ->when($tahunFilter, fn ($q) => $q->whereYear('transaksi_penjualans.tanggal_transaksi', $tahunFilter))
            ->when($tanggalMulai, fn ($q) => $q->whereDate('transaksi_penjualans.tanggal_transaksi', '>=', $tanggalMulai))
            ->when($tanggalAkhir, fn ($q) => $q->whereDate('transaksi_penjualans.tanggal_transaksi', '<=', $tanggalAkhir))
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

        // Menu Slow-Moving (penjualan 30 hari terakhir terendah pada menu aktif)
        $penjualan30Hari = DetailTransaksi::query()
            ->join('transaksi_penjualans', 'transaksi_penjualans.id', '=', 'detail_transaksis.transaksi_penjualan_id')
            ->whereDate('transaksi_penjualans.tanggal_transaksi', '>=', now()->subDays(30)->toDateString())
            ->select('detail_transaksis.menu_id', DB::raw('SUM(detail_transaksis.jumlah) as total_30_hari'))
            ->groupBy('detail_transaksis.menu_id')
            ->pluck('total_30_hari', 'menu_id');

        $slowMovingMenus = Menu::where('is_aktif', true)
            ->get()
            ->map(function (Menu $menu) use ($penjualan30Hari): array {
                return [
                    'nama_menu' => $menu->nama_menu,
                    'kategori' => $menu->kategori,
                    'harga_jual' => (float) $menu->harga_jual,
                    'terjual_30_hari' => (int) ($penjualan30Hari[$menu->id] ?? 0),
                ];
            })
            ->sortBy('terjual_30_hari')
            ->take(5)
            ->values();

        // Daftar tahun tersedia untuk filter dropdown
        $daftarTahun = LaporanPenjualan::select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->push((int) date('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        return view('laporans.index', compact(
            'laporans',
            'totalOmset',
            'totalPengeluaran',
            'totalKeuntungan',
            'rataRataMargin',
            'omsetHariIni',
            'transaksiHariIni',
            'totalTunai',
            'jumlahTunai',
            'totalQris',
            'jumlahQris',
            'totalDiskonPeriode',
            'totalWaste',
            'topMenus',
            'slowMovingMenus',
            'daftarTahun',
            'tahunFilter',
            'tanggalMulai',
            'tanggalAkhir'
        ));
    }

    /**
     * Sinkronisasi atau tutup buku periode laporan bulanan (Admin & Pemilik).
     */
    public function rekap(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tutup_buku' => ['nullable', 'boolean'],
        ], [
            'tahun.required' => 'Tahun periode wajib diisi.',
            'bulan.required' => 'Bulan periode wajib dipilih.',
            'bulan.min' => 'Bulan harus antara 1 sampai 12.',
            'bulan.max' => 'Bulan harus antara 1 sampai 12.',
        ]);

        $tutupBuku = $request->boolean('tutup_buku');
        $laporan = LaporanService::sinkronkanPeriode(
            (int) $validated['tahun'],
            (int) $validated['bulan'],
            $tutupBuku,
            true
        );

        $pesan = $tutupBuku
            ? 'Tutup buku periode '.$laporan->nama_bulan.' '.$laporan->tahun.' berhasil dilakukan. Seluruh transaksi periode ini telah dikunci.'
            : 'Rekapitulasi periode '.$laporan->nama_bulan.' '.$laporan->tahun.' berhasil disinkronkan dari data transaksi kasir.';

        return redirect()->route('laporan.index')->with('success', $pesan);
    }

    /**
     * Ekspor rekapitulasi laporan keuangan bulanan ke format CSV kompatibel Excel (Admin & Pemilik).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $tahunFilter = $request->filled('tahun') ? (int) $request->input('tahun') : null;

        $laporans = LaporanPenjualan::query()
            ->when($tahunFilter, fn ($q) => $q->where('tahun', $tahunFilter))
            ->orderBy('tahun', 'desc')
            ->orderBy('bulan', 'desc')
            ->get();

        $fileName = 'laporan-keuangan-pos-kedai-kopi-'.date('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($laporans) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter terbaca rapi di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Periode Bulan',
                'Tahun',
                'Total Transaksi',
                'Total Omset (Rp)',
                'Biaya Bahan HPP (Rp)',
                'Laba Bersih (Rp)',
                'Margin (%)',
                'Status Periode',
            ]);

            foreach ($laporans as $lap) {
                fputcsv($handle, [
                    $lap->nama_bulan,
                    $lap->tahun,
                    $lap->total_transaksi,
                    number_format((float) $lap->total_pendapatan, 2, '.', ''),
                    number_format((float) $lap->total_pengeluaran, 2, '.', ''),
                    number_format((float) $lap->total_keuntungan, 2, '.', ''),
                    $lap->margin_persen,
                    $lap->status_tutup_buku ? 'Tutup Buku (Terkunci)' : 'Berjalan',
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Halaman cetak laporan laba rugi resmi (Print / Save as PDF) (Admin & Pemilik).
     */
    public function cetak(Request $request): View
    {
        $tahunFilter = $request->filled('tahun') ? (int) $request->input('tahun') : null;

        $laporans = LaporanPenjualan::query()
            ->when($tahunFilter, fn ($q) => $q->where('tahun', $tahunFilter))
            ->orderBy('tahun', 'desc')
            ->orderBy('bulan', 'desc')
            ->get();

        $totalOmset = (float) $laporans->sum('total_pendapatan');
        $totalPengeluaran = (float) $laporans->sum('total_pengeluaran');
        $totalKeuntungan = (float) $laporans->sum('total_keuntungan');
        $rataRataMargin = $totalOmset > 0 ? round(($totalKeuntungan / $totalOmset) * 100, 1) : 0;

        $topMenus = DetailTransaksi::query()
            ->join('menus', 'menus.id', '=', 'detail_transaksis.menu_id')
            ->join('transaksi_penjualans', 'transaksi_penjualans.id', '=', 'detail_transaksis.transaksi_penjualan_id')
            ->when($tahunFilter, fn ($q) => $q->whereYear('transaksi_penjualans.tanggal_transaksi', $tahunFilter))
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

        return view('laporans.cetak', compact(
            'laporans',
            'totalOmset',
            'totalPengeluaran',
            'totalKeuntungan',
            'rataRataMargin',
            'topMenus',
            'tahunFilter'
        ));
    }
}
