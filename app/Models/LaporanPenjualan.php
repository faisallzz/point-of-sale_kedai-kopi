<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanPenjualan extends Model
{
    use HasFactory;

    protected $table = 'laporan_penjualans';

    protected $fillable = [
        'bulan',
        'tahun',
        'total_pendapatan',
        'total_pengeluaran',
        'total_keuntungan',
        'total_transaksi',
        'status_tutup_buku',
    ];

    protected $casts = [
        'bulan' => 'integer',
        'tahun' => 'integer',
        'total_pendapatan' => 'decimal:2',
        'total_pengeluaran' => 'decimal:2',
        'total_keuntungan' => 'decimal:2',
        'total_transaksi' => 'integer',
        'status_tutup_buku' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (LaporanPenjualan $laporan): void {
            if (empty($laporan->tahun)) {
                $laporan->tahun = (int) date('Y');
            }
        });
    }

    /**
     * Accessor nama bulan dalam Bahasa Indonesia.
     */
    protected function namaBulan(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $daftarBulan = [
                    1 => 'Januari',
                    2 => 'Februari',
                    3 => 'Maret',
                    4 => 'April',
                    5 => 'Mei',
                    6 => 'Juni',
                    7 => 'Juli',
                    8 => 'Agustus',
                    9 => 'September',
                    10 => 'Oktober',
                    11 => 'November',
                    12 => 'Desember',
                ];

                return $daftarBulan[(int) $this->bulan] ?? 'Bulan ke-'.$this->bulan;
            }
        );
    }

    /**
     * Accessor persentase margin keuntungan terhadap omset penjualan.
     */
    protected function marginPersen(): Attribute
    {
        return Attribute::make(
            get: function (): float {
                $pendapatan = (float) $this->total_pendapatan;
                $keuntungan = (float) $this->total_keuntungan;

                if ($pendapatan <= 0) {
                    return 0.0;
                }

                return round(($keuntungan / $pendapatan) * 100, 1);
            }
        );
    }

    /**
     * Relasi One-to-Many: 1 laporan penjualan bulanan merangkum banyak transaksi.
     */
    public function transaksiPenjualans(): HasMany
    {
        return $this->hasMany(TransaksiPenjualan::class, 'laporan_penjualan_id');
    }
}
