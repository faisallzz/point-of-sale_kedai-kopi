@extends('layouts.app')

@section('title', 'Edit Promo — ' . $promo->kode_promo)

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between bg-white p-6 rounded-2xl border border-stone-200 shadow-sm">
        <div>
            <h1 class="text-xl font-extrabold text-stone-800">Edit Promo: {{ $promo->kode_promo }}</h1>
            <p class="text-xs text-stone-500 mt-0.5">Perbarui nilai potongan, syarat minimal belanja, masa berlaku, atau status aktif promo.</p>
        </div>
        <a href="{{ route('admin.promos.index') }}" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold border border-stone-300 transition">
            &larr; Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-sm">
            <div class="font-bold text-sm mb-1">⚠️ Terdapat kesalahan input:</div>
            <ul class="list-disc list-inside text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-stone-200 shadow-sm">
        <form method="POST" action="{{ route('admin.promos.update', $promo) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="kode_promo" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-2">Kode Promo <span class="text-rose-500">*</span></label>
                    <input type="text" name="kode_promo" id="kode_promo" required maxlength="50" value="{{ old('kode_promo', $promo->kode_promo) }}" class="w-full px-4 py-2.5 rounded-xl border border-stone-300 text-sm uppercase font-mono focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label for="nama_promo" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-2">Nama Promo <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_promo" id="nama_promo" required maxlength="100" value="{{ old('nama_promo', $promo->nama_promo) }}" class="w-full px-4 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tipe_potongan" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-2">Tipe Potongan <span class="text-rose-500">*</span></label>
                    <select name="tipe_potongan" id="tipe_potongan" required class="w-full px-4 py-2.5 rounded-xl border border-stone-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="persen" {{ old('tipe_potongan', $promo->tipe_potongan) === 'persen' ? 'selected' : '' }}>Persentase (%)</option>
                        <option value="nominal" {{ old('tipe_potongan', $promo->tipe_potongan) === 'nominal' ? 'selected' : '' }}>Nominal Langsung (Rp)</option>
                    </select>
                </div>
                <div>
                    <label for="nilai" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-2">Nilai Potongan <span class="text-rose-500">*</span></label>
                    <input type="number" step="any" min="0.01" name="nilai" id="nilai" required value="{{ old('nilai', (float) $promo->nilai) }}" class="w-full px-4 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="minimal_belanja" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-2">Minimal Belanja (Rp)</label>
                    <input type="number" step="any" min="0" name="minimal_belanja" id="minimal_belanja" value="{{ old('minimal_belanja', (float) $promo->minimal_belanja) }}" class="w-full px-4 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label for="berlaku_sampai" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-2">Berlaku Sampai (Opsional)</label>
                    <input type="date" name="berlaku_sampai" id="berlaku_sampai" value="{{ old('berlaku_sampai', $promo->berlaku_sampai ? $promo->berlaku_sampai->format('Y-m-d') : '') }}" class="w-full px-4 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
            </div>

            <div>
                <input type="hidden" name="is_aktif" value="0">
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', $promo->is_aktif) ? 'checked' : '' }} class="w-4 h-4 rounded border-stone-300 text-amber-600 focus:ring-amber-500">
                    <span class="text-xs font-bold text-stone-700">Status Promo Aktif</span>
                </label>
            </div>

            <div class="pt-4 border-t border-stone-200 flex items-center justify-end gap-3">
                <a href="{{ route('admin.promos.index') }}" class="px-4 py-2.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold transition">Batal</a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold shadow-md transition">💾 Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
