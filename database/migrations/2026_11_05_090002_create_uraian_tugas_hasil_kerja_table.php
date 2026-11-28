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
        Schema::create('uraian_tugas_hasil_kerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uraian_tugas_id')
                ->constrained('uraian_tugas')
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->text('hasil_kerja');
            $table->string('satuan_hasil', 100)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uraian_tugas_hasil_kerja');
    }
};

