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

class StatistikDokumentasiUraianTugasSeeder extends Seeder
{
    /**
     * Seeder untuk seluruh 18 Formasi Jabatan di:
     * Sub Direktorat Statistik dan Dokumentasi & Subbagian Tata Usaha
     * (Ditbinmin Ditjen Badilag MA-RI)
     * Target IDs: 452 s/d 469
     * Dokumen sumber: FORM ANJAB ABK 2026 KASUBDIT STATISTIK DAN DOKUMENTASI (85 halaman)
     */
    public function run(): void
    {
        DB::transaction(function () {
            // Unit 45: Sub Direktorat Statistik dan Dokumentasi
            $this->seedJab452(); // Kepala Sub Direktorat Statistik dan Dokumentasi (DJA.2.03)
            $this->seedJab453(); // Statistisi Ahli Muda
            $this->seedJab454(); // Pranata Komputer Ahli Muda

            // Unit 46: Seksi Statistik
            $this->seedJab455(); // Kepala Seksi Statistik (DJA.2.03.01)
            $this->seedJab456(); // Statistisi Ahli Pertama (Seksi Statistik, 25 tasks)
            $this->seedJab457(); // Pranata Komputer Ahli Pertama (Seksi Statistik, 64 tasks)
            $this->seedPenataLayanan(458, "Kepala Seksi Statistik");
            $this->seedPengolahData(459, "Kepala Seksi Statistik");

            // Unit 47: Seksi Dokumentasi Wilayah Hukum
            $this->seedJab460(); // Kepala Seksi Dokumentasi Wilayah Hukum (DJA.2.03.02)
            $this->seedJab461(); // Statistisi Ahli Pertama (Seksi Dokumentasi Wilayah Hukum, 24 tasks)
            $this->seedJab462(); // Pranata Komputer Ahli Pertama (Seksi Dokumentasi Wilayah Hukum, 64 tasks)
            $this->seedPenataLayanan(463, "Kepala Seksi Dokumentasi Wilayah Hukum");
            $this->seedPengolahData(464, "Kepala Seksi Dokumentasi Wilayah Hukum");

            // Unit 48: Sub Bagian Tata Usaha
            $this->seedJab465(); // Kepala Subbagian Tata Usaha (DJA.2.03.03)
            $this->seedJab466(); // Arsiparis Ahli Pertama
            $this->seedPenataLayanan(467, "Kepala Subbagian Tata Usaha Pembinaan Administrasi Peradilan Agama");
            $this->seedPengolahData(468, "Kepala Subbagian Tata Usaha Pembinaan Administrasi Peradilan Agama");
            $this->seedJab469(); // Pengadministrasi Perkantoran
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

    // ==========================================
    // 1. KEPALA SUB DIREKTORAT STATISTIK DAN DOKUMENTASI (ID 452, DJA.2.03)
    // ==========================================
    private function seedJab452(): void
    {
        $data = [
            'kode_jabatan' => 'DJA.2.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan tugas melaksanakan penyusunan statistik perkara dan dokumentasi keadaan populasi serta geografis dalam satu wilayah hukum peradilan agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKA atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun'],
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang statistik dan dokumentasi di lingkungan peradilan agama',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang statistik dan dokumentasi di lingkungan peradilan agama',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Sub Direktorat Statistik dan Dokumentasi',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi dalam rangka penyusunan statistik dan dokumentasi di lingkungan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoBahaya(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Stastik dan Dokumentasi Peradilan Agama',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 22,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(452, $data);

        $tpList = [
            ['nama' => 'Mereviu draft laporan statistik perkara pada seluruh pengadilan di Lingkungan Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Mereviu draft laporan pendokumentasian profil yurisdiksi pada seluruh pengadilan di Lingkungan Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Mereviu draft laporan pendokumentasian sebaran perkara pada seluruh pengadilan di Lingkungan Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Mereviu draft laporan peta dan batas wilayah hukum pada seluruh pengadilan di Lingkungan Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Mengkoordinir pelaksanaan kegiatan operasional pada Direktorat Pembinaan Administrasi Peradilan Agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
            ['nama' => 'Mengkoordinir pelaksanaan urusan ketatausahaan pada Direktorat Pembinaan Administrasi Peradilan Agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Laporan statistik perkara', 'Laporan'],
            ['Laporan dokumentasi sebaran perkara', 'Laporan'],
            ['Laporan profil yursdiksi peradilan agama', 'Laporan'],
            ['Laporan peta dan batas wilayah hukum peradilan agama', 'Laporan'],
            ['Nota Dinas', 'Dokumen'],
            ['Disposisi', 'Dokumen'],
            ['Layanan terhadap pimpinan Direktorat Pembinaan Administrasi Peradilan Agama', 'Layanan'],
            ['Laporan legalisasi produk hukum pengadilan agama untuk kepentingan luar negeri', 'Laporan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Data Perkara dari SIPP', 'tp' => [1, 3]],
            ['nama' => 'Rekapitulasi data profil pengadilan agama (Nama, Kelas, Tipe, Lokasi, dan Daerah Hukum', 'tp' => [2, 4]],
            ['nama' => 'Nota Dinas', 'tp' => [5]],
            ['nama' => 'Arahan', 'tp' => [5]],
            ['nama' => 'Surat Tugas', 'tp' => [5]],
            ['nama' => 'Data rekapitulasi daftar permohonan legalisasi produk hukum pengadilan', 'tp' => [6]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [7]],
            ['nama' => 'SOP dan Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Statistik dan Dokumentasi', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Statistik dan Dokumentasi', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Statistik dan Dokumentasi',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Statistik dan Dokumentasi',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 2. PRANATA KOMPUTER AHLI MUDA (ID 454)
    // ==========================================
    private function seedJab454(): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengelolaan dan pemanfaatan teknologi dalam mendukung pelaksanaan bimbingan dan monitoring melalui pengumpulan, pengolahan, validasi, dan penyajian data, pemeliharaan informasi aplikasi dan basis data, pemantauan sistem informasi, serta pemberian dukungan teknis kepada pengguna sesuai dengan ketentuan yang berlaku.',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) Sistem Informasi. Teknologi Informasi, Teknik Elektro, Teknik Informatika, Manajemen Informatika',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => [
                'Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)',
                'Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)',
                'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun',
            ],
            'tanggung_jawab' => [
                'Menjamin ketepatan, kelengkapan, dan kualitas dokumen perencanaan pembangunan',
                'Menjamin kepatuhan terhadap peraturan perencanaan pembangunan',
            ],
            'wewenang' => [
                'Meminta data dan informasi dari unit kerja terkait',
                'Memberikan rekomendasi kebijakan terkait perencanaan kepada pimpinan',
                'Melakukan koordinasi lintas unit dalam rangka pengelolaan anggaran',
                'Menetapkan metode analisis yang digunakan dalam perencanaan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => [
                ['fisik_mental' => 'Stres', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Ambeien', 'penyebab' => 'Terlalu sering duduk'],
                ['fisik_mental' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Maag/Gerd', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ],
            'keterampilan_kerja' => 'Mampu menganalisis kebutuhan dan permasalahan teknologi informasi, mengolah dan menganalisis data, mengelola basis data, mengembangkan dan menguji aplikasi, melakukan integrasi serta pemeliharaan sistem, menerapkan keamanan informasi, melakukan troubleshooting, menyusun dokumentasi dan spesifikasi teknis, serta memberikan konsultasi dan dukungan teknis.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 18,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(454, $data);

        $tpList = $this->getPrakomMudaTpList();
        $tpMap = $this->saveTps($ut->id, $tpList);
        $hkList = $this->getPrakomMudaHkList();
        $this->saveHk($ut->id, $hkList);
        $bkList = $this->getPrakomBkList();
        $this->saveBk($ut->id, $bkList, $tpMap);
        $pkList = $this->getPrakomPkList();
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 3. STATISTISI AHLI MUDA (ID 453)
    // ==========================================
    private function seedJab453(): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan pengumpulan, pengolahan, analisis, penyajian, dan evaluasi data statistik tenaga teknis Peradilan Agama serta menyusun informasi dan rekomendasi berbasis statistik sebagai bahan evaluasi dan pengambilan keputusan.',
            'pendidikan_formal' => 'S1/D-IV Statistika, Matematika, Sains Data/Data Science, atau bidang lain yang relevan dengan tugas Statistisi sesuai ketentuan Instansi Pembina',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => [
                'Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)',
                'Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)',
                'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun',
            ],
            'tanggung_jawab' => [
                'Keakuratan hasil pengolahan dan analisis statistik',
                'Validitas data yang digunakan dalam analisis',
                'Ketepatan metode statistik yang digunakan',
                'Ketepatan penyajian informasi statistik',
                'Ketepatan waktu penyelesaian analisis',
                'Konsistensi data statistik antarperiode',
                'Keamanan data yang dikelola sesuai kewenangan',
                'Kualitas laporan dan rekomendasi berbasis statistik',
            ],
            'wewenang' => [
                'Meminta data yang diperlukan dari unit terkait sesuai kewenangan',
                'Melakukan verifikasi dan validasi data',
                'Menentukan metode pengolahan statistik sesuai karakteristik data',
                'Melakukan analisis dan interpretasi data',
                'Mengusulkan perbaikan kualitas data',
                'Mengusulkan indikator statistik',
                'Memberikan rekomendasi berdasarkan hasil analisis',
                'Menyampaikan hasil analisis statistik kepada pimpinan/unit terkait',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => [
                ['fisik_mental' => 'Stres', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Ambeien', 'penyebab' => 'Terlalu sering duduk'],
                ['fisik_mental' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Maag/Gerd', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ],
            'keterampilan_kerja' => 'Keterampilan mengumpulkan, memvalidasi, mengolah, menganalisis, dan mengevaluasi data statistik tenaga teknis Peradilan Agama; melakukan analisis tren, distribusi, persebaran, perbandingan, dan proyeksi; menyusun indikator, tabel, grafik, dashboard, laporan, serta rekomendasi berbasis statistik; dan melakukan reviu serta koordinasi pengelolaan data untuk mendukung evaluasi dan pengambilan keputusan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 18,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(453, $data);

        $tpList = [
            ['nama' => 'Mengidentifikasi kebutuhan data statistik tenaga teknis Peradilan Agama sesuai kebutuhan evaluasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengumpulkan data tenaga teknis Peradilan Agama dari sumber data yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menginventarisasi data tenaga teknis berdasarkan jenis jabatan, jenjang, satuan kerja, dan wilayah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Memeriksa kelengkapan data statistik yang diterima dari unit/sumber data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan validasi data statistik tenaga teknis', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Melakukan pembersihan data dari duplikasi, kesalahan input, dan ketidakkonsistenan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Mengklasifikasikan data tenaga teknis berdasarkan variabel statistik yang ditetapkan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengolah data statistik tenaga teknis menggunakan metode statistik yang sesuai', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan tabulasi data tenaga teknis untuk kebutuhan evaluasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menghitung distribusi dan komposisi tenaga teknis Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menganalisis perkembangan jumlah dan komposisi tenaga teknis secara berkala', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menganalisis persebaran tenaga teknis berdasarkan satuan kerja/wilayah', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menganalisis kebutuhan dan ketersediaan tenaga teknis berdasarkan data statistik', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menganalisis tren data tenaga teknis berdasarkan periode tertentu', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menganalisis perubahan data tenaga teknis antarperiode', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan analisis perbandingan data tenaga teknis antarwilayah atau satuan kerja', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Mengidentifikasi pola dan kecenderungan data tenaga teknis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun indikator statistik untuk mendukung evaluasi tenaga teknis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun proyeksi kebutuhan tenaga teknis berdasarkan data historis', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Melakukan evaluasi kualitas data statistik yang digunakan dalam penyusunan informasi', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menyusun statistik deskriptif tenaga teknis Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun bahan analisis statistik untuk evaluasi kebijakan tenaga teknis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun bahan rekomendasi berdasarkan hasil analisis statistik', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyajikan data statistik dalam bentuk tabel, grafik, diagram, dan infografis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun dashboard statistik tenaga teknis sesuai kebutuhan evaluasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun laporan statistik tenaga teknis secara berkala', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan monitoring perkembangan data statistik tenaga teknis', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan reviu terhadap data dan hasil analisis statistik', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan koordinasi dengan unit pengelola data untuk pemutakhiran statistik', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Memberikan penjelasan teknis mengenai data dan hasil analisis statistik kepada unit terkait', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menyusun bahan paparan statistik untuk pimpinan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun dokumentasi metodologi dan pengolahan data statistik', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan evaluasi terhadap metode pengolahan dan penyajian data statistik', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menyusun tindak lanjut atas hasil evaluasi statistik', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan tugas kedinasan lain yang diberikan pimpinan sesuai bidang tugas', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 10],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Daftar kebutuhan data statistik', 'Dokumen'],
            ['Data statistik tenaga teknis', 'Dokumen'],
            ['Database/inventarisasi data', 'Dokumen'],
            ['Hasil pemeriksaan data', 'Dokumen'],
            ['Data tervalidasi', 'Dokumen'],
            ['Data bersih', 'Dokumen'],
            ['Data terklasifikasi', 'Dokumen'],
            ['Data statistik terolah', 'Dokumen'],
            ['Tabel statistik', 'Dokumen'],
            ['Hasil perhitungan statistik', 'Dokumen'],
            ['Analisis perkembangan', 'Laporan'],
            ['Analisis persebaran', 'Laporan'],
            ['Analisis kebutuhan tenaga teknis', 'Laporan'],
            ['Analisis tren', 'Laporan'],
            ['Analisis perubahan data', 'Laporan'],
            ['Hasil analisis komparatif', 'Laporan'],
            ['Hasil identifikasi pola', 'Dokumen'],
            ['Indikator statistik', 'Dokumen'],
            ['Proyeksi kebutuhan', 'Laporan'],
            ['Hasil evaluasi kualitas data', 'Laporan'],
            ['Statistik deskriptif', 'Dokumen'],
            ['Bahan analisis statistik', 'Dokumen'],
            ['Rekomendasi statistik', 'Dokumen'],
            ['Visualisasi statistik', 'Dokumen'],
            ['Dashboard statistik', 'Dokumen'],
            ['Laporan statistik', 'Laporan'],
            ['Laporan monitoring', 'Laporan'],
            ['Hasil reviu', 'Dokumen'],
            ['Hasil koordinasi', 'Laporan'],
            ['Bahan konsultasi statistik', 'Dokumen'],
            ['Bahan paparan', 'Dokumen'],
            ['Dokumentasi statistik', 'Dokumen'],
            ['Hasil evaluasi metode', 'Laporan'],
            ['Bahan tindak lanjut', 'Dokumen'],
            ['Laporan pelaksanaan tugas', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Data kepegawaian tenaga teknis', 'tp' => [1, 2, 3]],
            ['nama' => 'Data mutasi tenaga teknis', 'tp' => [7, 8, 9, 10, 11]],
            ['nama' => 'Data penempatan tenaga teknis', 'tp' => [12, 22]],
            ['nama' => 'Data hasil survei atau pengumpulan data', 'tp' => [23, 24, 25]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [], 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'Disposisi Pimpinan',
            'SOP serta Peraturan yang berlaku',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 4. KEPALA SEKSI STATISTIK (ID 455, DJA.2.03.01)
    // ==========================================
    private function seedJab455(): void
    {
        $data = [
            'kode_jabatan' => 'DJA.2.03.01',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan kegiatan penyiapan bahan pengkajian dan evaluasi bahan penyusunan statistik perkara.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'],
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang statistik perkara lingkungan peradilan agama',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang statistik perkara lingkungan peradilan agama',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Seksi Statistik',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen dan antar instansi terkait',
                'Melaksanakan kegiatan program dan anggaran Seksi Statistik',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi dalam rangka penyusunan statistik di Lingkungan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Stadok, Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoBahaya(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Stastik Perkara Peradilan Agama',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 19,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(455, $data);

        $tpList = [
            ['nama' => 'Menyiapkan bahan draft laporan statistik perkara pada Pengadilan Tk. Pertama', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyiapkan bahan draft laporan statistik perkara pada Pengadilan Tk. Banding', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyiapkan bahan draft laporan statistik pendukung penyelesaian perkara di Lingkungan Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Laporan statistik perkara Pengadilan Tk. Pertama', 'Laporan'],
            ['Laporan statistik perkara Pengadilan Tk. Banding', 'Laporan'],
            ['Laporan statistik pendukung penyelesaian perkara di Lingkungan Peradilan Agama', 'Laporan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Database Perkara dari SIPP yang sudah dilakukan sinkronisasi', 'tp' => [1, 2, 3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [4]],
            ['nama' => 'SOP dan Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Statistik dan Dokumentasi', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Statistik dan Dokumentasi', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Statistik dan Dokumentasi',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Statistik dan Dokumentasi',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 5. STATISTISI AHLI PERTAMA (SEKSI STATISTIK - ID 456)
    // ==========================================
    private function seedJab456(): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => 'Kepala Seksi Statistik',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengumpulan, pemeriksaan, verifikasi, validasi, pengolahan, analisis, evaluasi, penyajian, pemutakhiran, dan dokumentasi data statistik capaian dan perkembangan tenaga teknis peradilan serta penyusunan bahan laporan berdasarkan metodologi statistik dan ketentuan yang berlaku untuk menghasilkan informasi statistik yang akurat sebagai bahan monitoring, evaluasi, pelaporan, dan pengambilan kebijakan di bidang tenaga teknis peradilan.',
            'pendidikan_formal' => 'S1/D-IV Statistika, Matematika, Sains Data/Data Science, Ekonomi/Sosial Ekonomi atau bidang lain yang sesuai dengan ketentuan',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => [
                'Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)',
                'Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)',
                'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun',
            ],
            'tanggung_jawab' => [
                'Bertanggung jawab atas ketelitian pengolahan data evaluasi.',
                'Bertanggung jawab terhadap validitas data yang digunakan dalam analisis sesuai kewenangan.',
                'Bertanggung jawab atas ketepatan perhitungan indikator statistik.',
                'Bertanggung jawab terhadap ketepatan penyajian statistik hasil evaluasi.',
                'Bertanggung jawab terhadap ketepatan waktu penyelesaian bahan laporan.',
                'Bertanggung jawab menjaga kerahasiaan data yang bersifat terbatas.',
                'Bertanggung jawab terhadap dokumentasi dan pengarsipan data.',
                'Bertanggung jawab menyampaikan informasi statistik berdasarkan data yang telah diverifikasi.',
            ],
            'wewenang' => [
                'Meminta data yang diperlukan kepada pengelola data sesuai kewenangan.',
                'Melakukan pemeriksaan terhadap data yang diterima.',
                'Melakukan verifikasi dan validasi data.',
                'Mengembalikan/meminta perbaikan data yang tidak sesuai.',
                'Mengolah dan menganalisis data statistik.',
                'Menyusun tabel dan visualisasi statistik.',
                'Memberikan informasi statistik sesuai kewenangan.',
                'Mengusulkan penyempurnaan proses pengumpulan dan pengolahan data.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => [
                ['fisik_mental' => 'Stres', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Ambeien', 'penyebab' => 'Terlalu sering duduk'],
                ['fisik_mental' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Maag/Gerd', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ],
            'keterampilan_kerja' => 'Mampu mengumpulkan, memeriksa, memverifikasi, memvalidasi, membersihkan, mengolah, dan menganalisis data statistik; melakukan tabulasi dan perhitungan indikator kinerja; melakukan analisis deskriptif, tren, dan perbandingan capaian; mengidentifikasi anomali serta melakukan rekonsiliasi data; menyusun tabel, grafik, visualisasi dan dashboard sederhana; menggunakan aplikasi pengolah dan analisis statistik; mengelola dan memutakhirkan database; menyusun bahan evaluasi dan laporan statistik; serta melakukan interpretasi, komunikasi, dan penyajian informasi berbasis data untuk mendukung monitoring, evaluasi, dan pelaporan tenaga teknis peradilan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 17,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(456, $data);

        $tpList = [
            ['nama' => 'Mengidentifikasi kebutuhan data statistik untuk pelaksanaan evaluasi tenaga teknis peradilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun instrumen pengumpulan data untuk kebutuhan evaluasi dan pelaporan.', 'satuan' => 'Instrumen', 'jml' => 4, 'jam' => 12],
            ['nama' => 'Mengumpulkan data capaian kinerja tenaga teknis peradilan secara berkala.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan pemeriksaan kelengkapan data yang diterima dari', 'satuan' => 'Data', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan verifikasi dan validasi data evaluasi tenaga teknis', 'satuan' => 'Data', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Mengidentifikasi data yang tidak lengkap, tidak konsisten, atau tidak sesuai.', 'satuan' => 'Daftar', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan pembersihan data sebelum digunakan dalam proses evaluasi dan pelaporan.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan tabulasi data capaian kinerja tenaga teknis peradilan.', 'satuan' => 'Tabel', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengolah data statistik tenaga teknis sebagai bahan evaluasi.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menghitung indikator statistik yang digunakan dalam evaluasi tenaga teknis peradilan.', 'satuan' => 'Dokumen', 'jml' => 24, 'jam' => 6],
            ['nama' => 'Menganalisis perkembangan capaian kinerja tenaga teknis dari waktu ke waktu', 'satuan' => 'Analisis', 'jml' => 24, 'jam' => 8],
            ['nama' => 'Membandingkan capaian kinerja antarperiode dan/atau antarsatuan kerja berdasarkan data yang', 'satuan' => 'Analisis', 'jml' => 24, 'jam' => 10],
            ['nama' => 'Menyusun statistik capaian kinerja tenaga teknis berdasarkan jenis jabatan, jenjang, wilayah, dan satuan', 'satuan' => 'Analisis', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun tabel dan grafik hasil evaluasi tenaga teknis peradilan.', 'satuan' => 'Tabel & Grafik', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun visualisasi data untuk mendukung penyajian hasil evaluasi.', 'satuan' => 'Visualisasi', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan pemutakhiran data evaluasi dan pelaporan tenaga teknis peradilan.', 'satuan' => 'Data', 'jml' => 24, 'jam' => 6],
            ['nama' => 'Melakukan rekonsiliasi data evaluasi dengan sumber data terkait.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan monitoring terhadap ketersediaan dan kualitas data yang digunakan dalam pelaporan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun bahan laporan evaluasi tenaga teknis peradilan.', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menyiapkan data statistik untuk bahan rapat monitoring dan evaluasi.', 'satuan' => 'Data', 'jml' => 24, 'jam' => 8],
            ['nama' => 'Melakukan koordinasi dengan pengelola data dalam rangka pemenuhan dan perbaikan data.', 'satuan' => 'Kegiatan', 'jml' => 24, 'jam' => 4],
            ['nama' => 'Mendokumentasikan data, metode pengolahan, dan hasil analisis statistik evaluasi.', 'satuan' => 'Dokumen', 'jml' => 24, 'jam' => 4],
            ['nama' => 'Menyiapkan data dukung untuk penyusunan laporan kinerja unit', 'satuan' => 'Data', 'jml' => 24, 'jam' => 4],
            ['nama' => 'Membantu menyusun rekomendasi berbasis data sebagai bahan evaluasi tenaga teknis.', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Melaksanakan tugas kedinasan lain yang diberikan pimpinan sesuai dengan bidang tugasnya', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 4],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Daftar kebutuhan data', 'Dokumen'],
            ['Daftar variabel dan indikator', 'Instrumen'],
            ['Instrumen pengumpulan data', 'Data'],
            ['Dataset evaluasi', 'Data'],
            ['Data capaian kinerja', 'Data'],
            ['Hasil pemeriksaan data', 'Daftar'],
            ['Data tervalidasi', 'Data'],
            ['Hasil Tabulasi data', 'Tabel'],
            ['Data statistik hasil olahan', 'Data'],
            ['Tabel Statistik', 'Dokumen'],
            ['Hasil Analisis', 'Analisis'],
            ['Data Capaian kinerja', 'Analisis'],
            ['Laporan statistik capaian kinerja', 'Analisis'],
            ['Tabel dan Grafik Statistik', 'Tabel & Grafik'],
            ['Visualisasi statistik', 'Visualisasi'],
            ['Basis data statistik terbaru', 'Data'],
            ['Hasil Rekonsiliasi', 'Kegiatan'],
            ['Hasil monitoring', 'Kegiatan'],
            ['Bahan Evaluasi', 'Laporan'],
            ['Data statistik', 'Data'],
            ['Hasil penyegaran', 'Kegiatan'],
            ['Arsip data statistik', 'Dokumen'],
            ['Data pendukung laporan', 'Data'],
            ['Rekomendasi berbasis data', 'Laporan'],
            ['Laporan pelaksanaan tugas', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Data kepegawaian tenaga teknis', 'tp' => [1, 9, 10, 13, 20]],
            ['nama' => 'Data pencapaian kinerja', 'tp' => [3, 12]],
            ['nama' => 'Laporan satuan kerja peradilan agama', 'tp' => [2, 5, 11, 12, 14, 15, 23]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [], 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'Disposisi Pimpinan',
            'SOP serta Peraturan yang berlaku',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 6. PRANATA KOMPUTER AHLI PERTAMA (SEKSI STATISTIK - ID 457)
    // ==========================================
    private function seedJab457(): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => 'Kepala Seksi Statistik',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan pengelolaan dan pengembangan teknologi informasi, pengolahan data, pemeliharaan aplikasi dan infrastruktur sistem informasi, pengujian serta dokumentasi sistem, dan pemberian dukungan teknis teknologi informasi pada Direktorat Jenderal Badan Peradilan Agama untuk mendukung tersedianya data dan informasi yang akurat, sistem informasi yang andal, serta kelancaran pelaksanaan administrasi dan layanan peradilan agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) Sistem Informasi. Teknologi Informasi, Teknik Elektro, Teknik Informatika, Manajemen Informatika',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => [
                'Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)',
                'Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)',
                'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun',
            ],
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
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => [
                ['fisik_mental' => 'Stres', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Ambeien', 'penyebab' => 'Terlalu sering duduk'],
                ['fisik_mental' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Maag/Gerd', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ],
            'keterampilan_kerja' => 'Keterampilan mengoperasikan komputer dan perangkat TI, mengolah dan mengelola data, mengoperasikan dan memelihara aplikasi/sistem informasi, melakukan pemrograman dasar, mengelola basis data dan jaringan komputer dasar, melakukan pengujian serta troubleshooting sistem, menerapkan keamanan dan pencadangan data, menyusun dokumentasi teknis, serta memberikan dukungan teknis kepada pengguna',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 17,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(457, $data);

        $tpList = $this->getPrakomPertamaStatistikTpList();
        $tpMap = $this->saveTps($ut->id, $tpList);
        $hkList = $this->getPrakomPertamaHkList();
        $this->saveHk($ut->id, $hkList);
        $bkList = $this->getPrakomPertamaBkList();
        $this->saveBk($ut->id, $bkList, $tpMap);
        $pkList = $this->getPrakomPertamaPkList();
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 7. KEPALA SEKSI DOKUMENTASI WILAYAH HUKUM (ID 460, DJA.2.03.02)
    // ==========================================
    private function seedJab460(): void
    {
        $data = [
            'kode_jabatan' => 'DJA.2.03.02',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan data penyusunan dokumentasi keadaan populasi dan geografis dalam satu wilayah hukum sesuai dengan peraturan dan ketentuan yang berlaku.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'],
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang dokumentasi wilayah hukum lingkungan peradilan agama',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang dokumentasi wilayah hukum lingkungan peradilan agama',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Seksi Dokumentasi Wilayah Hukum',
                'Melaksanakan kegiatan program dan anggaran Seksi Dokumentasi Wilayah hukum',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi dalam rangka penyusunan dokumentasi wilayah hukum di lingkungan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Stadok, Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoBahaya(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Dokumentasi Wilayah Hukum Peradilan Agama',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 19,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(460, $data);

        $tpList = [
            ['nama' => 'Mereviu draft laporan pendokumentasian profil yurisdiksi pada seluruh pengadilan di Lingkungan Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Mereviu draft laporan pendokumentasian sebaran perkara pada seluruh pengadilan di Lingkungan Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 75],
            ['nama' => 'Mereviu draft laporan peta dan batas wilayah hukum pada seluruh pengadilan di Lingkungan Peradilan Agama', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 25],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Laporan dokumentasi sebaran perkara', 'Laporan'],
            ['Laporan profil yursdiksi peradilan agama', 'Laporan'],
            ['Laporan peta dan batas wilayah hukum peradilan agama', 'Laporan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Data Perkara dari SIPP', 'tp' => [2]],
            ['nama' => 'Rekapitulasi data profil pengadilan agama (Nama, Kelas, Tipe, Lokasi, dan Daerah Hukum', 'tp' => [1, 3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [4]],
            ['nama' => 'SOP dan Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Statistik dan Dokumentasi', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Statistik dan Dokumentasi', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Statistik dan Dokumentasi',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Statistik dan Dokumentasi',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 8. STATISTISI AHLI PERTAMA (SEKSI DOK WILKUM - ID 461)
    // ==========================================
    private function seedJab461(): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => 'Kepala Seksi Dokumentasi Wilayah Hukum',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengumpulan, pemeriksaan, pengolahan, validasi, analisis, penyajian, pemutakhiran, dan penyusunan informasi statistik mengenai tenaga teknis peradilan berdasarkan metodologi statistik dan ketentuan yang berlaku guna mendukung penyediaan data yang akurat sebagai bahan perencanaan, monitoring, evaluasi, dan pengambilan kebijakan di bidang tenaga teknis peradilan.',
            'pendidikan_formal' => 'S1/D-IV Statistika, Matematika, Sains Data/Data Science, Ekonomi/Sosial Ekonomi atau bidang lain yang sesuai dengan ketentuan jabatan',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => [
                'Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)',
                'Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)',
                'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun',
            ],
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
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => [
                ['fisik_mental' => 'Stres', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Ambeien', 'penyebab' => 'Terlalu sering duduk'],
                ['fisik_mental' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Maag/Gerd', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ],
            'keterampilan_kerja' => 'Menguasai keterampilan pengumpulan, pemeriksaan, verifikasi, validasi, pembersihan, pengkodean, tabulasi, pengolahan, dan analisis data statistik; mampu menggunakan aplikasi pengolah dan analisis data; mampu menyusun tabel, grafik, dan visualisasi data; mampu melakukan pemutakhiran dan pengelolaan database; mampu mengidentifikasi permasalahan dan anomali data; mampu menyusun laporan statistik; serta mampu melakukan komunikasi dan koordinasi dalam pemenuhan dan pengelolaan data.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 17,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(461, $data);

        $tpList = [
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
            ['nama' => 'Menyimpan dan mengarsipkan dataset serta dokumen pendukung kegiatan statistik.', 'satuan' => 'Dokumen', 'jml' => 24, 'jam' => 2],
            ['nama' => 'Melaksanakan tugas kedinasan lain yang diberikan pimpinan sesuai bidang tugas dan kompetensinya.', 'satuan' => 'Kegiatan', 'jml' => 24, 'jam' => 2],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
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
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Data hakim, Data Jabatan, Data tenaga teknis lainnya', 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Data satuan kerja, Data wilayah', 'tp' => [10, 14]],
            ['nama' => 'Data jenjang jabatan', 'tp' => [13]],
            ['nama' => 'Laporan satuan kerja', 'tp' => [5, 6, 11, 16]],
            ['nama' => 'Pedoman statistik', 'tp' => [9, 11, 14, 20, 21]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [], 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'Disposisi Pimpinan',
            'SOP serta Peraturan yang berlaku',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 9. PRANATA KOMPUTER AHLI PERTAMA (SEKSI DOK WILKUM - ID 462)
    // ==========================================
    private function seedJab462(): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => 'Kepala Seksi Dokumentasi Wilayah Hukum',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan pengelolaan dan pengembangan teknologi informasi, pengolahan data, pemeliharaan aplikasi dan infrastruktur sistem informasi, pengujian serta dokumentasi sistem, dan pemberian dukungan teknis teknologi informasi pada Direktorat Jenderal Badan Peradilan Agama untuk mendukung tersedianya data dan informasi yang akurat, sistem informasi yang andal, serta kelancaran pelaksanaan administrasi dan layanan peradilan agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) Sistem Informasi. Teknologi Informasi, Teknik Elektro, Teknik Informatika, Manajemen Informatika',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => [
                'Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)',
                'Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)',
                'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun',
            ],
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
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => [
                ['fisik_mental' => 'Stres', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Ambeien', 'penyebab' => 'Terlalu sering duduk'],
                ['fisik_mental' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Maag/Gerd', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ],
            'keterampilan_kerja' => 'Keterampilan mengoperasikan komputer dan perangkat TI, mengolah dan mengelola data, mengoperasikan dan memelihara aplikasi/sistem informasi, melakukan pemrograman dasar, mengelola basis data dan jaringan komputer dasar, melakukan pengujian serta troubleshooting sistem, menerapkan keamanan dan pencadangan data, menyusun dokumentasi teknis, serta memberikan dukungan teknis kepada pengguna',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 17,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(462, $data);

        $tpList = $this->getPrakomPertamaDokWilkumTpList();
        $tpMap = $this->saveTps($ut->id, $tpList);
        $hkList = $this->getPrakomPertamaHkList();
        $this->saveHk($ut->id, $hkList);
        $bkList = $this->getPrakomPertamaBkList();
        $this->saveBk($ut->id, $bkList, $tpMap);
        $pkList = $this->getPrakomPertamaPkList();
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 10. KEPALA SUBBAGIAN TATA USAHA (ID 465, DJA.2.03.03)
    // ==========================================
    private function seedJab465(): void
    {
        $data = [
            'kode_jabatan' => 'DJA.2.03.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan urusan ketatausahaan dan kerumahtanggaan Direktorat Pembinaan Administrasi Peradilan, dalam melaksanakan tugasnya secara operasional bertanggung jawab kepada Direktur Pembinaan Administrasi Peradilan, secara administratif bertanggung jawab kepada Kepala Subdit Statistik dan Dokumentasi.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'],
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang ketatausahaan dan operasional Direktorat Pembinaan Administrasi Peradilan Agama',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang ketatausahaan dan operasional Direktorat Pembinaan Administrasi Peradilan Agama',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab ketatausahaan dan operasional Direktorat Pembinaan Administrasi Peradilan Agama',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen dan antar instansi terkait',
                'Melaksanakan kegiatan program dan anggaran Direktorat Pembinaan Administrasi Peradilan Agama.',
                'Meminta data dan informasi untuk bahan penyiapan dan pelaksanaan operasional dan urusan ketatausahaan di Lingkungan Direktorat Pembinaan Administrasi Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Stadok, Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoBahaya(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Tata Usaha Direktorat Pembinaan Administrasi Peradilan Agama',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 19,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(465, $data);

        $tpList = [
            ['nama' => 'Melaksanakan kegiatan operasional pada Direktorat Pembinaan Administrasi Peradilan Agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan urusan ketatausahaan pada Direktorat Pembinaan Administrasi Peradilan Agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan penyiapan bahan laporan legalisasi produk hukum pengadilan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Laporan statistik perkara', 'Laporan'],
            ['Laporan dokumentasi sebaran perkara', 'Laporan'],
            ['Laporan profil yursdiksi peradilan agama', 'Laporan'],
            ['Laporan peta dan batas wilayah hukum peradilan agama', 'Laporan'],
            ['Nota Dinas', 'Dokumen'],
            ['Disposisi', 'Dokumen'],
            ['Layanan terhadap pimpinan Direktorat Pembinaan Administrasi Peradilan Agama', 'Layanan'],
            ['Laporan legalisasi produk hukum pengadilan agama untuk kepentingan luar negeri', 'Laporan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Nota Dinas', 'tp' => [1]],
            ['nama' => 'Arahan', 'tp' => [1]],
            ['nama' => 'Surat Tugas', 'tp' => [1]],
            ['nama' => 'Data rekapitulasi daftar permohonan legalisasi produk hukum pengadilan', 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [4]],
            ['nama' => 'SOP dan Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Statistik dan Dokumentasi', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Statistik dan Dokumentasi', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Statistik dan Dokumentasi',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Statistik dan Dokumentasi',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 11. ARSIPARIS AHLI PERTAMA (TU ADMIN - ID 466)
    // ==========================================
    private function seedJab466(): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => 'Kepala Subbagian Tata Usaha Pembinaan Administrasi Peradilan Agama',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengelolaan arsip dinamis dan arsip statis melalui kegiatan penciptaan, pengolahan, pemeliharaan, penyusutan, publikasi, dan pelayanan arsip serta pembinaan kearsipan sesuai dengan ketentuan peraturan perundang-undangan.',
            'pendidikan_formal' => 'Minimal D-IV/S-1 bidang Kearsipan, Ilmu Perpustakaan, Administrasi Negara/Publik, Manajemen, atau bidang yang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Pengalaman bidang administrasi/kearsipan'],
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
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Kearsipan', 'unit_kerja' => 'K/L di bidang Kearsipan, Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas.'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => [
                ['fisik_mental' => 'Stres', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Ambeien', 'penyebab' => 'Terlalu sering duduk'],
                ['fisik_mental' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['fisik_mental' => 'Maag/Gerd', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ],
            'keterampilan_kerja' => 'Mampu melaksanakan pengelolaan arsip dinamis dan arsip statis melalui kegiatan identifikasi, klasifikasi, pemberkasan, penataan, pemeliharaan, digitalisasi, penyusutan, dan pelayanan arsip; mampu menggunakan sistem informasi kearsipan serta menyusun laporan pengelolaan arsip sesuai ketentuan peraturan perundang-undangan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 16,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(466, $data);

        $tpList = [
            ['nama' => 'Melakukan seleksi arsip inaktif yang akan dimusnahkan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melaksanakan pemusnahan arsip', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melakukan penyeleksian arsip inaktif yang akan diserahkan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melaksanakan penyerahan arsip statis', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Melakukan penelusuran sumber/arsip dan referensi dalam rangka penyusunan sarana bantu penemuan kembali arsip statis (guide arsip statis)', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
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
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Laporan dan daftar seleksi arsip inaktif yang akan dimusnahkan', 'Dokumen'],
            ['Laporan, daftar arsip dan berita acara musnah', 'Dokumen'],
            ['Laporan dan daftar arsip inaktif yang akan diserahkan', 'Dokumen'],
            ['Daftar arsip dan berita acara penyerahan arsip', 'Dokumen'],
            ['Laporan penelusuran sumber data/arsip', 'Dokumen'],
            ['Daftar Arsip statis', 'Dokumen'],
            ['Laporan penelusuran arsip dan pemindahan arsip', 'Dokumen'],
            ['Katalog pameran', 'Dokumen'],
            ['Laporan pelayanan arsip statis', 'Dokumen'],
            ['Laporan Penelusuran Referensi dan Pencarian Data Dalam Rangka Penyusunan SOP Kearsipan', 'Dokumen'],
            ['Laporan Verifikasi Penilaian Prestasi Kerja Arsiparis Tingkat Instansi', 'Dokumen'],
            ['Daftar arsip yang telah di publikasi di jaringan informasi kearsipan nasional (JIKN)', 'Dokumen'],
            ['Mengikuti seminar workshop atau diskusi ilmiah', 'Dokumen'],
            ['Naskah keputusan atas produk temuan teknologi tepat guna kearsipan', 'Dokumen'],
            ['Penulisan handout atau modul diklat', 'Dokumen'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Melaksanakan kegiatan pengolaan arsip dinamis', 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Melaksanakan kegiatan pengolaan arsip statis', 'tp' => [5, 6, 7, 8, 9, 10, 11, 12, 13, 14]],
            ['nama' => 'Pembinaan kerasipan', 'tp' => [11]],
            ['nama' => 'Pengolahan dan penyajian arsip menjadi informasi', 'tp' => [12]],
            ['nama' => 'Tugas tambahan', 'tp' => [13, 14, 15]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Peraturan perundang-undangan yang berlaku',
            'Perka ANRI no. 4 tahun 2017',
            'Perka ANRI no. 23 tahun 2017',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 12. PENGADMINISTRASI PERKANTORAN (TU ADMIN - ID 469)
    // ==========================================
    private function seedJab469(): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => 'Kepala Subbagian Tata Usaha Pembinaan Administrasi Peradilan Agama',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan administrasi perkantoran yang meliputi pencatatan, pengarsipan, penggandaan, pengetikan, tata naskah dinas, serta penyusunan laporan administrasi, mendukung kelancaran operasional unit kerja melalui tertib administrasi, ketersediaan data/dokumen dan pelayanan administrasi yang cepat, tepat serta sesuai ketentuan',
            'pendidikan_formal' => 'SMA/SMK Sederajat/Diploma III/Sarjana (S1) Jurusan administrasi perkantoran, akuntansi, manajemen',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['-'],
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian/Kepala Subdirektorat', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian/Kepala Seksi', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoBahaya(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang pengadministrasi perkantoran',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 11,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt(469, $data);

        $tpList = [
            ['nama' => 'Menerima, mencatat dan mendistribusikan surat masuk', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyusun dan mengetik surat/nota dinas', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Mencatat dan mendistribusikan surat keluar', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menggandakan/memindai dokumen', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Pelayanan administrasi internal (peminjaman arsip, permintaan data, dll)', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun Laporan administrasi bulanan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Surat-menyurat yang tertata', 'Dokumen'],
            ['Arsip/dokumen', 'Dokumen'],
            ['Laporan administrasi rutin', 'Dokumen'],
            ['Dokumen hasil penggandaan', 'Dokumen'],
            ['Agenda kegiatan kantor', 'Dokumen'],
            ['Pelayanan administrasi internal', 'Kegiatan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Surat masuk dan surat keluar', 'tp' => [1, 3]],
            ['nama' => 'Naskah dinas', 'tp' => [2]],
            ['nama' => 'Dokumen administrasi kantor', 'tp' => [5]],
            ['nama' => 'Agenda/ Kegiatan Kantor', 'tp' => [4]],
            ['nama' => 'Arsip/dokumen', 'tp' => [5]],
            ['nama' => 'Data pegawai', 'tp' => [6]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [7]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Bagian Perlengkapan', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Bagian Perlengkapan', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian pengadministrasi perkantoran',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengadministrasi perkantoran',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 13. PENATA LAYANAN OPERASIONAL (IDs 458, 463, 467)
    // ==========================================
    private function seedPenataLayanan(int $jabId, string $atasanLangsung): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => $atasanLangsung,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan operasional pelayanan administrasi, meliputi perencanaan, pelaksanaan, pengendalian dan evaluasi layanan serta pengelolaan data dan dokumen administratif sesuai ketentuan peraturan perundang-undangan. Memastikan terselengaranya pelayanan/administrasi yang tertib, tepat waktu, efektif, efisien, dan berorientasi pada kepuasan pegawai.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['Pengalaman dibidang administrasi/pelayanan publik'],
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian/Kepala Subdirektorat Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian/Kepala Seksi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoBahaya(),
            'keterampilan_kerja' => 'Mampu melaksanakan administrasi perkantoran dan layanan operasional melalui kegiatan pengelolaan dokumen, surat-menyurat, data administrasi, penyiapan kegiatan, pelayanan internal, serta penggunaan aplikasi perkantoran untuk mendukung kelancaran pelaksanaan tugas organisasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 15,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt($jabId, $data);

        $tpList = [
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
            ['nama' => 'Berkoordinasi dengan rekan kerja dan instansi terkait dalam penyelesaian pekerjaan', 'satuan' => 'kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Memberikan masukan terkait perbaikan proses kerja administratif', 'satuan' => 'kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Dokumen administrasi yang diproses/diterbitkan sesuai ketentuan', 'Dokumen'],
            ['Laporan realisasi kegiatan pelayanan', 'Dokumen'],
            ['Data dan arsip pelayanan yang tertata rapi', 'Dokumen'],
            ['Informasi pelayanan yang akurat dan tepat waktu', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Nota dinas, disposisi, instruksi kerja, draf laporan kegiatan', 'tp' => [1, 10, 11]],
            ['nama' => 'Data dan informasi operasional (data dari unit kerja/instansi terkait, informasi terkait pelaksanaan kegiatan kedinasan, arsip elektronik dan manual)', 'tp' => [2, 3, 5, 6, 9, 12, 13]],
            ['nama' => 'Peraturan dan Ketentuan (Peraturan perundang-undangan yang relevan, SOP unit kerja, pedoman administrasi)', 'tp' => [4]],
            ['nama' => 'Agenda kegiatan kedinasan (jadwal rapat, pertemuan dan kunjungan kerja, undangan resmi dan notulen kegiatan)', 'tp' => [7, 8]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [14]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 14. PENGOLAH DATA DAN INFORMASI (IDs 459, 464, 468)
    // ==========================================
    private function seedPengolahData(int $jabId, string $atasanLangsung): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Statistik dan Dokumentasi',
            'pengawas' => $atasanLangsung,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan teknis operasional yang meliputi pengumpulan, pencatatan, verifikasi, pengolahan, penyajian serta pemeliharaan data dan informasi, mendukung tersedianya data yang akurat, lengkap dan mutakhir sebagai dasar dalam perencanaan, pelaporan, monitoring, evaluasi serta pelayanan.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['Pengalaman dibidang administrasi/pelayanan publik'],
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoBahaya(),
            'keterampilan_kerja' => 'Mampu melaksanakan pengumpulan, pengolahan, verifikasi, validasi, pemutakhiran, dan penyajian data serta informasi; mengoperasikan aplikasi pengolah data dan sistem informasi; menyusun laporan data; serta menjaga kualitas dan keamanan informasi untuk mendukung pelaksanaan tugas organisasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'kelas_jabatan' => 13,
        ];
        $data = array_merge($data, $this->defaultPenutup());
        $ut = $this->upsertUt($jabId, $data);

        $tpList = [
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
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Data yang telah terhimpun, tervalidasi dan terolah', 'Dokumen'],
            ['Rekapitulasi data dalam bentuk tabel/grafik/diagram', 'Dokumen'],
            ['Laporan pengolahan data dan informasi', 'Dokumen'],
            ['Arsip data manual maupul elektronik yang tertata', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Data mentah dari unit kerja dan instansi terkait (data hasil survey,monitoring dan evaluasi)', 'tp' => [1, 2]],
            ['nama' => 'Dokumen Laporan dan arsip administrasi (Surat tugas, nota dinas, disposisi pimpinan, arsip manual maupun elektronik)', 'tp' => [3, 4, 5, 6, 7, 8, 9]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [10]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data dan Informasi', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data dan Informasi',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 15. DATA HELPER: PRAKOM AHLI MUDA (77 Tugas Pokok)
    // ==========================================
    private function getPrakomMudaTpList(): array
    {
        return [
            ['nama' => 'melakukan pengukuran performa teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun rencana pembiayaan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'menyusun strategi operasional rencana teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'mengelola kebutuhan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Menyusun portofolio layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Mengelola portofolio layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'mengelola penyedia jasa atau barang untuk layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'mengelola kapasitas layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'menyusun perencanaan transisi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'mengelola perubahan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'mengelola aset dan konfigurasi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Mengelola pengetahuan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan validasi, pengujian, dan evaluasi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'mengelola rilis dan deployment layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'mengelola event kegiatan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'mengelola insiden kegiatan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'menyusun rekomendasi persetujuan arsitektur data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'menyusun rencana kegiatan layanan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'melakukan supervisi terhadap organisasi dan staf pengelola data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan evaluasi pelaksanaan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'menyusun bahan sosialisasi tentang pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan sosialisasi tentang pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'menyusun model data instansi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'melakukan analisis model data instansi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'menyusun arsitektur teknologi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan perancangan data model', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan perancangan business intelligence', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan analisis kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'menyusun prosedur pengujian rancangan layanan akses data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan perancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan evaluasi hasil pengujian rancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'menyusun prosedur pengujian validasi kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'menyusun rencana backup dan pemulihan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'menyusun kebutuhan teknologi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan implementasi data mining', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'menyusun kebutuhan atau standar keamanan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'menyusun definisi kontrol atau prosedur keamanan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan analisis perilaku akses pengguna', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'melakukan analisis awal untuk kebutuhan audit teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan pengujian, verifikasi, atau validasi terhadap data audit teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan review dokumen manajemen risiko', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'melakukan pengukuran risiko', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun solusi teknis penanganan risiko', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 3],
            ['nama' => 'melakukan analisis kebutuhan pengguna sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis kondisi sistem jaringan komputer kompleks yang sedang berjalan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'membuat rancangan logis (logical design) sistem jaringan komputer', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'membuat rancangan fisik (physical design) sistem jaringan komputer', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rancangan uji coba sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 20],
            ['nama' => 'melakukan evaluasi uji coba sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 20],
            ['nama' => 'melakukan analisis permasalahan dari hasil pemantauan (monitoring) jaringan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'menyusun prosedur keamanan jaringan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun petunjuk teknis sistem jaringan komputer dan keamanan jaringan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan pemeriksaan kepatuhan terhadap kebijakan keamanan jaringan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rencana pengoperasian infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun kerangka acuan kerja', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            ['nama' => 'melakukan evaluasi proposal teknis penyedia barang atau jasa infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusunrencana pemeliharaan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis permasalahan dari hasil pemantauan (monitoring) kinerja infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun usulan pembangunan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rencana studi kelayakan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 20],
            ['nama' => 'melakukan studi kelayakan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan identifikasi kebutuhan pengguna sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan pemodelan proses sistem informasi', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            ['nama' => 'membuat algoritma pemrograman', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun definisi rule validasi pada program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun skenario uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan pemeriksaan dan analisis hasil uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            ['nama' => 'melakukan pemantauan (monitoring) kinerja aplikasi sistem informasi di lingkungan instansi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rencana studi kelayakan untuk pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan studi kelayakan untuk pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun prosedur pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun petunjuk teknis pelaksanaan pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan pemantauan (monitoring) pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan evaluasi pengolahan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'melakukan analisis data spasial', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'menyusun skenario uji coba program multimedia', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
        ];
    }

    // ==========================================
    // 16. DATA HELPER: PRAKOM AHLI MUDA HASIL KERJA (77 items)
    // ==========================================
    private function getPrakomMudaHkList(): array
    {
        return [
            ['dokumen hasil pengukuran performa teknologi informasi', 'Laporan'],
            ['dokumen rencana pembiayaan teknologi informasi', 'Laporan'],
            ['dokumen strategi operasional rencana teknologi informasi', 'Laporan'],
            ['dokumen kebutuhan layanan teknologi informasi', 'Laporan'],
            ['dokumen portofolio layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan portofolio layanan teknologi informasi', 'Dokumen'],
            ['dokumen pengelolaan penyedia jasa atau barang layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan kapasitas layanan teknologi informasi', 'Laporan'],
            ['dokumen perencanaan transisi layanan teknologi informasi', 'Laporan'],
            ['dokumen perubahan layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan aset dan konfigurasi layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan pengetahuan layanan teknologi informasi', 'Dokumen'],
            ['dokumen hasil validasi, pengujian, dan evaluasi layanan teknologi informasi', 'Laporan'],
            ['laporan rilis dan deployment layanan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan event kegiatan teknologi informasi', 'Laporan'],
            ['laporan pengelolaan insiden kegiatan teknologi informasi', 'Laporan'],
            ['dokumen rekomendasi persetujuan arsitektur data', 'Dokumen'],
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
            ['dokumen hasil analisis permasalahan dari hasil pemantauan kinerja infrastruktur teknologi', 'Laporan'],
            ['dokumen usulan pembangunan sistem informasi', 'Laporan'],
            ['proposal rencana studi kelayakan sistem informasi', 'Dokumen'],
            ['dokumen hasil studi kelayakan sistem informasi', 'Laporan'],
            ['dokumen hasil identifikasi kebutuhan pengguna sistem informasi', 'Laporan'],
            ['dokumen hasil analisis sistem informasi', 'Laporan'],
            ['dokumen hasil pemodelan proses sistem informasi', 'Laporan'],
            ['dokumen algoritma program', 'Laporan'],
            ['dokumen rule validasi pada program aplikasi sistem informasi', 'Dokumen'],
            ['dokumen skenario uji coba sistem informasi', 'Laporan'],
            ['laporan hasil pemeriksaan dan analisis hasil uji coba sistem informasi', 'Laporan'],
            ['laporan pemantauan kinerja aplikasi sistem informasi di lingkungan instansi', 'Laporan'],
            ['proposal rencana studi kelayakan pengolahan data', 'Laporan'],
            ['dokumen hasil studi kelayakan pengolahan data', 'Dokumen'],
            ['dokumen prosedur pengolahan data', 'Laporan'],
            ['buku petunjuk teknis pelaksanaan pengolahan data', 'Laporan'],
            ['laporan hasil pemantauan pengolahan data', 'Laporan'],
            ['dokumen hasil evaluasi pengolahan data', 'Laporan'],
            ['dokumen hasil analisis data spasial', 'Laporan'],
            ['dokumen skenario uji coba program multimedia', 'Laporan'],
        ];
    }

    // ==========================================
    // 17. DATA HELPER: PRAKOM BAHAN KERJA
    // ==========================================
    private function getPrakomBkList(): array
    {
        return [
            ['nama' => 'Rencana Pedoman Kerja untuk Penyusunan program kerja', 'tp' => [], 'semua' => true],
            ['nama' => 'POK untuk Penjadualan kegiatan dan penyusunan rencana kerja', 'tp' => [], 'semua' => true],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [], 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
    }

    // ==========================================
    // 18. DATA HELPER: PRAKOM PERANGKAT KERJA
    // ==========================================
    private function getPrakomPkList(): array
    {
        return [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'Disposisi Pimpinan',
            'SOP serta Peraturan yang berlaku',
        ];
    }

    // ==========================================
    // 19. DATA HELPER: PRAKOM AHLI PERTAMA (SEKSI STATISTIK - 10 Jam, total 650 jam)
    // ==========================================
    private function getPrakomPertamaStatistikTpList(): array
    {
        return [
            ['nama' => 'Mengelola katalog layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengelola permintaan dan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun alternatif solusi permasalahan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan implementasi data model', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Melakukan implementasi business intelligence', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Menyusun taksonomi data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Menyusun arsitektur data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan pengumpulan kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan perancangan layanan akses data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan implementasi rancangan layanan akses data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan ingestion data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan implementasi rancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun prosedur pengujian rancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan evaluasi hasil pengujian prosedur validasi kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan validasi kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun dokumentasi rancangan database', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan instalasi dan konfigurasi database management system', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan backup atau pemulihan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun tingkat kinerja layanan database', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan peningkatan kinerja database', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Menyusun rencana retensi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Melakukan evaluasi teknologi data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan pengadministrasian teknologi data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan deteksi dan perbaikan terhadap permasalahan teknologi data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengelola pengguna dan hak akses data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun pemetaan data berdasarkan tingkat kerahasiaan informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan pengumpulan data audit teknologi informasi menggunakan metode tertentu', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menerapkan rancangan fisik sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menerapkan rancangan logis sistem pengamanan jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun prosedur pemanfaatan sistem jaringan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan uji coba sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan evaluasi uji coba sistem jaringan komputer sederhana', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun dokumentasi penggunaan sistem jaringan komputer', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan optimalisasi sistem jaringan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan deteksi dan/atau perbaikan terhadap permasalahan yang terjadi pada sistem jaringan kompleks', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan pemeriksaan kesesuaian antara infrastruktur teknologi informasi dengan spesifikasi teknis', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan pengujian infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan pemeliharaan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan pemasangan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan pengaturan akses keamanan fisik teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan deteksi dan atau perbaikan terhadap permasalahan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun prosedur pemanfaatan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Menyiapkan peralatan video conference (streaming), monitoringperalatan berupa audio, video, dan perangkat jaringan, serta mengatur layout', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan optimalisasi kinerja infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan perancangan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Membuat program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Mengembangkan program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan penyiapan data untuk uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan deteksi dan/atau perbaikan kerusakan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun petunjuk operasional program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun dokumentasi pengembangan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan instalasi, upgrade, dan konfigurasi sistem operasi dan/atau aplikasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan data crawling, data feeding, dan data loading', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan manipulasi data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun definisi sistem proyeksi pada suatu data spasial', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Membuat peta tematik rinci', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan pengolahan data atribut dan spasial rinci', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Mengoperasikan tools untuk membuat storyboard', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Membuat flowchart untuk pemrograman multimedia', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan editing objek multimedia kompleks dengan piranti lunak', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Membuat objek multimedia kompleks dengan piranti lunak', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Membuat prototype kompleks pada program multimedia', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Membuat program multimedia kompleks', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
        ];
    }

    // ==========================================
    // 20. DATA HELPER: PRAKOM AHLI PERTAMA (SEKSI DOK WILKUM - 6/8 Jam, total 496 jam)
    // ==========================================
    private function getPrakomPertamaDokWilkumTpList(): array
    {
        return [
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
            ['nama' => 'Melakukan uji coba sistem jaringan komputer kompleks', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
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
    }

    // ==========================================
    // 21. DATA HELPER: PRAKOM PERTAMA HASIL KERJA (66 items)
    // ==========================================
    private function getPrakomPertamaHkList(): array
    {
        return [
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
    }

    // ==========================================
    // 22. DATA HELPER: PRAKOM PERTAMA BAHAN KERJA
    // ==========================================
    private function getPrakomPertamaBkList(): array
    {
        return [
            ['nama' => 'Rencana Pedoman Kerja untuk Penyusunan program kerja', 'tp' => [], 'semua' => true],
            ['nama' => 'POK untuk Penjadualan kegiatan dan penyusunan rencana kerja', 'tp' => [], 'semua' => true],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [], 'semua' => true],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
    }

    // ==========================================
    // 23. DATA HELPER: PRAKOM PERTAMA PERANGKAT KERJA
    // ==========================================
    private function getPrakomPertamaPkList(): array
    {
        return [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'Disposisi Pimpinan',
            'SOP serta Peraturan yang berlaku',
        ];
    }
}
