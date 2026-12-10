<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Nama tabel di basis data.
     */
    protected $table = 'users';

    /**
     * Atribut yang dapat diisi secara massal (mass-assignable).
     * Kolom email ditiadakan sesuai atribut Class Diagram.
     */
    protected $fillable = [
        'nama_pengguna',
        'password',
        'peran',
    ];

    /**
     * Atribut yang disembunyikan saat serialisasi model (JSON).
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Konversi tipe data bawaan.
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Helper pemeriksaan role pengguna.
     */
    public function isAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    public function isKasir(): bool
    {
        return $this->peran === 'kasir';
    }

    public function isPemilik(): bool
    {
        return $this->peran === 'pemilik';
    }

    /**
     * Relasi One-to-Many: 1 pengguna/kasir dapat mencatat banyak transaksi penjualan.
     */
    public function transaksiPenjualans(): HasMany
    {
        return $this->hasMany(TransaksiPenjualan::class, 'user_id');
    }

    /**
     * Relasi One-to-Many: 1 pengguna/kasir memiliki riwayat sesi shift kasir.
     */
    public function shiftKasirs(): HasMany
    {
        return $this->hasMany(ShiftKasir::class, 'user_id');
    }

    /**
     * Relasi One-to-Many: 1 pengguna dapat mencatat riwayat mutasi stok bahan baku.
     */
    public function mutasiBahanBakus(): HasMany
    {
        return $this->hasMany(MutasiBahanBaku::class, 'user_id');
    }
}
