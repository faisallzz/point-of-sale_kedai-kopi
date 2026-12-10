@extends('layouts.app')

@section('title', 'Kartu Mutasi Stok — ' . $bahanBaku->nama_bahan_baku)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-stone-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold uppercase tracking-wider mb-1">
                <span>📜</span> Kartu Mutasi & Audit Stok
            </div>
            <h1 class="text-2xl font-extrabold text-stone-800">{{ $bahanBaku->nama_bahan_baku }}</h1>
            <p class="text-xs text-stone-500 mt-0.5">
                Riwayat keluar-masuk stok, pembelian restock (moving average HPP), pemotongan POS, dan pencatatan bahan rusak (waste/spoilage).
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('bahan-baku.edit', $bahanBaku) }}" class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold border border-amber-200 transition">
                    ✏️ Edit Master
                </a>
            @endif
            <a href="{{ route('bahan-baku.index') }}" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold border border-stone-300 transition">
                &larr; Kembali ke Stok
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-sm">
            <div class="font-bold text-sm mb-1">⚠️ Periksa kembali input Anda:</div>
            <ul class="list-disc list-inside text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 4 Kartu Metrik Bahan Baku -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm">
            <p class="text-[11px] font-bold text-stone-500 uppercase">Sisa Stok Fisik</p>
            <p class="text-2xl font-extrabold text-stone-800 mt-1">{{ number_format($bahanBaku->stok, 2, ',', '.') }} <span class="text-xs font-semibold text-stone-500 uppercase">{{ $bahanBaku->satuan }}</span></p>
            <span class="inline-block mt-1.5 px-2 py-0.5 rounded-full border {{ $bahanBaku->badge_kondisi_class }} font-bold text-[10px] uppercase">
                {{ $bahanBaku->status_kondisi_stok }}
            </span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm">
            <p class="text-[11px] font-bold text-stone-500 uppercase">Harga Modal Rata-rata</p>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">Rp {{ number_format($bahanBaku->harga_satuan, 0, ',', '.') }}</p>
            <span class="text-[11px] text-stone-400">per {{ $bahanBaku->satuan }}</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm">
            <p class="text-[11px] font-bold text-stone-500 uppercase">Total Masuk / Keluar</p>
            <p class="text-sm font-extrabold text-emerald-700 mt-1">+ {{ number_format($totalMasuk, 2, ',', '.') }} {{ $bahanBaku->satuan }}</p>
            <p class="text-sm font-extrabold text-amber-700">- {{ number_format($totalKeluar, 2, ',', '.') }} {{ $bahanBaku->satuan }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm">
            <p class="text-[11px] font-bold text-stone-500 uppercase">Akumulasi Rugi Waste</p>
            <p class="text-2xl font-extrabold text-rose-700 mt-1">Rp {{ number_format($totalWasteBiaya, 0, ',', '.') }}</p>
            <span class="text-[11px] text-stone-400">Bahan rusak / tumpah / basi</span>
        </div>
    </div>

    <!-- Form Restock & Catat Waste (Khusus Admin) -->
    @if(auth()->user()->isAdmin())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Form Restock Masuk -->
            <div class="bg-white p-6 rounded-2xl border border-emerald-200 shadow-sm space-y-4">
                <div>
                    <h2 class="text-sm font-extrabold text-emerald-800 flex items-center gap-2">
                        <span>📥</span> Catat Restock Pembelian Masuk
                    </h2>
                    <p class="text-[11px] text-stone-500 mt-0.5">Menambah stok fisik sekaligus menghitung ulang harga modal rata-rata tertimbang jika harga beli diisi.</p>
                </div>

                <form method="POST" action="{{ route('bahan-baku.restock', $bahanBaku) }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="restock_jumlah" class="block text-[11px] font-bold text-stone-700 uppercase mb-1">Jumlah Masuk ({{ $bahanBaku->satuan }}) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="jumlah" id="restock_jumlah" required placeholder="Misal: 1000" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="harga_satuan_beli" class="block text-[11px] font-bold text-stone-700 uppercase mb-1">Harga Beli Baru / {{ $bahanBaku->satuan }} (Rp)</label>
                            <input type="number" step="any" min="0" name="harga_satuan_beli" id="harga_satuan_beli" placeholder="{{ (float) $bahanBaku->harga_satuan }}" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>
                    <div>
                        <label for="restock_ket" class="block text-[11px] font-bold text-stone-700 uppercase mb-1">Keterangan / Supplier (Opsional)</label>
                        <input type="text" name="keterangan" id="restock_ket" maxlength="255" placeholder="Misal: Pembelian dari Roastery Jaya Nota #12" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm transition">
                        📥 Simpan Restock Masuk
                    </button>
                </form>
            </div>

            <!-- Form Catat Waste / Spoilage -->
            <div class="bg-white p-6 rounded-2xl border border-rose-200 shadow-sm space-y-4">
                <div>
                    <h2 class="text-sm font-extrabold text-rose-800 flex items-center gap-2">
                        <span>🗑️</span> Catat Bahan Rusak / Terbuang (Waste)
                    </h2>
                    <p class="text-[11px] text-stone-500 mt-0.5">Memotong stok akibat kalibrasi espresso, susu basi, atau minuman tumpah agar pembukuan gudang tetap akurat.</p>
                </div>

                <form method="POST" action="{{ route('bahan-baku.waste', $bahanBaku) }}" data-nama="{{ $bahanBaku->nama_bahan_baku }}" onsubmit="return confirm('Konfirmasi pengurangan stok waste / bahan rusak untuk ' + this.dataset.nama + '?');" class="space-y-3">
                    @csrf
                    <div>
                        <label for="waste_jumlah" class="block text-[11px] font-bold text-stone-700 uppercase mb-1">Jumlah Terbuang ({{ $bahanBaku->satuan }}) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="jumlah" id="waste_jumlah" required placeholder="Misal: 150" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                    <div>
                        <label for="waste_ket" class="block text-[11px] font-bold text-stone-700 uppercase mb-1">Alasan Waste / Kerusakan <span class="text-rose-500">*</span></label>
                        <input type="text" name="keterangan" id="waste_ket" required maxlength="255" placeholder="Misal: Kalibrasi grinder pagi / Susu kedaluwarsa" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-sm transition">
                        🗑️ Catat Pengurangan Waste
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Tabel Riwayat Kartu Mutasi -->
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-stone-200 flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-stone-800">📋 Log Kartu Mutasi Stok</h2>
            <span class="text-xs text-stone-400">Diurutkan dari aktivitas terbaru</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs divide-y divide-stone-200">
                <thead class="bg-stone-100 text-stone-600 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Jenis Mutasi</th>
                        <th class="px-4 py-3">Perubahan</th>
                        <th class="px-4 py-3">Stok Sebelum &rarr; Sesudah</th>
                        <th class="px-4 py-3">Nilai / Biaya</th>
                        <th class="px-4 py-3">Petugas</th>
                        <th class="px-4 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 bg-white">
                    @forelse($mutasis as $m)
                        <tr class="hover:bg-stone-50 transition">
                            <td class="px-4 py-3 text-stone-500">
                                {{ $m->created_at ? $m->created_at->format('d M Y, H:i') : '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full border {{ $m->badge_jenis_class }} font-bold text-[10px] uppercase">
                                    {{ $m->label_jenis }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-extrabold {{ (float) $m->jumlah_mutasi >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ (float) $m->jumlah_mutasi >= 0 ? '+' : '' }}{{ number_format($m->jumlah_mutasi, 2, ',', '.') }} {{ $bahanBaku->satuan }}
                            </td>
                            <td class="px-4 py-3 font-semibold text-stone-600">
                                {{ number_format($m->stok_sebelum, 2, ',', '.') }} &rarr; <span class="text-stone-900 font-bold">{{ number_format($m->stok_sesudah, 2, ',', '.') }}</span> {{ $bahanBaku->satuan }}
                            </td>
                            <td class="px-4 py-3 font-bold text-stone-700">
                                @if((float) $m->biaya_total > 0)
                                    Rp {{ number_format($m->biaya_total, 0, ',', '.') }}
                                @else
                                    <span class="text-stone-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-stone-600">
                                {{ $m->user->nama_pengguna ?? 'Sistem' }}
                            </td>
                            <td class="px-4 py-3 text-stone-600">
                                {{ $m->keterangan ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-stone-400">Belum ada catatan mutasi untuk bahan baku ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($mutasis->hasPages())
            <div class="p-4 bg-stone-50 border-t border-stone-200">
                {{ $mutasis->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
