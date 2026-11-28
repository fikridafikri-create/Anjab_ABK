<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PerangkatKerja extends Model
{
    use HasFactory;

    /**
     * Nama tabel eksplisit sesuai skema basis data.
     *
     * @var string
     */
    protected $table = 'uraian_tugas_perangkat_kerja';

    /**
     * Atribut yang dapat diisi secara massal (mass assignable).
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uraian_tugas_id',
        'urutan',
        'nama',
        'penggunaan',
        'semua_tugas',
    ];

    /**
     * Konversi tipe data bawaan.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'semua_tugas' => 'boolean',
        'urutan' => 'integer',
    ];

    /**
     * Relasi ke dokumen induk Uraian Tugas.
     */
    public function uraianTugas(): BelongsTo
    {
        return $this->belongsTo(UraianTugas::class, 'uraian_tugas_id');
    }

    /**
     * Relasi many-to-many ke Tugas Pokok yang diacu.
     */
    public function tugasPokok(): BelongsToMany
    {
        return $this->belongsToMany(
            TugasPokok::class,
            'uraian_tugas_perangkat_kerja_tugas',
            'perangkat_kerja_id',
            'tugas_pokok_id'
        )->orderBy('urutan');
    }
}

