<?php
// scratch/build_panitera_seeder.php

$outputPath = 'c:/laragon/www/Anjab_ABK/database/seeders/MutasiPaniteraUraianTugasSeeder.php';

// We will write the full seeder class
$header = <<<'PHP'
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\UraianTugas;
use App\Models\TugasPokok;
use App\Models\HasilKerja;
use App\Models\BahanKerja;
use App\Models\PerangkatKerja;
use App\Models\Jabatan;
use Illuminate\Support\Facades\DB;

class MutasiPaniteraUraianTugasSeeder extends Seeder
{
    /**
     * Seeder untuk seluruh 22 Formasi Jabatan di Sub Direktorat Mutasi Panitera dan Jurusita
     * (Dit. Pembinaan Tenaga Teknis Peradilan Agama)
     * berdasarkan dokumen resmi "MUTASI PANITERA JS" (99 halaman).
     */
    public function run(): void
    {
        DB::transaction(function () {
            // Group A: Sub Direktorat Mutasi Panitera dan Jurusita (ID 347 - 350)
            $this->seedJab347(); // Kasubdit Mutasi Panitera & Jurusita (DJA.2.02)
            $this->seedJab348(); // Analis SDM Aparatur Ahli Muda
            $this->seedJab349(); // Analis Kebijakan Ahli Muda
            $this->seedJab350(); // Pranata Komputer Ahli Muda

            // Group B: Seksi Mutasi I (ID 351 - 356)
            $this->seedJab351(); // Kasi Mutasi I Panitera & Jurusita (DJA.2.02.01)
            $this->seedAnalisSdmPertama(352, 'Kepala Seksi Mutasi I Panitera dan Jurusita');
            $this->seedPrakomPertama(353, 'Kepala Seksi Mutasi I Panitera dan Jurusita');
            $this->seedAnalisKebijakanPertama(354, 'Kepala Seksi Mutasi I Panitera dan Jurusita');
            $this->seedPenataLayananMutasiI(355, 'Kepala Seksi Mutasi I Panitera dan Jurusita');
            $this->seedPengolahDataMutasiI(356, 'Kepala Seksi Mutasi I Panitera dan Jurusita');

            // Group C: Seksi Mutasi II (ID 357 - 362)
            $this->seedJab357(); // Kasi Mutasi II Panitera & Jurusita (DJA.2.02.02)
            $this->seedAnalisSdmPertama(358, 'Kepala Seksi Mutasi II Panitera dan Jurusita');
            $this->seedPrakomPertama(359, 'Kepala Seksi Mutasi II Panitera dan Jurusita');
            $this->seedAnalisKebijakanPertama(360, 'Kepala Seksi Mutasi II Panitera dan Jurusita');
            $this->seedPenataLayananMutasiII(361, 'Kepala Seksi Mutasi II Panitera dan Jurusita');
            $this->seedPengolahDataMutasiII(362, 'Kepala Seksi Mutasi II Panitera dan Jurusita');

            // Group D: Seksi Tata Naskah (ID 363 - 368)
            $this->seedJab363(); // Kasi Tata Naskah Panitera & Jurusita (DJA.2.02.03)
            $this->seedAnalisSdmPertama(364, 'Kepala Seksi Tata Naskah Mutasi Panitera dan Jurusita');
            $this->seedPrakomPertama(365, 'Kepala Seksi Tata Naskah Mutasi Panitera dan Jurusita');
            $this->seedJab366(); // Arsiparis Ahli Pertama
            $this->seedPenataLayananMutasiII(367, 'Kepala Seksi Tata Naskah Mutasi Panitera dan Jurusita');
            $this->seedPengolahDataMutasiII(368, 'Kepala Seksi Tata Naskah Mutasi Panitera dan Jurusita');
        });
    }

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

        // Sinkronisasi kode jabatan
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
            $tpIds = array_values($tpMap);
            $pk->tugasPokok()->sync($tpIds);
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

    private function defaultRisiko5(): array
    {
        return [
            ['bahaya' => 'Depresive Disorder', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Hemoroid', 'penyebab' => 'Terlalu sering duduk'],
            ['bahaya' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Gastritis', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Penyakit Mata (Miopia, Hipermetropia, Astigmatisme)', 'penyebab' => 'Terlalu sering menatap layar PC/Laptop'],
        ];
    }

    private function defaultRisiko4(): array
    {
        return [
            ['bahaya' => 'Stres', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Ambeien', 'penyebab' => 'Terlalu sering duduk'],
            ['bahaya' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Maag/Gerd', 'penyebab' => 'Tekanan dan volume pekerjaan'],
        ];
    }

    private function defaultUpayaFisik(): string
    {
        return 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna';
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

    private function defaultFungsiData(): array
    {
        return ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
    }

    private function defaultFungsiOrang(): array
    {
        return ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
    }

PHP;

file_put_contents($outputPath, $header);
echo "Header written successfully.\n";

