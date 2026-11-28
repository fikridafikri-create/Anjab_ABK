<?php

/**
 * Script untuk membuat database/seeders/BimbinganMonitoringUraianTugasSeeder.php
 */

$outputPath = __DIR__ . '/../database/seeders/BimbinganMonitoringUraianTugasSeeder.php';

$fp = fopen($outputPath, 'w');

function writeLine($fp, $str = '') {
    fwrite($fp, $str . "\n");
}

writeLine($fp, '<?php');
writeLine($fp);
writeLine($fp, 'namespace Database\Seeders;');
writeLine($fp);
writeLine($fp, 'use Illuminate\Database\Seeder;');
writeLine($fp, 'use App\Models\UraianTugas;');
writeLine($fp, 'use App\Models\TugasPokok;');
writeLine($fp, 'use App\Models\HasilKerja;');
writeLine($fp, 'use App\Models\BahanKerja;');
writeLine($fp, 'use App\Models\PerangkatKerja;');
writeLine($fp, 'use App\Models\Jabatan;');
writeLine($fp, 'use Illuminate\Support\Facades\DB;');
writeLine($fp);
writeLine($fp, 'class BimbinganMonitoringUraianTugasSeeder extends Seeder');
writeLine($fp, '{');
writeLine($fp, '    /**');
writeLine($fp, '     * Seeder untuk 14 Formasi Jabatan di:');
writeLine($fp, '     * Sub Direktorat Bimbingan dan Monitoring (Ditbinmin Ditjen Badilag MA-RI)');
writeLine($fp, '     * Target IDs: 438 s/d 451');
writeLine($fp, '     * Dokumen sumber: FORM ANJAB ABK 2026 BIMBINGAN DAN MONITORING (70 halaman)');
writeLine($fp, '     */');
writeLine($fp, '    public function run(): void');
writeLine($fp, '    {');
writeLine($fp, '        DB::transaction(function () {');
writeLine($fp, '            // Unit 41: Sub Direktorat Bimbingan dan Monitoring');
writeLine($fp, '            $this->seedJab438(); // Kepala Sub Direktorat Bimbingan Dan Monitoring (DJA.3.02)');
writeLine($fp, '            $this->seedJab439(); // Pranata Komputer Ahli Muda');
writeLine($fp);
writeLine($fp, '            // Unit 42: Seksi Bimbingan I');
writeLine($fp, '            $this->seedJab440(); // Kepala Seksi Bimbingan I (DJA.3.02.01)');
writeLine($fp, '            $this->seedPranataKomputerAhliPertama(441, "Kepala Seksi Bimbingan I");');
writeLine($fp, '            $this->seedPenataLayanan(442, "Kepala Seksi Bimbingan I");');
writeLine($fp, '            $this->seedPengolahData(443, "Kepala Seksi Bimbingan I");');
writeLine($fp);
writeLine($fp, '            // Unit 43: Seksi Bimbingan II');
writeLine($fp, '            $this->seedJab444(); // Kepala Seksi Bimbingan II (DJA.3.02.02)');
writeLine($fp, '            $this->seedPranataKomputerAhliPertama(445, "Kepala Seksi Bimbingan II");');
writeLine($fp, '            $this->seedPenataLayanan(446, "Kepala Seksi Bimbingan II");');
writeLine($fp, '            $this->seedPengolahData(447, "Kepala Seksi Bimbingan II");');
writeLine($fp);
writeLine($fp, '            // Unit 44: Seksi Monitoring dan Evaluasi');
writeLine($fp, '            $this->seedJab448(); // Kepala Seksi Monitoring Dan Evaluasi (DJA.3.02.03)');
writeLine($fp, '            $this->seedPranataKomputerAhliPertama(449, "Kepala Seksi Monitoring dan Evaluasi");');
writeLine($fp, '            $this->seedPenataLayanan(450, "Kepala Seksi Monitoring dan Evaluasi");');
writeLine($fp, '            $this->seedPengolahData(451, "Kepala Seksi Monitoring dan Evaluasi");');
writeLine($fp, '        });');
writeLine($fp, '    }');
writeLine($fp);

