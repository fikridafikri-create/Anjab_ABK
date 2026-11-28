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
        Schema::create('uraian_tugas_tugas_pokok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uraian_tugas_id')
                ->constrained('uraian_tugas')
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->text('uraian');
            $table->string('hasil_kerja', 255)->nullable();
            $table->string('satuan_hasil', 100)->nullable();
            $table->decimal('jumlah_hasil', 12, 2)->default(0.00);
            $table->decimal('waktu_jam', 10, 2)->default(0.00);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uraian_tugas_tugas_pokok');
    }
};

