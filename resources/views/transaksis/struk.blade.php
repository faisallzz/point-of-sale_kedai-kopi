@extends('layouts.app')

@section('title', 'Struk Transaksi — ' . $transaksi->nomor_transaksi)

@push('styles')
<style>
    .receipt-paper {
        max-width: 340px;
        margin: 0 auto;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
    }
    .receipt-divider {
        border-top: 1px dashed #a8a29e;
    }
    @media print {
        @page {
            size: 80mm auto;
            margin: 4mm;
        }
        .receipt-paper {
            max-width: 100% !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-6">
    <!-- Bar Aksi Layar (Tidak ikut tercetak) -->
    <div class="no-print max-w-md mx-auto flex items-center justify-between gap-3">
        <a href="{{ route('transaksi.index') }}" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold border border-stone-300 transition">
            &larr; Kembali ke Riwayat
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('transaksi.create') }}" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold transition">
                + Transaksi Baru
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold shadow-md transition inline-flex items-center gap-1.5">
                <span>🖨️</span> Cetak Struk
            </button>
        </div>
    </div>

    <!-- Kertas Struk Thermal -->
    <div class="receipt-paper bg-white p-6 rounded-2xl border border-stone-200 shadow-md text-stone-800 text-xs space-y-3">
        <div class="text-center space-y-1">
            <div class="text-2xl">☕</div>
            <h1 class="text-base font-extrabold uppercase tracking-wider">POS KEDAI KOPI</h1>
            <p class="text-[11px] text-stone-500">Jl. Raya Kedai Kopi No. 8 · Tebuireng Jombang</p>
            <p class="text-[10px] text-stone-400">Freshly Roasted · Daily Brewed</p>
        </div>

        <div class="receipt-divider pt-2.5 space-y-1 text-[11px]">
            <div class="flex justify-between">
                <span class="text-stone-500">No. Struk</span>
                <span class="font-bold">{{ $transaksi->nomor_transaksi }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-stone-500">Tanggal</span>
                <span>{{ $transaksi->tanggal_transaksi ? $transaksi->tanggal_transaksi->format('d/m/Y H:i') : '-' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-stone-500">Kasir</span>
                <span>{{ $transaksi->user->nama_pengguna ?? '-' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-stone-500">Pelanggan</span>
                <span class="font-bold">{{ $transaksi->nama_pelanggan ?: 'Pelanggan Umum' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-stone-500">Pembayaran</span>
                <span class="font-bold uppercase">{{ $transaksi->metode_pembayaran ?? 'tunai' }}</span>
            </div>
        </div>

        <div class="receipt-divider pt-2.5 space-y-2">
            @foreach($transaksi->detailTransaksis as $item)
                @php
                    $hargaUnit = (float) $item->harga_satuan > 0
                        ? (float) $item->harga_satuan
                        : ($item->jumlah > 0 ? (float) $item->subtotal / $item->jumlah : 0);
                @endphp
                <div>
                    <div class="flex justify-between font-bold">
                        <span>{{ $item->menu->nama_menu ?? 'Menu' }}</span>
                        <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="text-[11px] text-stone-500 flex justify-between">
                        <span>{{ $item->jumlah }} x Rp {{ number_format($hargaUnit, 0, ',', '.') }}</span>
                    </div>
                    @if($item->catatan_item)
                        <div class="text-[10px] text-stone-500 italic">
                            Catatan: {{ $item->catatan_item }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="receipt-divider pt-2.5 space-y-1 text-[11px]">
            @php
                $subtotalTampil = (float) $transaksi->subtotal_kotor > 0
                    ? (float) $transaksi->subtotal_kotor
                    : (float) $transaksi->total_bayar;
                $uangDiterimaTampil = (float) $transaksi->uang_diterima > 0
                    ? (float) $transaksi->uang_diterima
                    : (float) $transaksi->total_bayar;
            @endphp
            <div class="flex justify-between">
                <span>Subtotal</span>
                <span>Rp {{ number_format($subtotalTampil, 0, ',', '.') }}</span>
            </div>
            @if((float) $transaksi->diskon_nominal > 0)
                <div class="flex justify-between text-rose-700 font-semibold">
                    <span>Diskon {{ $transaksi->kode_promo ? '(' . $transaksi->kode_promo . ')' : '' }}</span>
                    <span>- Rp {{ number_format($transaksi->diskon_nominal, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex justify-between text-sm font-extrabold pt-1 border-t border-stone-200">
                <span>TOTAL</span>
                <span>Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between pt-1">
                <span>Bayar ({{ strtoupper($transaksi->metode_pembayaran ?? 'TUNAI') }})</span>
                <span>Rp {{ number_format($uangDiterimaTampil, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between font-bold">
                <span>Kembalian</span>
                <span>Rp {{ number_format($transaksi->uang_kembalian ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="receipt-divider pt-3 text-center space-y-1 text-[11px] text-stone-500">
            <p class="font-bold text-stone-700">Terima kasih atas kunjungan Anda!</p>
            <p class="text-[10px]">Selamat menikmati secangkir kopi terbaik hari ini.</p>
        </div>
    </div>
</div>
@endsection
