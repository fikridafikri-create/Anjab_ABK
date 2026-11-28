<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawais';

    protected $fillable = [
        'no_urut',
        'nama',
        'nip',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'pendidikan_terakhir',
        'jabatan',
        'jabatan_id',
        'tmt_gol',
        'golongan',
        'tmt_mutasi',
        'satker',
        'kls',
        'wilayah',
        'keterangan',
    ];

    protected $casts = [
        'no_urut' => 'integer',
        'tanggal_lahir' => 'date',
        'tmt_gol' => 'date',
        'tmt_mutasi' => 'date',
    ];

    /**
     * Relasi ke Jabatan (jika terhubung)
     */
    public function jabatanRelasi(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    /**
     * Label Jenis Kelamin L/P
     */
    public function getJenisKelaminLabelAttribute(): string
    {
        return match (strtoupper($this->jenis_kelamin ?? '')) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };
    }

    /**
     * Format NIP baku ASN: YYYYMMDD YYYYMM D NNN
     */
    public function getFormattedNipAttribute(): string
    {
        $clean = preg_replace('/\s+/', '', $this->nip ?? '');
        if (strlen($clean) === 18) {
            return substr($clean, 0, 8) . ' ' . substr($clean, 8, 6) . ' ' . substr($clean, 14, 1) . ' ' . substr($clean, 15, 3);
        }
        return $clean ?: '-';
    }

    /**
     * Hitung perkiraan Usia berdasarkan tanggal lahir
     */
    public function getUsiaAttribute(): ?int
    {
        if (!$this->tanggal_lahir) {
            return null;
        }
        return Carbon::parse($this->tanggal_lahir)->age;
    }

    /**
     * Label Pangkat berdasarkan Golongan Ruang
     */
    public function getNamaPangkatAttribute(): string
    {
        $gol = trim($this->golongan ?? '');
        return match ($gol) {
            'IV/e' => 'Pembina Utama (IV/e)',
            'IV/d' => 'Pembina Utama Madya (IV/d)',
            'IV/c' => 'Pembina Utama Muda (IV/c)',
            'IV/b' => 'Pembina Tingkat I (IV/b)',
            'IV/a' => 'Pembina (IV/a)',
            'III/d' => 'Penata Tingkat I (III/d)',
            'III/c' => 'Penata (III/c)',
            'III/b' => 'Penata Muda Tingkat I (III/b)',
            'III/a' => 'Penata Muda (III/a)',
            'II/d'  => 'Pengatur Tingkat I (II/d)',
            'II/c'  => 'Pengatur (II/c)',
            'II/b'  => 'Pengatur Muda Tingkat I (II/b)',
            'II/a'  => 'Pengatur Muda (II/a)',
            'IX'    => 'Golongan IX (PPPK Ahli)',
            'VII'   => 'Golongan VII (PPPK Terampil)',
            'V'     => 'Golongan V (PPPK Pelaksana)',
            'I'     => 'Golongan I (Juru)',
            default => $gol ?: '-',
        };
    }

    /**
     * Scope Filter Pencarian
     */
    public function scopeSearch($query, ?string $keyword)
    {
        if (empty($keyword)) {
            return $query;
        }

        $term = trim($keyword);
        return $query->where(function ($q) use ($term) {
            $q->where('nama', 'like', "%{$term}%")
              ->orWhere('nip', 'like', "%{$term}%")
              ->orWhere('nik', 'like', "%{$term}%")
              ->orWhere('jabatan', 'like', "%{$term}%")
              ->orWhere('tempat_lahir', 'like', "%{$term}%")
              ->orWhere('golongan', 'like', "%{$term}%");
        });
    }

    /**
     * Scope Filter Golongan
     */
    public function scopeFilterGolongan($query, ?string $golongan)
    {
        if (empty($golongan) || $golongan === 'all') {
            return $query;
        }

        if ($golongan === 'IV') {
            return $query->where('golongan', 'like', 'IV/%');
        }

        if ($golongan === 'III') {
            return $query->where('golongan', 'like', 'III/%');
        }

        if ($golongan === 'PPPK') {
            return $query->whereIn('golongan', ['IX', 'VII', 'V']);
        }

        return $query->where('golongan', $golongan);
    }

    /**
     * Scope Filter Pendidikan
     */
    public function scopeFilterPendidikan($query, ?string $pendidikan)
    {
        if (empty($pendidikan) || $pendidikan === 'all') {
            return $query;
        }

        return $query->where('pendidikan_terakhir', $pendidikan);
    }

    /**
     * Scope Filter Jenis Kelamin
     */
    public function scopeFilterJenisKelamin($query, ?string $jk)
    {
        if (empty($jk) || $jk === 'all') {
            return $query;
        }

        return $query->where('jenis_kelamin', strtoupper($jk));
    }
}

