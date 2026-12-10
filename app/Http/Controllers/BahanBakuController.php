<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\MutasiBahanBaku;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BahanBakuController extends Controller
{
    /**
     * Menampilkan daftar bahan baku (Admin penuh, Pemilik read-only sesuai F-07).
     */
    public function index(Request $request): View
    {
        $query = BahanBaku::withCount(['komposisiMenus', 'mutasiBahanBakus'])
            ->orderBy('id', 'asc');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where('nama_bahan_baku', 'like', '%'.$search.'%');
        }

        $semuaBahan = BahanBaku::all();
        $jumlahHabis = $semuaBahan->filter(fn (BahanBaku $b): bool => $b->status_kondisi_stok === 'Habis')->count();
        $jumlahMenipis = $semuaBahan->filter(fn (BahanBaku $b): bool => $b->status_kondisi_stok === 'Perlu Ditambah')->count();
        $jumlahAman = $semuaBahan->filter(fn (BahanBaku $b): bool => $b->status_kondisi_stok === 'Aman')->count();

        $kondisiFilter = $request->input('kondisi');
        if (in_array($kondisiFilter, ['Habis', 'Perlu Ditambah', 'Aman'], true)) {
            $matchingIds = $semuaBahan
                ->filter(fn (BahanBaku $b): bool => $b->status_kondisi_stok === $kondisiFilter)
                ->pluck('id');
            $query->whereIn('id', $matchingIds);
        }

        $bahanBakus = $query->paginate(10)->withQueryString();

        return view('bahan_bakus.index', compact(
            'bahanBakus',
            'jumlahHabis',
            'jumlahMenipis',
            'jumlahAman'
        ));
    }

    /**
     * Form tambah bahan baku (Khusus Admin).
     */
    public function create(): View
    {
        return view('bahan_bakus.create');
    }

    /**
     * Simpan bahan baku baru & catat mutasi stok awal (Khusus Admin).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_bahan_baku' => ['required', 'string', 'max:100'],
            'stok' => ['required', 'numeric', 'min:0'],
            'satuan' => ['required', 'string', 'max:20'],
            'harga_satuan' => ['nullable', 'numeric', 'min:0'],
            'stok_minimum' => ['nullable', 'numeric', 'min:0'],
        ], [
            'nama_bahan_baku.required' => 'Nama bahan baku wajib diisi.',
            'nama_bahan_baku.max' => 'Nama bahan baku maksimal 100 karakter.',
            'stok.required' => 'Jumlah stok awal wajib diisi.',
            'stok.numeric' => 'Stok harus berupa angka.',
            'stok.min' => 'Stok tidak boleh bernilai negatif.',
            'satuan.required' => 'Satuan ukuran wajib diisi.',
            'satuan.max' => 'Satuan maksimal 20 karakter.',
            'harga_satuan.numeric' => 'Harga beli satuan harus berupa angka.',
            'harga_satuan.min' => 'Harga beli satuan tidak boleh bernilai negatif.',
            'stok_minimum.numeric' => 'Stok minimum harus berupa angka.',
            'stok_minimum.min' => 'Stok minimum tidak boleh bernilai negatif.',
        ]);

        $validated['harga_satuan'] = $validated['harga_satuan'] ?? 0;
        $validated['stok_minimum'] = $request->filled('stok_minimum') ? (float) $validated['stok_minimum'] : null;

        DB::transaction(function () use ($validated) {
            $bahan = BahanBaku::create($validated);

            if ((float) $bahan->stok > 0) {
                MutasiBahanBaku::create([
                    'bahan_baku_id' => $bahan->id,
                    'user_id' => auth()->id(),
                    'jenis_mutasi' => 'restock_masuk',
                    'jumlah_mutasi' => (float) $bahan->stok,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => (float) $bahan->stok,
                    'harga_satuan_beli' => (float) $bahan->harga_satuan,
                    'biaya_total' => round((float) $bahan->stok * (float) $bahan->harga_satuan, 2),
                    'keterangan' => 'Stok awal pendaftaran master bahan baku',
                ]);
            }
        });

        return redirect()->route('bahan-baku.index')->with('success', 'Bahan baku "'.$validated['nama_bahan_baku'].'" berhasil ditambahkan.');
    }

    /**
     * Form edit sisa stok dan data bahan baku (Khusus Admin).
     */
    public function edit(BahanBaku $bahanBaku): View
    {
        return view('bahan_bakus.edit', compact('bahanBaku'));
    }

    /**
     * Perbarui data bahan baku, harga modal, stok minimum, dan catat mutasi opname jika stok berubah (Khusus Admin).
     */
    public function update(Request $request, BahanBaku $bahanBaku): RedirectResponse
    {
        $validated = $request->validate([
            'nama_bahan_baku' => ['required', 'string', 'max:100'],
            'stok' => ['required', 'numeric', 'min:0'],
            'satuan' => ['required', 'string', 'max:20'],
            'harga_satuan' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['nullable', 'numeric', 'min:0'],
        ], [
            'nama_bahan_baku.required' => 'Nama bahan baku wajib diisi.',
            'nama_bahan_baku.max' => 'Nama bahan baku maksimal 100 karakter.',
            'stok.required' => 'Sisa stok bahan baku wajib diisi.',
            'stok.numeric' => 'Sisa stok harus berupa angka.',
            'stok.min' => 'Sisa stok tidak boleh bernilai negatif.',
            'satuan.required' => 'Satuan ukuran wajib diisi.',
            'satuan.max' => 'Satuan maksimal 20 karakter.',
            'harga_satuan.required' => 'Harga beli satuan wajib diisi.',
            'harga_satuan.numeric' => 'Harga beli satuan harus berupa angka.',
            'harga_satuan.min' => 'Harga beli satuan tidak boleh bernilai negatif.',
            'stok_minimum.numeric' => 'Stok minimum harus berupa angka.',
            'stok_minimum.min' => 'Stok minimum tidak boleh bernilai negatif.',
        ]);

        if ($request->has('stok_minimum')) {
            $validated['stok_minimum'] = $request->filled('stok_minimum') ? (float) $validated['stok_minimum'] : null;
        } else {
            unset($validated['stok_minimum']);
        }

        DB::transaction(function () use ($bahanBaku, $validated) {
            $stokSebelum = (float) $bahanBaku->stok;
            $stokSesudah = (float) $validated['stok'];
            $selisih = round($stokSesudah - $stokSebelum, 2);

            $bahanBaku->update($validated);

            if (abs($selisih) > 0.0001) {
                MutasiBahanBaku::create([
                    'bahan_baku_id' => $bahanBaku->id,
                    'user_id' => auth()->id(),
                    'jenis_mutasi' => 'koreksi_opname',
                    'jumlah_mutasi' => $selisih,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'harga_satuan_beli' => (float) $bahanBaku->harga_satuan,
                    'biaya_total' => 0,
                    'keterangan' => 'Penyesuaian stok opname melalui edit master bahan baku',
                ]);
            }
        });

        return redirect()->route('bahan-baku.index')->with('success', 'Data bahan baku "'.$bahanBaku->nama_bahan_baku.'" berhasil diperbarui.');
    }

    /**
     * Menampilkan kartu riwayat mutasi stok bahan baku (Admin & Pemilik) beserta form restock/waste (Admin).
     */
    public function mutasi(BahanBaku $bahanBaku): View
    {
        $mutasis = $bahanBaku->mutasiBahanBakus()
            ->with('user')
            ->orderBy('id', 'desc')
            ->paginate(15);

        $totalMasuk = (float) $bahanBaku->mutasiBahanBakus()
            ->where('jumlah_mutasi', '>', 0)
            ->sum('jumlah_mutasi');

        $totalKeluar = abs((float) $bahanBaku->mutasiBahanBakus()
            ->where('jumlah_mutasi', '<', 0)
            ->sum('jumlah_mutasi'));

        $totalWasteBiaya = (float) $bahanBaku->mutasiBahanBakus()
            ->where('jenis_mutasi', 'waste_rusak')
            ->sum('biaya_total');

        return view('bahan_bakus.mutasi', compact('bahanBaku', 'mutasis', 'totalMasuk', 'totalKeluar', 'totalWasteBiaya'));
    }

    /**
     * Mencatat penambahan stok pembelian (Restock) dengan opsi pembaruan HPP rata-rata tertimbang (Khusus Admin).
     */
    public function restock(Request $request, BahanBaku $bahanBaku): RedirectResponse
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'numeric', 'min:0.01'],
            'harga_satuan_beli' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'jumlah.required' => 'Jumlah restock wajib diisi.',
            'jumlah.numeric' => 'Jumlah restock harus berupa angka.',
            'jumlah.min' => 'Jumlah restock minimal 0.01.',
            'harga_satuan_beli.numeric' => 'Harga beli satuan harus berupa angka.',
            'harga_satuan_beli.min' => 'Harga beli satuan tidak boleh negatif.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ]);

        DB::transaction(function () use ($bahanBaku, $validated, $request) {
            $bahan = BahanBaku::lockForUpdate()->findOrFail($bahanBaku->id);
            $stokSebelum = (float) $bahan->stok;
            $jumlahMasuk = round((float) $validated['jumlah'], 2);
            $stokSesudah = round($stokSebelum + $jumlahMasuk, 2);

            $hargaBeliBaru = $request->filled('harga_satuan_beli')
                ? (float) $validated['harga_satuan_beli']
                : (float) $bahan->harga_satuan;

            // Hitung harga modal rata-rata tertimbang (moving average cost) bila harga beli diisi > 0
            if ($request->filled('harga_satuan_beli') && $hargaBeliBaru > 0 && $stokSesudah > 0) {
                $nilaiLama = $stokSebelum * (float) $bahan->harga_satuan;
                $nilaiBaru = $jumlahMasuk * $hargaBeliBaru;
                $hargaRataRata = round(($nilaiLama + $nilaiBaru) / $stokSesudah, 2);
                $bahan->harga_satuan = $hargaRataRata;
            }

            $bahan->stok = $stokSesudah;
            $bahan->save();

            MutasiBahanBaku::create([
                'bahan_baku_id' => $bahan->id,
                'user_id' => auth()->id(),
                'jenis_mutasi' => 'restock_masuk',
                'jumlah_mutasi' => $jumlahMasuk,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'harga_satuan_beli' => $hargaBeliBaru,
                'biaya_total' => round($jumlahMasuk * $hargaBeliBaru, 2),
                'keterangan' => trim((string) ($validated['keterangan'] ?? '')) ?: 'Restock pembelian bahan baku',
            ]);
        });

        return redirect()->route('bahan-baku.mutasi', $bahanBaku)
            ->with('success', 'Restock bahan baku "'.$bahanBaku->nama_bahan_baku.'" berhasil dicatat.');
    }

    /**
     * Mencatat pengurangan stok akibat bahan rusak / basi / kalibrasi (Waste/Spoilage) (Khusus Admin).
     */
    public function waste(Request $request, BahanBaku $bahanBaku): RedirectResponse
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'numeric', 'min:0.01'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'jumlah.required' => 'Jumlah bahan terbuang/rusak wajib diisi.',
            'jumlah.numeric' => 'Jumlah harus berupa angka.',
            'jumlah.min' => 'Jumlah minimal 0.01.',
            'keterangan.required' => 'Alasan pembuangan / kerusakan (waste) wajib diisi.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ]);

        try {
            DB::transaction(function () use ($bahanBaku, $validated) {
                $bahan = BahanBaku::lockForUpdate()->findOrFail($bahanBaku->id);
                $stokSebelum = (float) $bahan->stok;
                $jumlahWaste = round((float) $validated['jumlah'], 2);

                if ($stokSebelum < $jumlahWaste) {
                    throw new \RuntimeException(
                        'Jumlah waste melebihi sisa stok saat ini ('.number_format($stokSebelum, 2, ',', '.').' '.$bahan->satuan.').'
                    );
                }

                $stokSesudah = round($stokSebelum - $jumlahWaste, 2);
                $bahan->stok = $stokSesudah;
                $bahan->save();

                MutasiBahanBaku::create([
                    'bahan_baku_id' => $bahan->id,
                    'user_id' => auth()->id(),
                    'jenis_mutasi' => 'waste_rusak',
                    'jumlah_mutasi' => -$jumlahWaste,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'harga_satuan_beli' => (float) $bahan->harga_satuan,
                    'biaya_total' => round($jumlahWaste * (float) $bahan->harga_satuan, 2),
                    'keterangan' => trim($validated['keterangan']),
                ]);
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('bahan-baku.mutasi', $bahanBaku)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->route('bahan-baku.mutasi', $bahanBaku)
            ->with('success', 'Pencatatan waste / kerusakan stok "'.$bahanBaku->nama_bahan_baku.'" berhasil disimpan.');
    }

    /**
     * Halaman khusus pelaporan bahan rusak / tumpah / basi (Waste) untuk Kasir & Admin.
     */
    public function wasteIndex(): View
    {
        $user = auth()->user();
        $bahanBakus = BahanBaku::orderBy('nama_bahan_baku', 'asc')->get();

        $mutasiQuery = MutasiBahanBaku::with(['bahanBaku', 'user'])
            ->where('jenis_mutasi', 'waste_rusak')
            ->orderBy('id', 'desc');

        // Kasir melihat riwayat laporan waste miliknya sendiri, Admin melihat semua petugas
        if ($user->isKasir()) {
            $mutasiQuery->where('user_id', $user->id);
        }

        $riwayatWaste = $mutasiQuery->paginate(10);

        return view('bahan_bakus.waste', compact('bahanBakus', 'riwayatWaste'));
    }

    /**
     * Simpan laporan bahan rusak / tumpah / basi (Waste) dari halaman khusus Kasir & Admin.
     */
    public function wasteStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bahan_baku_id' => ['required', 'integer', 'exists:bahan_bakus,id'],
            'jumlah' => ['required', 'numeric', 'min:0.01'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'bahan_baku_id.required' => 'Bahan baku wajib dipilih.',
            'bahan_baku_id.exists' => 'Bahan baku yang dipilih tidak valid.',
            'jumlah.required' => 'Jumlah bahan rusak/tumpah wajib diisi.',
            'jumlah.numeric' => 'Jumlah harus berupa angka.',
            'jumlah.min' => 'Jumlah minimal 0.01.',
            'keterangan.required' => 'Alasan bahan rusak/tumpah/basi wajib diisi.',
            'keterangan.max' => 'Alasan maksimal 255 karakter.',
        ]);

        try {
            $namaBahan = DB::transaction(function () use ($validated): string {
                $bahan = BahanBaku::lockForUpdate()->findOrFail((int) $validated['bahan_baku_id']);
                $stokSebelum = (float) $bahan->stok;
                $jumlahWaste = round((float) $validated['jumlah'], 2);

                if ($stokSebelum < $jumlahWaste) {
                    throw new \RuntimeException(
                        'Jumlah waste melebihi sisa stok "'.$bahan->nama_bahan_baku.'" saat ini ('.number_format($stokSebelum, 2, ',', '.').' '.$bahan->satuan.').'
                    );
                }

                $stokSesudah = round($stokSebelum - $jumlahWaste, 2);
                $bahan->stok = $stokSesudah;
                $bahan->save();

                MutasiBahanBaku::create([
                    'bahan_baku_id' => $bahan->id,
                    'user_id' => auth()->id(),
                    'jenis_mutasi' => 'waste_rusak',
                    'jumlah_mutasi' => -$jumlahWaste,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'harga_satuan_beli' => (float) $bahan->harga_satuan,
                    'biaya_total' => round($jumlahWaste * (float) $bahan->harga_satuan, 2),
                    'keterangan' => trim($validated['keterangan']),
                ]);

                return $bahan->nama_bahan_baku;
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('waste.index')
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->route('waste.index')
            ->with('success', 'Laporan bahan rusak/tumpah untuk "'.$namaBahan.'" berhasil dicatat dan stok telah dikurangi.');
    }

    /**
     * Hapus bahan baku jika sudah tidak digunakan dalam komposisi menu (Khusus Admin).
     */
    public function destroy(BahanBaku $bahanBaku): RedirectResponse
    {
        // Cegah penghapusan jika bahan baku masih digunakan dalam resep menu
        if ($bahanBaku->komposisiMenus()->exists()) {
            $menuNames = $bahanBaku->menus->pluck('nama_menu')->unique()->join(', ');

            return redirect()->route('bahan-baku.index')
                ->with('error', 'Bahan baku "'.$bahanBaku->nama_bahan_baku.'" tidak dapat dihapus karena masih digunakan dalam resep menu: '.$menuNames.'. Hapus atau ubah komposisi resep menu tersebut terlebih dahulu.');
        }

        $nama = $bahanBaku->nama_bahan_baku;
        $bahanBaku->delete();

        return redirect()->route('bahan-baku.index')->with('success', 'Bahan baku "'.$nama.'" berhasil dihapus.');
    }
}
