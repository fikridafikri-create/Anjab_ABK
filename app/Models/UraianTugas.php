<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UraianTugas extends Model
{
    use HasFactory;

    protected $table = 'uraian_tugas';

    protected $fillable = [
        'jabatan_id',
        'tahun',
        'kode_jabatan',
        'jpt_utama',
        'jpt_madya',
        'jpt_pratama',
        'administrator',
        'pengawas',
        'pelaksana',
        'fungsional',
        'ikhtisar',
        'pendidikan_formal',
        'pendidikan_pelatihan',
        'pengalaman_kerja',
        'tanggung_jawab',
        'wewenang',
        'korelasi_jabatan',
        'lingkungan_kerja',
        'risiko_bahaya',
        'keterampilan_kerja',
        'bakat_kerja',
        'temperamen_kerja',
        'minat_kerja',
        'upaya_fisik',
        'kondisi_fisik',
        'fungsi_data',
        'fungsi_orang',
        'prestasi_kerja',
        'kelas_jabatan',
        'penutup_tempat',
        'penutup_bulan_tahun',
        'penandatangan_jabatan',
        'penandatangan_nama',
        'penandatangan_nip',
        'status',
        'waktu_efektif',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'waktu_efektif' => 'decimal:2',
        'pendidikan_pelatihan' => 'array',
        'pengalaman_kerja' => 'array',
        'tanggung_jawab' => 'array',
        'wewenang' => 'array',
        'korelasi_jabatan' => 'array',
        'lingkungan_kerja' => 'array',
        'risiko_bahaya' => 'array',
        'bakat_kerja' => 'array',
        'temperamen_kerja' => 'array',
        'minat_kerja' => 'array',
        'kondisi_fisik' => 'array',
        'fungsi_data' => 'array',
        'fungsi_orang' => 'array',
        'kelas_jabatan' => 'integer',
    ];

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function tugasPokok(): HasMany
    {
        return $this->hasMany(TugasPokok::class, 'uraian_tugas_id')->orderBy('urutan', 'asc');
    }

    public function hasilKerja(): HasMany
    {
        return $this->hasMany(HasilKerja::class, 'uraian_tugas_id')->orderBy('urutan', 'asc');
    }

    public function bahanKerja(): HasMany
    {
        return $this->hasMany(BahanKerja::class, 'uraian_tugas_id')->orderBy('urutan', 'asc');
    }

    public function perangkatKerja(): HasMany
    {
        return $this->hasMany(PerangkatKerja::class, 'uraian_tugas_id')->orderBy('urutan', 'asc');
    }

    /**
     * Accessor total beban kerja jabatan dalam jam (SK Sekma No. 415/SEK/SK/V/2019 Form D Kolom 3).
     * Akumulasi: sum(jumlah_hasil * waktu_jam).
     */
    public function getTotalBebanKerjaJamAttribute(): float
    {
        $tasks = $this->relationLoaded('tugasPokok') 
            ? $this->tugasPokok 
            : $this->tugasPokok()->get();

        if ($tasks->isEmpty()) {
            return 0.0;
        }

        $total = 0.0;
        foreach ($tasks as $task) {
            $total += ((float)$task->jumlah_hasil * (float)$task->waktu_jam);
        }

        return $total;
    }

    /**
     * Accessor total beban kerja jabatan dalam menit (SK Sekma No. 415/SEK/SK/V/2019 Form C Kolom 3).
     */
    public function getTotalBebanKerjaMenitAttribute(): float
    {
        return $this->total_beban_kerja_jam * 60;
    }

    /**
     * Accessor total kebutuhan pegawai (Form D Kolom 4).
     * Rumus: Total Beban Kerja (Jam) / WKE per tahun (1.300 Jam).
     */
    public function getTotalKebutuhanAttribute(): float
    {
        $waktuEfektif = (float)($this->waktu_efektif ?: config('uraian_tugas.waktu_efektif_default', 1300));
        if ($waktuEfektif <= 0) {
            $waktuEfektif = 1300.0;
        }

        return $this->total_beban_kerja_jam / $waktuEfektif;
    }

    /**
     * Accessor total kebutuhan pegawai yang sudah dibulatkan 2 desimal (sesuai format tampilan).
     */
    public function getTotalKebutuhanRoundedAttribute(): float
    {
        return round($this->total_kebutuhan, 2);
    }

    /**
     * Accessor jumlah pegawai (dihitung dari total kebutuhan yang sudah dibulatkan 2 desimal).
     * Jabatan Struktural (Pimpinan) dikunci tepat 1 orang sesuai struktur organisasi.
     */
    public function getJumlahPegawaiAttribute(): int
    {
        if ($this->jabatan && $this->jabatan->kategori === 'Struktural') {
            return $this->total_beban_kerja_jam > 0 ? 1 : 0;
        }

        $totalRounded2 = round($this->total_kebutuhan, 2);
        return (int)round($totalRounded2, 0, PHP_ROUND_HALF_UP);
    }

    /**
     * Cek apakah seluruh tugas pokok memiliki jumlah_hasil atau waktu_jam bernilai 0 (belum diisi).
     */
    public function getSemuaAngkaNolAttribute(): bool
    {
        $tasks = $this->relationLoaded('tugasPokok') 
            ? $this->tugasPokok 
            : $this->tugasPokok()->get();

        if ($tasks->isEmpty()) {
            return true;
        }

        foreach ($tasks as $task) {
            if ((float)$task->jumlah_hasil > 0 && (float)$task->waktu_jam > 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * Daftar nomor bagian (1 - 11) yang belum terisi pada dokumen uraian tugas ini.
     * Bagian 8: minimal 1 bahan kerja.
     * Bagian 9: minimal 1 perangkat kerja.
     * Bagian 10: minimal 1 tanggung jawab.
     * Bagian 11: minimal 1 wewenang.
     *
     * @return int[]
     */
    public function getMissingSectionsAttribute(): array
    {
        $missing = [];

        // Bagian 1 & 3: Informasi Jabatan & Unit Kerja / Hierarki (minimal satu tingkatan terisi)
        $hierarkiKosong = (
            (!$this->jpt_pratama || $this->jpt_pratama === '-') &&
            (!$this->administrator || $this->administrator === '-') &&
            (!$this->pengawas || $this->pengawas === '-') &&
            (!$this->pelaksana || $this->pelaksana === '-') &&
            (!$this->fungsional || $this->fungsional === '-')
        );
        if ($hierarkiKosong) {
            $missing[] = 1;
            $missing[] = 3;
        }

        // Bagian 2: Kode Jabatan (hanya jika jabatan Struktural belum memiliki kode resmi)
        if ($this->jabatan && $this->jabatan->kategori === 'Struktural' && (empty($this->kode_jabatan) || $this->kode_jabatan === '-')) {
            $missing[] = 2;
        }

        // Bagian 4: Ikhtisar Jabatan
        if (empty(trim((string)($this->ikhtisar ?? '')))) {
            $missing[] = 4;
        }

        // Bagian 5: Kualifikasi Jabatan
        if (empty(trim((string)($this->pendidikan_formal ?? '')))) {
            $missing[] = 5;
        }

        // Bagian 6: Tugas Pokok
        $tasksCount = $this->relationLoaded('tugasPokok') 
            ? $this->tugasPokok->count() 
            : $this->tugasPokok()->count();
        if ($tasksCount === 0) {
            $missing[] = 6;
        }

        // Bagian 7: Hasil Kerja
        $hkCount = $this->relationLoaded('hasilKerja')
            ? $this->hasilKerja->count()
            : $this->hasilKerja()->count();
        if ($hkCount === 0) {
            $missing[] = 7;
        }

        // Bagian 8: Bahan Kerja (minimal 1 bahan kerja)
        $bkCount = $this->relationLoaded('bahanKerja')
            ? $this->bahanKerja->count()
            : $this->bahanKerja()->count();
        if ($bkCount === 0) {
            $missing[] = 8;
        }

        // Bagian 9: Perangkat Kerja (minimal 1 perangkat kerja)
        $pkCount = $this->relationLoaded('perangkatKerja')
            ? $this->perangkatKerja->count()
            : $this->perangkatKerja()->count();
        if ($pkCount === 0) {
            $missing[] = 9;
        }

        // Bagian 10: Tanggung Jawab (minimal 1 tanggung jawab)
        $tj = is_array($this->tanggung_jawab) 
            ? array_filter($this->tanggung_jawab, fn($x) => trim((string)$x) !== '') 
            : [];
        if (empty($tj)) {
            $missing[] = 10;
        }

        // Bagian 11: Wewenang (minimal 1 wewenang)
        $ww = is_array($this->wewenang) 
            ? array_filter($this->wewenang, fn($x) => trim((string)$x) !== '') 
            : [];
        if (empty($ww)) {
            $missing[] = 11;
        }

        return $missing;
    }

    /**
     * Label penanda bagian yang belum diisi (misal: "Bagian 1-5 dan 7-11 belum diisi" atau "Bagian 8-11 belum diisi").
     * Menggabungkan bagian yang belum diisi menjadi rentang bila berdekatan.
     * Mengembalikan null jika seluruh bagian telah terisi lengkap.
     */
    public function getBagianLainBelumDiisiLabelAttribute(): ?string
    {
        $numbers = $this->missing_sections;
        if (empty($numbers)) {
            return null;
        }

        sort($numbers);
        $numbers = array_values(array_unique($numbers));

        $ranges = [];
        $start = $numbers[0];
        $prev = $numbers[0];

        for ($i = 1; $i < count($numbers); $i++) {
            if ($numbers[$i] === $prev + 1) {
                $prev = $numbers[$i];
            } else {
                $ranges[] = ($start === $prev) ? (string)$start : "{$start}-{$prev}";
                $start = $numbers[$i];
                $prev = $numbers[$i];
            }
        }
        $ranges[] = ($start === $prev) ? (string)$start : "{$start}-{$prev}";

        if (count($ranges) === 1) {
            return "Bagian {$ranges[0]} belum diisi";
        }
        if (count($ranges) === 2) {
            return "Bagian {$ranges[0]} dan {$ranges[1]} belum diisi";
        }
        $last = array_pop($ranges);
        return "Bagian " . implode(', ', $ranges) . ", dan {$last} belum diisi";
    }

    /**
     * Cek apakah ada bagian formulir yang belum diisi.
     */
    public function getBagianLainBelumDiisiAttribute(): bool
    {
        return !empty($this->missing_sections);
    }

    /**
     * Accessor tampilan ringkas kebutuhan pegawai.
     * Contoh: "1,48 → 1 Orang", "Belum dihitung" jika seluruh angka masih 0, atau "-" jika belum ada tugas pokok.
     */
    public function getFormattedKebutuhanAttribute(): string
    {
        $tasksCount = $this->relationLoaded('tugasPokok') 
            ? $this->tugasPokok->count() 
            : $this->tugasPokok()->count();

        if ($tasksCount === 0) {
            return '-';
        }

        if ($this->semua_angka_nol) {
            return 'Belum dihitung';
        }

        $totalRounded2 = round($this->total_kebutuhan, 2);
        $totalFormatted = number_format($totalRounded2, 2, ',', '.');
        $pegawai = $this->jumlah_pegawai;

        return "{$totalFormatted} → {$pegawai} Orang";
    }
}

