<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    use HasFactory;

    protected $table = 'units';

    protected $fillable = [
        'parent_id',
        'tipe',
        'kode',
        'nama',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    /**
     * Relasi ke unit induk (parent)
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'parent_id');
    }

    /**
     * Relasi ke unit turunan (children)
     */
    public function children(): HasMany
    {
        return $this->hasMany(Unit::class, 'parent_id')->orderBy('urutan', 'asc');
    }

    /**
     * Relasi ke jabatan yang bernaung langsung di unit ini
     */
    public function jabatans(): HasMany
    {
        return $this->hasMany(Jabatan::class, 'unit_id')->orderBy('urutan', 'asc');
    }

    /**
     * Accessor path hierarki lengkap: Divisi > Bagian > Seksi
     */
    public function getPathAttribute(): string
    {
        $segments = [];
        $current = $this;

        while ($current) {
            array_unshift($segments, $current->nama);
            $current = $current->parent;
        }

        return implode(' > ', $segments);
    }
}

