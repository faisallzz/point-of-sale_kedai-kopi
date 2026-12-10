<?php

namespace App\Services;

use App\Models\LaporanPenjualan;
use App\Models\TransaksiPenjualan;
use Illuminate\Support\Facades\DB;

class LaporanService
{
    /**
     * Sinkronisasi atau tutup buku rekapitulasi laporan penjualan pada periode bulan & tahun tertentu.
     */
    public static function sinkronkanPeriode(int $tahun, int $bulan, bool $tutupBuku = false, bool $force = false): LaporanPenjualan
    {
        return DB::transaction(function () use ($tahun, $bulan, $tutupBuku, $force) {
            $laporan = LaporanPenjualan::where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->first();

            if (! $laporan) {
                $laporan = new LaporanPenjualan([
                    'tahun' => $tahun,
                    'bulan' => $bulan,
                    'total_pendapatan' => 0,
                    'total_pengeluaran' => 0,
                    'total_keuntungan' => 0,
                    'total_transaksi' => 0,
                    'status_tutup_buku' => false,
                ]);
            }

            // Jangan timpa laporan yang sudah ditutup secara otomatis kecuali diminta eksplisit
            if ($laporan->exists && $laporan->status_tutup_buku && ! $force && ! $tutupBuku) {
                return $laporan;
            }

            $transaksis = TransaksiPenjualan::with('detailTransaksis.menu.komposisiMenus.bahanBaku')
                ->whereYear('tanggal_transaksi', $tahun)
                ->whereMonth('tanggal_transaksi', $bulan)
                ->get();

            $totalTransaksi = $transaksis->count();
            $totalPendapatan = round((float) $transaksis->sum('total_bayar'), 2);
            $totalPengeluaran = round((float) $transaksis->sum(fn (TransaksiPenjualan $trx): float => (float) $trx->total_biaya_bahan), 2);
            $totalKeuntungan = round($totalPendapatan - $totalPengeluaran, 2);

            $laporan->total_transaksi = $totalTransaksi;
            $laporan->total_pendapatan = $totalPendapatan;
            $laporan->total_pengeluaran = $totalPengeluaran;
            $laporan->total_keuntungan = $totalKeuntungan;

            if ($tutupBuku) {
                $laporan->status_tutup_buku = true;
            }

            $laporan->save();

            // Jika tutup buku diaktifkan, tautkan seluruh transaksi periode tersebut agar terkunci dari penghapusan
            if ($tutupBuku) {
                TransaksiPenjualan::whereYear('tanggal_transaksi', $tahun)
                    ->whereMonth('tanggal_transaksi', $bulan)
                    ->whereNull('laporan_penjualan_id')
                    ->update(['laporan_penjualan_id' => $laporan->id]);
            }

            return $laporan;
        });
    }
}
