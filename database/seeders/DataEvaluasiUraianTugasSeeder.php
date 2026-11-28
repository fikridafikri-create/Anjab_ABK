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

class DataEvaluasiUraianTugasSeeder extends Seeder
{
    /**
     * Seeder untuk seluruh 16 Formasi Jabatan di:
     * Sub Direktorat Data dan Evaluasi (ID 396 - 411)
     * Ditjen Badilag MA-RI berdasarkan dokumen resmi "DATA DAN EVALUASI" (61 halaman).
     */
    public function run(): void
    {
        DB::transaction(function () {
            // Group A: Sub Direktorat Data dan Evaluasi (ID 396 - 398)
            $this->seedJab396(); // Kasubdit Data dan Evaluasi (DJA.2.04)
            $this->seedJab397(); // Pranata Komputer Ahli Muda
            $this->seedJab398(); // Statistisi Ahli Muda

            // Group B: Seksi Arsip dan Dokumentasi (ID 399 - 402)
            $this->seedJab399(); // Kasi Arsip dan Dokumentasi (DJA.2.04.01)
            $this->seedJab400(); // Arsiparis Ahli Pertama
            $this->seedJab401(); // Penata Layanan Operasional (Arsip)
            $this->seedJab402(); // Pengolah Data dan Informasi (Arsip)

            // Group C: Seksi Data dan Informasi Tenaga Teknis Peradilan (ID 403 - 407)
            $this->seedJab403(); // Kasi Data dan Informasi (DJA.2.04.02)
            $this->seedJab404(); // Pranata Komputer Ahli Pertama
            $this->seedJab405(); // Statistisi Ahli Pertama (Data & Info)
            $this->seedJab406(); // Penata Layanan Operasional (Data & Info)
            $this->seedJab407(); // Pengolah Data dan Informasi (Data & Info)

            // Group D: Seksi Evaluasi dan Pelaporan (ID 408 - 411)
            $this->seedJab408(); // Kasi Evaluasi dan Pelaporan (DJA.2.04.03)
            $this->seedJab409(); // Statistisi Ahli Pertama (Evaluasi)
            $this->seedJab410(); // Penata Layanan Operasional (Evaluasi)
            $this->seedJab411(); // Pengolah Data dan Informasi (Evaluasi)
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
    // ID 396: Kepala Sub Direktorat Data dan Evaluasi (DJA.2.04)
    // ==========================================
    private function seedJab396(): void
    {
        $ut = $this->upsertUt(396, [
            'kode_jabatan' => 'DJA.2.04',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan mengkoordinir pelaksanaan pengelolaan data, arsip dan dokumentasi, evaluasi dan pelaporan di bidang pembinaan tenaga teknis peradilan agama, agar seluruh unsur sumber daya manusia dan materi di lingkungan peradilan agama memiliki dokumentasi yang lengkap dan mudah diakses oleh pihak yang berwenang sesuai prosedur dan ketentuan yang berlaku.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKA atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun',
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
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang administrasi layanan data dan evaluasi',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang administrasi layanan data dan evaluasi',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
                'Keterwujudan koordinasi dan kerjasama antar Kepala Seksi',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Sub Direktorat Data dan Evaluasi',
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
            ['nama' => 'Mengkoordinir verifikasi data dan evaluasi tenaga teknis peradilan agama secara akurat, akuntabel, transparan, efektif, dan efisien', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 45],
            ['nama' => 'Mengkoordinir penataan arsip dan dokumen kepegawaian tenaga teknis peradilan agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Mengkoordinir pendampingan, pembinaan, dan pengawasan bagi satuan kerja peradilan agama secara elektronik terintegrasi melalui E-BINWAS', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 45],
            ['nama' => 'Mengkoordinir pendampingan dan penilaian kinerja satuan kerja peradilan agama', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 45],
            ['nama' => 'Mengkoordinir tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Laporan Verifikasi dan Validasi Data Tenaga Teknis', 'Laporan'],
            ['Laporan Penataan Arsip dan Dokumentasi Tenaga Teknis', 'Laporan'],
            ['Laporan pendampingan, pembinaan, dan pengawasan bagi satuan kerja peradilan agama secara elektronik terintegrasi melalui E-BINWAS', 'Laporan'],
            ['Laporan hasil pendampingan dan penilaian kinerja satuan kerja peradilan agama', 'Laporan'],
            ['Tugas lain-lain', 'Dokumen'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Verifikasi dan Validasi Tenaga Teknis', 'tp' => [1]],
            ['nama' => 'Data, Arsip, Dokumentasi dan Evaluasi Tenaga Teknis Peradilan Agama', 'tp' => [2]],
            ['nama' => 'Jadwal kegiatan dan pemantauan', 'tp' => [3]],
            ['nama' => 'Regulasi terkait', 'tp' => [4]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [5]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => [1,2,3,4,5], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat', 'tp' => [1,2,3,4,5], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana', 'tp' => [1,2,3,4,5], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [1,2,3,4,5], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian umum',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Umum',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 397: Pranata Komputer Ahli Muda
    // ==========================================
    private function seedJab397(): void
    {
        $ut = $this->upsertUt(397, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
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
    // ID 398: Statistisi Ahli Muda
    // ==========================================
    private function seedJab398(): void
    {
        $ut = $this->upsertUt(398, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan pengumpulan, pengolahan, analisis, penyajian, dan evaluasi data statistik tenaga teknis Peradilan Agama serta menyusun informasi dan rekomendasi berbasis statistik sebagai bahan evaluasi dan pengambilan keputusan.',
            'pendidikan_formal' => 'S1/D-IV Statistika, Matematika, Sains Data/Data Science, atau bidang lain yang relevan dengan tugas Statistisi sesuai ketentuan Instansi Pembina',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => "- Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)\n- Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)\n- Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun",
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Keterampilan mengumpulkan, memvalidasi, mengolah, menganalisis, dan mengevaluasi data statistik tenaga teknis Peradilan Agama; melakukan analisis tren, distribusi, persebaran, perbandingan, dan proyeksi; menyusun indikator, tabel, grafik, dashboard, laporan, serta rekomendasi berbasis statistik; dan melakukan reviu serta koordinasi pengelolaan data untuk mendukung evaluasi dan pengambilan keputusan',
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
        ]);

        $tps = [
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
            ['nama' => 'Menganalisis perubahan data tenaga teknis', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan analisis perbandingan data tenaga teknis antarwilayah atau satuan kerja', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Mengidentifikasi pola dan kecenderungan data tenaga', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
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
            ['nama' => 'Melakukan reviu terhadap data dan hasil analisis', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan koordinasi dengan unit pengelola data untuk pemutakhiran statistik', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Memberikan penjelasan teknis mengenai data dan hasil analisis statistik kepada unit terkait', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menyusun bahan paparan statistik untuk pimpinan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Menyusun dokumentasi metodologi dan pengolahan data statistik', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melakukan evaluasi terhadap metode pengolahan dan penyajian data statistik', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 10],
            ['nama' => 'Menyusun tindak lanjut atas hasil evaluasi statistik', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan tugas kedinasan lain yang diberikan pimpinan sesuai bidang tugas', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 10],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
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
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Data kepegawaian tenaga teknis', 'tp' => [1, 2, 3]],
            ['nama' => 'Data mutasi tenaga teknis', 'tp' => [7, 8, 9]],
            ['nama' => 'Data penempatan tenaga teknis', 'tp' => [10, 11, 12]],
            ['nama' => 'Data hasil survei atau pengumpulan data', 'tp' => [22, 23, 24, 25]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => range(1, 35), 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 35), 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 35), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => range(1, 35), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana', 'tp' => range(1, 35), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 35), 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana',
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'Disposisi Pimpinan',
            'SOP serta Peraturan yang berlaku',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 399: Kepala Seksi Arsip dan Dokumentasi (DJA.2.04.01)
    // ==========================================
    private function seedJab399(): void
    {
        $ut = $this->upsertUt(399, [
            'kode_jabatan' => 'DJA.2.04.01',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan kegiatan pengelolaan arsip dan dokumentasi tenaga teknis peradilan agama berdasarkan peraturan dan ketentuan yang berlaku untuk mewujudkan arsip dan dokumen yang autentik, terpercaya, handal dan lengkap.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu mengelola, menata, memelihara, mengamankan, dan menyusutkan arsip serta dokumentasi, mengelola arsip elektronik dan digitalisasi arsip, melakukan monitoring dan pengawasan kearsipan, mengoperasikan aplikasi kearsipan, serta mengoordinasikan dan mengendalikan pelaksanaan pengelolaan arsip dan dokumentasi.',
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
                'Menjamin terlaksananya tugas di bidang arsip dan dokumentasi kepegawaian tenaga teknis',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang arsip dan dokumentasi kepegawaian tenaga teknis',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Menjamin terlaksananya tugas di bidang arsip dan dokumentasi kepegawaian tenaga teknis',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang arsip dan dokumentasi kepegawaian tenaga teknis',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
                'Menjamin terlaksananya tugas di bidang arsip dan dokumentasi kepegawaian tenaga teknis',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang arsip dan dokumentasi kepegawaian tenaga teknis',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Data dan Evaluasi', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menyiapkan Pengelolaan Arsip data Tenaga Teknis Peradilan Agama secara digital yang lengkap, aman, dan mudah diakses organisasi', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 60],
            ['nama' => 'Menyiapkan Arsip dan Dokumen Tenaga Teknis Hasil Promosi dan Mutasi yang tertata secara digital', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 60],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Laporan Pengelolaan Arsip data Tenaga Teknis Peradilan Agama secara digital yang lengkap, aman, dan mudah diakses organisasi', 'Laporan'],
            ['Laporan Arsip dan Dokumen Tenaga Teknis Hasil Promosi dan Mutasi yang tertata secara digital', 'Laporan'],
            ['Tugas lain-lain', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Regulasi Pengelolaan Arsip data Tenaga Teknis Peradilan Agama secara digital yang lengkap, aman, dan mudah diakses organisasi', 'tp' => [1]],
            ['nama' => 'Regulasi Arsip dan Dokumen Tenaga Teknis Hasil Promosi dan Mutasi yang tertata secara digital', 'tp' => [2]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [3]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => [1, 2, 3], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Seksi Arsip dan Dokumentasi', 'tp' => [1, 2, 3], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Seksi Arsip dan Dokumentasi', 'tp' => [1, 2, 3], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [1, 2, 3], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Seksi Arsip dan Dokumentasi',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Seksi Arsip dan Dokumentasi',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 400: Arsiparis Ahli Pertama
    // ==========================================
    private function seedJab400(): void
    {
        $ut = $this->upsertUt(400, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => 'Kepala Seksi Arsip dan Dokumentasi',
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
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Kearsipan', 'unit_kerja' => 'K/L di bidang Kearsipan, Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Melakukan seleksi arsip inaktif yang akan musnah', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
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
            ['nama' => 'Melakukan pengembangan teknologi di bidang', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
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
            ['nama' => 'Melaksanakan kegiatan pengolaan arsip dinamis', 'tp' => [1, 2, 3]],
            ['nama' => 'Melaksanakan kegiatan pengolaan arsip statis', 'tp' => [4, 5, 6, 7, 8, 9]],
            ['nama' => 'Pembinaan kerasipan', 'tp' => [10, 11]],
            ['nama' => 'Pengolahan dan penyajian arsip menjadi informasi', 'tp' => [12]],
            ['nama' => 'Tugas tambahan', 'tp' => [13, 14, 15]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 15), 'semua' => true],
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

    // ==========================================
    // ID 401: Penata Layanan Operasional (Seksi Arsip dan Dokumentasi)
    // ==========================================
    private function seedJab401(): void
    {
        $ut = $this->upsertUt(401, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => 'Kepala Seksi Arsip dan Dokumentasi',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan operasional pelayanan administrasi, meliputi perencanaan, pelaksanaan, pengendalian dan evaluasi layanan serta pengelolaan data dan dokumen administratif sesuai ketentuan peraturan perundang-undangan. Memastikan terselengaranya pelayanan/administrasi yang tertib, tepat waktu, efektif, efisien, dan berorientasi pada kepuasan pegawai.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => 'Pengalaman dibidang administrasi/pelayanan publik',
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
        ]);

        $tps = [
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
            ['nama' => 'Nota dinas, disposisi, instruksi kerja, draf laporan kegiatan', 'tp' => [1, 10, 11]],
            ['nama' => 'Data dan informasi operasional (data dari unit kerja/instansi terkait, informasi terkait pelaksanaan kegiatan kedinasan, arsip elektronik dan manual)', 'tp' => [2, 3, 4, 5, 6, 8, 9, 12, 13]],
            ['nama' => 'Peraturan dan Ketentuan (Peraturan perundang-undangan yang relevan, SOP unit kerja, pedoman administrasi)', 'tp' => [4]],
            ['nama' => 'Agenda kegiatan kedinasan (jadwal rapat, pertemuan dan kunjungan kerja, undangan resmi dan notulen kegiatan)', 'tp' => [7, 8]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [14]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 14), 'semua' => true],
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

    // ==========================================
    // ID 402: Pengolah Data dan Informasi (Seksi Arsip dan Dokumentasi)
    // ==========================================
    private function seedJab402(): void
    {
        $ut = $this->upsertUt(402, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => 'Kepala Seksi Arsip dan Dokumentasi',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan teknis operasional yang meliputi pengumpulan, pencatatan, verifikasi, pengolahan, penyajian serta pemeliharaan data dan informasi, mendukung tersedianya data yang akurat, lengkap dan mutakhir sebagai dasar dalam perencanaan, pelaporan, monitoring, evaluasi serta pelayanan.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => 'Pengalaman dibidang administrasi/pelayanan publik',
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
        ]);

        $tps = [
            ['nama' => 'Mengumpulkan data dari unit kerja/instansi terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melakukan verifikasi dan validasi data untuk menjamin kelengkapan dan kebenaran', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menginput dan mengolah data ke dalam sistem /aplikasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 45],
            ['nama' => 'Menyusun rekapitulasi, tabel, grafik dan ringkasan', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 45],
            ['nama' => 'Menyajikan data dan informasi dalam bentuk laporan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 45],
            ['nama' => 'Melakukan pemeliharaan arsip data baik manual maupun elektronik', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Membantu pengembangan dan pemanfaatan aplikasi pengolahan data', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 30],
            ['nama' => 'Menyusun laporan hasil pengolahan data dan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyimpan dan menjaga kerahasiaan data sesuai ketentuan', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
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
            ['nama' => 'Data mentah dari unit kerja dan instansi terkait (data hasil survey,monitoring dan evaluasi)', 'tp' => [1, 2, 3, 4, 5, 6, 7, 8]],
            ['nama' => 'Dokumen Laporan dan arsip administrasi (Surat tugas, nota dinas, disposisi pimpinan, arsip manual maupun elektronik)', 'tp' => [1, 2, 3, 4, 5, 6, 7, 8]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [10]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data dan Informasi', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 10), 'semua' => true],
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

    // ==========================================
    // ID 403: Kepala Seksi Data Dan Informasi Tenaga Teknis Peradilan (DJA.2.04.02)
    // ==========================================
    private function seedJab403(): void
    {
        $ut = $this->upsertUt(403, [
            'kode_jabatan' => 'DJA.2.04.02',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan kegiatan pengumpulan dan pengelolaan data serta penyajian informasi kepegawaian tenaga teknis peradilan agama yang relevan, akurat, valid dan real time berbasis Teknologi Informasi (IT) sebagai bahan pimpinan untuk mengambil kebijakan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu memimpin, mengoordinasikan, dan mengendalikan pengelolaan data serta informasi tenaga teknis peradilan melalui kegiatan perencanaan, pengumpulan, validasi, pengolahan, analisis, penyajian, pengamanan data, pengembangan sistem informasi, serta evaluasi pengelolaan data guna mendukung penyusunan kebijakan dan pengambilan keputusan di lingkungan Direktorat Jenderal Badan Peradilan Agama',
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
                'Menjamin terlaksananya tugas di bidang administrasi layanan Seksi Data dan Informasi Tenaga Teknis Peradilan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang administrasi layanan Seksi Data dan Informasi Tenaga Teknis Peradilan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Seksi Data dan Informasi Tenaga Teknis Peradilan',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen Badilag dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Tenaga Teknis Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Data dan Evaluasi, Direktorat Pembinaan Tenaga Teknis Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menyiapkan data kepegawaian tenaga teknis yang akurat, valid dan update', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyiapkan monitoring dan evaluasi Pembinaan dan Pengawasan secara elektronik terintegrasi (E-BINWAS)', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyiapkan Konsultasi Penyajian Data Tenaga Teknis Peradilan Agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Laporan data kepegawaian tenaga teknis yang akurat, valid dan update', 'Dokumen'],
            ['Laporan monitoring dan evaluasi Pembinaan dan Pengawasan secara elektronik terintegrasi (E-BINWAS)', 'Laporan'],
            ['Laporan Konsultasi Penyajian Data Tenaga Teknis Peradilan Agama', 'Laporan'],
            ['Tugas lain-lain', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Regulasi data kepegawaian tenaga teknis yang akurat, valid dan update', 'tp' => [1]],
            ['nama' => 'Regulasi monitoring dan evaluasi Pembinaan dan Pengawasan secara elektronik terintegrasi (E-BINWAS)', 'tp' => [2]],
            ['nama' => 'Regulasi Konsultasi Penyajian Data Tenaga Teknis Peradilan Agama', 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [4]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => [1, 2, 3, 4], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Seksi Data dan Informasi Tenaga Teknis Peradilan', 'tp' => [1, 2, 3, 4], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Seksi Data dan Informasi Tenaga Teknis Peradilan', 'tp' => [1, 2, 3, 4], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [1, 2, 3, 4], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Seksi Data dan Informasi Tenaga Teknis Peradilan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Seksi Data dan Informasi Tenaga Teknis Peradilan',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 404: Pranata Komputer Ahli Pertama
    // ==========================================
    private function seedJab404(): void
    {
        $ut = $this->upsertUt(404, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => 'Kepala Seksi Data Dan Informasi Tenaga Teknis Peradilan',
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

    // ==========================================
    // ID 405: Statistisi Ahli Pertama (Seksi Data & Informasi)
    // ==========================================
    private function seedJab405(): void
    {
        $ut = $this->upsertUt(405, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Tenaga Teknis Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => 'Kepala Seksi Data Dan Informasi Tenaga Teknis Peradilan',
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
    // ID 406: Penata Layanan Operasional (Seksi Data Dan Informasi)
    // ==========================================
    private function seedJab406(): void
    {
        $ut = $this->upsertUt(406, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => 'Kepala Seksi Data Dan Informasi Tenaga Teknis Peradilan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan operasional pelayanan administrasi, meliputi perencanaan, pelaksanaan, pengendalian dan evaluasi layanan serta pengelolaan data dan dokumen administratif sesuai ketentuan peraturan perundang-undangan. Memastikan terselengaranya pelayanan/administrasi yang tertib, tepat waktu, efektif, efisien, dan berorientasi pada kepuasan pegawai.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => 'Pengalaman dibidang administrasi/pelayanan publik',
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
            ['nama' => 'Memberikan masukan terkait perbaikan proses kerja administratif', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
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
            ['nama' => 'Nota dinas, disposisi, instruksi kerja, draf laporan kegiatan', 'tp' => [1, 10, 11]],
            ['nama' => 'Data dan informasi operasional (data dari unit kerja/instansi terkait, informasi terkait pelaksanaan kegiatan kedinasan, arsip elektronik dan manual)', 'tp' => [2, 3, 4, 5, 6, 8, 9, 12, 13]],
            ['nama' => 'Peraturan dan Ketentuan (Peraturan perundang-undangan yang relevan, SOP unit kerja, pedoman administrasi)', 'tp' => [4]],
            ['nama' => 'Agenda kegiatan kedinasan (jadwal rapat, pertemuan dan kunjungan kerja, undangan resmi dan notulen kegiatan)', 'tp' => [7, 8]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [14]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 14), 'semua' => true],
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

    // ==========================================
    // ID 407: Pengolah Data dan Informasi (Seksi Data Dan Informasi)
    // ==========================================
    private function seedJab407(): void
    {
        $ut = $this->upsertUt(407, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => 'Kepala Seksi Data Dan Informasi Tenaga Teknis Peradilan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan teknis operasional yang meliputi pengumpulan, pencatatan, verifikasi, pengolahan, penyajian serta pemeliharaan data dan informasi, mendukung tersedianya data yang akurat, lengkap dan mutakhir sebagai dasar dalam perencanaan, pelaporan, monitoring, evaluasi serta pelayanan.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => 'Pengalaman dibidang administrasi/pelayanan publik',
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
        ]);

        $tps = [
            ['nama' => 'Mengumpulkan data dari unit kerja/instansi terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan verifikasi dan validasi data untuk menjamin kelengkapan dan kebenaran', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menginput dan mengolah data ke dalam sistem /aplikasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun rekapitulasi, tabel, grafik dan ringkasan', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Menyajikan data dan informasi dalam bentuk laporan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan pemeliharaan arsip data baik manual maupun elektronik', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 15],
            ['nama' => 'Membantu pengembangan dan pemanfaatan aplikasi pengolahan data', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 15],
            ['nama' => 'Menyusun laporan hasil pengolahan data dan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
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
            ['nama' => 'Data mentah dari unit kerja dan instansi terkait (data hasil survey,monitoring dan evaluasi)', 'tp' => [1, 2, 3, 4, 5, 6, 7, 8]],
            ['nama' => 'Dokumen Laporan dan arsip administrasi (Surat tugas, nota dinas, disposisi pimpinan, arsip manual maupun elektronik)', 'tp' => [1, 2, 3, 4, 5, 6, 7, 8]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [10]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data dan Informasi', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 10), 'semua' => true],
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

    // ==========================================
    // ID 408: Kepala Seksi Evaluasi dan Pelaporan (DJA.2.04.03)
    // ==========================================
    private function seedJab408(): void
    {
        $ut = $this->upsertUt(408, [
            'kode_jabatan' => 'DJA.2.04.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan penyiapan bahan analisis kebutuhan pengadaan, distribusi, inventarisasi dan penghapusan Barang sesuai peraturan dan ketentuan yang berlaku untuk mewujudkan pengelolaan BMN yang akuntabel.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun',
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
            'kelas_jabatan' => 19,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang administrasi layanan Evaluasi dan Pelaporan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang administrasi layanan Evaluasi dan Pelaporan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Seksi Evaluasi dan Pelaporan',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen Badilag dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan Evaluasi dan Pelaporan',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Tenaga Teknis Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Data dan Evaluasi, Direktorat Pembinaan Tenaga Teknis Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menyiapkan Evaluasi dan Pelaporan Data Tenaga Teknis Peradilan Agama', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyiapkan Penilaian Kinerja Satuan Kerja Triwulan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyiapkan Monitoring dan Evaluasi Pelaksanaan Kebijakan CCTV Online', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 45],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
            ['Laporan Evaluasi dan Pelaporan Data Tenaga Teknis Peradilan Agama', 'Laporan'],
            ['Laporan Penilaian Kinerja Satuan Kerja Triwulan', 'Laporan'],
            ['Laporan Monitoring dan Evaluasi Pelaksanaan Kebijakan CCTV Online', 'Laporan'],
            ['Tugas lain-lain', 'Laporan'],
        ];
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Regulasi Evaluasi dan Pelaporan Data Tenaga Teknis Peradilan Agama', 'tp' => [1]],
            ['nama' => 'Regulasi Penilaian Kinerja Satuan Kerja Triwulan', 'tp' => [2]],
            ['nama' => 'Regulasi Monitoring dan Evaluasi Pelaksanaan Kebijakan CCTV Online', 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [4]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => [1, 2, 3, 4], 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Seksi Evaluasi dan Pelaporan', 'tp' => [1, 2, 3, 4], 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Seksi Evaluasi dan Pelaporan', 'tp' => [1, 2, 3, 4], 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => [1, 2, 3, 4], 'semua' => true],
        ];
        $this->saveBk($ut->id, $bks, $tpMap);

        $pks = [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Seksi Evaluasi dan Pelaporan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Seksi Evaluasi dan Pelaporan',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ];
        $this->savePk($ut->id, $pks, $tpMap);
    }

    // ==========================================
    // ID 409: Statistisi Ahli Pertama (Seksi Evaluasi dan Pelaporan)
    // ==========================================
    private function seedJab409(): void
    {
        $ut = $this->upsertUt(409, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => 'Kepala Seksi Evaluasi dan Pelaporan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengumpulan, pemeriksaan, verifikasi, validasi, pengolahan, analisis, evaluasi, penyajian, pemutakhiran, dan dokumentasi data statistik capaian dan perkembangan tenaga teknis peradilan serta penyusunan bahan laporan berdasarkan metodologi statistik dan ketentuan yang berlaku untuk menghasilkan informasi statistik yang akurat sebagai bahan monitoring, evaluasi, pelaporan, dan pengambilan kebijakan di bidang tenaga teknis peradilan.',
            'pendidikan_formal' => 'S1/D-IV Statistika, Matematika, Sains Data/Data Science, Ekonomi/Sosial Ekonomi atau bidang lain yang sesuai dengan ketentuan jabatan fungsional Statistisi.',
            'pendidikan_pelatihan' => [],
            'pengalaman_kerja' => "- Nilai predikat kinerja paling rendah bernilai baik dalam 1 (satu) tahun terakhir (bagi pengangkatan pertama)\n- Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir (bagi perpindahan jabatan)\n- Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun",
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu mengumpulkan, memeriksa, memverifikasi, memvalidasi, membersihkan, mengolah, dan menganalisis data statistik; melakukan tabulasi dan perhitungan indikator kinerja; melakukan analisis deskriptif, tren, dan perbandingan capaian; mengidentifikasi anomali serta melakukan rekonsiliasi data; menyusun tabel, grafik, visualisasi dan dashboard sederhana; menggunakan aplikasi pengolah dan analisis statistik; mengelola dan memutakhirkan database; menyusun bahan evaluasi dan laporan statistik; serta melakukan interpretasi, komunikasi, dan penyajian informasi berbasis data untuk mendukung monitoring, evaluasi, dan pelaporan tenaga teknis peradilan.',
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
        ]);

        $tps = [
            ['nama' => 'Mengidentifikasi kebutuhan data statistik untuk pelaksanaan evaluasi tenaga teknis peradilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 4],
            ['nama' => 'Menyusun instrumen pengumpulan data untuk kebutuhan evaluasi dan pelaporan.', 'satuan' => 'Instrumen', 'jml' => 4, 'jam' => 6],
            ['nama' => 'Mengumpulkan data capaian kinerja tenaga teknis peradilan secara berkala.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan pemeriksaan kelengkapan data yang diterima dari satuan kerja.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan verifikasi dan validasi data evaluasi tenaga teknis peradilan.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi data yang tidak lengkap, tidak konsisten, atau tidak sesuai.', 'satuan' => 'Daftar', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan pembersihan data sebelum digunakan dalam proses evaluasi dan pelaporan.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 5],
            ['nama' => 'Melakukan tabulasi data capaian kinerja tenaga teknis peradilan.', 'satuan' => 'Tabel', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengolah data statistik tenaga teknis sebagai bahan evaluasi.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 5],
            ['nama' => 'Menghitung indikator statistik yang digunakan dalam evaluasi tenaga teknis peradilan.', 'satuan' => 'Dokumen', 'jml' => 24, 'jam' => 3],
            ['nama' => 'Menganalisis perkembangan capaian kinerja tenaga teknis dari waktu ke waktu', 'satuan' => 'Analisis', 'jml' => 24, 'jam' => 4],
            ['nama' => 'Membandingkan capaian kinerja antarperiode dan/atau antarsatuan kerja berdasarkan data yang tersedia.', 'satuan' => 'Analisis', 'jml' => 24, 'jam' => 5],
            ['nama' => 'Menyusun statistik capaian kinerja tenaga teknis berdasarkan jenis jabatan, jenjang, wilayah, dan satuan kerja.', 'satuan' => 'Analisis', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menyusun tabel dan grafik hasil evaluasi tenaga teknis peradilan.', 'satuan' => 'Tabel & Grafik', 'jml' => 12, 'jam' => 4],
            ['nama' => 'Menyusun visualisasi data untuk mendukung penyajian hasil evaluasi.', 'satuan' => 'Visualisasi', 'jml' => 12, 'jam' => 4],
            ['nama' => 'Melakukan pemutakhiran data evaluasi dan pelaporan tenaga teknis peradilan.', 'satuan' => 'Data', 'jml' => 24, 'jam' => 3],
            ['nama' => 'Melakukan rekonsiliasi data evaluasi dengan sumber data terkait.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan monitoring terhadap ketersediaan dan kualitas data yang digunakan dalam pelaporan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 4],
            ['nama' => 'Menyusun bahan laporan evaluasi tenaga teknis', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menyiapkan data statistik untuk bahan rapat monitoring dan evaluasi.', 'satuan' => 'Data', 'jml' => 24, 'jam' => 4],
            ['nama' => 'Melakukan koordinasi dengan pengelola data dalam rangka pemenuhan dan perbaikan data.', 'satuan' => 'Kegiatan', 'jml' => 24, 'jam' => 4],
            ['nama' => 'Mendokumentasikan data, metode pengolahan, dan hasil analisis statistik evaluasi.', 'satuan' => 'Dokumen', 'jml' => 24, 'jam' => 4],
            ['nama' => 'Menyiapkan data dukung untuk penyusunan laporan kinerja unit kerja.', 'satuan' => 'Data', 'jml' => 24, 'jam' => 4],
            ['nama' => 'Membantu menyusun rekomendasi berbasis data sebagai bahan evaluasi tenaga teknis.', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Melaksanakan tugas kedinasan lain yang diberikan pimpinan sesuai dengan bidang tugasnya', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 4],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $hks = [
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
        $this->saveHk($ut->id, $hks);

        $bks = [
            ['nama' => 'Data kepegawaian tenaga teknis', 'tp' => [1, 9, 10, 13, 20]],
            ['nama' => 'Data pencapaian kinerja', 'tp' => [2, 3, 5, 11, 12]],
            ['nama' => 'Laporan satuan kerja peradilan agama', 'tp' => [12, 14, 15, 23]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan', 'tp' => range(1, 25), 'semua' => true],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 25), 'semua' => true],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 25), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan', 'tp' => range(1, 25), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana', 'tp' => range(1, 25), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 25), 'semua' => true],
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
    // ID 410: Penata Layanan Operasional (Seksi Evaluasi dan Pelaporan)
    // ==========================================
    private function seedJab410(): void
    {
        $ut = $this->upsertUt(410, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => 'Kepala Seksi Evaluasi dan Pelaporan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan operasional pelayanan administrasi, meliputi perencanaan, pelaksanaan, pengendalian dan evaluasi layanan serta pengelolaan data dan dokumen administratif sesuai ketentuan peraturan perundang-undangan. Memastikan terselengaranya pelayanan/administrasi yang tertib, tepat waktu, efektif, efisien, dan berorientasi pada kepuasan pegawai.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => 'Pengalaman dibidang administrasi/pelayanan publik',
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Penata Layanan Operasional',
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian/Kepala Subdirektorat Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian/Kepala Seksi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
        ]);

        $tps = [
            ['nama' => 'Menyusun konsep surat dinas, nota dinas, disposisi, dan dokumen kedinasan lainnya', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Melakukan pencatatan, pengklasifikasian dan distribusi surat masuk dan surat keluar', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Mengarsipkan dokumen dan berkas sesuai sistem kearsipan yang berlaku', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Membantu penyusunan laporan kegiatan rutin dan insidental unit kerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 6],
            ['nama' => 'Menginput, memperbaharui dan mengolah data operasional pemerintahan melalui aplikasi atau sistem informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun rekapitulasi data kegiatan untuk bahan monitoring dan evaluasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyediakan data pendukung untuk kebutuhan pimpinan dan unit kerja terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Memberikan layanan administrasi kepada pegawai sesuai SOP unit kerja', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Membantu penanganan permohonan informasi, pengaduan atau konsultasi', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyampaikan informasi kegiatan/layanan secara tepat dan benar', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Membantu persiapan dan pelaksanaan rapat, pertemuan serta acara kedinasan (notulen, daftar hadir, konsumsi, perlengkapan)', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mendukung kegiatan koordinasi, kunjungan kerja dan agenda resmi lainnya', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 8],
            ['nama' => 'Melaksanakan tugas protokoler sederhana (penyambutan tamu, penyediaan ruang rapat)', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menginventarisasi, mendistribusikan dan memelihara sarana prasarana kantor', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 8],
            ['nama' => 'Mengajukan kebutuhan ATK dan logistik pendukung operasional', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 8],
            ['nama' => 'Menjaga kebersihan, ketertiban dan keamanan ruang', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun laporan kegiatan harian, mingguan atau bulanan sesuai arahan atasan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyampaikan laporan pertanggungjawaban pelaksanaan tugas sesuai format yang berlaku', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Berkoordinasi dengan rekan kerja dan instansi terkait dalam penyelesaian pekerjaan', 'satuan' => 'kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Memberikan masukan terkait perbaikan proses kerja administratif', 'satuan' => 'kegiatan', 'jml' => 12, 'jam' => 10],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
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
            ['nama' => 'Surat-menyurat dan dokumen administrasi (surat masuk dan surat keluar), nota dinas, disposisi, instruksi kerja, draf laporan kegiatan', 'tp' => [1, 4, 17, 18]],
            ['nama' => 'Data dan informasi operasional (data dari unit kerja/instansi terkait, informasi terkait pelaksanaan kegiatan kedinasan, arsip elektronik dan manual)', 'tp' => [3, 5, 6, 7, 8, 9, 10, 16, 19, 20]],
            ['nama' => 'Peraturan dan Ketentuan (Peraturan perundang-undangan yang relevan, SOP unit kerja, pedoman administrasi)', 'tp' => [8]],
            ['nama' => 'Formulir dan instrumen kerja (form daftar hadir/kegiatan, form permintaan atk, form pengarsipan atau pencatatan surat)', 'tp' => [2, 14, 15]],
            ['nama' => 'Agenda kegiatan kedinasan (jadwal rapat, pertemuan dan kunjungan kerja, undangan resmi dan notulen kegiatan)', 'tp' => [11, 12, 13]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [21]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 21), 'semua' => true],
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

    // ==========================================
    // ID 411: Pengolah Data dan Informasi (Seksi Evaluasi dan Pelaporan)
    // ==========================================
    private function seedJab411(): void
    {
        $ut = $this->upsertUt(411, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Tenaga Teknis Peradilan Agama Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Sub Direktorat Data dan Evaluasi',
            'pengawas' => 'Kepala Seksi Evaluasi dan Pelaporan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan teknis operasional yang meliputi pengumpulan, pencatatan, verifikasi, pengolahan, penyajian serta pemeliharaan data dan informasi, mendukung tersedianya data yang akurat, lengkap dan mutakhir sebagai dasar dalam perencanaan, pelaporan, monitoring, evaluasi serta pelayanan.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => 'Pengalaman dibidang administrasi/pelayanan publik',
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
        ]);

        $tps = [
            ['nama' => 'Mengumpulkan data dari unit kerja/instansi terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan verifikasi dan validasi data untuk menjamin kelengkapan dan kebenaran', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menginput dan mengolah data ke dalam sistem /aplikasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyusun rekapitulasi, tabel, grafik dan ringkasan', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Menyajikan data dan informasi dalam bentuk laporan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Melakukan pemeliharaan arsip data baik manual maupun elektronik', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 15],
            ['nama' => 'Membantu pengembangan dan pemanfaatan aplikasi pengolahan data', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 15],
            ['nama' => 'Menyusun laporan hasil pengolahan data dan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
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
            ['nama' => 'Data mentah dari unit kerja dan instansi terkait (data hasil survey,monitoring dan evaluasi)', 'tp' => [1, 2, 3, 4, 5, 6, 7, 8]],
            ['nama' => 'Dokumen Laporan dan arsip administrasi (Surat tugas, nota dinas, disposisi pimpinan, arsip manual maupun elektronik)', 'tp' => [1, 2, 3, 4, 5, 6, 7, 8]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [10]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data dan Informasi', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 10), 'semua' => true],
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