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

class SyariahUraianTugasSeeder extends Seeder
{
    /**
     * Seeder untuk seluruh 21 Formasi Jabatan di:
     * Sub Direktorat Syariah (Ditpratalak Badilag MA-RI)
     * Target IDs: 471 s/d 491
     * Dokumen sumber: DITPRATALAK - FORM ANJAB ABK 2026 SUBDIT SYARIAH (79 halaman)
     */
    public function run(): void
    {
        DB::transaction(function () {
            // Unit 50: Sub Direktorat Syariah
            $this->seedJab471(); // Kepala Sub Direktorat Syariah (DJA.4.03)
            $this->seedJab472(); // Analis Kebijakan Ahli Muda
            $this->seedJab473(); // Perancang Peraturan Perundang-undangan Ahli Muda

            // Unit 51: Seksi Pengkajian Syariah dan Hisab Rukyat
            $this->seedJab474(); // Kepala Seksi Pengkajian Syariah dan Hisab Rukyat (DJA.4.03.01)
            $this->seedAnalisKebijakanPertama(475, 'Kepala Seksi Pengkajian Syariah dan Hisab Rukyat');
            $this->seedPerancangPertamaPengkajian(476);
            $this->seedPenataLayanan(477, 'Kepala Seksi Pengkajian Syariah dan Hisab Rukyat');
            $this->seedPengolahData(478, 'Kepala Seksi Pengkajian Syariah dan Hisab Rukyat');
            $this->seedOperatorLayanan(479, 'Kepala Seksi Pengkajian Syariah dan Hisab Rukyat');

            // Unit 52: Seksi Kodifikasi dan Yurisprudensi Perkara Syariah
            $this->seedJab480(); // Kepala Seksi Kodifikasi dan Yurisprudensi Perkara Syariah (DJA.4.03.02)
            $this->seedAnalisKebijakanPertama(481, 'Kepala Seksi Kodifikasi dan Yurisprudensi Perkara Syariah');
            $this->seedPerancangPertamaKodifikasi(482);
            $this->seedPenataLayanan(483, 'Kepala Seksi Kodifikasi dan Yurisprudensi Perkara Syariah');
            $this->seedPengolahData(484, 'Kepala Seksi Kodifikasi dan Yurisprudensi Perkara Syariah');
            $this->seedOperatorLayanan(485, 'Kepala Seksi Kodifikasi dan Yurisprudensi Perkara Syariah');

            // Unit 53: Seksi Evaluasi dan Pengendalian
            $this->seedJab486(); // Kepala Seksi Evaluasi dan Pengendalian (DJA.4.03.03)
            $this->seedAnalisKebijakanPertama(487, 'Kepala Seksi Evaluasi dan Pengendalian');
            $this->seedPerancangPertamaEvaluasi(488);
            $this->seedPenataLayanan(489, 'Kepala Seksi Evaluasi dan Pengendalian');
            $this->seedPengolahData(490, 'Kepala Seksi Evaluasi dan Pengendalian');
            $this->seedOperatorLayanan(491, 'Kepala Seksi Evaluasi dan Pengendalian');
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

    // ==========================================
    // REUSABLE SEEDERS FOR REPEATING POSITIONS
    // ==========================================

    /**
     * Analis Kebijakan Ahli Pertama (Kelas 17) - Digunakan oleh ID 475, 481, 487
     */
    private function seedAnalisKebijakanPertama(int $jabId, string $pengawas): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => $pengawas,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan analisis dan advokasi kebijakan melalui pengumpulan data dan informasi, identifikasi isu kebijakan, penyusunan bahan kajian, analisis permasalahan kebijakan, serta penyusunan rekomendasi kebijakan dengan tingkat kompleksitas rendah untuk mendukung perumusan dan evaluasi kebijakan organisasi.',
            'pendidikan_formal' => 'Minimal S-1/D-IV rumpun ilmu humaniora, sosial, hukum, administrasi, ekonomi, manajemen, atau bidang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Pengalaman dalam bidang kajian, perencanaan, administrasi pemerintahan, atau analisis kebijakan',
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
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melaksanakan analisis kebijakan melalui kegiatan identifikasi isu, pengumpulan dan pengolahan data, telaahan regulasi, penyusunan bahan kajian, analisis permasalahan, monitoring dan evaluasi kebijakan, serta penyusunan bahan rekomendasi sebagai pendukung pengambilan keputusan pimpinan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 17,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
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
        ]);

        $this->saveHk($ut->id, [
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
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Renstra dan Renja organisasi', 'tp' => [1, 4]],
            ['nama' => 'Data kinerja organisasi', 'tp' => [2, 3]],
            ['nama' => 'Data statistik dan laporan kegiatan', 'tp' => [15]],
            ['nama' => 'Dokumen kebijakan sebelumnya', 'tp' => [6, 13]],
            ['nama' => 'Hasil penelitian/kajian terdahulu', 'tp' => [11, 12]],
            ['nama' => 'Masukan unit kerja terkait', 'tp' => [14]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 15), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Aplikasi pengolah data & dokumen',
            'Sistem informasi organisasi',
            'Peraturan dan pedoman analisis kebijakan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Penata Layanan Operasional (Kelas 15) - Digunakan oleh ID 477, 483, 489
     */
    private function seedPenataLayanan(int $jabId, string $pengawas): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => $pengawas,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan operasional pelayanan administrasi, meliputi perencanaan, pelaksanaan, pengendalian dan evaluasi layanan serta pengelolaan data dan dokumen administratif sesuai ketentuan peraturan perundang-undangan. Memastikan terselengaranya pelayanan/administrasi yang tertib, tepat waktu, efektif, efisien, dan berorientasi pada kepuasan pegawai.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => 'Pengalaman dibidang administrasi/pelayanan publik',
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Penata Layanan Operasional',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 15,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyusun konsep surat dinas, nota dinas, disposisi, dan dokumen kedinasan lainnya', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Melakukan pencatatan, pengklasifikasian dan distribusi surat masuk dan surat keluar', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Mengarsipkan dokumen dan berkas sesuai sistem kearsipan yang berlaku', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Membantu penyusunan laporan kegiatan rutin dan insidental unit kerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menginput, memperbaharui dan mengolah data operasional pemerintahan melalui aplikasi atau sistem informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Menyusun rekapitulasi data kegiatan untuk bahan monitoring dan evaluasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Menyediakan data pendukung untuk kebutuhan pimpinan dan unit kerja terkait', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Memberikan layanan administrasi kepada pegawai sesuai SOP unit kerja', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Membantu penanganan permohonan informasi, pengaduan atau konsultasi', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Menyampaikan informasi kegiatan/layanan secara tepat dan benar', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Membantu persiapan dan pelaksanaan rapat, pertemuan serta acara kedinasan (notulen, daftar hadir, konsumsi, perlengkapan)', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Mendukung kegiatan koordinasi, kunjungan kerja dan agenda resmi lainnya', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas protokoler sederhana (penyambutan tamu, penyediaan ruang rapat)', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Menginventarisasi, mendistribusikan dan memelihara sarana prasarana kantor', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Mengajukan kebutuhan ATK dan logistik pendukung operasional', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Menjaga kebersihan, ketertiban dan keamanan ruang kerja', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Menyusun laporan kegiatan harian, mingguan atau bulanan sesuai arahan atasan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyampaikan laporan pertanggungjawaban pelaksanaan tugas sesuai format yang berlaku', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Berkoordinasi dengan rekan kerja dan instansi terkait dalam penyelesaian pekerjaan', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Memberikan masukan terkait perbaikan proses kerja administratif', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['Dokumen administrasi yang diproses/diterbitkan sesuai ketentuan', 'Dokumen'],
            ['Laporan realisasi kegiatan pelayanan', 'Dokumen'],
            ['Data dan arsip pelayanan yang tertata rapi', 'Dokumen'],
            ['Informasi pelayanan yang akurat dan tepat waktu', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Surat-menyurat dan dokumen administrasi (surat masuk dan surat keluar), nota dinas, disposisi, instruksi kerja, draf laporan kegiatan', 'tp' => [1, 4, 17, 18]],
            ['nama' => 'Data dan informasi operasional (data dari unit kerja/instansi terkait, informasi terkait pelaksanaan kegiatan kedinasan, arsip elektronik dan manual)', 'tp' => [3, 5, 6, 7, 9, 10, 16, 19]],
            ['nama' => 'Peraturan dan Ketentuan (Peraturan perundang-undangan yang relevan, SOP unit kerja, pedoman administrasi)', 'tp' => [8, 20]],
            ['nama' => 'Formulir dan instrumen kerja (form daftar hadir/kegiatan, form permintaan atk, form pengarsipan atau pencatatan surat)', 'tp' => [2, 14, 15]],
            ['nama' => 'Agenda kegiatan kedinasan (jadwal rapat, pertemuan dan kunjungan kerja, undangan resmi dan notulen kegiatan)', 'tp' => [11, 12, 13]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [21]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 21), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Pengolah Data dan Informasi (Kelas 13) - Digunakan oleh ID 478, 484, 490
     */
    private function seedPengolahData(int $jabId, string $pengawas): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => $pengawas,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan teknis operasional yang meliputi pengumpulan, pencatatan, verifikasi, pengolahan, penyajian serta pemeliharaan data dan informasi, mendukung tersedianya data yang akurat, lengkap dan mutakhir sebagai dasar dalam perencanaan, pelaporan, monitoring, evaluasi serta pelayanan.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => 'Pengalaman dibidang administrasi/pelayanan publik',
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melaksanakan pengumpulan, pengolahan, verifikasi, validasi, pemutakhiran, dan penyajian data serta informasi; mengoperasikan aplikasi pengolah data dan sistem informasi; menyusun laporan data; serta menjaga kualitas dan keamanan informasi untuk mendukung pelaksanaan tugas organisasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 13,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Mengumpulkan data dari unit kerja/instansi terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 21],
            ['nama' => 'Melakukan verifikasi dan validasi data untuk menjamin kelengkapan dan kebenaran', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 21],
            ['nama' => 'Menginput dan mengolah data ke dalam sistem /aplikasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 21],
            ['nama' => 'Menyusun rekapitulasi, tabel, grafik dan ringkasan data', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 21],
            ['nama' => 'Menyajikan data dan informasi dalam bentuk laporan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 21],
            ['nama' => 'Melakukan pemeliharaan arsip data baik manual maupun elektronik', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 21],
            ['nama' => 'Membantu pengembangan dan pemanfaatan aplikasi pengolahan data', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 21],
            ['nama' => 'Menyusun laporan hasil pengolahan data dan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 21],
            ['nama' => 'Menyimpan dan menjaga kerahasiaan data sesuai ketentuan', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 21],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 21],
        ]);

        $this->saveHk($ut->id, [
            ['Data yang telah terhimpun, tervalidasi dan terolah', 'Dokumen'],
            ['Rekapitulasi data dalam bentuk tabel/grafik/diagram', 'Dokumen'],
            ['Laporan pengolahan data dan informasi', 'Dokumen'],
            ['Arsip data manual maupul elektronik yang tertata', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Data mentah dari unit kerja dan instansi terkait (data hasil survey,monitoring dan evaluasi)', 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Dokumen Laporan dan arsip administrasi (Surat tugas, nota dinas, disposisi pimpinan, arsip manual maupun elektronik)', 'tp' => [5, 6, 7, 8, 9]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [10]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data dan Informasi', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 10), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data dan Informasi',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Operator Layanan Operasional (Kelas 11) - Digunakan oleh ID 479, 485, 491
     */
    private function seedOperatorLayanan(int $jabId, string $pengawas): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => $pengawas,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan layanan operasional pimpinan meliputi pengoperasian dan pemeliharaan kendaraan dinas, pelayanan transportasi, serta dukungan kelancaran mobilitas pimpinan sesuai ketentuan dan arahan pimpinan.',
            'pendidikan_formal' => 'SLTA/SMA/SMK sederajat, Administrasi Perkantoran dansejenisnya.',
            'pendidikan_pelatihan' => ['Pelatihan Mengemudi; Defensive Driving/Mengemudi Berkeselamatan; Pelayanan Prima; P3K/Penanganan Keadaan Darurat; Pemeliharaan Kendaraan Ringan; Etika dan Protokoler Pelayanan Pimpinan'],
            'pengalaman_kerja' => 'Memiliki pengalaman sebagai pengemudi/driver atau pekerjaan yang berkaitan dengan pelayanan operasional kendaraan',
            'tanggung_jawab' => [
                'Keamanan dan keselamatan pimpinan selama perjalanan.',
                'Kesiapan, kelayakan, kebersihan, dan keamanan kendaraan dinas.',
                'Ketepatan waktu dan kelancaran pelayanan transportasi pimpinan.',
                'Pemeliharaan dan penggunaan kendaraan dinas sesuai ketentuan.',
                'Ketertiban administrasi penggunaan dan pemeliharaan kendaraan.',
                'Kerahasiaan informasi dan pembicaraan pimpinan yang diketahui dalam pelaksanaan tugas.',
            ],
            'wewenang' => [
                'Mengoperasikan kendaraan dinas sesuai penugasan.',
                'Menentukan rute perjalanan yang aman dan efektif.',
                'Melakukan pemeriksaan kondisi kendaraan sebelum dan selama digunakan.',
                'Mengusulkan perawatan atau perbaikan kendaraan yang mengalami gangguan.',
                'Meminta informasi jadwal, tujuan, dan kebutuhan perjalanan pimpinan.',
                'Melakukan koordinasi dengan pihak terkait untuk kelancaran pelayanan transportasi pimpinan.',
                'Menunda penggunaan kendaraan apabila kondisi kendaraan atau situasi perjalanan dinilai tidak aman, dengan melaporkan kepada atasan.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => [
                'tempat_kerja' => 'Di dalam dan luar ruangan',
                'suhu' => 'Dingin , dan panas',
                'udara' => 'angin',
                'keadaan_ruangan' => 'Memadai',
                'letak' => 'Strategis',
                'penerangan' => 'Cukup',
                'suara' => 'bising',
                'keadaan_tempat_kerja' => 'Bersih',
                'getaran' => 'ada',
            ],
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melaksanakan layanan operasional perkantoran melalui kegiatan administrasi dasar, pengelolaan dokumen, penginputan data, pelayanan informasi, penyiapan kebutuhan kegiatan, pengoperasian peralatan kantor, serta koordinasi pelaksanaan tugas untuk mendukung kelancaran kegiatan organisasi.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 11,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyiapkan kendaraan dinas sebelum digunakan untuk mendukung mobilitas pimpinan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 14],
            ['nama' => 'Mengemudikan kendaraan dinas untuk mengantar dan menjemput pimpinan sesuai jadwal dan tujuan yang ditetapkan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 14],
            ['nama' => 'Memastikan keselamatan, keamanan, kenyamanan, dan ketepatan waktu selama perjalanan pimpinan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 14],
            ['nama' => 'Memeriksa kondisi kendaraan secara rutin, meliputi bahan bakar, oli, ban, rem, lampu, dan perlengkapan keselamatan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 14],
            ['nama' => 'Menjaga kebersihan, kerapian, dan kesiapan kendaraan dinas.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 14],
            ['nama' => 'Menentukan dan menyesuaikan rute perjalanan berdasarkan tujuan, kondisi lalu lintas, dan pertimbangan keamanan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 14],
            ['nama' => 'Memberikan pelayanan dan dukungan operasional kepada pimpinan selama pelaksanaan perjalanan atau kegiatan kedinasan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 14],
            ['nama' => 'Melaksanakan perawatan ringan kendaraan dan melaporkan kerusakan atau gangguan kendaraan kepada atasan/petugas yang berwenang.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 14],
            ['nama' => 'Mengelola pencatatan penggunaan kendaraan, perjalanan, bahan bakar, dan pemeliharaan kendaraan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 14],
            ['nama' => 'Melaksanakan koordinasi terkait jadwal, lokasi, dan kebutuhan transportasi pimpinan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 14],
            ['nama' => 'Menjaga kerahasiaan informasi dan pembicaraan pimpinan yang diketahui selama melaksanakan tugas.', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 14],
            ['nama' => 'Melaksanakan tugas operasional lainnya yang diberikan oleh pimpinan sesuai dengan tugas dan fungsi jabatan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 14],
        ]);

        $this->saveHk($ut->id, [
            ['Kendaraan dinas siap dan layak digunakan', 'Kegiatan'],
            ['Terlaksananya layanan transportasi pimpinan', 'Kegiatan'],
            ['Perjalanan pimpinan yang aman, nyaman, dan tepat waktu', 'Kegiatan'],
            ['Hasil pemeriksaan kondisi kendaraan', 'Kegiatan'],
            ['Kendaraan dinas yang bersih dan terawat', 'Kegiatan'],
            ['Rute perjalanan yang efektif dan aman', 'Kegiatan'],
            ['Dukungan operasional pimpinan', 'Kegiatan'],
            ['Laporan kondisi dan kerusakan kendaraan', 'Kegiatan'],
            ['Administrasi penggunaan dan pemeliharaan kendaraan', 'Dokumen'],
            ['Informasi dan koordinasi layanan transportasi', 'Kegiatan'],
            ['Terjaganya kerahasiaan informasi pimpinan', 'Kegiatan'],
            ['Laporan pelaksanaan tugas lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Jadwal kegiatan pimpinan', 'tp' => [1]],
            ['nama' => 'Perintah/arahan pimpinan', 'tp' => [2]],
            ['nama' => 'Surat tugas/perintah perjalanan dinas', 'tp' => [2]],
            ['nama' => 'Informasi tujuan dan lokasi kegiatan', 'tp' => [6]],
            ['nama' => 'Jadwal perjalanan dinas', 'tp' => [1]],
            ['nama' => 'Informasi kondisi lalu lintas', 'tp' => [6]],
            ['nama' => 'Dokumen kendaraan', 'tp' => [1]],
            ['nama' => 'Data kondisi kendaraan', 'tp' => [4]],
            ['nama' => 'Catatan penggunaan kendaraan', 'tp' => [9]],
            ['nama' => 'Data penggunaan bahan bakar', 'tp' => [9]],
            ['nama' => 'Data pemeliharaan dan perbaikan kendaraan', 'tp' => [8]],
            ['nama' => 'Informasi kebutuhan operasional pimpinan', 'tp' => [7]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 12), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Operator Layanan Operasional', 'tp' => range(1, 12), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data dan Informasi', 'tp' => range(1, 12), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 12), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) terkait pengemudi dan pelayanan yang baik',
            'Catatan program kerja',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // ==========================================
    // SPECIFIC SEEDERS
    // ==========================================

    /**
     * ID 471: Kepala Sub Direktorat Syariah (DJA.4.03, Kelas 22)
     */
    private function seedJab471(): void
    {
        $ut = $this->upsertUt(471, [
            'kode_jabatan' => 'DJA.4.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan perumusan dan pelaksanaan kebijakan, perumusan standar, norma, kriteria dan prosedur serta pemberian sosialisasi/bimbingan teknis dan evaluasi serta pembinaan di bidang kesyar\'iyahan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKA atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun',
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang Sub Direktorat Syariah',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang Sub Direktorat Syariah',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Memimpin pelaksanaan tugas, fungsi, kegiatan dan akuntabilitas kinerja Sub Direktorat Syariah',
                'Mengevaluasi prestasi kerja para bawahan',
                'Memastikan terwujudnya koodinasi antar unit kerja dan antar instansi terkait',
                'Memantau/memonitor pelaksanaan kegiatan',
                'Memantau/memonitor pelaksanaan koordinasi dengan unit kerja terkait',
                'Melaporkan pelaksanaan tugas kepada atasan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Sub Direktorat Syariah',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 22,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyusun, mereviu, menelaah, mengkaji Naskah Ephimeris (data falakiah)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Menyusun, mereviu, menelaah, mengkaji Naskah Kalender Hijirah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 80],
            ['nama' => 'Menyusun, Mereviu, menelaah, mengkaji naskah kodifikasi ekonomi syariah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 90],
            ['nama' => 'Menyusun yurisprudensi perkara syariah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 80],
            ['nama' => 'Menyusun, mereviu, menelaah, mengkaji permasalahan administrasi penyelesaian perkara jinayat', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 80],
            ['nama' => 'Menyusun laporan monitoring dan pendampingan sidang isbat kesaksisan rukyat hilal', 'satuan' => 'Laporan', 'jml' => 1, 'jam' => 80],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 80],
        ]);

        $this->saveHk($ut->id, [
            ['Laporan naskah ephimeris (data falakiyah)', 'Dokumen'],
            ['Laporan Pelaksanaan Tugas Kalender Hijriah', 'Dokumen'],
            ['Laporan Naskah Kodifikasi ekonomi syariah', 'Dokumen'],
            ['Laporan yurisprodensi perkara syariah', 'Dokumen'],
            ['Laporan Pelaksanaan Tugas Permasalahan penyelesaian perkara jinayat', 'Dokumen'],
            ['Laporan Pendampingan dan Monitoring isbat rukyat hilal', 'Laporan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Data Astronomi', 'tp' => [1]],
            ['nama' => 'Tebel astronomi', 'tp' => [1]],
            ['nama' => 'Rumusan Astronomi', 'tp' => [1]],
            ['nama' => 'Data Observasi', 'tp' => [1]],
            ['nama' => 'Standar Astronomi', 'tp' => [1, 2]],
            ['nama' => 'Data pergerakan bulan dan matahari', 'tp' => [2]],
            ['nama' => 'Fatwa MUI, Peraturan Menteri Keuangan, Peraturan Bank Indonesia, Peraturan Otoritas Jasa Keuangan', 'tp' => [3]],
            ['nama' => 'Perkara Kasasi dan Peninjaun Kembali', 'tp' => [4]],
            ['nama' => 'Qanun (Peraturan NAD)', 'tp' => [5]],
            ['nama' => 'Permohonan sidang isbat dari Kementerian Agama', 'tp' => [6]],
            ['nama' => 'Data Falakiyah', 'tp' => [6]],
            ['nama' => 'Surat Edaran Dirjen tentang posisi hilal', 'tp' => [6]],
            ['nama' => 'Keputusan Direktur Jenderal Badan Peradilan Agama Nomor 1711 tahun 2024 tentang petunjuk Pelaksanaan Tata cara Sidang Isbat Kesaksian Rukyat Hilal', 'tp' => [6]],
            ['nama' => 'Keputusan Bersama Nomor 502 dan Nomor 720 tentang Tata Cara Sidang Isbat Kesaksian Rukyat Hilal', 'tp' => [6]],
            ['nama' => 'Lokasi Rukyat', 'tp' => [6]],
            ['nama' => 'Keputusan Hasil Sidang', 'tp' => [6]],
            ['nama' => 'Restorasi Justice', 'tp' => [5]],
            ['nama' => 'PERMA no 1 Tahun 2024', 'tp' => [5]],
            ['nama' => 'Kajian dan Penelitian', 'tp' => [4]],
            ['nama' => 'Sumber sumber Hukum Islam', 'tp' => [4]],
            ['nama' => 'Putusan Pengadilan', 'tp' => [4]],
            ['nama' => 'FATWA DNS- MUI', 'tp' => [3]],
            ['nama' => 'Regulasi dan Peraturan OJK yang terkait dengan sekuritas syariah', 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [7]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Syariah', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Sub Direktorat Syariah', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 7), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Sub Direktorat Syariah',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Syariah',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 472: Analis Kebijakan Ahli Muda (Kelas 18)
     */
    private function seedJab472(): void
    {
        $ut = $this->upsertUt(472, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan kegiatan analisis dan penyediaan rekomendasi kebijakan di bidang hukum syariah, administrasi peradilan syariah, serta standardisasi layanan teknis peradilan agama.',
            'pendidikan_formal' => 'Minimal S-1 / D-IV di bidang Hukum Islam, Syariah, Hukum, atau Administrasi Publik.',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Berpengalaman dalam melakukan pengolahan data, penyusunan analisis, evaluasi pelaksanaan kebijakan, serta penyusunan naskah rekomendasi kebijakan di bidang administrasi peradilan syariah, hukum keluarga Islam, dan hukum ekonomi syariah',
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
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Subdit Syariah Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Analisis data, penyusunan policy paper, pemahaman tata kelola Peradilan Agama, dan penyusunan naskah perundang-undangan/kebijakan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 18,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Mengumpulkan data & inventarisasi masalah/regulasi bidang syariah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 60],
            ['nama' => 'Menyusun Policy Brief / Kajian Ringkas Kebijakan Syariah', 'satuan' => 'Naskah Kajian', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Mengolah & menganalisis data monev implementasi Juknis/regulasi syariah', 'satuan' => 'Laporan Evaluasi', 'jml' => 12, 'jam' => 60],
            ['nama' => 'Menyusun draf Juknis/Surat Edaran/Standar Layanan Teknis Syariah', 'satuan' => 'Draft Rancangan', 'jml' => 12, 'jam' => 40],
            ['nama' => 'Menyusun bahan tayang & materi sosialisasi/bimtek kebijakan syariah', 'satuan' => 'Bahan Presentasi', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Memfasilitasi/mengikuti rapat koordinasi & perumusan kebijakan syariah', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 60],
            ['nama' => 'Menyusun tanggapan/catatan telaahan staf atas permohonan petunjuk teknis syariah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 60],
        ]);

        $this->saveHk($ut->id, [
            ['Dokumen basis data dan inventarisasi isu strategis syariah.', 'Dokumen'],
            ['Naskah kajian awal / Policy Brief.', 'Naskah Kajian'],
            ['Laporan hasil evaluasi kebijakan syariah.', 'Laporan Evaluasi'],
            ['Draf Surat Edaran, Juknis, atau Catatan Pertimbangan Kebijakan.', 'Draft Rancangan'],
            ['Bahan tayang, modul sosialisasi, dan laporan kegiatan diseminasi.', 'Bahan Presentasi'],
            ['Kebijakan', 'Laporan'],
            ['Bahan Telaahan', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Data Perkara & Laporan Peradilan Agama', 'tp' => [1]],
            ['nama' => 'Regulasi & Peraturan Perundang-undangan', 'tp' => [2, 3, 4]],
            ['nama' => 'Surat Permohonan Petunjuk Teknis & Pengaduan', 'tp' => [7]],
            ['nama' => 'Hasil Risalah & Notulensi Rapat Koordinasi', 'tp' => [5]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 7), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Sub Direktorat Syariah',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Syariah',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 473: Perancang Peraturan Perundang-undangan Ahli Muda (Kelas 18)
     */
    private function seedJab473(): void
    {
        $ut = $this->upsertUt(473, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan perancangan, penyusunan, pengkajian, pengharmonisasian, pembahasan, dan evaluasi peraturan perundang-undangan serta instrumen hukum lainnya di bidang syariah melalui identifikasi kebutuhan regulasi, analisis dan telaahan hukum, perumusan norma, perancangan draf regulasi, penyelarasan norma, fasilitasi keterlibatan pemangku kepentingan, serta pemantauan implementasi guna mendukung tata kelola peradilan agama yang akuntabel, berkepastian hukum, dan responsif.',
            'pendidikan_formal' => 'S1/S2 Hukum, Hukum Islam/Syariah, Ahwal Al-Syakhsiyyah, Muamalah, atau rumpun ilmu hukum terkait.',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => 'Pengalaman pada bidang analisis kebijakan/organisasi/tata laksana sesuai persyaratan jabatan',
            'tanggung_jawab' => [
                'Keabsahan dan keakuratan substansi draf peraturan agar selaras dengan norma syariah serta tata hukum nasional.',
                'Ketepatan waktu penyelesaian penyusunan draf peraturan perundang-undangan.',
                'Kerahasiaan draf dokumen regulasi sebelum dipublikasikan/disahkan.',
            ],
            'wewenang' => [
                'Meneliti, menganalisis, dan memberikan masukan teknis terhadap pasal-pasal dalam RPUU bidang syariah.',
                'Meminta data, bahan, dan referensi Fiqih/Fatwa/Hukum Nasional kepada unit kerja atau instansi terkait.',
                'Memberikan pertimbangan hukum syariah dalam rapat harmonisasi internal maupun eksternal.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Subdit Syariah Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Menguasai keterampilan merancangan peraturan-undangan, legal drafting, analisis dan harmonisasi regulasi, penelaahan bahan hukum, penyusunan argumentasi dan telaahan yuridis, pemahaman hukum syariah dan peradilan agama, pengolahan bahan hukum, koordinasi penyusunan regulasi, serta penggunaan teknologi informasi dalam mendukung pelaksanaan tugas',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 18,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menganalisis konsep usul prakarsa dalam rangka menyiapkan draft Peraturan/Keputusan tentang struktur dan tata kerja', 'satuan' => 'Naskah', 'jml' => 2, 'jam' => 130],
            ['nama' => 'Menganalisis draft Rancangan Peraturan/Keputusan tentang penetapan indikator kinerja dan pelaporan akuntabilitas organisasi', 'satuan' => 'Naskah', 'jml' => 2, 'jam' => 120],
            ['nama' => 'Menganalisis usul penyusunan peraturan perundang-undangan dalam rangka menelaah regulasi terkait Peta Proses Bisnis dan Tata Kerja', 'satuan' => 'Naskah', 'jml' => 2, 'jam' => 120],
            ['nama' => 'Menganalisis data regulasi dalam rangka menyiapkan Naskah Akademik/Kajian Hukum penataan', 'satuan' => 'Naskah', 'jml' => 2, 'jam' => 120],
            ['nama' => 'Menganalisis data dalam rangka pengharmonisasian dan pemantapan konsepsi rancangan Peraturan/Keputusan tentang Standar Operasional Prosedur (SOP) dan Standar Pelayanan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 130],
            ['nama' => 'Menganalisis pemberian kajian atau evaluasi peraturan perundangundangan;', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 120],
            ['nama' => 'Menganalisis data peraturan perundangundangan dalam rangka penyusunan Nota Kesepahaman (MoU) / Perjanjian Kerja Sama (PKS) antar lembaga/instansi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 120],
            ['nama' => 'Menganalisis data peraturan perundangundangan dalam rangka penyusunan Surat Edaran (SE) atau Petunjuk Teknis (Juknis)', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 120],
        ]);

        $this->saveHk($ut->id, [
            ['Naskah draft Peraturan/Keputusan tentang struktur dan tata kerja serta kelembagaan', 'Naskah'],
            ['Naskah draft Rancangan Peraturan/Keputusan penetapan indikator kinerja dan pelaporan akuntabilitas', 'Naskah'],
            ['Naskah usul penyusunan peraturan perundang-undangan terkait Peta Proses Bisnis', 'Naskah'],
            ['Naskah Akademik/Kajian Hukum penataan kelembagaan', 'Naskah'],
            ['Dokumen pengharmonisasian dan pemantapan konsepsi rancangan Peraturan/Keputusan tentang SOP dan Standar Pelayanan', 'Dokumen'],
            ['Dokumen pemberian kajian atau evaluasi peraturan perundang-undangan', 'Dokumen'],
            ['Dokumen penyusunan Nota Kesepahaman (MoU) / PKS', 'Dokumen'],
            ['Dokumen penyusunan Surat Edaran (SE) atau Juknis', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Peraturan perundang-undangan bidang ASN, SOTK, dan Kelembagaan', 'tp' => [1]],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Sub Direktorat Syariah', 'tp' => [2]],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Syariah', 'tp' => [3]],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [4]],
            ['nama' => 'Draft Ranper/SK, Pedoman Penyusunan SOP dan Standar Pelayanan Publik', 'tp' => [5]],
            ['nama' => 'Peraturan perundang-undangan terkait dan data inventarisasi regulasi', 'tp' => [6]],
            ['nama' => 'Draft MoU/PKS, Regulasi Kerjasama Kerjasama Antarlembaga, dan Pokok-Pokok Kesepakatan', 'tp' => [7]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 8), 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 8), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Komputer / Laptop dan Koneksi Jaringan Internet',
            'Perangkat Lunak Pengolah Kata, Data, dan Presentasi (Microsoft Office / Google Workspace)',
            'Aplikasi Sistem Informasi Penyusunan / JDIH / Database Peraturan Perundang-undangan',
            'Alat Tulis Kantor (ATK) dan Perangkat Pencetak (Printer/Scanner)',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 474: Kepala Seksi Pengkajian Syariah dan Hisab Rukyat (DJA.4.03.01, Kelas 19)
     */
    private function seedJab474(): void
    {
        $ut = $this->upsertUt(474, [
            'kode_jabatan' => 'DJA.4.03.01',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan penyiapan bahan dan pelaksanaan pengkajian hukum islam dalam perkara syar’iyah (perkara khusus) termasuk perkara-perkara yang berasal dari Mahkamah Syar’iyah, pelaksanaan administrasi yang berhubungan dengan permohonan fatwah agama, pembinaan hisab rukyat dan itsbat kesaksian rukyat hilal.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun',
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang Pengkajian Syariah dan Hisab Rukyat',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang Pengkajian Syariah dan Hisab Rukyat',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan kegiatan Seksi Pengkajian Syari’ah Dan Hisab Rukyat.',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen Badilag dan antar instansi terkait',
                'Memastikan terwujudnya koodinasi antar unit kerja dan antar instansi terkait',
                'Memantau/memonitor pelaksanaan kegiatan',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Pengkajian Syariah dan Hisab Rukyat',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 19,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyiapkan bahan dan pengkajian data falakiyah (pergerakan bulan dan bintang, arah kiblat, awal waktu solat, posisi hilal)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Menyiapkan bahan dan pengkajian kalender hijiriah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 90],
            ['nama' => 'Menyiapkan bahan dan pengkajian permasalahan isbat rukyat hilal', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 95],
            ['nama' => 'Mengumpulkan bahan dan pengkajian naskah potensi sengketa ekonomi syariah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 85],
            ['nama' => 'Sosialisasi data falakiyah', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 85],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 60],
        ]);

        $this->saveHk($ut->id, [
            ['Laporan naskah ephimeris (data falakiyah)', 'Dokumen'],
            ['Laporan Pelaksanaan Tugas Kalender Hijriah', 'Dokumen'],
            ['Laporan Pendampingan dan Monitoring isbat rukyat hilal', 'Dokumen'],
            ['Laporan naskah potensi sengketa ekonomi syariah', 'Dokumen'],
            ['Laporan Kegiatan Sosialisasi', 'Kegiatan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Data Astronomi', 'tp' => [1]],
            ['nama' => 'Tebel astronomi', 'tp' => [1]],
            ['nama' => 'Rumusan Astronomi', 'tp' => [1]],
            ['nama' => 'Data Observasi', 'tp' => [1]],
            ['nama' => 'Standar Astronomi', 'tp' => [1, 2]],
            ['nama' => 'Data pergerakan bulan dan matahari', 'tp' => [2]],
            ['nama' => 'Permohonan sidang isbat dari Kementerian Agama', 'tp' => [3]],
            ['nama' => 'Data Falakiyah', 'tp' => [3]],
            ['nama' => 'Surat Edaran Dirjen tentang posisi hilal', 'tp' => [3]],
            ['nama' => 'Keputusan Direktur Jenderal Badan Peradilan Agama Nomor 1711 tahun 2024 tentang petunjuk Pelaksanaan Tata cara Sidang Isbat Kesaksian Rukyat Hilal', 'tp' => [3]],
            ['nama' => 'Keputusan Bersama Nomor 502 dan Nomor 720 tentang Tata Cara Sidang Isbat Kesaksian Rukyat Hilal', 'tp' => [3]],
            ['nama' => 'Lokasi Rukyat', 'tp' => [3]],
            ['nama' => 'Keputusan Hasil Sidang', 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [6]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Pengkajian Syariah dan Hisab Rukyat', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengkajian Syariah dan Hisab Rukyat', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 6), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengkajian Syariah dan Hisab Rukyat',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Pengkajian Syariah dan Hisab Rukyat',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 476: Perancang Peraturan Perundang-undangan Ahli Pertama (Seksi Pengkajian, Kelas 17)
     */
    private function seedPerancangPertamaPengkajian(int $jabId): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => 'Kepala Seksi Pengkajian Syariah dan Hisab Rukyat',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan perancangan peraturan perundang-undangan di bidang Pengkajian Syariah dan Hisab Rukyat melalui pengkajian bahan hukum, penyusunan konsep dan rancangan peraturan, harmonisasi dan sinkronisasi, penyempurnaan rancangan, serta pemberian saran dan pertimbangan hukum dalam rangka mendukung penyelenggaraan organisasi sesuai ketentuan peraturan perundang-undangan.',
            'pendidikan_formal' => 'S-1/D-IV Ilmu Hukum, Hukum Tata Negara, Hukum Administrasi Negara, atau bidang hukum lain yang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Prajabatan/Latsar CPNS'],
            'pengalaman_kerja' => 'Pengalaman pada bidang analisis kebijakan/organisasi/tata laksana sesuai persyaratan jabatan',
            'tanggung_jawab' => [
                'Keakuratan, kelengkapan, dan validitas data latar belakang dalam penyusunan draft dokumen SOP bidang syariah dan hisab rukyat.',
                'Kesesuaian analisis alur kerja dengan kondisi operasional dalam draft dokumen Proses Bisnis (Probis).',
                'Ketepatan waktu penyelesaian dan kerapian kelengkapan dokumen hasil verifikasi/FGD/sidang isbat.',
                'Kepatuhan dan ketaatan dalam melaksanakan tugas kedinasan yang diberikan pimpinan.',
                'Ketepatan waktu penyelesaian dan kerapian seluruh dokumen hasil kerja.',
            ],
            'wewenang' => [
                'Meminta data, informasi, dokumen serta usulan peraturan ke unit teknis terkait',
                'Menyajikan hasil pengolahan data telaahan, dan draft usulan PUU/SE/Keputusan Lembaga dalam format terstruktur untuk bahan pembahasan pimpinan.',
                'Mengusulkan catatan, masukan, atau rekomendasi perbaikan atas draft peraturan perundang-undangan/SE/Keputusan Lembaga berdasarkan analisis data dan risalah rapat.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata persidangan pengadilan.'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Menguasai keterampilan perancangan dan penyusunan peraturan perundang-undangan, legal drafting, analisis dan harmonisasi peraturan, penelaahan bahan hukum, perumusan norma hukum, pengungkapan dokumen hukum, teknik penyusunan naskah hukum, penggunaan database hukum, serta kemampuan komunikasi dan kerja sama dalam pembahasan rancangan peraturan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman Jarak Jauh, Ketajaman jarak dekat, Pengamatan secara mendalam, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D5'],
            'fungsi_orang' => ['O1', 'O2', 'O6', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 17,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'mengumpulkan data Standard Operating Procedure (SOP) dalam rangka menyiapkan konsep usul prakarsa penyusunan peraturan perundang-undangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data Standard Operating Procedure (SOP) dalam rangka menelaah usul penyusunan peraturan perundangundangan dari unit teknis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data Manajemen Risiko (MR) dalam rangka memberikan tanggapan dalam Pembentukan Peraturan Perundang-undangan;', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'menyusun notula/risalah rapat pembentukan Peraturan Perundangundangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data Standard Operating Procedure (SOP) dalam rangka pemberian kajian atau evaluasi peraturan perundangundangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data dokumen SOP, Manajemen Risiko, dan Proses Bisnis dalam rangka penyusunan Surat Edaran, Instruksi/Keputusan Lembaga', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
        ]);

        $this->saveHk($ut->id, [
            ['Dokumen data SOP untuk penyiapan konsep usul prakarsa penyusunan peraturan perundang-undangan', 'Dokumen'],
            ['Dokumen hasil telaah usul penyusunan peraturan perundang-undangan dari unit teknis berbasis data SOP', 'Dokumen'],
            ['Dokumen data Manajemen Risiko (MR) untuk pemberian tanggapan pembentukan Peraturan Perundang-undangan', 'Dokumen'],
            ['Dokumen notula/risalah rapat pembentukan Peraturan Perundang-undangan', 'Dokumen'],
            ['Dokumen data SOP untuk pemberian kajian atau evaluasi peraturan perundang-undangan', 'Dokumen'],
            ['Dokumen data SOP, MR, dan Proses Bisnis untuk penyusunan Surat Edaran/Instruksi/Keputusan Lembaga', 'Dokumen'],
            ['Laporan pelaksanaan tugas kedinasan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Peraturan perundang-undangan, fatwa, dan pedoman teknis hisab rukyat yang berlaku', 'tp' => [1]],
            ['nama' => 'Data ephemeris hisab, hasil rukyatul hilal, dan pedoman teknis rukyat', 'tp' => [2]],
            ['nama' => 'Data rekapitulasi, profil risiko, dan peta risiko unit kerja bidang pengkajian syariah', 'tp' => [3]],
            ['nama' => 'SOTK dan pemetaan alur pengkajian syariah dan hisab rukyat', 'tp' => [4, 5]],
            ['nama' => 'Masukan/saran peserta rapat/FGD, sidang isbat, dan bahan draf dokumen terkait', 'tp' => [6]],
            ['nama' => 'Disposisi dan Arahan Pimpinan', 'tp' => [7]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Komputer/Laptop, jaringan internet, dan instrumen pengumpul data',
            'Software pengolah kata, spreadsheet, dan aplikasi penyusun naskah dinas',
            'Perangkat dan media rapat/FGD (ruang rapat, video conference, alat perekam/notulensi)',
            'SOP dan Peraturan perundang-undangan terkait syariah dan hisab rukyat',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 480: Kepala Seksi Kodifikasi dan Yurisprudensi Perkara Syariah (DJA.4.03.02, Kelas 19)
     */
    private function seedJab480(): void
    {
        $ut = $this->upsertUt(480, [
            'kode_jabatan' => 'DJA.4.03.02',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan penyiapan bahan kodifikasi dan yurisprudensi perkara perkara syar’iyah dan perkara perkara yang berasal dari mahkamah Syar’iyah',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun',
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang Kodifikasi dan Yurisprudensi Perkara Syariah',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang Kodifikasi dan Yurisprudensi Perkara Syariah',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan kegiatan Seksi Kodifikasi dan Yurisprudensi Perkara Syariah',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen Badilag dan antar instansi terkait',
                'Memantau/memonitor pelaksanaan koordinasi dengan unit kerja terkait',
                'Memantau/memonitor pelaksanaan kegiatan',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Kodifikasi dan Yurisprudensi Perkara Syariah',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 19,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyiapkan bahan, menverifkasi, pengkajian kodifikasi ekonomi syariah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 70],
            ['nama' => 'Menyiapkan bahan, menverifkasi, pengkajian kodifikasi perkara syariah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 80],
            ['nama' => 'Menyiapkan bahan, menverifkasi, pengkajian kodifikasi perkara jinayah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Menyiapkan bahan, menverifkasi, pengkajian yurisprudensi perkara ekonomi syariah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Menyiapkan bahan, menverifkasi, pengkajian yurisprudensi perkara kesyariahan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 70],
            ['nama' => 'Menyiapkan bahan, menverifkasi, pengkajian yurisprudensi perkara jinayah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 70],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 40],
        ]);

        $this->saveHk($ut->id, [
            ['Laporan Naskah Kodifikasi ekonomi syariah', 'Dokumen'],
            ['Laporan yurisprodensi perkara syariah', 'Dokumen'],
            ['Laporan Pelaksanaan Tugas Permasalahan penyelesaian perkara jinayat', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Fatwa MUI, Peraturan Menteri Keuangan, Peraturan Bank Indonesia, Peraturan Otoritas Jasa Keuangan', 'tp' => [1, 2]],
            ['nama' => 'Perkara Kasasi dan Peninjaun Kembali', 'tp' => [4, 5]],
            ['nama' => 'Qanun (Peraturan NAD)', 'tp' => [3, 6]],
            ['nama' => 'PERMA no 1 Tahun 2024', 'tp' => [3, 6]],
            ['nama' => 'Kajian dan Penelitian', 'tp' => [4, 5]],
            ['nama' => 'Putusan Pengadilan', 'tp' => [4, 5]],
            ['nama' => 'Sumber sumber Hukum Islam', 'tp' => [4, 5]],
            ['nama' => 'FATWA DNS- MUI', 'tp' => [1]],
            ['nama' => 'Regulasi dan Peraturan OJK yang terkait dengan sekuritas syariah', 'tp' => [1]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [7]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Kodifikasi dan Yurisprudensi', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Kodifikasi dan Yurisprudensi', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 7), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Kodifikasi dan Yurisprudensi',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Kodifikasi dan Yurisprudensi',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 482: Perancang Peraturan Perundang-undangan Ahli Pertama (Seksi Kodifikasi, Kelas 17)
     */
    private function seedPerancangPertamaKodifikasi(int $jabId): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => 'Kepala Seksi Kodifikasi dan Yurisprudensi Perkara Syariah',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan perancangan peraturan perundang-undangan di bidang kodifikasi dan yurisprudensi perkara syar\'iyah melalui pengkajian bahan hukum dan putusan, penyusunan konsep dan rancangan peraturan, kompilasi kaidah yurisprudensi, harmonisasi dan sinkronisasi, penyempurnaan rancangan, serta pemberian saran dan pertimbangan hukum dalam rangka mendukung pembinaan hukum acara dan hukum materiil perkara syar\'iyah sesuai ketentuan peraturan perundang-undangan.',
            'pendidikan_formal' => 'S-1/D-IV Ilmu Hukum, Hukum Tata Negara, Hukum Islam/Syariah, atau bidang hukum lain yang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional Perancang Peraturan Perundang-undangan', 'Diklat Prajabatan/Latsar CPNS'],
            'pengalaman_kerja' => 'Pengalaman pada bidang hukum acara/hukum materiil peradilan agama atau mahkamah syar\'iyah sesuai persyaratan jabatan',
            'tanggung_jawab' => [
                'Keakuratan, kelengkapan, dan validitas data putusan/kaidah hukum dalam penyusunan draft dokumen SOP bidang perkara syar\'iyah.',
                'Kesesuaian analisis alur kerja dengan kondisi operasional dalam draft dokumen Proses Bisnis (Probis).',
                'Ketepatan waktu penyelesaian dan kerapian kelengkapan dokumen hasil verifikasi/FGD/sidang isbat.',
                'Kepatuhan dan ketaatan dalam melaksanakan tugas kedinasan yang diberikan pimpinan.',
                'Ketepatan waktu penyelesaian dan kerapian seluruh dokumen hasil kerja.',
            ],
            'wewenang' => [
                'Meminta data, informasi, dokumen serta usulan peraturan ke unit teknis terkait',
                'Menyajikan hasil pengolahan data telaahan, dan draft usulan PUU/SE/Keputusan Lembaga dalam format terstruktur untuk bahan pembahasan pimpinan.',
                'Mengusulkan catatan, masukan, atau rekomendasi perbaikan atas draft peraturan perundang-undangan/SE/Keputusan Lembaga berdasarkan analisis data dan risalah rapat.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata persidangan pengadilan.'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Menguasai keterampilan perancangan dan penyusunan peraturan perundang-undangan, legal drafting, analisis dan harmonisasi peraturan, penelaahan bahan hukum, perumusan norma hukum, pengungkapan dokumen hukum, teknik penyusunan naskah hukum, penggunaan database hukum, serta kemampuan komunikasi dan kerja sama dalam pembahasan rancangan peraturan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman Jarak Jauh, Ketajaman jarak dekat, Pengamatan secara mendalam, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D5'],
            'fungsi_orang' => ['O1', 'O2', 'O6', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 17,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'mengumpulkan bahan putusan dan kaidah hukum dalam rangka menyiapkan konsep usul prakarsa penyusunan peraturan perundang-undangan di bidang kodifikasi dan yurisprudensi perkara syar\'iyah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data dan menelaah usul penyusunan peraturan perundang-undangan/pedoman hukum acara terkait kodifikasi dan yurisprudensi perkara syar\'iyah dari unit teknis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data dalam rangka memberikan tanggapan dalam pembentukan peraturan perundang-undangan di bidang perkara syar\'iyah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'menyusun notula/risalah rapat pembentukan peraturan perundang-undangan dan pembahasan kaidah yurisprudensi perkara syar\'iyah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data dalam rangka pemberian kajian atau evaluasi peraturan perundang-undangan/putusan di bidang perkara syar\'iyah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data dokumen dalam rangka penyusunan Surat Edaran, Instruksi/Keputusan terkait kodifikasi dan yurisprudensi perkara syar\'iyah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
        ]);

        $this->saveHk($ut->id, [
            ['Dokumen data putusan dan kaidah hukum untuk penyiapan konsep usul prakarsa penyusunan peraturan perundang-undangan bidang kodifikasi dan yurisprudensi perkara syar\'iyah', 'Dokumen'],
            ['Dokumen hasil telaah usul penyusunan peraturan perundang-undangan/pedoman hukum acara perkara syar\'iyah dari unit teknis', 'Dokumen'],
            ['Dokumen data untuk pemberian tanggapan pembentukan peraturan perundang-undangan bidang perkara syar\'iyah', 'Dokumen'],
            ['Dokumen notula/risalah rapat pembentukan peraturan perundang-undangan dan pembahasan kaidah yurisprudensi perkara syar\'iyah', 'Dokumen'],
            ['Dokumen data untuk pemberian kajian atau evaluasi peraturan perundang-undangan/putusan bidang perkara syar\'iyah', 'Dokumen'],
            ['Dokumen data untuk penyusunan Surat Edaran/Instruksi/Keputusan Lembaga', 'Dokumen'],
            ['Laporan pelaksanaan tugas kedinasan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Putusan pengadilan/mahkamah syar\'iyah, kaidah hukum, dan peraturan perundang-undangan terkait perkara syar\'iyah', 'tp' => [1]],
            ['nama' => 'Himpunan yurisprudensi dan pedoman teknis hukum acara peradilan', 'tp' => [2]],
            ['nama' => 'SOTK dan pemetaan alur proses bisnis penanganan perkara syar\'iyah', 'tp' => [3]],
            ['nama' => 'Masukan/saran peserta rapat/FGD, sidang isbat, dan bahan draf dokumen terkait', 'tp' => [4, 5, 6]],
            ['nama' => 'Disposisi dan Arahan Pimpinan', 'tp' => [7]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Komputer/Laptop, jaringan internet, dan instrumen pengumpul data',
            'Software pengolah kata, spreadsheet, dan aplikasi penyusun naskah dinas',
            'Perangkat dan media rapat/FGD (ruang rapat, video conference, alat perekam/notulensi)',
            'SOP dan Peraturan perundang-undangan terkait syariah dan hisab rukyat',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 486: Kepala Seksi Evaluasi dan Pengendalian (DJA.4.03.03, Kelas 19)
     */
    private function seedJab486(): void
    {
        $ut = $this->upsertUt(486, [
            'kode_jabatan' => 'DJA.4.03.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Merencanakan kegiatan Seksi Evaluasi dan Pengendalian dan Menyiapkan bahan evaluasi dan pengendalian pelaksanaan penyelesaian perkara Syar’iyah (perkara khusus).',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun',
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang Evaluasi dan Pengendalian',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang Evaluasi dan Pengendalian',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan kegiatan Seksi Evaluasi dan Pengendalian',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen Badilag dan antar instansi terkait',
                'Memantau/memonitor pelaksanaan koordinasi dengan unit kerja terkait',
                'Memantau/memonitor pelaksanaan kegiatan',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan Evaluasi dan Pengendalian dibidang kesyariahan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 19,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Mengevaluasi penyelesaian permasalahan perkara ekonomi syariah', 'satuan' => 'Laporan', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Mengevaluasi penyelesaian permasalahan perkara jinayat', 'satuan' => 'Laporan', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Mengevaluasi penyelesaian permasalahan perkara kesyariahan', 'satuan' => 'Laporan', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Melakukan pengendalian permasalahan perkara ekonomi syariah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Melakukan pengendalian permasalahan perkara jinayat', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Melakukan pengendalian permasalahan perkara kesyariahan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 100],
        ]);

        $this->saveHk($ut->id, [
            ['Laporan Perkara Ekonomi Syariah', 'Laporan'],
            ['Laporan Pelaksanaan Tugas Permasalahan penyelesaian perkara jinayat', 'Laporan'],
            ['Laporan Perkara Kesyar\'iahan', 'Laporan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Fatwa MUI, Peraturan Menteri Keuangan, Peraturan Bank Indonesia, Peraturan Otoritas Jasa Keuangan', 'tp' => [1, 4]],
            ['nama' => 'Perkara Kasasi dan Peninjaun Kembali', 'tp' => [3, 6]],
            ['nama' => 'Qanun (Peraturan NAD)', 'tp' => [2, 5]],
            ['nama' => 'Restorasi Justice', 'tp' => [2, 5]],
            ['nama' => 'PERMA no 1 Tahun 2024', 'tp' => [2, 5]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [7]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Evaluasi dan Pengendalian', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Evaluasi dan Pengendalian', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 7), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Evaluasi dan Pengendalian',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Evaluasi dan Pengendalian',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 488: Perancang Peraturan Perundang-undangan Ahli Pertama (Seksi Evaluasi, Kelas 17)
     */
    private function seedPerancangPertamaEvaluasi(int $jabId): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pranata Dan Tata Laksana Perkara Perdata Agama',
            'administrator' => 'Kepala Subdirektorat Syariah',
            'pengawas' => 'Kepala Seksi Evaluasi dan Pengendalian',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan perancangan peraturan perundang-undangan di bidang Evaluasi dan Pengendalian melalui pengkajian bahan hukum, penyusunan konsep dan rancangan peraturan, harmonisasi dan sinkronisasi, penyempurnaan rancangan, serta pemberian saran dan pertimbangan hukum dalam rangka mendukung penyelenggaraan organisasi sesuai ketentuan peraturan perundang-undangan.',
            'pendidikan_formal' => 'S-1/D-IV Ilmu Hukum, Hukum Tata Negara, Hukum Administrasi Negara, atau bidang hukum lain yang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Prajabatan/Latsar CPNS'],
            'pengalaman_kerja' => 'Pengalaman pada bidang analisis kebijakan/organisasi/tata laksana sesuai persyaratan jabatan',
            'tanggung_jawab' => [
                'Keakuratan, kelengkapan, dan validitas data latar belakang dalam penyusunan draft dokumen SOP bidang syariah dan hisab rukyat.',
                'Kesesuaian analisis alur kerja dengan kondisi operasional dalam draft dokumen Proses Bisnis (Probis).',
                'Ketepatan waktu penyelesaian dan kerapian kelengkapan dokumen hasil verifikasi/FGD/sidang isbat.',
                'Kepatuhan dan ketaatan dalam melaksanakan tugas kedinasan yang diberikan pimpinan.',
                'Ketepatan waktu penyelesaian dan kerapian seluruh dokumen hasil kerja.',
            ],
            'wewenang' => [
                'Meminta data, informasi, dokumen serta usulan peraturan ke unit teknis terkait',
                'Menyajikan hasil pengolahan data telaahan, dan draft usulan PUU/SE/Keputusan Lembaga dalam format terstruktur untuk bahan pembahasan pimpinan.',
                'Mengusulkan catatan, masukan, atau rekomendasi perbaikan atas draft peraturan perundang-undangan/SE/Keputusan Lembaga berdasarkan analisis data dan risalah rapat.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata persidangan pengadilan.'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Menguasai keterampilan perancangan dan penyusunan peraturan perundang-undangan, legal drafting, analisis dan harmonisasi peraturan, penelaahan bahan hukum, perumusan norma hukum, pengungkapan dokumen hukum, teknik penyusunan naskah hukum, penggunaan database hukum, serta kemampuan komunikasi dan kerja sama dalam pembahasan rancangan peraturan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman Jarak Jauh, Ketajaman jarak dekat, Pengamatan secara mendalam, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D5'],
            'fungsi_orang' => ['O1', 'O2', 'O6', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 17,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'mengumpulkan bahan data kinerja dan hasil evaluasi tenaga teknis dalam rangka menyiapkan konsep usul prakarsa penyusunan peraturan perundang-undangan di bidang evaluasi dan pengendalian kinerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data dan menelaah usul penyusunan peraturan perundang-undangan/pedoman evaluasi kinerja tenaga teknis peradilan agama dari unit teknis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data Manajemen Risiko (MR) dalam rangka memberikan tanggapan dalam Pembentukan Peraturan Perundang-undangan;', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'menyusun notula/risalah rapat pembentukan peraturan perundang-undangan dan pembahasan hasil evaluasi kinerja tenaga teknis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data dalam rangka pemberian kajian atau evaluasi peraturan perundang-undangan di bidang evaluasi dan pengendalian kinerja tenaga teknis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'mengumpulkan data dokumen SOP, Manajemen Risiko, dan Proses Bisnis dalam rangka penyusunan Surat Edaran, Instruksi/Keputusan Lembaga', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
        ]);

        $this->saveHk($ut->id, [
            ['Dokumen data SOP untuk penyiapan konsep usul prakarsa penyusunan peraturan perundang-undangan', 'Dokumen'],
            ['Dokumen hasil telaah usul penyusunan peraturan perundang-undangan dari unit teknis berbasis data SOP', 'Dokumen'],
            ['Dokumen data Manajemen Risiko (MR) untuk pemberian tanggapan pembentukan Peraturan Perundang-undangan', 'Dokumen'],
            ['Dokumen notula/risalah rapat pembentukan Peraturan Perundang-undangan', 'Dokumen'],
            ['Dokumen data SOP untuk pemberian kajian atau evaluasi peraturan perundang-undangan', 'Dokumen'],
            ['Dokumen data SOP, MR, dan Proses Bisnis untuk penyusunan Surat Edaran/Instruksi/Keputusan Lembaga', 'Dokumen'],
            ['Laporan pelaksanaan tugas kedinasan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Peraturan perundang-undangan, fatwa, dan pedoman teknis hisab rukyat yang berlaku', 'tp' => [1]],
            ['nama' => 'Data ephemeris hisab, hasil rukyatul hilal, dan pedoman teknis rukyat', 'tp' => [2]],
            ['nama' => 'Data rekapitulasi, profil risiko, dan peta risiko unit kerja bidang pengkajian syariah', 'tp' => [3]],
            ['nama' => 'SOTK dan pemetaan alur pengkajian syariah dan hisab rukyat', 'tp' => [4, 5]],
            ['nama' => 'Masukan/saran peserta rapat/FGD, sidang isbat, dan bahan draf dokumen terkait', 'tp' => [6]],
            ['nama' => 'Disposisi dan Arahan Pimpinan', 'tp' => [7]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Komputer/Laptop, jaringan internet, dan instrumen pengumpul data',
            'Software pengolah kata, spreadsheet, dan aplikasi penyusun naskah dinas',
            'Perangkat dan media rapat/FGD (ruang rapat, video conference, alat perekam/notulensi)',
            'SOP dan Peraturan perundang-undangan terkait syariah dan hisab rukyat',
            'Disposisi Pimpinan',
        ], $tpMap);
    }
}