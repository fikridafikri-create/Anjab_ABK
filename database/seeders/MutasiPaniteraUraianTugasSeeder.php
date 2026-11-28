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
     * berdasarkan dokumen resmi "MUTASI PANITERA JS - KESELURUHAN" (99 halaman).
     */
    public function run(): void
    {
        DB::transaction(function () {
            // Group A: Sub Direktorat Mutasi Panitera dan Jurusita (ID 347 - 350)
            $this->seedJab347(); // Kasubdit Mutasi Panitera dan Jurusita (DJA.2.02)
            $this->seedJab348(); // Analis SDM Aparatur Ahli Muda
            $this->seedJab349(); // Analis Kebijakan Ahli Muda
            $this->seedJab350(); // Pranata Komputer Ahli Muda

            // Group B: Seksi Mutasi I Panitera dan Jurusita (ID 351 - 356)
            $this->seedJab351(); // Kasi Mutasi I (DJA.2.02.01)
            $this->seedAnalisSdmPertama(352, 'Kepala Seksi Mutasi I');
            $this->seedPrakomPertama(353, 'Kepala Seksi Mutasi I');
            $this->seedAnalisKebijakanPertama(354, 'Kepala Seksi Mutasi I');
            $this->seedPenataLayananMutasiI(355, 'Kepala Seksi Mutasi I');
            $this->seedPengolahDataMutasiI(356, 'Kepala Seksi Mutasi I');

            // Group C: Seksi Mutasi II Panitera dan Jurusita (ID 357 - 362)
            $this->seedJab357(); // Kasi Mutasi II (DJA.2.02.02)
            $this->seedAnalisSdmPertama(358, 'Kepala Seksi Mutasi II');
            $this->seedPrakomPertama(359, 'Kepala Seksi Mutasi II');
            $this->seedAnalisKebijakanPertama(360, 'Kepala Seksi Mutasi II');
            $this->seedPenataLayananMutasiII(361, 'Kepala Seksi Mutasi II');
            $this->seedPengolahDataMutasiII(362, 'Kepala Seksi Mutasi II');

            // Group D: Seksi Tata Naskah Mutasi Panitera dan Jurusita (ID 363 - 368)
            $this->seedJab363(); // Kasi Tata Naskah (DJA.2.02.03)
            $this->seedAnalisSdmPertama(364, 'Kepala Seksi Tata Naskah');
            $this->seedPrakomPertama(365, 'Kepala Seksi Tata Naskah');
            $this->seedJab366(); // Arsiparis Ahli Pertama
            $this->seedPenataLayananMutasiII(367, 'Kepala Seksi Tata Naskah');
            $this->seedPengolahDataMutasiII(368, 'Kepala Seksi Tata Naskah');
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

    // ==========================================
    // 1. KEPALA SUB DIREKTORAT MUTASI PANITERA DAN JURUSITA (ID 347) - Hal 3-7
    // ==========================================
    private function seedJab347(): void
    {
        $ut = $this->upsertUt(347, [
            'kode_jabatan' => 'DJA.2.02',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan perumusan kebijakan, standar, norma, kriteria dan prosedur, dan bimbingan teknis serta penyiapan pengusulan pengadaan, promosi dan mutasi Panitera, Panitera Muda, Panitera Pengganti dan Jurusita',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKA atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun'],
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang administrasi layanan kepegawaian tenaga Kepaniteraan dan Kejurusitaan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang administrasi layanan kepegawaian tenaga Kepaniteraan dan Kejurusitaan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Sub Direktorat Mutasi Panitera dan Jurusita',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penyusunan NSPK di bidang administrasi kepegawaian bagi tenaga Kepaniteraan dan Kejurusitaandi Lingkungan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag,', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan', 'dalam_hal' => 'Dalam rangka koordinasi'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang administrasi layanan kepegawaian tenaga Kepaniteraan dan Kejurusitaan',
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Mereviu draft NSPK di bidang mutasi kepegawaian bagi tenaga Kepaniteraan', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 50],
            ['nama' => 'Mengkoordinir pelaksanaan bimbingan teknis dan pengukuran kepuasan layanan mutasi kepegawaian tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 15],
            ['nama' => 'Mengkoordinir pelaksanaan Rekrutmen Calon Panitera Pengganti (CPP)', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Mengkoordinir Rapat Tim Baperjakat tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Mengkoordinir pelaksanaan kegiatan penyelesaian administrasi kenaikan pangkat tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 50],
            ['nama' => 'Mengkoordinir pelaksanaan kegiatan penyelesaian administrasi pemberhentian dan pensiun tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir pelaksanaan kegiatan Fit & Proper Test Panitera Pengadilan Tk. Banding', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 25],
            ['nama' => 'Mengkoordinir pelaksanaan kegiatan penyelesaian administrasi izin keluar negeri tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir pelaksanaan kegiatan penyelesaian administrasi Cuti di Luar Tanggungan Negara (CLTN) tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir pelaksanaan kegiatan penyelesaian administrasi Izin Jurusita Pengganti', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir pelaksanaan kegiatan penyelesaian pengaduan tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Mengkoordinir pelaksanaan kegiatan penyelesaian tindaklanjut rekomendasi Hukuman Disiplin tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ]);

        $this->saveHk($ut->id, [
            ['NSPK', 'Dokumen'],
            ['Laporan Bimbingan Teknis', 'Laporan'],
            ['Laporan Survei Kepuasan Layanan Administrasi', 'Laporan'],
            ['Laporan Pelaksanaan Rekrutmen CPP', 'Laporan'],
            ['Bahan Baperjakat tenaga Kepaniteraan dan Kejurusitaan', 'Dokumen'],
            ['Hasil Baperjakat tenaga Kepaniteraan dan Kejurusitaan', 'Dokumen'],
            ['Konsep SK Hasil Baperjakat tenaga Kepaniteraan dan Kejurusitaan', 'Dokumen'],
            ['Laporan Penyelesaian Kenaikan Pangkat tenaga Kepaniteraan dan Kejurusitaan', 'Laporan'],
            ['Konsep SK Kenaikan Pangkat tenaga Kepaniteraan dan Kejurusitaan', 'Dokumen'],
            ['Laporan Penyelesaian Pemberhentian & Pensiun tenaga Kepaniteraan dan Kejurusitaan', 'Laporan'],
            ['Laporan Pelaksanaan Kegiatan Fit & Proper Test', 'Laporan'],
            ['Laporan kegiatan penyelesaian administrasi izin keluar negeri tenaga Kepaniteraan dan Kejurusitaan', 'Laporan'],
            ['Konsep surat izin keluar negeri', 'Dokumen'],
            ['Laporan kegiatan penyelesaian administrasi CLTN tenaga Kepaniteraan dan Kejurusitaan', 'Laporan'],
            ['Konsep surat izin CLTN', 'Dokumen'],
            ['Laporan kegiatan penyelesaian administrasi Izin Jurusita', 'Laporan'],
            ['Konsep surat izin Jurusita Pengganti', 'Dokumen'],
            ['Laporan penyelesaian pengaduan tenaga Kepaniteraan', 'Laporan'],
            ['Konsep surat permintaan klarifikasi pengaduan', 'Dokumen'],
            ['Laporan penyelesaian tindaklanjut rekomendasi hukuman disiplin tenaga Kepaniteraan dan Kejurusitaan', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [1]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [2]],
            ['nama' => 'Hasil survei layanan kepuasan administrasi kepegawaian tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [2]],
            ['nama' => 'Data kebutuhan panitera pengganti', 'tp' => [3]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [4]],
            ['nama' => 'Data kebutuhan tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [4]],
            ['nama' => 'Data profilling dan rekomendasi Badan Pengawasan', 'tp' => [4]],
            ['nama' => 'Data kontrol kenaikan pangkat tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [5]],
            ['nama' => 'Regulasi administrasi kenaikan pangkat PNS', 'tp' => [5]],
            ['nama' => 'Data kontrol pemberhantian dan pensiun tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [6]],
            ['nama' => 'Regulasi administrasi pemberhantian dan pensiun PNS', 'tp' => [6]],
            ['nama' => 'Data kebutuhan Panitera Pengadilan Tk. Banding', 'tp' => [7]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan', 'tp' => [7]],
            ['nama' => 'Data kontrol administrasi izin keluar negeri tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [8]],
            ['nama' => 'Regulasi administrasi cuti PNS', 'tp' => [8]],
            ['nama' => 'Data kontrol administrasi CLTN tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [9]],
            ['nama' => 'Regulasi administrasi cuti PNS', 'tp' => [9]],
            ['nama' => 'Data kontrol administrasi izin Jurusita Pengganti', 'tp' => [10]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kejurusitaan', 'tp' => [10]],
            ['nama' => 'Data pengaduan tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [11]],
            ['nama' => 'Regulasi disiplin dan kode etik tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [11]],
            ['nama' => 'Surat Rekomendasi Badan Pengawasan tentang Hukuman Disiplin tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [12]],
            ['nama' => 'Regulasi disiplin dan kode etik tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [12]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [13]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 13), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Mutasi Panitera dan Jurusita', 'tp' => range(1, 13), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Mutasi Panitera dan Jurusita', 'tp' => range(1, 13), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 13), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Mutasi Panitera dan Jurusita',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Mutasi Panitera dan Jurusita',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }
    // ==========================================
    // 2. ANALIS SUMBER DAYA MANUSIA APARATUR AHLI MUDA (ID 348) - Hal 8-10
    // ==========================================
    private function seedJab348(): void
    {
        $ut = $this->upsertUt(348, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan analisis, pengumpulan, pengolahan, dan penyajian data serta informasi sumber daya manusia aparatur sebagai bahan perencanaan, pengembangan, evaluasi, dan kompilasi rekomendasi pengelolaan ASN sesuai ketentuan yang berlaku guna mendukung efektivitas manajemen ASN pada Direktorat Jenderal Badan Peradilan Agama.',
            'pendidikan_formal' => 'Minimal S-1/D-IV bidang Manajemen SDM, Administrasi Negara/Publik, Manajemen, Psikologi, Hukum, atau bidang lain yang relevan',
            'pendidikan_pelatihan' => ['-'],
            'pengalaman_kerja' => ['Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama); Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan); Memiliki pengalaman dalam pelaksanaan tugas dibidang Kepegawaian paling singkat 2 (dua) tahun (bagi perpindahan jabatan)'],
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menganalisis proses penyusunan kebutuhan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun analisis jabatan/analisis beban kerja/rencana redistribusi pegawai/proyeksi kebutuhan pegawai lima tahun dan peta jabatan ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 12],
            ['nama' => 'Menganalisis proses pengadaan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun instrumen/perangkat seleksi pengadaan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menganalisis proses pangkat dan jabatan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Merancang dan mengembangkan instrumen, materi dan validasi uji kompetensi pengisian jabatan ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menganalisis proses pengembangan karier ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis proses penyusunan pola karier ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Mengevaluasi pelaksanaan promosi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menganalisis proses mutasi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menganalisis proses penugasan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengelola sistem informasi manajemen karier ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menganalisis perangkat/instrumen pengembangan kompetensi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menyusun dan memvalidasi instrumen uji/sertifikasi kompetensi ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menganalisis kebutuhan pelatihan ASN', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Mengevaluasi pelaksanaan pelatihan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun rencana pengembangan individu pegawai (individual development plan)', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun peta strategi (strategy map) unit kerja/organisasi/instansi pemerintah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengelola kinerja pegawai', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun instrumen pelaksanaan pengukuran kinerja pegawai', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun dokumen penilaian Sasaran Kinerja Pegawai (SKP)', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis pelaksanaan pendistribusian predikat penilaian kinerja pada unit kerja/organisasi/instansi pemerintah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis tindak lanjut pengelolaan hasil laporan penilaian kinerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Merancang instrumen dan materi uji untuk perbaikan/evaluasi kinerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Membuat catatan/record kinerja pegawai', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis proses manajemen kinerja ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun indikator kinerja utama (key performance indicator) dan kompetensi dalam penilaian kinerja ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis proses disiplin ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Merumuskan rekomendasi penghargaan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis sistem penggajian, tunjangan dan fasilitas ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis proses pemberhentian ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis proses Jaminan Pensiun dan Jaminan Hari Tua ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis proses perlindungan ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis proses cuti ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengelola sistem informasi ASN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengelola pelaksanaan manajemen SDM aparatur strategik berberbasis kompetensi atau talenta/reformasi birokrasi/zona integritas', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mendiagnosis struktur/kelembagaan/tatalaksana/proses bisnis yang efektif untuk instansi pemerintah', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis dan menyusun rekomendasi peran, fungsi, kewenangan dan mekanisme kerja kelembagaan ASN dan/atau lembaga pengelola kepegawaian dengan unit kerja dalam penguatan efektivitas organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis proses penyusunan kebijakan/regulasi Bidang SDM Aparatur', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun panduan/naskah akademik kebijakan/regulasi bidang SDM aparatur', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melaksanakan asistensi dan konsultasi pengelolaan sistem kepegawaian ASN/SDM aparatur', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
        ]);

        $this->saveHk($ut->id, [
            ['Dokumen analisis proses penyusunan kebutuhan ASN.', 'Dokumen'],
            ['Dokumen analisis jabatan, analisis beban kerja, peta jabatan, dan proyeksi kebutuhan pegawai 5 tahun.', 'Dokumen'],
            ['Dokumen rencana redistribusi pegawai', 'Dokumen'],
            ['Dokumen analisis proses pengadaan atau rekrutmen ASN', 'Dokumen'],
            ['Dokumen analisis proses pengembangan karier (pola karier, promosi, mutasi)', 'Dokumen'],
            ['Dokumen Penilaian Kinerja & Kesejahteraan', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Data statistik terkait', 'tp' => [1, 2]],
            ['nama' => 'Hasil kajian/analisis terkait', 'tp' => [2, 3, 6]],
            ['nama' => 'Data capaian kinerja periode sebelumnya', 'tp' => [3]],
            ['nama' => 'Dokumen perencanaan periode sebelumnya', 'tp' => [3]],
            ['nama' => 'Dokumen perencanaan Mahkamah Agung RI', 'tp' => [3]],
            ['nama' => 'Dokumen pemantauan pelaksanaan rencana kerja', 'tp' => [4, 5, 6]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 41), 'semua' => true],
            ['nama' => 'SOP serta Peraturan yang berlaku', 'tp' => range(1, 41), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'DIPA dan POK',
            'Dokumen Perencanaan terdahulu (Renja, Renstra, dll)',
            'Dokumen Perencanaan Mahkamah Agung RI',
            'SOP serta Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // ==========================================
    // 3. ANALIS KEBIJAKAN AHLI MUDA (ID 349) - Hal 11-13
    // ==========================================
    private function seedJab349(): void
    {
        $ut = $this->upsertUt(349, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan analisis kebijakan melalui identifikasi isu strategis, pengumpulan dan pengolahan data, penyusunan kajian kebijakan, analisis alternatif kebijakan, evaluasi implementasi kebijakan, serta penyusunan rekomendasi kebijakan sebagai bahan pengambilan keputusan pimpinan dalam rangka peningkatan kualitas penyelenggaraan tugas dan fungsi organisasi.',
            'pendidikan_formal' => 'Minimal S-1/D-IV sesuai ketentuan jabatan bidang Administrasi Negara/Publik, Kebijakan Publik, Manajemen, Hukum, Ilmu Pemerintahan, Sosial, Ekonomi, atau bidang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait; Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Pengalaman pada bidang analisis kebijakan sesuai persyaratan jabatan'],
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Mengidentifikasi dan merumuskan isu kebijakan di bidang organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengumpulkan data dan informasi terkait kelembagaan, tata laksana, proses bisnis, dan kebijakan organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menginventarisasi peraturan perundang-undangan dan kebijakan yang berkaitan dengan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Mengolah dan memvalidasi data sebagai bahan analisis kebijakan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan analisis permasalahan organisasi dan tata laksana berdasarkan data dan informasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan analisis struktur organisasi, tugas dan fungsi unit kerja', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Melakukan analisis proses bisnis dan tata laksana organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan analisis jabatan dan analisis beban kerja sesuai kebutuhan organisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun alternatif kebijakan berdasarkan hasil analisis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun rekomendasi kebijakan di bidang organisasi dan tata laksana', 'satuan' => 'Naskah', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Menyiapkan bahan penyusunan dan penyempurnaan kebijakan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Melakukan koordinasi dan konsultasi dengan unit kerja terkait dalam pelaksanaan analisis kebijakan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan pengkajian terhadap usulan perubahan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan pemantauan pelaksanaan kebijakan organisasi dan tata laksana', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan evaluasi terhadap pelaksanaan kebijakan organisasi dan tata laksana', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi dampak dan permasalahan yang timbul dari implementasi kebijakan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun bahan perbaikan dan penyempurnaan kebijakan berdasarkan hasil evaluasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Menyusun bahan paparan, matriks, telaahan, dan bahan rapat terkait kebijakan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'Memberikan rekomendasi dan masukan teknis dalam pembahasan permasalahan organisasi dan tata laksana', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun laporan pelaksanaan analisis dan rekomendasi kebijakan', 'satuan' => 'Laporan', 'jml' => 6, 'jam' => 15],
        ]);

        $this->saveHk($ut->id, [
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
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Kebijakan pemerintah', 'tp' => [1, 2, 4]],
            ['nama' => 'Kebijakan internal organisasi', 'tp' => [11, 15, 17]],
            ['nama' => 'Struktur organisasi', 'tp' => [2, 6]],
            ['nama' => 'Tugas dan fungsi unit kerja', 'tp' => [7, 14]],
            ['nama' => 'Data kepegawaian, Jabatan, data beban kerja', 'tp' => [8, 9]],
            ['nama' => 'Hasil monitoring dan evaluasi', 'tp' => [15, 17, 18, 20]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 20), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Instrumen analisis kebijakan',
            'Aplikasi pengolah dokumen',
            'Peraturan tentang SOTK instansi',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // ==========================================
    // 4. PRANATA KOMPUTER AHLI MUDA (ID 350) - Hal 14-20
    // ==========================================
    private function seedJab350(): void
    {
        $ut = $this->upsertUt(350, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan analisis, pengembangan, pengelolaan, integrasi, pemeliharaan, pengamanan, dan evaluasi sistem informasi serta data tenaga teknis Peradilan Agama dalam rangka mendukung penyediaan data dan informasi yang akurat, terintegrasi, aman, dan berkualitas sebagai bahan evaluasi dan pengambilan keputusan',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) Sistem Informasi, Teknologi Informasi, Teknik Elektro, Teknik Informatika, Manajemen Informatika',
            'pendidikan_pelatihan' => ['-'],
            'pengalaman_kerja' => ['Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama); Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan); Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun'],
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
        ]);

        $tps = [
            ['nama' => 'melakukan pengukuran performa teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun rencana pembiayaan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
            ['nama' => 'menyusun strategi operasional rencana teknologi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 10],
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
            ['nama' => 'mengelola rilis dan deployment layanan teknologi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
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
            ['nama' => 'menyusun prosedur pengujian validasi kebutuhan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun rencana backup dan pemulihan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'menyusun kebutuhan teknologi data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'melakukan implementasi data mining', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'menyusun kebutuhan atau standar keamanan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'menyusun definisi kontrol atau prosedur keamanan data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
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
            ['dokumen rekomendasi persetujuan arsitektur data', 'Laporan'],
            ['proposal kegiatan layanan pengelolaan data', 'Dokumen'],
            ['surat tugas dan laporan supervisi terhadap organisasi dan staf pengelola data', 'Laporan'],
            ['dokumen hasil evaluasi pelaksanaan pengelolaan data', 'Laporan'],
            ['kumpulan bahan sosialisasi tentang pengelolaan data', 'Laporan'],
            ['laporan pelaksanaan sosialisasi tentang pengelolaan data', 'Laporan'],
            ['dokumen model data instansi', 'Dokumen'],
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
            ['dokumen hasil pemeriksaan kepatuhan terhadap kebijakan keamanan jaringan', 'Laporan'],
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
            ['dokumen algoritma program', 'Laporan'],
            ['dokumen rule validasi pada program aplikasi sistem informasi', 'Dokumen'],
            ['dokumen skenario uji coba sistem informasi', 'Laporan'],
            ['laporan hasil pemeriksaan dan analisis hasil uji coba sistem informasi', 'Laporan'],
            ['laporan pemantauan kinerja aplikasi sistem informasi di lingkungan', 'Laporan'],
            ['proposal rencana studi kelayakan pengolahan data', 'Laporan'],
            ['dokumen hasil studi kelayakan pengolahan data', 'Dokumen'],
            ['dokumen prosedur pengolahan data', 'Laporan'],
            ['buku petunjuk teknis pelaksanaan pengolahan data', 'Laporan'],
            ['laporan hasil pemantauan pengolahan data', 'Laporan'],
            ['dokumen hasil evaluasi pengolahan data', 'Laporan'],
            ['dokumen hasil analisis data spasial', 'Dokumen'],
            ['dokumen skenario uji coba program multimedia', 'Dokumen'],
        ];

        $this->saveHk($ut->id, $hks);

        $this->saveBk($ut->id, [
            ['nama' => 'Rencana Pedoman Kerja untuk Penyusunan program kerja', 'tp' => [1, 2]],
            ['nama' => 'POK untuk Penjadualan kegiatan dan penyusunan rencana kerja', 'tp' => [2, 3]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => range(1, 77), 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 77), 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 77), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => range(1, 77), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana', 'tp' => range(1, 77), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam', 'tp' => range(1, 77), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'Disposisi Pimpinan',
            'SOP serta Peraturan yang berlaku',
        ], $tpMap);
    }

    // ==========================================
    // 5. KEPALA SEKSI MUTASI I PANITERA DAN JURUSITA (ID 351) - Hal 22-25
    // ==========================================
    private function seedJab351(): void
    {
        $ut = $this->upsertUt(351, [
            'kode_jabatan' => 'DJA.2.02.01',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan pencatatan, penyiapan, pengarsipan dokumen perumusan kebijakan, standar, norma, kriteria dan presedur, dan bimbingan teknis mutasi Panitera, Panitera Muda, Panitera Pengganti dan Jurusita pada Wilayah I (Pulau Jawa dan Sumatera)',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'],
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang administrasi layanan kepegawaian tenaga Kepaniteraan dan Kejurusitaan Wilayah I',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang administrasi layanan kepegawaian tenaga Kepaniteraan dan Kejurusitaan Wilayah I',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Seksi Mutasi I Panitera dan Jurusita',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen Badilag dan antar instansi terkait',
                'Memastikan pelaksanaan kegiatan program dan anggaran pada Seksi Mutasi I Panitera dan Jurusita.',
                'Meminta data dan informasi untuk bahan penyusunan NSPK di bidang administrasi kepegawaian bagi tenaga Kepaniteraan dan Kejurusitaan di Lingkungan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Tenaga Teknis Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Mutasi Panitera dan Jurusita, Direktorat Pembinaan Tenaga Teknis Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan analisis kebutuhan, beban kerja, pemetaan dan distribusi Panitera dan Jurusita; melakukan verifikasi data dan kelengkapan administrasi mutasi; menganalisis ketentuan terkait mutasi dan penempatan; menyusun bahan telaahan dan rekomendasi; melaksanakan monitoring dan evaluasi; mengelola data dan sistem informasi; serta melakukan koordinasi, supervisi, dan penyusunan laporan pelaksanaan mutasi Panitera dan Jurusita sesuai ketentuan peraturan perundang-undangan.',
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyiapkan bahan draft NSPK di bidang mutasi kepegawaian bagi tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 50],
            ['nama' => 'Melaksanakan bimbingan teknis dan pengukuran kepuasan layanan mutasi kepegawaian tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 15],
            ['nama' => 'Melaksanakan Rekrutmen Calon Panitera Pengganti (CPP)', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Melaksanakan Rapat Tim Baperjakat tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi kenaikan pangkat tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 50],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi pemberhentian dan pensiun tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan kegiatan Fit & Proper Test Panitera Pengadilan Tk. Banding', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 25],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi izin keluar negeri tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi Cuti di Luar Tanggungan Negara (CLTN) tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi Izin Jurusita Pengganti Wilayah I', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan kegiatan penyelesaian pengaduan tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['NSPK', 'Dokumen'],
            ['Laporan Bimbingan Teknis', 'Laporan'],
            ['Laporan Survei Kepuasan Layanan Administrasi Kepegawaian Tenaga Kepaniteraan dan Jurusita', 'Laporan'],
            ['Laporan Pelaksanaan Rekrutmen CPP', 'Laporan'],
            ['Bahan Baperjakat tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'Dokumen'],
            ['Hasil Baperjakat tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'Dokumen'],
            ['Laporan Penyelesaian Kenaikan Pangkat tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'Laporan'],
            ['Laporan Penyelesaian Pemberhentian & Pensiun tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'Laporan'],
            ['Laporan Pelaksanaan Kegiatan Fit & Proper Test', 'Laporan'],
            ['Laporan kegiatan penyelesaian administrasi izin keluar negeri tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'Laporan'],
            ['Konsep surat izin keluar negeri Wilayah I', 'Dokumen'],
            ['Laporan kegiatan penyelesaian administrasi CLTN tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'Laporan'],
            ['Konsep surat izin CLTN Wilayah I', 'Dokumen'],
            ['Laporan kegiatan penyelesaian administrasi Izin Jurusita Pengganti', 'Laporan'],
            ['Konsep surat izin Jurusita Pengganti Wilayah I', 'Dokumen'],
            ['Laporan penyelesaian pengaduan tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'Laporan'],
            ['Konsep surat permintaan klarifikasi pengaduan Wilayah I', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [1]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [2]],
            ['nama' => 'Hasil survei layanan kepuasan administrasi kepegawaian tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [2]],
            ['nama' => 'Data kebutuhan panitera pengganti', 'tp' => [3]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [4]],
            ['nama' => 'Data kebutuhan tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'tp' => [4]],
            ['nama' => 'Data profilling dan rekomendasi Badan Pengawasan', 'tp' => [4]],
            ['nama' => 'Data kontrol kenaikan pangkat tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'tp' => [5]],
            ['nama' => 'Regulasi administrasi kenaikan pangkat PNS', 'tp' => [5]],
            ['nama' => 'Data kontrol pemberhantian dan pensiun tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'tp' => [6]],
            ['nama' => 'Regulasi administrasi pemberhantian dan pensiun PNS', 'tp' => [6]],
            ['nama' => 'Data kebutuhan Panitera Pengadilan Tk. Banding Wilayah I', 'tp' => [7]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan', 'tp' => [7]],
            ['nama' => 'Data kontrol administrasi izin keluar negeri tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'tp' => [8]],
            ['nama' => 'Regulasi administrasi cuti PNS', 'tp' => [8]],
            ['nama' => 'Data kontrol administrasi CLTN tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'tp' => [9]],
            ['nama' => 'Regulasi administrasi cuti PNS', 'tp' => [9]],
            ['nama' => 'Data kontrol administrasi izin Jurusita Pengganti Wilayah I', 'tp' => [10]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kejurusitaan', 'tp' => [10]],
            ['nama' => 'Data pengaduan tenaga Kepaniteraan dan Kejurusitaan Wilayah I', 'tp' => [11]],
            ['nama' => 'Regulasi disiplin dan kode etik tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [11]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [12]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 12), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Mutasi Panitera dan Jurusita', 'tp' => range(1, 12), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Mutasi Panitera dan Jurusita', 'tp' => range(1, 12), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 12), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Mutasi Panitera dan Jurusita',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Mutasi Panitera dan Jurusita',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // ==========================================
    // 6. KEPALA SEKSI MUTASI II PANITERA DAN JURUSITA (ID 357) - Hal 46-49
    // ==========================================
    private function seedJab357(): void
    {
        $ut = $this->upsertUt(357, [
            'kode_jabatan' => 'DJA.2.02.02',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan pencatatan, penyiapan, pengarsipan dokumen perumusan kebijakan, standar, norma, kriteria dan presedur, dan bimbingan teknis mutasi Panitera, Panitera Muda, Panitera Pengganti dan Jurusita pada Wilayah III (selain Pulau Jawa dan Sumatera)',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'],
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang administrasi layanan kepegawaian tenaga Kepaniteraan dan Kejurusitaan Wilayah III',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang administrasi layanan kepegawaian tenaga Kepaniteraan dan Kejurusitaan Wilayah III',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Seksi Mutasi II Panitera dan Jurusita',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen Badilag dan antar instansi terkait',
                'Memastikan pelaksanaan kegiatan program dan anggaran pada Seksi Mutasi II Panitera dan Jurusita.',
                'Meminta data dan informasi untuk bahan penyusunan NSPK di bidang administrasi kepegawaian bagi tenaga Kepaniteraan dan Kejurusitaan di Lingkungan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Tenaga Teknis Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Mutasi Panitera dan Jurusita, Direktorat Pembinaan Tenaga Teknis Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan analisis kebutuhan, beban kerja, pemetaan dan distribusi Panitera dan Jurusita; melakukan verifikasi data dan kelengkapan administrasi mutasi; menganalisis ketentuan terkait mutasi dan penempatan; menyusun bahan telaahan dan rekomendasi; melaksanakan monitoring dan evaluasi; mengelola data dan sistem informasi; serta melakukan koordinasi, supervisi, dan penyusunan laporan pelaksanaan mutasi Panitera dan Jurusita sesuai ketentuan peraturan perundang-undangan.',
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyiapkan bahan draft NSPK di bidang mutasi kepegawaian bagi tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 50],
            ['nama' => 'Melaksanakan bimbingan teknis dan pengukuran kepuasan layanan mutasi kepegawaian tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 15],
            ['nama' => 'Melaksanakan Rekrutmen Calon Panitera Pengganti (CPP)', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Melaksanakan Rapat Tim Baperjakat tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi kenaikan pangkat tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 50],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi pemberhentian dan pensiun tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan kegiatan Fit & Proper Test Panitera Pengadilan Tk. Banding', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 25],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi izin keluar negeri tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi Cuti di Luar Tanggungan Negara (CLTN) tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi Izin Jurusita Pengganti Wilayah II', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan kegiatan penyelesaian pengaduan tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['NSPK', 'Dokumen'],
            ['Laporan Bimbingan Teknis', 'Laporan'],
            ['Laporan Survei Kepuasan Layanan Administrasi Kepegawaian Tenaga Kepaniteraan dan Jurusita', 'Laporan'],
            ['Laporan Pelaksanaan Rekrutmen CPP', 'Laporan'],
            ['Bahan Baperjakat tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'Dokumen'],
            ['Hasil Baperjakat tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'Dokumen'],
            ['Laporan Penyelesaian Kenaikan Pangkat tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'Laporan'],
            ['Laporan Penyelesaian Pemberhentian & Pensiun tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'Laporan'],
            ['Laporan Pelaksanaan Kegiatan Fit & Proper Test', 'Laporan'],
            ['Laporan kegiatan penyelesaian administrasi izin keluar negeri tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'Laporan'],
            ['Konsep surat izin keluar negeri Wilayah II', 'Dokumen'],
            ['Laporan kegiatan penyelesaian administrasi CLTN tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'Laporan'],
            ['Konsep surat izin CLTN Wilayah II', 'Dokumen'],
            ['Laporan kegiatan penyelesaian administrasi Izin Jurusita Pengganti', 'Laporan'],
            ['Konsep surat izin Jurusita Pengganti Wilayah II', 'Dokumen'],
            ['Laporan penyelesaian pengaduan tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'Laporan'],
            ['Konsep surat permintaan klarifikasi pengaduan Wilayah II', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [1]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [2]],
            ['nama' => 'Hasil survei layanan kepuasan administrasi kepegawaian tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [2]],
            ['nama' => 'Data kebutuhan panitera pengganti', 'tp' => [3]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [4]],
            ['nama' => 'Data kebutuhan tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'tp' => [4]],
            ['nama' => 'Data profilling dan rekomendasi Badan Pengawasan', 'tp' => [4]],
            ['nama' => 'Data kontrol kenaikan pangkat tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'tp' => [5]],
            ['nama' => 'Regulasi administrasi kenaikan pangkat PNS', 'tp' => [5]],
            ['nama' => 'Data kontrol pemberhantian dan pensiun tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'tp' => [6]],
            ['nama' => 'Regulasi administrasi pemberhantian dan pensiun PNS', 'tp' => [6]],
            ['nama' => 'Data kebutuhan Panitera Pengadilan Tk. Banding Wilayah II', 'tp' => [7]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan', 'tp' => [7]],
            ['nama' => 'Data kontrol administrasi izin keluar negeri tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'tp' => [8]],
            ['nama' => 'Regulasi administrasi cuti PNS', 'tp' => [8]],
            ['nama' => 'Data kontrol administrasi CLTN tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'tp' => [9]],
            ['nama' => 'Regulasi administrasi cuti PNS', 'tp' => [9]],
            ['nama' => 'Data kontrol administrasi izin Jurusita Pengganti Wilayah II', 'tp' => [10]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kejurusitaan', 'tp' => [10]],
            ['nama' => 'Data pengaduan tenaga Kepaniteraan dan Kejurusitaan Wilayah II', 'tp' => [11]],
            ['nama' => 'Regulasi disiplin dan kode etik tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [11]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [12]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 12), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Mutasi Panitera dan Jurusita', 'tp' => range(1, 12), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Mutasi Panitera dan Jurusita', 'tp' => range(1, 12), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 12), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Mutasi Panitera dan Jurusita',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // ==========================================
    // 7. KEPALA SEKSI TATA NASKAH MUTASI PANITERA DAN JURUSITA (ID 363) - Hal 72-76
    // ==========================================
    private function seedJab363(): void
    {
        $ut = $this->upsertUt(363, [
            'kode_jabatan' => 'DJA.2.02.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan penerimaan, pencatatan, pemeriksaan, menginventarisir, dan pemrosesan data berkas layanan administrasi kepegawaian bagi tenaga Kepaniteraan dan Kejurusitaan',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun'],
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang administrasi tata naskah layanan kepegawaian tenaga Kepaniteraan dan Kejurusitaan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang administrasi tata naskah layanan kepegawaian tenaga Kepaniteraan dan Kejurusitaan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Seksi Tata Naskah Mutasi Panitera dan Jurusita',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen Badilag dan antar instansi terkait',
                'Memastikan pelaksanaan kegiatan program dan anggaran pada Seksi Tata Naskah Mutasi Panitera dan Jurusita.',
                'Meminta data dan informasi untuk bahan penyusunan NSPK di bidang administrasi layanana kepegawaian hakim di Lingkungan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Tenaga Teknis Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Mutasi Panitera dan Jurusita, Direktorat Pembinaan Tenaga Teknis Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu menyusun, memeriksa, memverifikasi, dan mengendalikan naskah mutasi Panitera dan Jurusita; melakukan validasi data dan pemeriksaan kelengkapan administrasi; mengelola registrasi dan pengarsipan dokumen; menggunakan sistem informasi kepegawaian; menyiapkan bahan pimpinan dan laporan; serta melaksanakan koordinasi, supervisi, monitoring, dan pengendalian kualitas tata naskah mutasi sesuai ketentuan peraturan perundang-undangan.',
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyiapkan bahan draft NSPK di bidang mutasi kepegawaian bagi tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 50],
            ['nama' => 'Melaksanakan bimbingan teknis dan pengukuran kepuasan layanan mutasi kepegawaian tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 15],
            ['nama' => 'Melaksanakan Rekrutmen Calon Panitera Pengganti (CPP)', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Melaksanakan Rapat Tim Baperjakat tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi kenaikan pangkat tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 50],
            ['nama' => 'Melaksanakan kegiatan penyelesaian administrasi pemberhentian dan pensiun tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan kegiatan Fit & Proper Test Panitera Pengadilan Tk. Banding', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 25],
            ['nama' => 'Melaksanakan kegiatan penyelesaian tindaklanjut rekomendasi Hukuman Disiplin tenaga Kepaniteraan dan Kejurusitaan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['NSPK', 'Dokumen'],
            ['Laporan Bimbingan Teknis', 'Laporan'],
            ['Laporan Survei Kepuasan Layanan Administrasi Kepegawaian Tenaga Kepaniteraan dan Jurusita', 'Laporan'],
            ['Laporan Pelaksanaan Rekrutmen CPP', 'Laporan'],
            ['Hasil Baperjakat tenaga Kepaniteraan dan Kejurusitaan', 'Dokumen'],
            ['Konsep SK Hasil Baperjakat tenaga Kepaniteraan dan Kejurusitaan', 'Dokumen'],
            ['Laporan Penyelesaian Kenaikan Pangkat tenaga Kepaniteraan dan Kejurusitaan', 'Laporan'],
            ['Konsep SK Kenaikan Pangkat tenaga Kepaniteraan dan Kejurusitaan', 'Dokumen'],
            ['Laporan Penyelesaian Pemberhentian & Pensiun tenaga Kepaniteraan dan Kejurusitaan', 'Laporan'],
            ['Laporan Pelaksanaan Kegiatan Fit & Proper Test', 'Laporan'],
            ['Laporan penyelesaian tindaklanjut rekomendasi hukuman disiplin', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [1]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [2]],
            ['nama' => 'Hasil survei layanan kepuasan administrasi kepegawaian tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [2]],
            ['nama' => 'Data kebutuhan panitera pengganti', 'tp' => [3]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [4]],
            ['nama' => 'Data kebutuhan tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [4]],
            ['nama' => 'Data profilling dan rekomendasi Badan Pengawasan', 'tp' => [4]],
            ['nama' => 'Data kontrol kenaikan pangkat tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [5]],
            ['nama' => 'Regulasi administrasi kenaikan pangkat PNS', 'tp' => [5]],
            ['nama' => 'Data kontrol pemberhantian dan pensiun tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [6]],
            ['nama' => 'Regulasi administrasi pemberhantian dan pensiun PNS', 'tp' => [6]],
            ['nama' => 'Data kebutuhan Panitera Pengadilan Tk. Banding', 'tp' => [7]],
            ['nama' => 'Regulasi pola promosi dan mutasi tenaga Kepaniteraan', 'tp' => [7]],
            ['nama' => 'Surat Rekomendasi Badan Pengawasan tentang Hukuman Disiplin tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [8]],
            ['nama' => 'Regulasi disiplin dan kode etik tenaga Kepaniteraan dan Kejurusitaan', 'tp' => [8]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [9]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 9), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Mutasi Panitera dan Jurusita', 'tp' => range(1, 9), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Mutasi Panitera dan Jurusita', 'tp' => range(1, 9), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 9), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Mutasi Panitera dan Jurusita',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Mutasi Panitera dan Jurusita',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // ==========================================
    // 8. ARSIPARIS AHLI PERTAMA (ID 366) - Hal 87-91
    // ==========================================
    private function seedJab366(): void
    {
        $ut = $this->upsertUt(366, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => 'Kepala Seksi Tata Naskah Mutasi Panitera dan Jurusita',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengelolaan arsip dinamis dan arsip statis melalui kegiatan penciptaan, pengolahan, pemeliharaan, penyusutan, penyimpanan, dan pelayanan arsip sesuai dengan ketentuan kearsipan guna mendukung tertib administrasi, akuntabilitas, dan penyediaan informasi arsip pada Direktorat Jenderal Badan Peradilan Agama.',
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
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Kearsipan', 'unit_kerja' => 'K/L di bidang Kearsipan, Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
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
        ]);

        $this->saveHk($ut->id, [
            ['Laporan dan daftar seleksi arsip inaktif yang akan musnah', 'Dokumen'],
            ['Laporan, daftar arsip dan berita acara musnah', 'Dokumen'],
            ['Laporan dan daftar arsip inaktif yang akan diserahkan', 'Dokumen'],
            ['Daftar arsip dan berita acara penyerahan arsip', 'Dokumen'],
            ['Laporan penelusuran sumber data/arsip', 'Dokumen'],
            ['Daftar Arsip statis', 'Dokumen'],
            ['Laporan penelusuran arsip dan pemindahan arsip', 'Dokumen'],
            ['Katalog pameran', 'Dokumen'],
            ['Laporan pelayanan arsip statis', 'Dokumen'],
            ['Laporan Penelusuran Referensi dan Pencarian Data Dalam Rangka Penyusunan SOP', 'Dokumen'],
            ['Laporan Verifikasi Penilaian Prestasi Kerja Arsiparis Tingkat Instansi dan Tingkat Pembina', 'Dokumen'],
            ['Daftar arsip yang telah di publikasi di jaringan informasi kearsipan nasional(JIKN)', 'Dokumen'],
            ['Mengikuti seminar workshop atau diskusi ilmiah', 'Dokumen'],
            ['Naskah keputusan atas produk temuan teknologi tepat guna', 'Dokumen'],
            ['Penulisan handout atau modul diklat', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Melaksanakan kegiatan pengolaan arsip dinamis', 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Melaksanakan kegiatan pengolaan arsip statis', 'tp' => [5, 6, 7, 8, 9]],
            ['nama' => 'Pembinaan kerasipan', 'tp' => [10, 11]],
            ['nama' => 'Pengolahan dan penyajian arsip menjadi informasi', 'tp' => [12]],
            ['nama' => 'Tugas tambahan', 'tp' => [13, 14, 15]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 15), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Peraturan perundang-undangan yang berlaku',
            'Perka ANRI no. 4 tahun 2017',
            'Perka ANRI no. 23 tahun 2017',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }
    // ==========================================
    // SHARED 1: ANALIS SDM APARATUR AHLI PERTAMA (352, 358, 364) - Hal 26-28, 50-54, 77-80
    // ==========================================
    private function seedAnalisSdmPertama(int $jabId, string $seksiName): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => $seksiName,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan bahan kegiatan pengumpulan, pengolahan, analisis, dan penyajian data serta informasi sumber daya manusia aparatur sebagai perencanaan, evaluasi, pengembangan, dan kompilasi rekomendasi pengelolaan ASN sesuai ketentuan yang berlaku guna mendukung efektivitas manajemen ASN pada Direktorat Jenderal Badan Peradilan Agama.',
            'pendidikan_formal' => 'Minimal S-1/D-IV bidang Manajemen, Manajemen SDM, Administrasi Negara/Publik, Psikologi, Hukum, atau bidang yang relevan',
            'pendidikan_pelatihan' => ['-'],
            'pengalaman_kerja' => ['Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama); Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan); Memiliki pengalaman dalam pelaksanaan tugas dibidang Kepegawaian paling singkat 2 (dua) tahun (bagi perpindahan jabatan)'],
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
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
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
        ]);

        $this->saveHk($ut->id, [
            ['Dokumen kebutuhan aparatur sipil negara (sesuai pedoman dan peraturan)', 'Dokumen'],
            ['Dokumen rancangan pengadaan aparatur sipil negara', 'Dokumen'],
            ['Dokumen kerangka kerja pangkat dan jabatan aparatur sipil negara', 'Dokumen'],
            ['Dokumen kerangka kerja pengembangan karier aparatur sipil negara', 'Dokumen'],
            ['Dokumen pola karier aparatur sipil negara', 'Dokumen'],
            ['Dokumen kerangka kerja promosi aparatur sipil negara', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Data statistik terkait', 'tp' => [1]],
            ['nama' => 'Hasil kajian/analisis terkait', 'tp' => [2, 3, 6]],
            ['nama' => 'Data capaian kinerja periode sebelumnya', 'tp' => [3]],
            ['nama' => 'Dokumen perencanaan periode sebelumnya', 'tp' => [3]],
            ['nama' => 'Dokumen perencanaan Mahkamah Agung RI', 'tp' => [3]],
            ['nama' => 'Dokumen pemantauan pelaksanaan rencana kerja', 'tp' => [4, 5, 6]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 29), 'semua' => true],
            ['nama' => 'SOP serta Peraturan yang berlaku', 'tp' => range(1, 29), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'DIPA dan POK',
            'Dokumen Perencanaan terdahulu (Renja, Renstra, dll)',
            'Dokumen Perencanaan Mahkamah Agung RI',
            'SOP serta Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // ==========================================
    // SHARED 2: PRANATA KOMPUTER AHLI PERTAMA (353, 359, 365) - Hal 29-33, 55-60, 81-86
    // ==========================================
    private function seedPrakomPertama(int $jabId, string $seksiName): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => $seksiName,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan pengelolaan dan pengembangan teknologi informasi, pengolahan data, pemeliharaan aplikasi dan infrastruktur sistem informasi, pengujian serta dokumentasi sistem, dan pemberian dukungan teknis teknologi informasi pada Direktorat Jenderal Badan Peradilan Agama untuk mendukung tersedianya data dan informasi yang akurat, sistem informasi yang andal, serta kelancaran pelaksanaan administrasi dan layanan peradilan agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) Sistem Informasi, Teknologi Informasi, Teknik Elektro, Teknik Informatika, Manajemen Informatika',
            'pendidikan_pelatihan' => ['-'],
            'pengalaman_kerja' => ['Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama); Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan); Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun'],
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
        ]);

        $tps = [
            ['nama' => 'Mengelola katalog layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Mengelola permintaan dan layanan teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun alternatif solusi permasalahan pengelolaan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan implementasi data model', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Melakukan implementasi business intelligence', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Menyusun taksonomi data', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Menyusun arsitektur data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan pengumpulan kebutuhan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan perancangan layanan akses data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan implementasi rancangan layanan akses', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan ingestion data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan implementasi rancangan integrasi data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Menyusun prosedur pengujian rancangan integrasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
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
            ['nama' => 'Melakukan pemeliharaan infrastruktur teknologi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan pemasangan infrastruktur teknologi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan pengaturan akses keamanan fisik teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan deteksi dan atau perbaikan terhadap permasalahan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun prosedur pemanfaatan infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 8],
            ['nama' => 'Menyiapkan peralatan video conference (streaming), monitoringperalatan berupa audio, video, dan perangkat jaringan, serta mengatur layout', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan optimalisasi kinerja infrastruktur teknologi informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan perancangan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Mengembangkan program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan penyiapan data untuk uji coba sistem', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan uji coba sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan deteksi dan/atau perbaikan kerusakan sistem informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun petunjuk operasional program aplikasi sistem informasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Menyusun dokumentasi pengembangan sistem', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan instalasi, upgrade, dan konfigurasi sistem operasi dan/atau aplikasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan data crawling, data feeding, dan data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan manipulasi data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun definisi sistem proyeksi pada suatu data', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat peta tematik rinci', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan pengolahan data atribut dan spasial rinci', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Mengoperasikan tools untuk membuat storyboard', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat flowchart untuk pemrograman multimedia', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Melakukan editing objek multimedia kompleks dengan piranti lunak', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat objek multimedia kompleks dengan piranti', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
            ['nama' => 'Membuat prototype kompleks pada program', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 8],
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
            ['dokumen evaluasi hasil pengujian prosedur validasi kebutuhan', 'Laporan'],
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
            ['Disposisi Pimpinan dokumen pengembangan sistem informasi', 'Laporan'],
            ['Peraturan perundang-undangan yang berlaku', 'Laporan'],
        ];

        $this->saveHk($ut->id, $hks);

        $this->saveBk($ut->id, [
            ['nama' => 'Rencana Pedoman Kerja untuk Penyusunan program kerja', 'tp' => [1, 2]],
            ['nama' => 'POK untuk Penjadualan kegiatan dan penyusunan rencana kerja', 'tp' => [2, 3]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => range(1, 64), 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 64), 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 64), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => range(1, 64), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana', 'tp' => range(1, 64), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam', 'tp' => range(1, 64), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'Disposisi Pimpinan',
            'SOP serta Peraturan yang berlaku',
        ], $tpMap);
    }

    // ==========================================
    // SHARED 3: ANALIS KEBIJAKAN AHLI PERTAMA (354, 360) - Hal 34-37, 61-63
    // ==========================================
    private function seedAnalisKebijakanPertama(int $jabId, string $seksiName): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => $seksiName,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan analisis dan advokasi kebijakan melalui pengumpulan data dan informasi, identifikasi isu kebijakan, penyusunan bahan kajian, analisis permasalahan kebijakan, serta penyusunan rekomendasi kebijakan dengan tingkat kompleksitas rendah untuk mendukung perumusan dan evaluasi kebijakan organisasi.',
            'pendidikan_formal' => 'Minimal S-1/D-IV rumpun ilmu humaniora, sosial, hukum, administrasi, ekonomi, manajemen, atau bidang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait; Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Pengalaman dalam bidang kajian, perencanaan, administrasi pemerintahan, atau analisis kebijakan'],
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
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melaksanakan analisis kebijakan melalui kegiatan identifikasi isu, pengumpulan dan pengolahan data, telaahan regulasi, analisis alternatif kebijakan, evaluasi implementasi kebijakan, serta penyusunan rekomendasi berbasis bukti untuk mendukung pengambilan keputusan.',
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
            ['nama' => 'Dokumen kebijakan sebelumnya', 'tp' => [6]],
            ['nama' => 'Hasil penelitian/kajian terdahulu', 'tp' => [11, 12, 13]],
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

    // ==========================================
    // SHARED 4A: PENATA LAYANAN OPERASIONAL MUTASI I (355) - Hal 38-41 (10 jam, ABK 1.385)
    // ==========================================
    private function seedPenataLayananMutasiI(int $jabId, string $seksiName): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => $seksiName,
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian/Kepala Subdirektorat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian/Kepala Seksi Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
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
            ['nama' => 'Memberikan masukan terkait perbaikan proses kerja administratif', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ]);

        $this->saveHk($ut->id, [
            ['Dokumen administrasi yang diproses/diterbitkan sesuai ketentuan', 'Dokumen'],
            ['Laporan realisasi kegiatan pelayanan', 'Dokumen'],
            ['Data dan arsip pelayanan yang tertata rapi', 'Dokumen'],
            ['Informasi pelayanan yang akurat dan tepat waktu', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Nota dinas, disposisi, instruksi kerja, draf laporan kegiatan', 'tp' => [1, 10, 11]],
            ['nama' => 'Data dan informasi operasional (data dari unit kerja/instansi terkait, informasi terkait pelaksanaan kegiatan kedinasan, arsip elektronik dan manual)', 'tp' => [2, 3, 5, 6, 9, 12, 13]],
            ['nama' => 'Peraturan dan Ketentuan (Peraturan perundang-undangan yang relevan, SOP unit kerja, pedoman administrasi)', 'tp' => [4]],
            ['nama' => 'Agenda kegiatan kedinasan (jadwal rapat, pertemuan dan kunjungan kerja, undangan resmi dan notulen kegiatan)', 'tp' => [7, 8]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [14]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 14), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // ==========================================
    // SHARED 4B: PENATA LAYANAN OPERASIONAL MUTASI II & TN (361, 367) - Hal 64-67, 92-96 (15 jam, ABK 1.800)
    // ==========================================
    private function seedPenataLayananMutasiII(int $jabId, string $seksiName): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => $seksiName,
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian/Kepala Subdirektorat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian/Kepala Seksi Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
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
            ['nama' => 'Berkoordinasi dengan rekan kerja dan instansi terkait dalam penyelesaian pekerjaan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Memberikan masukan terkait perbaikan proses kerja administratif', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ]);

        $this->saveHk($ut->id, [
            ['Dokumen administrasi yang diproses/diterbitkan sesuai ketentuan', 'Dokumen'],
            ['Laporan realisasi kegiatan pelayanan', 'Dokumen'],
            ['Data dan arsip pelayanan yang tertata rapi', 'Dokumen'],
            ['Informasi pelayanan yang akurat dan tepat waktu', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Nota dinas, disposisi, instruksi kerja, draf laporan kegiatan', 'tp' => [1, 10, 11]],
            ['nama' => 'Data dan informasi operasional (data dari unit kerja/instansi terkait, informasi terkait pelaksanaan kegiatan kedinasan, arsip elektronik dan manual)', 'tp' => [2, 3, 5, 6, 9, 12, 13]],
            ['nama' => 'Peraturan dan Ketentuan (Peraturan perundang-undangan yang relevan, SOP unit kerja, pedoman administrasi)', 'tp' => [4]],
            ['nama' => 'Agenda kegiatan kedinasan (jadwal rapat, pertemuan dan kunjungan kerja, undangan resmi dan notulen kegiatan)', 'tp' => [7, 8]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [14]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 14), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // ==========================================
    // SHARED 5A: PENGOLAH DATA DAN INFORMASI MUTASI I (356) - Hal 42-44 (30 jam, ABK 2.100)
    // ==========================================
    private function seedPengolahDataMutasiI(int $jabId, string $seksiName): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => $seksiName,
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Mengumpulkan data dari unit kerja/instansi terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melakukan verifikasi dan validasi data untuk menjamin kelengkapan dan kebenaran', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menginput dan mengolah data ke dalam sistem /aplikasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyusun rekapitulasi, tabel, grafik dan ringkasan data', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 30],
            ['nama' => 'Menyajikan data dan informasi dalam bentuk laporan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melakukan pemeliharaan arsip data baik manual maupun elektronik', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Membantu pengembangan dan pemanfaatan aplikasi pengolahan data', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 30],
            ['nama' => 'Menyusun laporan hasil pengolahan data dan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyimpan dan menjaga kerahasiaan data sesuai ketentuan', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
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

    // ==========================================
    // SHARED 5B: PENGOLAH DATA DAN INFORMASI MUTASI II & TN (362, 368) - Hal 68-70, 97-99 (15 jam, ABK 1.050)
    // ==========================================
    private function seedPengolahDataMutasiII(int $jabId, string $seksiName): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Mutasi Panitera dan Jurusita',
            'pengawas' => $seksiName,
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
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

}
