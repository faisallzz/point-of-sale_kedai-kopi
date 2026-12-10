@extends('layouts.app')

@section('title', 'Manajemen Shift Kasir & Rekonsiliasi Kas')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-stone-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold uppercase tracking-wider mb-1">
                <span>⏱️</span> Operasional & Audit Laci Kas
            </div>
            <h1 class="text-2xl font-extrabold text-stone-800">Manajemen Shift Kasir</h1>
            <p class="text-xs text-stone-500 mt-0.5">Pencatatan modal kas awal, pantauan penjualan Tunai/QRIS per shift, dan rekonsiliasi selisih kas akhir.</p>
        </div>
        @if(auth()->user()->isAdmin() || auth()->user()->isKasir())
            <a href="{{ route('transaksi.create') }}" class="px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow-md transition inline-flex items-center gap-2">
                <span>☕</span> Buka Layar POS Kasir
            </a>
        @endif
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

    <!-- Panel Operasional Shift (Khusus Kasir & Admin) -->
    @if(auth()->user()->isAdmin() || auth()->user()->isKasir())
        @if($shiftAktif)
            <!-- Shift Sedang Aktif: Ringkasan + Form Tutup Shift -->
            <div class="bg-white p-6 rounded-2xl border border-emerald-200 shadow-sm space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-stone-200">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold uppercase">
                            <span>🟢</span> Shift Sedang Berjalan
                        </span>
                        <h2 class="text-lg font-extrabold text-stone-800 mt-1">
                            Petugas: {{ auth()->user()->nama_pengguna }} · Dibuka {{ $shiftAktif->dibuka_pada->format('d M Y, H:i') }}
                        </h2>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-xl bg-stone-50 border border-stone-200">
                        <p class="text-[11px] font-bold text-stone-500 uppercase">Modal Kas Awal</p>
                        <p class="text-lg font-extrabold text-stone-800 mt-0.5">Rp {{ number_format($shiftAktif->modal_kas_awal, 0, ',', '.') }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                        <p class="text-[11px] font-bold text-emerald-700 uppercase">Penjualan Tunai (Sistem)</p>
                        <p class="text-lg font-extrabold text-emerald-800 mt-0.5">Rp {{ number_format($shiftAktif->total_tunai_sistem, 0, ',', '.') }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-indigo-50 border border-indigo-200">
                        <p class="text-[11px] font-bold text-indigo-700 uppercase">Penjualan QRIS (Sistem)</p>
                        <p class="text-lg font-extrabold text-indigo-800 mt-0.5">Rp {{ number_format($shiftAktif->total_qris_sistem, 0, ',', '.') }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200">
                        <p class="text-[11px] font-bold text-amber-800 uppercase">Estimasi Uang di Laci</p>
                        <p class="text-lg font-extrabold text-amber-900 mt-0.5">Rp {{ number_format($shiftAktif->estimasi_kas_laci, 0, ',', '.') }}</p>
                        <span class="text-[10px] text-amber-700">Modal Awal + Tunai Sistem</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('shift-kasir.tutup', $shiftAktif) }}" onsubmit="return confirm('Apakah Anda yakin ingin menutup shift kasir sekarang? Pastikan uang tunai di laci sudah dihitung dengan benar.');" class="pt-4 border-t border-stone-200 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    @csrf
                    <div>
                        <label for="uang_fisik_akhir" class="block text-xs font-bold text-stone-700 uppercase mb-1.5">
                            Uang Fisik Aktual di Laci (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="number"
                            step="any"
                            min="0"
                            name="uang_fisik_akhir"
                            id="uang_fisik_akhir"
                            required
                            value="{{ old('uang_fisik_akhir', (float) $shiftAktif->estimasi_kas_laci) }}"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-bold focus:outline-none focus:ring-2 focus:ring-rose-500"
                        >
                    </div>
                    <div>
                        <label for="catatan_tutup" class="block text-xs font-bold text-stone-700 uppercase mb-1.5">
                            Catatan Penutupan Shift (Opsional)
                        </label>
                        <input
                            type="text"
                            name="catatan_shift"
                            id="catatan_tutup"
                            maxlength="255"
                            value="{{ old('catatan_shift', $shiftAktif->catatan_shift) }}"
                            placeholder="Misal: Shift pagi lancar, kas cocok"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500"
                        >
                    </div>
                    <div>
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-md transition">
                            🔒 Tutup Shift & Simpan Rekonsiliasi
                        </button>
                    </div>
                </form>
            </div>
        @else
            <!-- Belum Ada Shift Aktif: Form Buka Shift -->
            <div class="bg-white p-6 rounded-2xl border border-amber-200 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-stone-800 flex items-center gap-2">
                        <span>🔓</span> Buka Shift Kasir Baru
                    </h2>
                    <p class="text-xs text-stone-500 mt-0.5">Masukkan jumlah uang tunai awal (modal kembalian di laci) sebelum melayani pelanggan agar sistem merekonsiliasi kas otomatis.</p>
                </div>

                <form method="POST" action="{{ route('shift-kasir.buka') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    @csrf
                    <div>
                        <label for="modal_kas_awal" class="block text-xs font-bold text-stone-700 uppercase mb-1.5">
                            Modal Kas Awal Laci (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="number"
                            step="any"
                            min="0"
                            name="modal_kas_awal"
                            id="modal_kas_awal"
                            required
                            value="{{ old('modal_kas_awal', 200000) }}"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500"
                        >
                    </div>
                    <div>
                        <label for="catatan_buka" class="block text-xs font-bold text-stone-700 uppercase mb-1.5">
                            Catatan Shift (Opsional)
                        </label>
                        <input
                            type="text"
                            name="catatan_shift"
                            id="catatan_buka"
                            maxlength="255"
                            value="{{ old('catatan_shift') }}"
                            placeholder="Misal: Shift Pagi (08:00 - 15:00)"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                        >
                    </div>
                    <div>
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold shadow-md transition">
                            🟢 Mulai Shift Sekarang
                        </button>
                    </div>
                </form>
            </div>
        @endif
    @endif

    <!-- Tabel Riwayat Shift & Rekonsiliasi -->
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-stone-200 flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-stone-800">📋 Riwayat Shift & Rekonsiliasi Laci Kas</h2>
            <span class="text-xs text-stone-400">Audit selisih kas per sesi kasir</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs divide-y divide-stone-200">
                <thead class="bg-stone-100 text-stone-600 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Petugas</th>
                        <th class="px-4 py-3">Waktu Shift</th>
                        <th class="px-4 py-3 text-center">Trx</th>
                        <th class="px-4 py-3">Modal Awal</th>
                        <th class="px-4 py-3">Tunai / QRIS Sistem</th>
                        <th class="px-4 py-3">Kas Fisik Akhir</th>
                        <th class="px-4 py-3">Selisih Kas</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 bg-white">
                    @forelse($shifts as $shift)
                        <tr class="hover:bg-stone-50 transition">
                            <td class="px-4 py-3.5 font-bold text-stone-800">
                                {{ $shift->user->nama_pengguna ?? '-' }}
                                @if($shift->catatan_shift)
                                    <div class="text-[10px] font-normal text-stone-400 mt-0.5">{{ $shift->catatan_shift }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-stone-600">
                                <div>Buka: <span class="font-semibold">{{ $shift->dibuka_pada ? $shift->dibuka_pada->format('d M Y, H:i') : '-' }}</span></div>
                                <div>Tutup: <span class="font-semibold">{{ $shift->ditutup_pada ? $shift->ditutup_pada->format('d M Y, H:i') : 'Masih berjalan' }}</span></div>
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold text-stone-700">
                                {{ $shift->transaksi_penjualans_count ?? 0 }}
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-stone-700">
                                Rp {{ number_format($shift->modal_kas_awal, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-emerald-700">Tunai: Rp {{ number_format($shift->total_tunai_sistem, 0, ',', '.') }}</div>
                                <div class="font-bold text-indigo-700">QRIS: Rp {{ number_format($shift->total_qris_sistem, 0, ',', '.') }}</div>
                            </td>
                            <td class="px-4 py-3.5 font-bold text-stone-800">
                                @if($shift->uang_fisik_akhir !== null)
                                    Rp {{ number_format($shift->uang_fisik_akhir, 0, ',', '.') }}
                                @else
                                    <span class="text-stone-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-extrabold">
                                @if($shift->selisih_kas === null)
                                    <span class="text-stone-400">-</span>
                                @elseif((float) $shift->selisih_kas === 0.0)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px]">✓ Pas (Rp 0)</span>
                                @elseif((float) $shift->selisih_kas > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 border border-indigo-200 text-[10px]">+Rp {{ number_format($shift->selisih_kas, 0, ',', '.') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-200 text-[10px]">-Rp {{ number_format(abs((float) $shift->selisih_kas), 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($shift->status === 'aktif')
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-[10px] uppercase">Aktif</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-stone-100 text-stone-600 border border-stone-200 font-bold text-[10px] uppercase">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-stone-400">Belum ada riwayat shift kasir tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($shifts->hasPages())
            <div class="p-4 bg-stone-50 border-t border-stone-200">
                {{ $shifts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
