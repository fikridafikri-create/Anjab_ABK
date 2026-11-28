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

class OrtalaUraianTugasSeeder extends Seeder
{
    /**
     * Seeder untuk seluruh 7 Formasi Jabatan di:
     * Bagian Organisasi dan Tata Laksana (ID 279 - 285)
     * Sekretariat Ditjen Badilag MA-RI berdasarkan dokumen resmi "KABAG ORTALA" (29 halaman).
     */
    public function run(): void
    {
        DB::transaction(function () {
            $this->seedJab279(); // Kepala Bagian Organisasi dan Tatalaksana (DJA.1.03)
            $this->seedJab280(); // Analis Kebijakan Ahli Muda
            $this->seedJab281(); // Analis Sumber Daya Manusia Ahli Muda
            $this->seedJab282(); // Perancang Peraturan Perundang-undang Ahli Muda
            $this->seedJab283(); // Statistisi Ahli Muda
            $this->seedJab284(); // Pranata Humas Ahli Muda
            $this->seedJab285(); // Pranata Komputer Ahli Muda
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

    private function defaultRisiko5(): array
    {
        return [
            ['nama' => 'Depresive Disorder', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['nama' => 'Hemoroid', 'penyebab' => 'Terlalu sering duduk'],
            ['nama' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['nama' => 'Gastritis', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['nama' => 'Penyakit Mata (Miopia, Hipermetropia, Astigmatisme)', 'penyebab' => 'Terlalu sering menatap layar PC/Laptop'],
        ];
    }

    private function defaultRisiko4(): array
    {
        return [
            ['nama' => 'Stres', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['nama' => 'Ambeien', 'penyebab' => 'Terlalu sering duduk'],
            ['nama' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['nama' => 'Maag/Gerd', 'penyebab' => 'Tekanan dan volume pekerjaan'],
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

    // ==========================================
    // ID 279: Kepala Bagian Organisasi dan Tatalaksana (DJA.1.03)
    // ==========================================
    private function seedJab279(): void
    {
        $ut = $this->upsertUt(279, [
            'kode_jabatan' => 'DJA.1.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dalam pelaksanakan penataan organisasi dan ketatalaksanaan, evaluasi jabatan dan pengembangan kinerja, serta urusan dokumentasi dan manajemen sistem informasi di lingkungan Direktorat Jenderal Badan Peradilan Agama MA-RI.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKA atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang organisasi dan tatalaksana',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'kelas_jabatan' => 22,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang organisasi dan tatalaksana',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang organisasi dan tataksana',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Bagian Organisasi dan Tatalaksana',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Mereviu draft dokumen Indikator Kinerja Utama (IKU)', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Mereviu draft dokumen Rencana Kinerja Tahunan (RKT)', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Mereviu draft dokumen Perjanjian Kinerja Tahunan (PKT)', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Mereviu draft dokumen Rencana Aksi (Renaksi)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 25],
            ['nama' => 'Mereviu draft laporan monev Renaksi sesuai dengan PKT', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 25],
            ['nama' => 'Mereviu draft Laporan Kinerja Instansi Pemerintah (LKjIP)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 150],
            ['nama' => 'Mereviu draft Laporan Pelaksanaan Kegiatan (LPK)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 150],
            ['nama' => 'Mereviu draft dokumen Pembentukan dan Kenaikan Kelas Pengadilan Agama', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mereviu draft dokumen Standar Operating Procedure (SOP)', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 100],
            ['nama' => 'Mereviu draft dokumen Manajemen Risiko (MR)', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 100],
            ['nama' => 'Mereviu draft dokumen Proses Bisnis Ditjen Badilag', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Mereviu usulan draft Majalah Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Mereviu laporan pengelolaan website kegiatan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mereviu laporan pengelolaan Media Sosial kegiatan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mereviu laporan pengelolaan JDIH', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['IKU', 'Dokumen'],
            ['RKT', 'Dokumen'],
            ['PKT', 'Dokumen'],
            ['Reviu IKU', 'Dokumen'],
            ['Reviu RKT', 'Dokumen'],
            ['Reviu PKT', 'Dokumen'],
            ['Rencana Aksi', 'Dokumen'],
            ['Monev Rencana Aksi (Laporan Triwulanan)', 'Dokumen'],
            ['LKjIP', 'Dokumen'],
            ['LPK', 'Dokumen'],
            ['Rekap Usulan Pembentukan dan Kenaikan Kelas Pengadilan Agama', 'Dokumen'],
            ['Reviu SOP', 'Dokumen'],
            ['SOP', 'Dokumen'],
            ['Reviu Manajemen Risiko (Risk Register)', 'Dokumen'],
            ['Manajemen Resiko', 'Dokumen'],
            ['Proses Bisnis', 'Dokumen'],
            ['Majalah Peradilan Agama', 'Dokumen'],
            ['Laporan Pengelolaan Website Ditjen Badilag', 'Dokumen'],
            ['Laporan Pengelolaan Media Sosial Ditjen Badilag', 'Dokumen'],
            ['Laporan Pengelolaan JDIH', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Rencana Strategis Ditjen Badilag', 'tp' => [1, 2, 3, 4, 11]],
            ['nama' => 'Rencana Kinerja Ditjen Badilag', 'tp' => [1, 2, 3, 4, 11]],
            ['nama' => 'DIPA Ditjen Badilag', 'tp' => [1, 2]],
            ['nama' => 'RKT', 'tp' => [3]],
            ['nama' => 'PKT', 'tp' => [4]],
            ['nama' => 'Rencana Aksi', 'tp' => [5]],
            ['nama' => 'Laporan Kegiatan', 'tp' => [5, 6, 7]],
            ['nama' => 'Usulan dari Satuan Kerja Tk. Banding', 'tp' => [8]],
            ['nama' => 'Regulasi SOP', 'tp' => [9]],
            ['nama' => 'Dokumen Reviu SOP', 'tp' => [10, 11]],
            ['nama' => 'Artikel berita kegiatan Ditjen Badilag dan Satuan Kerja dibawahnya', 'tp' => [13]],
            ['nama' => 'Pengumuman oleh Ditjen Badilag', 'tp' => [13]],
            ['nama' => 'Konten kegiatan Ditjen Badilag', 'tp' => [14]],
            ['nama' => 'Peraturan yang diterbitkan oleh Dirjen Badilag', 'tp' => [15]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [16]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 16), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Organisasi danTatalaksana', 'tp' => range(1, 16), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian organisasi dan tatalaksana', 'tp' => range(1, 16), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 16), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian organisasi dan tatalaksana',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Organisasi danTatalaksana',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 280: Analis Kebijakan Ahli Muda
    // ==========================================
    private function seedJab280(): void
    {
        $ut = $this->upsertUt(280, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Organisasi dan Tata Laksana',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan analisis dan penyusunan rekomendasi kebijakan di bidang organisasi dan tata laksana melalui identifikasi, pengumpulan, pengolahan, dan analisis data serta informasi, penyusunan alternatif kebijakan, pemantauan dan evaluasi kebijakan, serta penyusunan bahan rekomendasi sebagai dasar perumusan dan penyempurnaan kebijakan organisasi dan tata laksana sesuai dengan ketentuan peraturan perundang-undangan.',
            'pendidikan_formal' => 'Minimal S-1/D-IV sesuai ketentuan jabatan bidang Administrasi Negara/Publik, Kebijakan Publik, Manajemen, Hukum, Ilmu Pemerintahan, Sosial, Ekonomi, atau bidang lain yang relevan sesuai ketentuan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Pengalaman pada bidang analisis kebijakan/organisasi/tata laksana sesuai persyaratan jabatan',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melaksanakan analisis kebijakan melalui kegiatan identifikasi masalah, pengumpulan dan pengolahan data, kajian regulasi, analisis alternatif kebijakan, evaluasi implementasi kebijakan, serta penyusunan rekomendasi berbasis bukti sebagai bahan pengambilan keputusan pimpinan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'kelas_jabatan' => 18,
            'tanggung_jawab' => [
                'Ketepatan identifikasi isu dan permasalahan kebijakan;',
                'Keakuratan data dan informasi yang digunakan dalam analisis;',
                'Kualitas hasil analisis kebijakan;',
                'Objektivitas alternatif dan rekomendasi kebijakan;',
                'Kesesuaian bahan kebijakan dengan ketentuan peraturan perundang-undangan;',
                'Ketepatan waktu penyelesaian tugas;',
                'Kerahasiaan data dan dokumen yang bersifat kedinasan; dan',
                'Kualitas laporan hasil analisis, pemantauan, dan evaluasi kebijakan.',
            ],
            'wewenang' => [
                'Meminta data dan informasi yang diperlukan kepada unit kerja terkait sesuai kewenangan.',
                'Melakukan pengolahan dan analisis terhadap data organisasi dan tata laksana.',
                'Memberikan masukan dan rekomendasi teknis berdasarkan hasil analisis.',
                'Melakukan koordinasi dan konsultasi dengan pihak terkait.',
                'Mengusulkan alternatif penyelesaian permasalahan kebijakan.',
                'Memberikan pertimbangan dalam penyempurnaan organisasi dan tata laksana.',
                'Menggunakan data, dokumen, dan perangkat kerja kedinasan sesuai ketentuan.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Bagian Ortala, Sekretariat Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Mengidentifikasi dan merumuskan isu kebijakan di bidang organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengumpulkan data dan informasi terkait kelembagaan, tata laksana, proses bisnis, dan kebijakan organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menginventarisasi peraturan perundang-undangan dan kebijakan yang berkaitan dengan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Mengolah dan memvalidasi data sebagai bahan analisis kebijakan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan analisis permasalahan organisasi dan tata laksana berdasarkan data dan informasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan analisis struktur organisasi, tugas dan fungsi unit kerja', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Melakukan analisis proses bisnis dan tata laksana organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan analisis jabatan dan analisis beban kerja sesuai kebutuhan organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun alternatif kebijakan berdasarkan hasil analisis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun rekomendasi kebijakan di bidang organisasi dan tata laksana', 'satuan' => 'Naskah', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Menyiapkan bahan penyusunan dan penyempurnaan kebijakan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Melakukan koordinasi dan konsultasi dengan unit kerja terkait dalam pelaksanaan analisis kebijakan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan pengkajian terhadap usulan perubahan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan pemantauan pelaksanaan kebijakan organisasi dan tata laksana', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan evaluasi terhadap pelaksanaan kebijakan organisasi dan tata laksana', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi dampak dan permasalahan yang timbul dari implementasi kebijakan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun bahan perbaikan dan penyempurnaan kebijakan berdasarkan hasil evaluasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Menyusun bahan paparan, matriks, telaahan, dan bahan rapat terkait kebijakan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Memberikan rekomendasi dan masukan teknis dalam pembahasan permasalahan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun laporan pelaksanaan analisis dan rekomendasi kebijakan', 'satuan' => 'Laporan', 'jml' => 6, 'jam' => 10],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Dokumen identifikasi isu kebijakan.', 'Dokumen'],
            ['Data dan informasi kebijakan yang telah diolah dan divalidasi.', 'Dokumen'],
            ['Matriks/inventarisasi regulasi.', 'Dokumen'],
            ['Dokumen analisis kelembagaan.', 'Dokumen'],
            ['Dokumen analisis tata laksana.', 'Dokumen'],
            ['Dokumen analisis proses bisnis.', 'Dokumen'],
            ['Dokumen analisis jabatan dan analisis beban kerja.', 'Dokumen'],
            ['Dokumen alternatif kebijakan.', 'Dokumen'],
            ['Naskah rekomendasi kebijakan.', 'Dokumen'],
            ['Bahan penyusunan/penyempurnaan kebijakan.', 'Dokumen'],
            ['Laporan pemantauan dan evaluasi kebijakan.', 'Laporan'],
            ['Telaahan staf dan bahan paparan.', 'Dokumen'],
            ['Matriks permasalahan dan rekomendasi.', 'Dokumen'],
            ['Laporan hasil analisis kebijakan.', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Kebijakan pemerintah', 'tp' => [1, 2, 4]],
            ['nama' => 'Kebijakan internal organisasi', 'tp' => [11, 15, 17]],
            ['nama' => 'Struktur organisasi', 'tp' => [2, 6]],
            ['nama' => 'Tugas dan fungsi unit kerja', 'tp' => [7, 14]],
            ['nama' => 'Data kepegawaian, Jabatan, data beban kerja', 'tp' => [8, 9]],
            ['nama' => 'Hasil monitoring dan evaluasi', 'tp' => [15, 17]],
            ['nama' => 'Laporan pelaksanaan kegiatan', 'tp' => [18, 20]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 20), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Peraturan tentang Sistem Akuntabilitas Kinerja Instansi Pemerintah (SAKIP)',
            'Peraturan tentang Analisis Jabatan dan Analisis Beban Kerja yang berlaku',
            'Peraturan tentang SOTK instansi',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 281: Analis Sumber Daya Manusia Ahli Muda
    // ==========================================
    private function seedJab281(): void
    {
        $ut = $this->upsertUt(281, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Bagian Organisasi dan Tata Laksana',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan analisis, pengumpulan, pengolahan, dan penyajian data serta informasi sumber daya manusia aparatur sebagai bahan perencanaan, pengembangan, evaluasi, dan kompilasi rekomendasi pengelolaan ASN sesuai ketentuan yang berlaku guna mendukung efektivitas manajemen ASN pada Direktorat Jenderal Badan Peradilan Agama.',
            'pendidikan_formal' => 'Minimal S-1/D-IV bidang Manajemen SDM, Administrasi Negara/Publik, Manajemen, Psikologi, Hukum, atau bidang lain yang relevan',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => "- Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)\n- Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)\n- Memiliki pengalaman dalam pelaksanaan tugas dibidang Kepegawaian paling singkat 2 (dua) tahun (bagi perpindahan jabatan)",
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Keterampilan menganalisis jabatan dan beban kerja, kebutuhan dan penempatan ASN, data kepegawaian, kompetensi dan kinerja pegawai, pengembangan kompetensi dan karier, melakukan evaluasi kebijakan serta monitoring dan evaluasi pengelolaan SDM, menyusun telaahan dan rekomendasi, menginterpretasikan ketentuan manajemen ASN, serta melakukan koordinasi dan penyajian hasil analisis SDM aparatur.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'kelas_jabatan' => 18,
            'tanggung_jawab' => [
                'Keakuratan dan kelengkapan data SDM aparatur yang diolah.',
                'Ketepatan waktu penyelesaian laporan dan bahan analisis SDM aparatur.',
                'Kesesuaian hasil pengolahan data dengan ketentuan yang berlaku.',
                'Kerahasiaan data dan dokumen kepegawaian.',
                'Tersedianya bahan pendukung pengambilan kebijakan bidang SDM aparatur.',
            ],
            'wewenang' => [
                'Meminta dan mengumpulkan data kepegawaian dari unit terkait.',
                'Mengolah dan menyajikan data SDM aparatur sesuai kebutuhan.',
                'Melakukan verifikasi data kepegawaian.',
                'Memberikan masukan teknis berdasarkan hasil analisis data.',
                'Menggunakan aplikasi dan sarana pendukung pengelolaan SDM aparatur sesuai kewenangan.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menganalisis proses penyusunan kebutuhan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun analisis jabatan/analisis beban kerja/rencana redistribusi pegawai/proyeksi kebutuhan pegawai lima tahun dan peta jabatan ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menganalisis proses pengadaan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun instrumen/perangkat seleksi pengadaan ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menganalisis proses pangkat dan jabatan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Merancang dan mengembangkan instrumen, materi dan validasi uji kompetensi pengisian jabatan ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menganalisis proses pengembangan karier ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis proses penyusunan pola karier ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Mengevaluasi pelaksanaan promosi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menganalisis proses mutasi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menganalisis proses penugasan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Mengelola sistem informasi manajemen karier ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menganalisis perangkat/instrumen pengembangan kompetensi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menyusun dan memvalidasi instrumen uji/sertifikasi kompetensi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menganalisis kebutuhan pelatihan ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Mengevaluasi pelaksanaan pelatihan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun rencana pengembangan individu pegawai (individual development plan)', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun peta strategi (strategy map) unit kerja/organisasi/instansi pemerintah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Mengelola kinerja pegawai', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun instrumen pelaksanaan pengukuran kinerja pegawai', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun dokumen penilaian Sasaran Kinerja Pegawai (SKP)', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis pelaksanaan pendistribusian predikat penilaian kinerja pada unit kerja/organisasi/instansi pemerintah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis tindak lanjut pengelolaan hasil laporan penilaian kinerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Merancang instrumen dan materi uji untuk perbaikan/evaluasi kinerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Membuat catatan/record kinerja pegawai', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis proses manajemen kinerja ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun indikator kinerja utama (key performance indicator) dan kompetensi dalam penilaian kinerja ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis proses disiplin ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Merumuskan rekomendasi penghargaan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis sistem penggajian, tunjangan dan fasilitas ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis proses pemberhentian ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis proses Jaminan Pensiun dan Jaminan Hari Tua ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis proses perlindungan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis proses cuti ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Mengelola sistem informasi ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Mengelola pelaksanaan manajemen SDM aparatur strategik berberbasis kompetensi atau talenta/reformasi birokrasi/zona integritas', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Mendiagnosis struktur/kelembagaan/tatalaksana/proses bisnis yang efektif untuk instansi pemerintah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis dan menyusun rekomendasi peran, fungsi, kewenangan dan mekanisme kerja kelembagaan ASN dan/atau lembaga pengelola kepegawaian dengan unit kerja dalam penguatan efektivitas organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis proses penyusunan kebijakan/regulasi Bidang SDM Aparatur', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun panduan/naskah akademik kebijakan/regulasi bidang SDM aparatur', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melaksanakan asistensi dan konsultasi pengelolaan sistem kepegawaian ASN/SDM aparatur', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Dokumen analisis proses penyusunan kebutuhan ASN.', 'Dokumen'],
            ['Dokumen analisis jabatan, analisis beban kerja, peta jabatan, dan proyeksi kebutuhan pegawai 5 tahun.', 'Dokumen'],
            ['Dokumen rencana redistribusi pegawai', 'Dokumen'],
            ['Dokumen analisis proses pengadaan atau rekrutmen ASN', 'Dokumen'],
            ['Dokumen analisis proses pengembangan karier (pola karier, promosi, mutasi)', 'Dokumen'],
            ['Dokumen Penilaian Kinerja & Kesejahteraan', 'Dokumen'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Data statistik terkait', 'tp' => [1,2,6]],
            ['nama' => 'Hasil kajian/analisis terkait', 'tp' => [2,3]],
            ['nama' => 'Data capaian kinerja periode sebelumnya', 'tp' => [19,20,21]],
            ['nama' => 'Dokumen perencanaan periode sebelumnya', 'tp' => [3]],
            ['nama' => 'Dokumen perencanaan Mahkamah Agung RI', 'tp' => [4,5]],
            ['nama' => 'Dokumen pemantauan pelaksanaan rencana kerja', 'tp' => [4,5,6]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'SOP serta Peraturan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'DIPA dan POK',
            'Dokumen Perencanaan terdahulu (Renja, Renstra, dll)',
            'Dokumen Perencanaan Mahkamah Agung RI',
            'SOP serta Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 282: Perancang Peraturan Perundang-undang Ahli Muda
    // ==========================================
    private function seedJab282(): void
    {
        $ut = $this->upsertUt(282, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Organisasi dan Tata Laksana',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan perancangan peraturan perundang-undangan di bidang organisasi dan tata laksana melalui pengkajian bahan hukum, penyusunan konsep dan rancangan peraturan, harmonisasi dan sinkronisasi, penyempurnaan rancangan, serta pemberian saran dan pertimbangan hukum dalam rangka mendukung penyelenggaraan organisasi sesuai ketentuan peraturan perundang-undangan.',
            'pendidikan_formal' => 'S-1/D-IV Ilmu Hukum, Hukum Tata Negara, Hukum Administrasi Negara, atau bidang hukum lain yang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Pengalaman pada bidang analisis kebijakan/organisasi/tata laksana sesuai persyaratan jabatan',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'kemampuan melakukan analisis dan penelusuran peraturan perundang-undangan, legal drafting, perumusan norma hukum, harmonisasi dan sinkronisasi peraturan, penyusunan rancangan peraturan, analisis konsepsi dan permasalahan hukum, evaluasi peraturan, penyusunan telaahan dan rekomendasi hukum, analisis aspek hukum kelembagaan dan tata laksana, penerapan teknik pembentukan peraturan perundang-undangan, serta kemampuan melakukan koordinasi, konsultasi, pembahasan, presentasi, dan penyusunan laporan hasil perancangan peraturan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'kelas_jabatan' => 18,
            'tanggung_jawab' => [
                'Menjamin ketepatan substansi rancangan peraturan.',
                'Menjamin kesesuaian rancangan dengan peraturan perundang-undangan yang lebih tinggi.',
                'Menjamin konsistensi dan sinkronisasi materi muatan.',
                'Menjamin ketepatan penggunaan bahasa dan sistematika peraturan.',
                'Menjaga objektivitas dalam memberikan saran dan pertimbangan hukum.',
                'Menjaga kerahasiaan dokumen yang bersifat kedinasan.',
                'Menyelesaikan perancangan sesuai target waktu.',
                'Mempertanggungjawabkan hasil kajian dan telaahan yang disusun.',
                'Menindaklanjuti hasil pembahasan dan harmonisasi.',
                'Menyusun dokumentasi dan laporan hasil pekerjaan.',
            ],
            'wewenang' => [
                'Meminta bahan dan data yang diperlukan untuk perancangan.',
                'Melakukan pengkajian terhadap peraturan yang relevan.',
                'Melakukan analisis dan penelaahan substansi rancangan.',
                'Memberikan masukan terhadap substansi rancangan peraturan.',
                'Mengusulkan penyempurnaan rancangan.',
                'Melakukan koordinasi dengan unit kerja terkait.',
                'Memberikan saran dan pertimbangan hukum sesuai kompetensinya.',
                'Mengakses sumber informasi dan database peraturan sesuai kewenangan.',
                'Mengusulkan alternatif penyelesaian permasalahan regulasi.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Bagian Ortala, Sekretariat Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menganalisis konsep usul prakarsa dalam rangka menyiapkan draft Peraturan/Keputusan tentang struktur dan tata kerja', 'satuan' => 'Naskah', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Menganalisis draft Rancangan Peraturan/Keputusan tentang penetapan indikator kinerja dan pelaporan akuntabilitas organisasi', 'satuan' => 'Naskah', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Menganalisis usul penyusunan peraturan perundang-undangan dalam rangka menelaah regulasi terkait Peta Proses Bisnis dan Tata Kerja', 'satuan' => 'Naskah', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Menganalisis data regulasi dalam rangka menyiapkan Naskah Akademik/Kajian Hukum penataan kelembagaan', 'satuan' => 'Naskah', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Menganalisis data dalam rangka pengharmonisasian dan pemantapan konsepsi rancangan Peraturan/Keputusan tentang Standar Operasional Prosedur (SOP) dan Standar', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Menganalisis pemberian kajian atau evaluasi peraturan perundangundangan;', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 110],
            ['nama' => 'Menganalisis data peraturan perundangundangan dalam rangka penyusunan Nota Kesepahaman (MoU) / Perjanjian Kerja Sama (PKS) antar lembaga/instansi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Menganalisis data peraturan perundangundangan dalam rangka penyusunan Surat Edaran (SE) atau Petunjuk Teknis (Juknis)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Naskah draft Peraturan/Keputusan tentang struktur dan tata kerja', 'Naskah'],
            ['Naskah draft Rancangan Peraturan/Keputusan tentang penetapan indikator kinerja dan pelaporan akuntabilitas organisasi', 'Naskah'],
            ['Naskah usul penyusunan peraturan perundang-undangan terkait Peta Proses Bisnis dan Tata Kerja', 'Naskah'],
            ['Naskah Akademik/Kajian Hukum penataan kelembagaan', 'Naskah'],
            ['Dokumen pengharmonisasian dan pemantapan konsepsi rancangan Peraturan/Keputusan tentang Standar Operasional Prosedur (SOP) dan Standar Pelayanan', 'Dokumen'],
            ['Dokumen pemberian kajian atau evaluasi peraturan perundang-undangan', 'Dokumen'],
            ['Dokumen penyusunan Nota Kesepahaman (MoU) / Perjanjian Kerja Sama (PKS) antar lembaga/instansi', 'Dokumen'],
            ['Dokumen penyusunan Surat Edaran (SE) atau Petunjuk Teknis (Juknis)', 'Dokumen'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Peraturan perundang-undangan bidang ASN, SOTK, dan Kelembagaan', 'tp' => [1]],
            ['nama' => 'Regulasi Sistem Akuntabilitas Kinerja Instansi Pemerintah (SAKIP) & Pedoman Pelaporan', 'tp' => [2]],
            ['nama' => 'Pedoman/Panduan Penyusunan Peta Proses Bisnis dan Tata Kerja Organisasi', 'tp' => [3]],
            ['nama' => 'Data empiris, literatur hukum, dan regulasi terkait penataan kelembagaan', 'tp' => [4]],
            ['nama' => 'Draft Ranper/SK, Pedoman Penyusunan SOP dan Standar Pelayanan Publik', 'tp' => [5]],
            ['nama' => 'Peraturan perundang-undangan terkait dan data inventarisasi regulasi', 'tp' => [6]],
            ['nama' => 'Draft MoU/PKS, Regulasi Kerjasama Kerjasama Antarlembaga, dan Pokok-Pokok Kesepakatan', 'tp' => [7, 8]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 8), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Komputer / Laptop dan Koneksi Jaringan Internet',
            'Perangkat Lunak Pengolah Kata, Data, dan Presentasi (Microsoft Office / Google Workspace)',
            'Aplikasi Sistem Informasi Penyusunan / JDIH / Database Peraturan Perundang-undangan',
            'Alat Tulis Kantor (ATK) dan Perangkat Pencetak (Printer/Scanner)',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 283: Statistisi Ahli Muda
    // ==========================================
    private function seedJab283(): void
    {
        $ut = $this->upsertUt(283, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Organisasi dan Tata Laksana',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan penelaahan, pengelolaan, pengolahan, validasi, analisis, pemantauan, dan penyajian data serta informasi statistik dalam mendukung penguatan Sistem Statistik Nasional, perencanaan dan evaluasi kinerja, pengelolaan indikator kinerja, serta diseminasi informasi.',
            'pendidikan_formal' => 'S-1/D-IV Statistika atau Matematika',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Pengalaman dalam pengelolaan penyelenggaraan kegiatan statistik, pengelolaan dan analisis data, serta penyajian informasi statistik.',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mengumpulkan, mengolah, memvalidasi, menganalisis, dan menyajikan data statistik organisasi dan tata laksana; mengoperasikan aplikasi pengolah data dan statistik; menyusun indikator dan laporan statistik; menginterpretasikan hasil analisis; serta menyusun bahan evaluasi organisasi dan tata laksana berbasis data.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'kelas_jabatan' => 18,
            'tanggung_jawab' => [
                'Menjamin keakuratan, keabsahan, dan validitas data statistik serta metadata IKU.',
                'Menjamin kesesuaian data statistik yang dikelola dengan standar dan regulasi yang berlaku.',
                'Menjamin konsistensi, keandalan, dan sinkronisasi data statistik antar-dokumen perencanaan dan kinerja (RKT, PKT, Renaksi, LKjIP).',
                'Menjamin ketepatan metodologi, analisis, dan sistematika penyajian informasi statistik.',
                'Menjaga objektivitas, netralitas, dan profesionalisme dalam pengolahan serta penyajian data statistik.',
                'Menjaga kerahasiaan data dan dokumen statistik yang bersifat internal/kedinasan.',
                'Menyelesaikan penyusunan dan pemutakhiran data statistik sesuai target waktu yang ditetapkan.',
                'Mempertanggungjawabkan hasil pengolahan, validasi, dan analisis data statistik yang disusun.',
                'Menindaklanjuti hasil evaluasi, verifikasi, dan pemantauan capaian kinerja.',
                'Menyusun dokumentasi, metadata, dan laporan hasil pengelolaan data statistik.',
            ],
            'wewenang' => [
                'Meminta data, informasi, dan bahan statistik yang diperlukan dari unit kerja terkait.',
                'Melakukan verifikasi, validasi, dan penelaahan terhadap kelayakan data statistik.',
                'Melakukan analisis, pengolahan, dan pemeriksaan konsistensi data kinerja dan indikator.',
                'Memberikan masukan dan rekomendasi berbasis data terkait ketercapaian target kinerja.',
                'Mengusulkan penyempurnaan metodologi, alur, dan standar pengelolaan data statistik.',
                'Melakukan koordinasi dengan unit kerja terkait dalam rangka pengumpulan dan pemutakhiran data.',
                'Memberikan pertimbangan atau saran teknis statistik sesuai dengan kompetensinya.',
                'Mengakses sistem informasi, database, dan sumber data statistik organisasi sesuai kewenangan.',
                'Mengusulkan alternatif solusi atau penyelesaian atas kendala/ketidaksesuaian dalam pengolahan data statistik.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Bagian Ortala, Sekretariat Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Melakukan identifikasi, pengelolaan, pemutakhiran, dan penataan data serta metadata indikator kinerja utama (IKU) untuk mendukung ketersediaan data statistik dan informasi kinerja organisasi.', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Mengelola dan menginventarisasi data serta informasi statistik yang menjadi dasar penyusunan dan pemantauan Rencana Kinerja Tahunan (RKT)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Mengelola data indikator kinerja pada dokumen Perjanjian Kinerja Tahunan (PKT), melakukan verifikasi ketersediaan data, serta memastikan konsistensi konsep, definisi, dan sumber data indikator.', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Mengelola dan memutakhirkan data pendukung Rencana Aksi (Renaksi) serta menyusun informasi statistik yang diperlukan untuk pemantauan pencapaian target kinerja.', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan pengumpulan, pengolahan, validasi, dan penyajian data hasil monitoring capaian kinerja sesuai indikator pada Perjanjian Kinerja Tahunan (PKT).', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Mengelola dan memvalidasi data statistik pendukung Laporan Kinerja Instansi Pemerintah (LKjIP), termasuk melakukan pemeriksaan konsistensi data, indikator, target, dan realisasi kinerja.', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 110],
            ['nama' => 'Melakukan pengumpulan, pengolahan, dan penyajian data statistik hasil pelaksanaan kegiatan sebagai bahan penyusunan Laporan Pelaksanaan Kegiatan (LPK).', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Mengelola dan memutakhirkan data statistik terkait pelaksanaan program/kegiatan, termasuk melakukan validasi dan penyajian data berdasarkan klasifikasi atau indikator yang telah ditetapkan.', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Mengidentifikasi dan mendokumentasikan kebutuhan, alur, sumber, serta penggunaan data statistik dalam proses bisnis unit kerja untuk mendukung standardisasi dan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Mengelola dan menyajikan informasi statistik hasil kegiatan melalui media website, termasuk melakukan pemutakhiran data, metadata, dan materi informasi statistik yang akan didiseminasikan.', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Melaksanakan tugas kedinasan lain yang diberikan pimpinan sesuai dengan bidang keahlian Statistisi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Dokumen pengelolaan data dan metadata indikator kinerja utama (IKU)', 'Dokumen'],
            ['Dokumen data dan informasi statistik dasar Rencana Kinerja Tahunan (RKT)', 'Dokumen'],
            ['Dokumen data indikator kinerja pada Perjalanan Kinerja Tahunan (PKT)', 'Dokumen'],
            ['Dokumen data pendukung Rencana Aksi (Renaksi) dan informasi statistik target', 'Dokumen'],
            ['Dokumen hasil monitoring capaian kinerja sesuai indikator PKT', 'Dokumen'],
            ['Dokumen data statistik pendukung Laporan Kinerja Instansi Pemerintah (LKjIP)', 'Dokumen'],
            ['Dokumen data statistik hasil pelaksanaan kegiatan/Laporan Pelaksanaan Kegiatan (LPK)', 'Dokumen'],
            ['Dokumen data statistik terkait pelaksanaan program/kegiatan', 'Dokumen'],
            ['Dokumen alur, sumber, dan standar pengelolaan data statistik proses bisnis', 'Dokumen'],
            ['Dokumen informasi statistik hasil kegiatan untuk publikasi/website', 'Dokumen'],
            ['Dokumen pelaksanaan tugas kedinasan lain bidang keahlian Statistisi', 'Dokumen'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Data kinerja, metadata IKU, dan informasi statistik organisasi', 'tp' => [1]],
            ['nama' => 'Data statistik dasar dan dokumen RKT', 'tp' => [2]],
            ['nama' => 'Dokumen PKT dan daftar indikator kinerja', 'tp' => [3]],
            ['nama' => 'Data pendukung Renaksi dan data target kinerja', 'tp' => [4]],
            ['nama' => 'Data hasil monitoring capaian kinerja', 'tp' => [5]],
            ['nama' => 'Data statistik pendukung dan laporan capaian kinerja', 'tp' => [6]],
            ['nama' => 'Data statistik hasil pelaksanaan kegiatan', 'tp' => [7]],
            ['nama' => 'Data statistik program/kegiatan dan sistem klasifikasi data', 'tp' => [8]],
            ['nama' => 'Standar operasional, alur proses bisnis, dan instrumen pendataan', 'tp' => [9]],
            ['nama' => 'Data statistik terolah dan materi publikasi', 'tp' => [10]],
            ['nama' => 'Instruksi pimpinan dan regulasi teknis terkait', 'tp' => [11]],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Komputer / Laptop dan Koneksi Jaringan Internet',
            'Perangkat Lunak Pengolah Data / Statistik (Excel, SPSS, R, Stata, Google Workspace, dll.)',
            'Aplikasi Sistem Informasi Kinerja / Database Data Statistik',
            'Alat Tulis Kantor (ATK) dan Perangkat Pencetak (Printer/Scanner)',
            'Pedoman Teknis Pengelolaan Data Statistik, IKU, dan Juknis Kinerja',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 284: Pranata Humas Ahli Muda
    // ==========================================
    private function seedJab284(): void
    {
        $ut = $this->upsertUt(284, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Organisasi dan Tata Laksana',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pelayanan informasi dan kehumasan yang meliputi perencanaan program, pelayanan informasi, hubungan internal dan eksternal, audit komunikasi kehumasan, serta pengembangan pelayanan informasi dan kehumasan sesuai dengan standar dan ketentuan yang berlaku.',
            'pendidikan_formal' => 'S-1/D-IV Ilmu Komunikasi / Hubungan Masyarakat / Jurnalistik / Media / Sosial Politik atau bidang ilmu terkait yang relevan dengan tugas pelayanan informasi dan kehumasan.',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Pengalaman dalam pengolahan media, pelayanan informasi publik, pelaksanaan hubungan masyarakat/kemitraan media, dan audit komunikasi.',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Keterampilan komunikasi publik, pengelolaan dan penyajian informasi organisasi, penulisan dan penyusunan bahan publikasi, pengelolaan media komunikasi dan media digital, dokumentasi kegiatan, monitoring pemberitaan, analisis isu, penyusunan bahan komunikasi pimpinan, koordinasi dengan pemangku kepentingan, serta penyusunan laporan kegiatan kehumasan untuk mendukung pelaksanaan organisasi dan tata laksana.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'kelas_jabatan' => 17,
            'tanggung_jawab' => [
                'Menjamin keakuratan, keabsahan, dan keandalan materi pelayanan informasi serta publikasi',
                'Menjamin kesesuaian pelaksanaan kegiatan kehumasan dengan regulasi keterbukaan informasi publik (KIP) dan standar pelayanan publik yang berlaku.',
                'Menjamin konsistensi, keandalan, dan sinkronisasi publikasi informasi antar-dokumen kinerja dan program Ortala (IKU, RKT, PKT, Renaksi, LKjIP).',
                'Menjamin ketepatan penggunaan strategi komunikasi, estetika, dan kebahasaan dalam penyusunan konten publikasi/kehumasan.',
                'Menjaga objektivitas, netralitas, dan profesionalisme dalam penyampaian informasi publik serta pengolahan isu publik.',
                'Menjaga kerahasiaan data, informasi, dan dokumen internal/kedinasan yang bersifat rahasia.',
                'Menyelesaikan penyusunan materi publikasi, pengelolaan media (cetak, website, medsos), dan penyusunan laporan kehumasan tepat waktu.',
                'Mempertanggungjawabkan hasil analisis isu publik, pengolahan materi media, dan laporan audit komunikasi yang disusun.',
                'Menindaklanjuti hasil evaluasi program kehumasan, advokasi hubungan kelembagaan, dan permohonan informasi publik.',
                'Menyusun dokumentasi, arsip berita/konten, dan laporan hasil pelaksanaan kegiatan pelayanan informasi dan kehumasan Ortala.',
            ],
            'wewenang' => [
                'Meminta data, bahan berita, dan informasi publik yang diperlukan dari unit kerja/instansi terkait.',
                'Melakukan verifikasi, telaah, dan penyuntingan (editing) terhadap materi publikasi serta informasi kehumasan sebelum disebarluaskan.',
                'Melakukan analisis isu publik, audit komunikasi, serta evaluasi terhadap efektivitas saluran komunikasi dan media publikasi.',
                'Memberikan masukan dan rekomendasi strategi komunikasi publik terkait kebijakan Ortala (seperti kelas pengadilan, SOP, dan RB).',
                'Mengusulkan penyempurnaan alur, model, dan standar pelayanan informasi publik (PPID) serta tata kelola media publikasi.',
                'Melakukan koordinasi dan hubungan kerja sama dengan pihak pers/media massa, unit kerja internal, dan pemangku kepentingan (stakeholders).',
                'Memberikan pertimbangan, saran teknis kehumasan, atau pendapat profesional dalam forum rapat dan penanganan sengketa informasi.',
                'Mengakses portal resmi, sistem informasi KIP, database kehumasan, dan akun media sosial resmi instansi sesuai kewenangan.',
                'Mengusulkan alternatif solusi atau strategi penanganan kasus/masalah komunikasi dan klarifikasi isu negatif di publik.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Bagian Ortala, Sekretariat Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menyusun rencana kerja pengembangan pelayanan informasi dan kehumasan terkait program kerja Bagian Ortala (IKU, RKT, PKT, dan Renaksi Ditjen Badilag)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Mengikuti rapat pimpinan yang berkaitan dengan pelayanan informasi dan kehumasan dalam rangka koordinasi pelaksanaan program tatalaksana dan reformasi birokrasi', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Mengevaluasi program pelayanan informasi dan kehumasan terkait capaian kinerja, pemantauan Renaksi, dan penyusunan LKjIP', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Mengolah isu publik dan isu hubungan internal terkait kebijakan pembentukan/kenaikan kelas Pengadilan Agama, SOP, dan Manajemen Risiko', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Menyelenggarakan penerbitan materi pelayanan informasi untuk media cetak sebagai anggota dewan redaksi (seperti usulan/draft Majalah Peradilan Agama)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Membuat laporan kegiatan pelayanan informasi dan kehumasan yang bersifat program, rutin, dan berkala pada Bagian Ortala Ditjen Badilag', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 110],
            ['nama' => 'Mengevaluasi model layanan informasi dan kehumasan dalam rangka peningkatan kelas pengadilan dan optimalisasi standar pelayanan publik', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Menyelenggarakan penerbitan materi pelayanan informasi untuk media daring (online) sebagai anggota dewan redaksi melalui pengelolaan konten website Ortala', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Menyelenggarakan penerbitan materi pelayanan informasi untuk media elektronik sebagai anggota dewan redaksi melalui pengelolaan media sosial Ortala/Badilag', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Mengevaluasi pelaksanaan advokasi hubungan kelembagaan, hubungan eksternal, dan hubungan internal terkait JDIH dan keorganisasian', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Menelaah bahan untuk pelaksanaan Keterbukaan Informasi Publik (KIP) di lingkungan peradilan agama', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Melaksanakan tugas kedinasan lain yang diberikan oleh pimpinan sesuai dengan bidang kehumasan', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 120],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Dokumen rencana kerja pengembangan pelayanan informasi dan kehumasan Ortala', 'Dokumen'],
            ['Laporan/Laporan Hasil Pelaksanaan Rapat Pimpinan bidang pelayanan informasi dan tatalaksana', 'Laporan / Kegiatan'],
            ['Dokumen evaluasi program pelayanan informasi, capaian kinerja, dan LKjIP', 'Dokumen'],
            ['Dokumen pengolahan isu publik dan isu internal terkait kebijakan kelas pengadilan, SOP, dan Manajemen Risiko', 'Dokumen'],
            ['Dokumen draft/usulan penerbitan materi pelayanan informasi media cetak (Majalah Peradilan Agama)', 'Dokumen'],
            ['Dokumen laporan kegiatan pelayanan informasi dan kehumasan (program, rutin, dan berkala)', 'Dokumen'],
            ['Dokumen evaluasi model layanan informasi dan kehumasan standar pelayanan publik', 'Dokumen'],
            ['Dokumen materi publikasi dan pengelolaan konten media daring (website Ortala)', 'Dokumen'],
            ['Dokumen materi publikasi dan pengelolaan konten media elektronik (media sosial Ortala/Badilag)', 'Dokumen'],
            ['Dokumen evaluasi advokasi hubungan kelembagaan, internal/eksternal, dan JDIH', 'Dokumen'],
            ['Dokumen telaahan bahan pelaksanaan Keterbukaan Informasi Publik (KIP)', 'Dokumen'],
            ['Laporan pelaksanaan tugas kedinasan lain bidang kehumasan', 'Laporan / Kegiatan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Renstra, IKU, RKT, PKT, dan Renaksi Ditjen Badilag', 'tp' => [1]],
            ['nama' => 'Agenda rapat, bahan arahan pimpinan, dan isu-isu tatalaksana/RB', 'tp' => [2]],
            ['nama' => 'Data capaian kinerja, laporan pemantauan Renaksi, dan draft LKjIP', 'tp' => [3]],
            ['nama' => 'Data kebijakan kenaikan kelas pengadilan, dokumen SOP, dan draft MR', 'tp' => [4]],
            ['nama' => 'Artikel, naskah berita, liputan kegiatan, dan materi Majalah Peradilan Agama', 'tp' => [5]],
            ['nama' => 'Data kegiatan bulanan/tahunan, dokumentasi acara, dan laporan unit kerja', 'tp' => [6]],
            ['nama' => 'Hasil survei kepuasan masyarakat, standar pelayanan, dan regulasi KIP', 'tp' => [7]],
            ['nama' => 'Informasi publik, rilis berita, dan materi kegiatan Ortala', 'tp' => [8]],
            ['nama' => 'Konten berita, grafis, video, dan narasi kebijakan Ortala', 'tp' => [9]],
            ['nama' => 'Berkas kerja sama, data JDIH, dan dokumen hubungan antarlembaga', 'tp' => [10]],
            ['nama' => 'Permohonan informasi publik, materi sengketa informasi, dan regulasi KIP', 'tp' => [11]],
            ['nama' => 'Disposisi pimpinan, surat tugas, dan arahan kedinasan', 'tp' => [12]],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Komputer / Laptop dan Koneksi Jaringan Internet',
            'Perangkat Lunak Desain, Jurnalistik, Pengolah Kata, & Analitik (MS Office, Adobe Photoshop/Canva, CMS Website, Social Media Analytics)',
            'Aplikasi Keterbukaan Informasi Public (PPID), Portal Website Badilag, dan Platform Media Sosial Resmi',
            'Alat Tulis Kantor (ATK) dan Perangkat Pencetak (Printer/Scanner)',
            'PermenPAN-RB No. 6/2014, Pedoman Kehumasan, Standar Pelayanan Publik, dan Regulasi KIP',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 285: Pranata Komputer Ahli Muda
    // ==========================================
    private function seedJab285(): void
    {
        $ut = $this->upsertUt(285, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Organisasi dan Tata Laksana',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan analisis, pengembangan, pengelolaan, integrasi, pemeliharaan, pengamanan, dan evaluasi sistem informasi serta data tenaga teknis Peradilan Agama dalam rangka mendukung penyediaan data dan informasi yang akurat, terintegrasi, aman, dan berkualitas sebagai bahan evaluasi dan pengambilan keputusan',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) Sistem Informasi. Teknologi Informasi, Teknik Elektro, Teknik Informatika, Manajemen Informatika',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => "- Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)\n- Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)\n- Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun",
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu menganalisis kebutuhan dan permasalahan teknologi informasi, mengolah dan menganalisis data, mengelola basis data, mengembangkan dan menguji aplikasi, melakukan integrasi serta pemeliharaan sistem, menerapkan keamanan informasi, melakukan troubleshooting, menyusun dokumentasi dan spesifikasi teknis, serta memberikan konsultasi dan dukungan teknis.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'kelas_jabatan' => 17,
            'tanggung_jawab' => [
                'Kebenaran dan keakuratan hasil pengolahan data',
                'Keamanan dan kerahasiaan data yang dikelola sesuai kewenangan',
                'Ketersediaan dan kualitas database',
                'Keandalan aplikasi yang menjadi tanggung jawabnya',
                'Ketepatan hasil analisis dan penyajian data',
                'Ketepatan waktu penyelesaian pekerjaan teknis',
                'Kelengkapan dokumentasi teknis',
                'Kesesuaian pengembangan sistem dengan kebutuhan pengguna',
                'Keandalan proses integrasi dan pertukaran data',
                'Tindak lanjut atas permasalahan sistem dan data',
            ],
            'wewenang' => [
                'Mengakses data dan sistem sesuai hak akses',
                'Melakukan pengolahan dan pemutakhiran data sesuai kewenangan',
                'Melakukan pengujian aplikasi',
                'Mengusulkan perbaikan sistem',
                'Mengusulkan perbaikan kualitas data',
                'Memberikan rekomendasi teknis terkait sistem informasi',
                'Meminta data pendukung kepada unit terkait sesuai prosedur',
                'Melakukan monitoring terhadap sistem yang menjadi tanggung jawabnya',
                'Memberikan dukungan teknis kepada pengguna',
                'Menyampaikan hasil analisis dan evaluasi sistem kepada pimpinan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'melakukan pengukuran performa teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'menyusun rencana pembiayaan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'menyusun strategi operasional rencana teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'mengelola kebutuhan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Menyusun portofolio layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Mengelola portofolio layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'mengelola penyedia jasa atau barang untuk layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'mengelola kapasitas layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'menyusun perencanaan transisi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'mengelola perubahan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'mengelola aset dan konfigurasi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Mengelola pengetahuan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Melakukan validasi, pengujian, dan evaluasi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'mengelola rilis dan deployment layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'mengelola event kegiatan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'mengelola insiden kegiatan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rekomendasi persetujuan arsitektur data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rencana kegiatan layanan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'melakukan supervisi terhadap organisasi dan staf pengelola data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan evaluasi pelaksanaan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun bahan sosialisasi tentang pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan sosialisasi tentang pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'menyusun model data instansi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'melakukan analisis model data instansi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'menyusun arsitektur teknologi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan perancangan data model', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan perancangan business intelligence', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun prosedur pengujian rancangan layanan akses data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan perancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan evaluasi hasil pengujian rancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun prosedur pengujian validasi kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rencana backup dan pemulihan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun kebutuhan teknologi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan implementasi data mining', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'menyusun kebutuhan atau standar keamanan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun definisi kontrol atau prosedur keamanan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis perilaku akses pengguna', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'melakukan analisis awal untuk kebutuhan audit teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan pengujian, verifikasi, atau validasi terhadap data audit teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan review dokumen manajemen risiko', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'melakukan pengukuran risiko', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'menyusun solusi teknis penanganan risiko', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis kebutuhan pengguna sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis kondisi sistem jaringan komputer kompleks yang sedang berjalan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'membuat rancangan logis (logical design) sistem jaringan komputer', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'membuat rancangan fisik (physical design) sistem jaringan komputer', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rancangan uji coba sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan evaluasi uji coba sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis permasalahan dari hasil pemantauan (monitoring) jaringan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'menyusun prosedur keamanan jaringan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun petunjuk teknis sistem jaringan komputer dan keamanan jaringan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan pemeriksaan kepatuhan terhadap kebijakan keamanan jaringan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rencana pengoperasian infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun kerangka acuan kerja', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan evaluasi proposal teknis penyedia barang atau jasa infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusunrencana pemeliharaan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis permasalahan dari hasil pemantauan (monitoring) kinerja infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun usulan pembangunan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rencana studi kelayakan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan studi kelayakan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan identifikasi kebutuhan pengguna sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan pemodelan proses sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'membuat algoritma pemrograman', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun definisi rule validasi pada program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun skenario uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan pemeriksaan dan analisis hasil uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan pemantauan (monitoring) kinerja aplikasi sistem informasi di lingkungan instansi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rencana studi kelayakan untuk pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan studi kelayakan untuk pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun prosedur pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun petunjuk teknis pelaksanaan pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan pemantauan (monitoring) pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan evaluasi pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis data spasial', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun skenario uji coba program multimedia', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['dokumen hasil pengukuran performa teknologi', 'Laporan'],
            ['dokumen rencana pembiayaan teknologi informasi', 'Laporan'],
            ['dokumen strategi operasional rencana teknologi informasi', 'Laporan'],
            ['dokumen kebutuhan layanan teknologi informasi', 'Laporan'],
            ['dokumen portofolio layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan portofolio layanan teknologi informasi', 'Dokumen'],
            ['dokumen pengelolaan penyedia jasa atau barang layanan', 'Laporan'],
            ['laporan pengelolaan kapasitas layanan teknologi informasi', 'Laporan'],
            ['dokumen perencanaan transisi layanan teknologi informasi', 'Laporan'],
            ['dokumen perubahan layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan aset dan konfigurasi layanan teknologi', 'Laporan'],
            ['laporan pengelolaan pengetahuan layanan teknologi informasi', 'Dokumen'],
            ['dokumen hasil validasi, pengujian, dan evaluasi layanan teknologi informasi', 'Laporan'],
            ['laporan rilis dan deployment layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan event kegiatan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan insiden kegiatan teknologi informasi', 'Laporan'],
            ['dokumen rekomendasi persetujuan arsitektur data', 'Laporan'],
            ['proposal kegiatan layanan pengelolaan data', 'Dokumen'],
            ['surat tugas dan laporan supervisi terhadap organisasi dan staf pengelola data', 'Laporan'],
            ['dokumen hasil evaluasi pelaksanaan pengelolaan data', 'Laporan'],
            ['kumpulan bahan sosialisasi tentang pengelolaan data', 'Laporan'],
            ['laporan pelaksanaan sosialisasi tentang pengelolaan data', 'Laporan'],
            ['dokumen model data instansi', 'Laporan'],
            ['dokumen hasil analisis model data instansi', 'Dokumen'],
            ['dokumen arsitektur teknologi data', 'Laporan'],
            ['dokumen rancangan data model', 'Laporan'],
            ['dokumen rancangan business intelligence', 'Laporan'],
            ['dokumen hasil analisis kebutuhan informasi', 'Laporan'],
            ['dokumen prosedur pengujian rancangan layanan akses data', 'Laporan'],
            ['dokumen rancangan integrasi data', 'Dokumen'],
            ['dokumen evaluasi hasil pengujian rancangan integrasi data', 'Laporan'],
            ['dokumen prosedur pengujian validasi kebutuhan informasi', 'Laporan'],
            ['dokumen rencana backup dan pemulihan data', 'Laporan'],
            ['dokumen kebutuhan teknologi data', 'Laporan'],
            ['dokumen implementasi data mining', 'Laporan'],
            ['dokumen kebutuhan atau standar keamanan data', 'Dokumen'],
            ['dokumen definisi kontrol atau prosedur keamanan data', 'Laporan'],
            ['dokumen hasil analisis perilaku akses pengguna', 'Laporan'],
            ['dokumen hasil analisis awal untuk kebutuhan audit teknologi informasi', 'Laporan'],
            ['laporan pengujian, verifikasi, atau validasi terhadap data audit teknologi informasi', 'Laporan'],
            ['laporan hasil review dokumen manajemen risiko', 'Laporan'],
            ['dokumen hasil pengukuran risiko', 'Dokumen'],
            ['dokumen solusi teknis penanganan risiko', 'Laporan'],
            ['dokumen hasil analisis kebutuhan pengguna sistem jaringan komputer kompleks', 'Laporan'],
            ['dokumen hasil analisis kondisi sistem jaringan komputer kompleks yang sedang berjalan', 'Laporan'],
            ['dokumen rancangan logis sistem jaringan komputer', 'Laporan'],
            ['dokumen rancangan fisik sistem jaringan komputer', 'Laporan'],
            ['dokumen rancangan uji coba sistem jaringan kompleks', 'Dokumen'],
            ['dokumen hasil evaluasi uji coba sistem jaringan komputer kompleks', 'Laporan'],
            ['dokumen hasil analisis permasalahan dari hasil pemantauan jaringan', 'Laporan'],
            ['dokumen prosedur keamanan jaringan', 'Laporan'],
            ['buku petunjuk teknis sistem jaringan komputer dan keamanan jaringan', 'Laporan'],
            ['dokumen hasil pemeriksaan kepatuhan terhadap kebijakan keamanan jaringan', 'Laporan'],
            ['dokumen rencana pengoperasian infrastruktur teknologi informasi', 'Dokumen'],
            ['dokumen kerangka acuan kerja', 'Laporan'],
            ['dokumen hasil evaluasi proposal teknis penyedia barang atau jasa infrastruktur teknologi informasi', 'Laporan'],
            ['dokumen rencana pemeliharaan infrastruktur teknologi informasi', 'Laporan'],
            ['dokumen hasil analisis permasalahan dari hasil pemantauan kinerja infrastruktur teknologi informasi', 'Laporan'],
            ['dokumen usulan pembangunan sistem informasi', 'Laporan'],
            ['proposal rencana studi kelayakan sistem informasi', 'Dokumen'],
            ['dokumen hasil studi kelayakan sistem informasi', 'Laporan'],
            ['dokumen hasil identifikasi kebutuhan pengguna sistem informasi', 'Laporan'],
            ['dokumen hasil analisis sistem informasi', 'Laporan'],
            ['dokumen hasil pemodelan proses sistem informasi', 'Laporan'],
            ['dokumen algoritma program buku petunjuk teknis sistem jaringan', 'Laporan'],
            ['dokumen rule validasi pada program aplikasi sistem informasi', 'Seluruh butir kegiatan dalam uraian tugas'],
            ['dokumen skenario uji coba sistem informasi', 'Laporan'],
            ['laporan hasil pemeriksaan dan analisis hasil uji coba sistem informasi', 'Laporan'],
            ['laporan pemantauan kinerja aplikasi sistem informasi di lingkungan instansi', 'Laporan'],
            ['proposal rencana studi kelayakan pengolahan data', 'Laporan'],
            ['dokumen hasil studi kelayakan pengolahan data', 'Dokumen'],
            ['dokumen prosedur pengolahan data', 'Laporan'],
            ['buku petunjuk teknis pelaksanaan pengolahan data', 'Laporan'],
            ['laporan hasil pemantauan pengolahan data', 'Laporan'],
            ['dokumen hasil evaluasi pengolahan data', 'Laporan'],
            ['dokumen hasil analisis data spasial dokumen hasil analisis sistem informasi', 'Dokumen'],
            ['dokumen skenario uji coba program multimedia', 'Seluruh butir kegiatan dalam uraian tugas'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Rencana Pedoman Kerja untuk Penyusunan program kerja', 'tp' => [1, 2, 3]],
            ['nama' => 'POK untuk Penjadualan kegiatan dan penyusunan rencana kerja', 'tp' => [4, 5, 6]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => range(1, 77), 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 77), 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 77), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => range(1, 77), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan', 'tp' => range(1, 77), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 77), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'Disposisi Pimpinan',
            'SOP serta Peraturan yang berlaku',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }
}