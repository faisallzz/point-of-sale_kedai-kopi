@extends('layouts.app')

@section('title', 'Dashboard Pemilik')

@section('content')
<div class="space-y-8">
    <!-- Header Section -->
    <div class="bg-gradient-to-r from-amber-950 to-stone-900 rounded-2xl p-6 sm:p-8 text-white shadow-lg border border-amber-800/40 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-900/90 text-amber-200 border border-amber-700 text-xs font-bold uppercase tracking-wider mb-2">
                <span>👑</span> Role 3: Pemilik Kedai (Owner)
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-amber-50">Dashboard Pemilik</h1>
            <p class="text-xs sm:text-sm text-amber-200/80 mt-1">
                Selamat datang, <span class="font-bold text-white">{{ auth()->user()->nama_pengguna }}</span>. Omset hari ini: <span class="font-extrabold text-emerald-300">Rp {{ number_format($omsetHariIni, 0, ',', '.') }}</span> ({{ $transaksiHariIni }} transaksi).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('bahan-baku.index') }}" class="px-4 py-3 rounded-xl bg-stone-800 hover:bg-stone-700 text-amber-100 font-bold text-xs border border-stone-700 shadow-md transition flex items-center gap-2">
                <span>📦</span> Pantau Stok Bahan
            </a>
            <a href="{{ route('laporan.index') }}" class="px-5 py-3 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-sm shadow-md transition flex items-center gap-2">
                <span>📊</span> Buka Laporan Penjualan
            </a>
        </div>
    </div>

    <!-- Peringatan Stok Bahan Baku (F-07) -->
    @if($bahanMenipis->isNotEmpty())
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-rose-800 flex items-center gap-2">
                    <span>⚠️</span> Peringatan Persediaan Bahan Baku Menipis / Habis ({{ $bahanMenipis->count() }} Item)
                </h2>
                <a href="{{ route('bahan-baku.index') }}" class="text-xs font-bold text-rose-700 hover:underline">Lihat Seluruh Stok &rarr;</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($bahanMenipis->take(6) as $bm)
                    <div class="bg-white p-3 rounded-xl border border-rose-200 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-stone-800">{{ $bm->nama_bahan_baku }}</div>
                            <div class="text-[11px] text-stone-500">Sisa: <span class="font-extrabold text-rose-700">{{ number_format($bm->stok, 0, ',', '.') }} {{ $bm->satuan }}</span></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full border {{ $bm->badge_kondisi_class }} font-bold text-[10px] uppercase">
                            {{ $bm->status_kondisi_stok }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Statistik Cards (4 Metrik Finansial) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-stone-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-2xl text-amber-600">
                💰
            </div>
            <div>
                <p class="text-[11px] font-bold text-stone-500 uppercase tracking-wider">Total Omset</p>
                <p class="text-xl font-extrabold text-stone-800 mt-0.5">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</p>
                <a href="{{ route('laporan.index') }}" class="text-[10px] font-bold text-amber-700 hover:underline">Rekap Omset &rarr;</a>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-stone-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center text-2xl text-rose-600">
                📦
            </div>
            <div>
                <p class="text-[11px] font-bold text-stone-500 uppercase tracking-wider">Pengeluaran Bahan</p>
                <p class="text-xl font-extrabold text-rose-700 mt-0.5">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</p>
                <span class="text-[10px] text-rose-600 font-semibold">Waste bulan ini: Rp {{ number_format($totalWasteBulanIni, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-stone-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-2xl text-emerald-600">
                📈
            </div>
            <div>
                <p class="text-[11px] font-bold text-stone-500 uppercase tracking-wider">Total Keuntungan</p>
                <p class="text-xl font-extrabold text-emerald-700 mt-0.5">Rp {{ number_format($totalKeuntungan, 0, ',', '.') }}</p>
                <span class="text-[10px] text-emerald-600 font-bold">Laba bersih kedai</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-stone-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-2xl text-indigo-600">
                📊
            </div>
            <div>
                <p class="text-[11px] font-bold text-stone-500 uppercase tracking-wider">Rata-rata Margin</p>
                <p class="text-xl font-extrabold text-indigo-700 mt-0.5">{{ $rataRataMargin }}%</p>
                <span class="text-[10px] text-stone-400">{{ $totalTransaksi }} transaksi selesai</span>
            </div>
        </div>
    </div>

    <!-- Top 5 Best Seller & Ringkasan Laporan -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white rounded-2xl p-6 border border-stone-200 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-stone-800 flex items-center gap-2">
                    <span>🏆</span> Top 5 Menu Terlaris
                </h2>
                <a href="{{ route('laporan.index') }}" class="text-xs font-bold text-amber-700 hover:underline">Detail &rarr;</a>
            </div>
            <div class="space-y-3">
                @forelse($topMenus as $idx => $tm)
                    <div class="flex items-center justify-between p-3 rounded-xl bg-stone-50 border border-stone-200 text-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 font-extrabold flex items-center justify-center">{{ $idx + 1 }}</span>
                            <div>
                                <div class="font-bold text-stone-800">{{ $tm->nama_menu }}</div>
                                <div class="text-[10px] text-stone-400">{{ $tm->kategori ?: 'Kopi' }}</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="font-extrabold text-emerald-700">{{ $tm->total_terjual }} cup</div>
                            <div class="text-[10px] text-stone-500">Rp {{ number_format($tm->total_omset, 0, ',', '.') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-stone-400 text-center py-4">Belum ada data transaksi produk.</p>
                @endforelse
            </div>
        </div>

        <!-- Ringkasan Laporan Finansial Terbaru -->
        <div class="lg:col-span-7 bg-white rounded-2xl p-6 border border-stone-200 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-stone-800 flex items-center gap-2">
                    <span>📈</span> Ringkasan Laporan Laba Rugi Terkini
                </h2>
                <a href="{{ route('laporan.index') }}" class="text-xs font-bold text-amber-700 hover:underline">Lihat Seluruh Laporan &rarr;</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-stone-100 text-stone-600 uppercase font-bold border-b border-stone-200">
                        <tr>
                            <th class="px-3 py-3">Periode</th>
                            <th class="px-3 py-3 text-center">Trx</th>
                            <th class="px-3 py-3">Omset</th>
                            <th class="px-3 py-3">HPP Bahan</th>
                            <th class="px-3 py-3">Laba Bersih</th>
                            <th class="px-3 py-3 text-center">Margin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @forelse($laporans as $lap)
                            <tr class="hover:bg-amber-50/40 transition">
                                <td class="px-3 py-3 font-semibold text-stone-800">{{ $lap->nama_bulan }} {{ $lap->tahun ?: date('Y') }}</td>
                                <td class="px-3 py-3 font-semibold text-stone-700 text-center">{{ $lap->total_transaksi }}</td>
                                <td class="px-3 py-3 font-extrabold text-stone-800">Rp {{ number_format($lap->total_pendapatan, 0, ',', '.') }}</td>
                                <td class="px-3 py-3 font-extrabold text-rose-700">Rp {{ number_format($lap->total_pengeluaran, 0, ',', '.') }}</td>
                                <td class="px-3 py-3 font-extrabold text-emerald-700">Rp {{ number_format($lap->total_keuntungan, 0, ',', '.') }}</td>
                                <td class="px-3 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px] border border-emerald-200">
                                        {{ $lap->margin_persen }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-stone-400">Belum ada rekapitulasi data penjualan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
