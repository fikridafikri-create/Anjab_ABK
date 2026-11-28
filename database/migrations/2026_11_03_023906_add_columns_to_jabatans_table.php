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
        Schema::table('jabatans', function (Blueprint $table) {
            $table->string('kode_jabatan', 50)->nullable()->after('jabatan');
            $table->string('unit_kerja', 255)->nullable()->after('kode_jabatan');
            $table->string('kategori', 50)->default('Fungsional')->after('unit_kerja');
            $table->integer('tahun')->default(2026)->after('kategori');
        });

        // Backfill data eksisting jika ada
        \DB::table('jabatans')->whereNull('unit_kerja')->orWhere('unit_kerja', '')->update([
            'unit_kerja' => \DB::raw("CASE WHEN bagian_nama IS NOT NULL AND bagian_nama != '' THEN bagian_nama ELSE division_name END"),
            'tahun' => 2026,
        ]);

        $all = \DB::table('jabatans')->get();
        foreach ($all as $index => $row) {
            $kode = empty($row->kode_jabatan) ? 'JAB-' . str_pad((string)($index + 1), 3, '0', STR_PAD_LEFT) : $row->kode_jabatan;
            $isStruktural = preg_match('/(Direktur|Sekretaris|Kepala|Kasubbag|Panitera|Ketua|Wakil)/i', $row->jabatan);
            $kat = $isStruktural ? 'Struktural' : 'Fungsional';
            
            \DB::table('jabatans')->where('id', $row->id)->update([
                'kode_jabatan' => $kode,
                'kategori' => $kat,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jabatans', function (Blueprint $table) {
            $table->dropColumn(['kode_jabatan', 'unit_kerja', 'kategori', 'tahun']);
        });
    }
};
