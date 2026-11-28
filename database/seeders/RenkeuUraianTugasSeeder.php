<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\UraianTugas;
use App\Models\TugasPokok;
use App\Models\HasilKerja;
use App\Models\BahanKerja;
use App\Models\PerangkatKerja;
use Illuminate\Support\Facades\DB;

class RenkeuUraianTugasSeeder extends Seeder
{
    /**
     * Seeder untuk seluruh 22 Formasi Jabatan di Bagian Perencanaan dan Keuangan (REN KEU)
     * berdasarkan dokumen resmi "REN KEU" (94 halaman).
     */
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Kabag Renkeu (Hal 3-6)
            $this->seedJab239();

            // 2. Analis Anggaran Ahli Muda (Hal 7-9)
            $this->seedJab240();

            // 3. Analis Pengelola Keuangan APBN Ahli Muda (Hal 14-17)
            $this->seedJab241();

            // 4. Perencana Ahli Muda (Hal 10-13)
            $this->seedJab242();

            // 5. Kasubbag Perencanaan Program dan Penyusunan Anggaran (Hal 19-22) - NOMOR 12
            $this->seedJab243();

            // 6. Perencana Ahli Pertama (Hal 23-25)
            $this->seedJab244();

            // 7. Analis Anggaran Ahli Pertama (Hal 30-32)
            $this->seedJab245();

            // 8. Penata Layanan Operasional (Hal 37-40)
            $this->seedJab246();

            // 9. Pengolah Data dan Informasi (Hal 26-29)
            $this->seedJab247();

            // 10. Pengadministrasi Perkantoran (Hal 33-36)
            $this->seedJab248();

            // 11. Kasubbag Anggaran dan Perbendaharaan (Hal 42-44)
            $this->seedJab249();

            // 12. Analis Pengelolaan Keuangan APBN Ahli Pertama (Hal 45-48)
            $this->seedJab250();

            // 13. Pranata Keuangan APBN Mahir (Hal 49-53)
            $this->seedJab251();

            // 14. Arsiparis Ahli Pertama (Hal 54-58)
            $this->seedJab252();

            // 15. Pranata Keuangan APBN Terampil (Hal 59-64)
            $this->seedJab253();

            // 16. Penata Layanan Operasional (Operator) (Hal 65-69)
            $this->seedJab254();

            // 17. Pengolah Data dan Informasi (Klerek) (Hal 70-73)
            $this->seedJab255();

            // 18. Kasubbag Akuntansi (Hal 75-77)
            $this->seedJab256();

            // 19. Analis Pengelolaan Keuangan APBN Ahli Pertama (Hal 78-81)
            $this->seedJab257();

            // 20. Pranata Keuangan APBN Terampil (Hal 82-86)
            $this->seedJab258();

            // 21. Penata Layanan Operasional (Operator) (Hal 87-91)
            $this->seedJab259();

