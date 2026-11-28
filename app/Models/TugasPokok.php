<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TugasPokok extends Model
{
    use HasFactory;

    protected $table = 'uraian_tugas_tugas_pokok';

    protected $fillable = [
        'uraian_tugas_id',
        'urutan',
        'kelompok',
        'uraian',
        'hasil_kerja',
        'satuan_hasil',
        'jumlah_hasil',
        'waktu_jam',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'jumlah_hasil' => 'decimal:2',
        'waktu_jam' => 'decimal:2',
    ];

    public function uraianTugas(): BelongsTo
    {
        return $this->belongsTo(UraianTugas::class, 'uraian_tugas_id');
    }

    public function bahanKerja()
    {
        return $this->belongsToMany(
            BahanKerja::class,
            'uraian_tugas_bahan_kerja_tugas',
            'tugas_pokok_id',
            'bahan_kerja_id'
        );
    }

    public function perangkatKerja()
    {
        return $this->belongsToMany(
            PerangkatKerja::class,
            'uraian_tugas_perangkat_kerja_tugas',
            'tugas_pokok_id',
            'perangkat_kerja_id'
        );
    }

    /**
     * Hitung kebutuhan pegawai untuk 1 baris tugas pokok.
     * Rumus: (jumlah_hasil * waktu_jam) / waktu_efektif (SK Sekma No. 415/SEK/SK/V/2019: 1.200 Jam).
     * Jika waktu_efektif <= 0, kembalikan 0.0 (tidak membagi nol).
     */
    public function getKebutuhanAttribute(): float
    {
        $waktuEfektif = (float)($this->uraianTugas?->waktu_efektif ?? config('uraian_tugas.waktu_efektif_default', 1200));
        if ($waktuEfektif <= 0) {
            return 0.0;
        }

        $jumlahHasil = (float)$this->jumlah_hasil;
        $waktuJam = (float)$this->waktu_jam;

        return ($jumlahHasil * $waktuJam) / $waktuEfektif;
    }
}

