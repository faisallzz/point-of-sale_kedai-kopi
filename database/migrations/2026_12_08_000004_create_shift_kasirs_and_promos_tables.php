<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_kasirs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('dibuka_pada');
            $table->dateTime('ditutup_pada')->nullable();
            $table->decimal('modal_kas_awal', 12, 2)->default(0);
            $table->decimal('total_tunai_sistem', 12, 2)->default(0);
            $table->decimal('total_qris_sistem', 12, 2)->default(0);
            $table->decimal('uang_fisik_akhir', 12, 2)->nullable();
            $table->decimal('selisih_kas', 12, 2)->nullable();
            $table->string('catatan_shift', 255)->nullable();
            $table->string('status', 20)->default('aktif'); // aktif, selesai
            $table->timestamps();
        });

        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->string('kode_promo', 50)->unique();
            $table->string('nama_promo', 100);
            $table->string('tipe_potongan', 20)->default('persen'); // persen, nominal
            $table->decimal('nilai', 12, 2);
            $table->decimal('minimal_belanja', 12, 2)->default(0);
            $table->date('berlaku_sampai')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promos');
        Schema::dropIfExists('shift_kasirs');
    }
};
