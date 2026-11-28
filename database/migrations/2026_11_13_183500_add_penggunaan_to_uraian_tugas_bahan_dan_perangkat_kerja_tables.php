<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom penggunaan ke uraian_tugas_bahan_kerja
        Schema::table('uraian_tugas_bahan_kerja', function (Blueprint $table) {
            if (!Schema::hasColumn('uraian_tugas_bahan_kerja', 'penggunaan')) {
                $table->text('penggunaan')->nullable()->after('nama');
            }
        });

        // 2. Tambah kolom penggunaan ke uraian_tugas_perangkat_kerja
        Schema::table('uraian_tugas_perangkat_kerja', function (Blueprint $table) {
            if (!Schema::hasColumn('uraian_tugas_perangkat_kerja', 'penggunaan')) {
                $table->text('penggunaan')->nullable()->after('nama');
            }
        });

        // 3. Backfill data penggunaan untuk bahan kerja yang sudah ada
        $allBahan = DB::table('uraian_tugas_bahan_kerja')->get();
        foreach ($allBahan as $b) {
            if (empty($b->penggunaan)) {
                if ($b->semua_tugas) {
                    DB::table('uraian_tugas_bahan_kerja')->where('id', $b->id)->update([
                        'penggunaan' => 'Seluruh butir kegiatan dalam uraian tugas'
                    ]);
                } else {
                    $tugasList = DB::table('uraian_tugas_bahan_kerja_tugas')
                        ->join('uraian_tugas_tugas_pokok', 'uraian_tugas_bahan_kerja_tugas.tugas_pokok_id', '=', 'uraian_tugas_tugas_pokok.id')
                        ->where('uraian_tugas_bahan_kerja_tugas.bahan_kerja_id', $b->id)
                        ->orderBy('uraian_tugas_tugas_pokok.urutan')
                        ->pluck('uraian_tugas_tugas_pokok.uraian')
                        ->filter()
                        ->values()
                        ->all();

                    $penggunaanText = !empty($tugasList) 
                        ? implode("\n", $tugasList) 
                        : 'Digunakan dalam pelaksanaan tugas kedinasan';

                    DB::table('uraian_tugas_bahan_kerja')->where('id', $b->id)->update([
                        'penggunaan' => $penggunaanText
                    ]);
                }
            }
        }

        // 4. Backfill data penggunaan untuk perangkat kerja yang sudah ada
        $allPerangkat = DB::table('uraian_tugas_perangkat_kerja')->get();
        foreach ($allPerangkat as $p) {
            if (empty($p->penggunaan)) {
                if ($p->semua_tugas) {
                    DB::table('uraian_tugas_perangkat_kerja')->where('id', $p->id)->update([
                        'penggunaan' => 'Seluruh butir kegiatan dalam uraian tugas'
                    ]);
                } else {
                    $tugasList = DB::table('uraian_tugas_perangkat_kerja_tugas')
                        ->join('uraian_tugas_tugas_pokok', 'uraian_tugas_perangkat_kerja_tugas.tugas_pokok_id', '=', 'uraian_tugas_tugas_pokok.id')
                        ->where('uraian_tugas_perangkat_kerja_tugas.perangkat_kerja_id', $p->id)
                        ->orderBy('uraian_tugas_tugas_pokok.urutan')
                        ->pluck('uraian_tugas_tugas_pokok.uraian')
                        ->filter()
                        ->values()
                        ->all();

                    $penggunaanText = !empty($tugasList) 
                        ? implode("\n", $tugasList) 
                        : 'Digunakan dalam pelaksanaan tugas kedinasan';

                    DB::table('uraian_tugas_perangkat_kerja')->where('id', $p->id)->update([
                        'penggunaan' => $penggunaanText
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('uraian_tugas_bahan_kerja', function (Blueprint $table) {
            if (Schema::hasColumn('uraian_tugas_bahan_kerja', 'penggunaan')) {
                $table->dropColumn('penggunaan');
            }
        });

        Schema::table('uraian_tugas_perangkat_kerja', function (Blueprint $table) {
            if (Schema::hasColumn('uraian_tugas_perangkat_kerja', 'penggunaan')) {
                $table->dropColumn('penggunaan');
            }
        });
    }
};

