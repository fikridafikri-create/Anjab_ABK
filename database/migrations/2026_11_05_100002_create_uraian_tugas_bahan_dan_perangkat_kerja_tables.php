<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabel Bahan Kerja (Bagian 8)
        Schema::create('uraian_tugas_bahan_kerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uraian_tugas_id')
                ->constrained('uraian_tugas')
                ->onDelete('cascade');
            $table->unsignedInteger('urutan')->default(1);
            $table->string('nama', 500);
            $table->boolean('semua_tugas')->default(false);
            $table->timestamps();
        });

        // 2. Tabel Perangkat Kerja (Bagian 9)
        Schema::create('uraian_tugas_perangkat_kerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uraian_tugas_id')
                ->constrained('uraian_tugas')
                ->onDelete('cascade');
            $table->unsignedInteger('urutan')->default(1);
            $table->string('nama', 500);
            $table->boolean('semua_tugas')->default(false);
            $table->timestamps();
        });

        // 3. Tabel Penghubung Bahan Kerja ke Tugas Pokok (Many-to-Many)
        Schema::create('uraian_tugas_bahan_kerja_tugas', function (Blueprint $table) {
            $table->foreignId('bahan_kerja_id')
                ->constrained('uraian_tugas_bahan_kerja', 'id', 'fk_ut_bkt_bahan')
                ->onDelete('cascade');
            $table->foreignId('tugas_pokok_id')
                ->constrained('uraian_tugas_tugas_pokok', 'id', 'fk_ut_bkt_tugas')
                ->onDelete('cascade');
            
            $table->unique(['bahan_kerja_id', 'tugas_pokok_id'], 'uniq_ut_bkt');
        });

        // 4. Tabel Penghubung Perangkat Kerja ke Tugas Pokok (Many-to-Many)
        Schema::create('uraian_tugas_perangkat_kerja_tugas', function (Blueprint $table) {
            $table->foreignId('perangkat_kerja_id')
                ->constrained('uraian_tugas_perangkat_kerja', 'id', 'fk_ut_pkt_perangkat')
                ->onDelete('cascade');
            $table->foreignId('tugas_pokok_id')
                ->constrained('uraian_tugas_tugas_pokok', 'id', 'fk_ut_pkt_tugas')
                ->onDelete('cascade');
            
            $table->unique(['perangkat_kerja_id', 'tugas_pokok_id'], 'uniq_ut_pkt');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uraian_tugas_perangkat_kerja_tugas');
        Schema::dropIfExists('uraian_tugas_bahan_kerja_tugas');
        Schema::dropIfExists('uraian_tugas_perangkat_kerja');
        Schema::dropIfExists('uraian_tugas_bahan_kerja');
    }
};

