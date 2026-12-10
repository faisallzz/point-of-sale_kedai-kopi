@extends('layouts.app')

@section('title', 'Master Bahan Baku')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-stone-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold uppercase tracking-wider mb-1">
                <span>📦</span> {{ auth()->user()->isAdmin() ? 'Master Data Bahan Baku' : 'Monitoring Stok (Read-Only Pemilik)' }}
            </div>
            <h1 class="text-2xl font-extrabold text-stone-800">Daftar Stok Bahan Baku</h1>
            <p class="text-xs text-stone-500 mt-0.5">
                @if(auth()->user()->isAdmin())
                    Kelola stok persediaan bahan baku kedai, ambang stok minimum, restock pembelian, waste, dan kartu mutasi.
                @else
                    Pantau kondisi persediaan bahan baku kedai kopi secara real-time beserta riwayat kartu mutasi stok.
                @endif
            </p>
        </div>
        @if(auth()->user()->isAdmin())
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('waste.index') }}" class="px-3.5 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs border border-rose-200 shadow-xs transition inline-flex items-center gap-1.5">
                    <span>🗑️</span> Catat Waste
                </a>
                <a href="{{ route('bahan-baku.create') }}" class="px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow-md transition inline-flex items-center gap-2">
                    <span>➕</span> Tambah Bahan Baku
                </a>
            </div>
        @endif
    </div>

    <!-- Ringkasan Kondisi Stok & Filter -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('bahan-baku.index') }}" class="px-3 py-1.5 rounded-full font-bold border transition {{ !request('kondisi') ? 'bg-stone-800 text-white border-stone-800' : 'bg-stone-100 text-stone-700 border-stone-200 hover:bg-stone-200' }}">
                Semua ({{ $jumlahHabis + $jumlahMenipis + $jumlahAman }})
            </a>
            <a href="{{ route('bahan-baku.index', array_merge(request()->except('page'), ['kondisi' => 'Habis'])) }}" class="px-3 py-1.5 rounded-full font-bold border transition {{ request('kondisi') === 'Habis' ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' }}">
                ✕ Habis ({{ $jumlahHabis }})
            </a>
            <a href="{{ route('bahan-baku.index', array_merge(request()->except('page'), ['kondisi' => 'Perlu Ditambah'])) }}" class="px-3 py-1.5 rounded-full font-bold border transition {{ request('kondisi') === 'Perlu Ditambah' ? 'bg-amber-600 text-white border-amber-600' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' }}">
                ⚠️ Perlu Ditambah ({{ $jumlahMenipis }})
            </a>
            <a href="{{ route('bahan-baku.index', array_merge(request()->except('page'), ['kondisi' => 'Aman'])) }}" class="px-3 py-1.5 rounded-full font-bold border transition {{ request('kondisi') === 'Aman' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' }}">
                ✓ Aman ({{ $jumlahAman }})
            </a>
        </div>

        <form method="GET" action="{{ route('bahan-baku.index') }}" class="flex items-center gap-2">
            @if(request('kondisi'))
                <input type="hidden" name="kondisi" value="{{ request('kondisi') }}">
            @endif
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari bahan baku..."
                class="px-3 py-1.5 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500"
            >
            <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold transition">Cari</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs divide-y divide-stone-200">
                <thead class="bg-stone-100 text-stone-600 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5">No</th>
                        <th class="px-4 py-3.5">Nama Bahan Baku</th>
                        <th class="px-4 py-3.5">Sisa Stok</th>
                        <th class="px-4 py-3.5">Satuan</th>
                        <th class="px-4 py-3.5">Harga Beli Satuan</th>
                        <th class="px-4 py-3.5">Kondisi Stok</th>
                        <th class="px-4 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 bg-white">
                    @forelse($bahanBakus as $index => $b)
                        <tr class="hover:bg-emerald-50/20 transition">
                            <td class="px-4 py-4 font-semibold text-stone-500">
                                {{ $bahanBakus->firstItem() + $index }}
                            </td>
                            <td class="px-4 py-4 font-bold text-stone-800 text-sm">
                                📦 {{ $b->nama_bahan_baku }}
                                @if($b->stok_minimum !== null && (float) $b->stok_minimum > 0)
                                    <div class="text-[10px] font-normal text-stone-400 mt-0.5">
                                        Batas min: {{ number_format($b->stok_minimum, 0, ',', '.') }} {{ $b->satuan }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 font-extrabold text-stone-900 text-sm">
                                {{ number_format($b->stok, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 font-semibold text-stone-600 uppercase">
                                {{ $b->satuan }}
                            </td>
                            <td class="px-4 py-4 font-bold text-stone-700">
                                Rp {{ number_format($b->harga_satuan, 0, ',', '.') }} <span class="text-[10px] text-stone-400 font-normal">/ {{ $b->satuan }}</span>
                            </td>
                            <td class="px-4 py-4">
                                <span class="px-2.5 py-1 rounded-full border {{ $b->badge_kondisi_class }} font-bold text-[10px] uppercase">
                                    {{ $b->status_kondisi_stok }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                    <a
                                        href="{{ route('bahan-baku.mutasi', $b) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs border border-indigo-200 transition"
                                        title="Lihat kartu mutasi stok, restock, atau catat waste"
                                    >
                                        📜 Mutasi
                                    </a>

                                    @if(auth()->user()->isAdmin())
                                        <a
                                            href="{{ route('bahan-baku.edit', $b) }}"
                                            class="px-2.5 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold text-xs border border-stone-300 transition"
                                            title="Edit sisa stok atau data bahan baku"
                                        >
                                            ✏️ Edit
                                        </a>

                                        @if(($b->komposisi_menus_count ?? 0) === 0)
                                            <form
                                                action="{{ route('bahan-baku.destroy', $b) }}"
                                                method="POST"
                                                data-nama="{{ $b->nama_bahan_baku }}"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus bahan baku ' + this.dataset.nama + '? Tindakan ini tidak dapat dibatalkan.');"
                                                class="inline"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs border border-rose-200 transition"
                                                    title="Hapus bahan baku yang tidak digunakan resep menu"
                                                >
                                                    🗑️ Hapus
                                                </button>
                                            </form>
                                        @else
                                            <span
                                                class="px-2 py-1 rounded text-[11px] font-semibold text-stone-400 bg-stone-100 border border-stone-200 cursor-not-allowed"
                                                title="Bahan baku masih digunakan dalam komposisi resep menu"
                                            >
                                                🔒 Dipakai Resep
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-stone-400">Belum ada bahan baku yang sesuai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($bahanBakus->hasPages())
            <div class="p-4 bg-stone-50 border-t border-stone-200">
                {{ $bahanBakus->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
