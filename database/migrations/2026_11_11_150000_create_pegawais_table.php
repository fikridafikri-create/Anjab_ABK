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
        Schema::create('pegawais', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('no_urut')->nullable();
            $table->string('nama');
            $table->string('nip', 30)->nullable()->index();
            $table->string('nik', 30)->nullable();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('pendidikan_terakhir', 50)->nullable();
            $table->string('jabatan');
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatans')->nullOnDelete();
            $table->date('tmt_gol')->nullable();
            $table->string('golongan', 20)->nullable()->index();
            $table->date('tmt_mutasi')->nullable();
            $table->string('satker')->default('Direktorat Jenderal Badan Peradilan Agama');
            $table->string('kls', 50)->default('Pusat');
            $table->string('wilayah', 100)->default('Mahkamah Agung');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pegawais');
    }
};

