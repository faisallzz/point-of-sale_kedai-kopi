<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_transaksis', function (Blueprint $table) {
            $table->decimal('harga_satuan', 10, 2)->default(0)->after('jumlah');
            $table->decimal('hpp_satuan', 10, 2)->default(0)->after('harga_satuan');
            $table->string('catatan_item', 120)->nullable()->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('detail_transaksis', function (Blueprint $table) {
            $table->dropColumn(['harga_satuan', 'hpp_satuan', 'catatan_item']);
        });
    }
};
