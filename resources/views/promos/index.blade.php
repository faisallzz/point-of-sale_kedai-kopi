@extends('layouts.app')

@section('title', 'Manajemen Promo & Diskon')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-stone-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold uppercase tracking-wider mb-1">
                <span>🏷️</span> Otoritas Admin
            </div>
            <h1 class="text-2xl font-extrabold text-stone-800">Manajemen Kode Promo & Diskon</h1>
            <p class="text-xs text-stone-500 mt-0.5">Atur kode voucher potongan harga persentase atau nominal yang dapat digunakan kasir saat transaksi.</p>
        </div>
        <div>
            <a href="{{ route('admin.promos.create') }}" class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs shadow-md transition inline-flex items-center gap-2">
                <span>➕</span> Tambah Promo Baru
            </a>
        </div>
    </div>

    <!-- Tabel Promo -->
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs divide-y divide-stone-200">
                <thead class="bg-stone-100 text-stone-600 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">No</th>
                        <th class="px-5 py-3.5">Kode Promo</th>
                        <th class="px-5 py-3.5">Nama Promo</th>
                        <th class="px-5 py-3.5">Potongan</th>
                        <th class="px-5 py-3.5">Minimal Belanja</th>
                        <th class="px-5 py-3.5">Berlaku Sampai</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 bg-white">
                    @forelse($promos as $index => $promo)
                        @php
                            $kedaluwarsa = $promo->berlaku_sampai !== null && $promo->berlaku_sampai->isBefore(today());
                        @endphp
                        <tr class="hover:bg-amber-50/30 transition">
                            <td class="px-5 py-4 font-semibold text-stone-500">{{ $promos->firstItem() + $index }}</td>
                            <td class="px-5 py-4">
                                <span class="font-mono font-extrabold text-xs px-2.5 py-1 rounded-lg bg-amber-50 text-amber-900 border border-amber-200">
                                    {{ $promo->kode_promo }}
                                </span>
                            </td>
                            <td class="px-5 py-4 font-bold text-stone-800">{{ $promo->nama_promo }}</td>
                            <td class="px-5 py-4 font-extrabold text-emerald-700">
                                @if($promo->tipe_potongan === 'persen')
                                    {{ rtrim(rtrim(number_format($promo->nilai, 2, ',', '.'), '0'), ',') }}%
                                @else
                                    Rp {{ number_format($promo->nilai, 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="px-5 py-4 font-semibold text-stone-600">
                                Rp {{ number_format($promo->minimal_belanja, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 text-stone-500">
                                {{ $promo->berlaku_sampai ? $promo->berlaku_sampai->format('d M Y') : 'Tanpa batas waktu' }}
                            </td>
                            <td class="px-5 py-4">
                                @if(! $promo->is_aktif)
                                    <span class="px-2.5 py-1 rounded-full bg-stone-200 text-stone-700 border border-stone-300 font-bold text-[10px] uppercase">Nonaktif</span>
                                @elseif($kedaluwarsa)
                                    <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 border border-rose-200 font-bold text-[10px] uppercase">Kedaluwarsa</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-[10px] uppercase">Aktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.promos.edit', $promo) }}" class="px-2.5 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold text-xs border border-stone-300 transition">
                                        ✏️ Edit
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.promos.destroy', $promo) }}"
                                        data-kode="{{ $promo->kode_promo }}"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus promo ' + this.dataset.kode + '? Tindakan ini tidak dapat dibatalkan.');"
                                        class="inline"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs border border-rose-200 transition">
                                            🗑️ Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-stone-400">Belum ada kode promo terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($promos->hasPages())
            <div class="p-4 bg-stone-50 border-t border-stone-200">
                {{ $promos->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
