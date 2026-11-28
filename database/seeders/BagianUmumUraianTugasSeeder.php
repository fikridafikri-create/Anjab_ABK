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

class BagianUmumUraianTugasSeeder extends Seeder
{
    /**
     * Seeder untuk seluruh 15 Formasi Jabatan di Bagian Umum
     * berdasarkan dokumen resmi "UMUM" (62 halaman).
     */
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Kabag Umum (Hal 3-6)
            $this->seedJab308();

            // 2. Pengelola Pengadaan Barang/Jasa Ahli Muda (Hal 7-13)
            $this->seedJab309();

            // 3. Arsiparis Ahli Muda (Hal 14-18)
            $this->seedJab310();

            // 4. Kasubbag Tata Usaha (Hal 20-22)
            $this->seedJab311();

            // 5. Arsiparis Ahli Pertama (Subbag TU) (Hal 23-25)
            $this->seedJab312();

            // 6. Penata Layanan Operasional (Subbag TU) (Hal 26-28)
            $this->seedJab313();

            // 7. Pengolah Data dan Informasi (Subbag TU) (Hal 29-31)
            $this->seedJab314();

            // 8. Pengadministrasi Perkantoran (Subbag TU) (Hal 32-34)
            $this->seedJab315();

            // 9. Kasubbag Rumah Tangga (Hal 36-38)
            $this->seedJab316();

            // 10. Penata Layanan Operasional (Subbag RT) (Hal 39-41)
            $this->seedJab317();

            // 11. Pengolah Data dan Informasi (Subbag RT) (Hal 42-44)
            $this->seedJab318();

            // 12. Operator Layanan Operasional (Subbag RT) (Hal 45-47)
            $this->seedJab319();

            // 13. Kasubbag Perlengkapan (Hal 49-51)
            $this->seedJab320();

            // 14. Pengelola Pengadaan Barang/Jasa Ahli Pertama (Subbag Perlengkapan) (Hal 52-58)
            $this->seedJab321();

