<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_penjualans', function (Blueprint $table) {
            $table->foreignId('shift_kasir_id')
                ->nullable()
                ->after('laporan_penjualan_id')
                ->constrained('shift_kasirs')
                ->nullOnDelete();
            $table->string('metode_pembayaran', 20)->default('tunai')->after('tanggal_transaksi');
            $table->decimal('subtotal_kotor', 12, 2)->default(0)->after('metode_pembayaran');
            $table->decimal('diskon_nominal', 12, 2)->default(0)->after('subtotal_kotor');
            $table->string('kode_promo', 50)->nullable()->after('diskon_nominal');
            $table->decimal('uang_diterima', 12, 2)->default(0)->after('total_bayar');
            $table->decimal('uang_kembalian', 12, 2)->default(0)->after('uang_diterima');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_penjualans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shift_kasir_id');
            $table->dropColumn([
                'metode_pembayaran',
                'subtotal_kotor',
                'diskon_nominal',
                'kode_promo',
                'uang_diterima',
                'uang_kembalian',
            ]);
        });
    }
};
