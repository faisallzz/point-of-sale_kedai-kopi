@extends('layouts.app')

@section('title', 'Cetak Laporan Keuangan — POS Kedai Kopi')

@push('styles')
<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 14mm;
        }
    }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Bar Aksi Layar -->
    <div class="no-print flex items-center justify-between gap-3">
        <a href="{{ route('laporan.index') }}" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold border border-stone-300 transition">
            &larr; Kembali ke Laporan
        </a>
        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold shadow-md transition inline-flex items-center gap-1.5">
            <span>🖨️</span> Cetak / Simpan sebagai PDF
        </button>
    </div>

    <!-- Dokumen Laporan Formal -->
    <div class="bg-white p-8 rounded-2xl border border-stone-200 shadow-sm space-y-6">
        <div class="border-b-2 border-stone-800 pb-4 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-extrabold text-stone-900 uppercase">Laporan Keuangan &amp; Laba Rugi</h1>
                <p class="text-xs font-bold text-amber-800">POS Kedai Kopi · Kelompok 8</p>
                <p class="text-[11px] text-stone-500 mt-0.5">
                    Periode: {{ $tahunFilter ? 'Tahun ' . $tahunFilter : 'Seluruh Periode Tercatat' }}
                </p>
            </div>
            <div class="text-right text-[11px] text-stone-500">
                <div>Tanggal Cetak: <span class="font-bold text-stone-700">{{ now()->format('d M Y, H:i') }}</span></div>
                <div>Dicetak oleh: <span class="font-bold text-stone-700">{{ auth()->user()->nama_pengguna }}</span></div>
            </div>
        </div>

        <!-- Ringkasan Angka -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                <div class="text-[10px] font-bold text-stone-500 uppercase">Total Omset</div>
                <div class="text-base font-extrabold text-stone-900 mt-0.5">Rp {{ number_format($totalOmset, 0, ',', '.') }}</div>
            </div>
            <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                <div class="text-[10px] font-bold text-stone-500 uppercase">Biaya Bahan (HPP)</div>
                <div class="text-base font-extrabold text-rose-700 mt-0.5">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</div>
            </div>
            <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                <div class="text-[10px] font-bold text-stone-500 uppercase">Total Laba Bersih</div>
                <div class="text-base font-extrabold text-emerald-700 mt-0.5">Rp {{ number_format($totalKeuntungan, 0, ',', '.') }}</div>
            </div>
            <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                <div class="text-[10px] font-bold text-stone-500 uppercase">Rata-rata Margin</div>
                <div class="text-base font-extrabold text-indigo-700 mt-0.5">{{ $rataRataMargin }}%</div>
            </div>
        </div>

        <!-- Tabel Bulanan -->
        <div>
            <h2 class="text-xs font-extrabold text-stone-700 uppercase tracking-wider mb-2">1. Rekapitulasi Per Bulan</h2>
            <table class="w-full text-left text-xs border border-stone-300">
                <thead class="bg-stone-100 text-stone-700 font-bold uppercase">
                    <tr>
                        <th class="px-3 py-2 border border-stone-300">Periode</th>
                        <th class="px-3 py-2 border border-stone-300 text-center">Transaksi</th>
                        <th class="px-3 py-2 border border-stone-300">Omset</th>
                        <th class="px-3 py-2 border border-stone-300">HPP Bahan</th>
                        <th class="px-3 py-2 border border-stone-300">Laba Bersih</th>
                        <th class="px-3 py-2 border border-stone-300 text-center">Margin</th>
                        <th class="px-3 py-2 border border-stone-300 text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($laporans as $lap)
                        <tr>
                            <td class="px-3 py-2 border border-stone-300 font-bold">{{ $lap->nama_bulan }} {{ $lap->tahun ?: date('Y') }}</td>
                            <td class="px-3 py-2 border border-stone-300 text-center">{{ $lap->total_transaksi }}</td>
                            <td class="px-3 py-2 border border-stone-300">Rp {{ number_format($lap->total_pendapatan, 0, ',', '.') }}</td>
                            <td class="px-3 py-2 border border-stone-300">Rp {{ number_format($lap->total_pengeluaran, 0, ',', '.') }}</td>
                            <td class="px-3 py-2 border border-stone-300 font-bold">Rp {{ number_format($lap->total_keuntungan, 0, ',', '.') }}</td>
                            <td class="px-3 py-2 border border-stone-300 text-center">{{ $lap->margin_persen }}%</td>
                            <td class="px-3 py-2 border border-stone-300 text-center">{{ $lap->status_tutup_buku ? 'Tutup Buku' : 'Berjalan' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-4 border border-stone-300 text-center text-stone-400">Belum ada data rekap bulanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Top 5 Menu Terlaris -->
        <div>
            <h2 class="text-xs font-extrabold text-stone-700 uppercase tracking-wider mb-2">2. Top 5 Menu Terlaris</h2>
            <table class="w-full text-left text-xs border border-stone-300">
                <thead class="bg-stone-100 text-stone-700 font-bold uppercase">
                    <tr>
                        <th class="px-3 py-2 border border-stone-300">Peringkat</th>
                        <th class="px-3 py-2 border border-stone-300">Menu</th>
                        <th class="px-3 py-2 border border-stone-300">Kategori</th>
                        <th class="px-3 py-2 border border-stone-300 text-center">Total Terjual</th>
                        <th class="px-3 py-2 border border-stone-300">Kontribusi Omset</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topMenus as $idx => $tm)
                        <tr>
                            <td class="px-3 py-2 border border-stone-300 font-bold">#{{ $idx + 1 }}</td>
                            <td class="px-3 py-2 border border-stone-300 font-bold">{{ $tm->nama_menu }}</td>
                            <td class="px-3 py-2 border border-stone-300">{{ $tm->kategori ?: 'Kopi' }}</td>
                            <td class="px-3 py-2 border border-stone-300 text-center">{{ $tm->total_terjual }} porsi</td>
                            <td class="px-3 py-2 border border-stone-300">Rp {{ number_format($tm->total_omset, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-4 border border-stone-300 text-center text-stone-400">Belum ada transaksi produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
