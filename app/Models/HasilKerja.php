<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilKerja extends Model
{
    use HasFactory;

    protected $table = 'uraian_tugas_hasil_kerja';

    protected $fillable = [
        'uraian_tugas_id',
        'urutan',
        'hasil_kerja',
        'satuan_hasil',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function uraianTugas(): BelongsTo
    {
        return $this->belongsTo(UraianTugas::class, 'uraian_tugas_id');
    }
}

