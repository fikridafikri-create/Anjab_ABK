<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    use HasFactory;

    protected $table = 'jabatans';

    protected $fillable = [
        // Relasi & Kolom Baru
        'unit_id',
        'nama_jabatan',
        'kategori',
        'is_active',
        'urutan',

        // Kolom Transisi & Kompatibilitas Legacy
        'division_id',
        'division_name',
        'bagian_nama',
        'sub_unit_nama',
        'jabatan',
        'kode_jabatan',
        'unit_kerja',
        'tahun',
        'kls',
        'bezetting',
        'kebutuhan',
        'selisih',
        'status',
        'unit_path',
        'keterangan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
        'tahun' => 'integer',
        'kls' => 'integer',
    ];

    /**
     * Relasi ke Unit organisasi
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * Relasi ke seluruh Pegawai yang memangku jabatan ini (Data Pegawai Excel)
     */
    public function pegawais(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'jabatan_id')->orderBy('no_urut', 'asc');
    }

    /**
     * Relasi ke Pegawai utama pemangku jabatan ini
     */
    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class, 'jabatan_id')->orderBy('no_urut', 'asc');
    }

    /**
     * Relasi ke Uraian Tugas aktif (tahun default dari config)
     */
    public function uraianTugas(): HasOne
    {
        $tahun = config('uraian_tugas.tahun_default', 2026);
        return $this->hasOne(UraianTugas::class, 'jabatan_id')->where('tahun', $tahun);
    }

    /**
     * Relasi ke seluruh riwayat Uraian Tugas
     */
    public function semuaUraianTugas(): HasMany
    {
        return $this->hasMany(UraianTugas::class, 'jabatan_id');
    }

    /**
     * Scope untuk menyaring jabatan berdasarkan kode Satker (unit tipe divisi).
     * Bekerja murni lewat hierarki tabel units (bebas ketergantungan kolom legacy).
     */
    public function scopeDiSatker($query, string $kodeSatker)
    {
        $satkerUnit = Unit::where('tipe', 'divisi')->where('kode', strtolower($kodeSatker))->first();
        if (!$satkerUnit) {
            return $query->whereRaw('0 = 1');
        }

        $unitIds = Unit::where('id', $satkerUnit->id)
            ->orWhere('parent_id', $satkerUnit->id)
            ->orWhereIn('parent_id', function ($q) use ($satkerUnit) {
                $q->select('id')->from('units')->where('parent_id', $satkerUnit->id);
            })
            ->pluck('id');

        return $query->whereIn('unit_id', $unitIds);
    }

    /**
     * Accessor Satker (Unit bertipe divisi dari rantai relasi parent)
     */
    public function getSatkerAttribute(): ?Unit
    {
        return $this->divisi;
    }

    /**
     * Accessor nama Satker resmi
     */
    public function getSatkerNamaAttribute(): string
    {
        return $this->satker?->nama ?? $this->division_name ?? '-';
    }

    /**
     * Accessor divisi (Unit ber-tipe divisi dari rantai relasi induk)
     */
    public function getDivisiAttribute(): ?Unit
    {
        if (!$this->unit) {
            return null;
        }

        $current = $this->unit;
        while ($current) {
            if ($current->tipe === 'divisi' || $current->parent_id === null) {
                return $current;
            }
            $current = $current->parent;
        }

        return null;
    }

    /**
     * Accessor bagian / subdirektorat dari rantai relasi induk
     */
    public function getBagianAttribute(): ?Unit
    {
        if (!$this->unit) {
            return null;
        }

        $current = $this->unit;
        while ($current) {
            if (in_array($current->tipe, ['bagian', 'subdirektorat'])) {
                return $current;
            }
            $current = $current->parent;
        }

        return null;
    }

    /**
     * Accessor subbagian / seksi dari rantai relasi
     */
    public function getSubbagianAttribute(): ?Unit
    {
        if (!$this->unit) {
            return null;
        }

        if (in_array($this->unit->tipe, ['subbagian', 'seksi'])) {
            return $this->unit;
        }

        return null;
    }

    /**
     * Kompatibilitas nama_jabatan & jabatan
     */
    public function getNamaJabatanAttribute($value): ?string
    {
        return $value ?: ($this->attributes['jabatan'] ?? null);
    }

    public function getJabatanAttribute($value): ?string
    {
        return $value ?: ($this->attributes['nama_jabatan'] ?? null);
    }

    /**
     * Kategori jabatan
     */
    public function getKategoriAttribute($value): string
    {
        if (!empty($value)) {
            return ucfirst(strtolower($value));
        }

        return self::determineKategori($this->nama_jabatan ?? $this->jabatan);
    }

    /**
     * Tentukan kategori jabatan otomatis jika data kosong
     */
    public static function determineKategori(?string $jabatan): string
    {
        $nama = trim($jabatan ?? '');
        if (preg_match('/^(Kepala|Ketua|Direktur|Sekretaris)/i', $nama)) {
            return 'Struktural';
        }
        if (preg_match('/(Ahli\s+(Pertama|Muda|Madya|Utama)|Terampil|Mahir|Penyelia)/i', $nama)) {
            return 'Fungsional';
        }
        return 'Pelaksana';
    }

    /**
     * Status Keaktifan Jabatan: Aktif / Tidak Aktif
     */
    public function getStatusLabelAttribute(): string
    {
        $active = $this->is_active ?? ($this->status !== 'tidak_aktif');
        return $active ? 'Aktif' : 'Tidak Aktif';
    }

    public function getStatusColorAttribute(): string
    {
        $active = $this->is_active ?? ($this->status !== 'tidak_aktif');
        return $active ? 'emerald' : 'slate';
    }

    /**
     * =========================================================================
     * PERHITUNGAN ABK SESUAI KEPUTUSAN SEKRETARIS MA-RI NO. 415/SEK/SK/V/2019
     * =========================================================================
     */

    /**
     * Form D Kolom 3: Jumlah Beban Kerja Jabatan (Jam).
     */
    public function getBebanKerjaJamAttribute(): float
    {
        if ($this->relationLoaded('uraianTugas') && $this->uraianTugas) {
            return $this->uraianTugas->total_beban_kerja_jam;
        }

        $ut = $this->uraianTugas()->with('tugasPokok')->first();
        return $ut ? $ut->total_beban_kerja_jam : 0.0;
    }

    /**
     * Waktu Kerja Efektif (WKE) tahunan jabatan dalam satuan jam.
     */
    public function getEffectiveWkeAttribute(): float
    {
        $ut = $this->relationLoaded('uraianTugas') ? $this->uraianTugas : null;
        if ($ut && (float)$ut->waktu_efektif > 0) {
            return (float)$ut->waktu_efektif;
        }

        $wke = (float)config('uraian_tugas.waktu_efektif_default', 1300);
        return $wke > 0 ? $wke : 1300.0;
    }

    /**
     * Form D Kolom 4: Kebutuhan Pegawai Murni (Desimal).
     * Rumus: Beban Kerja (Jam) / WKE Tahunan (1.300 Jam).
     */
    public function getKebutuhanFloatAttribute(): float
    {
        $wke = $this->effective_wke;
        return $wke > 0 ? ($this->beban_kerja_jam / $wke) : 0.0;
    }

    /**
     * Form D Kolom 4: Kebutuhan Pegawai Dibulatkan (Integer).
     * Jabatan Struktural (Pimpinan) dikunci tepat 1 orang sesuai struktur organisasi.
     */
    public function getKebutuhanPegawaiAttribute(): int
    {
        if ($this->kategori === 'Struktural') {
            return $this->beban_kerja_jam > 0 ? 1 : 0;
        }

        $floatVal = round($this->kebutuhan_float, 2);
        return (int)round($floatVal, 0, PHP_ROUND_HALF_UP);
    }

    /**
     * Form D Kolom 5: Jumlah Pegawai Yang Ada (Bezetting).
     */
    public function getBezettingPegawaiAttribute(): int
    {
        return (int)($this->attributes['bezetting'] ?? 0);
    }

    /**
     * Form D Kolom 6: Lebih / Kurang (+/-).
     * Rumus: Kolom (5) - Kolom (4).
     */
    public function getSelisihPegawaiAttribute(): int
    {
        return $this->bezetting_pegawai - $this->kebutuhan_pegawai;
    }

    /**
     * Form D Kolom 7: Efektivitas dan Efisiensi Jabatan (EJ).
     * Rumus: Beban Kerja Jabatan / (Bezetting * WKE Tahunan).
     */
    public function getEjAttribute(): ?float
    {
        $bezetting = $this->bezetting_pegawai;
        if ($bezetting <= 0) {
            return null;
        }

        $wke = $this->effective_wke;
        return round($this->beban_kerja_jam / ($bezetting * $wke), 2);
    }

    /**
     * Form D Kolom 8: Prestasi Kerja Jabatan (PJ).
     * Skala SK Sekma No. 415/SEK/SK/V/2019:
     * - EJ > 1.00: A (Sangat Baik)
     * - 0.90 <= EJ <= 1.00: B (Baik)
     * - 0.70 <= EJ <= 0.89: C (Cukup)
     * - 0.50 <= EJ <= 0.69: D (Sedang)
     * - EJ < 0.50: E (Kurang)
     */
    public function getPjAttribute(): string
    {
        $ej = $this->ej;
        if ($ej === null) {
            return '-';
        }

        if ($ej > 1.00) {
            return 'A';
        } elseif ($ej >= 0.90) {
            return 'B';
        } elseif ($ej >= 0.70) {
            return 'C';
        } elseif ($ej >= 0.50) {
            return 'D';
        } else {
            return 'E';
        }
    }

    /**
     * Label Deskripsi Prestasi Kerja Jabatan (PJ).
     */
    public function getPjLabelAttribute(): string
    {
        return match ($this->pj) {
            'A' => 'Sangat Baik',
            'B' => 'Baik',
            'C' => 'Cukup',
            'D' => 'Sedang',
            'E' => 'Kurang',
            default => 'Belum Ada Pemangku',
        };
    }

    /**
     * Badge CSS untuk Prestasi Kerja Jabatan.
     */
    public function getPjBadgeClassAttribute(): string
    {
        return match ($this->pj) {
            'A' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'B' => 'bg-blue-100 text-blue-800 border-blue-300',
            'C' => 'bg-amber-100 text-amber-800 border-amber-300',
            'D' => 'bg-orange-100 text-orange-800 border-orange-300',
            'E' => 'bg-rose-100 text-rose-800 border-rose-300',
            default => 'bg-slate-100 text-slate-600 border-slate-300',
        };
    }

    /**
     * Form D Kolom 9: Keterangan Status Formasi.
     */
    public function getKeteranganAbkAttribute(): string
    {
        if ($this->bezetting_pegawai === 0) {
            return 'Formasi Belum Terisi (Lowong)';
        }

        $selisih = $this->selisih_pegawai;
        if ($selisih < 0) {
            $kurang = abs($selisih);
            return "Kurang {$kurang} Orang";
        } elseif ($selisih > 0) {
            return "Lebih {$selisih} Orang";
        } else {
            return 'Sesuai Kebutuhan';
        }
    }
}
