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
        Schema::table('jabatans', function (Blueprint $table) {
            if (!Schema::hasColumn('jabatans', 'unit_id')) {
                $table->foreignId('unit_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('units')
                    ->restrictOnDelete();
            }

            if (!Schema::hasColumn('jabatans', 'nama_jabatan')) {
                $table->string('nama_jabatan')->nullable()->after('unit_id');
            }

            if (!Schema::hasColumn('jabatans', 'kategori')) {
                $table->string('kategori', 50)->default('Fungsional')->after('nama_jabatan');
            }

            if (!Schema::hasColumn('jabatans', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('kategori');
            }

            if (!Schema::hasColumn('jabatans', 'urutan')) {
                $table->integer('urutan')->default(0)->after('is_active');
            }
        });

        // Backfill data jika ada record yang belum punya nama_jabatan atau is_active
        if (Schema::hasColumn('jabatans', 'jabatan') && Schema::hasColumn('jabatans', 'nama_jabatan')) {
            DB::table('jabatans')->whereNull('nama_jabatan')->orWhere('nama_jabatan', '')->update([
                'nama_jabatan' => DB::raw('jabatan')
            ]);
        }

        if (Schema::hasColumn('jabatans', 'status') && Schema::hasColumn('jabatans', 'is_active')) {
            DB::table('jabatans')->where('status', 'aktif')->update(['is_active' => true]);
            DB::table('jabatans')->where('status', '!=', 'aktif')->update(['is_active' => false]);
        }

        // Pastikan kolom kategori menggunakan string dengan huruf kapital di awal
        if (Schema::hasColumn('jabatans', 'kategori')) {
            DB::table('jabatans')->whereRaw("LOWER(kategori) = 'struktural'")->update(['kategori' => 'Struktural']);
            DB::table('jabatans')->whereRaw("LOWER(kategori) = 'fungsional'")->update(['kategori' => 'Fungsional']);
            DB::table('jabatans')->whereRaw("LOWER(kategori) = 'pelaksana'")->update(['kategori' => 'Pelaksana']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jabatans', function (Blueprint $table) {
            if (Schema::hasColumn('jabatans', 'unit_id')) {
                $table->dropForeign(['unit_id']);
                $table->dropColumn('unit_id');
            }

            $columnsToDrop = [];
            foreach (['nama_jabatan', 'is_active', 'urutan'] as $col) {
                if (Schema::hasColumn('jabatans', $col)) {
                    $columnsToDrop[] = $col;
                }
            }

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};

