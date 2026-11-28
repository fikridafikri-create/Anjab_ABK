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

class PengembanganUraianTugasSeeder extends Seeder
{
    /**
     * Seeder untuk seluruh 32 Formasi Jabatan di:
     * 1. Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama (ID 369 - 395, 27 jabatan)
     * 2. Sub Bagian Tata Usaha Tenaga Teknis (ID 412 - 416, 5 jabatan)
     * berdasarkan dokumen resmi "PENGEMBANGAN - KESELURUHAN" (128 halaman).
     */
    public function run(): void
    {
        DB::transaction(function () {
            // Group A: Sub Direktorat Pengembangan Tenaga Teknis (ID 369 - 373)
            $this->seedJab369(); // Kasubdit Pengembangan (DJA.2.03)
            $this->seedJab370(); // Analis SDM Muda
            $this->seedJab371(); // Analis Kebijakan Muda
            $this->seedJab372(); // Analis Bangkom Muda
            $this->seedJab373(); // Prakom Muda

            // Group B: Seksi Peningkatan Mutu Hakim (ID 374 - 380)
            $this->seedJab374(); // Kasi Mutu Hakim (DJA.2.03.01)
            $this->seedAnalisKebijakanPertama(375, 'Kepala Seksi Peningkatan Mutu Hakim');
            $this->seedAnalisSdmPertama(376, 'Kepala Seksi Peningkatan Mutu Hakim');
            $this->seedPrakomPertama(377, 'Kepala Seksi Peningkatan Mutu Hakim');
            $this->seedAnalisBangkomPertama(378, 'Kepala Seksi Peningkatan Mutu Hakim');
            $this->seedPenataLayanan(379, 'Kepala Seksi Peningkatan Mutu Hakim');
            $this->seedPengolahData(380, 'Kepala Seksi Peningkatan Mutu Hakim');

            // Group C: Seksi Peningkatan Mutu Panitera dan Jurusita (ID 381 - 388)
            $this->seedJab381(); // Kasi Mutu Panitera JS (DJA.2.03.02)
            $this->seedAnalisKebijakanPertama(382, 'Kepala Seksi Peningkatan Mutu Panitera dan Jurusita');
            $this->seedAnalisSdmPertama(383, 'Kepala Seksi Peningkatan Mutu Panitera dan Jurusita');
            $this->seedPrakomPertama(384, 'Kepala Seksi Peningkatan Mutu Panitera dan Jurusita');
            $this->seedAnalisBangkomPertama(385, 'Kepala Seksi Peningkatan Mutu Panitera dan Jurusita');
            $this->seedArsiparisPertama(386, 'Kepala Seksi Peningkatan Mutu Panitera dan Jurusita');
            $this->seedPenataLayanan(387, 'Kepala Seksi Peningkatan Mutu Panitera dan Jurusita');
            $this->seedPengolahData(388, 'Kepala Seksi Peningkatan Mutu Panitera dan Jurusita');

            // Group D: Seksi Evaluasi dan Rasionalisasi (ID 389 - 395)
            $this->seedJab389(); // Kasi Evaluasi & Rasionalisasi (DJA.2.03.03)
            $this->seedAnalisKebijakanPertama(390, 'Kepala Seksi Evaluasi dan Rasionalisasi');
            $this->seedAnalisSdmPertama(391, 'Kepala Seksi Evaluasi dan Rasionalisasi');
            $this->seedPrakomPertama(392, 'Kepala Seksi Evaluasi dan Rasionalisasi');
            $this->seedJab393(); // Statistisi Ahli Pertama
            $this->seedPenataLayanan(394, 'Kepala Seksi Evaluasi dan Rasionalisasi');
            $this->seedPengolahData(395, 'Kepala Seksi Evaluasi dan Rasionalisasi');

            // Group E: Sub Bagian Tata Usaha Tenaga Teknis (ID 412 - 416)
            $this->seedJab412(); // Kasubbag Tata Usaha (DJA.2.03.04)
            $this->seedArsiparisPertama(413, 'Kepala Subbagian Tata Usaha Tenaga Teknis Peradilan Agama');
            $this->seedPenataLayanan(414, 'Kepala Subbagian Tata Usaha Tenaga Teknis Peradilan Agama');
            $this->seedPengolahData(415, 'Kepala Subbagian Tata Usaha Tenaga Teknis Peradilan Agama');
            $this->seedJab416(); // Pengadministrasi Perkantoran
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
            ['bahaya' => 'Stres', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Ambeien', 'penyebab' => 'Terlalu sering duduk'],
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

    private function defaultRisikoOperasional(): array
    {
        return [
            ['bahaya' => 'Depresive Disorder', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Hemoroid', 'penyebab' => 'Terlalu sering duduk'],
            ['bahaya' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Gastritis', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Penyakit Mata (Miopia, Hipermetropia, Astigmatisme)', 'penyebab' => 'Terlalu sering menatap layar PC/Laptop'],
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
    // 1. KEPALA SUB DIREKTORAT PENGEMBANGAN TENAGA TEKNIS PERADILAN AGAMA (ID 369) - Hal 3-6
    // ==========================================
    private function seedJab369(): void
    {
        $ut = $this->upsertUt(369, [
            'kode_jabatan' => 'DJA.2.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin pelaksanaan kegiatan Penyiapan Bahan Perumusan, Standar, Norma, kriterisa dan prosedur dan Bimbingan Teknis serta analis kebutuhan pengembangan dan peningkatan mutu hakim.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKA atau yang setara'],
            'pengalaman_kerja' => '- Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang perencanaan dan keuangan',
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
                'Menjamin terlaksananya tugas di bidang pengembangan tenaga teknis peradilan agama',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang pengembangan tenaga teknis peradilan agama',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab bagian pengembangan tenaga teknis peradilan agama',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Mengkoordinir kegiatan pengembangan tenaga teknis peradilan agama secara profesional, akuntabel, efektif, dan efisien, dan berkelanjutan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 60],
            ['nama' => 'Mengkoordinir pengembangan tenaga teknis peradilan agama melalui jalur pendidikan dan pelatihan', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Mengkoordinir ketatausahaan dan rumah tangga direktorat pembinaan tenaga teknis peradilan agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Mengkoordinir penyelesaian penerbitan tugas belajar tenaga teknis peradilan agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Laporan pelaksanaan bimtek', 'Laporan'],
            ['Daftar calon peserta pendidikan dan pelatihan', 'Laporan'],
            ['Laporan ketatausahaan', 'Laporan'],
            ['Konsep SK tugas belajar', 'Laporan'],
            ['Tugas tambahan lainnya', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Regulasi terkait pengembangan tenaga teknis peradilan agama, undangan dan daftar hadir peserta', 'tp' => [1]],
            ['nama' => 'Regulasi terkait dan surat permintaan peserta pendidikan dan pelatihan', 'tp' => [2]],
            ['nama' => 'Regulasi terkait dan data terkait penatausahan', 'tp' => [3]],
            ['nama' => 'Regulasi terkait dan dokumen usulan permohonan tugas belajar', 'tp' => [4]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [5]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [1,2,3,4,5], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan', 'tp' => [1,2,3,4,5], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian perencanaan dan keuangan', 'tp' => [1,2,3,4,5], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [1,2,3,4,5], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Aplikasi dan sistem informasi terkait',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // 2. ANALIS SDM APARATUR AHLI MUDA (ID 370) - Hal 7-10
    // ==========================================
    private function seedJab370(): void
    {
        $ut = $this->upsertUt(370, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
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
    // 3. ANALIS KEBIJAKAN AHLI MUDA (ID 371) - Hal 11-14
    // ==========================================
    private function seedJab371(): void
    {
        $ut = $this->upsertUt(371, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan analisis kebijakan melalui identifikasi isu strategis, pengumpulan dan pengolahan data, penyusunan kajian kebijakan, analisis alternatif kebijakan, evaluasi implementasi kebijakan, serta penyusunan rekomendasi kebijakan sebagai bahan pengambilan keputusan pimpinan dalam rangka peningkatan kualitas penyelenggaraan tugas dan fungsi organisasi.',
            'pendidikan_formal' => 'Minimal S-1/D-IV sesuai ketentuan jabatan bidang Administrasi Negara/Publik, Kebijakan Publik, Manajemen, Hukum, Ilmu Pemerintahan, Sosial, Ekonomi, atau bidang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Pengalaman pada bidang analisis kebijakan sesuai persyaratan jabatan',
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
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Mengidentifikasi dan merumuskan isu kebijakan di bidang organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Mengumpulkan data dan informasi terkait kelembagaan, tata laksana, proses bisnis, dan kebijakan organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menginventarisasi peraturan perundang-undangan dan kebijakan yang berkaitan dengan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 20],
            ['nama' => 'Mengolah dan memvalidasi data sebagai bahan analisis kebijakan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan analisis permasalahan organisasi dan tata laksana berdasarkan data dan informasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan analisis struktur organisasi, tugas dan fungsi unit kerja', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 20],
            ['nama' => 'Melakukan analisis proses bisnis dan tata laksana organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan analisis jabatan dan analisis beban kerja sesuai kebutuhan organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun alternatif kebijakan berdasarkan hasil analisis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun rekomendasi kebijakan di bidang organisasi dan tata laksana', 'satuan' => 'Naskah', 'jml' => 6, 'jam' => 20],
            ['nama' => 'Menyiapkan bahan penyusunan dan penyempurnaan kebijakan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 20],
            ['nama' => 'Melakukan koordinasi dan konsultasi dengan unit kerja terkait dalam pelaksanaan analisis kebijakan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan pengkajian terhadap usulan perubahan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan pemantauan pelaksanaan kebijakan organisasi dan tata laksana', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan evaluasi terhadap pelaksanaan kebijakan organisasi dan tata laksana', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengidentifikasi dampak dan permasalahan yang timbul dari kebijakan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun bahan perbaikan dan penyempurnaan kebijakan berdasarkan hasil evaluasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 20],
            ['nama' => 'Menyusun bahan paparan, matriks, telaahan, dan bahan rapat terkait kebijakan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 20],
            ['nama' => 'Memberikan rekomendasi dan masukan teknis dalam pembahasan permasalahan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun laporan pelaksanaan analisis dan rekomendasi kebijakan', 'satuan' => 'Laporan', 'jml' => 6, 'jam' => 20],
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
            ['nama' => 'Kebijakan pemerintah', 'tp' => [1,2,4,11,15,17]],
            ['nama' => 'Kebijakan internal organisasi', 'tp' => [1,2,4,11,15,17]],
            ['nama' => 'Struktur organisasi', 'tp' => [2,6,7,14]],
            ['nama' => 'Tugas dan fungsi unit kerja', 'tp' => [6,7]],
            ['nama' => 'Data kepegawaian, Jabatan, data beban kerja', 'tp' => [8,9]],
            ['nama' => 'Hasil monitoring dan evaluasi', 'tp' => [15,17]],
            ['nama' => 'Laporan pelaksanaan kegiatan', 'tp' => [17,18,20]],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Instrumen analisis kebijakan',
            'Aplikasi pengolah dokumen',
            'Peraturan tentang SOTK instansi',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // 4. ANALIS PENGEMBANGAN KOMPETENSI ASN AHLI MUDA (ID 372) - Hal 15-18
    // ==========================================
    private function seedJab372(): void
    {
        $ut = $this->upsertUt(372, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan analisis dan pengembangan kompetensi ASN melalui kegiatan identifikasi kebutuhan kompetensi, penyusunan desain program pengembangan kompetensi, pengorganisasian program, pengendalian dan evaluasi pelaksanaan pengembangan kompetensi, serta memberikan konsultasi pengembangan kompetensi ASN dalam rangka meningkatkan kualitas dan profesionalisme aparatur.',
            'pendidikan_formal' => 'Minimal S-1/D-IV rumpun ilmu yang relevan seperti manajemen, psikologi, hukum, ekonomi, sosial-politik, administrasi, pendidikan, atau bidang terkait',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Memiliki pengalaman dalam bidang pengembangan kompetensi ASN/manajemen SDM aparatur',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melaksanakan analisis pengembangan kompetensi ASN melalui kegiatan identifikasi kebutuhan kompetensi, pemetaan dan analisis kesenjangan kompetensi, penyusunan desain program pengembangan, monitoring, evaluasi, pengolahan data, penyusunan rekomendasi, serta konsultasi pengembangan kompetensi guna meningkatkan kualitas dan profesionalisme ASN.',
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
                'Ketepatan hasil analisis kebutuhan pengembangan kompetensi ASN.',
                'Akurasi data dan informasi kompetensi pegawai.',
                'Kesesuaian desain program pengembangan kompetensi dengan kebutuhan organisasi.',
                'Kualitas hasil evaluasi program pengembangan kompetensi.',
                'Ketepatan rekomendasi pengembangan kompetensi ASN.',
                'Kerahasiaan data pegawai yang dikelola sesuai kewenangan.',
            ],
            'wewenang' => [
                'Mengakses data ASN yang diperlukan untuk analisis pengembangan kompetensi sesuai kewenangan.',
                'Melakukan pengolahan dan analisis data kompetensi ASN.',
                'Menyusun bahan rekomendasi pengembangan kompetensi.',
                'Memberikan konsultasi teknis pengembangan kompetensi ASN.',
                'Melakukan evaluasi pelaksanaan program pengembangan kompetensi.',
                'Mengusulkan perbaikan program pengembangan kompetensi.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Melakukan analisis kebutuhan pengembangan kompetensi ASN berdasarkan kebutuhan organisasi dan profil kompetensi pegawai.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengidentifikasi kesenjangan kompetensi (competency gap) ASN.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengolah data profil ASN sebagai bahan pengembangan kompetensi.', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Melakukan pemetaan kebutuhan pengembangan kompetensi pegawai.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun bahan perencanaan program pengembangan kompetensi ASN.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun desain program pengembangan kompetensi ASN.', 'satuan' => 'Program', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Menentukan metode pengembangan kompetensi sesuai kebutuhan organisasi.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun bahan kurikulum atau materi pengembangan kompetensi.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan koordinasi penyelenggaraan program pengembangan kompetensi.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan pengendalian pelaksanaan program pengembangan kompetensi ASN.', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Melakukan monitoring pelaksanaan pengembangan kompetensi ASN.', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Melakukan evaluasi efektivitas program pengembangan kompetensi.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun rekomendasi peningkatan program pengembangan kompetensi.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Memberikan konsultasi terkait pengembangan kompetensi ASN kepada unit kerja.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun laporan pelaksanaan kegiatan pengembangan kompetensi ASN.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 10],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Dokumen analisis kebutuhan pengembangan kompetensi', 'Dokumen'],
            ['Hasil identifikasi kesenjangan kompetensi', 'Dokumen'],
            ['Data profil kompetensi ASN', 'Dokumen'],
            ['Peta kebutuhan kompetensi ASN', 'Dokumen'],
            ['Dokumen rencana pengembangan kompetensi', 'Dokumen'],
            ['Desain program pengembangan kompetensi', 'Program'],
            ['Rekomendasi metode pengembangan kompetensi', 'Kegiatan'],
            ['Bahan program pengembangan kompetensi', 'Dokumen'],
            ['Hasil koordinasi pelaksanaan program', 'Kegiatan'],
            ['Laporan pengendalian program', 'Kegiatan'],
            ['Laporan monitoring kegiatan', 'Kegiatan'],
            ['Laporan evaluasi program', 'Kegiatan'],
            ['Rekomendasi pengembangan kompetensi', 'Dokumen'],
            ['Laporan konsultasi pengembangan kompetensi', 'Kegiatan'],
            ['Laporan Kegiatan', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Data profil ASN', 'tp' => [1,2,3]],
            ['nama' => 'Standar kompetensi jabatan', 'tp' => [4,5,6,7,10,11]],
            ['nama' => 'Hasil evaluasi kinerja pegawai', 'tp' => [8,13,15]],
            ['nama' => 'Dokumen kebutuhan organisasi', 'tp' => [1,4,7]],
            ['nama' => 'Data riwayat pendidikan dan pelatihan ASN', 'tp' => [2,3,4]],
            ['nama' => 'Regulasi manajemen ASN dan pengembangan kompetensi', 'tp' => [5,6,7,8,9,10,11,12,13,14,15]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Sistem informasi kepegawaian',
            'Peraturan dan pedoman pengembangan kompetensi ASN',
            'Peraturan tentang SOTK instansi',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // 5. PRANATA KOMPUTER AHLI MUDA (ID 373) - Hal 19-24
    // ==========================================
    private function seedJab373(): void
    {
        $ut = $this->upsertUt(373, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan analisis, pengembangan, pengelolaan, integrasi, pemeliharaan, pengamanan, dan evaluasi sistem informasi serta data tenaga teknis Peradilan Agama dalam rangka mendukung penyediaan data dan informasi yang akurat, terintegrasi, aman, dan berkualitas sebagai bahan evaluasi dan pengambilan keputusan',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) Sistem Informasi, Teknologi Informasi, Teknik Elektro, Teknik Informatika, Manajemen Informatika',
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
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'melakukan pengukuran performa teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun rencana pembiayaan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'menyusun strategi operasional rencana teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'mengelola kebutuhan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Menyusun portofolio layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Mengelola portofolio layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'mengelola penyedia jasa atau barang untuk layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'mengelola kapasitas layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 20],
            ['nama' => 'menyusun perencanaan transisi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
            ['nama' => 'mengelola perubahan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
            ['nama' => 'mengelola aset dan konfigurasi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Mengelola pengetahuan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Melakukan validasi, pengujian, dan evaluasi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
            ['nama' => 'mengelola rilis dan deployment layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'mengelola event kegiatan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'mengelola insiden kegiatan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun rekomendasi persetujuan arsitektur data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun rencana kegiatan layanan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'melakukan supervisi terhadap organisasi dan staf pengelola data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan evaluasi pelaksanaan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'menyusun bahan sosialisasi tentang pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
            ['nama' => 'melakukan sosialisasi tentang pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 20],
            ['nama' => 'menyusun model data instansi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 20],
            ['nama' => 'melakukan analisis model data instansi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'menyusun arsitektur teknologi data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan perancangan data model', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan perancangan business intelligence', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan analisis kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun prosedur pengujian rancangan layanan akses data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan perancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan evaluasi hasil pengujian rancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun prosedur pengujian validasi kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun rencana backup dan pemulihan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun kebutuhan teknologi data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan implementasi data mining', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'menyusun kebutuhan atau standar keamanan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'menyusun definisi kontrol atau prosedur keamanan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan analisis perilaku akses pengguna', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'melakukan analisis awal untuk kebutuhan audit teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan pengujian, verifikasi, atau validasi terhadap data audit teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan review dokumen manajemen risiko', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'melakukan pengukuran risiko', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun solusi teknis penanganan risiko', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 1],
            ['nama' => 'melakukan analisis kebutuhan pengguna sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan analisis kondisi sistem jaringan komputer kompleks yang sedang berjalan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
            ['nama' => 'membuat rancangan logis (logical design) sistem jaringan komputer', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
            ['nama' => 'membuat rancangan fisik (physical design) sistem jaringan komputer', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
            ['nama' => 'menyusun rancangan uji coba sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'melakukan evaluasi uji coba sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'melakukan analisis permasalahan dari hasil pemantauan (monitoring) jaringan', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'menyusun prosedur keamanan jaringan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun petunjuk teknis sistem jaringan komputer dan keamanan jaringan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan pemeriksaan kepatuhan terhadap kebijakan keamanan jaringan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun rencana pengoperasian infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun kerangka acuan kerja', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 5],
            ['nama' => 'melakukan evaluasi proposal teknis penyedia barang atau jasa infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusunrencana pemeliharaan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan analisis permasalahan dari hasil pemantauan (monitoring) kinerja infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun usulan pembangunan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun rencana studi kelayakan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan studi kelayakan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan identifikasi kebutuhan pengguna sistem informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan analisis sistem informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan pemodelan proses sistem informasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'membuat algoritma pemrograman', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'menyusun definisi rule validasi pada program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'menyusun skenario uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'melakukan pemeriksaan dan analisis hasil uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'melakukan pemantauan (monitoring) kinerja aplikasi sistem informasi di lingkungan instansi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun rencana studi kelayakan untuk pengolahan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan studi kelayakan untuk pengolahan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun prosedur pengolahan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun petunjuk teknis pelaksanaan pengolahan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan pemantauan (monitoring) pengolahan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan evaluasi pengolahan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan analisis data spasial', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun skenario uji coba program multimedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['dokumen hasil pengukuran performa teknologi', 'Laporan'],
            ['dokumen rencana pembiayaan teknologi informasi', 'Laporan'],
            ['dokumen strategi operasional rencana teknologi informasi', 'Laporan'],
            ['dokumen kebutuhan layanan teknologi informasi', 'Laporan'],
            ['dokumen portofolio layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan portofolio layanan teknologi informasi', 'Dokumen'],
            ['dokumen pengelolaan penyedia jasa atau barang layanan teknologi', 'Laporan'],
            ['laporan pengelolaan kapasitas layanan teknologi informasi', 'Laporan'],
            ['dokumen perencanaan transisi layanan teknologi informasi', 'Laporan'],
            ['dokumen perubahan layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan aset dan konfigurasi layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan pengetahuan layanan teknologi informasi', 'Dokumen'],
            ['dokumen hasil validasi, pengujian, dan evaluasi layanan teknologi', 'Laporan'],
            ['laporan rilis dan deployment layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan event kegiatan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan insiden kegiatan teknologi informasi', 'Laporan'],
            ['dokumen rekomendasi persetujuan arsitektur data', 'Dokumen'],
            ['proposal kegiatan layanan pengelolaan data', 'Dokumen'],
            ['surat tugas dan laporan supervisi terhadap organisasi dan staf pengelola', 'Laporan'],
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
            ['laporan pengujian, verifikasi, atau validasi terhadap data audit teknologi', 'Laporan'],
            ['laporan hasil review dokumen manajemen risiko', 'Laporan'],
            ['dokumen hasil pengukuran risiko', 'Dokumen'],
            ['dokumen solusi teknis penanganan risiko', 'Laporan'],
            ['dokumen hasil analisis kebutuhan pengguna sistem jaringan komputer', 'Laporan'],
            ['dokumen hasil analisis kondisi sistem jaringan komputer kompleks yang sedang berjalan', 'Laporan'],
            ['dokumen rancangan logis sistem jaringan komputer', 'Laporan'],
            ['dokumen rancangan fisik sistem jaringan komputer', 'Laporan'],
            ['dokumen rancangan uji coba sistem jaringan kompleks', 'Dokumen'],
            ['dokumen hasil evaluasi uji coba sistem jaringan komputer kompleks', 'Laporan'],
            ['dokumen hasil analisis permasalahan dari hasil pemantauan jaringan', 'Laporan'],
            ['dokumen prosedur keamanan jaringan', 'Laporan'],
            ['buku petunjuk teknis sistem jaringan komputer dan keamanan jaringan', 'Laporan'],
            ['dokumen hasil pemeriksaan kepatuhan terhadap kebijakan keamanan', 'Laporan'],
            ['dokumen rencana pengoperasian infrastruktur teknologi informasi', 'Dokumen'],
            ['dokumen kerangka acuan kerja', 'Laporan'],
            ['dokumen hasil evaluasi proposal teknis penyedia barang atau jasa infrastruktur teknologi informasi', 'Laporan'],
            ['dokumen rencana pemeliharaan infrastruktur', 'Laporan'],
            ['dokumen hasil analisis permasalahan dari hasil', 'Laporan'],
            ['dokumen usulan pembangunan sistem informasi', 'Laporan'],
            ['proposal rencana studi kelayakan sistem informasi', 'Dokumen'],
            ['dokumen hasil studi kelayakan sistem informasi', 'Laporan'],
            ['dokumen hasil identifikasi kebutuhan pengguna sistem informasi', 'Laporan'],
            ['dokumen hasil analisis sistem informasi', 'Laporan'],
            ['dokumen hasil pemodelan proses sistem informasi', 'Laporan'],
            ['dokumen algoritma program', 'buku petunjuk teknis sistem jaringan komputer dan'],
            ['dokumen rule validasi pada program aplikasi sistem informasi', 'Seluruh butir kegiatan dalam uraian tugas'],
            ['dokumen skenario uji coba sistem informasi', 'Laporan'],
            ['laporan hasil pemeriksaan dan analisis hasil uji coba sistem informasi', 'Laporan'],
            ['laporan pemantauan kinerja aplikasi sistem informasi di lingkungan', 'Laporan'],
            ['proposal rencana studi kelayakan pengolahan data', 'Laporan'],
            ['dokumen hasil studi kelayakan pengolahan data', 'Dokumen'],
            ['dokumen prosedur pengolahan data', 'Laporan'],
            ['buku petunjuk teknis pelaksanaan pengolahan data', 'Laporan'],
            ['laporan hasil pemantauan pengolahan data', 'Laporan'],
            ['dokumen hasil evaluasi pengolahan data', 'Laporan'],
            ['dokumen hasil analisis data spasial', 'dokumen hasil analisis sistem informasi'],
            ['dokumen skenario uji coba program multimedia', 'Seluruh butir kegiatan dalam uraian tugas'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Rencana Pedoman Kerja untuk Penyusunan program kerja', 'tp' => [1,2,3]],
            ['nama' => 'POK untuk Penjadualan kegiatan dan penyusunan rencana kerja', 'tp' => [4,5,6]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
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

    // ==========================================
    // 6. KEPALA SEKSI PENINGKATAN MUTU HAKIM (ID 374) - Hal 26-28
    // ==========================================
    private function seedJab374(): void
    {
        $ut = $this->upsertUt(374, [
            'kode_jabatan' => 'DJA.2.03.01',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Merencanakan, mengoordinasikan, melaksanakan, dan mengawasi kegiatan peningkatan mutu hakim, yang meliputi evaluasi kinerja, pembinaan, pendidikan dan pelatihan, serta pengembangan kompetensi hakim, guna mendukung tercapainya standar kualitas dan profesionalisme hakim sesuai dengan kebijakan dan peraturan perundang-undangan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP'],
            'pengalaman_kerja' => '- Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional paling singkat 4 (empat) tahun',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang perningkatan mutu hakim',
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
            'kelas_jabatan' => 19,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang pengembangan tenaga teknis peradilan agama',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang pengembangan tenaga teknis peradilan agama',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab bagian pengembangan tenaga teknis peradilan agama',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menyiapkan bahan kegiatan pengembangan mutu hakim secara profesional, akuntabel, efektif, dan efisien, dan berkelanjutan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 70],
            ['nama' => 'Menyiapkan bahan pengembangan mutu hakim melalui jalur pendidikan dan pelatihan', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 60],
            ['nama' => 'Menyiapkan bahan penyelesaian penerbitan tugas belajar hakim', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Laporan pelaksanaan bimtek', 'Laporan'],
            ['Daftar calon peserta pendidikan dan pelatihan', 'Laporan'],
            ['Konsep SK tugas belajar', 'Laporan'],
            ['Tugas tambahan lainnya', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Regulasi terkait pengembangan tenaga teknis peradilan agama, undangan dan daftar hadir peserta', 'tp' => [1]],
            ['nama' => 'Regulasi terkait dan surat permintaan peserta pendidikan dan pelatihan', 'tp' => [2]],
            ['nama' => 'Regulasi terkait dan dokumen usulan permohonan tugas belajar', 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [4]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [1,2,3,4], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan', 'tp' => [1,2,3,4], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian perencanaan dan keuangan', 'tp' => [1,2,3,4], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Aplikasi dan sistem informasi terkait',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // 7. KEPALA SEKSI PENINGKATAN MUTU PANITERA DAN JURUSITA (ID 381) - Hal 55-57
    // ==========================================
    private function seedJab381(): void
    {
        $ut = $this->upsertUt(381, [
            'kode_jabatan' => 'DJA.2.03.02',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan perencanaan, pelaksanaan, pengawasan, dan evaluasi kegiatan yang berkaitan dengan peningkatan mutu panitera dan jurusita, termasuk dalam bidang pengembangan kompetensi, pembinaan teknis, pelatihan, serta pengukuran kinerja, guna menjamin kualitas dan profesionalisme aparatur kepaniteraan dan kejurusitaan di lingkungan peradilan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP'],
            'pengalaman_kerja' => '- Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional paling singkat 4 (empat) tahun',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu mengelola, merencanakan, mengoordinasikan, memantau, dan mengevaluasi program peningkatan mutu Panitera dan Jurusita melalui analisis kebutuhan kompetensi, pembinaan teknis, pengelolaan data, evaluasi kinerja, penyusunan rekomendasi, serta koordinasi dengan unit kerja terkait untuk mendukung peningkatan profesionalisme tenaga teknis peradilan.',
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
            'kelas_jabatan' => 19,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang pengembangan tenaga teknis peradilan agama',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang pengembangan tenaga teknis peradilan agama',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab bagian pengembangan tenaga teknis peradilan agama',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menyiapkan bahan kegiatan pengembangan mutu panitera dan jurusita secara profesional, akuntabel, efektif, dan efisien, dan berkelanjutan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 70],
            ['nama' => 'Menyiapkan bahan pengembangan mutu panitera dan jurusita melalui jalur pendidikan dan pelatihan', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 60],
            ['nama' => 'Menyiapkan bahan penyelesaian penerbitan tugas belajar panitera dan jurusita', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Laporan pelaksanaan bimtek', 'Laporan'],
            ['Daftar calon peserta pendidikan dan pelatihan', 'Laporan'],
            ['Konsep SK tugas belajar', 'Laporan'],
            ['Tugas tambahan lainnya', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Regulasi terkait pengembangan tenaga teknis peradilan agama, undangan dan daftar hadir peserta', 'tp' => [1]],
            ['nama' => 'Regulasi terkait dan surat permintaan peserta pendidikan dan pelatihan', 'tp' => [2]],
            ['nama' => 'Regulasi terkait dan dokumen usulan permohonan tugas belajar', 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [4]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [1,2,3,4], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan', 'tp' => [1,2,3,4], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian perencanaan dan keuangan', 'tp' => [1,2,3,4], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [1,2,3,4], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Aplikasi dan sistem informasi terkait',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // 8. KEPALA SEKSI EVALUASI DAN RASIONALISASI (ID 389) - Hal 86-88
    // ==========================================
    private function seedJab389(): void
    {
        $ut = $this->upsertUt(389, [
            'kode_jabatan' => 'DJA.2.03.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Merencanakan, mengoordinasikan, melaksanakan, dan mengevaluasi kegiatan yang berkaitan dengan analisis, evaluasi, dan rasionalisasi rencana program dan anggaran, serta melakukan penyusunan laporan evaluasi capaian kinerja dan penggunaan anggaran sebagai dasar pengambilan kebijakan perencanaan dan penganggaran secara efektif dan efisien.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP'],
            'pengalaman_kerja' => '- Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional paling singkat 4 (empat) tahun',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan evaluasi dan analisis program, analisis jabatan dan beban kerja, analisis kebutuhan serta rasionalisasi tenaga teknis peradilan, pengolahan dan pemetaan data kepegawaian, penyusunan proyeksi kebutuhan dan rekomendasi penataan tenaga teknis, monitoring dan evaluasi, penyusunan laporan, serta melakukan koordinasi, supervisi, dan penyajian bahan pertimbangan kepada pimpinan sesuai ketentuan peraturan perundang-undangan.',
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
            'kelas_jabatan' => 19,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang pengembangan tenaga teknis peradilan agama',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang pengembangan tenaga teknis peradilan agama',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab bagian pengembangan tenaga teknis peradilan agama',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menyiapkan bahan kegiatan pengembangan tenaga teknis peradilan agama secara profesional, akuntabel, efektif, dan efisien, dan berkelanjutan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 70],
            ['nama' => 'Menyiapkan bahan pengembangan tenaga teknis peradilan agama melalui jalur pendidikan dan pelatihan', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 60],
            ['nama' => 'Menyiapkan bahan penyelesaian penerbitan tugas belajar tenaga teknis peradilan agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Laporan pelaksanaan bimtek', 'Laporan'],
            ['Daftar calon peserta pendidikan dan pelatihan', 'Laporan'],
            ['Konsep SK tugas belajar', 'Laporan'],
            ['Tugas tambahan lainnya', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Regulasi terkait pengembangan tenaga teknis peradilan agama, undangan dan daftar hadir peserta', 'tp' => [1]],
            ['nama' => 'Regulasi terkait dan surat permintaan peserta pendidikan dan pelatihan', 'tp' => [2]],
            ['nama' => 'Regulasi terkait dan dokumen usulan permohonan tugas belajar', 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [4]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [1,2,3,4], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan', 'tp' => [1,2,3,4], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian perencanaan dan keuangan', 'tp' => [1,2,3,4], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [1,2,3,4], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Aplikasi dan sistem informasi terkait',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // 9. STATISTISI AHLI PERTAMA (ID 393) - Hal 101-105
    // ==========================================
    private function seedJab393(): void
    {
        $ut = $this->upsertUt(393, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => 'Kepala Seksi Evaluasi dan Rasionalisasi',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengumpulan, pemeriksaan, pengolahan, validasi, analisis, penyajian, pemutakhiran, dan penyusunan informasi statistik mengenai tenaga teknis peradilan berdasarkan metodologi statistik dan ketentuan yang berlaku guna mendukung penyediaan data yang akurat sebagai bahan perencanaan, monitoring, evaluasi, dan pengambilan kebijakan di bidang tenaga teknis peradilan.',
            'pendidikan_formal' => 'S1/D-IV Statistika, Matematika, Sains Data/Data Science, Ekonomi/Sosial Ekonomi atau bidang lain yang sesuai dengan ketentuan jabatan',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => "- Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)\n- Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)\n- Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun",
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Menguasai keterampilan pengumpulan, pemeriksaan, verifikasi, validasi, pembersihan, pengkodean, tabulasi, pengolahan, dan analisis data statistik; mampu menggunakan aplikasi pengolah dan analisis data; mampu menyusun tabel, grafik, dan visualisasi data; mampu melakukan pemutakhiran dan pengelolaan database; mampu mengidentifikasi permasalahan dan anomali data; mampu menyusun laporan statistik; serta mampu melakukan komunikasi dan koordinasi dalam pemenuhan dan pengelolaan data.',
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
                'Ketepatan pengumpulan data statistik sesuai kewenangan.',
                'Ketelitian dalam melakukan pemeriksaan, verifikasi, dan validasi data.',
                'Ketepatan pengolahan dan tabulasi data.',
                'Keakuratan hasil perhitungan statistik yang dilakukan.',
                'Konsistensi database statistik tenaga teknis peradilan.',
                'Kerahasiaan data yang bersifat terbatas.',
                'Ketepatan waktu penyelesaian pekerjaan.',
                'Kelengkapan dokumentasi sumber dan hasil pengolahan data.',
                'Keandalan data statistik yang disampaikan kepada pimpinan sesuai kewenangan.',
            ],
            'wewenang' => [
                'Meminta data yang diperlukan kepada pengelola data sesuai kewenangan.',
                'Melakukan pemeriksaan terhadap data yang diterima.',
                'Melakukan verifikasi dan validasi data.',
                'Mengembalikan/meminta perbaikan data yang tidak sesuai.',
                'Mengolah dan menganalisis data statistik.',
                'Menyusun tabel dan visualisasi statistik.',
                'Memberikan informasi statistik sesuai kewenangan.',
                'Mengusulkan perbaikan metode pengumpulan dan pengolahan data.',
                'Mengusulkan pemutakhiran variabel dan indikator data.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Mengidentifikasi kebutuhan data statistik tenaga teknis peradilan sesuai program kerja dan kebutuhan informasi unit kerja.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 2],
            ['nama' => 'Menyusun instrumen pengumpulan data statistik tenaga teknis peradilan sesuai variabel dan indikator yang diperlukan.', 'satuan' => 'Instrumen', 'jml' => 4, 'jam' => 5],
            ['nama' => 'Mengumpulkan data tenaga teknis peradilan dari sistem informasi, database, laporan, dan satuan kerja terkait.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan pemeriksaan kelengkapan data yang diterima dari satuan kerja.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan verifikasi kesesuaian data dengan sumber data yang tersedia.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan validasi data untuk memastikan akurasi, konsistensi, dan kewajaran data.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi data ganda, data kosong, data tidak wajar, dan data yang tidak konsisten.', 'satuan' => 'Daftar', 'jml' => 12, 'jam' => 4],
            ['nama' => 'Melakukan pembersihan dan perbaikan data berdasarkan hasil validasi.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan pengkodean dan pengelompokan data berdasarkan variabel statistik yang telah ditetapkan.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 4],
            ['nama' => 'Melakukan tabulasi data tenaga teknis peradilan berdasarkan jenis jabatan, jenjang, wilayah, dan satuan kerja.', 'satuan' => 'Tabel', 'jml' => 24, 'jam' => 3],
            ['nama' => 'Mengolah data statistik menggunakan aplikasi pengolah data/statistik.', 'satuan' => 'Data', 'jml' => 24, 'jam' => 4],
            ['nama' => 'Melakukan perhitungan statistik deskriptif terhadap data tenaga teknis peradilan.', 'satuan' => 'Analisis', 'jml' => 24, 'jam' => 5],
            ['nama' => 'Melakukan analisis kebutuhan dan ketersediaan data tenaga teknis berdasarkan data yang tersedia.', 'satuan' => 'Analisis', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun statistik tenaga teknis berdasarkan wilayah pengadilan agama/mahkamah syar\'iyah.', 'satuan' => 'Tabel', 'jml' => 12, 'jam' => 4],
            ['nama' => 'Menyusun statistik berdasarkan kelompok jabatan tenaga teknis peradilan.', 'satuan' => 'Tabel', 'jml' => 12, 'jam' => 4],
            ['nama' => 'Membuat tabel, grafik, dan visualisasi data tenaga teknis peradilan.', 'satuan' => 'Visualisasi', 'jml' => 24, 'jam' => 3],
            ['nama' => 'Memutakhirkan database statistik tenaga teknis peradilan secara berkala.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan rekonsiliasi data statistik dengan sumber data terkait.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 4],
            ['nama' => 'Melakukan evaluasi kualitas data statistik yang telah diolah.', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menyusun bahan statistik untuk laporan kinerja dan laporan berkala unit kerja.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyiapkan data statistik untuk kegiatan rapat, koordinasi, monitoring, dan evaluasi.', 'satuan' => 'Bahan', 'jml' => 24, 'jam' => 3],
            ['nama' => 'Melakukan koordinasi dengan pengelola data satuan kerja terkait pemenuhan dan perbaikan data.', 'satuan' => 'Kegiatan', 'jml' => 24, 'jam' => 2],
            ['nama' => 'Menyimpan dan mengarsipkan dataset serta dokumen pendukung kegiatan', 'satuan' => 'Dokumen', 'jml' => 24, 'jam' => 2],
            ['nama' => 'Melaksanakan tugas kedinasan lain yang diberikan pimpinan sesuai bidang tugas dan kompetensinya.', 'satuan' => 'Kegiatan', 'jml' => 24, 'jam' => 2],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Daftar Kebutuhan data', 'Dokumen'],
            ['Instrumen pengumpulan data', 'Instrumen'],
            ['Dataset tenaga teknis', 'Data'],
            ['Hasil pemeriksaan data', 'Data'],
            ['Data terverifikasi', 'Data'],
            ['Data tervalidasi', 'Data'],
            ['Daftar permasalahan data', 'Daftar'],
            ['Data bersih', 'Data'],
            ['Data terkode dan terkelompok', 'Data'],
            ['Tabel statistik', 'Tabel'],
            ['Dataset terolah', 'Data'],
            ['Hasil perhitungan statistik', 'Analisis'],
            ['Bahan analisis', 'Analisis'],
            ['Statistik wilayah', 'Tabel'],
            ['Statistik jabatan', 'Tabel'],
            ['Grafik/visualisasi', 'Visualisasi'],
            ['Database mutakhir', 'Data'],
            ['Hasil rekonsiliasi', 'Kegiatan'],
            ['Hasil evaluasi kualitas data', 'Laporan'],
            ['Bahan laporan', 'Laporan'],
            ['Bahan rapat', 'Bahan'],
            ['Hasil koordinasi', 'Kegiatan'],
            ['Arsip data', 'Dokumen'],
            ['Laporan pelaksanaan tugas', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Data hakim, Data Jabatan, Data tenaga teknis lainnya', 'tp' => [1,2,3,4]],
            ['nama' => 'Data satuan kerja, Data wilayah', 'tp' => [10,14]],
            ['nama' => 'Data jenjang jabatan', 'tp' => [13,15]],
            ['nama' => 'Laporan satuan kerja', 'tp' => [4,5,6,11,16]],
            ['nama' => 'Pedoman statistik', 'tp' => [9,11,14,20,21]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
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

    // ==========================================
    // 10. KEPALA SUB BAGIAN TATA USAHA TENAGA TEKNIS (ID 412) - Hal 113-115
    // ==========================================
    private function seedJab412(): void
    {
        $ut = $this->upsertUt(412, [
            'kode_jabatan' => 'DJA.2.03.04',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan perencanaan, pengorganisasian, pelaksanaan, dan pengawasan terhadap kegiatan tata usaha kepegawaian tenaga teknis peradilan agama, yang mencakup administrasi kepegawaian, pengembangan SDM, mutasi, promosi, pendidikan dan pelatihan, serta penyusunan data dan dokumen kepegawaian secara akuntabel dan sesuai ketentuan peraturan perundang-undangan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP'],
            'pengalaman_kerja' => '- Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional paling singkat 4 (empat) tahun',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu mengelola dan mengoordinasikan administrasi ketatausahaan, tata naskah dinas, surat-menyurat, kearsipan, administrasi kepegawaian, pengelolaan data dan informasi, penyusunan laporan dan bahan pimpinan, penggunaan aplikasi perkantoran, serta melakukan monitoring, koordinasi, supervisi, dan pengendalian administrasi untuk mendukung kelancaran pelaksanaan tugas Direktorat Tenaga Teknis Peradilan Agama sesuai ketentuan yang berlaku.',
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
            'kelas_jabatan' => 19,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang pengembangan tenaga teknis peradilan agama',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang pengembangan tenaga teknis peradilan agama',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab bagian pengembangan tenaga teknis peradilan agama',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Mengkoordinir ketatausahaan dan rumah tangga direktorat pembinaan tenaga teknis peradilan agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 75],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 75],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Laporan ketatausahaan', 'Laporan'],
            ['Tugas tambahan lainnya', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Regulasi terkait dan data terkait penatausahan', 'tp' => [1]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [2]],
            ['nama' => 'Peraturan perundang-undangan yang', 'tp' => [1,2], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan', 'tp' => [1,2], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian perencanaan dan keuangan', 'tp' => [1,2], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [1,2], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Aplikasi dan sistem informasi terkait',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // 11. PENGADMINISTRASI PERKANTORAN (ID 416) - Hal 126-128
    // ==========================================
    private function seedJab416(): void
    {
        $ut = $this->upsertUt(416, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan',
            'pengawas' => 'Kepala Subbagian Tata Usaha Tenaga Teknis Peradilan Agama',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan administrasi perkantoran yang meliputi pencatatan, pengarsipan, penggandaan, pengetikan, tata naskah dinas, serta penyusunan laporan administrasi, mendukung kelancaran operasional unit kerja melalui tertib administrasi, ketersediaan data/dokumen dan pelayanan administrasi yang cepat, tepat serta sesuai ketentuan',
            'pendidikan_formal' => 'SMA/SMK Sederajat/Diploma III/Sarjana (S1) Jurusan administrasi perkantoran, akuntansi, manajemen',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => '-',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoOperasional(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang pengadministrasi perkantoran',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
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
            'kelas_jabatan' => 11,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang pengadministrasi perkantoran',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di pengadministrasi perkantoran',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
                'Kelancaran dalam pelaksanaan program kegiatan di pengadministrasi perkantoran',
                'Keberlangsungan program kegiatan pengadministrasi perkantoran',
                'Terwujudnya koordinasi stakeholder',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Bagian pengadministrasi perkantoran',
                'Memastikan terwujudnya koordinasi antar unit kerja dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan pengadministrasi perkantoran',
                'Memantau pelaksanaan koordinasi dengan para stakeholder',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian/Kepala', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menerima, mencatat dan mendistribusikan surat masuk', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyusun dan mengetik surat/nota dinas', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Mencatat dan mendistribusikan surat keluar', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menggandakan/memindai dokumen', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Pelayanan administrasi internal (peminjaman arsip, permintaan data, dll)', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun Laporan administrasi bulanan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Surat-menyurat yang tertata', 'Dokumen'],
            ['Arsip/dokumen', 'Dokumen'],
            ['Laporan administrasi rutin', 'Dokumen'],
            ['Dokumen hasil penggandaan', 'Dokumen'],
            ['Agenda kegiatan kantor', 'Dokumen'],
            ['Pelayanan administrasi internal', 'Kegiatan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Surat masuk dan surat keluar', 'tp' => [1,3]],
            ['nama' => 'Naskah dinas', 'tp' => [2]],
            ['nama' => 'Dokumen administrasi kantor', 'tp' => [5]],
            ['nama' => 'Agenda/ Kegiatan Kantor', 'tp' => [4]],
            ['nama' => 'Arsip/dokumen', 'tp' => [5]],
            ['nama' => 'Data pegawai', 'tp' => [6]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [7]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Bagian Perlengkapan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Bagian Perlengkapan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian pengadministrasi perkantoran',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengadministrasi perkantoran',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // SHARED REUSABLE SEEDERS
    // ==========================================

    /**
     * Analis Kebijakan Ahli Pertama (ID 375, 382, 390) - Hal 29-31, 58-60, 89-91
     */
    private function seedAnalisKebijakanPertama(int $jabId, string $atasan): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => $atasan,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan analisis dan advokasi kebijakan melalui pengumpulan data dan informasi, identifikasi isu kebijakan, penyusunan bahan kajian, analisis permasalahan kebijakan, serta penyusunan rekomendasi kebijakan dengan tingkat kompleksitas rendah untuk mendukung perumusan dan evaluasi kebijakan organisasi.',
            'pendidikan_formal' => 'Minimal S-1/D-IV rumpun ilmu humaniora, sosial, hukum, administrasi, ekonomi, manajemen, atau bidang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Pengalaman dalam bidang kajian, perencanaan, administrasi pemerintahan, atau analisis kebijakan',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melaksanakan analisis kebijakan melalui kegiatan identifikasi isu, pengumpulan dan pengolahan data, telaahan regulasi, penyusunan bahan kajian, analisis permasalahan, monitoring dan evaluasi kebijakan, serta penyusunan bahan rekomendasi sebagai pendukung pengambilan keputusan pimpinan.',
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
                'Kebenaran dan ketepatan data pendukung analisis kebijakan.',
                'Ketepatan penyusunan bahan kajian kebijakan.',
                'Kesesuaian analisis dengan permasalahan yang dikaji.',
                'Ketepatan waktu penyelesaian dokumen analisis kebijakan.',
                'Kerahasiaan data dan informasi yang digunakan sesuai kewenangan.',
            ],
            'wewenang' => [
                'Mengakses data dan informasi yang diperlukan sesuai kewenangan.',
                'Mengolah data dan informasi sebagai bahan analisis kebijakan.',
                'Menyusun bahan kajian dan telaahan kebijakan.',
                'Memberikan masukan berdasarkan hasil analisis kepada pimpinan.',
                'Melakukan koordinasi teknis dengan unit kerja terkait.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menyusun rencana kerja kegiatan analisis kebijakan sesuai arahan pimpinan.', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Mengidentifikasi isu atau permasalahan kebijakan yang berkaitan dengan tugas organisasi.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Mengumpulkan data dan informasi pendukung analisis kebijakan.', 'satuan' => 'Kegiatan', 'jml' => 24, 'jam' => 6],
            ['nama' => 'Melakukan pengolahan data awal untuk kebutuhan kajian kebijakan.', 'satuan' => 'Dokumen', 'jml' => 24, 'jam' => 6],
            ['nama' => 'Melakukan telaahan terhadap peraturan perundang-undangan dan dokumen kebijakan terkait.', 'satuan' => 'Dokumen', 'jml' => 24, 'jam' => 6],
            ['nama' => 'Mengidentifikasi faktor penyebab permasalahan kebijakan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan kajian literatur dan referensi pendukung kebijakan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun bahan analisis kebijakan sederhana.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun bahan alternatif solusi atas permasalahan kebijakan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Membantu penyusunan policy brief/policy paper.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan pemantauan implementasi kebijakan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Membantu pelaksanaan evaluasi kebijakan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun bahan rekomendasi kebijakan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan koordinasi dengan unit kerja terkait dalam pengumpulan bahan kebijakan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun laporan pelaksanaan kegiatan analisis kebijakan.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 6],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Rencana kerja analisis kebijakan', 'Dokumen'],
            ['Dokumen identifikasi isu kebijakan', 'Dokumen'],
            ['Data dan informasi kebijakan', 'Kegiatan'],
            ['Data hasil pengolahan', 'Dokumen'],
            ['Hasil telaahan regulasi', 'Dokumen'],
            ['Dokumen analisis permasalahan', 'Dokumen'],
            ['Bahan kajian kebijakan', 'Kegiatan'],
            ['Dokumen bahan analisis', 'Dokumen'],
            ['Bahan alternatif kebijakan', 'Dokumen'],
            ['Draft policy brief/policy paper', 'Dokumen'],
            ['Laporan monitoring kebijakan', 'Kegiatan'],
            ['Bahan evaluasi kebijakan', 'Kegiatan'],
            ['Draft rekomendasi kebijakan', 'Dokumen'],
            ['Hasil koordinasi', 'Kegiatan'],
            ['Laporan kegiatan', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Renstra dan Renja organisasi', 'tp' => [1,4]],
            ['nama' => 'Data kinerja organisasi', 'tp' => [2,3]],
            ['nama' => 'Data statistik dan laporan kegiatan', 'tp' => [15]],
            ['nama' => 'Dokumen kebijakan sebelumnya', 'tp' => [6]],
            ['nama' => 'Hasil penelitian/kajian terdahulu', 'tp' => [7,10,12]],
            ['nama' => 'Masukan unit kerja terkait', 'tp' => [11,14]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Aplikasi pengolah data & dokumen',
            'Sistem informasi organisasi',
            'Peraturan dan pedoman analisis kebijakan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    /**
     * Analis SDM Aparatur Ahli Pertama (ID 376, 383, 391) - Hal 32-37, 61-68, 92-95
     */
    private function seedAnalisSdmPertama(int $jabId, string $atasan): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => $atasan,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan bahan kegiatan pengumpulan, pengolahan, analisis, dan penyajian data serta informasi sumber daya manusia aparatur sebagai perencanaan, evaluasi, pengembangan, dan kompilasi rekomendasi pengelolaan ASN sesuai ketentuan yang berlaku guna mendukung efektivitas manajemen ASN pada Direktorat Jenderal Badan Peradilan Agama.',
            'pendidikan_formal' => 'Minimal S-1/D-IV bidang Manajemen, Manajemen SDM, Administrasi Negara/Publik, Psikologi, Hukum, atau bidang yang relevan',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => "- Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)\n- Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)\n- Memiliki pengalaman dalam pelaksanaan tugas dibidang Kepegawaian paling singkat 2 (dua) tahun (bagi perpindahan jabatan)",
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melakukan pengumpulan, pengolahan, verifikasi, dan analisis data sumber daya manusia aparatur; menyusun bahan Analisis Jabatan dan Analisis Beban Kerja; mengoperasikan aplikasi pengelolaan data kepegawaian; menyusun laporan dan dokumen administrasi SDM aparatur; serta melakukan koordinasi dalam mendukung pelaksanaan manajemen ASN',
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
                'Keakuratan data dan informasi SDM aparatur yang diolah.',
                'Ketepatan waktu penyelesaian pekerjaan bidang analisis SDM aparatur.',
                'Kesesuaian hasil analisis dengan ketentuan yang berlaku.',
                'Kerahasiaan dokumen dan informasi kepegawaian.',
                'Kualitas bahan laporan dan rekomendasi pengelolaan ASN.',
            ],
            'wewenang' => [
                'Mengumpulkan data dan informasi kepegawaian dari unit kerja terkait.',
                'Mengolah dan menyajikan data SDM aparatur sesuai kebutuhan.',
                'Melakukan verifikasi data kepegawaian.',
                'Memberikan masukan teknis berdasarkan hasil analisis data.',
                'Menggunakan aplikasi dan sarana pendukung pengelolaan SDM aparatur.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menyusun kebutuhan ASN sesuai pedoman dan peraturan perundang-undangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun perancangan pengadaan ASN sesuai pedoman dan peraturan perundang-undangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun kerangka kerja pangkat dan jabatan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun Kerangka Kerja Pengembangan karir ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 12],
            ['nama' => 'Menyusun Pola Karir ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 12],
            ['nama' => 'Menyusun Kerangka Kerja Promosi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 12],
            ['nama' => 'Menganalisis Proses Promosi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 12],
            ['nama' => 'Menyusun Kerangka Kerja Mutasi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 12],
            ['nama' => 'Menyusun kerangka kerja penugasan ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 12],
            ['nama' => 'Merancang kebutuhan dan rencana pengembangan kompetensi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menyusun Kerangka Kerja Sistem Manajemen Kinerja ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menyusun Perencanaan Kinerja ASN', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 6],
            ['nama' => 'Melakukan Monitoring atau pemantauan kinerja ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan layanan konseling kinerja ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun instrumen penetapan penciptaan ide baru atau cara baru dalam peningkatan kinerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun dokumen tindak lanjut penilaian kinerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menganalisis Pelaksanaan pembayaran tukin dan penghargaan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Merancang manajemen kinerja organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun kerangka kerja disiplin ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun Kerangka Kerja Sistem Penghargaan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun kerangka kerja sistem penggajian, tunjangan, dan fasilitas ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun kerangka kerja sistem pemberhentian', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun kerangka kerja sistem pemberhentian ASN sesuai pedoman dan peraturan perundang-undangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun kerangka kerja Jaminan Pensiun dan Jaminan Hari Tua ASN sesuai pedoman dan peraturan perundang-undangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun kerangka kerja sistem perlindungan ASN sesuai pedoman dan peraturan perundang-undangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun kerangka kerja sistem manajemen SDM aparatur strategik berberbasis kompetensi atau talenta/reformasi birokrasi/zona integritas sesuai pedoman dan peraturan perundangan-undangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun struktur/kelembagaan/ tatalaksana/proses bisnis unit kerja/instansi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun kerangka kerja proses penyusunan kebijakan/regulasi Bidang SDM Aparatur', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melaksanakan asistensi dan konsultasi pengelolaan sistem kepegawaian ASN/SDM aparatur', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Dokumen kebutuhan aparatur sipil negara (sesuai pedoman dan peraturan)', 'Dokumen'],
            ['Dokumen rancangan pengadaan aparatur sipil negara', 'Dokumen'],
            ['Dokumen kerangka kerja pangkat dan jabatan aparatur sipil negara', 'Dokumen'],
            ['Dokumen kerangka kerja pengembangan karier aparatur sipil negara', 'Dokumen'],
            ['Dokumen pola karier aparatur sipil negara', 'Dokumen'],
            ['Dokumen kerangka kerja promosi aparatur sipil negara', 'Dokumen'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Data statistik terkait', 'tp' => [1,2,6]],
            ['nama' => 'Hasil kajian/analisis terkait', 'tp' => [2,3]],
            ['nama' => 'Data capaian kinerja periode sebelumnya', 'tp' => [3]],
            ['nama' => 'Dokumen perencanaan periode sebelumnya', 'tp' => [3]],
            ['nama' => 'Dokumen perencanaan Mahkamah Agung RI', 'tp' => [4]],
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

    /**
     * Pranata Komputer Ahli Pertama (ID 377, 384, 392) - Hal 38-42, 69-72, 96-100
     */
    private function seedPrakomPertama(int $jabId, string $atasan): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => $atasan,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan pengelolaan dan pengembangan teknologi informasi, pengolahan data, pemeliharaan aplikasi dan infrastruktur sistem informasi, pengujian serta dokumentasi sistem, dan pemberian dukungan teknis teknologi informasi pada Direktorat Jenderal Badan Peradilan Agama untuk mendukung tersedianya data dan informasi yang akurat, sistem informasi yang andal, serta kelancaran pelaksanaan administrasi dan layanan peradilan agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) Sistem Informasi, Teknologi Informasi, Teknik Elektro, Teknik Informatika, Manajemen Informatika',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => "- Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)\n- Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)\n- Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun",
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Keterampilan mengoperasikan komputer dan perangkat TI, mengolah dan mengelola data, mengoperasikan dan memelihara aplikasi/sistem informasi, melakukan pemrograman dasar, mengelola basis data dan jaringan komputer dasar, melakukan pengujian serta troubleshooting sistem, menerapkan keamanan dan pencadangan data, menyusun dokumentasi teknis, serta memberikan dukungan teknis kepada pengguna',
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
                'Keakuratan hasil analisis dan pengolahan data teknologi informasi.',
                'Ketersediaan dan kelancaran sistem informasi yang dikelola.',
                'Keamanan dan kerahasiaan data serta informasi organisasi.',
                'Ketepatan waktu penyelesaian pengembangan dan pemeliharaan sistem.',
                'Kualitas dokumentasi teknis sistem informasi.',
                'Pelaksanaan tugas sesuai standar dan prosedur teknologi informasi.',
            ],
            'wewenang' => [
                'Mengakses data dan sistem informasi sesuai kewenangan.',
                'Melakukan analisis, pengembangan, dan pemeliharaan sistem informasi.',
                'Melakukan pengujian dan evaluasi aplikasi/sistem informasi.',
                'Memberikan rekomendasi teknis terkait pengembangan teknologi informasi.',
                'Melakukan konfigurasi perangkat TI sesuai kewenangan.',
                'Memberikan dukungan teknis kepada pengguna sistem informasi.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Mengelola katalog layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Mengelola permintaan dan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun alternatif solusi permasalahan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan implementasi data model', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Melakukan implementasi business intelligence', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Menyusun taksonomi data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Menyusun arsitektur data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan pengumpulan kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan perancangan layanan akses data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan implementasi rancangan layanan akses data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan ingestion data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan implementasi rancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Menyusun prosedur pengujian rancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan evaluasi hasil pengujian prosedur validasi kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan validasi kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun dokumentasi rancangan database', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan instalasi dan konfigurasi database management system', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan backup atau pemulihan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun tingkat kinerja layanan database', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan peningkatan kinerja database', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Menyusun rencana retensi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Melakukan evaluasi teknologi data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan pengadministrasian teknologi data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan deteksi dan perbaikan terhadap permasalahan teknologi data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Mengelola pengguna dan hak akses data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Menyusun pemetaan data berdasarkan tingkat kerahasiaan informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan pengumpulan data audit teknologi informasi menggunakan metode tertentu', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Menerapkan rancangan fisik sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Menerapkan rancangan logis sistem pengamanan jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Menyusun prosedur pemanfaatan sistem jaringan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan uji coba sistem jaringan komputer', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan evaluasi uji coba sistem jaringan komputer sederhana', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Menyusun dokumentasi penggunaan sistem jaringan komputer', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan optimalisasi sistem jaringan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan deteksi dan/atau perbaikan terhadap permasalahan yang terjadi pada sistem jaringan kompleks', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan pemeriksaan kesesuaian antara infrastruktur teknologi informasi dengan spesifikasi teknis', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan pengujian infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan pemeliharaan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan pemasangan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan pengaturan akses keamanan fisik teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan deteksi dan atau perbaikan terhadap permasalahan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun prosedur pemanfaatan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Menyiapkan peralatan video conference (streaming), monitoringperalatan berupa audio, video, dan perangkat jaringan, serta mengatur layout', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan optimalisasi kinerja infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan perancangan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Mengembangkan program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan penyiapan data untuk uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan deteksi dan/atau perbaikan kerusakan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun petunjuk operasional program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Menyusun dokumentasi pengembangan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan instalasi, upgrade, dan konfigurasi sistem operasi dan/atau aplikasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan data crawling, data feeding, dan data loading', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan manipulasi data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun definisi sistem proyeksi pada suatu data spasial', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat peta tematik rinci', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan pengolahan data atribut dan spasial rinci', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Mengoperasikan tools untuk membuat storyboard', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat flowchart untuk pemrograman multimedia', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan editing objek multimedia kompleks dengan piranti lunak', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat objek multimedia kompleks dengan piranti lunak', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat prototype kompleks pada program multimedia', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat program multimedia kompleks', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['laporan pengelolaan katalog layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan permintaan dan layanan teknologi informasi', 'Laporan'],
            ['daftar alternatif solusi permasalahan pengelolaan data', 'Laporan'],
            ['dokumen implementasi data model', 'Laporan'],
            ['laporan implementasi business intelligence', 'Laporan'],
            ['dokumen taksonomi data', 'Dokumen'],
            ['dokumen arsitektur data', 'Laporan'],
            ['dokumen kebutuhan informasi', 'Laporan'],
            ['dokumen rancangan layanan akses data', 'Laporan'],
            ['dokumen implementasi rancangan layanan akses data', 'Laporan'],
            ['dokumen hasil ingestion data', 'Laporan'],
            ['dokumen implementasi rancangan integrasi data', 'Dokumen'],
            ['dokumen prosedur pengujian rancangan integrasi data;', 'Laporan'],
            ['dokumen evaluasi hasil pengujian prosedur validasi kebutuhan informasi', 'Laporan'],
            ['dokumen hasil validasi kebutuhan informasi', 'Laporan'],
            ['dokumen rancangan database', 'Laporan'],
            ['laporan hasil instalasi dan konfigurasi database management system', 'Laporan'],
            ['dokumen hasil backup atau pemulihan data', 'Dokumen'],
            ['dokumen tingkat kinerja layanan database', 'Laporan'],
            ['laporan peningkatan kinerja database', 'Laporan'],
            ['dokumen rencana retensi data', 'Laporan'],
            ['dokumen hasil evaluasi teknologi data', 'Laporan'],
            ['surat tugas dan laporan administrasi teknologi data', 'Laporan'],
            ['laporan deteksi dan perbaikan terhadap permasalahan teknologi data', 'Dokumen'],
            ['laporan pengelolaan pengguna dan hak akses data', 'Laporan'],
            ['dokumen peta data berdasarkan tingkat kerahasiaan informasi', 'Laporan'],
            ['dokumen kumpulan data audit teknologi informasi', 'Laporan'],
            ['dokumen implementasi rancangan fisik sistem jaringan komputer kompleks', 'Laporan'],
            ['dokumen implementasi rancangan logis sistem pengamanan jaringan komputer kompleks', 'Laporan'],
            ['dokumen prosedur pemanfaatan sistem jaringan', 'Dokumen'],
            ['laporan uji coba sistem jaringan komputer kompleks', 'Laporan'],
            ['dokumen hasil evaluasi uji coba sistem jaringan komputer sederhana', 'Laporan'],
            ['dokumen penggunaan sistem jaringan komputer', 'Laporan'],
            ['dokumen optimalisasi sistem jaringan', 'Laporan'],
            ['dokumen hasil deteksi dan atau perbaikan terhadap permasalahan yang terjadi pada sistem jaringan kompleks', 'Laporan'],
            ['dokumen hasil pemeriksaan kesesuaian antara infrastruktur teknologi spesifikasi teknis', 'Dokumen'],
            ['laporan hasil pengujian infrastruktur teknologi informasi', 'Laporan'],
            ['laporan pemeliharaan infrastruktur teknologi informasi', 'Laporan'],
            ['laporan pemasangan infrastruktur teknologi informasi', 'Laporan'],
            ['dokumen aturan akses keamanan fisik teknologi informasi', 'Laporan'],
            ['laporan hasil deteksi dan atau perbaikan terhadap permasalahan infrastruktur teknologi informasi', 'Laporan'],
            ['dokumen prosedur pemanfaatan infrastruktur teknologi informasi', 'Dokumen'],
            ['laporan hasil penyiapan peralatan video conference, monitoring peralatan, dan pengaturan layout', 'Laporan'],
            ['dokumen optimalisasi kinerja infrastruktur teknologi informasi', 'Laporan'],
            ['dokumen hasil perancangan sistem informasi', 'Laporan'],
            ['program aplikasi sistem informasi', 'Laporan'],
            ['dokumentasi hasil pengembangan program aplikasi sistem informasi', 'Laporan'],
            ['dokumen contoh data uji coba sistem informasi', 'Dokumen'],
            ['laporan uji coba sistem informasi', 'Laporan'],
            ['laporan hasil deteksi dan atau perbaikan kerusakan sistem informasi', 'Laporan'],
            ['buku petunjuk operasional program aplikasi sistem informasi', 'Laporan'],
            ['dokumen pengembangan sistem informasi', 'Laporan'],
            ['laporan pelaksanaan instalasi dan upgrade dan konfigurasi sistem operasi dan/atau aplikasi', 'Laporan'],
            ['laporan hasil data crawling, data feeding, atau data loading', 'Dokumen'],
            ['laporan manipulasi data', 'Laporan'],
            ['dokumen sistem proyeksi data spasial', 'Laporan'],
            ['peta tematik rinci', 'Laporan'],
            ['laporan hasil pengolahan peta yang telah dilengkapi data atribut dan spasial rinci', 'Laporan'],
            ['story board', 'Laporan'],
            ['flow chart pemrograman multimedia', 'Dokumen'],
            ['dokumen hasil editing objek multimedia kompleks', 'Laporan'],
            ['dokumen objek multimedia kompleks', 'Laporan'],
            ['dokumen prototype kompleks pada program multimedia', 'Laporan'],
            ['program multimedia kompleks', 'Laporan'],
            ['Disposisi Pimpinan', 'dokumen pengembangan sistem informasi'],
            ['Peraturan perundang-undangan yang berlaku', 'Seluruh butir kegiatan dalam uraian tugas'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Rencana Pedoman Kerja untuk Penyusunan program kerja', 'tp' => [1,2,3]],
            ['nama' => 'POK untuk Penjadualan kegiatan dan penyusunan rencana kerja', 'tp' => [4,5,6]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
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

    /**
     * Analis Pengembangan Kompetensi ASN Ahli Pertama (ID 378, 385) - Hal 43-47, 73-75
     */
    private function seedAnalisBangkomPertama(int $jabId, string $atasan): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => $atasan,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan analisis pengembangan kompetensi ASN melalui pengumpulan dan pengolahan data kompetensi, identifikasi kebutuhan pengembangan kompetensi, penyusunan bahan perencanaan pengembangan kompetensi, pemantauan, evaluasi, serta penyusunan laporan pengembangan kompetensi ASN dalam rangka meningkatkan kualitas dan profesionalisme aparatur.',
            'pendidikan_formal' => 'Minimal S-1/D-IV bidang Manajemen, Psikologi, Administrasi Negara/Publik, Pendidikan, Hukum, Ekonomi, atau bidang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Pengalaman bidang kepegawaian/pengembangan SDM',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melaksanakan analisis pengembangan kompetensi ASN melalui kegiatan pengumpulan dan pengolahan data, identifikasi kebutuhan kompetensi, analisis kesenjangan kompetensi, pemetaan kompetensi, penyusunan bahan program pengembangan kompetensi, monitoring, evaluasi, serta penyusunan laporan dan rekomendasi pengembangan kompetensi ASN.',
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
            'kelas_jabatan' => 16,
            'tanggung_jawab' => [
                'Keakuratan data dan informasi kompetensi ASN.',
                'Ketepatan hasil analisis kebutuhan pengembangan kompetensi.',
                'Kesesuaian bahan program pengembangan kompetensi dengan kebutuhan organisasi.',
                'Ketepatan penyusunan laporan kegiatan pengembangan kompetensi.',
                'Kerahasiaan data pegawai yang digunakan dalam analisis.',
            ],
            'wewenang' => [
                'Mengakses data ASN sesuai kewenangan untuk keperluan analisis kompetensi.',
                'Mengolah dan menganalisis data pengembangan kompetensi ASN.',
                'Menyusun bahan rekomendasi pengembangan kompetensi.',
                'Memberikan masukan teknis terkait kebutuhan pengembangan kompetensi.',
                'Melakukan koordinasi dengan unit kerja terkait pengembangan kompetensi ASN.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Mengumpulkan data dan informasi terkait profil kompetensi ASN.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan inventarisasi data pendidikan, pelatihan, pengalaman kerja, dan kinerja ASN.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 4],
            ['nama' => 'Mengolah data kompetensi ASN sebagai bahan analisis pengembangan kompetensi.', 'satuan' => 'Dokumen', 'jml' => 24, 'jam' => 6],
            ['nama' => 'Mengidentifikasi kebutuhan pengembangan kompetensi ASN berdasarkan jabatan dan kebutuhan organisasi.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan analisis kesenjangan kompetensi (competency gap) ASN.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 12],
            ['nama' => 'Melakukan pemetaan kebutuhan pengembangan kompetensi pegawai.', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Menyusun bahan rencana pengembangan kompetensi ASN.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Membantu penyusunan program pengembangan kompetensi ASN.', 'satuan' => 'Program', 'jml' => 15, 'jam' => 8],
            ['nama' => 'Mengidentifikasi metode pengembangan kompetensi yang sesuai dengan kebutuhan ASN.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyiapkan bahan pelaksanaan kegiatan pengembangan kompetensi ASN.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan monitoring pelaksanaan pengembangan kompetensi ASN.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengumpulkan data hasil pelaksanaan pengembangan kompetensi.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Membantu melakukan evaluasi pelaksanaan program pengembangan kompetensi.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun bahan rekomendasi peningkatan pengembangan kompetensi ASN.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun laporan pelaksanaan kegiatan pengembangan kompetensi ASN.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 4],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Data profil kompetensi ASN', 'Dokumen'],
            ['Data inventarisasi kompetensi ASN', 'Dokumen'],
            ['Data hasil pengolahan kompetensi', 'Dokumen'],
            ['Dokumen identifikasi kebutuhan kompetensi', 'Dokumen'],
            ['Hasil analisis kesenjangan kompetensi', 'Dokumen'],
            ['Peta kebutuhan pengembangan kompetensi', 'Dokumen'],
            ['Bahan rencana pengembangan kompetensi', 'Dokumen'],
            ['Dokumen program pengembangan kompetensi', 'Program'],
            ['Rekomendasi metode pengembangan kompetensi', 'Dokumen'],
            ['Dokumen pendukung kegiatan', 'Dokumen'],
            ['Laporan monitoring kegiatan', 'Laporan'],
            ['Data hasil pelaksanaan pengembangan kompetensi', 'Dokumen'],
            ['Dokumen evaluasi program', 'Laporan'],
            ['Bahan rekomendasi', 'Dokumen'],
            ['Laporan kegiatan', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Data profil ASN', 'tp' => [1,2,3]],
            ['nama' => 'Data jabatan dan standar kompetensi jabatan', 'tp' => [4,5,6]],
            ['nama' => 'Data pendidikan dan pelatihan ASN', 'tp' => [6,7,8,9]],
            ['nama' => 'Data hasil penilaian kinerja ASN', 'tp' => [10,11]],
            ['nama' => 'Dokumen perencanaan organisasi (Renstra/Renja)', 'tp' => [15]],
            ['nama' => 'Data kebutuhan unit kerja', 'tp' => [13]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Sistem informasi kepegawaian',
            'Peraturan dan pedoman pengembangan',
            'Peraturan tentang SOTK instansi',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    /**
     * Arsiparis Ahli Pertama (ID 386, 413) - Hal 76-78, 116-118
     */
    private function seedArsiparisPertama(int $jabId, string $atasan): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => $atasan,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengelolaan arsip dinamis dan arsip statis melalui kegiatan penciptaan, pengolahan, pemeliharaan, penyusutan, penyimpanan, dan pelayanan arsip sesuai dengan ketentuan kearsipan guna mendukung tertib administrasi, akuntabilitas, dan penyediaan informasi arsip pada Direktorat Jenderal Badan Peradilan Agama.',
            'pendidikan_formal' => 'Minimal D-IV/S-1 bidang Kearsipan, Ilmu Perpustakaan, Administrasi Negara/Publik, Manajemen, atau bidang yang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Pengalaman bidang administrasi/kearsipan',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melaksanakan pengelolaan arsip dinamis dan arsip statis melalui kegiatan identifikasi, klasifikasi, pemberkasan, penataan, pemeliharaan, digitalisasi, penyusutan, dan pelayanan arsip; mampu menggunakan sistem informasi kearsipan serta menyusun laporan pengelolaan arsip sesuai ketentuan peraturan perundang-undangan.',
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
            'kelas_jabatan' => 16,
            'tanggung_jawab' => [
                'Ketepatan pengelolaan dan penataan arsip sesuai standar kearsipan.',
                'Keamanan dan kerahasiaan arsip yang dikelola.',
                'Kelengkapan dan keakuratan data arsip.',
                'Ketersediaan arsip yang mudah ditemukan kembali.',
                'Ketepatan pelaksanaan penyusutan arsip sesuai ketentuan.',
                'Kualitas laporan pelaksanaan kegiatan kearsipan.',
            ],
            'wewenang' => [
                'Melakukan identifikasi dan pengelompokan arsip sesuai klasifikasi.',
                'Mengakses arsip sesuai kewenangan dalam pelaksanaan tugas.',
                'Melakukan penataan, penyimpanan, dan pemeliharaan arsip.',
                'Mengusulkan perbaikan pengelolaan arsip pada unit kerja.',
                'Memberikan layanan informasi arsip sesuai prosedur.',
                'Menggunakan sarana dan aplikasi kearsipan sesuai kewenangan.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan K/L di bidang Kearsipan', 'dalam_hal' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Kearsipan', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Melakukan seleksi arsip inaktif yang akan dimusnahkan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melaksanakan pemusnahan arsip', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melakukan penyeleksian arsip inaktif yang akan diserahkan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melaksanakan penyerahan arsip statis', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Melakukan penelusuran sumber/arsip dan referensi dalam rangka penyusunan sarana bantu penemuan kembali arsip statis (guide arsip)', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melakukan rewashing arsip microfilm/microfische dan atau laminasi arsip peta', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melakukan penelusuran dan pemindaian arsip sesuai tema dalam rangka pelaksanaan pameran arsip tekstual dan virtual', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 20],
            ['nama' => 'Melakukan penyusunan katalog/display unjuk citra pameran arsip tekstual dan virtual', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 20],
            ['nama' => 'Melakukan Pelayanan Arsip Statis (Layanan Jasa Penelusuran)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            ['nama' => 'Melakukan penelusuran referensi dan pencarian data dalam rangka penyusunan SOP Kearsipan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 20],
            ['nama' => 'Melakukan penilaian prestasi kerja Arsiparis tingkat Instansi (menilai Arsiparis jenjang Keterampilan dan Arsiparis Ahli Pertama)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            ['nama' => 'Melakukan identifikasi dan pengolahan data', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Mengikuti kegiatan ilmiah di bidang kearsipan secara langsung', 'satuan' => 'Sertifikat', 'jml' => 7, 'jam' => 30],
            ['nama' => 'Melakukan pengembangan teknologi di bidang kearsipan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            ['nama' => 'Melakukan penyusunan/penyiapan bahan materi penyuluhan bimtek, bimkos, apresiasi, sosialosasi kearsipan.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Laporan dan daftar seleksi arsip inaktif yang akan musnah', 'Dokumen'],
            ['Laporan, daftar arsip dan berita acara musnah', 'Dokumen'],
            ['Laporan dan daftar arsip inaktif yang akan diserahkan', 'Dokumen'],
            ['Daftar arsip dan berita acara penyerahan arsip', 'Dokumen'],
            ['Laporan penelusuran sumber data/arsip', 'Dokumen'],
            ['Daftar Arsip statis', 'Dokumen'],
            ['Laporan penelusuran arsip dan pemindahan arsip', 'Dokumen'],
            ['Katalog pameran', 'Dokumen'],
            ['Laporan pelayanan arsip statis', 'Dokumen'],
            ['Laporan Penelusuran Referensi dan Pencarian Data Dalam', 'Dokumen'],
            ['Laporan Verifikasi Penilaian Prestasi Kerja Arsiparis Tingkat Instansi', 'Dokumen'],
            ['Daftar arsip yang telah di publikasi di jaringan informasi kearsipan nasional(JIKN)', 'Dokumen'],
            ['Mengikuti seminar workshop atau diskusi ilmiah', 'Dokumen'],
            ['Naskah keputusan atas produk temuan teknologi tepat guna', 'Dokumen'],
            ['Penulisan handout atau modul diklat', 'Dokumen'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Melaksanakan kegiatan pengolaan arsip dinamis', 'tp' => [1,2,3,4]],
            ['nama' => 'Melaksanakan kegiatan pengolaan arsip statis', 'tp' => [5,6,7,8,9]],
            ['nama' => 'Pembinaan kerasipan', 'tp' => [10,11]],
            ['nama' => 'Pengolahan dan penyajian arsip menjadi informasi', 'tp' => [12]],
            ['nama' => 'Tugas tambahan', 'tp' => [13,14,15]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Peraturan perundang-undangan yang berlaku',
            'Perka ANRI no. 4 tahun 2017',
            'Perka ANRI no. 23 tahun 2017',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    /**
     * Penata Layanan Operasional (ID 379, 387, 394, 414) - Hal 48-50, 79-81, 106-108, 119-122
     */
    private function seedPenataLayanan(int $jabId, string $atasan): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => $atasan,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan operasional pelayanan administrasi, meliputi perencanaan, pelaksanaan, pengendalian dan evaluasi layanan serta pengelolaan data dan dokumen administratif sesuai ketentuan peraturan perundang-undangan. Memastikan terselengaranya pelayanan/administrasi yang tertib, tepat waktu, efektif, efisien, dan berorientasi pada kepuasan pegawai.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => 'Pengalaman dibidang administrasi/pelayanan publik',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoOperasional(),
            'keterampilan_kerja' => 'Mampu melaksanakan administrasi perkantoran dan layanan operasional melalui kegiatan pengelolaan dokumen, surat-menyurat, data administrasi, penyiapan kegiatan, pelayanan internal, serta penggunaan aplikasi perkantoran untuk mendukung kelancaran pelaksanaan tugas organisasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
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
            'kelas_jabatan' => 15,
            'tanggung_jawab' => [
                'Ketepatan, ketelitian, dan kebenaran data pelayanan',
                'Ketaatan terhadap SOP dan Peraturan',
                'Ketertiban administrasi dan keamanan dokumen',
                'Kualitas pelayanan sesuai standar',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Bagian Penata Layanan Operasional',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan',
                'Mengolah dan memverifikasi data /berkas pelayanan',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian/Kepala Subdirektorat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian/Kepala Seksi Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Membantu penyusunan laporan kegiatan rutin dan insidental unit kerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menginput, memperbaharui dan mengolah data operasional pemerintahan melalui aplikasi atau sistem informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun rekapitulasi data kegiatan untuk bahan monitoring dan evaluasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Memberikan layanan administrasi kepada pegawai sesuai SOP unit kerja', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Membantu penanganan permohonan informasi, pengaduan atau konsultasi', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyampaikan informasi kegiatan/layanan secara tepat dan benar', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Membantu persiapan dan pelaksanaan rapat, pertemuan serta acara kedinasan (notulen, daftar hadir, konsumsi, perlengkapan)', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mendukung kegiatan koordinasi, kunjungan kerja dan agenda resmi lainnya', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Menjaga kebersihan, ketertiban dan keamanan ruang kerja', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun laporan kegiatan harian, mingguan atau bulanan sesuai arahan atasan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyampaikan laporan pertanggungjawaban pelaksanaan tugas sesuai format yang berlaku', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Berkoordinasi dengan rekan kerja dan instansi terkait dalam penyelesaian pekerjaan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Memberikan masukan terkait perbaikan proses kerja administratif kegiatan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Dokumen administrasi yang diproses/diterbitkan sesuai ketentuan', 'Dokumen'],
            ['Laporan realisasi kegiatan pelayanan', 'Dokumen'],
            ['Data dan arsip pelayanan yang tertata rapi', 'Dokumen'],
            ['Informasi pelayanan yang akurat dan tepat waktu', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Nota dinas, disposisi, instruksi kerja, draf laporan kegiatan', 'tp' => [1,6,9,10,11]],
            ['nama' => 'Data dan informasi operasional (data dari unit kerja/instansi terkait, informasi terkait pelaksanaan kegiatan kedinasan, arsip elektronik dan manual)', 'tp' => [2,3,5]],
            ['nama' => 'Peraturan dan Ketentuan (Peraturan perundang-undangan yang relevan, SOP unit kerja, pedoman administrasi)', 'tp' => [4]],
            ['nama' => 'Agenda kegiatan kedinasan (jadwal rapat, pertemuan dan kunjungan kerja, undangan resmi dan notulen kegiatan)', 'tp' => [7,8]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [14]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    /**
     * Pengolah Data dan Informasi (ID 380, 388, 395, 415) - Hal 51-53, 82-84, 109-111, 123-125
     */
    private function seedPengolahData(int $jabId, string $atasan): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Pengembangan Tenaga Teknis Peradilan Agama',
            'pengawas' => $atasan,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan teknis operasional yang meliputi pengumpulan, pencatatan, verifikasi, pengolahan, penyajian serta pemeliharaan data dan informasi, mendukung tersedianya data yang akurat, lengkap dan mutakhir sebagai dasar dalam perencanaan, pelaporan, monitoring, evaluasi serta pelayanan.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => 'Pengalaman dibidang administrasi/pelayanan publik',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoOperasional(),
            'keterampilan_kerja' => 'Mampu melaksanakan pengumpulan, pengolahan, verifikasi, validasi, pemutakhiran, dan penyajian data serta informasi; mengoperasikan aplikasi pengolah data dan sistem informasi; menyusun laporan data; serta menjaga kualitas dan keamanan informasi untuk mendukung pelaksanaan tugas organisasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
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
            'kelas_jabatan' => 13,
            'tanggung_jawab' => [
                'Ketepatan, kelengkapan dan validitas data yang diolah',
                'Keamanan, keteraturan dan kerahasiaan data/informasi',
                'Tersedianya laporan data secara tepat waktu sesuai kebutuhan pimpinan',
            ],
            'wewenang' => [
                'Mengakses dan mengolah data sesuai otorisasi',
                'Menyajikan data kepada pimpinan/unit kerja terkait',
                'Memberikan masukan teknis terkait pengelolaan data',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Mengumpulkan data dari unit kerja/instansi terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan verifikasi dan validasi data untuk menjamin kelengkapan dan kebenaran', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menginput dan mengolah data ke dalam sistem /aplikasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun rekapitulasi, tabel, grafik dan ringkasan data', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Menyajikan data dan informasi dalam bentuk laporan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan pemeliharaan arsip data baik manual maupun elektronik', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 15],
            ['nama' => 'Membantu pengembangan dan pemanfaatan aplikasi pengolahan data', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 15],
            ['nama' => 'Menyusun laporan hasil pengolahan data dan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyimpan dan menjaga kerahasiaan data sesuai ketentuan', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Data yang telah terhimpun, tervalidasi dan terolah', 'Dokumen'],
            ['Rekapitulasi data dalam bentuk tabel/grafik/diagram', 'Dokumen'],
            ['Laporan pengolahan data dan informasi', 'Dokumen'],
            ['Arsip data manual maupul elektronik yang tertata', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Data mentah dari unit kerja dan instansi terkait (data hasil survey,monitoring dan evaluasi)', 'tp' => [1,2,3,4]],
            ['nama' => 'Dokumen Laporan dan arsip administrasi (Surat tugas, nota dinas, disposisi pimpinan, arsip manual maupun elektronik)', 'tp' => [5,6,7,8,9]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [10]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data', 'tp' => array_keys($tpMap), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => array_keys($tpMap), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data dan Informasi',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }
}
