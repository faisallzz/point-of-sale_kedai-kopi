<?php

namespace App\Http\Controllers;

use App\Models\ShiftKasir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ShiftKasirController extends Controller
{
    /**
     * Menampilkan status shift kasir aktif & riwayat rekonsiliasi laci kas.
     */
    public function index(): View
    {
        $user = auth()->user();
        $shiftAktif = ShiftKasir::aktifUntukUser($user->id);

        $query = ShiftKasir::with('user')
            ->withCount('transaksiPenjualans')
            ->orderBy('id', 'desc');

        if ($user->isKasir()) {
            $query->where('user_id', $user->id);
        }

        $shifts = $query->paginate(10);

        return view('shifts.index', compact('shiftAktif', 'shifts'));
    }

    /**
     * Membuka shift kasir baru dengan modal kas awal di laci (Kasir & Admin).
     */
    public function buka(Request $request): RedirectResponse
    {
        $existing = ShiftKasir::aktifUntukUser(auth()->id());
        if ($existing) {
            return redirect()->route('shift-kasir.index')
                ->with('error', 'Anda masih memiliki shift kasir yang aktif. Tutup shift berjalan terlebih dahulu sebelum membuka shift baru.');
        }

        $validated = $request->validate([
            'modal_kas_awal' => ['required', 'numeric', 'min:0'],
            'catatan_shift' => ['nullable', 'string', 'max:255'],
        ], [
            'modal_kas_awal.required' => 'Modal kas awal di laci wajib diisi.',
            'modal_kas_awal.numeric' => 'Modal kas awal harus berupa angka.',
            'modal_kas_awal.min' => 'Modal kas awal tidak boleh bernilai negatif.',
            'catatan_shift.max' => 'Catatan shift maksimal 255 karakter.',
        ]);

        ShiftKasir::create([
            'user_id' => auth()->id(),
            'dibuka_pada' => now(),
            'modal_kas_awal' => round((float) $validated['modal_kas_awal'], 2),
            'total_tunai_sistem' => 0,
            'total_qris_sistem' => 0,
            'catatan_shift' => trim((string) ($validated['catatan_shift'] ?? '')) ?: null,
            'status' => 'aktif',
        ]);

        return redirect()->route('shift-kasir.index')
            ->with('success', 'Shift kasir berhasil dibuka. Seluruh transaksi Anda akan tercatat otomatis dalam shift ini.');
    }

    /**
     * Menutup shift kasir dan menghitung rekonsiliasi selisih uang tunai di laci (Kasir pemilik shift & Admin).
     */
    public function tutup(Request $request, ShiftKasir $shiftKasir): RedirectResponse
    {
        $user = auth()->user();

        if (! $user->isAdmin() && $shiftKasir->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki izin untuk menutup shift milik petugas lain.');
        }

        if ($shiftKasir->status !== 'aktif') {
            return redirect()->route('shift-kasir.index')
                ->with('error', 'Shift kasir ini sudah ditutup sebelumnya.');
        }

        $validated = $request->validate([
            'uang_fisik_akhir' => ['required', 'numeric', 'min:0'],
            'catatan_shift' => ['nullable', 'string', 'max:255'],
        ], [
            'uang_fisik_akhir.required' => 'Jumlah uang fisik akhir di laci wajib diisi.',
            'uang_fisik_akhir.numeric' => 'Jumlah uang fisik akhir harus berupa angka.',
            'uang_fisik_akhir.min' => 'Jumlah uang fisik akhir tidak boleh negatif.',
            'catatan_shift.max' => 'Catatan penutupan shift maksimal 255 karakter.',
        ]);

        DB::transaction(function () use ($shiftKasir, $validated) {
            $shift = ShiftKasir::lockForUpdate()->findOrFail($shiftKasir->id);

            // Hitung ulang secara akurat dari transaksi tertaut untuk menjamin rekonsiliasi tepat
            $totalTunai = round((float) $shift->transaksiPenjualans()->where('metode_pembayaran', 'tunai')->sum('total_bayar'), 2);
            $totalQris = round((float) $shift->transaksiPenjualans()->where('metode_pembayaran', 'qris')->sum('total_bayar'), 2);

            $estimasiKas = round((float) $shift->modal_kas_awal + $totalTunai, 2);
            $uangFisik = round((float) $validated['uang_fisik_akhir'], 2);
            $selisih = round($uangFisik - $estimasiKas, 2);

            $catatanBaru = trim((string) ($validated['catatan_shift'] ?? ''));

            $shift->update([
                'ditutup_pada' => now(),
                'total_tunai_sistem' => $totalTunai,
                'total_qris_sistem' => $totalQris,
                'uang_fisik_akhir' => $uangFisik,
                'selisih_kas' => $selisih,
                'catatan_shift' => $catatanBaru !== '' ? $catatanBaru : $shift->catatan_shift,
                'status' => 'selesai',
            ]);
        });

        return redirect()->route('shift-kasir.index')
            ->with('success', 'Shift kasir berhasil ditutup dan hasil rekonsiliasi kas telah disimpan.');
    }
}
