<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PERINGATAN: Migration ini DITANGGUHKAN dan TIDAK DIJALANKAN sampai Tahap 3 disetujui pengguna.
     */
    public function up(): void
    {
        // Pengaman: Jangan jalankan sebelum konfirmasi persetujuan pengguna di Tahap 3
        if (!env('EXECUTE_LEGACY_CLEANUP_MIGRATION', false)) {
            return;
        }

        Schema::table('jabatans', function (Blueprint $table) {
            $legacyColumns = [
                'division_id',
                'division_name',
                'bagian_nama',
                'sub_unit_nama',
                'unit_path',
                'status',
                'unit_kerja',
                'bezetting',
                'kebutuhan',
                'selisih',
                'keterangan',
            ];

            foreach ($legacyColumns as $col) {
                if (Schema::hasColumn('jabatans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jabatans', function (Blueprint $table) {
            $table->string('division_id', 50)->nullable();
            $table->string('division_name', 150)->nullable();
            $table->string('bagian_nama', 150)->nullable();
            $table->string('sub_unit_nama', 150)->nullable();
            $table->string('unit_kerja', 255)->nullable();
            $table->string('status', 20)->default('aktif');
            $table->string('unit_path')->nullable();
            $table->integer('bezetting')->default(0);
            $table->integer('kebutuhan')->default(0);
            $table->integer('selisih')->default(0);
            $table->text('keterangan')->nullable();
        });
    }
};

