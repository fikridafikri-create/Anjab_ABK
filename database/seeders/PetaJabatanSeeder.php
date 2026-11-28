<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class PetaJabatanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jsonPath = database_path('data/peta_jabatan_bersih.json');

        if (!File::exists($jsonPath)) {
            $this->command->error("File data tidak ditemukan di: {$jsonPath}");
            $this->command->warn("Silakan letakkan file peta_jabatan_bersih.json di folder database/data/ lalu jalankan seeder kembali.");
            return;
        }

        $raw = File::get($jsonPath);
        $data = json_decode($raw, true);

        if (!$data) {
            $this->command->error("Format JSON tidak valid pada: {$jsonPath}");
            return;
        }

        $divisions = $data['divisions'] ?? $data;
        $divisiUrutan = 0;
        $jabatanGlobalIndex = 1;

        $stats = [
            'total' => 0,
            'struktural' => 0,
            'fungsional' => 0,
            'pelaksana' => 0,
            'per_divisi' => [],
        ];

        foreach ($divisions as $key => $divData) {
            $divisiUrutan++;
            $kodeDivisi = is_string($key) && !is_numeric($key) ? strtolower($key) : ($divData['kode'] ?? $divData['id'] ?? 'divisi_' . $divisiUrutan);
            $namaDivisi = $divData['nama'] ?? ucfirst($kodeDivisi);

            $stats['per_divisi'][$kodeDivisi] = 0;

            // 1. Buat / Update Unit Divisi (Top-level, parent_id = null)
            $divUnit = Unit::updateOrCreate(
                ['kode' => $kodeDivisi],
                [
                    'parent_id' => null,
                    'tipe' => 'divisi',
                    'nama' => $namaDivisi,
                    'urutan' => $divisiUrutan,
                ]
            );

            // Jabatan langsung di level Divisi (jika ada)
            if (!empty($divData['jabatan']) && is_array($divData['jabatan'])) {
                foreach ($divData['jabatan'] as $jIdx => $j) {
                    $this->importJabatan(
                        $j,
                        $divUnit,
                        $jIdx + 1,
                        $jabatanGlobalIndex++,
                        $kodeDivisi,
                        $namaDivisi,
                        null,
                        null,
                        $stats
                    );
                }
            }

            // 2. Units di bawah Divisi (Bagian / Subdirektorat)
            $units = $divData['units'] ?? [];
            $unitUrutan = 0;

            foreach ($units as $uData) {
                $unitUrutan++;
                $namaUnit = $uData['nama'] ?? '';
                $tipeUnit = $this->determineType($namaUnit, $uData['tipe'] ?? null, 'bagian');

                $unitModel = Unit::updateOrCreate(
                    [
                        'parent_id' => $divUnit->id,
                        'nama' => $namaUnit,
                    ],
                    [
                        'tipe' => $tipeUnit,
                        'urutan' => $unitUrutan,
                        'kode' => null,
                    ]
                );

                // Jabatan langsung di level Bagian/Subdit (misal: Kepala Bagian / Kasubdit)
                if (!empty($uData['jabatan']) && is_array($uData['jabatan'])) {
                    foreach ($uData['jabatan'] as $jIdx => $j) {
                        $this->importJabatan(
                            $j,
                            $unitModel,
                            $jIdx + 1,
                            $jabatanGlobalIndex++,
                            $kodeDivisi,
                            $namaDivisi,
                            $namaUnit,
                            null,
                            $stats
                        );
                    }
                }

                // 3. Sub Units di bawah Unit (Subbagian / Seksi)
                $subUnits = $uData['sub_units'] ?? [];
                $subUrutan = 0;

                foreach ($subUnits as $subData) {
                    $subUrutan++;
                    $namaSub = $subData['nama'] ?? '';
                    $tipeSub = $this->determineType($namaSub, $subData['tipe'] ?? null, 'subbagian');

                    $subModel = Unit::updateOrCreate(
                        [
                            'parent_id' => $unitModel->id,
                            'nama' => $namaSub,
                        ],
                        [
                            'tipe' => $tipeSub,
                            'urutan' => $subUrutan,
                            'kode' => null,
                        ]
                    );

                    // Jabatan di level Sub Unit
                    $jabatans = $subData['jabatan'] ?? [];
                    foreach ($jabatans as $jIdx => $j) {
                        $this->importJabatan(
                            $j,
                            $subModel,
                            $jIdx + 1,
                            $jabatanGlobalIndex++,
                            $kodeDivisi,
                            $namaDivisi,
                            $namaUnit,
                            $namaSub,
                            $stats
                        );
                    }
                }
            }
        }

        $this->command->info("Impor Peta Jabatan Selesai!");
        $this->command->info("Total Jabatan Terimpor: {$stats['total']}");
        $this->command->info(" - Struktural: {$stats['struktural']}");
        $this->command->info(" - Fungsional: {$stats['fungsional']}");
        $this->command->info(" - Pelaksana: {$stats['pelaksana']}");
        foreach ($stats['per_divisi'] as $div => $cnt) {
            $this->command->info(" - {$div}: {$cnt}");
        }
    }

    /**
     * Helper untuk membuat atau memperbarui record Jabatan
     */
    private function importJabatan(
        $jData,
        Unit $unit,
        int $urutan,
        int $globalIdx,
        string $kodeDivisi,
        string $namaDivisi,
        ?string $namaBagian,
        ?string $namaSubUnit,
        array &$stats
    ): void {
        $namaJabatan = is_array($jData) ? ($jData['nama'] ?? $jData['nama_jabatan'] ?? $jData['jabatan'] ?? '') : (string)$jData;
        $namaJabatan = trim($namaJabatan);
        if ($namaJabatan === '') {
            return;
        }

        $kategoriRaw = is_array($jData) ? ($jData['kategori'] ?? '') : '';
        if ($kategoriRaw !== '') {
            $kategori = ucfirst(strtolower($kategoriRaw));
        } else {
            $kategori = Jabatan::determineKategori($namaJabatan);
        }

        $kodeJabatan = null; // Jangan membuat kode dummy JAB-xxx jika tidak ada kode resmi
        $kls = is_array($jData) ? ($jData['kls'] ?? 0) : 0;

        $pathArr = array_filter([$namaDivisi, $namaBagian, $namaSubUnit]);
        $unitPath = implode(' > ', $pathArr);
        $unitKerja = $namaBagian ?: ($namaSubUnit ?: $namaDivisi);

        Jabatan::updateOrCreate(
            [
                'unit_id' => $unit->id,
                'nama_jabatan' => $namaJabatan,
            ],
            [
                'jabatan' => $namaJabatan,
                'kode_jabatan' => $kodeJabatan,
                'kategori' => $kategori,
                'is_active' => true,
                'status' => 'aktif',
                'urutan' => $urutan,
                'tahun' => 2026,
                'kls' => $kls,
                'division_id' => $kodeDivisi,
                'division_name' => $namaDivisi,
                'bagian_nama' => $namaBagian ?: '',
                'sub_unit_nama' => $namaSubUnit ?: '',
                'unit_kerja' => $unitKerja,
                'unit_path' => $unitPath,
            ]
        );

        $stats['total']++;
        $katLower = strtolower($kategori);
        if (isset($stats[$katLower])) {
            $stats[$katLower]++;
        }
        if (isset($stats['per_divisi'][$kodeDivisi])) {
            $stats['per_divisi'][$kodeDivisi]++;
        }
    }

    /**
     * Tentukan tipe unit dari nama atau nilai eksplisit
     */
    private function determineType(string $nama, ?string $explicitType = null, string $default = 'bagian'): string
    {
        if ($explicitType && in_array(strtolower($explicitType), ['divisi', 'bagian', 'subdirektorat', 'subbagian', 'seksi'])) {
            return strtolower($explicitType);
        }

        $lower = strtolower($nama);
        if (str_contains($lower, 'subdirektorat') || str_contains($lower, 'subdit')) {
            return 'subdirektorat';
        }
        if (str_contains($lower, 'seksi')) {
            return 'seksi';
        }
        if (str_contains($lower, 'subbagian') || str_contains($lower, 'sub bagian') || str_contains($lower, 'subbag')) {
            return 'subbagian';
        }
        if (str_contains($lower, 'bagian')) {
            return 'bagian';
        }

        return $default;
    }
}