            // 15. Penata Layanan Operasional (Subbag Perlengkapan) (Hal 59-62)
            $this->seedJab322();
        });
    }

    // Helper functions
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

    // ==========================================
    // 1. KEPALA BAGIAN UMUM (ID 308) - Hal 3-6
    // ==========================================
    private function seedJab308(): void
    {
        $ut = $this->upsertUt(308, [
            'kode_jabatan' => 'DJA.1.04',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin pelaksanaan pengelolaan naskah dinas, penggandaan, pengarsipan dan kepustakaan (urusan tata usaha), urusan perawatan dan pemeliharaan sarana dan prasarana kerja serta keprotokolan (rumah tangga); penyusunan rencana kebutuhan pengadaan barang, distribusi, inventarisasi, penghapusan dan penatausahaan barang milik negara (perlengkapan) di lingkungan Ditjen Badan Peradilan Agama dengan mengkoordinir, memberikan arahan dan petunjuk yang jelas, memonitor dan mengevaluasi dalam melaksanakan tugas tersebut agar terwujud pengelolaan naskah dinas yang rapih dan akurat, dan tersedianya data BMN yang valid serta tersedianya fasilitas sarana kerja yang memadai',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKA atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun'],
            'waktu_efektif' => 1300,
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang umum',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 22,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang umum',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang umum',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Bagian Umum',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan umum',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Mereviu Pengelolaan surat', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Mereviu Pelaksanaan Urusan Tata Kearsipan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Mereviu Urusan Pelayanan Umum dan Perlengkapan Lainnya', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Mereviu Kesesuaian Dokumen dengan standar dan peraturan tata naskah dinas', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Mereviu Pelaksaan Urusan Perpustakaan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Mereviu Persiapan Perjalanan Dinas Pimpinan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Mereviu Pelaksanaan Inventarisasi Barang Milik Negara (BMN)', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 75],
            ['nama' => 'Mereviu Penyusunan Rencana Kebutuhan Pengadaan Barang dan Jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Mereviu Bahan pelaksanaan penghapusan BMN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 45],
            ['nama' => 'Mereviu Kegiatan penatausahaan BMN', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 45],
            ['nama' => 'Mereviu Pelaksanaan Urusan Kerumahtanggaan dan Keprotokoleran', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Mereviu Pelaksanaan Pelayanan Operasional Perkantoran', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ]);

        $this->saveHk($ut->id, [
            ['Rencana Kerja Bagian Umum', 'Dokumen'],
            ['Disposisi', 'Dokumen'],
            ['Instruksi', 'Dokumen'],
            ['Surat Tugas', 'Dokumen'],
            ['Arahan', 'Dokumen'],
            ['Pembinaan', 'Dokumen'],
            ['Monev', 'Dokumen'],
            ['Draft laporan Kerja', 'Dokumen'],
            ['Nota Dinas', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Rencana kegiatan Sekretaris Ditjen Badan Peradilan Agama untuk Bahan penyusunan rencana kegiatan Bagian Umum', 'tp' => [1]],
            ['nama' => 'SKP Sesditjen untuk Penyusunan SKP Bagian Data untuk usulan Penyiapan berkas kepegawaian', 'tp' => [2]],
            ['nama' => 'Rencana Kegiatan Bagian Umum untuk Pembagian tugas kepada Kasubbag Tata Usaha', 'tp' => [3, 5]],
            ['nama' => 'Rencana Kegiatan Bagian Umum untuk Pembagian tugas kepada Kasubbag Perlengkapan', 'tp' => [4, 6]],
            ['nama' => 'Rencana Kegiatan Bagian Umum untuk Pembagian tugas kepada Kasubbag Rumah Tangga', 'tp' => [5, 7]],
            ['nama' => 'Uraian Pekerjaan masing-masing pegawai di Bagian Umum untuk Bimbingan pelaksanaan tugas kepada bawahan', 'tp' => [9]],
            ['nama' => 'Laporan BMN tahun sebelumnya, Rencana Startegis dan Renja Ditjen dan data pegawai tahun berjalan untuk Penyusunan rencana kebutuhan dan distribusi BMN', 'tp' => [8]],
            ['nama' => 'Daftar Barang Ruangan dan Daftar Barang Lainnya untuk Bahan inventarisasi dan penyusunan laporan inventarisasi BMN', 'tp' => [7]],
            ['nama' => 'DIPA, POK, Dokumen Pengadaan, SPM, SP2D tahun berjalan untuk Penyusunan laporan mutasi BMN', 'tp' => [10]],
            ['nama' => 'Data pengelolaan BMN, Data rekonsiliasi internal dan eksternal, data/laporan mutasi BMN, data invetarisasi BMN, Penetapan Status BMN untuk Penyusunan laporan pengendalian dan pemanfaatan BMN dan pelaporan BMN', 'tp' => [9]],
            ['nama' => 'Data perawatan dan pemeliharaan sarana dan prasarana tahun berjalan untuk Penyusunan laporan perawatan dan pemeliharaan sarpras', 'tp' => [10]],
            ['nama' => 'Data pengelolaan perpustakaan untuk Penyusunan laporan pengelolaan perpustakaan', 'tp' => [11]],
            ['nama' => 'Data pengelolaan naskah dinas untuk Penyusunan laporan pengelolaan naskah dinas', 'tp' => [12]],
            ['nama' => 'Perintah pimpinan untuk Pelaksanaan tugas lain-lain', 'tp' => [13]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [13]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 13), 'semua' => true],
            ['nama' => 'Program Kerja, POK, serta Jadwal dan Rencana Kegiatan Bagian Umum', 'tp' => range(1, 13), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian umum',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Umum',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // =========================================================================
    // 2. PENGELOLA PENGADAAN BARANG/JASA AHLI MUDA (ID 309) - Hal 7-13
    // =========================================================================
    private function seedJab309(): void
    {
        $ut = $this->upsertUt(309, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengelolaan pengadaan barang/jasa pemerintah meliputi perencanaan, persiapan, pelaksanaan, pengendalian, evaluasi, dan penyusunan laporan pengadaan barang/jasa sesuai ketentuan peraturan perundang-undangan guna mendukung pelaksanaan tugas dan fungsi organisasi.',
            'pendidikan_formal' => 'Minimal S-1/D-IV bidang Ekonomi, Manajemen, Teknik, Hukum, Administrasi Negara/Publik, atau bidang lain yang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Memiliki pengalaman dalam pelaksanaan tugas di bidang pengadaan barang dan jasa paling singkat 2 (dua) tahun'],
            'waktu_efektif' => 1300,
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Pengadaan Barang dan Jasa', 'unit_kerja' => 'K/L di bidang Pengadaan Barang dan Jasa, Ditjen Badilag, UKPBJ Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melaksanakan pengelolaan pengadaan barang/jasa pemerintah melalui kegiatan identifikasi kebutuhan, penyusunan perencanaan, KAK, spesifikasi teknis, HPS, pelaksanaan pemilihan penyedia, evaluasi penawaran, pengelolaan kontrak, monitoring, evaluasi, serta penyusunan laporan pengadaan dengan memanfaatkan sistem pengadaan elektronik sesuai ketentuan peraturan perundang-undangan.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 18,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'tanggung_jawab' => [
                'Melakukan Tahap Pengadaan Barang dan Jasa mulai dari Perencanaan, Persiapan dan Pelaksanaan sesuai aturan',
                'Memastikan Kesesuaian pelaksanaan Pengadaan barang dan jasa dengan regulasi',
                'Kerahasiaan dan keamanan data dan dokumen',
            ],
            'wewenang' => [
                'Mengakses SPSE',
                'Melaksanakan Jabatan PBJ sesuai Tupoksi',
                'Memberikan masukan teknis dalam pelaksanaan PBJ',
            ],
        ]);

        $tpData = [
            ['nama' => 'Melakukan identifikasi/reviu kebutuhan dan penetapan barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Menyusun spesifikasi teknis dan Kerangka Acuan Kerja (KAK) Pengadaan Barang/Jasa Pemerintah', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Menyusun harga perkiraan sendiri pada pekerjaan dengan output barang jadi, layanan jasa lainnya yang sederhana, atau pekerjaan konsultan perseorangan', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Mereviu dokumen perencanaan pengadaan', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Mengklarifikasi usulan barang/jasa untuk masuk katalog elektronik', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 15],
            ['nama' => 'Mengidentifikasi rencana umum pengadaan (norma, standar, peraturan, dan manual) pada tahap perencanaan pengadaan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Mengidentifikasi permasalahan penggunaan sistem informasi atau aplikasi pada tahap perencanaan pengadaan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Menganalisis temuan hasil pemeriksaaan pada tahap perencanaan pengadaan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Melakukan reviu dokumen persiapan pada pekerjaan yang dilakukan dengan metode pemilihan pengadaan langsung, tender cepat, atau epurchasing', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Melakukan penyusunan dan penjelasan dokumen pemilihan pada pekerjaan yang dilakukan dengan metode pemilihan pengadaan langsung atau tender cepat', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Melakukan evaluasi penawaran dengan metode evaluasi harga terendah sistem gugur', 'satuan' => 'Dokumen', 'jml' => 5, 'jam' => 10],
            ['nama' => 'Melakukan penilaian kualifikasi pada pengadaan langsung', 'satuan' => 'Dokumen', 'jml' => 5, 'jam' => 10],
            ['nama' => 'Melakukan pengadaan barang/jasa secara epurchasing dan pembelian melalui toko daring (online)', 'satuan' => 'Dokumen', 'jml' => 5, 'jam' => 10],
            ['nama' => 'Melakukan negosiasi dengan mengacu pada harga perkiraan sendiri dan standar harga/biaya', 'satuan' => 'Dokumen', 'jml' => 5, 'jam' => 10],
            ['nama' => 'Mereviu dokumen persiapan pengadaan', 'satuan' => 'Dokumen', 'jml' => 5, 'jam' => 10],
            ['nama' => 'Mengidentifikasi permasalahan penggunaan sistem informasi atau aplikasi pada tahap pemilihan penyedia;', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Menganalisis temuan hasil pemeriksaaan pada tahap pemilihan penyedia barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Menyusun laporan tahunan pengadaan barang/jasa pemerintah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Melakukan perumusan kontrak pengadaan barang/jasa pemerintah dalam bentuk surat perintah kerja', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Melakukan pengendalian pelaksanaan kontrak pada pekerjaan dengan output barang jadi, layanan jasa lainnya yang sederhana, atau pekerjaan konsultan perseorangan', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Melakukan serah terima hasil pengadaan pada pekerjaan dengan output barang jadi, layanan jasa lainnya yang sederhana, atau pekerjaan konsultan perseorangan;', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Menyusun instrumen evaluasi kinerja penyedia pengadaan barang/jasa pemerintah', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Mengidentifikasi norma, standar, peraturan, dan manual pada tahap pengelolaan kontrak pengadaan barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Mengidentifikasi permasalahan penggunaan sistem informasi atau aplikasi pada tahap pengelolaan kontrak pengadaan barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Menganalisis temuan hasil pemeriksaaan pada tahap pengelolaan kontrak pengadaan barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
            ['nama' => 'Melakukan penyusunan rencana dan persiapan pengadaan secara swakelola pada pekerjaan yang pelaksanaannya mengacu pada standar, pedoman, petunjuk pelaksanaan, atau petunjuk teknis', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Melaksanakan pengelolaan pengadaan secara swakelola pada pekerjaan yang pelaksanaannya mengacu pada standar, pedoman, petunjuk pelaksanaan, atau petunjuk teknis', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            ['nama' => 'Mengidentifikasi norma, standar, peraturan, dan manual pada pengadaan barang/jasa pemerintah secara swakelola', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 5],
            ['nama' => 'Menganalisis temuan hasil pemeriksaaan pada pengadaan barang/jasa pemerintah secara swakelola', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 5],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan tugas dan tanggung jawab masing-masing untuk kelancaran pelaksanaan tugas pada unit kerja yang bersangkutan', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 5],
            ['nama' => 'Melaporkan pelaksanaan tugas kepada pimpinan', 'satuan' => 'Dokumen', 'jml' => 10, 'jam' => 5],
        ];
        $tpMap = $this->saveTps($ut->id, $tpData);

        $hkData = [];
        foreach ($tpData as $t) {
            $hkData[] = ['Dokumen ' . $t['nama'], 'Dokumen'];
        }
        $this->saveHk($ut->id, $hkData);

        $bkData = [
            ['nama' => 'RKBMN/ Usulan Pengadaan Barang dan Jasa', 'tp' => [1]],
            ['nama' => 'Rencana Umum Pengadaan (RUP), Anggaran Kegiatan', 'tp' => [2]],
            ['nama' => 'Dokumen Harga Pasar', 'tp' => [3]],
            ['nama' => 'Dokumen Usulan Pengadaan/ RKBMN', 'tp' => [4]],
            ['nama' => 'Dokumen Perencanaan Pengadaan', 'tp' => [5, 8]],
            ['nama' => 'RUP', 'tp' => [6, 7]],
            ['nama' => 'Spesifikasi Teknis, KAK, POK, HPS', 'tp' => [9, 10]],
            ['nama' => 'Surat Penawaran', 'tp' => [11]],
            ['nama' => 'Dokumen Kualifikasi', 'tp' => [12]],
            ['nama' => 'Dokumen Persiapan Pengadaan Barang/Jasa', 'tp' => [13, 15]],
            ['nama' => 'Surat Penawaran, HPS', 'tp' => [14]],
            ['nama' => 'SPSE', 'tp' => [16]],
            ['nama' => 'Dokumen Pemilihan Penyedia', 'tp' => [17, 19]],
            ['nama' => 'Dokumen Pengadaan Barang dan Jasa', 'tp' => [18, 22]],
            ['nama' => 'Dokumen Kontrak', 'tp' => [20]],
            ['nama' => 'Barang/Jasa sesuai Kontrak dan Dokumen Kontrak', 'tp' => [21]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku dan Dokumen Kontrak', 'tp' => [23, 25]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku dan SPSE', 'tp' => [24]],
            ['nama' => 'Usulan Kegiatan', 'tp' => [26]],
            ['nama' => 'TOR/KAK, RUP (Rencana Umum Pengadaan), spesifikasi teknis, anggaran kegiatan', 'tp' => [27]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [28]],
            ['nama' => 'Dokumen Pertanggungjawaban Kegiatan', 'tp' => [29]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [30]],
            ['nama' => 'Seluruh Dokumen Pengadaan Barang dan Jasa', 'tp' => [31]],
        ];
        $this->saveBk($ut->id, $bkData, $tpMap);

        $this->savePk($ut->id, [
            'Usulan Pengadaan dan atau RKBMN untuk Penyusunan rencana Pengadaan Barang dan Jasa',
            'Laporan Pengadaan Barang dan Jasa',
            'Sistem Pengadaan Secara Elektoronik (LPSE, Inaproc, Digipay)',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // =========================================================================
    // 3. ARSIPARIS AHLI MUDA (ID 310) - Hal 14-18
    // =========================================================================
    private function seedJab310(): void
    {
        $ut = $this->upsertUt(310, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengelolaan arsip dinamis dan arsip statis melalui kegiatan pembinaan, pengolahan, penataan, pemeliharaan, penyusutan, preservasi, dan pelayanan arsip serta melakukan evaluasi pengelolaan kearsipan sesuai ketentuan peraturan perundang-undangan guna mendukung tertib administrasi, akuntabilitas, dan penyediaan informasi arsip pada Direktorat Jenderal Badan Peradilan Agama.',
            'pendidikan_formal' => 'Minimal S-1/D-IV bidang Kearsipan, Ilmu Perpustakaan, Administrasi Negara, Manajemen, atau bidang yang relevan',
            'pendidikan_pelatihan' => ['-'],
            'pengalaman_kerja' => ['Memiliki pengalaman dalam pelaksanaan tugas di bidang arsiparis paling singkat 2 (dua) tahun'],
            'waktu_efektif' => 1300,
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional dan Pelaksana', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melaksanakan analisis, pengelolaan, evaluasi, dan pembinaan kearsipan melalui kegiatan klasifikasi, pemberkasan, penataan, pemeliharaan, penyusutan, preservasi, digitalisasi, serta pelayanan arsip; mampu mengoperasikan sistem informasi kearsipan dan menyusun rekomendasi peningkatan tata kelola arsip sesuai ketentuan peraturan perundang-undangan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 17,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'tanggung_jawab' => [
                'Ketepatan pelaksanaan pengelolaan arsip sesuai standar kearsipan.',
                'Keamanan, keutuhan, dan kerahasiaan arsip yang dikelola.',
                'Ketersediaan arsip sebagai sumber informasi organisasi.',
                'Ketepatan pelaksanaan penyusutan arsip sesuai JRA.',
                'Kualitas hasil evaluasi dan rekomendasi pengelolaan kearsipan.',
                'Ketertiban administrasi dan dokumentasi kearsipan.',
            ],
            'wewenang' => [
                'Melakukan analisis dan evaluasi pengelolaan arsip.',
                'Mengakses arsip sesuai kewenangan untuk kepentingan pelaksanaan tugas.',
                'Memberikan rekomendasi perbaikan tata kelola kearsipan.',
                'Melakukan pembinaan teknis pengelolaan arsip pada unit kerja.',
                'Melakukan verifikasi dan pengendalian arsip.',
                'Menggunakan sistem informasi kearsipan sesuai kewenangan.',
            ],
        ]);

        $tpData = [
            ['nama' => 'Menyusun rencana kerja pengelolaan kearsipan sesuai program dan kegiatan unit kerja', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Mengidentifikasi jenis, fungsi, dan karakteristik arsip yang tercipta dalam pelaksanaan tugas organisasi', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan inventarisasi arsip yang berada pada unit kerja', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan pemeriksaan terhadap kelengkapan dan kondisi arsip', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan klasifikasi arsip berdasarkan fungsi dan kegiatan organisasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan pemberkasan arsip sesuai klasifikasi dan sistem pemberkasan yang berlaku', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan penataan fisik arsip sesuai sistem penyimpanan kearsipan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Memberikan kode dan label pada arsip sesuai klasifikasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan penyimpanan arsip pada sarana penyimpanan sesuai prosedur', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan pemeliharaan arsip untuk menjaga keutuhan dan kondisi fisik arsip', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan pengamanan arsip dari kerusakan, kehilangan, dan penggunaan yang tidak berwenang', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan pengelolaan arsip inaktif sesuai prosedur kearsipan', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan pemindahan arsip dari unit pengolah ke unit kearsipan sesuai ketentuan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan penilaian arsip berdasarkan nilai guna dan jadwal retensi arsip', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan identifikasi arsip yang telah habis masa retensinya', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Menyusun daftar arsip usul musnah sesuai ketentuan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Menyiapkan bahan pelaksanaan pemusnahan arsip', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Menyiapkan bahan penyerahan arsip statis kepada lembaga kearsipan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan pengolahan arsip statis sesuai prinsip dan prosedur kearsipan', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Memberikan layanan akses dan pemanfaatan arsip sesuai kewenangan', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan monitoring penyelenggaraan kearsipan pada unit kerja', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan pembinaan terhadap pengelola arsip dan/atau unit kerja', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Menyusun rekomendasi pengembangan sistem dan metode kearsipan', 'satuan' => 'Kegiatan', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melakukan digitalisasi arsip sesuai prosedur dan kebutuhan organisasi', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan tugas dan tanggung jawab masing-masing untuk kelancaran pelaksanaan tugas pada unit kerja yang bersangkutan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
            ['nama' => 'Melaporkan pelaksanaan tugas kepada pimpinan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 60],
        ];
        $tpMap = $this->saveTps($ut->id, $tpData);

        $this->saveHk($ut->id, [
            ['Rencana kerja kegiatan kearsipan', 'Dokumen'],
            ['Daftar/inventaris arsip', 'Dokumen'],
            ['Arsip yang telah diklasifikasi dan diberkaskan', 'Dokumen'],
            ['Arsip yang telah ditata dan disimpan', 'Dokumen'],
            ['Arsip yang telah dipelihara dan diamankan', 'Dokumen'],
            ['Arsip inaktif yang telah dikelola', 'Dokumen'],
            ['Hasil penilaian dan penyusutan arsip', 'Dokumen'],
            ['Daftar arsip usul musnah, usul serah', 'Dokumen'],
            ['Arsip statis yang telah diolah', 'Dokumen'],
            ['Layanan informasi dan pemanfaatan arsip', 'Dokumen'],
            ['Hasil monitoring dan pengawasan kearsipan', 'Dokumen'],
            ['Hasil kajian dan rekomendasi pengembangan kearsipan', 'Dokumen'],
            ['Arsip digital dan arsip elektronik yang terkelola', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Peraturan perundang-undangan bidang kearsipan', 'tp' => range(1, 26), 'semua' => true],
            ['nama' => 'Kebijakan dan pedoman kearsipan', 'tp' => range(1, 26), 'semua' => true],
            ['nama' => 'Jadwal Retensi Arsip (JRA)', 'tp' => [1, 3, 14, 15, 16]],
            ['nama' => 'Klasifikasi Arsip', 'tp' => [5, 6, 8]],
            ['nama' => 'Sistem Klasifikasi Keamanan dan Akses Arsip', 'tp' => [7, 9, 10]],
            ['nama' => 'Tata naskah dinas', 'tp' => [1, 2]],
            ['nama' => 'Arsip Aktif, Arsip Inaktif, Daftar Arsip', 'tp' => [12, 19]],
            ['nama' => 'Daftar arsip yang dipindahkan, usul musnah, usul serah', 'tp' => [14, 16, 17, 18]],
            ['nama' => 'Berita acara pemindahan/pemusnahan/penyerahan arsip', 'tp' => [17, 18]],
            ['nama' => 'Data hasil digitalisasi arsip', 'tp' => [20, 21, 23, 24]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [25, 26]],
            ['nama' => 'SOP serta Peraturan yang berlaku', 'tp' => range(1, 26), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'DIPA dan POK',
            'Dokumen Perencanaan terdahulu (Renja, Renstra, dll)',
            'Dokumen Perencanaan Mahkamah Agung RI',
            'SOP serta Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // =========================================================================
    // 4. KEPALA SUBBAGIAN TATA USAHA (ID 311) - Hal 20-22
    // =========================================================================
    private function seedJab311(): void
    {
        $ut = $this->upsertUt(311, [
            'kode_jabatan' => 'DJA.1.04.01',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin Sub Bagian Tata Usaha dalam melaksanakan tugas urusan tata naskah dinas, kearsipan, penggandaan, dan pengelolaan perpustakaan berdasarkan peraturan perundang-undangan yang berlaku dan petunjuk atasan untuk mendukung kelancaran tugas di Sekretariat Direktorat jenderal Badan Peradilan Agama Khususnya pada Bagian Umum.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun'],
            'waktu_efektif' => 1300,
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Bagian Tata Usaha, Sekretariat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Bagian Tata Usaha, Sekretariat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang tata usaha dan administrasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 19,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang tata usaha',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di tata usaha',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
                'Kelancaran dalam pelaksanaan program kegiatan di tata usaha',
                'Keberlangsungan program kegiatan tata usaha',
                'Terwujudnya koordinasi stakeholder',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Bagian Tata Usaha',
                'Memastikan terwujudnya koordinasi antar unit kerja dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan umum',
                'Memantau pelaksanaan koordinasi dengan para stakeholder',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Monitoring Pengelolaan surat', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 75],
            ['nama' => 'Monitoring Pelaksanaan Urusan Tata Kearsipan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Monitoring Pelaksanaan Urusan Penggandaan dan Penjilidan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            ['nama' => 'Monitoring Pengelolaan Urusan Alat Tulis Kantor', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Monitoring Persiapan Perjalanan Dinas Pimpinan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Monitoring Kesesuaian Dokumen dengan standar dan peraturan tata naskah dinas', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Monitoring Pelaksaan Urusan Perpustakaan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Monitoring Pelaksaan Pengiriman Dokumen (Surat dan Pos)', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 75],
        ]);

        $this->saveHk($ut->id, [
            ['Surat masuk yang telah tercatat', 'Dokumen'],
            ['Surat keluar yang telah tercatat', 'Dokumen'],
            ['Arsip', 'Dokumen'],
            ['Kopi dokumen atau surat', 'Dokumen'],
            ['Koleksi Buku', 'Dokumen'],
            ['Berita', 'Dokumen'],
            ['Draft Laporan tugas lain dan atau tugas tambahan', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Surat masuk dan surat keluar Untuk diagendakan', 'tp' => [1, 2, 8]],
            ['nama' => 'Surat masuk dan Keluar Untuk diarsipkan', 'tp' => [2]],
            ['nama' => 'Surat dan dokumen penting Untuk digandakan', 'tp' => [3]],
            ['nama' => 'Buku, Majalah, Koran, CD, Jurnal, Kliping untuk Untuk koleksi', 'tp' => [7]],
            ['nama' => 'Perintah pimpinan untuk Pelaksanaan tugas lain-lain', 'tp' => [4, 5, 9]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [1, 6]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 9), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Tata Usaha', 'tp' => range(1, 9), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian tata usaha', 'tp' => range(1, 9), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 9), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian tata usaha',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Tata Usaha',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // =========================================================================
    // 5. ARSIPARIS AHLI PERTAMA (ID 312) - Hal 23-25
    // =========================================================================
    private function seedJab312(): void
    {
        $ut = $this->upsertUt(312, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => 'Kepala Subbagian Tata Usaha',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengelolaan arsip dinamis dan arsip statis melalui kegiatan penciptaan, pengolahan, pemeliharaan, penyusutan, penyimpanan, dan pelayanan arsip sesuai dengan ketentuan kearsipan guna mendukung tertib administrasi, akuntabilitas, dan penyediaan informasi arsip pada Direktorat Jenderal Badan Peradilan Agama.',
            'pendidikan_formal' => 'Minimal D-IV/S-1 bidang Kearsipan, Ilmu Perpustakaan, Administrasi Negara/Publik, Manajemen, atau bidang yang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Pengalaman bidang administrasi/kearsipan'],
            'waktu_efektif' => 1300,
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Kearsipan', 'unit_kerja' => 'K/L di bidang Kearsipan, Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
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
            'kelas_jabatan' => 16,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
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

    // =========================================================================
    // 6. PENATA LAYANAN OPERASIONAL - SUBBAG TU (ID 313) - Hal 26-28
    // =========================================================================
    private function seedJab313(): void
    {
        $this->seedPenataLayananOperasional(313, 'Kepala Subbagian Tata Usaha', 15);
    }

    // =========================================================================
    // 7. PENGOLAH DATA DAN INFORMASI - SUBBAG TU (ID 314) - Hal 29-31
    // =========================================================================
    private function seedJab314(): void
    {
        $this->seedPengolahData(314, 'Kepala Subbagian Tata Usaha', 15);
    }

    // =========================================================================
    // 8. PENGADMINISTRASI PERKANTORAN - SUBBAG TU (ID 315) - Hal 32-34
    // =========================================================================
    private function seedJab315(): void
    {
        $ut = $this->upsertUt(315, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => 'Kepala Subbagian Tata Usaha',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan administrasi perkantoran meliputi penerimaan, pencatatan, pengelolaan, penggandaan, penyimpanan, pendistribusian, dan penataan dokumen serta data administrasi sesuai dengan ketentuan yang berlaku guna mendukung kelancaran pelaksanaan tugas dan tertib administrasi pada unit kerja',
            'pendidikan_formal' => 'SLTA/SMA/SMK sederajat, Administrasi Perkantoran, Manajemen, Akuntansi, atau bidang lain yang relevan.',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['Pengalaman dibidang administrasi/pelayanan publik'],
            'waktu_efektif' => 1300,
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu melaksanakan kegiatan administrasi perkantoran melalui pengelolaan surat menyurat, dokumen, arsip, data administrasi, pelayanan internal, serta penggunaan aplikasi perkantoran untuk mendukung kelancaran pelaksanaan tugas dan fungsi organisasi.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 11,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'tanggung_jawab' => [
                'Menjamin ketepatan dan ketertiban pencatatan surat masuk dan surat keluar sesuai dengan prosedur yang berlaku.',
                'Menjaga keamanan dan kerahasiaan dokumen serta data administrasi yang menjadi tanggung jawabnya.',
                'Menjamin ketertiban penataan dan penyimpanan dokumen/arsip sehingga mudah ditemukan dan digunakan ketika diperlukan.',
                'Menjamin ketepatan penginputan dan pemutakhiran data administrasi pada aplikasi atau sistem yang digunakan.',
                'Menjamin ketepatan pendistribusian surat dan dokumen sesuai disposisi dan tujuan.',
                'Menyiapkan kelengkapan administrasi rapat dan kegiatan kedinasan sesuai kebutuhan.',
                'Menyiapkan rekapitulasi dan laporan administrasi secara tepat waktu dan sesuai data.',
                'Memberikan pelayanan administrasi secara tertib, tepat, dan sesuai ketentuan.',
                'Menjaga dan memelihara sarana serta perangkat kerja yang digunakan dalam pelaksanaan tugas.',
            ],
            'wewenang' => [
                'Menerima dan memeriksa kelengkapan administrasi yang menjadi bahan pelaksanaan tugas sesuai ketentuan.',
                'Mencatat dan mengagendakan surat masuk dan surat keluar sesuai prosedur yang berlaku.',
                'Mengelola, menata, dan menyimpan dokumen serta arsip sesuai klasifikasi dan ketentuan kearsipan.',
                'Menginput dan memperbarui data administrasi pada aplikasi/sistem yang menjadi tanggung jawabnya.',
                'Mendistribusikan surat dan dokumen sesuai disposisi atau arahan pejabat yang berwenang.',
                'Meminta data atau dokumen yang diperlukan kepada pihak terkait untuk kelancaran pelaksanaan tugas.',
                'Menggunakan perangkat dan aplikasi perkantoran sesuai tugas dan kewenangannya.',
                'Memberikan informasi administrasi sesuai data dan ketentuan yang dapat disampaikan kepada pihak yang berkepentingan.',
            ],
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menerima dan memeriksa surat, dokumen, dan bahan administrasi yang masuk sesuai ketentuan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Mencatat dan mengagendakan surat masuk dan surat keluar sesuai prosedur administrasi.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Mengelola dan menata dokumen administrasi agar mudah ditemukan dan digunakan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menggandakan dan mendistribusikan surat atau dokumen sesuai disposisi dan tujuan.', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Menginput dan memperbarui data administrasi pada sistem/aplikasi yang digunakan unit kerja.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Menyiapkan bahan administrasi untuk pelaksanaan rapat, kegiatan, dan pelayanan kedinasan.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            ['nama' => 'Melakukan penataan dan penyimpanan arsip sesuai klasifikasi dan ketentuan kearsipan.', 'satuan' => 'Dokumen', 'jml' => 3, 'jam' => 15],
            ['nama' => 'Menyiapkan rekapitulasi dan laporan administrasi sesuai kebutuhan pimpinan/unit kerja.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Memberikan pelayanan administrasi kepada pegawai atau pihak terkait sesuai kewenangan.', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 15],
            ['nama' => 'Melaksanakan tugas kedinasan lain yang diberikan oleh pimpinan sesuai dengan tugas dan fungsi jabatan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
        ]);

        $this->saveHk($ut->id, [
            ['Surat, dokumen, dan bahan administrasi yang telah diterima dan diverifikasi', 'Dokumen'],
            ['Agenda surat masuk dan surat keluar', 'Dokumen'],
            ['Dokumen administrasi yang tertata dan terkelola', 'Dokumen'],
            ['Surat/dokumen yang telah digandakan dan didistribusikan', 'Dokumen'],
            ['Data administrasi yang terinput dan terbarui', 'Kegiatan'],
            ['Bahan administrasi rapat/kegiatan kedinasan', 'Dokumen'],
            ['Arsip/dokumen yang tertata dan tersimpan sesuai klasifikasi', 'Dokumen'],
            ['Rekapitulasi dan laporan administrasi', 'Dokumen'],
            ['Layanan administrasi', 'Kegiatan'],
            ['Laporan pelaksanaan tugas kedinasan lainnya', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Surat masuk', 'tp' => [1]],
            ['nama' => 'Surat keluar/naskah dinas', 'tp' => [2]],
            ['nama' => 'Disposisi pimpinan', 'tp' => [4]],
            ['nama' => 'Dokumen administrasi kedinasan', 'tp' => [3]],
            ['nama' => 'Data pegawai/unit kerja', 'tp' => [5]],
            ['nama' => 'Formulir administrasi', 'tp' => [9]],
            ['nama' => 'Bahan rapat/kegiatan', 'tp' => [6]],
            ['nama' => 'Daftar hadir', 'tp' => [6]],
            ['nama' => 'Dokumen dan arsip', 'tp' => [7]],
            ['nama' => 'Data hasil pelaksanaan kegiatan', 'tp' => [8]],
            ['nama' => 'Permintaan layanan administrasi', 'tp' => [9]],
            ['nama' => 'Peraturan dan ketentuan administrasi', 'tp' => range(1, 10), 'semua' => true],
            ['nama' => 'Instruksi/arahan pimpinan', 'tp' => [10]],
            ['nama' => 'Data dan informasi kedinasan', 'tp' => [8, 10]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Peraturan dan ketentuan administrasi',
            'Data dan informasi kedinasan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // =========================================================================
    // 9. KEPALA SUBBAGIAN RUMAH TANGGA (ID 316) - Hal 36-38
    // =========================================================================
    private function seedJab316(): void
    {
        $ut = $this->upsertUt(316, [
            'kode_jabatan' => 'DJA.1.04.02',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin, mengoordinasikan, mengendalikan, dan mengevaluasi pelaksanaan urusan rumah tangga kantor yang meliputi pengelolaan sarana dan prasarana, layanan operasional perkantoran, pemeliharaan aset, keamanan, kebersihan, protokoler, serta dukungan fasilitas kerja guna menunjang kelancaran pelaksanaan tugas dan fungsi organisasi sesuai ketentuan yang berlaku.',
            'pendidikan_formal' => 'Minimal S-1/D-IV bidang Manajemen, Administrasi Negara/Publik, Ekonomi, Hukum, atau bidang yang relevan',
            'pendidikan_pelatihan' => ['Diklat PKP'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun'],
            'waktu_efektif' => 1300,
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Bagian Rumah Tangga, Sekretariat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Bagian Rumah Tangga, Sekretariat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu memimpin, mengoordinasikan, mengendalikan, dan mengevaluasi penyelenggaraan layanan rumah tangga melalui perencanaan kebutuhan, pengelolaan sarana prasarana, pengendalian BMN, pengawasan pemeliharaan fasilitas, koordinasi layanan operasional, pembinaan pegawai, serta penyusunan laporan guna mendukung kelancaran pelaksanaan tugas organisasi.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 19,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'tanggung_jawab' => [
                'Kelancaran pelayanan rumah tangga dan operasional kantor.',
                'Ketepatan perencanaan kebutuhan sarana dan prasarana kantor.',
                'Optimalisasi penggunaan dan pemeliharaan fasilitas kantor.',
                'Ketertiban administrasi pengelolaan barang dan perlengkapan kantor.',
                'Kualitas pelaksanaan koordinasi dan pelayanan internal.',
                'Kebenaran laporan pelaksanaan kegiatan Subbagian Rumah Tangga.',
            ],
            'wewenang' => [
                'Mengarahkan dan mengendalikan pelaksanaan tugas pegawai pada Subbagian Rumah Tangga.',
                'Mengusulkan kebutuhan sarana dan prasarana kantor.',
                'Melakukan koordinasi dengan unit kerja terkait layanan rumah tangga.',
                'Melakukan pengawasan pelaksanaan pemeliharaan fasilitas kantor.',
                'Memberikan rekomendasi perbaikan layanan operasional rumah tangga.',
                'Memanfaatkan sumber daya yang tersedia sesuai ketentuan.',
            ],
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyiapkan kebutuhan konsumsi dan jamuan rapat Pimpinan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Mereviu Pelaksanaan Pelayanan Operasional Perkantoran', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 60],
            ['nama' => 'Menyiapkan rencana pemeliharaan dan perawatan Barang Milik Negara (BMN) kendaraan dinas dan alat pengolah data', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 15],
        ]);

        $this->saveHk($ut->id, [
            ['Rencana Kegiatan subbag rumah tangga', 'Kegiatan'],
            ['Jadual kegiatan', 'Kegiatan'],
            ['Pembinaan pelaksanaan tugas', 'Kegiatan'],
            ['Arahan', 'Kegiatan'],
            ['Laporan temuan', 'Dokumen'],
            ['Laporan Pemantauan', 'Dokumen'],
            ['Laporan evaluasi', 'Dokumen'],
            ['Laporan pelaksanaan tugas', 'Dokumen'],
            ['Tugas lain-lain', 'Dokumen'],
            ['Draft Laporan tugas lain dan atau tugas tambahan', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Daftar Peserta Rapat', 'tp' => [1]],
            ['nama' => 'Rencana program kerja Eselon IV lainnya Untuk Penjadualan kegiatan', 'tp' => [1, 2]],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK)', 'tp' => [1, 2, 3]],
            ['nama' => 'Daftar Permintaan Ruang Sidang', 'tp' => [1]],
            ['nama' => 'Laporan hasil temuan untuk Pelaksanaan kegiatan', 'tp' => [2, 3]],
            ['nama' => 'Jadual dan rencana kegiatan pemantauan untuk Pemantauan pelaksanaan program kegiatan', 'tp' => [2]],
            ['nama' => 'Rencana dan realisasi program kerja untuk Pelaksanaan evaluasi tugas/kegiatan program kerja di lingkungan subbag rumah tangga', 'tp' => [2]],
            ['nama' => 'Rencana dan realisasi program kerja untuk Laporan pelaksanaan program kerja di lingkungan subbag rumah tangga', 'tp' => [3]],
            ['nama' => 'Perintah pimpinan untuk Pelaksanaan tugas lain-lain', 'tp' => [4]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [4]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 4), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Rumah Tangga', 'tp' => range(1, 4), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 4), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Rumah Tangga',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Rumah Tangga',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // =========================================================================
    // 10. PENATA LAYANAN OPERASIONAL - SUBBAG RT (ID 317) - Hal 39-41
    // =========================================================================
    private function seedJab317(): void
    {
        $this->seedPenataLayananOperasional(317, 'Kepala Subbagian Rumah Tangga', 15);
    }

    // =========================================================================
    // 11. PENGOLAH DATA DAN INFORMASI - SUBBAG RT (ID 318) - Hal 42-44
    // =========================================================================
    private function seedJab318(): void
    {
        $this->seedPengolahData(318, 'Kepala Subbagian Rumah Tangga', 30, 13);
    }

    // =========================================================================
    // 12. OPERATOR LAYANAN OPERASIONAL - SUBBAG RT (ID 319) - Hal 45-47
    // =========================================================================
    private function seedJab319(): void
    {
        $ut = $this->upsertUt(319, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => 'Kepala Subbagian Rumah Tangga',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan layanan operasional pimpinan meliputi pengoperasian dan pemeliharaan kendaraan dinas, pelayanan transportasi, serta dukungan kelancaran mobilitas pimpinan sesuai ketentuan dan arahan pimpinan.',
            'pendidikan_formal' => 'SLTA/SMA/SMK sederajat, Administrasi Perkantoran dansejenisnya.',
            'pendidikan_pelatihan' => ['Pelatihan Mengemudi; Defensive Driving/Mengemudi Berkeselamatan; Pelayanan Prima; P3K/Penanganan Keadaan Darurat; Pemeliharaan Kendaraan Ringan; Etika dan Protokoler Pelayanan Pimpinan'],
            'pengalaman_kerja' => ['Memiliki pengalaman sebagai pengemudi/driver atau pekerjaan yang berkaitan dengan pelayanan operasional kendaraan'],
            'waktu_efektif' => 1300,
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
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
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 11,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyiapkan kendaraan dinas sebelum digunakan untuk mendukung mobilitas pimpinan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Mengemudikan kendaraan dinas untuk mengantar dan menjemput pimpinan sesuai jadwal dan tujuan yang ditetapkan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 70],
            ['nama' => 'Memastikan keselamatan, keamanan, kenyamanan, dan ketepatan waktu selama perjalanan pimpinan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 70],
            ['nama' => 'Memeriksa kondisi kendaraan secara rutin, meliputi bahan bakar, oli, ban, rem, lampu, dan perlengkapan keselamatan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menjaga kebersihan, kerapian, dan kesiapan kendaraan dinas.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menentukan dan menyesuaikan rute perjalanan berdasarkan tujuan, kondisi lalu lintas, dan pertimbangan keamanan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Memberikan pelayanan dan dukungan operasional kepada pimpinan selama pelaksanaan perjalanan atau kegiatan kedinasan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Melaksanakan perawatan ringan kendaraan dan melaporkan kerusakan atau gangguan kendaraan kepada atasan/petugas yang berwenang.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Mengelola pencatatan penggunaan kendaraan, perjalanan, bahan bakar, dan pemeliharaan kendaraan.', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Melaksanakan koordinasi terkait jadwal, lokasi, dan kebutuhan transportasi pimpinan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 80],
            ['nama' => 'Menjaga kerahasiaan informasi dan pembicaraan pimpinan yang diketahui selama melaksanakan tugas.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 80],
            ['nama' => 'Melaksanakan tugas operasional lainnya yang diberikan oleh pimpinan sesuai dengan tugas dan fungsi jabatan.', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 70],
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
            ['nama' => 'Jadwal kegiatan pimpinan', 'tp' => [1, 2, 10]],
            ['nama' => 'Perintah/arahan pimpinan', 'tp' => [2, 7, 12]],
            ['nama' => 'Surat tugas/perintah perjalanan dinas', 'tp' => [2, 3]],
            ['nama' => 'Informasi tujuan dan lokasi kegiatan', 'tp' => [2, 6]],
            ['nama' => 'Jadwal perjalanan dinas', 'tp' => [2, 10]],
            ['nama' => 'Informasi kondisi lalu lintas', 'tp' => [6]],
            ['nama' => 'Dokumen kendaraan', 'tp' => [1, 4, 9]],
            ['nama' => 'Data kondisi kendaraan', 'tp' => [4, 8]],
            ['nama' => 'Catatan penggunaan kendaraan', 'tp' => [9]],
            ['nama' => 'Data penggunaan bahan bakar', 'tp' => [9]],
            ['nama' => 'Data pemeliharaan dan perbaikan kendaraan', 'tp' => [8, 9]],
            ['nama' => 'Informasi kebutuhan operasional pimpinan', 'tp' => [7, 11]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => range(1, 12), 'semua' => true],
            ['nama' => 'Program Kerja, POK, serta Jadwal dan Rencana Kegiatan', 'tp' => range(1, 12), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) terkait pengemudi dan pelayanan yang baik',
            'Catatan program kerja',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // =========================================================================
    // 13. KEPALA SUBBAGIAN PERLENGKAPAN (ID 320) - Hal 49-51
    // =========================================================================
    private function seedJab320(): void
    {
        $ut = $this->upsertUt(320, [
            'kode_jabatan' => 'DJA.1.04.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin, mengoordinasikan, mengendalikan, dan mengevaluasi pelaksanaan urusan perlengkapan yang meliputi perencanaan kebutuhan, pengadaan, penerimaan, penyimpanan, pendistribusian, inventarisasi, pemanfaatan, pemeliharaan, pengamanan, dan pelaporan Barang Milik Negara (BMN) serta perlengkapan kantor guna mendukung kelancaran pelaksanaan tugas dan fungsi organisasi sesuai ketentuan peraturan perundang-undangan.',
            'pendidikan_formal' => 'Minimal S-1/D-IV bidang Manajemen, Administrasi Negara/Publik, Ekonomi, Akuntansi, Hukum, atau bidang relevan',
            'pendidikan_pelatihan' => ['Diklat PKP'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat dengan Jabatan Pelaksana paling singkat 4 (empat) tahun'],
            'waktu_efektif' => 1300,
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Bagian Perlengkapan, Sekretariat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pelaksana dan/atau PPNPN', 'unit_kerja' => 'Bagian Perlengkapan, Sekretariat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko5(),
            'keterampilan_kerja' => 'Mampu memimpin, mengoordinasikan, dan mengendalikan pengelolaan perlengkapan serta Barang Milik Negara melalui kegiatan perencanaan kebutuhan, pengadaan, penerimaan, inventarisasi, distribusi, pemeliharaan, penatausahaan, evaluasi, dan pelaporan aset guna mendukung kelancaran pelaksanaan tugas organisasi.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 19,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'tanggung_jawab' => [
                'Ketepatan perencanaan kebutuhan perlengkapan kantor.',
                'Tertib administrasi pengelolaan Barang Milik Negara.',
                'Kesesuaian penggunaan barang dengan ketentuan yang berlaku.',
                'Keakuratan data inventaris dan laporan BMN.',
                'Kelancaran penyediaan perlengkapan untuk mendukung tugas organisasi.',
                'Keamanan dan pemeliharaan barang inventaris kantor.',
            ],
            'wewenang' => [
                'Mengarahkan dan mengendalikan pelaksanaan tugas pegawai pada Subbagian Perlengkapan.',
                'Mengusulkan kebutuhan barang dan perlengkapan kantor.',
                'Melakukan koordinasi pengelolaan perlengkapan dan BMN.',
                'Melakukan pengawasan administrasi dan fisik barang.',
                'Memberikan rekomendasi terkait pengelolaan dan pemanfaatan barang.',
                'Melakukan evaluasi pelaksanaan pengelolaan perlengkapan.',
            ],
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Menyiapkan pengelolaan BMN', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 80],
            ['nama' => 'Menyiapkan Koordinasi Teknis Pengadaan Barang/Jasa', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 80],
            ['nama' => 'Menyiapkan Pengadaan Langganan Daya dan Jasa', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 80],
            ['nama' => 'Menyiapkan Pengadaan Barang/Jasa Peralatan dan Fasilitas Kantor', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 80],
            ['nama' => 'Menyiapkan Layanan Operasional Kantor lainnya', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 80],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 80],
        ]);

        $this->saveHk($ut->id, [
            ['Rencana Kerja Subbag Perlengkapan', 'Dokumen'],
            ['Draft Laporan', 'Dokumen'],
            ['Draft Laporan Data Barang', 'Dokumen'],
            ['Draft Laporan tugas lain dan atau tugas tambahan', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Rencana Pedoman Kerja Subbag Perlengkapan untuk Penyusunan program kerja Subbag Perlengkapan', 'tp' => [4]],
            ['nama' => 'Laporan Tahunan Semester I,II dan Triwulan untuk Inventarisasi BMN', 'tp' => [1]],
            ['nama' => 'Laporan Inventarisasi BMN untuk Penyiapan usul Penghapusan,Lelang', 'tp' => [1]],
            ['nama' => 'POK untuk Penjadualan kegiatan dan penyusunan rencana pengadaan dan revisi', 'tp' => [2]],
            ['nama' => 'Surat Keputusan Sekretaris Ditjen/Kuasa Pengguna Barang untuk Pendistribusian Barang, Transfer Barang, mutasi Barang', 'tp' => [5]],
            ['nama' => 'PMK, Disposisi atasan untuk Pengajuan PSP, Wasdal, Alih Status', 'tp' => [3]],
            ['nama' => 'SOP dan peraturan-peraturan terkait untuk Memantau kegiatan di lingkungan subbag perlengkapan', 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [6]],
            ['nama' => 'SOP Peraturan yang berlaku', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Sub Bagian Perlengkapan', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan Sub Bagian Perlengkapan', 'tp' => range(1, 6), 'semua' => true],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'tp' => range(1, 6), 'semua' => true],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian perlengkapan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perlengkapan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // =========================================================================
    // 14. PENGELOLA PENGADAAN BARANG/JASA AHLI PERTAMA - SUBBAG PERLENGKAPAN (ID 321) - Hal 52-58
    // =========================================================================
    private function seedJab321(): void
    {
        $ut = $this->upsertUt(321, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => 'Kepala Subbagian Perlengkapan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengelolaan pengadaan barang/jasa pemerintah yang meliputi perencanaan, persiapan, pelaksanaan pemilihan penyedia, evaluasi, pengendalian, dokumentasi, dan pelaporan pengadaan barang/jasa sesuai ketentuan peraturan perundang-undangan guna mendukung pelaksanaan tugas dan fungsi organisasi.',
            'pendidikan_formal' => 'Minimal S-1/D-IV bidang Ekonomi, Manajemen, Teknik, Hukum, Administrasi Negara/Publik, atau bidang yang relevan',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Memiliki pengalaman dalam pelaksanaan tugas dibidang pengadaa barang dan jasa paling singkat 2 (dua) tahun'],
            'waktu_efektif' => 1300,
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Pengadaan Barang dan Jasa', 'unit_kerja' => 'K/L di bidang Pengadaan Barang dan Jasa, Ditjen Badilag, UKPBJ Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko4(),
            'keterampilan_kerja' => 'Mampu melaksanakan pengelolaan pengadaan barang/jasa pemerintah melalui kegiatan identifikasi kebutuhan, penyusunan dokumen pengadaan, analisis harga, penyusunan bahan HPS, pelaksanaan pemilihan penyedia, evaluasi dokumen, pengelolaan administrasi kontrak, penggunaan aplikasi pengadaan elektronik, serta penyusunan laporan pengadaan sesuai ketentuan yang berlaku.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => $this->defaultFungsiData(),
            'fungsi_orang' => $this->defaultFungsiOrang(),
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 17,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
            'tanggung_jawab' => [
                'Ketepatan penyusunan dokumen pengadaan barang/jasa.',
                'Kelengkapan administrasi proses pengadaan.',
                'Ketepatan pelaksanaan tahapan pengadaan sesuai prosedur.',
                'Keakuratan data dan informasi pendukung pengadaan.',
                'Keamanan dan kerahasiaan dokumen pengadaan sesuai kewenangan.',
                'Ketertiban dokumentasi dan pelaporan kegiatan pengadaan.',
            ],
            'wewenang' => [
                'Mengakses data dan dokumen yang diperlukan dalam proses pengadaan sesuai kewenangan.',
                'Melakukan pengolahan data pendukung pengadaan barang/jasa.',
                'Menyusun bahan dokumen pengadaan.',
                'Melakukan evaluasi administrasi dan teknis sesuai penugasan.',
                'Memberikan masukan teknis dalam proses pengadaan.',
                'Menggunakan aplikasi pengadaan barang/jasa pemerintah.',
            ],
        ]);

        $tpData = [
            ['nama' => 'Melakukan identifikasi/reviu kebutuhan dan penetapan barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Menyusun spesifikasi teknis dan Kerangka Acuan Kerja (KAK) Pengadaan Barang/Jasa Pemerintah', 'satuan' => 'Dokumen', 'jml' => 20, 'jam' => 15],
            ['nama' => 'Menyusun harga perkiraan sendiri pada pekerjaan dengan output barang jadi, layanan jasa lainnya yang sederhana, atau pekerjaan konsultan perseorangan', 'satuan' => 'Dokumen', 'jml' => 20, 'jam' => 15],
            ['nama' => 'Mereviu dokumen perencanaan pengadaan', 'satuan' => 'Dokumen', 'jml' => 20, 'jam' => 15],
            ['nama' => 'Mengklarifikasi usulan barang/jasa untuk masuk katalog elektronik', 'satuan' => 'Dokumen', 'jml' => 5, 'jam' => 9],
            ['nama' => 'Mengidentifikasi rencana umum pengadaan (norma, standar, peraturan, dan manual) pada tahap perencanaan pengadaan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 6],
            ['nama' => 'Mengidentifikasi permasalahan penggunaan sistem informasi atau aplikasi pada tahap perencanaan pengadaan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 6],
            ['nama' => 'Menganalisis temuan hasil pemeriksaaan pada tahap perencanaan pengadaan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 9],
            ['nama' => 'Melakukan reviu dokumen persiapan pada pekerjaan yang dilakukan dengan metode pemilihan pengadaan langsung, tender cepat, atau epurchasing', 'satuan' => 'Dokumen', 'jml' => 20, 'jam' => 15],
            ['nama' => 'Melakukan penyusunan dan penjelasan dokumen pemilihan pada pekerjaan yang dilakukan dengan metode pemilihan pengadaan langsung atau tender cepat', 'satuan' => 'Dokumen', 'jml' => 20, 'jam' => 15],
            ['nama' => 'Melakukan evaluasi penawaran dengan metode evaluasi harga terendah sistem gugur', 'satuan' => 'Dokumen', 'jml' => 20, 'jam' => 15],
            ['nama' => 'Melakukan penilaian kualifikasi pada pengadaan langsung', 'satuan' => 'Dokumen', 'jml' => 20, 'jam' => 15],
            ['nama' => 'Melakukan pengadaan barang/jasa secara epurchasing dan pembelian melalui toko daring (online)', 'satuan' => 'Dokumen', 'jml' => 20, 'jam' => 15],
            ['nama' => 'Melakukan negosiasi dengan mengacu pada harga perkiraan sendiri dan standar harga/biaya', 'satuan' => 'Dokumen', 'jml' => 20, 'jam' => 15],
            ['nama' => 'Mereviu dokumen persiapan pengadaan', 'satuan' => 'Dokumen', 'jml' => 20, 'jam' => 15],
            ['nama' => 'Mengidentifikasi permasalahan penggunaan sistem informasi atau aplikasi pada tahap pemilihan penyedia;', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Menganalisis temuan hasil pemeriksaaan pada tahap pemilihan penyedia barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Menyusun laporan tahunan pengadaan barang/jasa pemerintah', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Melakukan perumusan kontrak pengadaan barang/jasa pemerintah dalam bentuk surat perintah kerja', 'satuan' => 'Dokumen', 'jml' => 40, 'jam' => 15],
            ['nama' => 'Melakukan pengendalian pelaksanaan kontrak pada pekerjaan dengan output barang jadi, layanan jasa lainnya yang sederhana, atau pekerjaan konsultan perseorangan', 'satuan' => 'Dokumen', 'jml' => 40, 'jam' => 15],
            ['nama' => 'Melakukan serah terima hasil pengadaan pada pekerjaan dengan output barang jadi, layanan jasa lainnya yang sederhana, atau pekerjaan konsultan perseorangan;', 'satuan' => 'Dokumen', 'jml' => 40, 'jam' => 15],
            ['nama' => 'Menyusun instrumen evaluasi kinerja penyedia pengadaan barang/jasa pemerintah', 'satuan' => 'Dokumen', 'jml' => 40, 'jam' => 15],
            ['nama' => 'Mengidentifikasi norma, standar, peraturan, dan manual pada tahap pengelolaan kontrak pengadaan barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Mengidentifikasi permasalahan penggunaan sistem informasi atau aplikasi pada tahap pengelolaan kontrak pengadaan barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Menganalisis temuan hasil pemeriksaaan pada tahap pengelolaan kontrak pengadaan barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            ['nama' => 'Melakukan penyusunan rencana dan persiapan pengadaan secara swakelola pada pekerjaan yang pelaksanaannya mengacu pada standar, pedoman, petunjuk pelaksanaan, atau petunjuk teknis', 'satuan' => 'Dokumen', 'jml' => 30, 'jam' => 15],
            ['nama' => 'Melaksanakan pengelolaan pengadaan secara swakelola pada pekerjaan yang pelaksanaannya mengacu pada standar, pedoman, petunjuk pelaksanaan, atau petunjuk teknis', 'satuan' => 'Dokumen', 'jml' => 30, 'jam' => 15],
            ['nama' => 'Mengidentifikasi norma, standar, peraturan, dan manual pada pengadaan barang/jasa pemerintah secara swakelola', 'satuan' => 'Dokumen', 'jml' => 30, 'jam' => 15],
            ['nama' => 'Menganalisis temuan hasil pemeriksaaan pada pengadaan barang/jasa pemerintah secara swakelola', 'satuan' => 'Dokumen', 'jml' => 30, 'jam' => 15],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan tugas dan tanggung jawab masing-masing untuk kelancaran pelaksanaan tugas pada unit kerja yang bersangkutan', 'satuan' => 'Dokumen', 'jml' => 30, 'jam' => 15],
            ['nama' => 'Melaporkan pelaksanaan tugas kepada pimpinan', 'satuan' => 'Dokumen', 'jml' => 30, 'jam' => 15],
        ];
        $tpMap = $this->saveTps($ut->id, $tpData);

        $hkData = [];
        foreach ($tpData as $t) {
            $hkData[] = ['Dokumen ' . $t['nama'], 'Dokumen'];
        }
        $this->saveHk($ut->id, $hkData);

        $bkData = [
            ['nama' => 'RKBMN/ Usulan Pengadaan Barang dan Jasa', 'tp' => [1]],
            ['nama' => 'Rencana Umum Pengadaan (RUP), Anggaran Kegiatan', 'tp' => [2]],
            ['nama' => 'Dokumen Harga Pasar', 'tp' => [3]],
            ['nama' => 'Dokumen Usulan Pengadaan/ RKBMN', 'tp' => [4]],
            ['nama' => 'Dokumen Perencanaan Pengadaan', 'tp' => [5, 8]],
            ['nama' => 'RUP', 'tp' => [6, 7]],
            ['nama' => 'Spesifikasi Teknis, KAK, POK, HPS', 'tp' => [9, 10]],
            ['nama' => 'Surat Penawaran', 'tp' => [11]],
            ['nama' => 'Dokumen Kualifikasi', 'tp' => [12]],
            ['nama' => 'Dokumen Persiapan Pengadaan Barang/Jasa', 'tp' => [13, 15]],
            ['nama' => 'Surat Penawaran, HPS', 'tp' => [14]],
            ['nama' => 'SPSE', 'tp' => [16]],
            ['nama' => 'Dokumen Pemilihan Penyedia', 'tp' => [17, 19]],
            ['nama' => 'Dokumen Pengadaan Barang dan Jasa', 'tp' => [18, 22]],
            ['nama' => 'Dokumen Kontrak', 'tp' => [20]],
            ['nama' => 'Barang/Jasa sesuai Kontrak dan Dokumen Kontrak', 'tp' => [21]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku dan Dokumen Kontrak', 'tp' => [23, 25]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku dan SPSE', 'tp' => [24]],
            ['nama' => 'Usulan Kegiatan', 'tp' => [26]],
            ['nama' => 'TOR/KAK, RUP (Rencana Umum Pengadaan), spesifikasi teknis, anggaran kegiatan', 'tp' => [27]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'tp' => [28]],
            ['nama' => 'Dokumen Pertanggungjawaban Kegiatan', 'tp' => [29]],
            ['nama' => 'Disposisi Pimpinan', 'tp' => [30]],
            ['nama' => 'Seluruh Dokumen Pengadaan Barang dan Jasa', 'tp' => [31]],
        ];
        $this->saveBk($ut->id, $bkData, $tpMap);

        $this->savePk($ut->id, [
            'Usulan Pengadaan dan atau RKBMN untuk Penyusunan rencana Pengadaan Barang dan Jasa',
            'Laporan Pengadaan Barang dan Jasa',
            'Sistem Pengadaan Secara Elektoronik (LPSE, Inaproc, Digipay)',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    // =========================================================================
    // 15. PENATA LAYANAN OPERASIONAL - SUBBAG PERLENGKAPAN (ID 322) - Hal 59-62
    // =========================================================================
    private function seedJab322(): void
    {
        $this->seedPenataLayananOperasional(322, 'Kepala Subbagian Perlengkapan', 16);
    }

    // =========================================================================
    // REUSABLE SEEDER UTILITIES
    // =========================================================================
    private function seedPenataLayananOperasional(int $jabId, string $pengawasNama, int $kls): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => $pengawasNama,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan operasional pelayanan administrasi, meliputi perencanaan, pelaksanaan, pengendalian dan evaluasi layanan serta pengelolaan data dan dokumen administratif sesuai ketentuan peraturan perundang-undangan. Memastikan terselengaranya pelayanan/administrasi yang tertib, tepat waktu, efektif, efisien, dan berorientasi pada kepuasan pegawai.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['Pengalaman dibidang administrasi/pelayanan publik'],
            'waktu_efektif' => 1300,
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
            'kelas_jabatan' => $kls,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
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
            ['nama' => 'Berkoordinasi dengan rekan kerja dan instansi terkait dalam penyelesaian pekerjaan', 'satuan' => 'kegiatan', 'jml' => 12, 'jam' => 15],
            ['nama' => 'Memberikan masukan terkait perbaikan proses kerja administratif', 'satuan' => 'kegiatan', 'jml' => 12, 'jam' => 15],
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

    private function seedPengolahData(int $jabId, string $pengawasNama, int $jamPerItem = 15, int $kls = 13): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => null,
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Umum',
            'pengawas' => $pengawasNama,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan teknis operasional yang meliputi pengumpulan, pencatatan, verifikasi, pengolahan, penyajian serta pemeliharaan data dan informasi, mendukung tersedianya data yang akurat, lengkap dan mutakhir sebagai dasar dalam perencanaan, pelaporan, monitoring, evaluasi serta pelayanan.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['Pengalaman dibidang administrasi/pelayanan publik'],
            'waktu_efektif' => 1300,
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
            'kelas_jabatan' => $kls,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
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
        ]);

        $tpMap = $this->saveTps($ut->id, [
            ['nama' => 'Mengumpulkan data dari unit kerja/instansi terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jamPerItem],
            ['nama' => 'Melakukan verifikasi dan validasi data untuk menjamin kelengkapan dan kebenaran', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jamPerItem],
            ['nama' => 'Menginput dan mengolah data ke dalam sistem /aplikasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jamPerItem],
            ['nama' => 'Menyusun rekapitulasi, tabel, grafik dan ringkasan data', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => $jamPerItem],
            ['nama' => 'Menyajikan data dan informasi dalam bentuk laporan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jamPerItem],
            ['nama' => 'Melakukan pemeliharaan arsip data baik manual maupun elektronik', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => $jamPerItem],
            ['nama' => 'Membantu pengembangan dan pemanfaatan aplikasi pengolahan data', 'satuan' => 'Kegiatan', 'jml' => 3, 'jam' => $jamPerItem],
            ['nama' => 'Menyusun laporan hasil pengolahan data dan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jamPerItem],
            ['nama' => 'Menyimpan dan menjaga kerahasiaan data sesuai ketentuan', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => $jamPerItem],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jamPerItem],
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