// Helper functions: upsertUt, saveTps, saveHk, saveBk, savePk, defaultLingkungan, etc.
$helpersCode = <<<'CODE'
    // ==========================================
    // HELPER FUNCTIONS
    // ==========================================
    private function upsertUt(int $jabId, array $data): UraianTugas
    {
        $jab = Jabatan::find($jabId);
        $ut = UraianTugas::firstOrNew(['jabatan_id' => $jabId, 'tahun' => 2026]);
        foreach ($data as $k => $v) {
            $ut->$k = $v;
        }

        if (!empty($data['kode_jabatan'])) {
            $ut->kode_jabatan = $data['kode_jabatan'];
            if ($jab) {
                $jab->kode_jabatan = $data['kode_jabatan'];
                $jab->save();
            }
        } else {
            $ut->kode_jabatan = null;
            if ($jab) {
                $jab->kode_jabatan = null;
                $jab->save();
            }
        }

        $ut->status = 'lengkap';
        $ut->save();
        return $ut;
    }

    private function saveTps(int $utId, array $tpList): array
    {
        $oldTpIds = TugasPokok::where('uraian_tugas_id', $utId)->pluck('id');
        DB::table('uraian_tugas_bahan_kerja_tugas')->whereIn('tugas_pokok_id', $oldTpIds)->delete();
        DB::table('uraian_tugas_perangkat_kerja_tugas')->whereIn('tugas_pokok_id', $oldTpIds)->delete();
        TugasPokok::where('uraian_tugas_id', $utId)->delete();

        $map = [];
        foreach ($tpList as $idx => $t) {
            $urutan = $idx + 1;
            $tp = TugasPokok::create([
                'uraian_tugas_id' => $utId,
                'urutan' => $urutan,
                'kelompok' => 'utama',
                'uraian' => $t['nama'],
                'hasil_kerja' => $t['satuan'] ?? 'Dokumen',
                'satuan_hasil' => $t['satuan'] ?? 'Dokumen',
                'jumlah_hasil' => $t['jml'],
                'waktu_jam' => $t['jam'],
            ]);
            $map[$urutan] = $tp->id;
        }
        return $map;
    }

    private function saveHk(int $utId, array $hkList): void
    {
        HasilKerja::where('uraian_tugas_id', $utId)->delete();
        foreach ($hkList as $idx => $h) {
            HasilKerja::create([
                'uraian_tugas_id' => $utId,
                'urutan' => $idx + 1,
                'hasil_kerja' => $h[0],
                'satuan_hasil' => $h[1],
            ]);
        }
    }

    private function saveBk(int $utId, array $bkList, array $tpMap): void
    {
        $oldBkIds = BahanKerja::where('uraian_tugas_id', $utId)->pluck('id');
        DB::table('uraian_tugas_bahan_kerja_tugas')->whereIn('bahan_kerja_id', $oldBkIds)->delete();
        BahanKerja::where('uraian_tugas_id', $utId)->delete();

        foreach ($bkList as $idx => $b) {
            $bk = BahanKerja::create([
                'uraian_tugas_id' => $utId,
                'urutan' => $idx + 1,
                'nama' => $b['nama'],
                'semua_tugas' => $b['semua'] ?? false,
            ]);
            $tpIds = [];
            foreach ($b['tp'] as $num) {
                if (isset($tpMap[$num])) {
                    $tpIds[] = $tpMap[$num];
                }
            }
            if (!empty($tpIds)) {
                $bk->tugasPokok()->sync($tpIds);
            }
        }
    }

    private function savePk(int $utId, array $pkList, array $tpMap): void
    {
        $oldPkIds = PerangkatKerja::where('uraian_tugas_id', $utId)->pluck('id');
        DB::table('uraian_tugas_perangkat_kerja_tugas')->whereIn('perangkat_kerja_id', $oldPkIds)->delete();
        PerangkatKerja::where('uraian_tugas_id', $utId)->delete();

        foreach ($pkList as $idx => $p) {
            $nama = is_array($p) ? $p['nama'] : $p;
            $pk = PerangkatKerja::create([
                'uraian_tugas_id' => $utId,
                'urutan' => $idx + 1,
                'nama' => $nama,
                'semua_tugas' => true,
            ]);
            $allTpIds = array_values($tpMap);
            if (!empty($allTpIds)) {
                $pk->tugasPokok()->sync($allTpIds);
            }
        }
    }

    private function defaultLingkungan(): array
    {
        return [
            'tempat_kerja' => 'Di dalam dan luar ruangan',
            'suhu' => 'Dingin',
            'udara' => 'Sejuk',
            'keadaan_ruangan' => 'Memadai',
            'letak' => 'Strategis',
            'penerangan' => 'Cukup',
            'suara' => 'Tenang/tidak bising',
            'keadaan_tempat_kerja' => 'Bersih',
            'getaran' => 'Tidak ada',
        ];
    }

    private function defaultRisikoBahaya(): array
    {
        return [
            ['fisik_mental' => 'Depresive Disorder', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['fisik_mental' => 'Hemoroid', 'penyebab' => 'Terlalu sering duduk'],
            ['fisik_mental' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['fisik_mental' => 'Gastritis', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['fisik_mental' => 'Penyakit Mata (Miopia, Hipermetropia, Astigmatisme)', 'penyebab' => 'Terlalu sering menatap layar PC/Laptop'],
        ];
    }

    private function defaultKondisiFisik(): array
    {
        return [
            'jenis_kelamin' => 'laki-laki/perempuan',
            'umur' => 'tidak ada persyaratan khusus',
            'tinggi_badan' => 'tidak ada persyaratan khusus',
            'berat_badan' => 'tidak ada persyaratan khusus',
            'postur_badan' => 'tidak ada persyaratan khusus',
            'penampilan' => 'bersih dan rapi',
        ];
    }

    private function defaultPenutup(): array
    {
        return [
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'prestasi_kerja' => 'Baik/sangat baik.',
        ];
    }
CODE;

writeLine($fp, $helpersCode);
writeLine($fp);

fclose($fp);
echo "Initialized seeder base.\n";

