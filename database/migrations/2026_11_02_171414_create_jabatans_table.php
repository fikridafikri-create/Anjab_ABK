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
        Schema::create('jabatans', function (Blueprint $table) {
            $table->id();
            $table->string('division_id', 50);
            $table->string('division_name', 150);
            $table->string('bagian_nama', 150);
            $table->string('sub_unit_nama', 150);
            $table->string('jabatan');
            $table->integer('kls')->default(0);
            $table->integer('bezetting')->default(0);
            $table->integer('kebutuhan')->default(0);
            $table->integer('selisih')->default(0);
            $table->string('unit_path')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jabatans');
    }
};
