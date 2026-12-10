<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\MutasiBahanBaku;
use App\Models\Promo;
use App\Models\ShiftKasir;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Services\LaporanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    /**
     * Menampilkan riwayat transaksi (Admin dan Kasir) dengan filter pencarian, tanggal, metode, dan kasir.
     */
    public function index(Request $request): View
    {
        $query = TransaksiPenjualan::with(['user', 'detailTransaksis.menu'])
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nomor_transaksi', 'like', '%'.$search.'%')
                    ->orWhere('nama_pelanggan', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('metode') && in_array($request->input('metode'), ['tunai', 'qris'], true)) {
            $query->where('metode_pembayaran', $request->input('metode'));
        }

        if ($request->filled('kasir_id')) {
            $query->where('user_id', (int) $request->input('kasir_id'));
        }

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_transaksi', '>=', $request->input('tanggal_mulai'));
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('tanggal_transaksi', '<=', $request->input('tanggal_akhir'));
        }

        $transaksis = $query->paginate(10)->withQueryString();
        $kasirs = User::whereIn('peran', ['admin', 'kasir'])->orderBy('nama_pengguna')->get();

        return view('transaksis.index', compact('transaksis', 'kasirs'));
    }

    /**
     * Form pencatatan transaksi baru (Kasir dan Admin).
     */
    public function create(): View
    {
        $menus = Menu::with('komposisiMenus.bahanBaku')
            ->where('is_aktif', true)
            ->orderBy('kategori')
            ->orderBy('id')
            ->get();

        $kategoris = $menus->pluck('kategori')->filter()->unique()->values();

        $promos = Promo::where('is_aktif', true)
            ->where(function ($q) {
                $q->whereNull('berlaku_sampai')
                    ->orWhereDate('berlaku_sampai', '>=', today());
            })
            ->orderBy('kode_promo')
            ->get();

        $shiftAktif = ShiftKasir::aktifUntukUser(auth()->id());

        return view('transaksis.create', compact('menus', 'kategoris', 'promos', 'shiftAktif'));
    }

    /**
     * Simpan transaksi baru, potong stok + catat mutasi bahan baku, hitung promo/kembalian, & sinkronkan laporan.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['nullable', 'string', 'max:100'],
            'metode_pembayaran' => ['nullable', 'in:tunai,qris'],
            'uang_diterima' => ['nullable', 'numeric', 'min:0'],
            'kode_promo' => ['nullable', 'string', 'max:50'],
            'diskon_nominal' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menus,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.catatan_item' => ['nullable', 'string', 'max:120'],
        ], [
            'nama_pelanggan.max' => 'Nama pelanggan tidak boleh lebih dari 100 karakter.',
            'metode_pembayaran.in' => 'Metode pembayaran hanya mendukung Tunai atau QRIS.',
            'uang_diterima.numeric' => 'Nominal uang diterima harus berupa angka.',
            'uang_diterima.min' => 'Nominal uang diterima tidak boleh negatif.',
            'diskon_nominal.numeric' => 'Nominal diskon harus berupa angka.',
            'diskon_nominal.min' => 'Nominal diskon tidak boleh negatif.',
            'items.required' => 'Pesanan masih kosong. Pilih minimal satu menu.',
            'items.array' => 'Format daftar pesanan tidak valid.',
            'items.min' => 'Pesanan masih kosong. Pilih minimal satu menu.',
            'items.*.menu_id.required' => 'Menu pesanan wajib dipilih.',
            'items.*.menu_id.integer' => 'ID menu harus berupa angka integer.',
            'items.*.menu_id.exists' => 'Menu yang dipilih tidak ditemukan dalam daftar menu.',
            'items.*.jumlah.required' => 'Jumlah pesanan wajib diisi.',
            'items.*.jumlah.integer' => 'Jumlah pesanan harus berupa angka integer.',
            'items.*.jumlah.min' => 'Jumlah pesanan minimal 1 porsi.',
            'items.*.jumlah.max' => 'Jumlah pesanan maksimal 99 porsi per item.',
            'items.*.catatan_item.max' => 'Catatan item maksimal 120 karakter.',
        ]);

        // Gabungkan item yang memiliki menu_id dan catatan_item yang identik
        $mergedRows = [];
        $totalPerMenu = [];
        foreach ($validated['items'] as $item) {
            $menuId = (int) $item['menu_id'];
            $jumlah = (int) $item['jumlah'];
            $catatan = trim((string) ($item['catatan_item'] ?? ''));
            $key = $menuId.'::'.strtolower($catatan);

            if (isset($mergedRows[$key])) {
                $mergedRows[$key]['jumlah'] += $jumlah;
            } else {
                $mergedRows[$key] = [
                    'menu_id' => $menuId,
                    'jumlah' => $jumlah,
                    'catatan_item' => $catatan !== '' ? $catatan : null,
                ];
            }

            $totalPerMenu[$menuId] = ($totalPerMenu[$menuId] ?? 0) + $jumlah;
        }

        // Ambil data menu beserta komposisi resep bahan baku
        $menus = Menu::with('komposisiMenus.bahanBaku')->whereIn('id', array_keys($totalPerMenu))->get()->keyBy('id');

        // Validasi status aktif menu & hitung subtotal kotor serta kebutuhan bahan baku
        $subtotalKotor = 0.0;
        $kebutuhanBahan = [];
        foreach ($totalPerMenu as $menuId => $jumlah) {
            $menu = $menus->get($menuId);
            if (! $menu) {
                continue;
            }
            if ($menu->is_aktif === false) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Menu "'.$menu->nama_menu.'" sedang tidak aktif dan tidak dapat dipesan.');
            }

            $subtotalKotor += ((float) $menu->harga_jual * $jumlah);

            foreach ($menu->komposisiMenus as $komposisi) {
                $bahanId = $komposisi->bahan_baku_id;
                $takaran = (float) $komposisi->jumlah_penggunaan * $jumlah;
                $kebutuhanBahan[$bahanId] = ($kebutuhanBahan[$bahanId] ?? 0) + $takaran;
            }
        }
        $subtotalKotor = round($subtotalKotor, 2);

        // Hitung diskon dari kode promo (jika dimasukkan) atau diskon nominal manual
        $kodePromoDigunakan = null;
        $diskonNominal = 0.0;
        $kodeInput = strtoupper(trim((string) ($validated['kode_promo'] ?? '')));

        if ($kodeInput !== '') {
            $promo = Promo::whereRaw('UPPER(kode_promo) = ?', [$kodeInput])->first();
            if (! $promo) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Kode promo "'.$kodeInput.'" tidak ditemukan.');
            }
            if (! $promo->is_aktif) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Kode promo "'.$promo->kode_promo.'" sedang nonaktif.');
            }
            if ($promo->berlaku_sampai !== null && $promo->berlaku_sampai->isBefore(today())) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Kode promo "'.$promo->kode_promo.'" sudah kedaluwarsa.');
            }
            if ($subtotalKotor < (float) $promo->minimal_belanja) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Minimal belanja untuk promo "'.$promo->kode_promo.'" adalah Rp '.number_format((float) $promo->minimal_belanja, 0, ',', '.').'.');
            }

            $kodePromoDigunakan = $promo->kode_promo;
            $diskonNominal = $promo->hitungDiskon($subtotalKotor);
        } elseif (! empty($validated['diskon_nominal'])) {
            $diskonNominal = round(min((float) $validated['diskon_nominal'], $subtotalKotor), 2);
        }

        $totalBayar = round(max(0, $subtotalKotor - $diskonNominal), 2);

        // Metode pembayaran & kalkulasi uang diterima / kembalian
        $metodePembayaran = $validated['metode_pembayaran'] ?? 'tunai';
        if ($metodePembayaran === 'qris') {
            $uangDiterima = $totalBayar;
            $uangKembalian = 0.0;
        } else {
            if ($request->filled('uang_diterima')) {
                $uangDiterima = round((float) $validated['uang_diterima'], 2);
                if ($uangDiterima < $totalBayar) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Uang diterima (Rp '.number_format($uangDiterima, 0, ',', '.').') kurang dari total pembayaran (Rp '.number_format($totalBayar, 0, ',', '.').').');
                }
                $uangKembalian = round($uangDiterima - $totalBayar, 2);
            } else {
                // Default uang pas agar tetap kompatibel dengan input cepat / pengujian otomatis
                $uangDiterima = $totalBayar;
                $uangKembalian = 0.0;
            }
        }

        // Normalisasi nama pelanggan
        $namaPelanggan = trim((string) $request->input('nama_pelanggan'));
        if ($namaPelanggan === '') {
            $namaPelanggan = 'Pelanggan Umum';
        }

        try {
            $trx = DB::transaction(function () use (
                $mergedRows,
                $menus,
                $namaPelanggan,
                $kebutuhanBahan,
                $metodePembayaran,
                $subtotalKotor,
                $diskonNominal,
                $kodePromoDigunakan,
                $totalBayar,
                $uangDiterima,
                $uangKembalian
            ) {
                // Periksa dan kunci baris stok bahan baku untuk mencegah race condition
                $mutasiPayloads = [];
                if (! empty($kebutuhanBahan)) {
                    $bahanBakus = BahanBaku::whereIn('id', array_keys($kebutuhanBahan))
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    foreach ($kebutuhanBahan as $bahanId => $totalDibutuhkan) {
                        $bahan = $bahanBakus->get($bahanId);
                        $stokTersedia = $bahan ? (float) $bahan->stok : 0;

                        if (! $bahan || $stokTersedia < $totalDibutuhkan) {
                            $namaBahan = $bahan ? $bahan->nama_bahan_baku : 'Bahan Baku';
                            $satuan = $bahan ? $bahan->satuan : '';

                            throw new \RuntimeException(
                                "Stok bahan baku '{$namaBahan}' tidak mencukupi untuk memproses pesanan ini. (Tersedia: {$stokTersedia} {$satuan}, Dibutuhkan: {$totalDibutuhkan} {$satuan})"
                            );
                        }

                        $stokSebelum = $stokTersedia;
                        $stokSesudah = round($stokSebelum - $totalDibutuhkan, 2);

                        // Kurangi stok bahan baku secara otomatis
                        $bahan->decrement('stok', $totalDibutuhkan);

                        $mutasiPayloads[] = [
                            'bahan_baku_id' => $bahan->id,
                            'user_id' => auth()->id(),
                            'jenis_mutasi' => 'penjualan_pos',
                            'jumlah_mutasi' => -$totalDibutuhkan,
                            'stok_sebelum' => $stokSebelum,
                            'stok_sesudah' => $stokSesudah,
                            'harga_satuan_beli' => (float) $bahan->harga_satuan,
                            'biaya_total' => round($totalDibutuhkan * (float) $bahan->harga_satuan, 2),
                        ];
                    }
                }

                // Generator nomor transaksi harian aman dari duplikasi saat ada transaksi yang dihapus
                $prefix = 'TRX-'.date('Ymd').'-';
                $lastTrx = TransaksiPenjualan::where('nomor_transaksi', 'like', $prefix.'%')
                    ->orderBy('nomor_transaksi', 'desc')
                    ->lockForUpdate()
                    ->first();

                $nextSeq = 1;
                if ($lastTrx) {
                    $lastSuffix = substr($lastTrx->nomor_transaksi, strlen($prefix));
                    $nextSeq = ((int) $lastSuffix) + 1;
                }
                $nomorTransaksi = $prefix.sprintf('%03d', $nextSeq);

                // Tautkan ke shift kasir yang sedang aktif (jika kasir membuka shift)
                $shiftAktif = ShiftKasir::aktifUntukUser(auth()->id());

                $trx = TransaksiPenjualan::create([
                    'user_id' => auth()->id(),
                    'laporan_penjualan_id' => null,
                    'shift_kasir_id' => $shiftAktif?->id,
                    'nomor_transaksi' => $nomorTransaksi,
                    'nama_pelanggan' => $namaPelanggan,
                    'tanggal_transaksi' => now(),
                    'metode_pembayaran' => $metodePembayaran,
                    'subtotal_kotor' => $subtotalKotor,
                    'diskon_nominal' => $diskonNominal,
                    'kode_promo' => $kodePromoDigunakan,
                    'total_bayar' => $totalBayar,
                    'uang_diterima' => $uangDiterima,
                    'uang_kembalian' => $uangKembalian,
                ]);

                // Simpan detail pesanan dengan snapshot harga jual & HPP saat transaksi terjadi
                foreach ($mergedRows as $row) {
                    $menu = $menus->get($row['menu_id']);
                    $hargaSatuan = (float) $menu->harga_jual;
                    $hppSatuan = (float) $menu->biaya_hpp;
                    $subtotal = round($hargaSatuan * $row['jumlah'], 2);

                    $trx->detailTransaksis()->create([
                        'menu_id' => $row['menu_id'],
                        'jumlah' => $row['jumlah'],
                        'harga_satuan' => $hargaSatuan,
                        'hpp_satuan' => $hppSatuan,
                        'subtotal' => $subtotal,
                        'catatan_item' => $row['catatan_item'],
                    ]);
                }

                // Catat kartu mutasi keluar bahan baku
                foreach ($mutasiPayloads as $mutasi) {
                    $mutasi['keterangan'] = 'Pemotongan otomatis transaksi '.$nomorTransaksi;
                    MutasiBahanBaku::create($mutasi);
                }

                // Perbarui akumulasi penjualan shift kasir aktif (jika ada)
                if ($shiftAktif) {
                    if ($metodePembayaran === 'qris') {
                        $shiftAktif->increment('total_qris_sistem', $totalBayar);
                    } else {
                        $shiftAktif->increment('total_tunai_sistem', $totalBayar);
                    }
                }

                return $trx;
            });
        } catch (\RuntimeException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        // Sinkronkan draf laporan bulanan secara otomatis untuk periode bulan berjalan
        $tanggalTrx = $trx->tanggal_transaksi ?? now();
        LaporanService::sinkronkanPeriode((int) $tanggalTrx->year, (int) $tanggalTrx->month, false, false);

        return redirect()->route('transaksi.index')
            ->with('success', 'Transaksi '.$trx->nomor_transaksi.' berhasil dicatat.')
            ->with('last_transaksi_id', $trx->id);
    }

    /**
     * Menampilkan halaman preview & cetak struk thermal transaksi (Admin dan Kasir).
     */
    public function struk(TransaksiPenjualan $transaksi): View
    {
        $transaksi->load(['user', 'detailTransaksis.menu']);

        return view('transaksis.struk', compact('transaksi'));
    }

    /**
     * Hapus data transaksi penjualan (Kasir dan Admin), kembalikan stok, catat mutasi void, & sinkronkan laporan.
     */
    public function destroy(TransaksiPenjualan $transaksi): RedirectResponse
    {
        // Cegah penghapusan jika transaksi sudah masuk rekap laporan bulanan yang terkunci
        if ($transaksi->laporan_penjualan_id !== null) {
            return redirect()->route('transaksi.index')
                ->with('error', 'Transaksi '.$transaksi->nomor_transaksi.' tidak dapat dihapus karena sudah masuk dalam rekap laporan bulanan.');
        }

        $nomor = $transaksi->nomor_transaksi;
        $tanggalTrx = $transaksi->tanggal_transaksi ?? now();
        $tahun = (int) $tanggalTrx->year;
        $bulan = (int) $tanggalTrx->month;

        DB::transaction(function () use ($transaksi, $nomor) {
            // Muat rincian pesanan beserta komposisi resep bahan baku
            $transaksi->load('detailTransaksis.menu.komposisiMenus');

            // Hitung total bahan baku yang dikembalikan (restock void)
            $pengembalianBahan = [];
            foreach ($transaksi->detailTransaksis as $detail) {
                if ($detail->menu) {
                    foreach ($detail->menu->komposisiMenus as $komposisi) {
                        $bahanId = $komposisi->bahan_baku_id;
                        $jumlahDikembalikan = (float) $komposisi->jumlah_penggunaan * (int) $detail->jumlah;
                        $pengembalianBahan[$bahanId] = ($pengembalianBahan[$bahanId] ?? 0) + $jumlahDikembalikan;
                    }
                }
            }

            if (! empty($pengembalianBahan)) {
                $bahanBakus = BahanBaku::whereIn('id', array_keys($pengembalianBahan))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($pengembalianBahan as $bahanId => $jumlahDikembalikan) {
                    $bahan = $bahanBakus->get($bahanId);
                    if (! $bahan) {
                        continue;
                    }

                    $stokSebelum = (float) $bahan->stok;
                    $stokSesudah = round($stokSebelum + $jumlahDikembalikan, 2);

                    $bahan->increment('stok', $jumlahDikembalikan);

                    MutasiBahanBaku::create([
                        'bahan_baku_id' => $bahan->id,
                        'user_id' => auth()->id(),
                        'jenis_mutasi' => 'void_transaksi',
                        'jumlah_mutasi' => $jumlahDikembalikan,
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSesudah,
                        'harga_satuan_beli' => (float) $bahan->harga_satuan,
                        'biaya_total' => 0,
                        'keterangan' => 'Pengembalian stok dari pembatalan transaksi '.$nomor,
                    ]);
                }
            }

            // Kurangi akumulasi pada shift kasir aktif apabila transaksi tertaut pada shift yang masih terbuka
            if ($transaksi->shift_kasir_id) {
                $shift = ShiftKasir::lockForUpdate()->find($transaksi->shift_kasir_id);
                if ($shift && $shift->status === 'aktif') {
                    if ($transaksi->metode_pembayaran === 'qris') {
                        $shift->total_qris_sistem = max(0, round((float) $shift->total_qris_sistem - (float) $transaksi->total_bayar, 2));
                    } else {
                        $shift->total_tunai_sistem = max(0, round((float) $shift->total_tunai_sistem - (float) $transaksi->total_bayar, 2));
                    }
                    $shift->save();
                }
            }

            $transaksi->detailTransaksis()->delete();
            $transaksi->delete();
        });

        // Perbarui draf laporan bulanan setelah penghapusan transaksi
        LaporanService::sinkronkanPeriode($tahun, $bulan, false, false);

        return redirect()->route('transaksi.index')
            ->with('success', 'Transaksi '.$nomor.' berhasil dihapus dan stok bahan baku telah dikembalikan.');
    }
}
