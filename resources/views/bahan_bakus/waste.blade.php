@extends('layouts.app')

@section('title', 'Lapor Bahan Rusak / Tumpah (Waste)')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-stone-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold uppercase tracking-wider mb-1">
                <span>🗑️</span> Pencatatan Waste / Spoilage
            </div>
            <h1 class="text-2xl font-extrabold text-stone-800">Lapor Bahan Rusak, Tumpah, atau Basi</h1>
            <p class="text-xs text-stone-500 mt-0.5">
                Laporkan bahan baku yang terbuang selama operasional agar sisa stok dan perhitungan kerugian di laporan Pemilik tetap akurat.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('bahan-baku.index') }}" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold border border-stone-300 transition">
                    &larr; Daftar Bahan Baku
                </a>
            @else
                <a href="{{ route('transaksi.create') }}" class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm transition">
                    ☕ Kembali ke POS Kasir
                </a>
            @endif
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

    <!-- Form Lapor Bahan Rusak / Tumpah -->
    <div class="bg-white p-6 rounded-2xl border border-rose-200 shadow-sm space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-rose-800 flex items-center gap-2">
                <span>📝</span> Form Pelaporan Waste Operasional
            </h2>
            <p class="text-xs text-stone-500 mt-0.5">Pilih bahan baku, masukkan jumlah yang terbuang, lalu cantumkan alasannya.</p>
        </div>

        <form
            method="POST"
            action="{{ route('waste.store') }}"
            onsubmit="return konfirmasiWaste();"
            class="space-y-4"
        >
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="bahan_baku_id" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Pilih Bahan Baku <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="bahan_baku_id"
                        id="bahan_baku_id"
                        required
                        onchange="updateInfoBahanWaste()"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-rose-500 transition"
                    >
                        <option value="" disabled {{ old('bahan_baku_id') ? '' : 'selected' }}>-- Pilih Bahan Baku --</option>
                        @foreach($bahanBakus as $b)
                            <option
                                value="{{ $b->id }}"
                                data-nama="{{ $b->nama_bahan_baku }}"
                                data-satuan="{{ $b->satuan }}"
                                data-stok="{{ number_format((float) $b->stok, 2, ',', '.') }}"
                                {{ (string) old('bahan_baku_id') === (string) $b->id ? 'selected' : '' }}
                            >
                                {{ $b->nama_bahan_baku }} (Sisa: {{ number_format((float) $b->stok, 0, ',', '.') }} {{ $b->satuan }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="jumlah" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Jumlah Terbuang / Rusak <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <input
                            type="number"
                            step="0.01"
                            min="0.01"
                            name="jumlah"
                            id="jumlah"
                            required
                            value="{{ old('jumlah') }}"
                            placeholder="Contoh: 150"
                            class="w-full px-3.5 py-2.5 pr-16 rounded-xl border border-stone-300 text-sm font-bold focus:outline-none focus:ring-2 focus:ring-rose-500 transition"
                        >
                        <span id="waste-satuan-badge" class="absolute right-3.5 text-xs font-bold text-stone-500 uppercase">-</span>
                    </div>
                    <p id="waste-stok-hint" class="text-[11px] text-stone-400 mt-1">Pilih bahan baku untuk melihat satuan dan sisa stok saat ini.</p>
                </div>
            </div>

            <div>
                <label for="keterangan" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                    Alasan / Keterangan Kejadian <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    name="keterangan"
                    id="keterangan"
                    required
                    maxlength="255"
                    value="{{ old('keterangan') }}"
                    placeholder="Contoh: Susu tumpah saat steaming / Biji kopi untuk kalibrasi pagi"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500 transition"
                >
                <div class="flex flex-wrap items-center gap-1.5 mt-2">
                    <span class="text-[11px] text-stone-400 font-semibold">Pilih cepat:</span>
                    <button type="button" onclick="isiAlasanWaste('Tumpah saat meracik minuman')" class="px-2 py-0.5 rounded-md bg-stone-100 hover:bg-rose-50 text-stone-600 hover:text-rose-700 border border-stone-200 text-[11px] font-semibold transition">Tumpah saat meracik</button>
                    <button type="button" onclick="isiAlasanWaste('Bahan basi / kedaluwarsa')" class="px-2 py-0.5 rounded-md bg-stone-100 hover:bg-rose-50 text-stone-600 hover:text-rose-700 border border-stone-200 text-[11px] font-semibold transition">Bahan basi / kedaluwarsa</button>
                    <button type="button" onclick="isiAlasanWaste('Kalibrasi mesin espresso / grinder')" class="px-2 py-0.5 rounded-md bg-stone-100 hover:bg-rose-50 text-stone-600 hover:text-rose-700 border border-stone-200 text-[11px] font-semibold transition">Kalibrasi espresso</button>
                    <button type="button" onclick="isiAlasanWaste('Salah racik pesanan pelanggan')" class="px-2 py-0.5 rounded-md bg-stone-100 hover:bg-rose-50 text-stone-600 hover:text-rose-700 border border-stone-200 text-[11px] font-semibold transition">Salah racik pesanan</button>
                </div>
            </div>

            <div class="pt-3 border-t border-stone-200 flex items-center justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-md transition inline-flex items-center gap-1.5">
                    <span>🗑️</span> Simpan Laporan Waste & Kurangi Stok
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Riwayat Laporan Waste -->
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-stone-200 flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-stone-800">
                📋 {{ auth()->user()->isKasir() ? 'Riwayat Laporan Waste Saya' : 'Riwayat Seluruh Laporan Waste Kedai' }}
            </h2>
            <span class="text-xs text-stone-400">Tercatat otomatis pada kartu mutasi & laporan Pemilik</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs divide-y divide-stone-200">
                <thead class="bg-stone-100 text-stone-600 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Bahan Baku</th>
                        <th class="px-4 py-3">Jumlah Terbuang</th>
                        <th class="px-4 py-3">Sisa Stok Setelahnya</th>
                        @if(auth()->user()->isAdmin())
                            <th class="px-4 py-3">Nilai Kerugian</th>
                            <th class="px-4 py-3">Pelapor</th>
                        @endif
                        <th class="px-4 py-3">Alasan / Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 bg-white">
                    @forelse($riwayatWaste as $w)
                        <tr class="hover:bg-rose-50/20 transition">
                            <td class="px-4 py-3.5 text-stone-500">
                                {{ $w->created_at ? $w->created_at->format('d M Y, H:i') : '-' }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-stone-800">
                                {{ $w->bahanBaku->nama_bahan_baku ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 font-extrabold text-rose-700">
                                {{ number_format((float) $w->jumlah_mutasi, 2, ',', '.') }} {{ $w->bahanBaku->satuan ?? '' }}
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-stone-700">
                                {{ number_format((float) $w->stok_sesudah, 2, ',', '.') }} {{ $w->bahanBaku->satuan ?? '' }}
                            </td>
                            @if(auth()->user()->isAdmin())
                                <td class="px-4 py-3.5 font-bold text-rose-700">
                                    Rp {{ number_format((float) $w->biaya_total, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-stone-600">
                                    {{ $w->user->nama_pengguna ?? 'Sistem' }}
                                </td>
                            @endif
                            <td class="px-4 py-3.5 text-stone-600">
                                {{ $w->keterangan ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? '7' : '5' }}" class="px-5 py-8 text-center text-stone-400">
                                Belum ada laporan bahan rusak / tumpah tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($riwayatWaste->hasPages())
            <div class="p-4 bg-stone-50 border-t border-stone-200">
                {{ $riwayatWaste->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    function updateInfoBahanWaste() {
        const select = document.getElementById('bahan_baku_id');
        const badge = document.getElementById('waste-satuan-badge');
        const hint = document.getElementById('waste-stok-hint');
        const selected = select.options[select.selectedIndex];

        if (selected && selected.value) {
            const satuan = selected.getAttribute('data-satuan') || '-';
            const stok = selected.getAttribute('data-stok') || '0';
            badge.textContent = satuan;
            hint.textContent = 'Sisa stok tersedia saat ini: ' + stok + ' ' + satuan + '.';
        } else {
            badge.textContent = '-';
            hint.textContent = 'Pilih bahan baku untuk melihat satuan dan sisa stok saat ini.';
        }
    }

    function isiAlasanWaste(teks) {
        document.getElementById('keterangan').value = teks;
    }

    function konfirmasiWaste() {
        const select = document.getElementById('bahan_baku_id');
        const selected = select.options[select.selectedIndex];
        const nama = selected ? (selected.getAttribute('data-nama') || 'bahan ini') : 'bahan ini';
        const satuan = selected ? (selected.getAttribute('data-satuan') || '') : '';
        const jumlah = document.getElementById('jumlah').value || '0';

        return confirm('Konfirmasi pengurangan stok waste untuk ' + nama + ' sebanyak ' + jumlah + ' ' + satuan + '? Stok akan langsung dikurangi.');
    }

    document.addEventListener('DOMContentLoaded', function () {
        updateInfoBahanWaste();
    });
</script>
@endsection
