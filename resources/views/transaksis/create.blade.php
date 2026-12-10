@extends('layouts.app')

@section('title', 'Catat Transaksi Kasir')

@section('content')
<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-5 sm:p-6 rounded-2xl border border-stone-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold uppercase tracking-wider mb-1">
                <span>☕</span> Layanan Kasir
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-stone-800">Catat Transaksi</h1>
            <p class="text-xs text-stone-500 mt-0.5">Pilih menu, tambahkan catatan barista, terapkan promo, dan proses pembayaran Tunai/QRIS secara real-time.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($shiftAktif)
                <a href="{{ route('shift-kasir.index') }}" class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-200 transition inline-flex items-center gap-1.5">
                    <span>🟢</span> Shift Aktif ({{ $shiftAktif->dibuka_pada->format('H:i') }})
                </a>
            @else
                <a href="{{ route('shift-kasir.index') }}" class="px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold border border-amber-200 transition inline-flex items-center gap-1.5">
                    <span>⏱️</span> Buka Shift Kasir
                </a>
            @endif
            <a href="{{ route('waste.index') }}" class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold border border-rose-200 transition inline-flex items-center gap-1.5" title="Laporkan bahan baku tumpah, rusak, atau basi">
                <span>🗑️</span> Lapor Waste
            </a>
            <a href="{{ route('transaksi.index') }}" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold border border-stone-300 transition flex items-center gap-1.5">
                <span>&larr;</span> Riwayat
            </a>
        </div>
    </div>

    <!-- Alert Error Validasi Server -->
    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-sm">
            <div class="flex items-center gap-2 mb-1.5 font-bold text-sm">
                <span>⚠️</span> Pesanan belum dapat disimpan:
            </div>
            <ul class="list-disc list-inside text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Tata Letak 2 Kolom (Layar Lebar) & 1 Kolom (Mobile) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Kolom Kiri: Katalog Kartu Menu + Pencarian & Filter Kategori -->
        <div class="lg:col-span-7 xl:col-span-8 space-y-4">
            <!-- Bar Pencarian & Kategori Instan -->
            <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <div class="flex-1">
                        <input
                            type="text"
                            id="pos-search-input"
                            oninput="filterKatalogMenu()"
                            placeholder="🔍 Cari nama menu cepat (contoh: Latte, Espresso)..."
                            class="w-full px-3.5 py-2 rounded-xl border border-stone-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 bg-white transition"
                        >
                    </div>
                    <span id="label-jumlah-menu" class="text-[11px] font-bold text-stone-500">
                        Menampilkan {{ $menus->count() }} menu
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        data-kategori="ALL"
                        onclick="pilihKategoriFilter('ALL')"
                        class="kategori-pill px-3 py-1 rounded-full text-xs font-bold border transition bg-amber-900 text-white border-amber-900"
                    >
                        Semua ({{ $menus->count() }})
                    </button>
                    @foreach($kategoris as $kat)
                        <button
                            type="button"
                            data-kategori="{{ $kat }}"
                            onclick="pilihKategoriFilter('{{ e($kat) }}')"
                            class="kategori-pill px-3 py-1 rounded-full text-xs font-bold border transition bg-stone-100 text-stone-700 border-stone-200 hover:bg-stone-200"
                        >
                            {{ $kat }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Grid Menu: 2 kolom di HP, 3 kolom di layar besar -->
            <div id="menu-catalog-grid" class="grid grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4">
                @foreach ($menus as $menu)
                    @php
                        $tersedia = $menu->is_tersedia;
                        $stokPorsi = $menu->stok_porsi;
                        $kategoriLabel = $menu->kategori ?: 'Kopi';
                    @endphp
                    <div
                        data-menu-card="1"
                        data-nama="{{ strtolower($menu->nama_menu) }}"
                        data-kategori="{{ $kategoriLabel }}"
                        @if($tersedia)
                            onclick="tambahItem({{ $menu->id }})"
                            role="button"
                            tabindex="0"
                            onkeydown="if(event.key === 'Enter' || event.key === ' ') { event.preventDefault(); tambahItem({{ $menu->id }}); }"
                            class="group bg-white rounded-2xl border border-stone-200 hover:border-amber-500/60 shadow-sm hover:shadow-md transition duration-200 overflow-hidden flex flex-col cursor-pointer select-none"
                        @else
                            class="bg-stone-50 rounded-2xl border border-stone-200/80 shadow-xs opacity-60 overflow-hidden flex flex-col cursor-not-allowed select-none"
                            title="Menu tidak dapat dipesan karena bahan baku habis: {{ implode(', ', $menu->bahan_habis) }}"
                        @endif
                    >
                        <!-- Gambar Menu (Rasio 4:3) -->
                        <div class="relative w-full aspect-[4/3] bg-stone-100 overflow-hidden" style="aspect-ratio: 4/3;">
                            <img
                                src="{{ $menu->gambar_url }}"
                                alt="{{ $menu->nama_menu }}"
                                loading="lazy"
                                class="w-full h-full object-cover {{ $tersedia ? 'group-hover:scale-105 transition-transform duration-300' : 'grayscale' }}"
                            >
                            @if($tersedia)
                                <span class="absolute top-2 right-2 bg-amber-950/80 text-amber-200 text-[10px] font-bold px-2 py-0.5 rounded-full backdrop-blur-sm shadow">
                                    {{ $kategoriLabel }}
                                </span>
                                @if($stokPorsi !== null && $stokPorsi <= 10)
                                    <span class="absolute bottom-2 left-2 bg-amber-500/90 text-stone-900 text-[10px] font-extrabold px-2 py-0.5 rounded-md backdrop-blur-sm shadow">
                                        Sisa {{ $stokPorsi }} porsi
                                    </span>
                                @endif
                            @else
                                <span class="absolute top-2 right-2 bg-rose-600 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full shadow">
                                    ✕ Habis
                                </span>
                                <div class="absolute inset-0 bg-stone-900/40 flex items-center justify-center">
                                    <span class="px-2.5 py-1 rounded-lg bg-rose-600/90 text-white text-xs font-extrabold shadow">
                                        Stok Habis
                                    </span>
                                </div>
                            @endif
                        </div>

                        <!-- Info Menu & Tombol Tambah -->
                        <div class="p-3 sm:p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="font-bold text-stone-800 text-xs sm:text-sm md:text-base leading-snug {{ $tersedia ? 'group-hover:text-amber-900' : 'text-stone-400' }} transition">
                                    {{ $menu->nama_menu }}
                                </h3>
                                <p class="text-xs sm:text-sm font-extrabold {{ $tersedia ? 'text-emerald-700' : 'text-stone-400' }} mt-1">
                                    Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}
                                </p>
                            </div>

                            <div class="mt-3 pt-2.5 border-t border-stone-100 flex items-center justify-between">
                                @if($tersedia)
                                    <span class="text-[11px] text-stone-400 group-hover:text-stone-600 font-medium">
                                        Tambah
                                    </span>
                                    <button
                                        type="button"
                                        class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-amber-50 group-hover:bg-emerald-600 text-amber-900 group-hover:text-white flex items-center justify-center font-bold text-sm sm:text-base transition shadow-sm"
                                        aria-label="Tambah {{ $menu->nama_menu }} ke pesanan"
                                        onclick="event.stopPropagation(); tambahItem({{ $menu->id }});"
                                    >
                                        +
                                    </button>
                                @else
                                    <span class="text-[11px] text-rose-500 font-bold">
                                        Bahan Kosong
                                    </span>
                                    <button
                                        type="button"
                                        disabled
                                        class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-stone-200 text-stone-400 flex items-center justify-center font-bold text-sm cursor-not-allowed"
                                        aria-label="{{ $menu->nama_menu }} habis"
                                    >
                                        ✕
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="catalog-empty-filter" class="hidden py-10 px-4 text-center bg-white rounded-2xl border border-stone-200 text-stone-400 text-xs font-semibold">
                Tidak ada menu yang cocok dengan pencarian atau kategori tersebut.
            </div>
        </div>

        <!-- Kolom Kanan: Panel Pesanan Kasir (Sticky di Layar Lebar) -->
        <div class="lg:col-span-5 xl:col-span-4">
            <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 sm:p-5 lg:sticky lg:top-20 space-y-4">

                <!-- Header Panel Pesanan -->
                <div class="flex items-center justify-between pb-3 border-b border-stone-200">
                    <div class="flex items-center gap-2">
                        <span class="text-lg">🧾</span>
                        <h2 class="font-extrabold text-stone-800 text-sm sm:text-base">Pesanan Pelanggan</h2>
                    </div>
                    <span id="badge-total-item" class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-stone-100 text-stone-600 border border-stone-200">
                        0 Item
                    </span>
                </div>

                <form id="pos-form" method="POST" action="{{ route('transaksi.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="metode_pembayaran" id="input-metode-pembayaran" value="{{ old('metode_pembayaran', 'tunai') }}">
                    <input type="hidden" name="kode_promo" id="input-kode-promo-hidden" value="{{ old('kode_promo') }}">

                    <!-- Input Nama Pelanggan -->
                    <div>
                        <label for="nama_pelanggan" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Nama Pelanggan
                        </label>
                        <input
                            type="text"
                            name="nama_pelanggan"
                            id="nama_pelanggan"
                            maxlength="100"
                            value="{{ old('nama_pelanggan') }}"
                            placeholder="Pelanggan Umum"
                            class="w-full px-3.5 py-2 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 bg-white placeholder-stone-400 font-medium transition"
                        >
                        <span class="text-[11px] text-stone-400 mt-1 block">Boleh dikosongkan (default: Pelanggan Umum).</span>
                    </div>

                    <!-- Wadah Elemen Hidden Input Items -->
                    <div id="hidden-inputs-container"></div>

                    <!-- Daftar Item Pesanan -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-stone-700 uppercase tracking-wider">
                                Item Terpilih & Catatan Barista
                            </span>
                            <button
                                type="button"
                                id="btn-reset-cart"
                                onclick="kosongkanPesanan()"
                                class="text-[11px] font-semibold text-rose-600 hover:text-rose-700 transition hidden"
                            >
                                Kosongkan
                            </button>
                        </div>

                        <!-- Tampilan Saat Pesanan Kosong -->
                        <div id="empty-state" class="py-8 px-4 text-center border-2 border-dashed border-stone-200 rounded-xl bg-stone-50">
                            <span class="text-3xl block mb-2 opacity-60">🛒</span>
                            <p class="text-xs font-bold text-stone-600">Belum ada pesanan.</p>
                            <p class="text-[11px] text-stone-400 mt-0.5">Pilih menu di sebelah kiri.</p>
                        </div>

                        <!-- Tampilan Daftar Item (Scroll jika banyak) -->
                        <div id="items-list" class="space-y-2.5 max-h-[300px] overflow-y-auto pr-1 hidden"></div>
                    </div>

                    <!-- Kode Promo / Diskon -->
                    <div class="border-t border-stone-200 pt-3 space-y-2">
                        <label for="promo-code-input" class="block text-xs font-bold text-stone-700 uppercase tracking-wider">
                            Kode Promo (Opsional)
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                type="text"
                                id="promo-code-input"
                                value="{{ old('kode_promo') }}"
                                placeholder="Masukkan kode (misal: NGOPI10)"
                                class="flex-1 px-3 py-2 rounded-xl border border-stone-300 text-xs uppercase focus:outline-none focus:ring-2 focus:ring-amber-500 bg-white"
                            >
                            <button
                                type="button"
                                onclick="terapkanPromo()"
                                class="px-3 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold transition"
                            >
                                Pakai
                            </button>
                            <button
                                type="button"
                                id="btn-hapus-promo"
                                onclick="hapusPromo()"
                                class="hidden px-2.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-600 text-xs font-bold border border-stone-300 transition"
                                title="Batalkan promo"
                            >
                                ✕
                            </button>
                        </div>
                        <p id="promo-feedback" class="text-[11px] font-semibold hidden"></p>
                        @if($promos->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                @foreach($promos as $p)
                                    <button
                                        type="button"
                                        onclick="isiDanTerapkanPromo('{{ $p->kode_promo }}')"
                                        class="px-2 py-0.5 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold transition"
                                        title="{{ $p->nama_promo }} (Min. Rp {{ number_format($p->minimal_belanja, 0, ',', '.') }})"
                                    >
                                        🏷️ {{ $p->kode_promo }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Rincian Pembayaran & Submit -->
                    <div class="border-t border-stone-200 pt-3.5 space-y-3.5">

                        <!-- Total Pembelian -->
                        <div class="bg-stone-50 p-3 rounded-xl border border-stone-200 space-y-1.5">
                            <div class="flex items-center justify-between text-xs text-stone-600">
                                <span>Subtotal (<span id="label-subtotal-info">0 porsi</span>)</span>
                                <span id="display-subtotal" class="font-bold">Rp 0</span>
                            </div>
                            <div id="row-diskon" class="hidden flex items-center justify-between text-xs text-rose-600 font-semibold">
                                <span>Diskon <span id="label-promo-aktif"></span></span>
                                <span id="display-diskon">- Rp 0</span>
                            </div>
                            <div class="flex items-center justify-between pt-1.5 border-t border-stone-200">
                                <span class="text-xs font-extrabold text-stone-700 uppercase tracking-wider">Total Bayar</span>
                                <div id="display-total" class="text-lg sm:text-xl font-extrabold text-emerald-700">
                                    Rp 0
                                </div>
                            </div>
                        </div>

                        <!-- Pilihan Metode Pembayaran Riil -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-bold text-stone-700 uppercase tracking-wider">Metode Pembayaran</span>
                                <span class="text-[10px] text-emerald-700 font-bold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                    Tercatat di Struk
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    id="btn-metode-tunai"
                                    onclick="pilihMetodePembayaran('tunai')"
                                    class="py-2 px-3 rounded-xl border-2 text-xs font-bold transition flex items-center justify-center gap-1.5 border-emerald-600 bg-emerald-50 text-emerald-800"
                                >
                                    <span>💵</span> Tunai
                                </button>
                                <button
                                    type="button"
                                    id="btn-metode-qris"
                                    onclick="pilihMetodePembayaran('qris')"
                                    class="py-2 px-3 rounded-xl border-2 text-xs font-bold transition flex items-center justify-center gap-1.5 border-stone-200 bg-white text-stone-600 hover:bg-stone-50"
                                >
                                    <span>📱</span> QRIS
                                </button>
                            </div>
                        </div>

                        <!-- Kalkulator Uang Tunai & Kembalian -->
                        <div id="section-uang-tunai" class="space-y-2 bg-emerald-50/40 p-3 rounded-xl border border-emerald-200/80">
                            <label for="uang_diterima" class="block text-xs font-bold text-stone-700 uppercase tracking-wider">
                                Uang Diterima (Tunai)
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-xs font-bold text-stone-500">Rp</span>
                                <input
                                    type="number"
                                    name="uang_diterima"
                                    id="uang_diterima"
                                    min="0"
                                    step="500"
                                    value="{{ old('uang_diterima') }}"
                                    oninput="hitungKembalian()"
                                    placeholder="Kosongkan untuk uang pas"
                                    class="w-full pl-9 pr-3 py-2 rounded-xl border border-stone-300 text-xs sm:text-sm font-bold text-stone-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 bg-white"
                                >
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" onclick="setUangPas()" class="px-2 py-1 rounded-lg bg-white hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold transition">Uang Pas</button>
                                <button type="button" onclick="setNominalTunai(20000)" class="px-2 py-1 rounded-lg bg-white hover:bg-stone-100 text-stone-700 border border-stone-200 text-[10px] font-bold transition">20rb</button>
                                <button type="button" onclick="setNominalTunai(50000)" class="px-2 py-1 rounded-lg bg-white hover:bg-stone-100 text-stone-700 border border-stone-200 text-[10px] font-bold transition">50rb</button>
                                <button type="button" onclick="setNominalTunai(100000)" class="px-2 py-1 rounded-lg bg-white hover:bg-stone-100 text-stone-700 border border-stone-200 text-[10px] font-bold transition">100rb</button>
                            </div>
                            <div class="flex items-center justify-between pt-1.5 border-t border-emerald-200/70 text-xs">
                                <span class="font-bold text-stone-600">Kembalian:</span>
                                <span id="display-kembalian" class="font-extrabold text-emerald-700">Rp 0</span>
                            </div>
                        </div>

                        <!-- Tombol Submit Simpan Transaksi -->
                        <button
                            type="submit"
                            id="btn-submit"
                            class="w-full py-3 px-4 rounded-xl bg-stone-200 hover:bg-stone-300 text-stone-600 text-xs sm:text-sm font-bold shadow-sm transition flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <span>💳</span> Simpan Transaksi
                        </button>
                    </div>
                </form>

            </div>
        </div>

    </div>
</div>

@php
    $menusPayload = $menus->map(function ($item) {
        return [
            'id' => (int) $item->id,
            'nama' => $item->nama_menu,
            'kategori' => $item->kategori ?: 'Kopi',
            'harga' => (int) round($item->harga_jual),
            'gambar_url' => $item->gambar_url,
            'is_tersedia' => (bool) $item->is_tersedia,
            'stok_porsi' => $item->stok_porsi,
            'bahan_habis' => $item->bahan_habis,
        ];
    })->values();

    $oldItems = old('items', []);
@endphp

<script>
    const menusData = @json($menusPayload);
    const menusMap = {};
    menusData.forEach(function (m) {
        menusMap[m.id] = m;
    });

    const promoCheckUrl = @json(route('promo.cek'));

    // Keranjang pesanan kasir: { [menuId]: { qty: number, catatan: string } }
    let cart = {};
    let activeCategory = 'ALL';
    let currentSubtotal = 0;
    let currentDiscount = 0;
    let activePromoCode = @json(old('kode_promo', ''));
    let currentTotalBayar = 0;

    // Pulihkan pesanan dari old('items') jika validasi server sebelumnya gagal
    const oldItemsData = @json($oldItems);
    if (Array.isArray(oldItemsData) && oldItemsData.length > 0) {
        oldItemsData.forEach(function (row) {
            if (row && row.menu_id && row.jumlah) {
                const id = parseInt(row.menu_id, 10);
                const qty = parseInt(row.jumlah, 10);
                if (menusMap[id] && qty > 0) {
                    const prevQty = cart[id] ? cart[id].qty : 0;
                    cart[id] = {
                        qty: Math.min(prevQty + qty, 99),
                        catatan: (row.catatan_item || (cart[id] ? cart[id].catatan : ''))
                    };
                }
            }
        });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function pilihKategoriFilter(kategori) {
        activeCategory = kategori;
        document.querySelectorAll('.kategori-pill').forEach(function (btn) {
            const isMatch = btn.getAttribute('data-kategori') === kategori;
            btn.className = isMatch
                ? 'kategori-pill px-3 py-1 rounded-full text-xs font-bold border transition bg-amber-900 text-white border-amber-900'
                : 'kategori-pill px-3 py-1 rounded-full text-xs font-bold border transition bg-stone-100 text-stone-700 border-stone-200 hover:bg-stone-200';
        });
        filterKatalogMenu();
    }

    function filterKatalogMenu() {
        const keyword = (document.getElementById('pos-search-input').value || '').trim().toLowerCase();
        const cards = document.querySelectorAll('[data-menu-card="1"]');
        let visibleCount = 0;

        cards.forEach(function (card) {
            const nama = card.getAttribute('data-nama') || '';
            const kat = card.getAttribute('data-kategori') || '';
            const matchText = keyword === '' || nama.includes(keyword);
            const matchKat = activeCategory === 'ALL' || kat === activeCategory;

            if (matchText && matchKat) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        document.getElementById('label-jumlah-menu').textContent = 'Menampilkan ' + visibleCount + ' menu';
        const emptyEl = document.getElementById('catalog-empty-filter');
        if (visibleCount === 0) {
            emptyEl.classList.remove('hidden');
        } else {
            emptyEl.classList.add('hidden');
        }
    }

    function tambahItem(menuId) {
        const menu = menusMap[menuId];
        if (!menu) return;

        if (!menu.is_tersedia) {
            alert('Maaf, menu "' + menu.nama + '" saat ini tidak dapat dipesan karena bahan baku habis (' + (menu.bahan_habis || []).join(', ') + ').');
            return;
        }

        const currentQty = cart[menuId] ? cart[menuId].qty : 0;
        const maxPorsi = menu.stok_porsi !== null ? menu.stok_porsi : 99;

        if (currentQty >= maxPorsi) {
            alert('Stok bahan baku saat ini hanya mencukupi untuk ' + maxPorsi + ' porsi ' + menu.nama + '.');
            return;
        }

        if (currentQty < 99) {
            cart[menuId] = {
                qty: currentQty + 1,
                catatan: cart[menuId] ? cart[menuId].catatan : ''
            };
        }
        renderCart();
    }

    function kurangiItem(menuId) {
        if (!cart[menuId]) return;
        if (cart[menuId].qty > 1) {
            cart[menuId].qty -= 1;
        } else {
            delete cart[menuId];
        }
        renderCart();
    }

    function hapusItem(menuId) {
        delete cart[menuId];
        renderCart();
    }

    function updateCatatanItem(menuId, value) {
        if (!cart[menuId]) return;
        cart[menuId].catatan = value;
        syncHiddenInputs();
    }

    function tambahPresetCatatan(menuId, preset) {
        if (!cart[menuId]) return;
        const current = (cart[menuId].catatan || '').trim();
        if (current.toLowerCase().includes(preset.toLowerCase())) {
            return;
        }
        cart[menuId].catatan = current ? (current + ', ' + preset) : preset;
        renderCart();
    }

    function kosongkanPesanan() {
        cart = {};
        hapusPromo();
        renderCart();
    }

    function syncHiddenInputs() {
        const hiddenInputsEl = document.getElementById('hidden-inputs-container');
        hiddenInputsEl.innerHTML = '';
        let inputIndex = 0;

        Object.keys(cart).forEach(function (idStr) {
            const id = parseInt(idStr, 10);
            const item = cart[id];
            if (!item || !menusMap[id]) return;

            const menuInput = document.createElement('input');
            menuInput.type = 'hidden';
            menuInput.name = `items[${inputIndex}][menu_id]`;
            menuInput.value = id;

            const jumlahInput = document.createElement('input');
            jumlahInput.type = 'hidden';
            jumlahInput.name = `items[${inputIndex}][jumlah]`;
            jumlahInput.value = item.qty;

            const catatanInput = document.createElement('input');
            catatanInput.type = 'hidden';
            catatanInput.name = `items[${inputIndex}][catatan_item]`;
            catatanInput.value = item.catatan || '';

            hiddenInputsEl.appendChild(menuInput);
            hiddenInputsEl.appendChild(jumlahInput);
            hiddenInputsEl.appendChild(catatanInput);
            inputIndex++;
        });
    }

    function renderCart() {
        const itemsListEl = document.getElementById('items-list');
        const emptyStateEl = document.getElementById('empty-state');
        const badgeTotalItemEl = document.getElementById('badge-total-item');
        const displaySubtotalEl = document.getElementById('display-subtotal');
        const displayDiskonEl = document.getElementById('display-diskon');
        const rowDiskonEl = document.getElementById('row-diskon');
        const labelPromoAktifEl = document.getElementById('label-promo-aktif');
        const displayTotalEl = document.getElementById('display-total');
        const labelSubtotalInfoEl = document.getElementById('label-subtotal-info');
        const btnSubmitEl = document.getElementById('btn-submit');
        const btnResetCartEl = document.getElementById('btn-reset-cart');

        const menuIds = Object.keys(cart);
        let subtotalKotor = 0;
        let totalPorsi = 0;

        itemsListEl.innerHTML = '';

        if (menuIds.length === 0) {
            currentSubtotal = 0;
            currentDiscount = 0;
            currentTotalBayar = 0;
            emptyStateEl.classList.remove('hidden');
            itemsListEl.classList.add('hidden');
            btnResetCartEl.classList.add('hidden');
            badgeTotalItemEl.textContent = '0 Item';
            displaySubtotalEl.textContent = 'Rp 0';
            rowDiskonEl.classList.add('hidden');
            displayTotalEl.textContent = 'Rp 0';
            labelSubtotalInfoEl.textContent = '0 porsi';
            btnSubmitEl.disabled = false;
            btnSubmitEl.className = 'w-full py-3 px-4 rounded-xl bg-stone-200 hover:bg-stone-300 text-stone-600 text-xs sm:text-sm font-bold shadow-sm transition flex items-center justify-center gap-2 cursor-pointer';
            syncHiddenInputs();
            hitungKembalian();
            return;
        }

        emptyStateEl.classList.add('hidden');
        itemsListEl.classList.remove('hidden');
        btnResetCartEl.classList.remove('hidden');
        btnSubmitEl.disabled = false;
        btnSubmitEl.className = 'w-full py-3 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs sm:text-sm font-bold shadow-md transition flex items-center justify-center gap-2 cursor-pointer';

        menuIds.forEach(function (idStr) {
            const id = parseInt(idStr, 10);
            const item = cart[id];
            const menu = menusMap[id];
            if (!menu || !item) return;

            const qty = item.qty;
            const subtotal = menu.harga * qty;
            subtotalKotor += subtotal;
            totalPorsi += qty;

            const row = document.createElement('div');
            row.className = 'p-2.5 rounded-xl bg-stone-50 border border-stone-200 space-y-2';

            row.innerHTML = `
                <div class="flex items-center gap-2.5">
                    <img src="${menu.gambar_url}" alt="${escapeHtml(menu.nama)}" class="w-11 h-11 rounded-lg object-cover flex-shrink-0 border border-stone-200">
                    <div class="flex-1 min-w-0">
                        <h4 class="text-xs font-bold text-stone-800 truncate">${escapeHtml(menu.nama)}</h4>
                        <p class="text-[11px] text-stone-500">Rp ${menu.harga.toLocaleString('id-ID')} &times; ${qty}</p>
                        <p class="text-xs font-extrabold text-emerald-700">Rp ${subtotal.toLocaleString('id-ID')}</p>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <button type="button" onclick="kurangiItem(${id})" aria-label="Kurangi ${escapeHtml(menu.nama)}" class="w-6 h-6 rounded-md bg-white hover:bg-stone-200 text-stone-700 border border-stone-300 flex items-center justify-center font-bold text-xs transition">&minus;</button>
                        <span class="w-6 text-center text-xs font-extrabold text-stone-800">${qty}</span>
                        <button type="button" onclick="tambahItem(${id})" aria-label="Tambah ${escapeHtml(menu.nama)}" class="w-6 h-6 rounded-md bg-white hover:bg-stone-200 text-stone-700 border border-stone-300 flex items-center justify-center font-bold text-xs transition">&#43;</button>
                        <button type="button" onclick="hapusItem(${id})" aria-label="Hapus ${escapeHtml(menu.nama)}" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xs ml-1 transition">&times;</button>
                    </div>
                </div>
                <div class="space-y-1">
                    <input
                        type="text"
                        maxlength="120"
                        value="${escapeHtml(item.catatan)}"
                        oninput="updateCatatanItem(${id}, this.value)"
                        placeholder="Catatan barista (misal: Less Sugar, Hot)..."
                        class="w-full px-2.5 py-1 rounded-lg border border-stone-200 bg-white text-[11px] text-stone-700 focus:outline-none focus:ring-1 focus:ring-amber-500"
                    >
                    <div class="flex flex-wrap gap-1">
                        <button type="button" onclick="tambahPresetCatatan(${id}, 'Less Sugar')" class="px-1.5 py-0.5 rounded bg-white hover:bg-amber-50 text-[10px] text-stone-500 border border-stone-200">Less Sugar</button>
                        <button type="button" onclick="tambahPresetCatatan(${id}, 'No Sugar')" class="px-1.5 py-0.5 rounded bg-white hover:bg-amber-50 text-[10px] text-stone-500 border border-stone-200">No Sugar</button>
                        <button type="button" onclick="tambahPresetCatatan(${id}, 'Less Ice')" class="px-1.5 py-0.5 rounded bg-white hover:bg-amber-50 text-[10px] text-stone-500 border border-stone-200">Less Ice</button>
                        <button type="button" onclick="tambahPresetCatatan(${id}, 'Hot')" class="px-1.5 py-0.5 rounded bg-white hover:bg-amber-50 text-[10px] text-stone-500 border border-stone-200">Hot</button>
                    </div>
                </div>
            `;
            itemsListEl.appendChild(row);
        });

        currentSubtotal = subtotalKotor;
        if (currentDiscount > currentSubtotal) {
            currentDiscount = currentSubtotal;
        }
        currentTotalBayar = Math.max(0, currentSubtotal - currentDiscount);

        badgeTotalItemEl.textContent = `${menuIds.length} Menu (${totalPorsi} Porsi)`;
        labelSubtotalInfoEl.textContent = `${totalPorsi} porsi`;
        displaySubtotalEl.textContent = 'Rp ' + currentSubtotal.toLocaleString('id-ID');

        if (currentDiscount > 0) {
            rowDiskonEl.classList.remove('hidden');
            labelPromoAktifEl.textContent = activePromoCode ? '(' + activePromoCode + ')' : '';
            displayDiskonEl.textContent = '- Rp ' + currentDiscount.toLocaleString('id-ID');
        } else {
            rowDiskonEl.classList.add('hidden');
        }

        displayTotalEl.textContent = 'Rp ' + currentTotalBayar.toLocaleString('id-ID');
        syncHiddenInputs();
        hitungKembalian();
    }

    function isiDanTerapkanPromo(kode) {
        document.getElementById('promo-code-input').value = kode;
        terapkanPromo();
    }

    function terapkanPromo() {
        const kode = (document.getElementById('promo-code-input').value || '').trim().toUpperCase();
        const feedbackEl = document.getElementById('promo-feedback');
        const hiddenPromoEl = document.getElementById('input-kode-promo-hidden');
        const btnHapusEl = document.getElementById('btn-hapus-promo');

        if (!kode) {
            hapusPromo();
            return;
        }

        if (currentSubtotal <= 0) {
            feedbackEl.className = 'text-[11px] font-semibold text-rose-600';
            feedbackEl.textContent = 'Pilih minimal 1 menu terlebih dahulu sebelum memakai promo.';
            feedbackEl.classList.remove('hidden');
            return;
        }

        fetch(promoCheckUrl + '?kode=' + encodeURIComponent(kode) + '&subtotal=' + encodeURIComponent(currentSubtotal), {
            headers: { 'Accept': 'application/json' }
        })
            .then(res => res.json())
            .then(data => {
                if (data.valid) {
                    activePromoCode = data.kode_promo;
                    currentDiscount = Math.round(Number(data.diskon) || 0);
                    hiddenPromoEl.value = activePromoCode;
                    btnHapusEl.classList.remove('hidden');
                    feedbackEl.className = 'text-[11px] font-semibold text-emerald-700';
                    feedbackEl.textContent = '✅ ' + data.message;
                    feedbackEl.classList.remove('hidden');
                } else {
                    activePromoCode = '';
                    currentDiscount = 0;
                    hiddenPromoEl.value = '';
                    btnHapusEl.classList.add('hidden');
                    feedbackEl.className = 'text-[11px] font-semibold text-rose-600';
                    feedbackEl.textContent = '⚠️ ' + (data.message || 'Kode promo tidak valid.');
                    feedbackEl.classList.remove('hidden');
                }
                renderCart();
            })
            .catch(() => {
                feedbackEl.className = 'text-[11px] font-semibold text-rose-600';
                feedbackEl.textContent = '⚠️ Gagal memeriksa kode promo.';
                feedbackEl.classList.remove('hidden');
            });
    }

    function hapusPromo() {
        activePromoCode = '';
        currentDiscount = 0;
        document.getElementById('promo-code-input').value = '';
        document.getElementById('input-kode-promo-hidden').value = '';
        document.getElementById('btn-hapus-promo').classList.add('hidden');
        document.getElementById('promo-feedback').classList.add('hidden');
        renderCart();
    }

    function pilihMetodePembayaran(metode) {
        const btnTunai = document.getElementById('btn-metode-tunai');
        const btnQris = document.getElementById('btn-metode-qris');
        const hiddenMetode = document.getElementById('input-metode-pembayaran');
        const sectionTunai = document.getElementById('section-uang-tunai');

        hiddenMetode.value = metode;

        if (metode === 'tunai') {
            btnTunai.className = 'py-2 px-3 rounded-xl border-2 text-xs font-bold transition flex items-center justify-center gap-1.5 border-emerald-600 bg-emerald-50 text-emerald-800';
            btnQris.className = 'py-2 px-3 rounded-xl border-2 text-xs font-bold transition flex items-center justify-center gap-1.5 border-stone-200 bg-white text-stone-600 hover:bg-stone-50';
            sectionTunai.classList.remove('hidden');
        } else {
            btnQris.className = 'py-2 px-3 rounded-xl border-2 text-xs font-bold transition flex items-center justify-center gap-1.5 border-emerald-600 bg-emerald-50 text-emerald-800';
            btnTunai.className = 'py-2 px-3 rounded-xl border-2 text-xs font-bold transition flex items-center justify-center gap-1.5 border-stone-200 bg-white text-stone-600 hover:bg-stone-50';
            sectionTunai.classList.add('hidden');
            document.getElementById('uang_diterima').value = '';
        }

        hitungKembalian();
    }

    function setUangPas() {
        document.getElementById('uang_diterima').value = currentTotalBayar > 0 ? currentTotalBayar : '';
        hitungKembalian();
    }

    function setNominalTunai(nominal) {
        document.getElementById('uang_diterima').value = nominal;
        hitungKembalian();
    }

    function hitungKembalian() {
        const inputEl = document.getElementById('uang_diterima');
        const displayEl = document.getElementById('display-kembalian');
        const raw = (inputEl.value || '').trim();

        if (raw === '' || currentTotalBayar <= 0) {
            displayEl.className = 'font-extrabold text-emerald-700';
            displayEl.textContent = 'Rp 0';
            return;
        }

        const bayar = parseFloat(raw) || 0;
        const selisih = bayar - currentTotalBayar;

        if (selisih < 0) {
            displayEl.className = 'font-extrabold text-rose-600';
            displayEl.textContent = 'Kurang Rp ' + Math.abs(selisih).toLocaleString('id-ID');
        } else {
            displayEl.className = 'font-extrabold text-emerald-700';
            displayEl.textContent = 'Rp ' + selisih.toLocaleString('id-ID');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        pilihMetodePembayaran(document.getElementById('input-metode-pembayaran').value || 'tunai');
        renderCart();
        if (activePromoCode && currentSubtotal > 0) {
            terapkanPromo();
        }
    });
</script>
@endsection
