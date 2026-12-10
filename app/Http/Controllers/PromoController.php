<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromoController extends Controller
{
    /**
     * Menampilkan daftar kode promo & diskon kedai (Khusus Admin).
     */
    public function index(): View
    {
        $promos = Promo::orderBy('id', 'desc')->paginate(10);

        return view('promos.index', compact('promos'));
    }

    /**
     * Form tambah promo baru (Khusus Admin).
     */
    public function create(): View
    {
        return view('promos.create');
    }

    /**
     * Simpan promo baru (Khusus Admin).
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'kode_promo' => strtoupper(trim((string) $request->input('kode_promo'))),
        ]);

        $validated = $request->validate([
            'kode_promo' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:promos,kode_promo'],
            'nama_promo' => ['required', 'string', 'max:100'],
            'tipe_potongan' => ['required', 'in:persen,nominal'],
            'nilai' => ['required', 'numeric', 'min:0.01'],
            'minimal_belanja' => ['nullable', 'numeric', 'min:0'],
            'berlaku_sampai' => ['nullable', 'date'],
            'is_aktif' => ['nullable', 'boolean'],
        ], [
            'kode_promo.required' => 'Kode promo wajib diisi.',
            'kode_promo.unique' => 'Kode promo sudah digunakan.',
            'kode_promo.alpha_dash' => 'Kode promo hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah.',
            'nama_promo.required' => 'Nama promo wajib diisi.',
            'tipe_potongan.required' => 'Tipe potongan wajib dipilih.',
            'tipe_potongan.in' => 'Tipe potongan harus berupa Persentase atau Nominal.',
            'nilai.required' => 'Nilai potongan wajib diisi.',
            'nilai.min' => 'Nilai potongan minimal lebih dari 0.',
        ]);

        if ($validated['tipe_potongan'] === 'persen' && (float) $validated['nilai'] > 100) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['nilai' => 'Potongan persentase maksimal adalah 100%.']);
        }

        Promo::create([
            'kode_promo' => $validated['kode_promo'],
            'nama_promo' => $validated['nama_promo'],
            'tipe_potongan' => $validated['tipe_potongan'],
            'nilai' => (float) $validated['nilai'],
            'minimal_belanja' => (float) ($validated['minimal_belanja'] ?? 0),
            'berlaku_sampai' => $validated['berlaku_sampai'] ?? null,
            'is_aktif' => $request->has('is_aktif') ? $request->boolean('is_aktif') : true,
        ]);

        return redirect()->route('admin.promos.index')
            ->with('success', 'Promo "'.$validated['kode_promo'].'" berhasil ditambahkan.');
    }

    /**
     * Form edit promo (Khusus Admin).
     */
    public function edit(Promo $promo): View
    {
        return view('promos.edit', compact('promo'));
    }

    /**
     * Perbarui data promo (Khusus Admin).
     */
    public function update(Request $request, Promo $promo): RedirectResponse
    {
        $request->merge([
            'kode_promo' => strtoupper(trim((string) $request->input('kode_promo'))),
        ]);

        $validated = $request->validate([
            'kode_promo' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('promos', 'kode_promo')->ignore($promo->id)],
            'nama_promo' => ['required', 'string', 'max:100'],
            'tipe_potongan' => ['required', 'in:persen,nominal'],
            'nilai' => ['required', 'numeric', 'min:0.01'],
            'minimal_belanja' => ['nullable', 'numeric', 'min:0'],
            'berlaku_sampai' => ['nullable', 'date'],
            'is_aktif' => ['nullable', 'boolean'],
        ], [
            'kode_promo.required' => 'Kode promo wajib diisi.',
            'kode_promo.unique' => 'Kode promo sudah digunakan.',
            'nama_promo.required' => 'Nama promo wajib diisi.',
            'nilai.required' => 'Nilai potongan wajib diisi.',
        ]);

        if ($validated['tipe_potongan'] === 'persen' && (float) $validated['nilai'] > 100) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['nilai' => 'Potongan persentase maksimal adalah 100%.']);
        }

        $promo->update([
            'kode_promo' => $validated['kode_promo'],
            'nama_promo' => $validated['nama_promo'],
            'tipe_potongan' => $validated['tipe_potongan'],
            'nilai' => (float) $validated['nilai'],
            'minimal_belanja' => (float) ($validated['minimal_belanja'] ?? 0),
            'berlaku_sampai' => $validated['berlaku_sampai'] ?? null,
            'is_aktif' => $request->has('is_aktif') ? $request->boolean('is_aktif') : $promo->is_aktif,
        ]);

        return redirect()->route('admin.promos.index')
            ->with('success', 'Promo "'.$promo->kode_promo.'" berhasil diperbarui.');
    }

    /**
     * Hapus promo (Khusus Admin).
     */
    public function destroy(Promo $promo): RedirectResponse
    {
        $kode = $promo->kode_promo;
        $promo->delete();

        return redirect()->route('admin.promos.index')
            ->with('success', 'Promo "'.$kode.'" berhasil dihapus.');
    }

    /**
     * Endpoint JSON verifikasi kode promo dari halaman POS kasir (Admin & Kasir).
     */
    public function cek(Request $request): JsonResponse
    {
        $kode = strtoupper(trim((string) $request->query('kode', '')));
        $subtotal = max(0, (float) $request->query('subtotal', 0));

        if ($kode === '') {
            return response()->json(['valid' => false, 'message' => 'Masukkan kode promo terlebih dahulu.'], 422);
        }

        $promo = Promo::whereRaw('UPPER(kode_promo) = ?', [$kode])->first();

        if (! $promo) {
            return response()->json(['valid' => false, 'message' => 'Kode promo tidak ditemukan.'], 404);
        }

        if (! $promo->is_aktif) {
            return response()->json(['valid' => false, 'message' => 'Kode promo sedang dinonaktifkan.'], 422);
        }

        if ($promo->berlaku_sampai !== null && $promo->berlaku_sampai->isBefore(today())) {
            return response()->json(['valid' => false, 'message' => 'Kode promo sudah kedaluwarsa.'], 422);
        }

        if ($subtotal < (float) $promo->minimal_belanja) {
            return response()->json([
                'valid' => false,
                'message' => 'Minimal belanja Rp '.number_format((float) $promo->minimal_belanja, 0, ',', '.').' untuk memakai promo ini.',
            ], 422);
        }

        $diskon = $promo->hitungDiskon($subtotal);

        return response()->json([
            'valid' => true,
            'kode_promo' => $promo->kode_promo,
            'nama_promo' => $promo->nama_promo,
            'diskon' => $diskon,
            'message' => 'Promo "'.$promo->nama_promo.'" diterapkan (-Rp '.number_format($diskon, 0, ',', '.').').',
        ]);
    }
}
