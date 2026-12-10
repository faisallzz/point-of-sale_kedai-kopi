@extends('layouts.app')

@section('title', 'Riwayat Transaksi Penjualan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-stone-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold uppercase tracking-wider mb-1">
                <span>🧾</span> Layanan Penjualan
            </div>
            <h1 class="text-2xl font-extrabold text-stone-800">Riwayat Transaksi Penjualan</h1>
            <p class="text-xs text-stone-500 mt-0.5">Daftar transaksi pesanan minuman, metode pembayaran, catatan barista, dan cetak struk kasir.</p>
        </div>
        <div>
            <a href="{{ route('transaksi.create') }}" class="px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow-md transition inline-flex items-center gap-2">
                <span>➕</span> Catat Transaksi Baru
            </a>
        </div>
    </div>

    <!-- Filter Pencarian & Rentang Tanggal -->
    <form method="GET" action="{{ route('transaksi.index') }}" class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <div class="lg:col-span-2">
            <label for="search" class="block text-[11px] font-bold text-stone-600 uppercase mb-1">Cari No. Transaksi / Pelanggan</label>
            <input
                type="text"
                name="search"
                id="search"
                value="{{ request('search') }}"
                placeholder="TRX-... atau nama pelanggan"
                class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500"
            >
        </div>
        <div>
            <label for="metode" class="block text-[11px] font-bold text-stone-600 uppercase mb-1">Metode</label>
            <select name="metode" id="metode" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="">Semua Metode</option>
                <option value="tunai" {{ request('metode') === 'tunai' ? 'selected' : '' }}>💵 Tunai</option>
                <option value="qris" {{ request('metode') === 'qris' ? 'selected' : '' }}>📱 QRIS</option>
            </select>
        </div>
        <div>
            <label for="kasir_id" class="block text-[11px] font-bold text-stone-600 uppercase mb-1">Petugas</label>
            <select name="kasir_id" id="kasir_id" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="">Semua Petugas</option>
                @foreach($kasirs as $k)
                    <option value="{{ $k->id }}" {{ (string) request('kasir_id') === (string) $k->id ? 'selected' : '' }}>{{ $k->nama_pengguna }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tanggal_mulai" class="block text-[11px] font-bold text-stone-600 uppercase mb-1">Dari Tanggal</label>
            <input type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ request('tanggal_mulai') }}" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div class="flex items-center gap-2">
            <div class="flex-1">
                <label for="tanggal_akhir" class="block text-[11px] font-bold text-stone-600 uppercase mb-1">Sampai</label>
                <input type="date" name="tanggal_akhir" id="tanggal_akhir" value="{{ request('tanggal_akhir') }}" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs transition">
                Filter
            </button>
            @if(request()->hasAny(['search', 'metode', 'kasir_id', 'tanggal_mulai', 'tanggal_akhir']))
                <a href="{{ route('transaksi.index') }}" class="px-2.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-600 font-bold text-xs border border-stone-300 transition" title="Reset filter">
                    ✕
                </a>
            @endif
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs divide-y divide-stone-200">
                <thead class="bg-stone-100 text-stone-600 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5">No</th>
                        <th class="px-4 py-3.5">No. Transaksi</th>
                        <th class="px-4 py-3.5">Kasir & Pelanggan</th>
                        <th class="px-4 py-3.5">Tanggal</th>
                        <th class="px-4 py-3.5">Rincian Item</th>
                        <th class="px-4 py-3.5">Pembayaran</th>
                        <th class="px-4 py-3.5">Total Bayar</th>
                        <th class="px-4 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 bg-white">
                    @forelse($transaksis as $index => $trx)
                        <tr class="hover:bg-emerald-50/20 transition">
                            <td class="px-4 py-4 font-semibold text-stone-500">
                                {{ $transaksis->firstItem() + $index }}
                            </td>
                            <td class="px-4 py-4 font-mono font-bold text-stone-900 text-xs">
                                {{ $trx->nomor_transaksi }}
                                @if($trx->kode_promo)
                                    <div class="mt-1">
                                        <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-sans font-bold">
                                            🏷️ {{ $trx->kode_promo }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-bold text-stone-800">{{ $trx->nama_pelanggan ?: 'Pelanggan Umum' }}</div>
                                <div class="text-[11px] text-stone-500 mt-0.5">☕ {{ $trx->user->nama_pengguna ?? 'Kasir #' . $trx->user_id }}</div>
                            </td>
                            <td class="px-4 py-4 text-stone-500">
                                {{ $trx->tanggal_transaksi ? \Carbon\Carbon::parse($trx->tanggal_transaksi)->format('d M Y, H:i') : '-' }}
                            </td>
                            <td class="px-4 py-4 text-stone-600">
                                @forelse($trx->detailTransaksis as $dt)
                                    <span class="inline-block px-2 py-0.5 bg-stone-100 rounded text-[11px] font-semibold border border-stone-200 mr-1 mb-1">
                                        {{ $dt->menu->nama_menu ?? 'Item' }} ({{ $dt->jumlah }}x)
                                        @if($dt->catatan_item)
                                            <em class="text-stone-400 font-normal">· {{ $dt->catatan_item }}</em>
                                        @endif
                                    </span>
                                @empty
                                    <span class="text-stone-400 italic">-</span>
                                @endforelse
                            </td>
                            <td class="px-4 py-4">
                                @if(($trx->metode_pembayaran ?? 'tunai') === 'qris')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 border border-indigo-200 text-[10px] font-bold uppercase">
                                        📱 QRIS
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold uppercase">
                                        💵 Tunai
                                    </span>
                                    @if((float) $trx->uang_kembalian > 0)
                                        <div class="text-[10px] text-stone-400 mt-1">
                                            Kembali: Rp {{ number_format($trx->uang_kembalian, 0, ',', '.') }}
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-extrabold text-emerald-700 text-sm">
                                    Rp {{ number_format($trx->total_bayar, 0, ',', '.') }}
                                </div>
                                @if((float) $trx->diskon_nominal > 0)
                                    <div class="text-[10px] text-rose-600 font-semibold">
                                        Diskon: -Rp {{ number_format($trx->diskon_nominal, 0, ',', '.') }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('transaksi.struk', $trx) }}"
                                        target="_blank"
                                        class="px-2.5 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold text-xs border border-stone-300 transition inline-flex items-center gap-1"
                                        title="Lihat & cetak struk pembayaran"
                                    >
                                        <span>🖨️</span> Struk
                                    </a>

                                    @if($trx->laporan_penjualan_id === null)
                                        <form
                                            id="delete-form-{{ $trx->id }}"
                                            method="POST"
                                            action="{{ route('transaksi.destroy', $trx) }}"
                                            data-nomor="{{ $trx->nomor_transaksi }}"
                                            onsubmit="return confirm('Apakah Anda yakin ingin menghapus transaksi ' + this.dataset.nomor + '? Stok bahan baku akan dikembalikan otomatis.');"
                                            class="inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs border border-rose-200 transition inline-flex items-center gap-1 shadow-xs"
                                                title="Hapus transaksi jika ada kesalahan input"
                                            >
                                                <span>🗑️</span> Hapus
                                            </button>
                                        </form>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded text-[11px] font-semibold text-stone-400 bg-stone-100 border border-stone-200" title="Transaksi telah tutup buku dalam laporan penjualan dan tidak dapat dihapus">
                                            <span>🔒</span> Terkunci
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-stone-400">Belum ada transaksi yang sesuai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transaksis->hasPages())
            <div class="p-4 bg-stone-50 border-t border-stone-200">
                {{ $transaksis->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
