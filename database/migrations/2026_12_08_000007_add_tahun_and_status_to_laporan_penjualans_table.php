<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_penjualans', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun')->default((int) date('Y'))->after('bulan');
            $table->boolean('status_tutup_buku')->default(false)->after('total_transaksi');
            $table->index(['tahun', 'bulan']);
        });
    }

    public function down(): void
    {
        Schema::table('laporan_penjualans', function (Blueprint $table) {
            $table->dropIndex(['tahun', 'bulan']);
            $table->dropColumn(['tahun', 'status_tutup_buku']);
        });
    }
};
