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
            $table->string('kode_jabatan', 50)->nullable()->default('-')->after('tahun');
            $table->string('jpt_utama', 255)->nullable()->default('-')->after('kode_jabatan');
            $table->string('jpt_madya', 255)->nullable()->default('-')->after('jpt_utama');
            $table->string('jpt_pratama', 255)->nullable()->default('-')->after('jpt_madya');
            $table->string('administrator', 255)->nullable()->default('-')->after('jpt_pratama');
            $table->string('pengawas', 255)->nullable()->default('-')->after('administrator');
            $table->string('pelaksana', 255)->nullable()->default('-')->after('pengawas');
            $table->string('fungsional', 255)->nullable()->default('-')->after('pelaksana');
            $table->text('ikhtisar')->nullable()->after('fungsional');
            $table->text('pendidikan_formal')->nullable()->after('ikhtisar');
            $table->json('pendidikan_pelatihan')->nullable()->after('pendidikan_formal');
            $table->json('pengalaman_kerja')->nullable()->after('pendidikan_pelatihan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('uraian_tugas', function (Blueprint $table) {
            $table->dropColumn([
                'kode_jabatan',
                'jpt_utama',
                'jpt_madya',
                'jpt_pratama',
                'administrator',
                'pengawas',
                'pelaksana',
                'fungsional',
                'ikhtisar',
                'pendidikan_formal',
                'pendidikan_pelatihan',
                'pengalaman_kerja',
            ]);
        });
    }
};