            // 22. Pengolah Data dan Informasi (Klerek) (Hal 92-94)
            $this->seedJab260();
        });
    }

    // Helper functions
    private function upsertUt(int $jabId, array $data): UraianTugas
    {
        $jab = \App\Models\Jabatan::find($jabId);
        $ut = UraianTugas::firstOrNew(['jabatan_id' => $jabId, 'tahun' => 2026]);
        foreach ($data as $k => $v) {
            $ut->$k = $v;
        }
        if (!$ut->kode_jabatan || $ut->kode_jabatan === '-') {
            $ut->kode_jabatan = $jab ? $jab->kode_jabatan : '-';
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

    private function defaultRisiko(): array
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

    // ==========================================
    // IMPLEMENTASI PER JABATAN
    // ==========================================

    /**
     * Hal 3-6 | ID 239: Kepala Bagian Perencanaan dan Keuangan (JAB-002)
     */
    private function seedJab239(): void
    {
        $ut = $this->upsertUt(239, [
            'kode_jabatan' => 'DJA.1.01',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melaksanakan kegiatan Penyiapan bahan konsultasi penyusunan dan program, penyusunan dan pelaksanan anggaran dan perbendaharaan serta pembuatan laporan dan verifikasi keuangan dilingkungan Ditjen Badan Peradilan Agama',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKA atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang perencanaan dan keuangan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang perencanaan dan keuangan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Bagian Perencanaan dan Keuangan',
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
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang perencanaan dan keuangan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 22,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Mereviu draft Rencana Strategis (Renstra)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Mereviu draft Rencana Kerja (Renja)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Mereviu draft Rencana Kerja dan Anggaran (RKA) dan Konsep Daftar Isian Pelaksanaan Anggaran (DIPA)', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Mereviu draft usulan Revisi Anggaran', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Mereviu draft Rencana Penarikan Dana (RPD)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Mereviu dokumen Pertanggungjawaban Keuangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            ['nama' => 'Mereviu draft Laporan Pertanggungjawaban (LPJ)', 'satuan' => 'Laporan', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Mereviu draft Laporan Keuangan (CALK UE I)', 'satuan' => 'Laporan', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Mereviu draft Laporan Keuangan (CALK Satker)', 'satuan' => 'Laporan', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Mereviu laporan Monev Bappenas/SMART DJA/RKP', 'satuan' => 'Laporan', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Rencana Strategis (Renstra)', 'Dokumen'],
            ['Rencana Kerja (Renja)', 'Dokumen'],
            ['Rencana Kerja dan Anggaran (RKA)', 'Dokumen'],
            ['Daftar Isian Pelaksanaan Anggaran (DIPA)', 'Dokumen'],
            ['Pertanggungjawaban Keuangan', 'Dokumen'],
            ['Revisi Anggaran', 'Dokumen'],
            ['Pertanggungjawaban Keuangan', 'Dokumen'],
            ['Laporan Pertanggungjawaban (LPJ)', 'Laporan'],
            ['Laporan Keuangan (CALK UE I)', 'Laporan'],
            ['Laporan Keuangan (CALK Satker)', 'Laporan'],
            ['Laporan Monitoring', 'Laporan'],
            ['Tugas tambahan lainnya', 'Laporan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'RPJMN, RKP, IKU, Renstra', 'semua' => false, 'tp' => [1, 2]],
            ['nama' => 'Renja, DIPA', 'semua' => false, 'tp' => [3, 4]],
            ['nama' => 'TOR & RAB Kegiatan, Usulan Revisi', 'semua' => false, 'tp' => [4]],
            ['nama' => 'POK, Laporan realisasi anggaran, laporan realisasi kinerja, laporan IKPA', 'semua' => false, 'tp' => [5, 6, 10]],
            ['nama' => 'SPP, SPM dan Bukti-bukti Pertanggungjawaban', 'semua' => false, 'tp' => [6]],
            ['nama' => 'Laporan SAKTI Modul Bendahara', 'semua' => false, 'tp' => [7]],
            ['nama' => 'Laporan SAKTI Modul GLP dan Aset UKE I', 'semua' => false, 'tp' => [8]],
            ['nama' => 'Laporan SAKTI Modul GLP dan Aset Satker dan BAR', 'semua' => false, 'tp' => [9]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [11]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => range(1, 11)],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan', 'semua' => true, 'tp' => range(1, 11)],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 7-9 | ID 240: Analis Anggaran/Analis Keuangan Negara Ahli Muda (JAB-003)
     */
    private function seedJab240(): void
    {
        $ut = $this->upsertUt(240, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan Penyusunan dokumen pelaksanaan anggaran dan perbendaharaan serta menerbitkan surat perintah pembayaran kepada kantor pelayanan perbendaharaan Negara di lingkungan Ditjen Badan Peradilan Agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Memiliki pengalaman dalam pelaksanaan tugas di bidang pengelolaan keuangan APBN paling singkat 2 (dua) tahun'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Ketelitian dalam input dan verifikasi dokumen keuangan',
                'Kesesuaian pelaksanaan anggaran dengan regulasi',
                'Kerahasiaan dan keamanan data dan dokumen',
            ],
            'wewenang' => [
                'Mengakses sistem pengelolaan keuangan sesuai hak akses',
                'Menyusun draft dokumen penganggaran',
                'Memberikan masukan teknis dalam pelaksanaan anggaran',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Pengelola Keuangan dan Pengawasan', 'unit_kerja' => 'K/L di bidang Keuangan dan Pengawasan, Ditjen Badilag, Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang perencanaan dan keuangan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 18,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Menyiapkan bahan Rencana Penarikan Dana (RPD)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 75],
            ['nama' => 'Menghimpun dokumen pertanggungjawaban keuangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menyiapkan bahan Laporan Pertanggungjawaban (LPJ)', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 25],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['RPD', 'Dokumen'],
            ['Pertanggungjawaban Keuangan', 'Dokumen'],
            ['Laporan Pertanggungjawaban (LPJ)', 'Laporan'],
            ['Tugas tambahan lainnya', 'Laporan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'POK, Laporan realisasi anggaran, laporan realisasi kinerja, laporan IKPA', 'semua' => false, 'tp' => [1, 3]],
            ['nama' => 'SPP, SPM dan Bukti-bukti Pertanggungjawaban', 'semua' => false, 'tp' => [2]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan', 'semua' => true, 'tp' => [1, 2, 3, 4]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 10-13 | ID 242: Perencana Ahli Muda (JAB-005)
     */
    private function seedJab242(): void
    {
        $ut = $this->upsertUt(242, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Bertugas, bertanggung jawab, dan berwewenang untuk menyusun rencana pelaksanaan kebijakan, rencana, dan program, kegiatan sektoral, lintas sektor, dan regional serta anggaran pembangunan strategis jangka pendek di Lingkungan Ditjen Badilag dan Pengadilan di bawahnya.',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) dari semua disiplin ilmu',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => [
                'Nilai predikat kinerja paling rendah bernilai baik dalam 2 (dua) tahun terakhir',
                'Memiliki pengalaman dalam pelaksanaan tugas dibidang Perencanaan paling singkat 2 (dua) tahun',
            ],
            'waktu_efektif' => 1300,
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
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang perencanaan dan keuangan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 18,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Memformulasikan sajian untuk analisis', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Melakukan Riset Kebijakan Untuk Menghasilkan Dokumen Bahan Perencanaan Pembangunan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Menyusun Kaidah Pelaksanaan Rencana Pembangunan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 150],
            ['nama' => 'Menyusun Alternatif dan Model Hubungan Kausal/Fungsional', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 75],
            ['nama' => 'Menguji Alternatif Kriteria dan Model', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 75],
            ['nama' => 'Menyusun Perencanaan Kebijakan Strategis Jangka Pendek', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Menyusun Perencanaan Program dan Kegiatan Lintas Sektoral', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Menyusun Perencanaan Program dan Kegiatan Regional', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Menyusun Perencanaan Program dan Kegiatan Sektoral', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Menyusun Rancangan Rencana Anggaran dan Pembiayaan Pembangunan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Melakukan Telaahan Lingkup Sektoral/Regional Terhadap Proses dan Hasil Pembahasan Anggaran dengan Mitra Legislatif', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Melaksanakan pengendalian dan Evaluasi Pelaksanaan Rencana Pembangunan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 75],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan tugas dan tanggung jawab masing-masing untuk kelancaran pelaksanaan tugas pada unit kerja yang bersangkutan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 25],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Laporan pengumpulan dan pengolahan data', 'Laporan'],
            ['Laporan analisis perumusan isu strategis dan masalah', 'Laporan'],
            ['Rancangan Dokumen Perencanaan', 'Laporan'],
            ['Laporan pemantauan pelaksanaan rencana pembangunan', 'Laporan'],
            ['Rancangan dokumen evaluasi pembangunan', 'Laporan'],
            ['Tugas tambahan lainnya', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Data statistik terkait', 'semua' => false, 'tp' => [1, 2, 6]],
            ['nama' => 'Hasil kajian/analisis terkait', 'semua' => false, 'tp' => [2, 3]],
            ['nama' => 'Data capaian kinerja periode sebelumnya', 'semua' => false, 'tp' => [3]],
            ['nama' => 'Dokumen perencanaan periode sebelumnya', 'semua' => false, 'tp' => [3]],
            ['nama' => 'Dokumen perencanaan Mahkamah Agung RI', 'semua' => false, 'tp' => [3]],
            ['nama' => 'Dokumen pemantauan pelaksanaan rencana kerja', 'semua' => false, 'tp' => [4, 5, 6]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [13]],
            ['nama' => 'SOP serta Peraturan yang berlaku', 'semua' => true, 'tp' => range(1, 13)],
        ], $tpMap);

        $this->savePk($ut->id, [
            'DIPA dan POK',
            'Dokumen Perencanaan terdahulu (Renja, Renstra, dll)',
            'Dokumen Perencanaan Mahkamah Agung RI',
            'SOP serta Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 14-17 | ID 241: Analis Pengelola Keuangan APBN Ahli Muda (JAB-004)
     */
    private function seedJab241(): void
    {
        $ut = $this->upsertUt(241, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan analisis, evaluasi, dan penyusunan rekomendasi terkait pengelolaan keuangan Anggaran Pendapatan dan Belanja Negara (APBN) yang meliputi perencanaan, pelaksanaan, penatausahaan, pelaporan, serta pertanggungjawaban keuangan negara sesuai dengan peraturan perundang-undangan yang berlaku, guna mendukung pengelolaan fiskal yang efektif, efisien, akuntabel, dan berkelanjutan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) atau setara',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait'],
            'pengalaman_kerja' => ['Memiliki pengalaman dalam pelaksanaan tugas dibidang pengelolaan keuangan APBN paling singkat 2 (dua) tahun'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Ketepatan dan akurasi data keuangan',
                'Kepatuhan terhadap ketentuan anggaran',
                'Ketertiban administrasi keuangan',
                'Kerahasiaan dan keamanan dokumen keuangan',
            ],
            'wewenang' => [
                'Mengakses sistem informasi keuangan',
                'Menyusun draft perencanaan anggaran kegiatan',
                'Menganalisis kebutuhan anggaran unit kerja',
                'Menyusun laporan dan data pendukung audit',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan di bidang perencanaan dan keuangan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 18,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Menganalisa kualitas rencana pelaksanaan kegiatan dan rencana penarikan dana', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 25],
            ['nama' => 'Menganalisa kebutuhan penyedia', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Menganalisa klasifikasi kegiatan swakelola', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Menganalisa penolakan SPP', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menganalisa kesalahan SPM', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menganalisa retur SP2D', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menganalisa revolving uang persediaan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menganalisis data-data transaksi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menganalisis berita acara rekonsialisasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 25],
            ['nama' => 'Menganalisis data/dokumen pendukung laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menganalisis laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Menganalisa hasil monitoring dan evaluasi penyusunan laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Menganalisis permasalahan temuan hasil pemeriksaan pada laporan keuangan dan rencana tindak lanjutnya', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Menganalisis penatausahaan dokumen', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan tugas dan tanggung jawab masing-masing untuk kelancaran pelaksanaan tugas pada unit kerja yang bersangkutan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Dokumen analisis kualitas rencana pelaksanaan kegiatan dan rencana penarikan dana', 'Dokumen'],
            ['Dokumen analisis kebutuhan penyedia barang/jasa', 'Dokumen'],
            ['Dokumen klasifikasi dan analisis jenis kegiatan swakelola/non-swakelola', 'Dokumen'],
            ['Laporan analisis penyebab penolakan SPP dan rekomendasi perbaikan', 'Dokumen'],
            ['Laporan analisis kesalahan SPM dan usulan tindak lanjut', 'Dokumen'],
            ['Laporan analisis retur SP2D dan penyebabnya', 'Dokumen'],
            ['Laporan analisis dan rekomendasi pengelolaan uang persediaan', 'Dokumen'],
            ['Dokumen analisis transaksi keuangan berdasarkan data yang tersedia', 'Dokumen'],
            ['Laporan hasil analisis berita acara rekonsiliasi dan tindak lanjutnya', 'Dokumen'],
            ['Laporan validasi dan analisis dokumen pendukung laporan keuangan', 'Dokumen'],
            ['Dokumen analisis atas laporan keuangan', 'Dokumen'],
            ['Laporan hasil analisis Monev dan rekomendasi perbaikan penyusunan laporan', 'Dokumen'],
            ['Laporan analisis temuan audit dan rencana aksi penyelesaiannya', 'Dokumen'],
            ['Laporan evaluasi sistem penatausahaan dokumen dan rekomendasi perbaikan', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'RKA-K/L, DIPA, jadwal kegiatan, rencana kas', 'semua' => false, 'tp' => [1]],
            ['nama' => 'Rencana umum pengadaan (RUP), TOR/KAK, spesifikasi teknis', 'semua' => false, 'tp' => [2]],
            ['nama' => 'TOR/KAK kegiatan, dokumen RKA, pedoman swakelola', 'semua' => false, 'tp' => [3]],
            ['nama' => 'SPP yang ditolak, notifikasi penolakan, data transaksi', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Dokumen SPM, data revisi, bukti pendukung pembayaran', 'semua' => false, 'tp' => [5]],
            ['nama' => 'Dokumen SP2D, surat pengembalian, rekening bank', 'semua' => false, 'tp' => [6]],
            ['nama' => 'Laporan pertanggungjawaban UP/TUP, bukti pengeluaran, saldo kas', 'semua' => false, 'tp' => [7]],
            ['nama' => 'Buku besar, jurnal transaksi, laporan realisasi anggaran', 'semua' => false, 'tp' => [8]],
            ['nama' => 'Berita acara rekonsiliasi, selisih data, dokumen transaksi', 'semua' => false, 'tp' => [9]],
            ['nama' => 'Bukti transaksi, nota, faktur, kuitansi, kontrak', 'semua' => false, 'tp' => [10]],
            ['nama' => 'Laporan keuangan (SAI, Neraca, LRA, LO)', 'semua' => false, 'tp' => [11]],
            ['nama' => 'Hasil monitoring & evaluasi, instrumen penilaian', 'semua' => false, 'tp' => [12]],
            ['nama' => 'LHP (Laporan Hasil Pemeriksaan), temuan BPK/Itjen', 'semua' => false, 'tp' => [13]],
            ['nama' => 'SOP penatausahaan, dokumen arsip, sistem arsip', 'semua' => false, 'tp' => [14]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [15]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Laporan Keuangan dan Realisasi Anggaran',
            'Sistem Aplikasi Keuangan (SAKTI, OM-SPAN)',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 19-22 | ID 243: Kepala Subbagian Perencanaan Program dan Penyusunan Anggaran (JAB-006) - NOMOR 12
     */
    private function seedJab243(): void
    {
        $ut = $this->upsertUt(243, [
            'kode_jabatan' => 'DJA.1.01.01',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melakukan Perencanaan program dan Penyusunan Anggaran di lingkungan Ditjen Badan Peradilan Agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional paling singkat 4 (empat) tahun'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang perencanaan program dan penyusunan anggaran',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang perencanaan program dan penyusunan anggaran',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Subbagian perencanaan program dan penyusunan anggaran',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pelaksana dan Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang perencanaan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 19,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Menyiapkan bahan penyusunan Rencana Strategis (Renstra)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 120],
            ['nama' => 'Menyiapkan bahan penyusunan Rencana Kerja (Renja)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Menyiapkan bahan penyusunan Rencana Kerja dan Anggaran (RKA) dan Daftar Isian Pelaksanaan Anggaran (DIPA)', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Menyiapkan bahan usulan Revisi Anggaran', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 50],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 75],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Rencana Strategis', 'Dokumen'],
            ['Rencana Kinerja Tahunan', 'Dokumen'],
            ['Revisi Anggaran', 'Dokumen'],
            ['RKA-K/L dan DIPA', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'RPJMN, RKP, IKU, Renstra', 'semua' => false, 'tp' => [1, 2]],
            ['nama' => 'Renja, DIPA', 'semua' => false, 'tp' => [2, 3, 4]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [5]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => [1, 2, 3, 4, 5]],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan', 'semua' => true, 'tp' => [1, 2, 3, 4, 5]],
            ['nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian perencanaan dan keuangan', 'semua' => true, 'tp' => [1, 2, 3, 4, 5]],
            ['nama' => 'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan', 'semua' => true, 'tp' => [1, 2, 3, 4, 5]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 23-25 | ID 244: Perencana Ahli Pertama (JAB-007)
     */
    private function seedJab244(): void
    {
        $ut = $this->upsertUt(244, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => 'Kepala Subbagian Perencanaan Program dan Penyusunan Anggaran',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Bertugas, bertanggung jawab, dan berwewenang untuk menyiapkan data dan dokumen pendukung lain untuk penyusunan dokumen dan evaluasi pelaksanaan rencana pembangunan tahunan di Lingkungan Ditjen Badilag dan Pengadilan di bawahnya.',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) dari semua disiplin ilmu',
            'pendidikan_pelatihan' => ['Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Memiliki pengalaman dalam pelaksanaan tugas dibidang Perencanaan paling singkat 2 (dua) tahun'],
            'waktu_efektif' => 1300,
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
                ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan di bidang perencanaan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 17,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Mengumpulkan dan mengolah data perencanaan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Menganalisis isu strategis dan permasalahan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Menyusun rancangan dokumen perencanaan (Renstra, IKU, RKT, PKT, Rencana Aksi, LKJIP)', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 100],
            ['nama' => 'Menyajikan data dan informasi pelaksanaan rencana pembangunan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyiapkan bahan pemantauan pelaksanaan rencana pembangunan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 100],
            ['nama' => 'Menyiapkan bahan penyusunan laporan evaluasi pembangunan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 100],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan tugas dan tanggung jawab masing-masing untuk kelancaran pelaksanaan tugas pada unit kerja yang bersangkutan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 25],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Laporan pengumpulan dan pengolahan data', 'Laporan'],
            ['Laporan analisis perumusan isu strategis dan masalah', 'Laporan'],
            ['Rancangan Dokumen Perencanaan', 'Laporan'],
            ['Laporan pemantauan pelaksanaan rencana pembangunan', 'Laporan'],
            ['Rancangan dokumen evaluasi pembangunan', 'Laporan'],
            ['Tugas tambahan lainnya', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Data statistik terkait', 'semua' => false, 'tp' => [1, 2, 6]],
            ['nama' => 'Hasil kajian/analisis terkait', 'semua' => false, 'tp' => [2, 3]],
            ['nama' => 'Data capaian kinerja periode sebelumnya', 'semua' => false, 'tp' => [3]],
            ['nama' => 'Dokumen pemantauan pelaksanaan rencana kerja', 'semua' => false, 'tp' => [4, 5, 6]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [7]],
            ['nama' => 'SOP serta Peraturan yang berlaku', 'semua' => true, 'tp' => range(1, 7)],
        ], $tpMap);

        $this->savePk($ut->id, [
            'DIPA dan POK',
            'Dokumen Perencanaan terdahulu (Renja, Renstra, dll)',
            'Dokumen Perencanaan Mahkamah Agung RI',
            'SOP serta Peraturan yang berlaku',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 30-32 | ID 245: Analis Anggaran/Analis Keuangan Negara Ahli Pertama (JAB-008)
     */
    private function seedJab245(): void
    {
        $ut = $this->upsertUt(245, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => 'Kepala Subbagian Perencanaan Program dan Penyusunan Anggaran',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melakukan Penyusunan dokumen pelaksanaan anggaran dan perbendaharaan serta menerbitkan surat perintah pembayaran kepada kantor pelayanan perbendaharaan Negara di lingkungan Ditjen Badan Peradilan Agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Memiliki pengalaman dalam pelaksanaan tugas di bidang pengelolaan keuangan APBN paling singkat 2 (dua) tahun'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Ketelitian dalam input dan verifikasi dokumen keuangan',
                'Kesesuaian pelaksanaan anggaran dengan regulasi',
                'Kerahasiaan dan keamanan data dan dokumen',
            ],
            'wewenang' => [
                'Mengakses sistem pengelolaan keuangan sesuai hak akses',
                'Menyusun draft dokumen penganggaran',
                'Memberikan masukan teknis dalam pelaksanaan anggaran',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Pengelola Keuangan dan Pengawasan', 'unit_kerja' => 'K/L di bidang Keuangan dan Pengawasan, Ditjen Badilag, Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan dibidang analisa anggaran keuangan negara',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 15,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Menyiapkan bahan Rencana Penarikan Dana (RPD)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 75],
            ['nama' => 'Menghimpun dokumen pertanggungjawaban keuangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menyiapkan bahan Laporan Pertanggungjawaban (LPJ)', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 25],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['RPD', 'Dokumen'],
            ['Pertanggungjawaban Keuangan', 'Dokumen'],
            ['Laporan Pertanggungjawaban (LPJ)', 'Laporan'],
            ['Tugas tambahan lainnya', 'Laporan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'POK, Laporan realisasi anggaran, laporan realisasi kinerja, laporan IKPA', 'semua' => false, 'tp' => [1, 3]],
            ['nama' => 'SPP, SPM dan Bukti-bukti Pertanggungjawaban', 'semua' => false, 'tp' => [2]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan', 'semua' => true, 'tp' => [1, 2, 3, 4]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 37-40 | ID 246: Penata Layanan Operasional (JAB-009)
     */
    private function seedJab246(): void
    {
        $ut = $this->upsertUt(246, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => 'Kepala Subbagian Perencanaan Program dan Penyusunan Anggaran',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan operasional pelayanan administrasi, meliputi perencanaan, pelaksanaan, pengendalian dan evaluasi layanan serta pengelolaan data dan dokumen administratif sesuai ketentuan peraturan perundang-undangan. Memastikan terselengaranya pelayanan/administrasi yang tertib, tepat waktu, efektif, efisien, dan berorientasi pada kepuasan pegawai.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['Pengalaman dibidang administrasi/pelayanan publik'],
            'waktu_efektif' => 1300,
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
            'risiko_bahaya' => [
                ['bahaya' => 'Depresive Disorder', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Hemoroid', 'penyebab' => 'Terlalu sering duduk'],
                ['bahaya' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Gastritis', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Penyakit Mata (Miopia, Hipermetropia, Astigmatisme)', 'penyebab' => 'Terlalu sering menatap layar PC/Laptop'],
            ],
            'keterampilan_kerja' => 'Mampu melaksanakan administrasi perkantoran dan layanan operasional melalui kegiatan pengelolaan dokumen, surat-menyurat, data administrasi, penyiapan kegiatan, pelayanan internal, serta penggunaan aplikasi perkantoran untuk mendukung kelancaran pelaksanaan tugas organisasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 15,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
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

        $this->saveHk($ut->id, [
            ['Dokumen administrasi yang diproses/diterbitkan sesuai ketentuan', 'Dokumen'],
            ['Laporan realisasi kegiatan pelayanan', 'Dokumen'],
            ['Data dan arsip pelayanan yang tertata rapi', 'Dokumen'],
            ['Informasi pelayanan yang akurat dan tepat waktu', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Nota dinas, disposisi, instruksi kerja, draf laporan kegiatan', 'semua' => false, 'tp' => [1, 10, 11]],
            ['nama' => 'Data dan informasi operasional', 'semua' => false, 'tp' => [2, 3, 5, 6, 9, 12, 13]],
            ['nama' => 'Peraturan dan Ketentuan (Peraturan perundang-undangan, SOP unit kerja)', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Agenda kegiatan kedinasan', 'semua' => false, 'tp' => [7, 8]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [14]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => range(1, 14)],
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
     * Hal 26-29 | ID 247: Pengolah Data dan Informasi (JAB-010)
     */
    private function seedJab247(): void
    {
        $this->seedPengolahDataGeneric(247, 'Kepala Subbagian Perencanaan Program dan Penyusunan Anggaran', 25, 13);
    }

    /**
     * Hal 33-36 | ID 248: Pengadministrasi Perkantoran (JAB-011)
     */
    private function seedJab248(): void
    {
        $ut = $this->upsertUt(248, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => 'Kepala Subbagian Perencanaan Program dan Penyusunan Anggaran',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan administrasi perkantoran meliputi penerimaan, pencatatan, pengelolaan, penggandaan, penyimpanan, pendistribusian, dan penataan dokumen serta data administrasi sesuai dengan ketentuan yang berlaku guna mendukung kelancaran pelaksanaan tugas dan tertib administrasi pada unit kerja.',
            'pendidikan_formal' => 'SLTA/SMA/SMK sederajat, Administrasi Perkantoran, Manajemen, Akuntansi, atau bidang lain yang relevan.',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['Pengalaman dibidang administrasi/pelayanan publik'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Menjamin ketepatan dan ketertiban pencatatan surat masuk dan surat keluar sesuai dengan prosedur yang berlaku.',
                'Menjaga keamanan dan kerahasiaan dokumen serta data administrasi yang menjadi tanggung jawabnya.',
                'Menjamin ketertiban penataan dan penyimpanan dokumen/arsip sehingga mudah ditemukan dan digunakan ketika diperlukan.',
                'Menjamin ketepatan penginputan dan pemutakhiran data administrasi pada aplikasi atau sistem yang digunakan.',
                'Menjamin ketepatan pendistribusian surat dan dokumen sesuai disposisi dan tujuan.',
                'Menyiapkan kelengkapan administrasi rapat dan kegiatan kedinasan sesuai kebutuhan.',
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
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Kepala Bagian', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Kepala Subbagian', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
                ['jabatan' => 'Pejabat Fungsional/Pelaksana', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => [
                ['bahaya' => 'Depresive Disorder', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Hemoroid', 'penyebab' => 'Terlalu sering duduk'],
                ['bahaya' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Gastritis', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Penyakit Mata (Miopia, Hipermetropia, Astigmatisme)', 'penyebab' => 'Terlalu sering menatap layar PC/Laptop'],
            ],
            'keterampilan_kerja' => 'Mampu melaksanakan kegiatan administrasi perkantoran melalui pengelolaan surat menyurat, dokumen, arsip, data administrasi, pelayanan internal, serta penggunaan aplikasi perkantoran untuk mendukung kelancaran pelaksanaan tugas dan fungsi organisasi.',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 11,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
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
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Surat, dokumen, dan bahan administrasi yang telah diterima dan diperiksa', 'Dokumen'],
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
            ['nama' => 'Surat masuk', 'semua' => false, 'tp' => [1]],
            ['nama' => 'Surat keluar/naskah dinas', 'semua' => false, 'tp' => [2, 4]],
            ['nama' => 'Disposisi pimpinan', 'semua' => false, 'tp' => [4, 10]],
            ['nama' => 'Dokumen administrasi kedinasan', 'semua' => false, 'tp' => [3]],
            ['nama' => 'Data pegawai/unit kerja', 'semua' => false, 'tp' => [5]],
            ['nama' => 'Formulir administrasi', 'semua' => false, 'tp' => [9]],
            ['nama' => 'Bahan rapat/kegiatan', 'semua' => false, 'tp' => [6]],
            ['nama' => 'Daftar hadir', 'semua' => false, 'tp' => [6]],
            ['nama' => 'Dokumen dan arsip', 'semua' => false, 'tp' => [7]],
            ['nama' => 'Data hasil pelaksanaan kegiatan', 'semua' => false, 'tp' => [8]],
            ['nama' => 'Permintaan layanan administrasi', 'semua' => false, 'tp' => [9]],
            ['nama' => 'Peraturan dan ketentuan administrasi', 'semua' => true, 'tp' => range(1, 10)],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Peraturan dan ketentuan administrasi',
            'Data dan informasi kedinasan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 42-44 | ID 249: Kepala Sub Bagian Anggaran dan Perbendaharaan (JAB-012)
     */
    private function seedJab249(): void
    {
        $ut = $this->upsertUt(249, [
            'kode_jabatan' => 'DJA.1.01.02',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melakukan Penyusunan dokumen pelaksanaan anggaran dan perbendaharaan serta menerbitkan surat perintah pembayaran kepada kantor pelayanan perbendaharaan Negara di lingkungan Ditjen Badan Peradilan Agama.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional paling singkat 4 (empat) tahun'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang anggaran dan perbendaharaan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang anggaran dan perbendaharaan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Subbagian anggaran dan perbendaharaan',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pelaksana dan Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang anggaran dan perbendaharaan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 19,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Menyiapkan bahan Rencana Penarikan Dana (RPD)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 75],
            ['nama' => 'Menghimpun dokumen pertanggungjawaban keuangan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            ['nama' => 'Menyiapkan bahan Laporan Pertanggungjawaban (LPJ)', 'satuan' => 'Laporan', 'jml' => 12, 'jam' => 25],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['RPD', 'Dokumen'],
            ['Pertanggungjawaban Keuangan', 'Dokumen'],
            ['Laporan Pertanggungjawaban (LPJ)', 'Laporan'],
            ['Tugas tambahan lainnya', 'Laporan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'POK, Laporan realisasi anggaran, laporan realisasi kinerja, laporan IKPA', 'semua' => false, 'tp' => [1, 3]],
            ['nama' => 'SPP, SPM dan Bukti-bukti Pertanggungjawaban', 'semua' => false, 'tp' => [2]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan', 'semua' => true, 'tp' => [1, 2, 3, 4]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 45-48 | ID 250: Analis Pengelolaan Keuangan APBN Ahli Pertama (JAB-013)
     */
    private function seedJab250(): void
    {
        $this->seedAnalisKeuanganPertamaGeneric(250, 'Kepala Sub Bagian Anggaran dan Perbendaharaan');
    }

    /**
     * Hal 49-53 | ID 251: Pranata Keuangan APBN Mahir (JAB-014)
     */
    private function seedJab251(): void
    {
        $this->seedPranataKeuanganGeneric(251, 'Kepala Sub Bagian Anggaran dan Perbendaharaan', 'Mahir', 12, 16);
    }

    /**
     * Hal 54-58 | ID 252: Arsiparis Ahli Pertama (JAB-015)
     */
    private function seedJab252(): void
    {
        $ut = $this->upsertUt(252, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => 'Kepala Sub Bagian Anggaran dan Perbendaharaan',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan kearsipan yang meliputi pengelolaan arsip dinamis dan arsip stasis, pembinaan kearsipan sesuai dengan kaidah kearsipan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) atau setara',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Pengalaman di bidang kearsipan'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Menjaga terciptanya arsip dari kegiatan instansi',
                'Menjaga ketersediaan arsip yang autentik dan terpercaya sebagai alat bukti yang sah',
                'Menjaga terwujudnya pengelolaan arsip yang andal dan pemanfaatan arsip sesuai dengan ketentuan peraturan perundang-undangan',
                'Menjaga keamanan dan keselamatan arsip',
                'Menjaga keselamatan dan kelestarian arsip',
                'Menyediakan informasi guna meningkatkan kualitas pelayanan publik',
            ],
            'wewenang' => [
                'Menutup penggunaan arsip yang meliputi tanggung jawabnya oleh pengguna arsip apabila dipandang penggunaan arsip dapat merusak keamanan informasi dan/atau fisik arsip',
                'Menutup penggunaan arsip yang meliputi tanggung jawabnya oleh pengguna arsip apabila dipandang penggunaan arsip yang tidak berhak',
                'Melakukan penelusuran arsip pada pencipta arsip berdasarkan penugasan oleh pimpinan pencipta arsip',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Kearsipan', 'unit_kerja' => 'K/L di bidang Kearsipan, Ditjen Badilag, Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian kegiatan di bidang perencanaan dan keuangan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 16,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Melakukan seleksi arsip inaktif yang akan dimusnahkan', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 35],
            ['nama' => 'Melaksanakan pemusnahan arsip', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 35],
            ['nama' => 'Melakukan penyeleksian arsip inaktif yang akan diserahkan', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 30],
            ['nama' => 'Melaksanakan penyerahan arsip statis', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 30],
            ['nama' => 'Melakukan penelusuran sumber/arsip dan referensi dalam rangka penyusunan sarana bantu penemuan kembali arsip statis (guide arsip)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melakukan rewashing arsip microfilm/microfische dan atau laminasi arsip peta', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Melakukan penelusuran dan pemindaian arsip sesuai tema dalam rangka pelaksanaan pameran arsip tekstual dan virtual', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Melakukan penyusunan katalog/display unjuk citra pameran arsip tekstual dan virtual', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Melakukan Pelayanan Arsip Statis (Layanan Jasa Penelusuran)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melakukan penelusuran referensi dan pencarian data dalam rangka penyusunan SOP Kearsipan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 30],
            ['nama' => 'Melakukan penilaian prestasi kerja Arsiparis tingkat Instansi', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melakukan identifikasi dan pengolahan data', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Mengikuti kegiatan ilmiah di bidang kearsipan secara langsung', 'satuan' => 'Sertifikat', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melakukan pengembangan teknologi di bidang kearsipan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            ['nama' => 'Melakukan penyusunan/penyiapan bahan materi penyuluhan bimtek, bimkos, apresiasi, sosialosasi kearsipan.', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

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
            ['Daftar arsip yang telah di publikasi di jaringan informasi kearsipan nasional (JIKN)', 'Dokumen'],
            ['Mengikuti seminar workshop atau diskusi ilmiah', 'Dokumen'],
            ['Naskah keputusan atas produk temuan teknologi tepat guna', 'Dokumen'],
            ['Penulisan handout atau modul diklat', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Melaksanakan kegiatan pengolaan arsip dinamis', 'semua' => false, 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Melaksanakan kegiatan pengolaan arsip statis', 'semua' => false, 'tp' => [5, 6, 7, 8, 9]],
            ['nama' => 'Pembinaan kerasipan', 'semua' => false, 'tp' => [10, 11]],
            ['nama' => 'Pengolahan dan penyajian arsip menjadi informasi', 'semua' => false, 'tp' => [12]],
            ['nama' => 'Tugas tambahan', 'semua' => false, 'tp' => [13, 14, 15]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => range(1, 15)],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Peraturan perundang-undangan yang berlaku',
            'Perka ANRI no. 4 tahun 2017',
            'Perka ANRI no. 23 tahun 2017',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 59-64 | ID 253: Pranata Keuangan APBN Pelaksana/ Terampil (JAB-016)
     */
    private function seedJab253(): void
    {
        $this->seedPranataKeuanganGeneric(253, 'Kepala Sub Bagian Anggaran dan Perbendaharaan', 'Pelaksana/ Terampil', 15, 15);
    }

    /**
     * Hal 65-69 | ID 254: Penata Layanan Operasional (Operator) (JAB-017)
     */
    private function seedJab254(): void
    {
        $this->seedOperatorPenataGeneric(254, 'Kepala Sub Bagian Anggaran dan Perbendaharaan', 15);
    }

    /**
     * Hal 70-73 | ID 255: Pengolah Data dan Informasi (Klerek) (JAB-018)
     */
    private function seedJab255(): void
    {
        $this->seedKlerekPengolahGeneric(255, 'Kepala Sub Bagian Anggaran dan Perbendaharaan', 21, 13);
    }

    /**
     * Hal 75-77 | ID 256: Kepala Subbagian Akuntansi (JAB-019)
     */
    private function seedJab256(): void
    {
        $ut = $this->upsertUt(256, [
            'kode_jabatan' => 'DJA.1.01.03',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Memimpin dan melakukan Pelaksanaan Penyusunan laporan keuangan dan verifikasi di lingkungan Ditjen Badan Peradilan Agama di lingkungan Ditjen Badan Peradilan Agama berdasarkan peraturan dan ketentuan yang berlaku untuk mewujudkan laporan akuntansi yang akuntabel.',
            'pendidikan_formal' => 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat PKP atau yang setara'],
            'pengalaman_kerja' => ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional paling singkat 4 (empat) tahun'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang akuntansi dan pelaporan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang akuntansi dan pelaporan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Subbagian Akuntansi',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen, eselon I yang lain lingkup Mahkamah Agung dan antar instansi terkait',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan, penataan, dan evaluasi organisasi serta penyusunan laporan lingkungan Direktorat Jenderal Badan Peradilan Agama',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama', 'dalam_hal' => 'Dalam rangka konsultasi'],
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi'],
                ['jabatan' => 'Pelaksana dan Fungsional', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengendalian dibidang pelaporan dan akutansi keuangan',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 19,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Menyiapkan data laporan Monev Bappenas/SMART DJA/RKP', 'satuan' => 'Laporan', 'jml' => 4, 'jam' => 75],
            ['nama' => 'Menyiapkan bahan Laporan Keuangan (CALK UKE I)', 'satuan' => 'Laporan', 'jml' => 2, 'jam' => 150],
            ['nama' => 'Menyiapkan bahan Laporan Keuangan (CALK Satker)', 'satuan' => 'Laporan', 'jml' => 2, 'jam' => 150],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 50],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Laporan Monitoring', 'Laporan'],
            ['Laporan Keuangan (CALK UE I)', 'Laporan'],
            ['Laporan Keuangan (CALK Satker)', 'Laporan'],
            ['Tugas tambahan lainnya', 'Laporan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Laporan realisasi anggaran, laporan realisasi kinerja, laporan IKPA', 'semua' => false, 'tp' => [1]],
            ['nama' => 'Laporan SAKTI Modul GLP dan Aset UKE I', 'semua' => false, 'tp' => [2]],
            ['nama' => 'Laporan SAKTI Modul GLP dan Aset Satker dan BAR', 'semua' => false, 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan', 'semua' => true, 'tp' => [1, 2, 3, 4]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    /**
     * Hal 78-81 | ID 257: Analis Pengelolaan Keuangan APBN Ahli Pertama (JAB-020)
     */
    private function seedJab257(): void
    {
        $this->seedAnalisKeuanganPertamaGeneric(257, 'Kepala Subbagian Akuntansi');
    }

    /**
     * Hal 82-86 | ID 258: Pranata Keuangan APBN Pelaksana/Terampil (JAB-021)
     */
    private function seedJab258(): void
    {
        $this->seedPranataKeuanganGeneric(258, 'Kepala Subbagian Akuntansi', 'Pelaksana/ Terampil', 15, 15);
    }

    /**
     * Hal 87-91 | ID 259: Penata Layanan Operasional (Operator) (JAB-022)
     */
    private function seedJab259(): void
    {
        $this->seedOperatorPenataGeneric(259, 'Kepala Subbagian Akuntansi', 15);
    }

    /**
     * Hal 92-94 | ID 260: Pengolah Data dan Informasi (Klerek) (JAB-023)
     */
    private function seedJab260(): void
    {
        $this->seedKlerekPengolahGeneric(260, 'Kepala Subbagian Akuntansi', 15, 13);
    }

    // ==========================================
    // REUSABLE IMPLEMENTATIONS
    // ==========================================

    private function seedAnalisKeuanganPertamaGeneric(int $jabId, string $pengawasNama): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => $pengawasNama,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan pengumpulan, pengolahan, dan analisis data serta memberikan dukungan teknis di bidang pengelolaan keuangan Anggaran Pendapatan dan Belanja Negara (APBN), yang mencakup perencanaan anggaran, pelaksanaan anggaran, penatausahaan, dan pelaporan keuangan, sesuai ketentuan peraturan perundang-undangan, guna mendukung pengelolaan keuangan negara yang akuntabel dan transparan.',
            'pendidikan_formal' => 'S-1 (Strata-Satu)/D-IV (Diploma empat) atau setara',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Memiliki pengalaman dalam pelaksanaan tugas di bidang pengelolaan keuangan APBN paling singkat 2 (dua) tahun'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Ketelitian dalam input dan verifikasi dokumen keuangan',
                'Kesesuaian pelaksanaan anggaran dengan regulasi',
                'Kerahasiaan dan keamanan data dan dokumen',
            ],
            'wewenang' => [
                'Mengakses sistem pengelolaan keuangan sesuai hak akses',
                'Menyusun draft dokumen penganggaran',
                'Memberikan masukan teknis dalam pelaksanaan anggaran',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka Koordinasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Pengelola Keuangan dan Pengawasan', 'unit_kerja' => 'K/L di bidang Keuangan dan Pengawasan, Ditjen Badilag, Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan Keuangan APBN',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => 17,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Menyusun rencana pelaksanaan kegiatan dan rencana penarikan dana', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Menyusun kebutuhan penyedia barang/jasa', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Menyusun klasifikasi kegiatan swakelola dan/atau non swakelola', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Menyusun dokumen penolakan Surat Permintaan Pembayaran (SPP)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Menyusun dokumen kesalahan Surat Perintah membayar (SPM)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Menyusun dokumen retur Surat Perintah Pencairan Dana (SP2D)', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Menyusun dokumen revolving uang persediaan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Menganalisis data-data transaksi keuangan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Melaksanakan rekonsiliasi laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 4, 'jam' => 50],
            ['nama' => 'Mengolah data/dokumen pendukung laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Menyusun laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Melaksanakan monitoring dan evaluasi penyusunan laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 50],
            ['nama' => 'Menyusun ringkasan temuan dan rencana tindak lanjut atas temuan pada laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Melaksanakan penatausahaan dokumen Tingkat lanjutan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan tugas dan tanggung jawab masing-masing untuk kelancaran pelaksanaan tugas pada unit kerja yang bersangkutan', 'satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Dokumen rencana pelaksanaan kegiatan dan rencana penarikan dana', 'Dokumen'],
            ['Dokumen kebutuhan penyedia barang/jasa', 'Dokumen'],
            ['Dokumen klasifikasi kegiatan swakelola dan/atau non swakelola', 'Dokumen'],
            ['Dokumen penolakan SPP', 'Dokumen'],
            ['Dokumen kesalahan SPM', 'Dokumen'],
            ['Dokumen retur SP2D', 'Dokumen'],
            ['Dokumen revolving (perputaran) uang persediaan', 'Dokumen'],
            ['Laporan analisis transaksi keuangan', 'Dokumen'],
            ['Berita acara rekonsiliasi laporan keuangan', 'Dokumen'],
            ['Data/dokumen pendukung laporan keuangan yang telah diolah', 'Dokumen'],
            ['Laporan keuangan sesuai format dan ketentuan', 'Dokumen'],
            ['Laporan hasil monitoring dan evaluasi penyusunan laporan keuangan', 'Dokumen'],
            ['Dokumen ringkasan temuan dan rencana tindak lanjut hasil audit', 'Dokumen'],
            ['Dokumen yang telah ditata dan diarsipkan sesuai standar penatausahaan tingkat lanjutan', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'DIPA, RKA-K/L, kalender kegiatan, rencana kas', 'semua' => false, 'tp' => [1]],
            ['nama' => 'TOR/KAK, RUP (Rencana Umum Pengadaan), spesifikasi teknis', 'semua' => false, 'tp' => [2]],
            ['nama' => 'TOR/KAK, dokumen perencanaan kegiatan, ketentuan jenis pengadaan', 'semua' => false, 'tp' => [3]],
            ['nama' => 'SPP, sistem aplikasi keuangan, catatan koreksi', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Dokumen SPM, bukti pendukung pembayaran, notifikasi kesalahan', 'semua' => false, 'tp' => [5]],
            ['nama' => 'Dokumen SP2D, notifikasi retur dari KPPN, surat pengembalian', 'semua' => false, 'tp' => [6]],
            ['nama' => 'Laporan pertanggungjawaban UP/TUP, bukti pengeluaran', 'semua' => false, 'tp' => [7]],
            ['nama' => 'Buku besar, jurnal transaksi, laporan realisasi anggaran', 'semua' => false, 'tp' => [8]],
            ['nama' => 'Neraca saldo, laporan keuangan, laporan transaksi', 'semua' => false, 'tp' => [9]],
            ['nama' => 'Bukti transaksi (nota, faktur, kuitansi), kontrak, SP2D', 'semua' => false, 'tp' => [10]],
            ['nama' => 'Data transaksi, buku besar, dokumen pendukung', 'semua' => false, 'tp' => [11]],
            ['nama' => 'Data laporan keuangan, indikator penilaian, checklist evaluasi', 'semua' => false, 'tp' => [12]],
            ['nama' => 'Laporan Hasil Pemeriksaan (LHP), notulen klarifikasi', 'semua' => false, 'tp' => [13]],
            ['nama' => 'SOP penatausahaan dokumen, sistem arsip elektronik/manual', 'semua' => false, 'tp' => [14]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [15]],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Laporan Keuangan dan Realisasi Anggaran',
            'Sistem Aplikasi Keuangan (SAKTI, OM-SPAN, SMART)',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    private function seedPranataKeuanganGeneric(int $jabId, string $pengawasNama, string $jenjang, int $jam, int $kelas): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => $pengawasNama,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan teknis operasional di bidang keuangan negara yang berkaitan dengan perencanaan, pelaksanaan, dan pertanggungjawaban Anggaran Pendapatan dan Belanja Negara (APBN), serta penyusunan laporan keuangan dan administrasi keuangan, sesuai peraturan perundang-undangan yang berlaku.',
            'pendidikan_formal' => 'D-3 (Diploma tiga) bidang Ekonomi/Keuangan/Akuntansi/Manajemen/Administrasi/Hukum',
            'pendidikan_pelatihan' => ['Diklat Fungsional terkait', 'Diklat Teknis terkait'],
            'pengalaman_kerja' => ['Memiliki pengalaman dalam pelaksanaan tugas di bidang pengelolaan keuangan APBN paling singkat 2 (dua) tahun'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Menjamin terlaksananya tugas di bidang perencanaan dan keuangan',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang perencanaan dan keuangan',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya.',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Bagian Perencanaan dan Keuangan',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen',
                'Memantau pelaksanaan kegiatan program dan anggaran.',
                'Meminta data dan informasi untuk bahan penelaahan',
                'Menyempurnakan metode dan prosedur kerja yang digunakan',
            ],
            'korelasi_jabatan' => [
                ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka Konsultasi'],
                ['jabatan' => 'Pejabat Fungsional Bidang Pengelola Keuangan dan Pengawasan', 'unit_kerja' => 'K/L di bidang Keuangan dan Pengawasan, Ditjen Badilag, Mahkamah Agung RI', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ],
            'lingkungan_kerja' => $this->defaultLingkungan(),
            'risiko_bahaya' => $this->defaultRisiko(),
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan keuangan APBN',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => $kelas,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Menginventarisasi dokumen analisis realisasi belanja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menginventarisasi dokumen capaian output', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menginventarisasi dokumen pengembalian belanja', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Menyiapkan dokumen analisis revolving', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menyiapkan dokumen analisis realisasi belanja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menyiapkan dokumen capaian output', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menyiapkan dokumen pengembalian belanja', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Menginventarisir dokumen kepegawaian/dokumen sumber', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menginventarisir dokumen kepegawaian/dokumen sumber lanjutan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menyiapkan dokumen dasar pencetakan laporan transaksi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menginventarisir bahan monitoring dan evaluasi', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Melaksanakan pengelolaan data Arsip Data Komputer (ADK)', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Menginventarisir data transaksi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menginventarisir bahan rekonsiliasi laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Menginventarisir data/dokumen pendukung laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Menginventarisir data/dokumen penyusunan laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Menginventarisir data/dokumen perencanaan monitoring dan evaluasi penyusunan laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Menginventarisir data/bahan temuan atas laporan keuangan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Melaksanakan penatausahaan dokumen Tingkat dasar', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Menginventarisir data/bahan/dokumen perikatan dan pembayaran tagihan', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => $jam],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan tugas dan tanggung jawab masing-masing untuk kelancaran pelaksanaan tugas pada unit kerja yang bersangkutan;', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => $jam],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Daftar inventaris dokumen realisasi belanja', 'Dokumen'],
            ['Daftar inventaris dokumen capaian output', 'Dokumen'],
            ['Daftar inventaris dokumen pengembalian belanja', 'Dokumen'],
            ['Dokumen analisis revolving (UP/TUP)', 'Dokumen'],
            ['Dokumen analisis realisasi belanja', 'Dokumen'],
            ['Dokumen capaian output', 'Dokumen'],
            ['Dokumen pengembalian belanja', 'Dokumen'],
            ['Daftar inventaris dokumen kepegawaian', 'Dokumen'],
            ['Daftar inventaris dokumen sumber', 'Dokumen'],
            ['Dokumen siap cetak untuk laporan transaksi', 'Dokumen'],
            ['Daftar inventaris bahan Monev', 'Dokumen'],
            ['ADK yang terorganisir dan terdokumentasi', 'Dokumen'],
            ['Daftar data transaksi yang telah direkam', 'Dokumen'],
            ['Daftar bahan rekonsiliasi', 'Dokumen'],
            ['Daftar dokumen pendukung laporan keuangan', 'Dokumen'],
            ['Dokumen pendukung penyusunan laporan keuangan', 'Dokumen'],
            ['Daftar bahan rencana Monev laporan keuangan', 'Dokumen'],
            ['Daftar temuan dan tanggapan', 'Dokumen'],
            ['Dokumen yang tertata dan terdokumentasi', 'Dokumen'],
            ['Daftar inventaris perikatan dan pembayaran', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Dokumen'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Dokumen realisasi belanja', 'semua' => false, 'tp' => [1, 2]],
            ['nama' => 'Laporan capaian output kegiatan', 'semua' => false, 'tp' => [1, 2, 4]],
            ['nama' => 'Bukti pengembalian belanja, SSBP, STS', 'semua' => false, 'tp' => [1, 3]],
            ['nama' => 'Data transaksi revolving, laporan pertanggungjawaban UP/TUP', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Data realisasi anggaran, laporan keuangan internal', 'semua' => false, 'tp' => [5]],
            ['nama' => 'Data kegiatan dan output yang telah direalisasikan', 'semua' => false, 'tp' => [6]],
            ['nama' => 'Bukti transfer/pengembalian, SSBP/STP/STP-L', 'semua' => false, 'tp' => [7]],
            ['nama' => 'Dokumen kepegawaian (SK, daftar hadir, DUK)', 'semua' => false, 'tp' => [8, 9]],
            ['nama' => 'Data transaksi (ADK, jurnal, register transaksi)', 'semua' => false, 'tp' => [10]],
            ['nama' => 'File ADK dari aplikasi SAKTI/SIMAK-BMN/OMSPAN', 'semua' => false, 'tp' => [12]],
            ['nama' => 'Bukti transaksi keuangan, jurnal, register', 'semua' => false, 'tp' => [13]],
            ['nama' => 'Laporan keuangan internal, ADK, laporan bank', 'semua' => false, 'tp' => [14]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [21]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => range(1, 21)],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Perencanaan dan Keuangan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Perencanaan dan Keuangan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    private function seedOperatorPenataGeneric(int $jabId, string $pengawasNama, int $kelas): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI/Direktur Pembinaan Tenaga Teknis Peradilan Agama/Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => $pengawasNama,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan operasional pelayanan administrasi, meliputi perencanaan, pelaksanaan, pengendalian dan evaluasi layanan serta pengelolaan data dan dokumen administratif sesuai ketentuan peraturan perundang-undangan. Memastikan terselengaranya pelayanan/administrasi yang tertib, tepat waktu, efektif, efisien, dan berorientasi pada kepuasan pegawai.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['Pengalaman dibidang administrasi/pelayanan publik'],
            'waktu_efektif' => 1300,
            'tanggung_jawab' => [
                'Ketepatan, ketelitian, dan kebenaran data pelayanan',
                'Ketaatan terhadap SOP dan Peraturan',
                'Ketertiban administrasi dan keamanan dokumen',
                'Kualitas pelayanan sesuai standar',
            ],
            'wewenang' => [
                'Mengendalikan pelaksanaan tugas dan tanggung jawab Bagian Penata Layanan Operasional',
                'Memastikan terwujudnya koordinasi antar unit kerja dalam lingkungan Ditjen',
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
            'risiko_bahaya' => [
                ['bahaya' => 'Depresive Disorder', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Hemoroid', 'penyebab' => 'Terlalu sering duduk'],
                ['bahaya' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Gastritis', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Penyakit Mata (Miopia, Hipermetropia, Astigmatisme)', 'penyebab' => 'Terlalu sering menatap layar PC/Laptop'],
            ],
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan Penata Layanan Operasional Administrasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => $kelas,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Menyusun konsep surat dinas, nota dinas, disposisi, dan dokumen kedinasan lainnya', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Melakukan pencatatan, pengklasifikasian dan distribusi surat masuk dan surat keluar', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 9],
            ['nama' => 'Mengarsipkan dokumen dan berkas sesuai sistem kearsipan yang berlaku', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Membantu penyusunan laporan kegiatan rutin dan insidental unit kerja', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Menginput, memperbaharui dan mengolah data operasional pemerintahan melalui aplikasi atau sistem informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Menyusun rekapitulasi data kegiatan untuk bahan monitoring dan evaluasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Menyediakan data pendukung untuk kebutuhan pimpinan dan unit kerja terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Memberikan layanan administrasi kepada pegawai sesuai SOP unit kerja', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Membantu penanganan permohonan informasi, pengaduan atau konsultasi', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Menyampaikan informasi kegiatan/layanan secara tepat dan benar', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Membantu persiapan dan pelaksanaan rapat, pertemuan serta acara kedinasan (notulen, daftar hadir, konsumsi, perlengkapan)', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Mendukung kegiatan koordinasi, kunjungan kerja dan agenda resmi lainnya', 'satuan' => 'Kegiatan', 'jml' => 2, 'jam' => 9],
            ['nama' => 'Melaksanakan tugas protokoler sederhana (penyambutan tamu, penyediaan ruang rapat)', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Menginventarisasi, mendistribusikan dan memelihara sarana prasarana kantor', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => 9],
            ['nama' => 'Mengajukan kebutuhan ATK dan logistik pendukung operasional', 'satuan' => 'Dokumen', 'jml' => 2, 'jam' => 9],
            ['nama' => 'Menjaga kebersihan, ketertiban dan keamanan ruang kerja', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Menyusun laporan kegiatan harian, mingguan atau bulanan sesuai arahan atasan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Menyampaikan laporan pertanggungjawaban pelaksanaan tugas sesuai format yang berlaku', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => 9],
            ['nama' => 'Berkoordinasi dengan rekan kerja dan instansi terkait dalam penyelesaian pekerjaan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Memberikan masukan terkait perbaikan proses kerja administratif', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 9],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 9],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Dokumen administrasi yang diproses/diterbitkan sesuai ketentuan', 'Dokumen'],
            ['Laporan realisasi kegiatan pelayanan', 'Dokumen'],
            ['Data dan arsip pelayanan yang tertata rapi', 'Dokumen'],
            ['Informasi pelayanan yang akurat dan tepat waktu', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Surat-menyurat dan dokumen administrasi', 'semua' => false, 'tp' => [1, 4, 17, 18]],
            ['nama' => 'Data dan informasi operasional', 'semua' => false, 'tp' => [3, 5, 6, 7, 9, 10, 16, 19, 20]],
            ['nama' => 'Peraturan dan Ketentuan (SOP unit kerja)', 'semua' => false, 'tp' => [8]],
            ['nama' => 'Formulir dan instrumen kerja', 'semua' => false, 'tp' => [2, 14, 15]],
            ['nama' => 'Agenda kegiatan kedinasan', 'semua' => false, 'tp' => [11, 12, 13]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [21]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => range(1, 21)],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan',
            'Program Kerja untuk Penyusunan Rencana Kegiatan',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    private function seedKlerekPengolahGeneric(int $jabId, string $pengawasNama, int $jam, int $kelas): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI/Direktur Pembinaan Tenaga Teknis Peradilan Agama/Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => $pengawasNama,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan teknis operasional yang meliputi pengumpulan, pencatatan, verifikasi, pengolahan, penyajian serta pemeliharaan data dan informasi, mendukung tersedianya data yang akurat, lengkap dan mutakhir sebagai dasar dalam perencanaan, pelaporan, monitoring, evaluasi serta pelayanan.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['Pengalaman dibidang administrasi/pelayanan publik'],
            'waktu_efektif' => 1300,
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
            'risiko_bahaya' => [
                ['bahaya' => 'Depresive Disorder', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Hemoroid', 'penyebab' => 'Terlalu sering duduk'],
                ['bahaya' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Gastritis', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Penyakit Mata (Miopia, Hipermetropia, Astigmatisme)', 'penyebab' => 'Terlalu sering menatap layar PC/Laptop'],
            ],
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan di bidang pengolahan data dan informasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => $kelas,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Mengumpulkan data dari unit kerja/instansi terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Melakukan verifikasi dan validasi data untuk menjamin kelengkapan dan kebenaran', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menginput dan mengolah data ke dalam sistem /aplikasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menyusun rekapitulasi, tabel, grafik dan ringkasan data', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menyajikan data dan informasi dalam bentuk laporan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Melakukan pemeliharaan arsip data baik manual maupun elektronik', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Membantu pengembangan dan pemanfaatan aplikasi pengolahan data', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => $jam],
            ['nama' => 'Menyusun laporan hasil pengolahan data dan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menyimpan dan menjaga kerahasiaan data sesuai ketentuan', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Data yang telah terhimpun, tervalidasi dan terolah', 'Dokumen'],
            ['Rekapitulasi data dalam bentuk tabel/grafik/diagram', 'Dokumen'],
            ['Laporan pengolahan data dan informasi', 'Dokumen'],
            ['Arsip data manual maupul elektronik yang tertata', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Data mentah dari unit kerja dan instansi terkait', 'semua' => false, 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Dokumen Laporan dan arsip administrasi', 'semua' => false, 'tp' => [5, 6, 7, 8, 9]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [10]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => range(1, 10)],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi', 'semua' => true, 'tp' => range(1, 10)],
        ], $tpMap);

        $this->savePk($ut->id, [
            'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian Pengolah Data dan Informasi',
            'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi',
            'Jadwal dan rencana kegiatan Sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ], $tpMap);
    }

    private function seedPengolahDataGeneric(int $jabId, string $pengawasNama, int $jam, int $kelas): void
    {
        $ut = $this->upsertUt($jabId, [
            'kode_jabatan' => '-',
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => 'Sekretaris Ditjen Badilag MA-RI/Direktur Pembinaan Tenaga Teknis Peradilan Agama/Direktur Pembinaan Administrasi Peradilan Agama',
            'administrator' => 'Kepala Bagian Perencanaan dan Keuangan',
            'pengawas' => $pengawasNama,
            'pelaksana' => '-',
            'fungsional' => '-',
            'ikhtisar' => 'Melaksanakan kegiatan teknis operasional yang meliputi pengumpulan, pencatatan, verifikasi, pengolahan, penyajian serta pemeliharaan data dan informasi, mendukung tersedianya data yang akurat, lengkap dan mutakhir sebagai dasar dalam perencanaan, pelaporan, monitoring, evaluasi serta pelayanan.',
            'pendidikan_formal' => 'Diploma/S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik',
            'pendidikan_pelatihan' => ['Diklat Prajabatan dan Diklat Teknis atau sejenisnya'],
            'pengalaman_kerja' => ['Pengalaman dibidang administrasi/pelayanan publik'],
            'waktu_efektif' => 1300,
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
            'risiko_bahaya' => [
                ['bahaya' => 'Depresive Disorder', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Hemoroid', 'penyebab' => 'Terlalu sering duduk'],
                ['bahaya' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Gastritis', 'penyebab' => 'Tekanan dan volume pekerjaan'],
                ['bahaya' => 'Penyakit Mata (Miopia, Hipermetropia, Astigmatisme)', 'penyebab' => 'Terlalu sering menatap layar PC/Laptop'],
            ],
            'keterampilan_kerja' => 'Mampu melakukan pengelolaan di bidang pengolah data dan informasi',
            'bakat_kerja' => ['G', 'V', 'N', 'Q'],
            'temperamen_kerja' => ['D', 'F', 'I', 'J'],
            'minat_kerja' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => $this->defaultUpayaFisik(),
            'kondisi_fisik' => $this->defaultKondisiFisik(),
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
            'prestasi_kerja' => 'Baik/sangat baik.',
            'kelas_jabatan' => $kelas,
            'penutup_tempat' => 'Jakarta',
            'penutup_bulan_tahun' => 'September 2026',
            'penandatangan_jabatan' => 'Sekretaris',
            'penandatangan_nama' => 'Arief Hidayat',
        ]);

        $tps = [
            ['nama' => 'Mengumpulkan data dari unit kerja/instansi terkait', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Melakukan verifikasi dan validasi data untuk menjamin kelengkapan dan kebenaran', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menginput dan mengolah data ke dalam sistem /aplikasi yang tersedia', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menyusun rekapitulasi, tabel, grafik dan ringkasan data', 'satuan' => 'Dokumen', 'jml' => 6, 'jam' => $jam],
            ['nama' => 'Menyajikan data dan informasi dalam bentuk laporan', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Melakukan pemeliharaan arsip data baik manual maupun elektronik', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => $jam],
            ['nama' => 'Membantu pengembangan dan pemanfaatan aplikasi pengolahan data', 'satuan' => 'Kegiatan', 'jml' => 4, 'jam' => $jam],
            ['nama' => 'Menyusun laporan hasil pengolahan data dan informasi', 'satuan' => 'Dokumen', 'jml' => 12, 'jam' => $jam],
            ['nama' => 'Menyimpan dan menjaga kerahasiaan data sesuai ketentuan', 'satuan' => 'Kegiatan', 'jml' => 6, 'jam' => $jam],
            ['nama' => 'Melaksanakan tugas yang diberikan pimpinan sesuai dengan peraturan perundang-undangan yang berlaku', 'satuan' => 'Kegiatan', 'jml' => 12, 'jam' => $jam],
        ];
        $tpMap = $this->saveTps($ut->id, $tps);

        $this->saveHk($ut->id, [
            ['Data yang telah terhimpun, tervalidasi dan terolah', 'Dokumen'],
            ['Rekapitulasi data dalam bentuk tabel/grafik/diagram', 'Dokumen'],
            ['Laporan pengolahan data dan informasi', 'Dokumen'],
            ['Arsip data manual maupul elektronik yang tertata', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ]);

        $this->saveBk($ut->id, [
            ['nama' => 'Data mentah dari unit kerja dan instansi terkait', 'semua' => false, 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Dokumen Laporan dan arsip administrasi', 'semua' => false, 'tp' => [5, 6, 7, 8, 9]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [10]],
            ['nama' => 'Peraturan perundang-undangan yang berlaku', 'semua' => true, 'tp' => range(1, 10)],
            ['nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Pengolah Data dan Informasi', 'semua' => true, 'tp' => range(1, 10)],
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
