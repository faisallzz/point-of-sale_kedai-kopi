@extends('layouts.app')

@section('title', 'Laporan Keuangan & Penjualan Kedai Kopi')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-6 rounded-2xl border border-stone-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold uppercase tracking-wider mb-1">
                <span>📊</span> Otoritas Pemilik & Admin
            </div>
            <h1 class="text-2xl font-extrabold text-stone-800">Laporan Keuangan & Laba Rugi</h1>
            <p class="text-xs text-stone-500 mt-0.5">Rekapitulasi omset penjualan, biaya modal bahan baku (HPP), kerugian waste, menu terlaris, dan tutup buku bulanan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('laporan.export-csv', request()->only('tahun')) }}" class="px-3.5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow-sm transition inline-flex items-center gap-1.5">
                <span>📥</span> Export CSV (Excel)
            </a>
            <a href="{{ route('laporan.cetak', request()->only('tahun')) }}" target="_blank" class="px-3.5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs shadow-sm transition inline-flex items-center gap-1.5">
                <span>🖨️</span> Cetak Laporan (PDF)
            </a>
        </div>
    </div>

    <!-- Filter Periode Tahun & Rentang Tanggal Analitik -->
    <form method="GET" action="{{ route('laporan.index') }}" class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
        <div>
            <label for="tahun" class="block text-[11px] font-bold text-stone-600 uppercase mb-1">Filter Tahun Rekap</label>
            <select name="tahun" id="tahun" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                <option value="">Semua Tahun</option>
                @foreach($daftarTahun as $th)
                    <option value="{{ $th }}" {{ (string) $tahunFilter === (string) $th ? 'selected' : '' }}>Tahun {{ $th }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tanggal_mulai" class="block text-[11px] font-bold text-stone-600 uppercase mb-1">Analitik Dari Tanggal</label>
            <input type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ $tanggalMulai }}" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-amber-500">
        </div>
        <div>
            <label for="tanggal_akhir" class="block text-[11px] font-bold text-stone-600 uppercase mb-1">Sampai Tanggal</label>
            <input type="date" name="tanggal_akhir" id="tanggal_akhir" value="{{ $tanggalAkhir }}" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-amber-500">
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs transition">
                Terapkan Filter
            </button>
            @if(request()->hasAny(['tahun', 'tanggal_mulai', 'tanggal_akhir']))
                <a href="{{ route('laporan.index') }}" class="px-3 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-600 font-bold text-xs border border-stone-300 transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Ringkasan Finansial Eksekutif (4 Kartu Metrik) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-2xl text-amber-600">
                💰
            </div>
            <div>
                <p class="text-[11px] font-bold text-stone-500 uppercase tracking-wider">Total Omset</p>
                <p class="text-xl font-extrabold text-stone-800 mt-0.5">Rp {{ number_format($totalOmset, 0, ',', '.') }}</p>
                <span class="text-[10px] text-stone-400">Hari ini: Rp {{ number_format($omsetHariIni, 0, ',', '.') }} ({{ $transaksiHariIni }} Trx)</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center text-2xl text-rose-600">
                📦
            </div>
            <div>
                <p class="text-[11px] font-bold text-stone-500 uppercase tracking-wider">Biaya Bahan (HPP)</p>
                <p class="text-xl font-extrabold text-rose-700 mt-0.5">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</p>
                <span class="text-[10px] text-rose-600 font-semibold">Waste rusak: Rp {{ number_format($totalWaste, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-2xl text-emerald-600">
                📈
            </div>
            <div>
                <p class="text-[11px] font-bold text-stone-500 uppercase tracking-wider">Total Laba Kotor</p>
                <p class="text-xl font-extrabold text-emerald-700 mt-0.5">Rp {{ number_format($totalKeuntungan, 0, ',', '.') }}</p>
                <span class="text-[10px] text-emerald-600 font-bold">Diskon promo: Rp {{ number_format($totalDiskonPeriode, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-2xl text-indigo-600">
                📊
            </div>
            <div>
                <p class="text-[11px] font-bold text-stone-500 uppercase tracking-wider">Rata-rata Margin Laba</p>
                <p class="text-xl font-extrabold text-indigo-700 mt-0.5">{{ $rataRataMargin }}%</p>
                <span class="text-[10px] text-stone-400">Efisiensi keuntungan menu</span>
            </div>
        </div>
    </div>

    <!-- Proporsi Metode Bayar + Panel Sinkronisasi / Tutup Buku -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white p-5 rounded-2xl border border-stone-200 shadow-sm space-y-3">
            <h2 class="text-sm font-extrabold text-stone-800 flex items-center gap-2">
                <span>💳</span> Proporsi Metode Pembayaran
            </h2>
            <div class="grid grid-cols-2 gap-3">
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
                    <div class="text-[11px] font-bold text-emerald-700 uppercase">💵 Tunai ({{ $jumlahTunai }} Trx)</div>
                    <div class="text-base font-extrabold text-emerald-900 mt-1">Rp {{ number_format($totalTunai, 0, ',', '.') }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200">
                    <div class="text-[11px] font-bold text-indigo-700 uppercase">📱 QRIS ({{ $jumlahQris }} Trx)</div>
                    <div class="text-base font-extrabold text-indigo-900 mt-1">Rp {{ number_format($totalQris, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-7 bg-white p-5 rounded-2xl border border-amber-200 shadow-sm space-y-3">
            <div>
                <h2 class="text-sm font-extrabold text-stone-800 flex items-center gap-2">
                    <span>🔄</span> Sinkronisasi & Tutup Buku Bulanan
                </h2>
                <p class="text-[11px] text-stone-500 mt-0.5">Hitung ulang laporan dari transaksi kasir atau lakukan Tutup Buku agar seluruh transaksi periode tersebut dikunci permanen.</p>
            </div>
            <form method="POST" action="{{ route('laporan.rekap') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label for="rekap_bulan" class="block text-[11px] font-bold text-stone-600 uppercase mb-1">Bulan</label>
                    <select name="bulan" id="rekap_bulan" class="px-3 py-2 rounded-xl border border-stone-300 text-xs bg-white">
                        @php
                            $namaBulanList = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
                        @endphp
                        @foreach($namaBulanList as $num => $nama)
                            <option value="{{ $num }}" {{ (int) date('n') === $num ? 'selected' : '' }}>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="rekap_tahun" class="block text-[11px] font-bold text-stone-600 uppercase mb-1">Tahun</label>
                    <input type="number" name="tahun" id="rekap_tahun" min="2020" max="2100" value="{{ date('Y') }}" class="w-24 px-3 py-2 rounded-xl border border-stone-300 text-xs font-bold">
                </div>
                <button type="submit" name="tutup_buku" value="0" class="px-3.5 py-2 rounded-xl bg-stone-800 hover:bg-stone-700 text-white text-xs font-bold transition">
                    🔄 Sinkronkan
                </button>
                <button type="submit" name="tutup_buku" value="1" onclick="return confirm('Tutup buku akan mengunci seluruh transaksi pada periode bulan & tahun terpilih sehingga tidak dapat dihapus lagi. Lanjutkan?');" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold transition">
                    🔒 Tutup Buku & Kunci
                </button>
            </form>
        </div>
    </div>

    <!-- Analitik Produk: Top 5 Best Seller & Menu Slow-Moving -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-stone-200 flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-stone-800">🏆 Top 5 Menu Terlaris (Best Seller)</h2>
                <span class="text-[11px] text-stone-400">Berdasarkan porsi terjual</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs divide-y divide-stone-200">
                    <thead class="bg-stone-50 text-stone-600 font-bold uppercase">
                        <tr>
                            <th class="px-4 py-2.5">#</th>
                            <th class="px-4 py-2.5">Nama Menu</th>
                            <th class="px-4 py-2.5 text-center">Terjual</th>
                            <th class="px-4 py-2.5">Total Omset</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @forelse($topMenus as $idx => $tm)
                            <tr>
                                <td class="px-4 py-3 font-extrabold text-amber-700">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-stone-800">{{ $tm->nama_menu }}</div>
                                    <span class="text-[10px] text-stone-400">{{ $tm->kategori ?: 'Kopi' }}</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[11px]">{{ $tm->total_terjual }} cup</span>
                                </td>
                                <td class="px-4 py-3 font-bold text-stone-800">Rp {{ number_format($tm->total_omset, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-stone-400">Belum ada data penjualan menu pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-stone-200 flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-stone-800">📉 Menu Kurang Diminati (30 Hari Terakhir)</h2>
                <span class="text-[11px] text-stone-400">Bahan evaluasi promo/menu</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs divide-y divide-stone-200">
                    <thead class="bg-stone-50 text-stone-600 font-bold uppercase">
                        <tr>
                            <th class="px-4 py-2.5">Nama Menu</th>
                            <th class="px-4 py-2.5">Kategori</th>
                            <th class="px-4 py-2.5">Harga Jual</th>
                            <th class="px-4 py-2.5 text-center">Terjual (30 Hr)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @forelse($slowMovingMenus as $sm)
                            <tr>
                                <td class="px-4 py-3 font-bold text-stone-800">{{ $sm['nama_menu'] }}</td>
                                <td class="px-4 py-3 text-stone-500">{{ $sm['kategori'] ?: 'Kopi' }}</td>
                                <td class="px-4 py-3 font-semibold text-stone-700">Rp {{ number_format($sm['harga_jual'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full {{ $sm['terjual_30_hari'] === 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }} font-bold text-[11px]">
                                        {{ $sm['terjual_30_hari'] }} cup
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-stone-400">Belum ada menu aktif terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tabel Rekapitulasi Finansial Bulanan -->
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-stone-200 flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-stone-800 flex items-center gap-2">
                <span>📋</span> Rincian Rekapitulasi Laporan Finansial Bulanan
            </h2>
            <span class="text-xs text-stone-400">Diperbarui otomatis berdasarkan transaksi kasir</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs divide-y divide-stone-200">
                <thead class="bg-stone-100 text-stone-600 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5">No</th>
                        <th class="px-4 py-3.5">Periode Rekap</th>
                        <th class="px-4 py-3.5 text-center">Transaksi</th>
                        <th class="px-4 py-3.5">Total Omset</th>
                        <th class="px-4 py-3.5">Biaya Bahan (HPP)</th>
                        <th class="px-4 py-3.5">Laba Bersih</th>
                        <th class="px-4 py-3.5 text-center">Margin</th>
                        <th class="px-4 py-3.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 bg-white">
                    @forelse($laporans as $index => $lap)
                        <tr class="hover:bg-amber-50/20 transition">
                            <td class="px-4 py-4 font-semibold text-stone-500">
                                {{ $laporans->firstItem() + $index }}
                            </td>
                            <td class="px-4 py-4 font-bold text-stone-800 text-sm">
                                📅 {{ $lap->nama_bulan }} {{ $lap->tahun ?: date('Y') }}
                            </td>
                            <td class="px-4 py-4 font-semibold text-stone-700 text-center">
                                <span class="px-2.5 py-1 rounded-full bg-stone-100 text-stone-700 font-bold text-xs border border-stone-200">
                                    {{ $lap->total_transaksi }} Trx
                                </span>
                            </td>
                            <td class="px-4 py-4 font-extrabold text-stone-800 text-sm">
                                Rp {{ number_format($lap->total_pendapatan, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 font-extrabold text-rose-700 text-sm">
                                Rp {{ number_format($lap->total_pengeluaran, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 font-extrabold text-emerald-700 text-sm">
                                Rp {{ number_format($lap->total_keuntungan, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[11px] border border-emerald-200">
                                    {{ $lap->margin_persen }}%
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center">
                                @if($lap->status_tutup_buku)
                                    <span class="px-2.5 py-1 rounded-full bg-stone-200 text-stone-700 font-bold text-[10px] uppercase border border-stone-300">
                                        🔒 Tutup Buku
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px] uppercase border border-amber-200">
                                        🟢 Berjalan
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-stone-400">Belum ada rekapitulasi data keuangan penjualan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($laporans->hasPages())
            <div class="p-4 bg-stone-50 border-t border-stone-200">
                {{ $laporans->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
