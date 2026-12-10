<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiBahanBaku extends Model
{
    use HasFactory;

    protected $table = 'mutasi_bahan_bakus';

    protected $fillable = [
        'bahan_baku_id',
        'user_id',
        'jenis_mutasi',
        'jumlah_mutasi',
        'stok_sebelum',
        'stok_sesudah',
        'harga_satuan_beli',
        'biaya_total',
        'keterangan',
    ];

    protected $casts = [
        'jumlah_mutasi' => 'decimal:2',
        'stok_sebelum' => 'decimal:2',
        'stok_sesudah' => 'decimal:2',
        'harga_satuan_beli' => 'decimal:2',
        'biaya_total' => 'decimal:2',
    ];

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected function labelJenis(): Attribute
    {
        return Attribute::make(
            get: fn (): string => match ($this->jenis_mutasi) {
                'restock_masuk' => 'Restock Masuk',
                'penjualan_pos' => 'Penjualan POS',
                'void_transaksi' => 'Restock Void',
                'waste_rusak' => 'Waste / Rusak',
                'koreksi_opname' => 'Koreksi Opname',
                default => ucfirst(str_replace('_', ' ', (string) $this->jenis_mutasi)),
            }
        );
    }

    protected function badgeJenisClass(): Attribute
    {
        return Attribute::make(
            get: fn (): string => match ($this->jenis_mutasi) {
                'restock_masuk', 'void_transaksi' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'penjualan_pos' => 'bg-amber-100 text-amber-800 border-amber-200',
                'waste_rusak' => 'bg-rose-100 text-rose-800 border-rose-200',
                default => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            }
        );
    }
}
