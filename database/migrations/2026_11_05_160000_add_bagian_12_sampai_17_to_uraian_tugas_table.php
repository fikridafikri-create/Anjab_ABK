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
            // Bagian 12 - 14
            $table->json('korelasi_jabatan')->nullable()->after('wewenang');
            $table->json('lingkungan_kerja')->nullable()->after('korelasi_jabatan');
            $table->json('risiko_bahaya')->nullable()->after('lingkungan_kerja');

            // Bagian 15: Syarat Jabatan Lain
            $table->text('keterampilan_kerja')->nullable()->after('risiko_bahaya');
            $table->json('bakat_kerja')->nullable()->after('keterampilan_kerja');
            $table->json('temperamen_kerja')->nullable()->after('bakat_kerja');
            $table->json('minat_kerja')->nullable()->after('temperamen_kerja');
            $table->text('upaya_fisik')->nullable()->after('minat_kerja');
            $table->json('kondisi_fisik')->nullable()->after('upaya_fisik');
            $table->json('fungsi_data')->nullable()->after('kondisi_fisik');
            $table->json('fungsi_orang')->nullable()->after('fungsi_data');

            // Bagian 16 & 17
            $table->string('prestasi_kerja', 255)->nullable()->after('fungsi_orang');
            $table->unsignedSmallInteger('kelas_jabatan')->nullable()->after('prestasi_kerja');

            // Penutup & Tanda Tangan
            $table->string('penutup_tempat', 100)->nullable()->after('kelas_jabatan');
            $table->string('penutup_bulan_tahun', 50)->nullable()->after('penutup_tempat');
            $table->string('penandatangan_jabatan', 255)->nullable()->after('penutup_bulan_tahun');
            $table->string('penandatangan_nama', 255)->nullable()->after('penandatangan_jabatan');
            $table->string('penandatangan_nip', 50)->nullable()->after('penandatangan_nama');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('uraian_tugas', function (Blueprint $table) {
            $table->dropColumn([
                'korelasi_jabatan',
                'lingkungan_kerja',
                'risiko_bahaya',
                'keterampilan_kerja',
                'bakat_kerja',
                'temperamen_kerja',
                'minat_kerja',
                'upaya_fisik',
                'kondisi_fisik',
                'fungsi_data',
                'fungsi_orang',
                'prestasi_kerja',
                'kelas_jabatan',
                'penutup_tempat',
                'penutup_bulan_tahun',
                'penandatangan_jabatan',
                'penandatangan_nama',
                'penandatangan_nip',
            ]);
        });
    }
};

