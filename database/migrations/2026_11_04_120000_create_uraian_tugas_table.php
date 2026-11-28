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
        Schema::create('uraian_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jabatan_id')
                ->constrained('jabatans')
                ->onUpdate('cascade')
                ->onDelete('restrict');
            $table->smallInteger('tahun')->default(2026);
            $table->string('status', 20)->default('draft');
            $table->decimal('waktu_efektif', 10, 2)->default(1200.00);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['jabatan_id', 'tahun'], 'uraian_tugas_jabatan_tahun_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uraian_tugas');
    }
};

