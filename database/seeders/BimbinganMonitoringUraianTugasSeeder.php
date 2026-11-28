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

class BimbinganMonitoringUraianTugasSeeder extends Seeder
{
    /**
     * Seeder untuk 14 Formasi Jabatan di:
     * Sub Direktorat Bimbingan dan Monitoring (Ditbinmin Ditjen Badilag MA-RI)
     * Target IDs: 438 s/d 451
     * Dokumen sumber: FORM ANJAB ABK 2026 BIMBINGAN DAN MONITORING (70 halaman)
     */
    public function run(): void
    {
        DB::transaction(function () {
            // Unit 41: Sub Direktorat Bimbingan dan Monitoring
            $this->seedJab438(); // Kepala Sub Direktorat Bimbingan Dan Monitoring (DJA.3.02)
            $this->seedJab439(); // Pranata Komputer Ahli Muda

            // Unit 42: Seksi Bimbingan I
            $this->seedJab440(); // Kepala Seksi Bimbingan I (DJA.3.02.01)
            $this->seedPranataKomputerAhliPertama(441, "Kepala Seksi Bimbingan I");
            $this->seedPenataLayanan(442, "Kepala Seksi Bimbingan I");
            $this->seedPengolahData(443, "Kepala Seksi Bimbingan I");

            // Unit 43: Seksi Bimbingan II
            $this->seedJab444(); // Kepala Seksi Bimbingan II (DJA.3.02.02)
            $this->seedPranataKomputerAhliPertama(445, "Kepala Seksi Bimbingan II");
            $this->seedPenataLayanan(446, "Kepala Seksi Bimbingan II");
            $this->seedPengolahData(447, "Kepala Seksi Bimbingan II");

            // Unit 44: Seksi Monitoring dan Evaluasi
            $this->seedJab448(); // Kepala Seksi Monitoring Dan Evaluasi (DJA.3.02.03)
            $this->seedPranataKomputerAhliPertama(449, "Kepala Seksi Monitoring dan Evaluasi");
            $this->seedPenataLayanan(450, "Kepala Seksi Monitoring dan Evaluasi");
            $this->seedPengolahData(451, "Kepala Seksi Monitoring dan Evaluasi");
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
    // 1. KEPALA SUB DIREKTORAT BIMBINGAN DAN MONITORING (ID 438, DJA.3.02)
    // ==========================================
    private function seedJab438(): void
    {
        $data = [
            'kode_jabatan' => 'DJA.3.02',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan penyiapan bahan perumusan kebijakan, standar, norma, kriteria dan prosedur terkait bimbingan teknis dan monitoring administrasi peradilan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKA atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun'],
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang bimbingan dan monitoring administrasi peradilan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang bimbingan dan monitoring administrasi peradilan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Sub Bimbingan dan Monitoring',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penyusunan NSPK di bidang bimbingan dan monitoring administrasi peradilan agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoBahaya(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang bimbingan dan monitoring administrasi peradilan agama',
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
        $ut = $this->upsertUt(438, $data);

        $tpList = [
            ['nama' => 'Mereviu draft kriteria dan parameter monitoring dan evaluasi register administrasi perkara', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Mereviu draft kriteria dan parameter monitoring dan evaluasi administrasi keuangan perkara', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Mereviu draft kriteria dan parameter monitoring dan evaluasi pelaporan satker', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Mereviu draft kriteria dan parameter monitoring dan evaluasi implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Mengkoordinir pelaksanaan monitoring dan evaluasi register administrasi perkara', 'satuan' => 'Dokumen', 'jml' => 25, 'jam' => 10],
            ['nama' => 'Mengkoordinir pelaksanaan monitoring dan evaluasi administrasi keuangan perkara', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir pelaksanaan monitoring dan evaluasi pelaporan satker', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir pelaksanaan monitoring dan evaluasi implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir tindak lanjut monitoring dan evaluasi register administrasi perkara', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir tindak lanjut monitoring dan evaluasi register keuagan perkara', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir tindak lanjut monitoring dan evaluasi pelaporan satker', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir tindak lanjut monitoring dan evaluasi implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir Penghargaan Kinerja Satker', 'satuan' => 'Dokumen', 'jml' => 7, 'jam' => 25],
            ['nama' => 'Mereviu draft dokumen Standar Operating Procedure (SOP) Subdit Bimbingan dan Monitoring', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 25],
            ['nama' => 'Mengkoordinir Penyiapan Bahan Bimbingan Teknis Administrasi Perkara', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Mengkoordinir Pelaksanaan Bimbingan Teknis Administrasi Perkara', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Mengkoordinir Penyelesaian dan Penerbitan NSPK Terkait Administrasi Perkara', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 50],
            ['nama' => 'Mengkoordinir layanan bimbingan dan konsultasi penyelesaian permasalahan terkait administrasi dan layanan peradilan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            ['nama' => 'Mengkoordinir Penyajian Data Monitoring Kinerja Satker', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 2],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Reviu Pedoman Penilaian register administrasi perkara', 'Dokumen'],
            ['Sistem Penilaian register administrasi perkara', 'Laporan'],
            ['Reviu Pedoman Penilaian administrasi keuangan perkara', 'Dokumen'],
            ['Sistem Penilaian administrasi keuangan perkara', 'Laporan'],
            ['Reviu Pedoman Penilaian Pelaporan Satker', 'Dokumen'],
            ['Sistem Penilaian Pelaporan Satker', 'Laporan'],
            ['Reviu Pedoman Penilaian Implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'Dokumen'],
            ['Sistem Penilaian Implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'Laporan'],
            ['Rapor Penilaian SIPP', 'Dokumen'],
            ['Hasil Monev administrasi perkara', 'Dokumen'],
            ['Hasil Monev administrasi keuangan perkara', 'Dokumen'],
            ['Hasil Monev pelaporan satker', 'Dokumen'],
            ['Hasil Monev implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'Dokumen'],
            ['Laporan Tindak Lanjut Hasil Monev administrasi perkara', 'Laporan'],
            ['Laporan Tindak Lanjut Hasil Monev administrasi keuangan perkara', 'Laporan'],
            ['Laporan Tindak Lanjut Hasil Monev pelaporan satker', 'Laporan'],
            ['Laporan Tindak Lanjut Hasil Monev implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'Laporan'],
            ['Daftar Penghargaan Kinerja Satker dan Penerbitan Sertifikat Piagam Penghargaan', 'Dokumen'],
            ['Dokumen SOP Subdit Bimbingan dan Monitoring terupdate', 'Dokumen'],
            ['Bahan Materi Bimtek', 'Dokumen'],
            ['Laporan Pelaksanaan Bimbingan Teknis Administrasi Perkara', 'Laporan'],
            ['Reviu Pedoman dan Standard terkait Implementasi Administrasi Perkara', 'Dokumen'],
            ['Laporan bimbingan dan konsultasi', 'Laporan'],
            ['Data Kinerja Satker', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Database SIPP hasil sinkronisasi terkini', 'tp' => [1]],
            ['nama' => 'Mapping struktur database register SIPP', 'tp' => [1]],
            ['nama' => 'Database E-Keuangan hasil validasi terkini', 'tp' => [2]],
            ['nama' => 'Mapping struktur database E-Keuangan', 'tp' => [2]],
            ['nama' => 'Database Kinsatker hasil validasi terkini', 'tp' => [3]],
            ['nama' => 'Mapping struktur database Kinsatker', 'tp' => [3]],
            ['nama' => 'Database Kinsatker hasil validasi terkini', 'tp' => [4]],
            ['nama' => 'Mapping struktur database Kinsatker', 'tp' => [4]],
            ['nama' => 'Database SIPP hasil sinkronisasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [5]],
            ['nama' => 'Database E-Keuangan hasil validasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [6]],
            ['nama' => 'Database Kinsatker hasil validasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [7, 8]],
            ['nama' => 'Rekapitulasi hasil monitoring dan evaluasi register administrasi perkara', 'tp' => [9]],
            ['nama' => 'Rekapitulasi hasil monitoring dan evaluasi register keuangan perkara', 'tp' => [10]],
            ['nama' => 'Rekapitulasi hasil monitoring dan evaluasi pelaporan Kinsatker', 'tp' => [11]],
            ['nama' => 'Rekapitulasi hasil monitoring dan evaluasi implementasi kebijakan Dirjen terkait administrasi, pelayanan, dan sarpras peradilan', 'tp' => [12]],
            ['nama' => 'Rekapitulasi hasil kinerja satuan kerja', 'tp' => [13]],
            ['nama' => 'SOP Eksisting', 'tp' => [14]],
            ['nama' => 'Rekapitulasi hasil kinerja satuan kerja', 'tp' => [15]],
            ['nama' => 'Daftar Inventarisasi Masalah dari seluruh satuan kerja', 'tp' => [15]],
            ['nama' => 'Kebijakan atau Sistem terkini', 'tp' => [15]],
            ['nama' => 'Jadwal, tempat, ruang, dan waktu pelaksanaan Bimbingan Teknis', 'tp' => [16]],
            ['nama' => 'Regulasi terkait Administrasi Perkara', 'tp' => [17]],
            ['nama' => 'Daftar Inventarisasi Masalah dari seluruh satuan kerja', 'tp' => [18]],
            ['nama' => 'Jadwal, tempat, ruang, dan waktu pelaksanaan Bimbingan dan Konsultasi', 'tp' => [18]],
            ['nama' => 'Database SIPP hasil sinkronisasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [19]],
            ['nama' => 'Database E-Keuangan hasil validasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [19]],
            ['nama' => 'Database Kinsatker hasil validasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [19]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [20]],
            ['nama' => 'SOP & Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Bimbingan dan Monitoring', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Bimbingan dan Monitoring', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Bimbingan dan Monitoring',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Bimbingan dan Monitoring',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP & Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 2. PRANATA KOMPUTER AHLI MUDA (ID 439)
    // ==========================================
    private function seedJab439(): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Bimbingan Dan Monitoring',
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
        $ut = $this->upsertUt(439, $data);

        $tpList = [
            ['nama' => 'Melakukan pengukuran performa teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Menyusun rencana pembiayaan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun strategi operasional rencana teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengelola kebutuhan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Menyusun portofolio layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Mengelola portofolio layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Mengelola penyedia jasa atau barang untuk layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Mengelola kapasitas layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun perencanaan transisi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Mengelola perubahan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Mengelola aset dan konfigurasi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Mengelola pengetahuan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan validasi, pengujian, dan evaluasi layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Mengelola rilis dan deployment layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Mengelola event kegiatan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengelola insiden kegiatan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun rekomendasi persetujuan arsitektur data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun rencana kegiatan layanan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan supervisi terhadap organisasi dan staf pengelola data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan evaluasi pelaksanaan pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun bahan sosialisasi tentang pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan sosialisasi tentang pengelolaan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun model data instansi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan analisis model data instansi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun arsitektur teknologi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan perancangan data model', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan perancangan business intelligence', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan analisis kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun prosedur pengujian rancangan layanan akses data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan perancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan evaluasi hasil pengujian rancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun prosedur pengujian validasi kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun rencana backup dan pemulihan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun kebutuhan teknologi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan implementasi data mining', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun kebutuhan atau standar keamanan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Menyusun definisi kontrol atau prosedur keamanan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
            ['nama' => 'Melakukan analisis perilaku akses pengguna', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan analisis awal untuk kebutuhan audit teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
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
            ['nama' => 'melakukan evaluasi proposal teknis penyedia barang atau jasa infrastruktur teknologi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'menyusun rencana pemeliharaan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'melakukan analisis permasalahan dari hasil pemantauan (monitoring) kinerja infrastruktur', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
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
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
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
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Rencana Pedoman Kerja untuk Penyusunan program kerja', 'tp' => [], 'semua' => true],
            ['nama' => 'POK untuk Penjadualan kegiatan dan penyusunan rencana kerja', 'tp' => [], 'semua' => true],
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
    // 3. KEPALA SEKSI BIMBINGAN I (ID 440, DJA.3.02.01)
    // ==========================================
    private function seedJab440(): void
    {
        $this->seedKasiBimbinganHelper(
            440,
            'DJA.3.02.01',
            'Wilayah I (Pulau Jawa dan Sumatera)',
            'Wilayah I'
        );
    }

    // ==========================================
    // 4. KEPALA SEKSI BIMBINGAN II (ID 444, DJA.3.02.02)
    // ==========================================
    private function seedJab444(): void
    {
        $this->seedKasiBimbinganHelper(
            444,
            'DJA.3.02.02',
            'Wilayah II (Diluar Pulau Jawa dan Sumatera)',
            'Wilayah II'
        );
    }

    private function seedKasiBimbinganHelper(int $jabId, string $kodeJab, string $wilayahDesc, string $wilayahShort): void
    {
        $data = [
            'kode_jabatan' => $kodeJab,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Bimbingan Dan Monitoring',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => "Memimpin dan membimbing satuan kerja peradilan agama $wilayahDesc dalam penanganan masalah di bidang administrasi peradilan sesuai dengan data hasil monitoring dan evaluasi.",
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'],
            'tanggung_jawab' => [
                "Menjamin terlaksananya tugas di bidang bimbingan administrasi peradilan $wilayahShort",
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang bimbingan dan monitoring administrasi peradilan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                "Mengendalikan pelaksanaan tugas dan tanggung jawab Seksi Bimbingan $wilayahShort",
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen dan antar instansi terkait',
                "Melaksanakan kegiatan program dan anggaran pada Seksi Bimbingan $wilayahShort",
                'Meminta data dan informasi untuk bahan penyusunan NSPK di bidang bimbingan dan monitoring administrasi peradilan agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Bimon, Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoBahaya(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang bimbingan dan monitoring administrasi peradilan agama',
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
        $ut = $this->upsertUt($jabId, $data);

        $tpList = [
            ['nama' => 'Menyiapkan bahan draft dokumen Standar Operating Procedure (SOP) Subdit Bimbingan dan Monitoring', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 25],
            ['nama' => "Menyiapkan Bahan Bimbingan Teknis Administrasi Perkara bagi satuan kerja $wilayahShort", 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 150],
            ['nama' => "Melaksanakan Bimbingan Teknis Administrasi Perkara bagi satuan kerja $wilayahShort", 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 100],
            ['nama' => 'Menyiapkan bahan Penyelesaian dan Penerbitan NSPK Terkait Administrasi Perkara', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => "Menyiapkan bahan layanan bimbingan dan konsultasi penyelesaian permasalahan terkait administrasi dan layanan peradilan bagi satuan kerja $wilayahShort", 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Dokumen SOP Subdit Bimbingan dan Monitoring terupdate', 'Dokumen'],
            ['Bahan Materi Bimtek', 'Dokumen'],
            ['Laporan Pelaksanaan Bimbingan Teknis Administrasi Perkara', 'Laporan'],
            ['Reviu Pedoman dan Standard terkait Implementasi Administrasi Perkara', 'Dokumen'],
            ['Laporan bimbingan dan konsultasi', 'Laporan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'SOP Eksisting', 'tp' => [1]],
            ['nama' => "Rekapitulasi hasil kinerja satuan kerja $wilayahShort", 'tp' => [2]],
            ['nama' => "Daftar Inventarisasi Masalah dari seluruh satuan kerja $wilayahShort", 'tp' => [2]],
            ['nama' => 'Kebijakan atau Sistem terkini', 'tp' => [2]],
            ['nama' => "Jadwal, tempat, ruang, dan waktu pelaksanaan Bimbingan Teknis bagi satuan kerja $wilayahShort", 'tp' => [3]],
            ['nama' => 'Regulasi terkait Administrasi Perkara', 'tp' => [4]],
            ['nama' => "Daftar Inventarisasi Masalah dari seluruh satuan kerja $wilayahShort", 'tp' => [5]],
            ['nama' => 'Jadwal, tempat, ruang, dan waktu pelaksanaan Bimbingan dan Konsultasi', 'tp' => [5]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [6]],
            ['nama' => 'SOP & Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Bimbingan dan Monitoring', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Bimbingan dan Monitoring', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Bimbingan dan Monitoring',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Bimbingan dan Monitoring',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP & Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 5. KEPALA SEKSI MONITORING DAN EVALUASI (ID 448, DJA.3.02.03)
    // ==========================================
    private function seedJab448(): void
    {
        $data = [
            'kode_jabatan' => 'DJA.3.02.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Bimbingan Dan Monitoring',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan penyiapan bahan pelaksanaan monitoring dan penyusunan evaluasi administrasi peradilan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'],
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang monitoring dan evaluasi administrasi peradilan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang monitoring dan evaluasi administrasi peradilan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Seksi Monitoring dan Evaluasi',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen dan antar instansi terkait',
                'Memastikan kegiatan program dan anggaran pada Seksi Monitoring dan Evaluasi.',
                'Meminta data dan informasi untuk bahan penyusunan NSPK di bidang bimbingan dan monitoring administrasi peradilan agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Bimon, Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisikoBahaya(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang bimbingan dan monitoring administrasi peradilan agama',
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
        $ut = $this->upsertUt(448, $data);

        $tpList = [
            ['nama' => 'Menyiapkan bahan draft kriteria dan parameter monitoring dan evaluasi register administrasi perkara', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Menyiapkan bahan draft kriteria dan parameter monitoring dan evaluasi administrasi keuangan perkara', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Menyiapkan bahan draft kriteria dan parameter monitoring dan evaluasi pelaporan satker', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Menyiapkan bahan draft kriteria dan parameter monitoring dan evaluasi implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Melaksanakan monitoring dan evaluasi register administrasi perkara', 'satuan' => 'Dokumen', 'jml' => 25, 'jam' => 10],
            ['nama' => 'Melaksanakan monitoring dan evaluasi administrasi keuangan perkara', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan monitoring dan evaluasi pelaporan satker', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan monitoring dan evaluasi implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menindaklanjuti hasil monitoring dan evaluasi register administrasi perkara', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menindaklanjuti hasil monitoring dan evaluasi register keuagan perkara', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menindaklanjuti hasil monitoring dan evaluasi pelaporan satker', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menindaklanjuti hasil monitoring dan evaluasi implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyiapkan bahan Penghargaan Kinerja Satker', 'satuan' => 'Dokumen', 'jml' => 7, 'jam' => 25],
            ['nama' => 'Menyiapkan bahan draft dokumen Standar Operating Procedure (SOP) Subdit Bimbingan dan Monitoring', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 25],
            ['nama' => 'Menyiapkan bahan Penyelesaian dan Penerbitan NSPK Terkait Administrasi Perkara', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Menyiapkan bahan Penyajian Data Monitoring Kinerja Satker', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 2],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
            ['Reviu Pedoman Penilaian register administrasi perkara', 'Dokumen'],
            ['Sistem Penilaian register administrasi perkara', 'Laporan'],
            ['Reviu Pedoman Penilaian administrasi keuangan perkara', 'Dokumen'],
            ['Sistem Penilaian administrasi keuangan perkara', 'Laporan'],
            ['Reviu Pedoman Penilaian Pelaporan Satker', 'Dokumen'],
            ['Sistem Penilaian Pelaporan Satker', 'Laporan'],
            ['Reviu Pedoman Penilaian Implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'Dokumen'],
            ['Sistem Penilaian Implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'Laporan'],
            ['Rapor Penilaian SIPP', 'Dokumen'],
            ['Hasil Monev administrasi perkara', 'Dokumen'],
            ['Hasil Monev administrasi keuangan perkara', 'Dokumen'],
            ['Hasil Monev pelaporan satker', 'Dokumen'],
            ['Hasil Monev implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'Dokumen'],
            ['Laporan Tindak Lanjut Hasil Monev administrasi perkara', 'Laporan'],
            ['Laporan Tindak Lanjut Hasil Monev administrasi keuangan perkara', 'Laporan'],
            ['Laporan Tindak Lanjut Hasil Monev pelaporan satker', 'Laporan'],
            ['Laporan Tindak Lanjut Hasil Monev implementasi kebijakan dirjen terkait administrasi, pelayanan dan sarpras peradilan', 'Laporan'],
            ['Daftar Penghargaan Kinerja Satker dan Penerbitan Sertifikat Piagam Penghargaan', 'Dokumen'],
            ['Dokumen SOP Subdit Bimbingan dan Monitoring terupdate', 'Dokumen'],
            ['Reviu Pedoman dan Standard terkait Implementasi Administrasi Perkara', 'Dokumen'],
            ['Data Kinerja Satker', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Database SIPP hasil sinkronisasi terkini', 'tp' => [1]],
            ['nama' => 'Mapping struktur database register SIPP', 'tp' => [1]],
            ['nama' => 'Database E-Keuangan hasil validasi terkini', 'tp' => [2]],
            ['nama' => 'Mapping struktur database E-Keuangan', 'tp' => [2]],
            ['nama' => 'Database Kinsatker hasil validasi terkini', 'tp' => [3]],
            ['nama' => 'Mapping struktur database Kinsatker', 'tp' => [3]],
            ['nama' => 'Database Kinsatker hasil validasi terkini', 'tp' => [4]],
            ['nama' => 'Mapping struktur database Kinsatker', 'tp' => [4]],
            ['nama' => 'Database SIPP hasil sinkronisasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [5]],
            ['nama' => 'Database E-Keuangan hasil validasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [6]],
            ['nama' => 'Database Kinsatker hasil validasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [7, 8]],
            ['nama' => 'Rekapitulasi hasil monitoring dan evaluasi register administrasi perkara', 'tp' => [9]],
            ['nama' => 'Rekapitulasi hasil monitoring dan evaluasi register keuangan perkara', 'tp' => [10]],
            ['nama' => 'Rekapitulasi hasil monitoring dan evaluasi pelaporan Kinsatker', 'tp' => [11]],
            ['nama' => 'Rekapitulasi hasil monitoring dan evaluasi implementasi kebijakan Dirjen terkait administrasi, pelayanan, dan sarpras peradilan', 'tp' => [12]],
            ['nama' => 'Rekapitulasi hasil kinerja satuan kerja', 'tp' => [13]],
            ['nama' => 'SOP Eksisting', 'tp' => [14]],
            ['nama' => 'Regulasi terkait Administrasi Perkara', 'tp' => [15]],
            ['nama' => 'Database SIPP hasil sinkronisasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [16]],
            ['nama' => 'Database E-Keuangan hasil validasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [16]],
            ['nama' => 'Database Kinsatker hasil validasi terkini seluruh satuan kerja Pengadilan Agama', 'tp' => [16]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [17]],
            ['nama' => 'SOP & Peraturan yang berlaku', 'tp' => [], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Bimbingan dan Monitoring', 'tp' => [], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Bimbingan dan Monitoring', 'tp' => [], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Bimbingan dan Monitoring',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Bimbingan dan Monitoring',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP & Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pkList, $tpMap);
    }

    // ==========================================
    // 6. PRANATA KOMPUTER AHLI PERTAMA (IDs 441, 445, 449)
    // ==========================================
    private function seedPranataKomputerAhliPertama(int $jabId, string $atasanLangsung): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Bimbingan Dan Monitoring',
            'pengawas' => $atasanLangsung,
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
        $ut = $this->upsertUt($jabId, $data);

        $tpList = [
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
        $tpMap = $this->saveTps($ut->id, $tpList);

        $hkList = [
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
        $this->saveHk($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Rencana Pedoman Kerja untuk Penyusunan program kerja', 'tp' => [], 'semua' => true],
            ['nama' => 'POK untuk Penjadualan kegiatan dan penyusunan rencana kerja', 'tp' => [], 'semua' => true],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => [], 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [], 'semua' => true],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [], 'semua' => true],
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
    // 7. PENATA LAYANAN OPERASIONAL (IDs 442, 446, 450)
    // ==========================================
    private function seedPenataLayanan(int $jabId, string $atasanLangsung): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Bimbingan Dan Monitoring',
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
            ['nama' => 'Membantu penyusunan laporan kegiatan rutin dan insidental unit kerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menginput, memperbaharui dan mengolah data operasional pemerintahan melalui aplikasi atau sistem informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun rekapitulasi data kegiatan untuk bahan monitoring dan evaluasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Memberikan layanan administrasi kepada pegawai sesuai SOP unit kerja', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Membantu penanganan permohonan informasi, pengaduan atau konsultasi', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyampaikan informasi kegiatan/layanan secara tepat dan benar', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Membantu persiapan dan pelaksanaan rapat, pertemuan serta acara kedinasan (notulen, daftar hadir, konsumsi, perlengkapan)', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Mendukung kegiatan koordinasi, kunjungan kerja dan agenda resmi lainnya', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Menjaga kebersihan, ketertiban dan keamanan ruang kerja', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun laporan kegiatan harian, mingguan atau bulanan sesuai arahan atasan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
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
    // 8. PENGOLAH DATA DAN INFORMASI (IDs 443, 447, 451)
    // ==========================================
    private function seedPengolahData(int $jabId, string $atasanLangsung): void
    {
        $data = [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Bimbingan Dan Monitoring',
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
}

