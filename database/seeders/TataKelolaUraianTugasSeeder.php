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

class TataKelolaUraianTugasSeeder extends Seeder
{
    /**
     * Seeder untuk seluruh 20 Formasi Jabatan di:
     * Sub Direktorat Tata Kelola (Ditbinmin Ditjen Badilag MA-RI)
     * Target IDs: 418 s/d 437
     * Dokumen sumber: FORM ANJAB ABK 2026 TATA KELOLA (89 halaman)
     */
    public function run(): void
    {
        DB::transaction(function () {
            // Unit 37: Sub Direktorat Tata Kelola
            $this->seedJab418(); // Kepala Sub Direktorat Tata Kelola (DJA.3.01)
            $this->seedJab419(); // Analis Kebijakan Ahli Muda
            $this->seedJab420(); // Perancang Peraturan Perundang-Undangan Ahli Muda

            // Unit 38: Seksi Tata Persidangan
            $this->seedJab421(); // Kepala Seksi Tata Persidangan (DJA.3.01.01)
            $this->seedJab422(); // Analis Kebijakan Ahli Pertama
            $this->seedJab423(); // Perancang Peraturan Perundang-Undangan Ahli Pertama
            $this->seedPenataLayanan(424, 'Kepala Seksi Tata Persidangan');
            $this->seedPengolahData(425, 'Kepala Seksi Tata Persidangan');
            $this->seedOperatorLayanan(426, 'Kepala Seksi Tata Persidangan', 14, 168);

            // Unit 39: Seksi Pelayanan Peradilan
            $this->seedJab427(); // Kepala Seksi Pelayanan Peradilan (DJA.3.01.02)
            $this->seedJab428(); // Analis Kebijakan Ahli Pertama
            $this->seedJab429(); // Perancang Peraturan Perundang-Undangan Ahli Pertama
            $this->seedPenataLayanan(430, 'Kepala Seksi Pelayanan Peradilan');
            $this->seedPengolahData(431, 'Kepala Seksi Pelayanan Peradilan');

            // Unit 40: Seksi Sarana Kerja Pengadilan
            $this->seedJab432(); // Kepala Seksi Sarana Kerja Pengadilan (DJA.3.01.03)
            $this->seedJab433(); // Analis Kebijakan Ahli Pertama
            $this->seedJab434(); // Perancang Peraturan Perundang-Undangan Ahli Pertama
            $this->seedPenataLayanan(435, 'Kepala Seksi Sarana Kerja Pengadilan');
            $this->seedPengolahData(436, 'Kepala Seksi Sarana Kerja Pengadilan');
            $this->seedOperatorLayanan(437, 'Kepala Seksi Sarana Kerja Pengadilan', 15, 180);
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

    private function defaultUpayaFisik(): string
    {
        return 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman Jarak Jauh, Ketajaman jarak dekat, Pengamatan secara mendalam, Melihat berbagai warna';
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
     * Penata Layanan Operasional (Kelas 15) - Digunakan oleh ID 424, 430, 435
     */
    private function seedPenataLayanan(int $jabId, string $pengawas): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian/Kepala Subdirektorat Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian/Kepala Seksi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Penata Layanan Operasional',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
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
            ['nama' => 'Membantu penyusunan laporan kegiatan rutin dan insidental unit kerja', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Menginput, memperbaharui dan mengolah data operasional pemerintahan melalui aplikasi atau sistem informasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Menyusun rekapitulasi data kegiatan untuk bahan monitoring dan evaluasi', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Memberikan layanan administrasi kepada pegawai sesuai SOP unit kerja', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Membantu penanganan permohonan informasi, pengaduan atau konsultasi', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Menyampaikan informasi kegiatan/layanan secara tepat dan benar', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 15],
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
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Penata Layanan Operasional', 'tp' => range(1, 14), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Penata Layanan Operasional', 'tp' => range(1, 14), 'semua' => true],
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

    /**
     * Pengolah Data dan Informasi (Kelas 13) - Digunakan oleh ID 425, 431, 436
     */
    private function seedPengolahData(int $jabId, string $pengawas): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang pengolah data dan informasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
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

    /**
     * Operator Layanan Operasional (Kelas 11) - Digunakan oleh ID 426 dan 437
     */
    private function seedOperatorLayanan(int $jabId, string $pengawas, int $jam, int $totalJam): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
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
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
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
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai wana',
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

        $jmlTP6 = ($jabId === 437) ? 6 : 12;

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyiapkan kendaraan dinas sebelum digunakan untuk mendukung mobilitas pimpinan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Mengemudikan kendaraan dinas untuk mengantar dan menjemput pimpinan sesuai jadwal dan tujuan yang ditetapkan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Memastikan keselamatan, keamanan, kenyamanan, dan ketepatan waktu selama perjalanan pimpinan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Memeriksa kondisi kendaraan secara rutin, meliputi bahan bakar, oli, ban, rem, lampu, dan perlengkapan keselamatan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menjaga kebersihan, kerapian, dan kesiapan kendaraan dinas.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menentukan dan menyesuaikan rute perjalanan berdasarkan tujuan, kondisi lalu lintas, dan pertimbangan keamanan.', 'satuan' => 'Kegiatan', 'jml' => $jmlTP6, 'jam' => $jam],
            ['nama' => 'Memberikan pelayanan dan dukungan operasional kepada pimpinan selama pelaksanaan perjalanan atau kegiatan kedinasan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Melaksanakan perawatan ringan kendaraan dan melaporkan kerusakan atau gangguan kendaraan kepada atasan/petugas yang berwenang.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Mengelola pencatatan penggunaan kendaraan, perjalanan, bahan bakar, dan pemeliharaan kendaraan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Melaksanakan koordinasi terkait jadwal, lokasi, dan kebutuhan transportasi pimpinan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menjaga kerahasiaan informasi dan pembicaraan pimpinan yang diketahui selama melaksanakan tugas.', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => $jam],
            ['nama' => 'Melaksanakan tugas operasional lainnya yang diberikan oleh pimpinan sesuai dengan tugas dan fungsi jabatan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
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
     * ID 418: Kepala Sub Direktorat Tata Kelola (DJA.3.01, Kelas 22)
     */
    private function seedJab418(): void
    {
        $ut = $this->upsertUt(418, [
            'kode_jabatan' => 'DJA.3.01',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan penyiapan bahan perumusan kebijakan, standar, norma, kriteria dan prosedur,d sosialisasi/bimbingan teknis serta pelaksanaan tata kerja dan tata kelola pengadilan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKA atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun',
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang Sub Direktorat Tata Kelola',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang Sub Direktorat Tata Kelola',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan kegiatan subdit tata kelola',
                'Memastikan terwujudnya koordinasi antar seksi pada subdit tata kelola',
                'Memantau pelaksanaan tupoksi dan pelaksanaan program kerja',
                'Memantau pelaksanaan kegiatan',
                'Memantau pelaksanaan koordinasi dengan para stakeholder',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Sub Direktorat Tata Kelola',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'S', 'T', 'V'],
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
            ['nama' => 'Mengkoordinir penyelesaian dan penerbitan NSPK terkait tata persidangan, pelayanan peradilan dan sarana kerja pengadilan', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 50],
            ['nama' => 'Mengkoordinir pelaksanaan sosialisasi pedoman implementasi restorative justice perkara jinayah', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Mengkoordinir pelaksanaan pembinaan pemberian layanan pengadilan bagi penyandang disabilitas', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Mereviu draft bahan laporan hasil penilaian triwulan terkait inovasi penghargaan dan sarana PTSP', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Mengkoordinir supervisi pelaksanaan layanan bantuan hukum di Pengadilan', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Mengkoordinir penyediaan media informasi Pengadilan bagi penyandang disabilitas', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Mereviu dokumen laporan reinventarisasi dan identifikasi kebutuhan sarana kerja pengadilan', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Mereviu dokumen laporan updating dan tabulasi data sarana dan prasarana kerja pengadilan', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Mereviu dokumen E-Legalisasi permohonan akta cerai', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['NSPK', 'Dokumen'],
            ['Laporan sosialisasi implementasi restorative justice perkara jinayah', 'Laporan'],
            ['Laporan sosialisasi pembinaan pemberian layanan pengadilan bagi penyandang disabilitas', 'Laporan'],
            ['Laporan Hasil Penilaian triwulan', 'Laporan'],
            ['Laporan sosialisasi supervisi pelaksanaan layanan bantuan hukum di Pengadilan', 'Laporan'],
            ['Laporan penyediaan media informasi Pengadilan bagi penyandang disabilitas', 'Laporan'],
            ['Laporan reinventarisasi dan identifikasi kebutuhan sarana kerja pengadilan', 'Laporan'],
            ['Laporan updating dan tabulasi data sarana dan prasarana kerja pengadilan', 'Laporan'],
            ['Hasil Reviu persyaratan E-Legalisasi Akta Cerai', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi terkait dengan tata persidangan, pelayanan peradilan dan sarana kerja pengadilan', 'tp' => [1]],
            ['nama' => 'Materi sosialisasi', 'tp' => [2, 3]],
            ['nama' => 'Daftar Inventarisasi Masalah (DIM)', 'tp' => [2, 3]],
            ['nama' => 'Kebijakan terbaru', 'tp' => [5]],
            ['nama' => 'Laporan kinerja satker', 'tp' => [4]],
            ['nama' => 'Data layanan bantuan hukum', 'tp' => [5]],
            ['nama' => 'Alat bantu komunikasi disabilitas', 'tp' => [6]],
            ['nama' => 'Data Reinventarisasi dan kebutuhan sarana kerja seluruh satker pengadilan agama', 'tp' => [7]],
            ['nama' => 'Data updating dan tabulasi sarana dan prasarana kerja seluruh satker pengadilan agama', 'tp' => [8]],
            ['nama' => 'Peraturan terkait E-Legalisasi akta cerai terbaru', 'tp' => [9]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [4, 10]],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 10), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 419: Analis Kebijakan Ahli Muda (Subdit Tata Kelola, Kelas 18)
     */
    private function seedJab419(): void
    {
        $ut = $this->upsertUt(419, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan kajian, perumusan, dan advokasi kebijakan di bidang tata kerja dan tata kelola pengadilan, khususnya terkait tata persidangan, pelayanan peradilan, dan standarisasi sarana kerja pengadilan di lingkungan Peradilan Agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait'],
            'pengalaman_kerja' => "- Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir\n- Memiliki pengalaman dalam pelaksanaan tugas dibidang analisis dan advokasi kebijakan paling singkat 2 (dua) tahun",
            'tanggung_jawab' => [
                'Ketepatan identifikasi isu dan masalah dalam pelayanan peradilan',
                'Validitas dan reliabilitas data dalam penyusunan model kebijakan sarana kerja.',
                'Kualitas dan objektivitas rekomendasi kebijakan (policy brief) yang disampaikan kepada pimpinan.',
            ],
            'wewenang' => [
                'Meminta data terkait tata persidangan dan pelayanan dari pengadilan tingkat banding dan pertama.',
                'Menentukan metodologi analisis kebijakan yang akan digunakan.',
                'Memberikan usulan dan alternatif kebijakan penataan tata kelola pengadilan kepada pimpinan.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata kelola pengadilan.'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan dan advokasi kebijakan di bidang tata kerja dan tata kelola pengadilan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D5'],
            'fungsi_orang' => ['O1', 'O2', 'O6', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 18,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyediakan informasi rumusan isu-isu publik terkait tata persidangan, pelayanan peradilan, dan sarana kerja pengadilan', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 350],
            ['nama' => 'Merumuskan model kebijakan tentang standar pelayanan peradilan agama dan inovasi layanan publik bagi masyarakat pencari keadilan.', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 350],
            ['nama' => 'Melaksanakan pemantauan dan evaluasi implementasi kebijakan terkait tata persidangan, pelayanan peradilan dan sarana kerja pengadilan', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 350],
            ['nama' => 'Menyusun rekomendasi kebijakan terkait peningkatan mutu tata kelola peradilan agama', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 350],
            ['nama' => 'Melaksanakan uji publik (konsultasi/FGD) rancangan kebijakan tata kerja pengadilan agama bersama para pimpinan dan aparatur pengadilan tingkat banding/pertama.', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 100],
            ['nama' => 'Menyusun bahan advokasi kebijakan (bahan presentasi, infografis, atau naskah pidato) terkait standarisasi pelayanan peradilan.', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 350],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['Naskah rumusan isu-isu publik di bidang tata kelola pengadilan.', 'Dokumen'],
            ['Dokumen model/desain kebijakan pelayanan peradilan dan tata kelola pengadilan', 'Dokumen'],
            ['Laporan hasil pemantauan dan evaluasi implementasi kebijakan terkait tata kelola peradilan agama', 'Dokumen'],
            ['Dokumen Rekomendasi Kebijakan (Policy Brief/Memo Kebijakan/ Telaah Staf)', 'Dokumen'],
            ['Laporan uji publik rancangan tata kelola sarana kerja pengadilan', 'Dokumen'],
            ['Dokumen bahan advokasi kebijakan (modul, presentasi)', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi terkait dengan tata persidangan, pelayanan peradilan dan sarana kerja pengadilan', 'tp' => [1, 2, 4, 6]],
            ['nama' => 'Materi sosialisasi', 'tp' => [5]],
            ['nama' => 'Daftar Inventarisasi Masalah (DIM)', 'tp' => [1, 2, 4, 6]],
            ['nama' => 'Laporan kinerja satker', 'tp' => [3, 6]],
            ['nama' => 'Data layanan bantuan hukum', 'tp' => [1, 2, 4, 6]],
            ['nama' => 'Data Reinventarisasi dan kebutuhan sarana kerja seluruh satker pengadilan agama', 'tp' => [1, 4, 6]],
            ['nama' => 'Data updating dan tabulasi sarana dan prasarana kerja seluruh satker pengadilan agama', 'tp' => [1, 4, 6]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 7), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 420: Perancang Peraturan Perundang-Undangan Ahli Muda (Subdit Tata Kelola, Kelas 16)
     */
    private function seedJab420(): void
    {
        $ut = $this->upsertUt(420, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan kegiatan penyiapan, perumusan, penyusunan, harmonisasi, dan evaluasi rancangan peraturan perundang-undangan, surat keputusan, serta pedoman kerja, dengan fokus pada standarisasi tata persidangan, pelayanan peradilan, dan pemenuhan sarana kerja pengadilan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait'],
            'pengalaman_kerja' => "- Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir\n- Memiliki pengalaman dalam pelaksanaan tugas dibidang perancangan produk hukum, penelaahan regulasi, atau administrasi kepaniteraan/hukum paling singkat 2 (dua) tahun",
            'tanggung_jawab' => [
                'Keakuratan konsideran ("Menimbang" dan "Mengingat") dan redaksional pasal-pasal dalam draf peraturan.',
                'Kesesuaian rancangan kebijakan dengan hierarki perundang-undangan yang lebih tinggi (asas lex superior derogat legi inferiori ).',
                'Kualitas dan objektivitas argumen hukum dalam memorandum atau legal opinion.',
            ],
            'wewenang' => [
                'Mengusulkan perbaikan redaksional, perubahan substansi, atau pembatalan suatu draf kebijakan yang dinilai cacat hukum/bertentangan dengan regulasi di atasnya.',
                'Meminta kelengkapan dokumen pendukung dan referensi aturan kepada unit pengusul kebijakan.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata kelola pengadilan.'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Sub Direktorat Tata Kelola',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D5'],
            'fungsi_orang' => ['O1', 'O2', 'O6', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 16,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyusun konsepsi atau draf awal Surat Keputusan, Surat Edaran, atau Pedoman Teknis terkait standarisasi tata kelola pelayanan peradilan agama.', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 200],
            ['nama' => 'Melakukan pengharmonisasian, pembulatan, dan pemantapan konsepsi rancangan kebijakan/SOP sarana kerja pengadilan agar tidak bertentangan dengan regulasi Mahkamah Agung', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 200],
            ['nama' => 'Menyusun penjelasan, keterangan, atau landasan yuridis, sosiologis, dan filosofis (termasuk Naskah Akademik) untuk usulan pembentukan pedoman tata persidangan, layanan peradilan, serta sarana kerja pengadilan', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 200],
            ['nama' => 'Menyusun pendapat hukum (Legal Opinion ), telaahan staf, atau memorandum hukum atas isu-isu atau permasalahan teknis regulasi tata kerja peradilan agama', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 200],
            ['nama' => 'Mengevaluasi dan menganalisis instrumen hukum atau pedoman tata kelola peradilan agama yang sedang berlaku untuk memberikan rekomendasi perubahan atau pencabutan', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 200],
            ['nama' => 'Menyiapkan bahan dan merumuskan risalah rapat dalam rangka pembahasan rancangan instrumen hukum', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 200],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['Draf konsepsi instrumen hukum internal (SK, SE, Pedoman, SOP)', 'Dokumen'],
            ['Dokumen atau matriks hasil pengharmonisasian dan sinkronisasi', 'Dokumen'],
            ['Naskah Akademik atau dokumen penjelasan latar belakang regulasi', 'Dokumen'],
            ['Laporan hasil analisis dan evaluasi instrumen hukum layanan', 'Dokumen'],
            ['Dokumen pendapat hukum (Legal Opinion) dan memorandum dinas formal', 'Dokumen'],
            ['Risalah rapat pembahasan draf peraturan atau kebijakan teknis', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi terkait dengan tata persidangan, pelayanan peradilan dan sarana kerja pengadilan', 'tp' => [1, 2, 3, 4, 5]],
            ['nama' => 'Materi sosialisasi', 'tp' => [5]],
            ['nama' => 'Daftar Inventarisasi Masalah (DIM)', 'tp' => [1, 2, 4, 5]],
            ['nama' => 'Hierarki Peraturan Perundang-undangan (UU, PP, Perpres).', 'tp' => [2]],
            ['nama' => 'Literatur hukum, putusan yurisprudensi, dan risalah rapat', 'tp' => [1, 3, 4, 6]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 7), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 421: Kepala Seksi Tata Persidangan (DJA.3.01.01, Kelas 19)
     */
    private function seedJab421(): void
    {
        $ut = $this->upsertUt(421, [
            'kode_jabatan' => 'DJA.3.01.01',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan penyiapan bahan perumusan kebijakan, standar, norma, kriteria dan prosedur dan bimbingan teknis bidang tata persidangan',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun',
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang tata persidangan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang tata persidangan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan kegiatan seksi tata persidangan',
                'Memastikan terwujudnya koordinasi antar seksi pada seksi tata persidangan',
                'Memantau pelaksanaan tupoksi dan pelaksanaan program kerja',
                'Memantau pelaksanaan kegiatan',
                'Memantau pelaksanaan koordinasi dengan para stakeholder',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Tata Kelola, Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan kegiatan di bidang kelola tata persidangan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'S'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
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
            ['nama' => 'Menyiapkan bahan dokumen administrasi terkait tata persidangan', 'satuan' => 'Dokumen', 'jml' => 25, 'jam' => 50],
            ['nama' => 'Menyiapkan bahan penyusunan pedoman pelaksanaan putusan dilingkungan pengadilan agama', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Menyiapkan bahan administrasi kegiatan implementasi restorative justice perkara jinayah', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Menyiapkan bahan administrasi kegiatan pemberian layanan pengadilan bagi penyandang disabilitas', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
            ['nama' => 'Menyiapkan bahan laporan penilaian triwulan terkait inovasi', 'satuan' => 'Laporan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['NSPK', 'Dokumen'],
            ['Laporan sosialisasi implementasi restorative justice perkara jinayah', 'Laporan'],
            ['Laporan sosialisasi pembinaan pemberian layanan pengadilan bagi penyandang disabilitas', 'Laporan'],
            ['Laporan Hasil Penilaian triwulan', 'Laporan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi terkait dengan tata persidangan', 'tp' => [1, 2]],
            ['nama' => 'Materi sosialisasi', 'tp' => [5, 6]],
            ['nama' => 'Daftar Inventarisasi Masalah (DIM)', 'tp' => [5, 6]],
            ['nama' => 'Laporan kinerja satker', 'tp' => [5]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [6]],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 6), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 422: Analis Kebijakan Ahli Pertama (Seksi Tata Persidangan, Kelas 17)
     */
    private function seedJab422(): void
    {
        $ut = $this->upsertUt(422, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => 'Kepala Seksi Tata Persidangan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Mengumpulkan, mengolah, dan mendokumentasikan data serta informasi pendukung untuk tahap perumusan, implementasi, dan advokasi kebijakan di bidang tata tata persidangan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait'],
            'pengalaman_kerja' => '- Minimal memiliki pemahaman dasar terkait administrasi birokrasi atau layanan peradilan.',
            'tanggung_jawab' => [
                'Keakuratan, kelengkapan, dan kerapian data tata kelola peradilan yang dikumpulkan.',
                'Kesesuaian pengolahan data dengan metode yang diinstruksikan oleh analis tingkat di atasnya (Ahli Muda/Madya).',
                'Keamanan dan kemudahan akses terhadap dokumentasi naskah kebijakan yang telah disahkan.',
            ],
            'wewenang' => [
                'Meminta data dukung dasar (seperti laporan berkala atau profil satuan kerja) ke pengadilan tingkat banding dan tingkat pertama melalui jalur administratif yang berlaku.',
                'Menyajikan draf olahan data dalam format tabel atau visualisasi awal sebelum diverifikasi pimpinan.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata persidangan pengadilan.'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang Sub Direktorat Tata Kelola',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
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
            ['nama' => 'Mengumpulkan data primer dan sekunder terkait isu-isu tata persidangan pengadilan tingkat pertama dan banding.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Mengolah data kualitatif maupun kuantitatif menggunakan tabulasi spreadsheet terkait permasalahan tata persidangan peradilan agama.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Mengklasifikasikan bahan literatur, referensi, atau regulasi yang berkaitan dengan standar operasional prosedur (SOP) tata persidangan .', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Mendokumentasikan naskah kebijakan, pedoman, atau surat edaran terkait administrasi persidangan peradilan agar tersusun rapi secara fisik maupun digital.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Menyiapkan bahan advokasi kebijakan tingkat dasar, seperti menyusun draft awal materi presentasi atau infografis sederhana mengenai tata tertib persidangan atau standar pelayanan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Berpartisipasi dan menyusun notulensi rapat, Focus Group Discussion (FGD), atau uji publik terkait penyusunan kebijakan tata persidangan peradilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 10],
        ]);

        $this->saveHk($ut->id, [
            ['Laporan pengumpulan data isu terkait tata persidangan peradilan.', 'Dokumen'],
            ['Dokumen olahan data komparasi layanan (dalam bentuk tabel terstruktur).', 'Dokumen'],
            ['Matriks klasifikasi referensi kebijakan.', 'Dokumen'],
            ['Dokumen pendokumentasian naskah/arsip pedoman kerja.', 'Dokumen'],
            ['Bahan advokasi kebijakan tingkat dasar (draf visual atau presentasi).', 'Dokumen'],
            ['Notulensi rapat/FGD perumusan tata persidangan peradilan.', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi terkait dengan tata persidangan, pelayanan peradilan dan sarana kerja pengadilan', 'tp' => [3, 5]],
            ['nama' => 'Daftar Inventarisasi Masalah (DIM)', 'tp' => [1, 2, 5]],
            ['nama' => 'Laporan kinerja satker', 'tp' => [1, 2, 4, 5]],
            ['nama' => 'Materi Sosialisasi', 'tp' => [6]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [7]],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 7), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 423: Perancang Peraturan Perundang-Undangan Ahli Pertama (Seksi Tata Persidangan, Kelas 16)
     */
    private function seedJab423(): void
    {
        $ut = $this->upsertUt(423, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => 'Kepala Seksi Tata Persidangan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan kegiatan penyiapan bahan, pengumpulan literatur hukum, penyusunan draf awal instrumen hukum, dan penyusunan risalah rapat terkait perumusan kebijakan, standar, norma, kriteria, prosedur, serta bimbingan teknis di bidang tata persidangan (seperti e-litigasi, tata tertib persidangan, dan administrasi penyelesaian perkara).',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Pelatihan Dasar CPNS'],
            'pengalaman_kerja' => 'Memahami dasar-dasar legal drafting dan administrasi hukum/peradilan.',
            'tanggung_jawab' => [
                'Keakuratan, kelengkapan, dan validitas referensi hukum acara yang dikumpulkan.',
                'Kesesuaian tata naskah draf awal instrumen hukum tata persidangan dengan kaidah legal drafting baku.',
                'Kerapian dan kelengkapan arsip risalah/notulensi rapat perumusan kebijakan tata persidangan.',
            ],
            'wewenang' => [
                'Meminta data dukung terkait praktik tata persidangan kepada satuan kerja daerah guna memperkaya bahan kajian hukum.',
                'Menyajikan rumusan risalah rapat dan usulan draf awal kebijakan persidangan kepada pejabat di atasnya.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata kelola pengadilan.'],
                ['jabatan' => 'Kepala Seksi Pelayanan Peradilan', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Pelaporan tugas, serah terima draf awal, dan penerimaan arahan penyusunan bahan hukum'],
                ['jabatan' => 'Perancang Peraturan Ahli Muda/Madya', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Koordinasi teknis legal drafting, asistensi perumusan norma hukum, dan mentoring.'],
                ['jabatan' => 'Hakim / Panitera / Pelaksana', 'unit_kerja' => 'Pengadilan Tingkat Banding & Pertama', 'hubungan' => 'Pengumpulan bahan kajian hukum terkait kendala operasional pelayanan peradilan di lapangan.'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Penguasaan tata naskah dinas, kemampuan legal drafting dasar, pemahaman hukum acara peradilan, dan riset literatur.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D5'],
            'fungsi_orang' => ['O1', 'O2', 'O6', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 16,
            'waktu_efektif' => 1300,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Mengumpulkan dan menginventarisasi bahan hukum (peraturan, yurisprudensi, SEMA, Perma) untuk penyiapan bahan perumusan kebijakan dan standar prosedur di bidang tata persidangan', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyusun draf awal instrumen hukum, pedoman teknis, tata tertib sidang, atau alur tata cara (flowchart SOP) administrasi tata persidangan elektronik maupun konvensional.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Mengumpulkan dan mengolah bahan/data dukung untuk penyusunan Naskah Akademik atau dokumen penjelasan terkait inovasi tata persidangan perdata agama.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyiapkan bahan telaahan dan melakukan inventarisasi peraturan perundang-undangan hukum acara yang sudah ada untuk sinkronisasi atau rekomendasi pembaruan.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Mengonsep draf nota dinas atau surat resmi terkait permohonan data persidangan dari daerah, penyampaian draf peraturan, atau penyiapan bimbingan teknis tata persidangan.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyiapkan materi, mencatat, dan merumuskan risalah/notulensi rapat pembahasan rancangan instrumen hukum atau evaluasi standar tata persidangan bersama unit kerja terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['Kumpulan bahan literatur dan laporan inventarisasi aturan hukum', 'Laporan'],
            ['Draf awal rancangan peraturan, pedoman, surat edaran, atau flowchart SOP', 'Dokumen'],
            ['Bahan dasar penyusunan Naskah Akademik.', 'Dokumen'],
            ['Matriks pemetaan atau inventarisasi aturan layanan peradilan', 'Dokumen'],
            ['Draf memorandum hukum/nota dinas penyiapan bimbingan teknis.', 'Dokumen'],
            ['Notulensi/risalah rapat penyusunan regulasi tata persidangan.', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Hukum Acara Perdata Agama, Perma (misal: Perma e-Litigasi), SEMA, dan regulasi persidangan lainnya.', 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Daftar Inventarisasi Masalah (DIM)', 'tp' => [2, 4, 5, 6]],
            ['nama' => 'Data usulan SOP atau kendala tata persidangan dari pengadilan daerah.', 'tp' => [2]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 6), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 427: Kepala Seksi Pelayanan Peradilan (DJA.3.01.02, Kelas 19)
     */
    private function seedJab427(): void
    {
        $ut = $this->upsertUt(427, [
            'kode_jabatan' => 'DJA.3.01.02',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan penyiapan bahan perumusan kebijakan standar, norma, kriteria, prosedur, dan bimbingan teknis di bidang pelayanan peradilan',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun',
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang pelayanan peradilan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang pelayanan peradilan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan kegiatan seksi pelayanan peradilan',
                'Memastikan terwujudnya koordinasi antar seksi pada seksi pelayanan peradilan',
                'Memantau pelaksanaan tupoksi dan pelaksanaan program kerja',
                'Memantau pelaksanaan kegiatan',
                'Memantau pelaksanaan koordinasi dengan para stakeholder',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Tata Kelola, Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang pelayanan peradilan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'S'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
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
            ['nama' => 'Menyiapkan bahan dokumen pengelolaan naskah dinas terkait pelayanan peradilan', 'satuan' => 'Dokumen', 'jml' => 25, 'jam' => 50],
            ['nama' => 'Menyiapkan bahan supervisi pelaksanaan layanan bantuan hukum di pengadilan', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Menyiapkan bahan pembinaan pemberian layanan bagi penyandang disabilitas', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Menyiapkan bahan penyediaan media informasi pengadilan bagi penyandang disabilitas', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 20],
            ['nama' => 'Menyiapkan laporan hasil penilaian triwulan penghargaan yang diterima pengadilan', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['NSPK', 'Dokumen'],
            ['Laporan sosialisasi supervisi pelaksanaan layanan bantuan hukum di Pengadilan', 'Laporan'],
            ['Laporan sosialisasi pembinaan pemberian layanan pengadilan bagi penyandang disabilitas', 'Laporan'],
            ['Laporan penyediaan media informasi Pengadilan bagi penyandang disabilitas', 'Laporan'],
            ['Laporan Hasil Penilaian triwulan', 'Laporan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi terkait pelayanan peradilan', 'tp' => [1]],
            ['nama' => 'Kebijakan terbaru', 'tp' => [2]],
            ['nama' => 'Materi Sosialisasi', 'tp' => [3]],
            ['nama' => 'Daftar Inventarisasi Masalah (DIM)', 'tp' => [3]],
            ['nama' => 'Alat bantu komunikasi disabilitas', 'tp' => [4]],
            ['nama' => 'Data layanan bantuan hukum', 'tp' => [2]],
            ['nama' => 'Laporan kinerja satker', 'tp' => [5]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [6]],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 6), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 428: Analis Kebijakan Ahli Pertama (Seksi Pelayanan Peradilan, Kelas 17)
     */
    private function seedJab428(): void
    {
        $ut = $this->upsertUt(428, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => 'Kepala Seksi Pelayanan Peradilan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan analisis kebijakan di bidang pelayanan peradilan agama melalui pengumpulan dan pengolahan data, identifikasi permasalahan, telaahan kebijakan, penyusunan alternatif dan bahan rekomendasi kebijakan, serta monitoring dan evaluasi pelaksanaan kebijakan untuk mendukung peningkatan kualitas pelayanan peradilan agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait'],
            'pengalaman_kerja' => '- Minimal memiliki pemahaman dasar terkait administrasi birokrasi atau layanan peradilan.',
            'tanggung_jawab' => [
                'Keakuratan data dan informasi yang digunakan dalam analisis.',
                'Ketepatan hasil pengolahan dan analisis kebijakan.',
                'Kesesuaian hasil telaahan dengan ketentuan yang berlaku.',
                'Ketepatan waktu penyelesaian bahan kebijakan.',
                'Kerahasiaan data dan dokumen kedinasan.',
                'Kelengkapan dokumentasi hasil analisis dan evaluasi.',
            ],
            'wewenang' => [
                'Meminta data dan informasi yang diperlukan sesuai kewenangan.',
                'Mengakses dokumen dan data pelayanan sesuai ketentuan.',
                'Melakukan koordinasi dengan unit kerja terkait.',
                'Melakukan telaahan dan analisis terhadap data pelayanan.',
                'Menyampaikan masukan dan alternatif kebijakan kepada atasan.',
                'Menyusun bahan rekomendasi berdasarkan hasil analisis.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata persidangan pengadilan.'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mengidentifikasi dan menganalisis permasalahan kebijakan, mengumpulkan dan mengolah data pelayanan peradilan, melakukan telaahan regulasi, menyusun alternatif dan rekomendasi kebijakan, menyusun policy brief, melaksanakan monitoring dan evaluasi kebijakan, mengoperasikan aplikasi pengolahan data, menyajikan informasi secara analitis, serta melakukan koordinasi dan komunikasi kebijakan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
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
            ['nama' => 'Mengidentifikasi permasalahan kebijakan dalam penyelenggaraan pelayanan peradilan agama berdasarkan data dan informasi yang tersedia.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengumpulkan data dan informasi terkait pelaksanaan pelayanan peradilan pada Pengadilan Agama dan Pengadilan Tinggi Agama.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menginventarisasi peraturan perundang-undangan, kebijakan, pedoman, dan standar pelayanan yang berkaitan dengan pelayanan peradilan agama.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengolah data dan informasi pelayanan peradilan sebagai bahan analisis kebijakan.', 'satuan' => 'Data', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan telaahan terhadap permasalahan pelayanan peradilan berdasarkan ketentuan yang berlaku.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis permasalahan pelaksanaan kebijakan pelayanan peradilan agama.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi faktor penyebab dan dampak permasalahan dalam penyelenggaraan pelayanan peradilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi alternatif kebijakan dalam penyelesaian permasalahan pelayanan peradilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun bahan rekomendasi kebijakan berdasarkan hasil analisis pelayanan peradilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun bahan policy brief terkait isu strategis pelayanan peradilan agama.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan pemantauan terhadap pelaksanaan kebijakan pelayanan peradilan pada satuan kerja.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengolah hasil monitoring pelaksanaan pelayanan peradilan sebagai bahan evaluasi kebijakan.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi kendala dan permasalahan implementasi kebijakan pelayanan peradilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun bahan evaluasi kebijakan pelayanan peradilan berdasarkan hasil monitoring dan data pendukung.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun bahan penyempurnaan kebijakan pelayanan peradilan berdasarkan hasil evaluasi.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan koordinasi dengan unit kerja terkait dalam memperoleh data dan informasi pelayanan peradilan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan konsultasi dengan satuan kerja peradilan agama terkait permasalahan penyelenggaraan pelayanan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyiapkan bahan rapat, forum koordinasi, dan pembahasan kebijakan pelayanan peradilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mendokumentasikan hasil analisis, telaahan, monitoring, dan evaluasi kebijakan pelayanan peradilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun laporan pelaksanaan kegiatan analisis kebijakan bidang pelayanan peradilan.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
        ]);

        $this->saveHk($ut->id, [
            ['Identifikasi permasalahan kebijakan', 'Dokumen'],
            ['Data dan informasi pelayanan peradilan', 'Dokumen'],
            ['Inventarisasi regulasi/kebijakan', 'Dokumen'],
            ['Data terolah', 'Data'],
            ['Telaahan kebijakan', 'Dokumen'],
            ['Hasil analisis', 'Dokumen'],
            ['Analisis permasalahan', 'Dokumen'],
            ['Alternatif kebijakan', 'Dokumen'],
            ['Bahan rekomendasi', 'Dokumen'],
            ['Policy brief', 'Dokumen'],
            ['Hasil monitoring', 'Dokumen'],
            ['Hasil pengolahan monitoring', 'Laporan'],
            ['Identifikasi kendala', 'Dokumen'],
            ['Bahan evaluasi', 'Laporan'],
            ['Bahan penyempurnaan kebijakan', 'Dokumen'],
            ['Hasil koordinasi', 'Kegiatan'],
            ['Hasil konsultasi', 'Kegiatan'],
            ['Bahan rapat/koordinasi', 'Dokumen'],
            ['Dokumentasi kebijakan', 'Dokumen'],
            ['Laporan kegiatan', 'Laporan'],
            ['Laporan kegiatan', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Peraturan perundang-undangan', 'tp' => [1, 4]],
            ['nama' => 'Data pelayanan Pengadilan Agama', 'tp' => [2, 6]],
            ['nama' => 'Laporan pelaksanaan pelayanan', 'tp' => [5, 6, 7, 8]],
            ['nama' => 'Data survei pelayanan', 'tp' => [10, 11, 12, 13]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 21), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 429: Perancang Peraturan Perundang-Undangan Ahli Pertama (Seksi Pelayanan Peradilan, Kelas 17)
     */
    private function seedJab429(): void
    {
        $ut = $this->upsertUt(429, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => 'Kepala Seksi Pelayanan Peradilan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan kegiatan penyiapan bahan, pengumpulan literatur hukum, penyusunan draf awal instrumen hukum, dan penyusunan risalah rapat terkait perumusan kebijakan, standar, norma, kriteria, prosedur, serta bimbingan teknis di bidang pelayanan peradilan',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Pelatihan dasar CPNS'],
            'pengalaman_kerja' => 'Memahami dasar-dasar legal drafting dan administrasi hukum/peradilan.',
            'tanggung_jawab' => [
                'Keakuratan, kelengkapan, dan kebaruan (up-to-date ) bahan rujukan hukum yang dikumpulkan.',
                'Kesesuaian tata naskah draf awal instrumen hukum dengan kaidah legal drafting dasar (UU No. 12 Tahun 2011).',
                'Kerapian dan kelengkapan arsip risalah/notulensi rapat perumusan kebijakan.',
            ],
            'wewenang' => [
                'Meminta data dukung terkait praktik pelayanan peradilan kepada satuan kerja daerah guna memperkaya bahan kajian hukum.',
                'Menyajikan rumusan risalah rapat dan usulan draf awal SOP kepada pejabat di atasnya.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata kelola pengadilan.'],
                ['jabatan' => 'Kepala Seksi Pelayanan Peradilan', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Pelaporan tugas, serah terima draf awal, dan penerimaan arahan penyusunan bahan hukum'],
                ['jabatan' => 'Perancang Peraturan Ahli Muda/Madya', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Koordinasi teknis legal drafting, asistensi perumusan norma hukum, dan mentoring.'],
                ['jabatan' => 'Hakim / Panitera / Pelaksana', 'unit_kerja' => 'Pengadilan Tingkat Banding & Pertama', 'hubungan' => 'Pengumpulan bahan kajian hukum terkait kendala operasional pelayanan peradilan di lapangan.'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Menguasai keterampilan perancangan dan penyusunan peraturan perundang-undangan, legal drafting, analisis dan harmonisasi peraturan, interpretasi hukum, penyusunan telaahan hukum, penelusuran bahan hukum, pengungkapan dokumen hukum, pengolahan data dan informasi hukum, komunikasi dan koordinasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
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
            ['nama' => 'Mengumpulkan dan menginventarisasi bahan hukum (peraturan, yurisprudensi, literatur) untuk penyiapan bahan perumusan kebijakan dan standar prosedur di bidang pelayanan peradilan', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Mengumpulkan dan mengolah bahan/data dukung untuk penyusunan Naskah Akademik atau dokumen penjelasan terkait inovasi standar pelayanan peradilan bagi masyarakat pencari keadilan.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyiapkan bahan telaahan dan melakukan inventarisasi peraturan perundang-undangan/SOP pelayanan publik yang sudah ada untuk proses harmonisasi atau pencabutan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Mengonsep draf nota dinas atau surat resmi terkait permohonan data hukum, penyampaian draf peraturan, atau pemberian bimbingan teknis di bidang pelayanan peradilan.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyiapkan materi, mencatat, dan merumuskan risalah/notulensi rapat pembahasan rancangan instrumen hukum atau evaluasi standar layanan pengadilan bersama unit kerja terkait.', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['Laporan pengumpulan bahan literatur hukum', 'Laporan'],
            ['Dokumen atau matriks hasil pengharmonisasian dan sinkronisasi peraturan', 'Dokumen'],
            ['Draf awal rancangan peraturan, pedoman, surat edaran, atau flowchart SOP', 'Dokumen'],
            ['Bahan dasar penyusunan Naskah Akademik.', 'Dokumen'],
            ['Matriks pemetaan atau inventarisasi aturan layanan publik', 'Dokumen'],
            ['Draf memorandum hukum/nota dinas penyiapan bimbingan teknis.', 'Dokumen'],
            ['Notulensi/risalah rapat penyusunan regulasi.', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi terkait dengan tata persidangan, pelayanan peradilan dan sarana kerja pengadilan', 'tp' => [1, 2, 3]],
            ['nama' => 'Materi sosialisasi', 'tp' => [5]],
            ['nama' => 'Data usulan SOP atau kendala layanan peradilan dari satuan kerja di daerah.', 'tp' => [1, 3, 4]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 6), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 432: Kepala Seksi Sarana Kerja Pengadilan (DJA.3.01.03, Kelas 19)
     */
    private function seedJab432(): void
    {
        $ut = $this->upsertUt(432, [
            'kode_jabatan' => 'DJA.3.01.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan penyiapan bahan perumusan kebijakan, standar, norma. Kriteria, dan prosedur dan bimbingan teknis di bidang sarana kerja pengadilan agama',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => 'Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun',
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang sarana kerja pengadilan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang sarana kerja pengadilan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan kegiatan seksi sarana kerja pengadilan',
                'Memastikan terwujudnya koordinasi antar seksi pada seksi sarana kerja pengadilan',
                'Memantau pelaksanaan tupoksi dan pelaksanaan program kerja',
                'Memantau pelaksanaan kegiatan',
                'Memantau pelaksanaan koordinasi dengan para stakeholder',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Subdit Tata Kelola, Direktorat Pembinaan Administrasi Ditjen Badilag', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan kegiatan di bidang sarana kerja pengadilan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'S'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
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
            ['nama' => 'Menyiapkan bahan penerbitan NSPK terkait sarana kerja pengadilan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Menyiapkan bahan dokumen laporan reinventarisasi dan identifikasi sarana kerja pengadilan', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Menyiapkan laporan updating dan tabulasi data sarana dan prasarana', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Menyiapkan bahan administrasi pembinaan pemberian layanan Pengadilan bagi penyandang disabilitas', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => 100],
            ['nama' => 'Menyiapkan laporan penilaian triwulan terkait sarana PTSP', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyiapkan bahan pedoman implementasi restorative justice perkara jinayah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['NSPK', 'Dokumen'],
            ['Laporan reinventarisasi dan identifikasi kebutuhan sarana kerja pengadilan', 'Laporan'],
            ['Laporan updating dan tabulasi data sarana dan prasarana kerja pengadilan', 'Laporan'],
            ['Laporan sosialisasi pembinaan pemberian layanan pengadilan bagi penyandang disabilitas', 'Laporan'],
            ['Laporan Hasil Penilaian triwulan', 'Laporan'],
            ['Laporan sosialisasi implementasi restorative justice perkara jinayah', 'Laporan'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi terkait sarana kerja pengadilan', 'tp' => [1]],
            ['nama' => 'Data Reinventarisasi dan kebutuhan sarana kerja seluruh satker pengadilan agama', 'tp' => [2]],
            ['nama' => 'Data updating dan tabulasi sarana dan prasarana kerja seluruh satker pengadilan agama', 'tp' => [3]],
            ['nama' => 'Materi Sosialisasi', 'tp' => [4, 6]],
            ['nama' => 'Daftar Inventarisasi Masalah (DIM)', 'tp' => [4, 6]],
            ['nama' => 'Laporan kinerja satker', 'tp' => [5]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [7]],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 7), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 7), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 433: Analis Kebijakan Ahli Pertama (Seksi Sarana Kerja Pengadilan, Kelas 17)
     */
    private function seedJab433(): void
    {
        $ut = $this->upsertUt(433, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => 'Kepala Seksi Sarana Kerja Pengadilan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan analisis kebijakan di bidang pelayanan peradilan agama melalui pengumpulan dan pengolahan data, identifikasi permasalahan, telaahan kebijakan, penyusunan alternatif dan bahan rekomendasi kebijakan, serta monitoring dan evaluasi pelaksanaan kebijakan untuk mendukung peningkatan kualitas pelayanan peradilan agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait'],
            'pengalaman_kerja' => '- Minimal memiliki pemahaman dasar terkait administrasi birokrasi atau layanan peradilan.',
            'tanggung_jawab' => [
                'Keakuratan data dan informasi yang digunakan dalam analisis.',
                'Ketepatan hasil pengolahan dan analisis kebijakan.',
                'Kesesuaian hasil telaahan dengan ketentuan yang berlaku.',
                'Ketepatan waktu penyelesaian bahan kebijakan.',
                'Kerahasiaan data dan dokumen kedinasan.',
                'Kelengkapan dokumentasi hasil analisis dan evaluasi.',
            ],
            'wewenang' => [
                'Meminta data dan informasi yang diperlukan sesuai kewenangan.',
                'Mengakses dokumen dan data pelayanan sesuai ketentuan.',
                'Melakukan koordinasi dengan unit kerja terkait.',
                'Melakukan telaahan dan analisis terhadap data pelayanan.',
                'Menyampaikan masukan dan alternatif kebijakan kepada atasan.',
                'Menyusun bahan rekomendasi berdasarkan hasil analisis.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata persidangan pengadilan.'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mengidentifikasi dan menganalisis permasalahan kebijakan, mengumpulkan dan mengolah data pelayanan peradilan, melakukan telaahan regulasi, menyusun alternatif dan rekomendasi kebijakan, menyusun policy brief, melaksanakan monitoring dan evaluasi kebijakan, mengoperasikan aplikasi pengolahan data, menyajikan informasi secara analitis, serta melakukan koordinasi dan komunikasi kebijakan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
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
            ['nama' => 'Mengidentifikasi permasalahan kebijakan terkait penyediaan dan pemenuhan sarana kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengumpulkan data dan informasi kebutuhan sarana kerja pada satuan kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menginventarisasi kebijakan dan ketentuan terkait sarana kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengumpulkan data kondisi dan ketersediaan sarana kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengolah data kebutuhan dan kondisi sarana kerja pengadilan sebagai bahan analisis kebijakan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis kesesuaian kebutuhan sarana kerja dengan kondisi dan standar yang ditetapkan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi kesenjangan pemenuhan sarana kerja antara kebutuhan dan kondisi aktual satuan kerja.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan telaahan terhadap permasalahan penyediaan sarana kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi faktor penyebab permasalahan dalam pemenuhan sarana kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menganalisis dampak keterbatasan sarana kerja terhadap pelaksanaan tugas dan pelayanan pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi alternatif kebijakan untuk mengatasi permasalahan sarana kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun bahan rekomendasi kebijakan terkait peningkatan sarana kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun bahan policy brief mengenai isu strategis sarana kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan monitoring terhadap pelaksanaan kebijakan pemenuhan sarana kerja pengadilan.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengolah hasil monitoring pemenuhan sarana kerja sebagai bahan evaluasi kebijakan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan evaluasi pelaksanaan kebijakan sarana kerja pengadilan berdasarkan data dan informasi yang tersedia.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Mengidentifikasi kebutuhan penyempurnaan kebijakan sarana kerja pengadilan berdasarkan hasil evaluasi.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melakukan koordinasi dengan satuan kerja terkait dalam pengumpulan data dan informasi sarana kerja pengadilan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyiapkan bahan rapat, forum koordinasi, dan pembahasan terkait kebijakan sarana kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Menyusun laporan pelaksanaan analisis kebijakan bidang sarana kerja pengadilan.', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 8],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 8],
        ]);

        $this->saveHk($ut->id, [
            ['Identifikasi permasalahan kebijakan', 'Dokumen'],
            ['Data kebutuhan sarana kerja', 'Dokumen'],
            ['Inventarisasi regulasi', 'Dokumen'],
            ['Data kondisi sarana', 'Dokumen'],
            ['Data terolah', 'Dokumen'],
            ['Hasil analisis kebutuhan', 'Dokumen'],
            ['Analisis kesenjangan', 'Dokumen'],
            ['Telaahan kebijakan', 'Dokumen'],
            ['Analisis faktor penyebab', 'Dokumen'],
            ['Analisis dampak', 'Dokumen'],
            ['Alternatif kebijakan', 'Dokumen'],
            ['Bahan rekomendasi', 'Dokumen'],
            ['Policy brief', 'Laporan'],
            ['Hasil monitoring', 'Dokumen'],
            ['Hasil pengolahan monitoring', 'Laporan'],
            ['Bahan evaluasi', 'Dokumen'],
            ['Bahan penyempurnaan', 'Kegiatan'],
            ['Hasil koordinasi', 'Dokumen'],
            ['Bahan rapat', 'Laporan'],
            ['Laporan kegiatan', 'Kegiatan'],
            ['Laporan kegiatan', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Peraturan perundang-undangan', 'tp' => [1, 3]],
            ['nama' => 'Data kebutuhan sarana kerja', 'tp' => [2, 4, 5, 6, 8, 9]],
            ['nama' => 'Data inventaris barang', 'tp' => [4, 5, 6, 8, 9]],
            ['nama' => 'Laporan satuan kerja pengadilan', 'tp' => [10, 11]],
            ['nama' => 'Hasil monitoring', 'tp' => [14, 15, 16, 17]],
            ['nama' => 'Hasil rapat dan koordinasi', 'tp' => [18, 19]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 21), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 21), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * ID 434: Perancang Peraturan Perundang-Undangan Ahli Pertama (Seksi Sarana Kerja Pengadilan, Kelas 17)
     */
    private function seedJab434(): void
    {
        $ut = $this->upsertUt(434, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Sub Direktorat Tata Kelola',
            'pengawas' => 'Kepala Seksi Sarana Kerja Pengadilan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan kegiatan penyiapan bahan, pengumpulan literatur hukum, penyusunan draf awal instrumen hukum, dan penyusunan risalah rapat terkait perumusan kebijakan, standar, norma, kriteria, prosedur, serta bimbingan teknis di bidang sarana kerja pengadilan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Pelatihan Dasar CPNS'],
            'pengalaman_kerja' => 'Memahami dasar-dasar legal drafting dan regulasi terkait pengelolaan aset/Barang Milik Negara (BMN) instansi pemerintah.',
            'tanggung_jawab' => [
                'Keakuratan dan relevansi hierarki peraturan hukum yang dijadikan landasan pembentukan pedoman sarana kerja.',
                'Kesesuaian tata naskah draf awal regulasi dengan kaidah baku legal drafting',
                'Kerapian dokumentasi risalah dan penyiapan bahan rapat.',
            ],
            'wewenang' => [
                'Meminta data dukung kebijakan terkait ketersediaan dan standar sarana kerja di pengadilan tingkat banding dan pertama untuk memperkaya bahan kajian perundang-undangan.',
                'Menyajikan draf usulan perbaikan draf awal kebijakan sarana kerja kepada atasan langsung.',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'hubungan' => 'Konsultasi, pelaporan, dan penerimaan arahan kebijakan terkait tata kelola pengadilan.'],
                ['jabatan' => 'Kepala Seksi Pelayanan Peradilan', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Pelaporan tugas, serah terima draf awal, dan penerimaan arahan penyusunan bahan hukum'],
                ['jabatan' => 'Perancang Peraturan Ahli Muda/Madya', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'hubungan' => 'Koordinasi teknis legal drafting, asistensi perumusan norma hukum, dan mentoring.'],
                ['jabatan' => 'Sekretaris / Kasubbag Umum dan Keuangan', 'unit_kerja' => 'Pengadilan Tingkat Banding & Pertama', 'hubungan' => 'Pengumpulan bahan kajian hukum terkait kendala operasional pelayanan peradilan di lapangan.'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Penguasaan dasar-dasar perumusan naskah hukum, kemampuan membedah aturan teknis tentang fasilitas pemerintah, dan pengarsipan referensi hukum.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'P', 'R', 'V'],
            'minat_kerja' => ['I', 'A', 'S', 'C'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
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
            ['nama' => 'Mengumpulkan dan menginventarisasi bahan hukum (undang-undang, peraturan pemerintah, Perma, keputusan menteri terkait) untuk penyiapan bahan perumusan kebijakan dan standar prosedur di bidang sarana kerja pengadilan.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyusun draf awal instrumen hukum, pedoman teknis, atau alur tata cara (flowchart SOP) terkait standarisasi sarana prasarana fisik, pemeliharaan, dan fasilitas inklusif di lingkungan peradilan.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Mengumpulkan dan mengolah bahan kajian/data dukung untuk penyusunan Naskah Akademik atau dokumen penjelasan terkait pembaruan standar sarana kerja dan infrastruktur pengadilan.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyiapkan bahan telaahan dan melakukan inventarisasi peraturan perundang-undangan atau pedoman MA yang mengatur tentang standar bangunan dan sarana kerja yang sudah ada untuk proses sinkronisasi atau pembaruan hukum.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Mengonsep draf nota dinas atau surat resmi terkait penyiapan bimbingan teknis, permohonan usulan standardisasi dari daerah, atau penyampaian draf peraturan di bidang sarana kerja pengadilan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyiapkan materi, mencatat, dan merumuskan risalah/notulensi rapat pembahasan rancangan instrumen hukum kelayakan dan standarisasi sarana kerja bersama unit kerja terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
        ]);

        $this->saveHk($ut->id, [
            ['Kumpulan bahan literatur dan laporan inventarisasi aturan hukum terkait sarana prasarana.', 'Dokumen'],
            ['Draf awal rancangan peraturan, pedoman, surat edaran, atau flowchart SOP sarana kerja.', 'Dokumen'],
            ['Bahan dasar penyusunan Naskah Akademik terkait infrastruktur pengadilan', 'Dokumen'],
            ['Matriks pemetaan atau inventarisasi aturan tata kelola aset/fasilitas.', 'Dokumen'],
            ['Draf memorandum hukum/nota dinas penyiapan bimbingan teknis.', 'Dokumen'],
            ['Notulensi/risalah rapat penyusunan regulasi sarana kerja.', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Regulasi Barang Milik Negara (BMN), Standar Biaya Masukan (SBM) fasilitas, Blueprint Mahkamah Agung, dan regulasi infrastruktur pelayanan publik.', 'tp' => [1, 2, 4, 5]],
            ['nama' => 'Data usulan SOP sarana gedung/ruang sidang atau kendala infrastruktur dari satuan kerja di daerah.', 'tp' => [1, 2, 4, 5]],
            ['nama' => 'Data inventaris barang', 'tp' => [1, 2, 3, 4, 5]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'SOP dan Peraturan terkait', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 6), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Direktorat Tata Kelola',
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Direktorat Tata Kelola',
            'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }
}