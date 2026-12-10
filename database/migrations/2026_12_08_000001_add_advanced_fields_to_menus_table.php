<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->string('kategori', 50)->default('Kopi')->after('nama_menu');
            $table->boolean('is_aktif')->default(true)->after('gambar');
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn(['kategori', 'is_aktif']);
        });
    }
};
