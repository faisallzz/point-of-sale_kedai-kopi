<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    use HasFactory;

    protected $table = 'promos';

    protected $fillable = [
        'kode_promo',
        'nama_promo',
        'tipe_potongan',
        'nilai',
        'minimal_belanja',
        'berlaku_sampai',
        'is_aktif',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
        'minimal_belanja' => 'decimal:2',
        'berlaku_sampai' => 'date',
        'is_aktif' => 'boolean',
    ];

    /**
     * Periksa apakah promo valid dan masih berlaku untuk subtotal belanja tertentu.
     */
    public function isValidUntukBelanja(float $subtotal): bool
    {
        if (! $this->is_aktif) {
            return false;
        }

        if ($this->berlaku_sampai !== null && $this->berlaku_sampai->isBefore(today())) {
            return false;
        }

        return $subtotal >= (float) $this->minimal_belanja;
    }

    /**
     * Hitung nominal potongan harga (tidak melebihi subtotal).
     */
    public function hitungDiskon(float $subtotal): float
    {
        if (! $this->isValidUntukBelanja($subtotal) || $subtotal <= 0) {
            return 0.0;
        }

        if ($this->tipe_potongan === 'persen') {
            $persen = min(max((float) $this->nilai, 0), 100);
            $diskon = round($subtotal * ($persen / 100), 2);
        } else {
            $diskon = (float) $this->nilai;
        }

        return round(min($diskon, $subtotal), 2);
    }
}
