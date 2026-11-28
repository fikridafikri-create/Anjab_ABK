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
        Schema::table('uraian_tugas', function (Blueprint $table) {
            $table->json('tanggung_jawab')->nullable()->after('pengalaman_kerja');
            $table->json('wewenang')->nullable()->after('tanggung_jawab');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('uraian_tugas', function (Blueprint $table) {
            $table->dropColumn(['tanggung_jawab', 'wewenang']);
        });
    }
};

