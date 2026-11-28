<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use Illuminate\Database\Seeder;

class JabatanSeeder extends Seeder
{
    /**
     * Seed jabatans from peta_jabatan_badilag.json
     */
    public function run(): void
    {
        $jsonPath = app_path('Data/peta_jabatan_badilag.json');
        if (!file_exists($jsonPath)) {
            return;
        }

        $data = json_decode(file_get_contents($jsonPath), true);
        if (empty($data['all_jabatan'])) {
            return;
        }

        Jabatan::truncate();

        foreach ($data['all_jabatan'] as $idx => $j) {
            $isStruktural = preg_match('/(Direktur|Sekretaris|Kepala|Kasubbag|Panitera|Ketua|Wakil)/i', $j['jabatan']);
            $kategori = $isStruktural ? 'Struktural' : 'Fungsional';
            $unitKerja = !empty($j['bagian_nama']) ? $j['bagian_nama'] : ($j['division_name'] ?? 'Ditjen Badilag');

            Jabatan::create([
                'division_id' => $j['division_id'],
                'division_name' => $j['division_name'],
                'bagian_nama' => $j['bagian_nama'],
                'sub_unit_nama' => $j['sub_unit_nama'],
                'jabatan' => $j['jabatan'],
                'kode_jabatan' => null,
                'unit_kerja' => $unitKerja,
                'kategori' => $kategori,
                'tahun' => 2026,
                'status' => 'aktif',
                'kls' => $j['kls'] ?? 0,
                'bezetting' => $j['bezetting'] ?? 0,
                'kebutuhan' => $j['kebutuhan'] ?? 0,
                'selisih' => ($j['bezetting'] ?? 0) - ($j['kebutuhan'] ?? 0),
                'unit_path' => $j['unit_path'] ?? ($j['division_name'] . ' > ' . $j['bagian_nama'] . ' > ' . $j['sub_unit_nama']),
                'keterangan' => null,
            ]);
        }
    }
}

