<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShiftKasir extends Model
{
    use HasFactory;

    protected $table = 'shift_kasirs';

    protected $fillable = [
        'user_id',
        'dibuka_pada',
        'ditutup_pada',
        'modal_kas_awal',
        'total_tunai_sistem',
        'total_qris_sistem',
        'uang_fisik_akhir',
        'selisih_kas',
        'catatan_shift',
        'status',
    ];

    protected $casts = [
        'dibuka_pada' => 'datetime',
        'ditutup_pada' => 'datetime',
        'modal_kas_awal' => 'decimal:2',
        'total_tunai_sistem' => 'decimal:2',
        'total_qris_sistem' => 'decimal:2',
        'uang_fisik_akhir' => 'decimal:2',
        'selisih_kas' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transaksiPenjualans(): HasMany
    {
        return $this->hasMany(TransaksiPenjualan::class, 'shift_kasir_id');
    }

    /**
     * Ambil shift aktif milik user saat ini (jika ada).
     */
    public static function aktifUntukUser(?int $userId): ?self
    {
        if (! $userId) {
            return null;
        }

        return static::where('user_id', $userId)
            ->where('status', 'aktif')
            ->latest('id')
            ->first();
    }

    /**
     * Estimasi uang tunai yang seharusnya berada di laci kasir.
     */
    protected function estimasiKasLaci(): Attribute
    {
        return Attribute::make(
            get: fn (): float => round((float) $this->modal_kas_awal + (float) $this->total_tunai_sistem, 2)
        );
    }

    /**
     * Total seluruh penjualan pada shift ini (Tunai + QRIS).
     */
    protected function totalPenjualanShift(): Attribute
    {
        return Attribute::make(
            get: fn (): float => round((float) $this->total_tunai_sistem + (float) $this->total_qris_sistem, 2)
        );
    }
}
