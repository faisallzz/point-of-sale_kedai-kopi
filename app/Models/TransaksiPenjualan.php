<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransaksiPenjualan extends Model
{
    use HasFactory;

    protected $table = 'transaksi_penjualans';

    protected $fillable = [
        'user_id',
        'laporan_penjualan_id',
        'shift_kasir_id',
        'nomor_transaksi',
        'nama_pelanggan',
        'tanggal_transaksi',
        'metode_pembayaran',
        'subtotal_kotor',
        'diskon_nominal',
        'kode_promo',
        'total_bayar',
        'uang_diterima',
        'uang_kembalian',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'datetime',
        'subtotal_kotor' => 'decimal:2',
        'diskon_nominal' => 'decimal:2',
        'total_bayar' => 'decimal:2',
        'uang_diterima' => 'decimal:2',
        'uang_kembalian' => 'decimal:2',
    ];

    /**
     * Relasi BelongsTo: Transaksi dicatat oleh satu user (kasir).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi BelongsTo: Transaksi direkap dalam satu laporan bulanan (opsional/nullable).
     */
    public function laporanPenjualan(): BelongsTo
    {
        return $this->belongsTo(LaporanPenjualan::class, 'laporan_penjualan_id');
    }

    /**
     * Relasi BelongsTo: Transaksi tercatat pada satu shift kasir (opsional/nullable).
     */
    public function shiftKasir(): BelongsTo
    {
        return $this->belongsTo(ShiftKasir::class, 'shift_kasir_id');
    }

    /**
     * Relasi One-to-Many (Komposisi): 1 transaksi memiliki banyak item rincian pesanan.
     */
    public function detailTransaksis(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_penjualan_id');
    }

    /**
     * Hitung total biaya modal bahan baku (HPP) untuk seluruh pesanan dalam transaksi ini.
     */
    protected function totalBiayaBahan(): Attribute
    {
        return Attribute::make(
            get: function (): float {
                $details = $this->relationLoaded('detailTransaksis')
                    ? $this->detailTransaksis
                    : $this->detailTransaksis()->with('menu.komposisiMenus.bahanBaku')->get();

                $totalHpp = 0.0;
                foreach ($details as $detail) {
                    $hppPerUnit = (float) ($detail->hpp_satuan ?? 0);
                    if ($hppPerUnit > 0) {
                        $totalHpp += ($hppPerUnit * (int) $detail->jumlah);
                    } elseif ($detail->menu) {
                        $totalHpp += ((float) $detail->menu->biaya_hpp * (int) $detail->jumlah);
                    }
                }

                return round($totalHpp, 2);
            }
        );
    }

    /**
     * Hitung total keuntungan kotor yang dihasilkan dari transaksi ini.
     */
    protected function totalKeuntungan(): Attribute
    {
        return Attribute::make(
            get: function (): float {
                return (float) $this->total_bayar - (float) $this->total_biaya_bahan;
            }
        );
    }
}
