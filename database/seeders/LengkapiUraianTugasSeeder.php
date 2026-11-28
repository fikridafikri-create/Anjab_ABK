<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\UraianTugas;
use App\Models\TugasPokok;
use App\Models\HasilKerja;
use App\Models\BahanKerja;
use App\Models\PerangkatKerja;
use Illuminate\Support\Facades\DB;

class LengkapiUraianTugasSeeder extends Seeder
{
    /**
     * Mengisi lengkap seluruh data 11 Uraian Tugas pada database
     * agar status LENGKAP tanpa ada peringatan bagian kosong atau angka nol.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $this->seedUt268(); // Kasubbag Mutasi (dari PDF)
            $this->seedUt273(); // Kasubbag Pemberhentian dan Pensiun (dari PDF)
            $this->seedUt279(); // Kabag Ortala
            $this->seedUt239(); // Kabag Renkeu
            $this->seedUt308(); // Kabag Umum
            $this->seedUt256(); // Kasubbag Akuntansi
            $this->seedUt249(); // Kasubbag Anggaran dan Perbendaharaan
            $this->seedUt299(); // Kasubbag Dokumentasi dan Informasi
            $this->seedUt286(); // Kasubbag Kelembagaan dan Pelaporan
            $this->seedUt292(); // Kasubbag Ketatalaksanaan
        });
    }

    /**
     * UT ID: 14 | Jabatan ID: 268 | Kepala Sub Bagian Mutasi (dari PDF hal. 34-37)
     */
    private function seedUt268(): void
    {
        $ut = UraianTugas::where('jabatan_id', 268)->firstOrFail();
        $ut->kode_jabatan = 'DJA.1.02.02';
        $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
        $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
        $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
        $ut->administrator = 'Kepala Bagian Kepegawaian';
        $ut->pengawas = '-';
        $ut->pelaksana = '-';
        $ut->fungsional = '-';

        $ut->ikhtisar = 'Memimpin dan melakukan pengurusan kenaikan pangkat, penggajian, pemindahan dan mutasi kepegawaian di lingkungan Ditjen Badan Peradilan Agama berdasarkan peraturan dan ketentuan yang berlaku untuk mewujudkan pengelolaan kepegawaian yang akuntabel.';

        $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik';
        $ut->pendidikan_pelatihan = ['Diklat PKP atau yang setara'];
        $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'];
        $ut->waktu_efektif = 1300;

        $ut->tanggung_jawab = [
            'Menjamin terlaksananya tugas di bidang mutasi kepegawaian',
            'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang mutasi kepegawaian',
            'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
        ];

        $ut->wewenang = [
            'Memberi petunjuk',
            'Mengawasi pelaksanaan tugas',
            'Menegur bawahan',
            'Menolak memberikan informasi tanpa ijin atasan',
        ];

        $ut->korelasi_jabatan = [
            ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
            ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Bagian Kepegawaian, Sekretariat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
        ];

        $ut->lingkungan_kerja = $this->defaultLingkungan();
        $ut->risiko_bahaya = $this->defaultRisiko();
        $ut->keterampilan_kerja = 'Mampu melakukan pengendalian kegiatan di bidang mutasi kepegawaian';
        $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
        $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
        $ut->minat_kerja = ['R', 'I', 'S', 'K'];
        $ut->upaya_fisik = $this->defaultUpayaFisik();
        $ut->kondisi_fisik = $this->defaultKondisiFisik();
        $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
        $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
        $ut->prestasi_kerja = 'Baik/sangat baik.';
        $ut->kelas_jabatan = 19;
        $ut->penutup_tempat = 'Jakarta';
        $ut->penutup_bulan_tahun = 'September 2026';
        $ut->penandatangan_jabatan = 'Sekretaris';
        $ut->penandatangan_nama = 'Arief Hidayat';
        $ut->status = 'lengkap';
        $ut->save();

        // 8 TP Kasubbag Mutasi sesuai PDF
        $tpData = [
            1 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            2 => ['satuan' => 'Dokumen', 'jml' => 6, 'jam' => 50],
            3 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            4 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            5 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            6 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            7 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            8 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->updateTps($ut->id, $tpData);

        // Hasil Kerja
        $hkList = [
            ['Mutasi dan Promosi Pegawai', 'Dokumen'],
            ['Kenaikan Pangkat', 'Dokumen'],
            ['Kenaikan Gaji Berkala', 'Dokumen'],
            ['Penyesuaian Ijasah', 'Dokumen'],
            ['Ijin Pencantuman Gelar', 'Dokumen'],
            ['Ijin Penyesuaian Masa Kerja', 'Dokumen'],
            ['Penempatan dan Kontrak PPNPN', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHasilKerja($ut->id, $hkList);

        // Bahan Kerja
        $bkList = [
            ['nama' => 'Berkas Kepegawaian', 'semua' => false, 'tp' => [1, 2, 3, 4, 5, 6, 7]],
            ['nama' => 'Formasi Jabatan', 'semua' => false, 'tp' => [1]],
            ['nama' => 'Peta Jabatan', 'semua' => false, 'tp' => [1]],
            ['nama' => 'Usul Kenaikan Pangkat/Gaji Berkala', 'semua' => false, 'tp' => [2, 3]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [8]],
            ['nama' => 'Peraturan perundang-undangan terkait', 'semua' => true, 'tp' => range(1, 8)],
            ['nama' => 'Program Kerja dan POK Bagian Kepegawaian', 'semua' => true, 'tp' => range(1, 8)],
        ];
        $this->saveBahanKerja($ut->id, $bkList, $tpMap);

        // Perangkat Kerja
        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) Bagian Kepegawaian',
            'Program Kerja Bagian Kepegawaian',
            'Jadwal dan rencana kegiatan kelengkapan pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePerangkatKerja($ut->id, $pkList, $tpMap);
    }

    /**
     * UT ID: 15 | Jabatan ID: 273 | Kepala Sub Bagian Pemberhentian dan Pensiun (dari PDF hal. 61-63)
     */
    private function seedUt273(): void
    {
        $ut = UraianTugas::where('jabatan_id', 273)->firstOrFail();
        $ut->kode_jabatan = 'DJA.1.02.03';
        $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
        $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
        $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
        $ut->administrator = 'Kepala Bagian Kepegawaian';
        $ut->pengawas = '-';
        $ut->pelaksana = '-';
        $ut->fungsional = '-';

        $ut->ikhtisar = 'Melaksanakan penyiapan bahan pengusulan pemberhentian dan pensiun, mengevaluasi hasil pelaksanaan kegiatan pada sub bagian pemberhentian dan pensiun pegawai di lingkungan Ditjen Badan Peradilan Agama serta melaporkan pelaksanaan tugas kepada atasan, berdasarkan peraturan dan ketentuan yang berlaku untuk mewujudkan pengelolaan kepegawaian yang akuntabel.';

        $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik';
        $ut->pendidikan_pelatihan = ['Diklat PKP atau yang setara'];
        $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'];
        $ut->waktu_efektif = 1300;

        $ut->tanggung_jawab = [
            'Menjamin terlaksananya tugas di bidang pemberhentian dan pensiun kepegawaian',
            'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang pemberhentian dan pensiun kepegawaian',
            'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
        ];

        $ut->wewenang = [
            'Memberi petunjuk',
            'Mengawasi pelaksanaan tugas',
            'Menegur bawahan',
            'Menolak memberikan informasi tanpa ijin atasan',
        ];

        $ut->korelasi_jabatan = [
            ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka konsultasi'],
            ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
            ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Bagian Kepegawaian, Sekretariat Ditjen Badilag', 'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas'],
        ];

        $ut->lingkungan_kerja = $this->defaultLingkungan();
        $ut->risiko_bahaya = $this->defaultRisiko();
        $ut->keterampilan_kerja = 'Mampu melakukan pengendalian kegiatan di bidang pemberhentian dan pensiun kepegawaian';
        $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
        $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
        $ut->minat_kerja = ['R', 'I', 'S', 'K'];
        $ut->upaya_fisik = $this->defaultUpayaFisik();
        $ut->kondisi_fisik = $this->defaultKondisiFisik();
        $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
        $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
        $ut->prestasi_kerja = 'Baik/sangat baik.';
        $ut->kelas_jabatan = 19;
        $ut->penutup_tempat = 'Jakarta';
        $ut->penutup_bulan_tahun = 'September 2026';
        $ut->penandatangan_jabatan = 'Sekretaris';
        $ut->penandatangan_nama = 'Arief Hidayat';
        $ut->status = 'lengkap';
        $ut->save();

        // 5 TP Kasubbag Pensiun sesuai PDF
        $tpData = [
            1 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 50],
            2 => ['satuan' => 'Dokumen', 'jml' => 3, 'jam' => 60],
            3 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 50],
            4 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 50],
            5 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ];
        $tpMap = $this->updateTps($ut->id, $tpData);

        // Hasil Kerja
        $hkList = [
            ['Izin Luar Negeri', 'Dokumen'],
            ['Mutasi Pegawai dan PPNPN', 'Dokumen'],
            ['Pemberhentian dan Pensiun Pegawai', 'Dokumen'],
            ['Satya Lencana Pegawai', 'Dokumen'],
            ['Absensi, penilaian dan cuti PPNPN', 'Dokumen'],
            ['Tugas tambahan lainnya', 'Kegiatan'],
        ];
        $this->saveHasilKerja($ut->id, $hkList);

        // Bahan Kerja
        $bkList = [
            ['nama' => 'Laporan Presensi Pegawai', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Berkas Kepegawaian', 'semua' => false, 'tp' => [1, 2, 3]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [5]],
            ['nama' => 'Peraturan perundang-undangan terkait', 'semua' => true, 'tp' => range(1, 5)],
            ['nama' => 'Program Kerja Bagian Kepegawaian', 'semua' => true, 'tp' => range(1, 5)],
        ];
        $this->saveBahanKerja($ut->id, $bkList, $tpMap);

        // Perangkat Kerja
        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) Bagian Kepegawaian',
            'Program Kerja Bagian Kepegawaian',
            'Jadwal dan rencana kegiatan pelaksanaan kegiatan',
            'SOP dan Peraturan perundang-undangan terkait',
            'Disposisi Pimpinan',
        ];
        $this->savePerangkatKerja($ut->id, $pkList, $tpMap);
    }

    /**
     * UT ID: 6 | Jabatan ID: 279 | Kepala Bagian Organisasi dan Tata Laksana
     */
    private function seedUt279(): void
    {
        $ut = UraianTugas::where('jabatan_id', 279)->firstOrFail();
        $ut->kode_jabatan = 'DJA.1.03';
        $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
        $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
        $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
        $ut->administrator = '-';
        $ut->pengawas = '-';
        $ut->pelaksana = '-';
        $ut->fungsional = '-';

        $ut->ikhtisar = 'Memimpin dan melaksanakan penyiapan bahan perumusan kebijakan, koordinasi, pembinaan, evaluasi dan pelaporan di bidang kelembagaan, ketatalaksanaan, dan pelaporan akuntabilitas kinerja serta publikasi dokumentasi dan informasi di lingkungan Ditjen Badan Peradilan Agama.';

        $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Ilmu Administrasi/Hukum/Manajemen/Pemerintahan/Kebijakan Publik/Sosial Humaniora';
        $ut->pendidikan_pelatihan = ['Diklat PKA atau yang setara'];
        $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun'];
        $ut->waktu_efektif = 1300;

        $ut->tanggung_jawab = [
            'Menjamin terlaksananya perumusan kebijakan bidang organisasi, tata laksana, dan dokumentasi informasi',
            'Ketepatan dan keakuratan laporan akuntabilitas kinerja instansi pemerintah (LKjIP, IKU, RKT)',
            'Kesesuaian penyusunan tata laksana, SOP, dan proses bisnis peradilan agama',
            'Pelaksanaan fungsi kedinasan lain yang diberikan oleh pimpinan',
        ];

        $ut->wewenang = [
            'Memantau dan mengendalikan pelaksanaan program kerja bagian organisasi dan tata laksana',
            'Mengoordinasikan penyusunan dokumen akuntabilitas kinerja dengan satuan kerja terkait',
            'Memberikan rekomendasi penyempurnaan kelembagaan dan ketatalaksanaan',
            'Membina dan mengawasi kinerja pegawai di lingkungan bagian organisasi dan tata laksana',
        ];

        $ut->korelasi_jabatan = [
            ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Konsultasi pelaksanaan program kerja'],
            ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Koordinasi kelembagaan dan akuntabilitas kinerja'],
            ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Koordinasi teknis operasional ketatalaksanaan'],
        ];

        $ut->lingkungan_kerja = $this->defaultLingkungan();
        $ut->risiko_bahaya = $this->defaultRisiko();
        $ut->keterampilan_kerja = 'Mampu melakukan analisis kelembagaan, manajemen akuntabilitas kinerja instansi pemerintah, dan perancangan tata laksana';
        $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
        $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
        $ut->minat_kerja = ['R', 'I', 'S', 'K'];
        $ut->upaya_fisik = $this->defaultUpayaFisik();
        $ut->kondisi_fisik = $this->defaultKondisiFisik();
        $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
        $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
        $ut->prestasi_kerja = 'Baik/sangat baik.';
        $ut->kelas_jabatan = 22;
        $ut->penutup_tempat = 'Jakarta';
        $ut->penutup_bulan_tahun = 'September 2026';
        $ut->penandatangan_jabatan = 'Sekretaris';
        $ut->penandatangan_nama = 'Arief Hidayat';
        $ut->status = 'lengkap';
        $ut->save();

        // 16 TP Kabag Ortala
        $tpData = [
            1 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
            2 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
            3 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
            4 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            5 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            6 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            7 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            8 => ['satuan' => 'Dokumen', 'jml' => 2, 'jam' => 20],
            9 => ['satuan' => 'Dokumen', 'jml' => 10, 'jam' => 10],
            10 => ['satuan' => 'Dokumen', 'jml' => 2, 'jam' => 15],
            11 => ['satuan' => 'Dokumen', 'jml' => 2, 'jam' => 20],
            12 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 15],
            13 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            14 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            15 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            16 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->updateTps($ut->id, $tpData);

        $hkList = [
            ['Dokumen Indikator Kinerja Utama (IKU)', 'Dokumen'],
            ['Dokumen Rencana Kinerja Tahunan (RKT)', 'Dokumen'],
            ['Dokumen Perjanjian Kinerja Tahunan (PKT)', 'Dokumen'],
            ['Dokumen Rencana Aksi (Renaksi)', 'Dokumen'],
            ['Laporan Monev Renaksi', 'Dokumen'],
            ['Laporan Kinerja Instansi Pemerintah (LKjIP)', 'Dokumen'],
            ['Laporan Pelaksanaan Kegiatan (LPK)', 'Dokumen'],
            ['Dokumen Pembentukan dan Kenaikan Kelas PA', 'Dokumen'],
            ['Dokumen Standar Operating Procedure (SOP)', 'Dokumen'],
            ['Dokumen Manajemen Risiko (MR)', 'Dokumen'],
            ['Dokumen Peta Proses Bisnis', 'Dokumen'],
            ['Draft Majalah Peradilan Agama', 'Dokumen'],
            ['Laporan Pengelolaan Website', 'Dokumen'],
            ['Laporan Pengelolaan Media Sosial', 'Dokumen'],
            ['Laporan Pengelolaan JDIH', 'Dokumen'],
            ['Tugas Kedinasan Lainnya', 'Kegiatan'],
        ];
        $this->saveHasilKerja($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Dokumen Renstra dan Perjanjian Kinerja', 'semua' => false, 'tp' => [1, 2, 3, 4, 5, 6]],
            ['nama' => 'Data Usulan Kelembagaan Pengadilan Agama', 'semua' => false, 'tp' => [8]],
            ['nama' => 'Pedoman Tata Laksana, SOP, dan Manajemen Risiko', 'semua' => false, 'tp' => [9, 10, 11]],
            ['nama' => 'Materi Informasi, Berita, dan Publikasi Badilag', 'semua' => false, 'tp' => [12, 13, 14, 15]],
            ['nama' => 'Disposisi dan Arahan Pimpinan', 'semua' => false, 'tp' => [16]],
            ['nama' => 'Peraturan perundang-undangan di bidang kelembagaan dan tata laksana', 'semua' => true, 'tp' => range(1, 16)],
        ];
        $this->saveBahanKerja($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) Bagian Ortala',
            'Program Kerja Bagian Organisasi dan Tata Laksana',
            'Jadwal dan Rencana Kerja Tahunan',
            'SOP dan Peraturan Terkait Akuntabilitas Kinerja',
            'Disposisi Pimpinan',
        ];
        $this->savePerangkatKerja($ut->id, $pkList, $tpMap);
    }

    /**
     * UT ID: 7 | Jabatan ID: 239 | Kepala Bagian Perencanaan dan Keuangan
     */
    private function seedUt239(): void
    {
        $ut = UraianTugas::where('jabatan_id', 239)->firstOrFail();
        $ut->kode_jabatan = 'DJA.1.01';
        $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
        $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
        $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
        $ut->administrator = '-';
        $ut->pengawas = '-';
        $ut->pelaksana = '-';
        $ut->fungsional = '-';

        $ut->ikhtisar = 'Memimpin dan melaksanakan penyiapan bahan perencanaan program, penyusunan anggaran, perbendaharaan, pengelolaan keuangan, akuntansi, dan penyusunan laporan keuangan di lingkungan Ditjen Badan Peradilan Agama.';

        $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Ilmu Ekonomi/Akuntansi/Manajemen Keuangan/Administrasi Publik';
        $ut->pendidikan_pelatihan = ['Diklat PKA atau yang setara'];
        $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun'];
        $ut->waktu_efektif = 1300;

        $ut->tanggung_jawab = [
            'Menjamin ketepatan dan ketertiban perencanaan anggaran dan pengelolaan keuangan',
            'Keakuratan laporan pertanggungjawaban dan laporan keuangan (CALK)',
            'Kepatuhan pengelolaan keuangan terhadap peraturan perbendaharaan negara',
            'Pelaksanaan fungsi lain yang ditugaskan oleh pimpinan',
        ];

        $ut->wewenang = [
            'Mengendalikan pelaksanaan rencana anggaran dan belanja bagian perencanaan dan keuangan',
            'Memantau realisasi penyerapan anggaran Ditjen Badilag',
            'Memberikan rekomendasi revisi anggaran dan penyusunan RPD',
            'Mengesahkan draft dokumen pertanggungjawaban keuangan',
        ];

        $ut->korelasi_jabatan = [
            ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Konsultasi perencanaan program dan anggaran'],
            ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Koordinasi penganggaran dan perbendaharaan'],
            ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Koordinasi teknis perbendaharaan dan akuntansi'],
        ];

        $ut->lingkungan_kerja = $this->defaultLingkungan();
        $ut->risiko_bahaya = $this->defaultRisiko();
        $ut->keterampilan_kerja = 'Mampu melakukan analisis perencanaan anggaran, pengelolaan perbendaharaan, dan analisis akuntansi pemerintahan';
        $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
        $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
        $ut->minat_kerja = ['R', 'I', 'S', 'K'];
        $ut->upaya_fisik = $this->defaultUpayaFisik();
        $ut->kondisi_fisik = $this->defaultKondisiFisik();
        $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
        $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
        $ut->prestasi_kerja = 'Baik/sangat baik.';
        $ut->kelas_jabatan = 22;
        $ut->penutup_tempat = 'Jakarta';
        $ut->penutup_bulan_tahun = 'September 2026';
        $ut->penandatangan_jabatan = 'Sekretaris';
        $ut->penandatangan_nama = 'Arief Hidayat';
        $ut->status = 'lengkap';
        $ut->save();

        // 11 TP Kabag Renkeu
        $tpData = [
            1 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            2 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            3 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 35],
            4 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 20],
            5 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            6 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 20],
            7 => ['satuan' => 'Laporan', 'jml' => 12, 'jam' => 15],
            8 => ['satuan' => 'Laporan', 'jml' => 4, 'jam' => 25],
            9 => ['satuan' => 'Laporan', 'jml' => 4, 'jam' => 20],
            10 => ['satuan' => 'Laporan', 'jml' => 12, 'jam' => 15],
            11 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->updateTps($ut->id, $tpData);

        $hkList = [
            ['Rencana Strategis (Renstra)', 'Dokumen'],
            ['Rencana Kerja (Renja)', 'Dokumen'],
            ['RKA dan DIPA', 'Dokumen'],
            ['Dokumen Usulan Revisi Anggaran', 'Dokumen'],
            ['Rencana Penarikan Dana (RPD)', 'Dokumen'],
            ['Dokumen Pertanggungjawaban Keuangan', 'Dokumen'],
            ['Laporan Pertanggungjawaban (LPJ)', 'Laporan'],
            ['Laporan Keuangan (CALK UE I)', 'Laporan'],
            ['Laporan Keuangan (CALK Satker)', 'Laporan'],
            ['Laporan Monev Bappenas/SMART/RKP', 'Laporan'],
            ['Tugas Kedinasan Terkait', 'Kegiatan'],
        ];
        $this->saveHasilKerja($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Bahan Rencana Strategis dan Rencana Kerja', 'semua' => false, 'tp' => [1, 2, 3]],
            ['nama' => 'Usulan Revisi dan Rencana Penarikan Dana', 'semua' => false, 'tp' => [4, 5]],
            ['nama' => 'Bukti Pengeluaran dan Dokumen Perbendaharaan', 'semua' => false, 'tp' => [6, 7]],
            ['nama' => 'Data Transaksi Keuangan dan Aplikasi SAKTI', 'semua' => false, 'tp' => [8, 9, 10]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [11]],
            ['nama' => 'Peraturan perundang-undangan di bidang keuangan negara', 'semua' => true, 'tp' => range(1, 11)],
        ];
        $this->saveBahanKerja($ut->id, $bkList, $tpMap);

        $pkList = [
            'DIPA dan POK Bagian Perencanaan dan Keuangan',
            'Aplikasi SAKTI dan SIMAK BMN',
            'Program Kerja Bagian Perencanaan dan Keuangan',
            'SOP dan Petunjuk Teknis Keuangan Negara',
            'Disposisi Pimpinan',
        ];
        $this->savePerangkatKerja($ut->id, $pkList, $tpMap);
    }

    /**
     * UT ID: 8 | Jabatan ID: 308 | Kepala Bagian Umum
     */
    private function seedUt308(): void
    {
        $ut = UraianTugas::where('jabatan_id', 308)->firstOrFail();
        $ut->kode_jabatan = 'DJA.1.04';
        $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
        $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
        $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
        $ut->administrator = '-';
        $ut->pengawas = '-';
        $ut->pelaksana = '-';
        $ut->fungsional = '-';

        $ut->ikhtisar = 'Memimpin dan melaksanakan urusan tata usaha, persuratan, kearsipan, perlengkapan, rumah tangga, keprotokoleran, dan pengadaan barang/jasa di lingkungan Ditjen Badan Peradilan Agama.';

        $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Ilmu Administrasi/Manajemen/Hukum/Pemerintahan/Sosial Humaniora';
        $ut->pendidikan_pelatihan = ['Diklat PKA atau yang setara'];
        $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun'];
        $ut->waktu_efektif = 1300;

        $ut->tanggung_jawab = [
            'Menjamin kelancaran pelayanan ketatausahaan dan persuratan dinas',
            'Ketertiban inventarisasi dan penatausahaan Barang Milik Negara (BMN)',
            'Kelancaran kerumahtanggaan, keprotokoleran, dan operasional kantor',
            'Pelaksanaan tugas kedinasan lain dari atasan',
        ];

        $ut->wewenang = [
            'Mengendalikan kegiatan kerumahtanggaan dan tata persuratan dinas',
            'Mengawasi penatausahaan dan inventarisasi BMN',
            'Mengatur pelayanan keprotokoleran dan perjalanan dinas pimpinan',
            'Membina kedisiplinan dan kinerja bawahan',
        ];

        $ut->korelasi_jabatan = [
            ['jabatan' => 'Pejabat Pimpinan Tinggi Pratama', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Konsultasi urusan kerumahtanggaan dan umum'],
            ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI', 'dalam_hal' => 'Koordinasi sarana prasarana dan perlengkapan'],
            ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Koordinasi teknis pelayanan umum'],
        ];

        $ut->lingkungan_kerja = $this->defaultLingkungan();
        $ut->risiko_bahaya = $this->defaultRisiko();
        $ut->keterampilan_kerja = 'Mampu melakukan pengendalian tata usaha perkantoran, penatausahaan BMN, dan manajemen pelayanan umum';
        $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
        $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
        $ut->minat_kerja = ['R', 'I', 'S', 'K'];
        $ut->upaya_fisik = $this->defaultUpayaFisik();
        $ut->kondisi_fisik = $this->defaultKondisiFisik();
        $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
        $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
        $ut->prestasi_kerja = 'Baik/sangat baik.';
        $ut->kelas_jabatan = 22;
        $ut->penutup_tempat = 'Jakarta';
        $ut->penutup_bulan_tahun = 'September 2026';
        $ut->penandatangan_jabatan = 'Sekretaris';
        $ut->penandatangan_nama = 'Arief Hidayat';
        $ut->status = 'lengkap';
        $ut->save();

        // 13 TP Kabag Umum
        $tpData = [
            1 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            2 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            3 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            4 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
            5 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
            6 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            7 => ['satuan' => 'Dokumen', 'jml' => 2, 'jam' => 25],
            8 => ['satuan' => 'Dokumen', 'jml' => 2, 'jam' => 25],
            9 => ['satuan' => 'Dokumen', 'jml' => 2, 'jam' => 20],
            10 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            11 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            12 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 15],
            13 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->updateTps($ut->id, $tpData);

        $hkList = [
            ['Dokumen Pengelolaan Surat', 'Dokumen'],
            ['Dokumen Kearsipan', 'Dokumen'],
            ['Dokumen Urusan Pelayanan Umum', 'Dokumen'],
            ['Dokumen Standar Tata Naskah Dinas', 'Dokumen'],
            ['Dokumen Urusan Perpustakaan', 'Dokumen'],
            ['Dokumen Perjalanan Dinas Pimpinan', 'Dokumen'],
            ['Laporan Inventarisasi BMN', 'Dokumen'],
            ['Rencana Kebutuhan Pengadaan BMN', 'Dokumen'],
            ['Bahan Penghapusan BMN', 'Dokumen'],
            ['Laporan Penatausahaan BMN', 'Dokumen'],
            ['Dokumen Urusan Kerumahtanggaan', 'Dokumen'],
            ['Laporan Layanan Operasional Perkantoran', 'Dokumen'],
            ['Tugas Kedinasan Terkait', 'Kegiatan'],
        ];
        $this->saveHasilKerja($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Surat Masuk, Surat Keluar, dan Naskah Dinas', 'semua' => false, 'tp' => [1, 2, 3, 4]],
            ['nama' => 'Agenda Pimpinan dan Jadwal Kegiatan Resmi', 'semua' => false, 'tp' => [5, 6, 11]],
            ['nama' => 'Daftar Barang Milik Negara (BMN) dan SIMAK BMN', 'semua' => false, 'tp' => [7, 8, 9, 10]],
            ['nama' => 'Laporan Kebutuhan Operasional Gedung dan Kantor', 'semua' => false, 'tp' => [12]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [13]],
            ['nama' => 'Peraturan perundang-undangan terkait pengelolaan BMN dan tata persuratan', 'semua' => true, 'tp' => range(1, 13)],
        ];
        $this->saveBahanKerja($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) Bagian Umum',
            'Program Kerja dan Rencana Pengadaan Bagian Umum',
            'Aplikasi Srikandi dan Persuratan Elektronik',
            'SOP Pengelolaan Rumah Tangga dan BMN',
            'Disposisi Pimpinan',
        ];
        $this->savePerangkatKerja($ut->id, $pkList, $tpMap);
    }

    /**
     * UT ID: 9 | Jabatan ID: 256 | Kepala Sub Bagian Akuntansi
     */
    private function seedUt256(): void
    {
        $ut = UraianTugas::where('jabatan_id', 256)->firstOrFail();
        $ut->kode_jabatan = 'DJA.1.01.03';
        $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
        $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
        $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
        $ut->administrator = 'Kepala Bagian Perencanaan dan Keuangan';
        $ut->pengawas = '-';
        $ut->pelaksana = '-';
        $ut->fungsional = '-';

        $ut->ikhtisar = 'Melaksanakan penyiapan bahan verifikasi, akuntansi keuangan, rekonsiliasi data, penyusunan laporan keuangan (CALK), dan pelaporan kinerja keuangan di lingkungan Ditjen Badan Peradilan Agama.';

        $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Akuntansi/Ekonomi/Manajemen Keuangan';
        $ut->pendidikan_pelatihan = ['Diklat PKP atau yang setara'];
        $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'];
        $ut->waktu_efektif = 1300;

        $ut->tanggung_jawab = [
            'Menjamin keakuratan data akuntansi dan penyusunan laporan keuangan',
            'Ketepatan waktu rekonsiliasi dan pelaporan keuangan pada aplikasi SAKTI',
            'Kesesuaian penyajian Catatan atas Laporan Keuangan (CALK)',
            'Pelaksanaan tugas lain dari atasan',
        ];

        $ut->wewenang = [
            'Memverifikasi dokumen transaksi keuangan dan akuntansi',
            'Melakukan koordinasi rekonsiliasi internal dan eksternal',
            'Menegur dan mengarahkan staf dalam penyusunan laporan keuangan',
            'Memberikan masukan teknis perbaikan sistem akuntansi',
        ];

        $ut->korelasi_jabatan = [
            ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Konsultasi penyusunan laporan keuangan'],
            ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Koordinasi rekonsiliasi data keuangan'],
            ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Koordinasi teknis akuntansi dan pelaporan'],
        ];

        $ut->lingkungan_kerja = $this->defaultLingkungan();
        $ut->risiko_bahaya = $this->defaultRisiko();
        $ut->keterampilan_kerja = 'Mampu melakukan akuntansi pemerintahan, rekonsiliasi laporan keuangan, dan pengoperasian modul akuntansi SAKTI';
        $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
        $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
        $ut->minat_kerja = ['R', 'I', 'S', 'K'];
        $ut->upaya_fisik = $this->defaultUpayaFisik();
        $ut->kondisi_fisik = $this->defaultKondisiFisik();
        $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
        $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
        $ut->prestasi_kerja = 'Baik/sangat baik.';
        $ut->kelas_jabatan = 19;
        $ut->penutup_tempat = 'Jakarta';
        $ut->penutup_bulan_tahun = 'September 2026';
        $ut->penandatangan_jabatan = 'Sekretaris';
        $ut->penandatangan_nama = 'Arief Hidayat';
        $ut->status = 'lengkap';
        $ut->save();

        // 4 TP Kasubbag Akuntansi
        $tpData = [
            1 => ['satuan' => 'Laporan', 'jml' => 12, 'jam' => 30],
            2 => ['satuan' => 'Laporan', 'jml' => 4, 'jam' => 50],
            3 => ['satuan' => 'Laporan', 'jml' => 4, 'jam' => 50],
            4 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 30],
        ];
        $tpMap = $this->updateTps($ut->id, $tpData);

        $hkList = [
            ['Data Laporan Monev Bappenas/SMART/RKP', 'Laporan'],
            ['Bahan Laporan Keuangan (CALK UKE I)', 'Laporan'],
            ['Bahan Laporan Keuangan (CALK Satker)', 'Laporan'],
            ['Tugas Kedinasan Terkait', 'Kegiatan'],
        ];
        $this->saveHasilKerja($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Data Capaian Kinerja Anggaran SMART dan Bappenas', 'semua' => false, 'tp' => [1]],
            ['nama' => 'Jurnal Transaksi Keuangan dan Laporan Neraca SAKTI', 'semua' => false, 'tp' => [2, 3]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Peraturan Standar Akuntansi Pemerintahan (SAP)', 'semua' => true, 'tp' => range(1, 4)],
        ];
        $this->saveBahanKerja($ut->id, $bkList, $tpMap);

        $pkList = [
            'Aplikasi SAKTI Modul Akuntansi dan Pelaporan',
            'Program Kerja Subbagian Akuntansi',
            'Jadwal Rekonsiliasi dan Pelaporan Keuangan',
            'SOP Penyusunan Laporan Keuangan',
            'Disposisi Pimpinan',
        ];
        $this->savePerangkatKerja($ut->id, $pkList, $tpMap);
    }

    /**
     * UT ID: 10 | Jabatan ID: 249 | Kepala Sub Bagian Anggaran dan Perbendaharaan
     */
    private function seedUt249(): void
    {
        $ut = UraianTugas::where('jabatan_id', 249)->firstOrFail();
        $ut->kode_jabatan = 'DJA.1.01.02';
        $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
        $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
        $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
        $ut->administrator = 'Kepala Bagian Perencanaan dan Keuangan';
        $ut->pengawas = '-';
        $ut->pelaksana = '-';
        $ut->fungsional = '-';

        $ut->ikhtisar = 'Melaksanakan penyiapan bahan penyusunan rencana penarikan dana, pengelolaan perbendaharaan, pengujian tagihan, pertanggungjawaban keuangan, dan penyusunan laporan pertanggungjawaban di lingkungan Ditjen Badan Peradilan Agama.';

        $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Ekonomi/Keuangan/Manajemen/Administrasi Publik';
        $ut->pendidikan_pelatihan = ['Diklat PKP atau yang setara'];
        $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'];
        $ut->waktu_efektif = 1300;

        $ut->tanggung_jawab = [
            'Menjamin ketertiban pengelolaan kas dan administrasi perbendaharaan',
            'Kelengkapan dokumen pertanggungjawaban pengeluaran keuangan negara',
            'Ketepatan waktu penyusunan RPD dan Laporan Pertanggungjawaban (LPJ)',
            'Pelaksanaan fungsi kedinasan lain dari atasan',
        ];

        $ut->wewenang = [
            'Menguji keabsahan berkas tagihan dan SPM/SP2D',
            'Meneliti kesesuaian pengeluaran kas dengan RPD dan DIPA',
            'Mengawasi penatausahaan kas bendahara pengeluaran',
            'Memberikan petunjuk teknis pengelolaan perbendaharaan kepada staf',
        ];

        $ut->korelasi_jabatan = [
            ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Konsultasi urusan anggaran dan perbendaharaan'],
            ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Koordinasi perbendaharaan dan realisasi kas'],
            ['jabatan' => 'KPPN / Bank Operasional', 'unit_kerja' => 'Kementerian Keuangan RI', 'dalam_hal' => 'Koordinasi pencairan dana dan rekening koran'],
        ];

        $ut->lingkungan_kerja = $this->defaultLingkungan();
        $ut->risiko_bahaya = $this->defaultRisiko();
        $ut->keterampilan_kerja = 'Mampu melakukan analisis perbendaharaan negara, pengujian SPP/SPM, dan penyusunan LPJ bendahara';
        $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
        $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
        $ut->minat_kerja = ['R', 'I', 'S', 'K'];
        $ut->upaya_fisik = $this->defaultUpayaFisik();
        $ut->kondisi_fisik = $this->defaultKondisiFisik();
        $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
        $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
        $ut->prestasi_kerja = 'Baik/sangat baik.';
        $ut->kelas_jabatan = 19;
        $ut->penutup_tempat = 'Jakarta';
        $ut->penutup_bulan_tahun = 'September 2026';
        $ut->penandatangan_jabatan = 'Sekretaris';
        $ut->penandatangan_nama = 'Arief Hidayat';
        $ut->status = 'lengkap';
        $ut->save();

        // 4 TP Kasubbag Anggaran & Perbendaharaan
        $tpData = [
            1 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            2 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 40],
            3 => ['satuan' => 'Laporan', 'jml' => 12, 'jam' => 30],
            4 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->updateTps($ut->id, $tpData);

        $hkList = [
            ['Bahan Rencana Penarikan Dana (RPD)', 'Dokumen'],
            ['Dokumen Pertanggungjawaban Keuangan', 'Dokumen'],
            ['Laporan Pertanggungjawaban (LPJ)', 'Laporan'],
            ['Tugas Kedinasan Terkait', 'Kegiatan'],
        ];
        $this->saveHasilKerja($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Jadwal Penarikan Dana dan Rencana Kas Satker', 'semua' => false, 'tp' => [1]],
            ['nama' => 'Kuitansi, Bukti Pembayaran, dan Berkas Tagihan', 'semua' => false, 'tp' => [2, 3]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Peraturan Perbendaharaan dan Petunjuk Teknis Pembayaran', 'semua' => true, 'tp' => range(1, 4)],
        ];
        $this->saveBahanKerja($ut->id, $bkList, $tpMap);

        $pkList = [
            'Aplikasi SAKTI Modul Pembayaran dan Bendahara',
            'Program Kerja Subbagian Anggaran dan Perbendaharaan',
            'Buku Kas Umum dan Register Tagihan',
            'SOP Pengelolaan Kas dan Pertanggungjawaban Keuangan',
            'Disposisi Pimpinan',
        ];
        $this->savePerangkatKerja($ut->id, $pkList, $tpMap);
    }

    /**
     * UT ID: 11 | Jabatan ID: 299 | Kepala Sub Bagian Dokumentasi dan Informasi
     */
    private function seedUt299(): void
    {
        $ut = UraianTugas::where('jabatan_id', 299)->firstOrFail();
        $ut->kode_jabatan = 'DJA.1.03.03';
        $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
        $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
        $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
        $ut->administrator = 'Kepala Bagian Organisasi dan Tata Laksana';
        $ut->pengawas = '-';
        $ut->pelaksana = '-';
        $ut->fungsional = '-';

        $ut->ikhtisar = 'Melaksanakan penyiapan bahan pengumpulan, pengolahan, penyajian dokumentasi kegiatan kedinasan, penerbitan majalah/publikasi, pengelolaan konten website, media sosial, dan jaringan dokumentasi informasi hukum (JDIH) Ditjen Badan Peradilan Agama.';

        $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Ilmu Komunikasi/Ilmu Komputer/Sistem Informasi/Hukum/Sosial Humaniora';
        $ut->pendidikan_pelatihan = ['Diklat PKP atau yang setara'];
        $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'];
        $ut->waktu_efektif = 1300;

        $ut->tanggung_jawab = [
            'Menjamin keterbaruan dan validitas informasi pada website dan media sosial resmi Ditjen Badilag',
            'Ketepatan waktu dan kualitas penerbitan Majalah Peradilan Agama',
            'Kerapian dan kelengkapan dokumentasi peraturan peradilan agama pada JDIH',
            'Pelaksanaan tugas kedinasan lain yang diberikan oleh atasan',
        ];

        $ut->wewenang = [
            'Mengelola publikasi materi berita dan artikel resmi Ditjen Badilag',
            'Memvalidasi kelayakan naskah majalah dan konten media informasi',
            'Mengawasi pemutakhiran data regulasi hukum pada portal JDIH',
            'Mengarahkan tim pelaksana dokumentasi dan kehumasan',
        ];

        $ut->korelasi_jabatan = [
            ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Konsultasi rencana publikasi dan kehumasan'],
            ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Koordinasi materi berita dan dokumentasi kegiatan'],
            ['jabatan' => 'Biro Hukum dan Humas', 'unit_kerja' => 'Badan Urusan Administrasi MA-RI', 'dalam_hal' => 'Koordinasi kebijakan kehumasan dan JDIH MA-RI'],
        ];

        $ut->lingkungan_kerja = $this->defaultLingkungan();
        $ut->risiko_bahaya = $this->defaultRisiko();
        $ut->keterampilan_kerja = 'Mampu melakukan pengelolaan media komunikasi publik, penulisan jurnalistik dinas, dan administrasi konten web/JDIH';
        $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
        $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
        $ut->minat_kerja = ['R', 'I', 'S', 'K'];
        $ut->upaya_fisik = $this->defaultUpayaFisik();
        $ut->kondisi_fisik = $this->defaultKondisiFisik();
        $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
        $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
        $ut->prestasi_kerja = 'Baik/sangat baik.';
        $ut->kelas_jabatan = 19;
        $ut->penutup_tempat = 'Jakarta';
        $ut->penutup_bulan_tahun = 'September 2026';
        $ut->penandatangan_jabatan = 'Sekretaris';
        $ut->penandatangan_nama = 'Arief Hidayat';
        $ut->status = 'lengkap';
        $ut->save();

        // 5 TP Kasubbag Dokumentasi & Informasi
        $tpData = [
            1 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 40],
            2 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            3 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 30],
            4 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 25],
            5 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->updateTps($ut->id, $tpData);

        $hkList = [
            ['Draft Majalah Peradilan Agama', 'Dokumen'],
            ['Laporan Pengelolaan Website Kegiatan', 'Dokumen'],
            ['Laporan Pengelolaan Media Sosial Kegiatan', 'Dokumen'],
            ['Laporan Pengelolaan JDIH', 'Dokumen'],
            ['Tugas Kedinasan Terkait', 'Kegiatan'],
        ];
        $this->saveHasilKerja($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Naskah Tulisan, Artikel, dan Liputan Kegiatan', 'semua' => false, 'tp' => [1]],
            ['nama' => 'Materi Siaran Pers, Foto, dan Video Dokumentasi', 'semua' => false, 'tp' => [2, 3]],
            ['nama' => 'Salinan Peraturan dan Putusan Peradilan Agama', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [5]],
            ['nama' => 'Peraturan perundang-undangan keterbukaan informasi dan publikasi peradilan', 'semua' => true, 'tp' => range(1, 5)],
        ];
        $this->saveBahanKerja($ut->id, $bkList, $tpMap);

        $pkList = [
            'Portal Website Resmi Ditjen Badilag dan Sistem JDIH',
            'Program Kerja Subbagian Dokumentasi dan Informasi',
            'Perangkat Multimedia dan Aplikasi Pengolah Grafis/Konten',
            'SOP Pengelolaan Website dan Hubungan Media',
            'Disposisi Pimpinan',
        ];
        $this->savePerangkatKerja($ut->id, $pkList, $tpMap);
    }

    /**
     * UT ID: 12 | Jabatan ID: 286 | Kepala Sub Bagian Kelembagaan dan Pelaporan
     */
    private function seedUt286(): void
    {
        $ut = UraianTugas::where('jabatan_id', 286)->firstOrFail();
        $ut->kode_jabatan = 'DJA.1.03.01';
        $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
        $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
        $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
        $ut->administrator = 'Kepala Bagian Organisasi dan Tata Laksana';
        $ut->pengawas = '-';
        $ut->pelaksana = '-';
        $ut->fungsional = '-';

        $ut->ikhtisar = 'Melaksanakan penyiapan bahan penyusunan dokumen akuntabilitas kinerja instansi pemerintah (IKU, RKT, PKT, Renaksi, LKjIP, LPK), evaluasi kinerja, penataan kelembagaan, serta usulan pembentukan dan kenaikan kelas pengadilan agama di lingkungan Ditjen Badan Peradilan Agama.';

        $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Ilmu Administrasi Publik/Manajemen/Pemerintahan/Hukum';
        $ut->pendidikan_pelatihan = ['Diklat PKP atau yang setara'];
        $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'];
        $ut->waktu_efektif = 1300;

        $ut->tanggung_jawab = [
            'Menjamin ketepatan dan kelengkapan bahan penyusunan dokumen SAKIP (IKU, RKT, PKT, LKjIP)',
            'Keakuratan laporan monitoring dan evaluasi rencana aksi',
            'Kelayakan bahan telaah usulan pembentukan dan kenaikan kelas satuan kerja pengadilan',
            'Pelaksanaan tugas kedinasan lain dari atasan',
        ];

        $ut->wewenang = [
            'Mengumpulkan dan memverifikasi data capaian kinerja dari seluruh unit kerja',
            'Meneliti kelengkapan berkas usulan pembentukan dan kenaikan kelas pengadilan',
            'Menyiapkan konsep draf laporan berkala akuntabilitas kinerja',
            'Mengarahkan staf dalam penyusunan bahan laporan dan kelembagaan',
        ];

        $ut->korelasi_jabatan = [
            ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Konsultasi penyusunan laporan akuntabilitas kinerja'],
            ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Koordinasi pengumpulan data kinerja'],
            ['jabatan' => 'Pengadilan Tingkat Banding/Pertama', 'unit_kerja' => 'Lingkungan Peradilan Agama', 'dalam_hal' => 'Verifikasi data usulan kenaikan kelas pengadilan'],
        ];

        $ut->lingkungan_kerja = $this->defaultLingkungan();
        $ut->risiko_bahaya = $this->defaultRisiko();
        $ut->keterampilan_kerja = 'Mampu melakukan analisis akuntabilitas kinerja instansi pemerintah (SAKIP), telaah kelembagaan, dan penyusunan LKjIP';
        $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
        $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
        $ut->minat_kerja = ['R', 'I', 'S', 'K'];
        $ut->upaya_fisik = $this->defaultUpayaFisik();
        $ut->kondisi_fisik = $this->defaultKondisiFisik();
        $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
        $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
        $ut->prestasi_kerja = 'Baik/sangat baik.';
        $ut->kelas_jabatan = 19;
        $ut->penutup_tempat = 'Jakarta';
        $ut->penutup_bulan_tahun = 'September 2026';
        $ut->penandatangan_jabatan = 'Sekretaris';
        $ut->penandatangan_nama = 'Arief Hidayat';
        $ut->status = 'lengkap';
        $ut->save();

        // 9 TP Kasubbag Kelembagaan & Pelaporan
        $tpData = [
            1 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            2 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 30],
            3 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 25],
            4 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 20],
            5 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 20],
            6 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 40],
            7 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 20],
            8 => ['satuan' => 'Dokumen', 'jml' => 2, 'jam' => 30],
            9 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->updateTps($ut->id, $tpData);

        $hkList = [
            ['Bahan Draft Dokumen Indikator Kinerja Utama (IKU)', 'Dokumen'],
            ['Bahan Draft Dokumen Rencana Kinerja Tahunan (RKT)', 'Dokumen'],
            ['Bahan Draft Dokumen Perjanjian Kinerja Tahunan (PKT)', 'Dokumen'],
            ['Bahan Draft Dokumen Rencana Aksi (Renaksi)', 'Dokumen'],
            ['Bahan Draft Laporan Monev Renaksi', 'Dokumen'],
            ['Bahan Draft Laporan Kinerja Instansi Pemerintah (LKjIP)', 'Dokumen'],
            ['Bahan Draft Laporan Pelaksanaan Kegiatan (LPK)', 'Dokumen'],
            ['Bahan Draft Usulan Pembentukan dan Kenaikan Kelas PA', 'Dokumen'],
            ['Tugas Kedinasan Terkait', 'Kegiatan'],
        ];
        $this->saveHasilKerja($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Bahan Renstra dan Pedoman Pengukuran Kinerja', 'semua' => false, 'tp' => [1, 2, 3]],
            ['nama' => 'Data Realisasi Program dan Capaian Sasaran Kinerja', 'semua' => false, 'tp' => [4, 5, 6, 7]],
            ['nama' => 'Data Statistik Perkara dan Beban Kerja Pengadilan Daerah', 'semua' => false, 'tp' => [8]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [9]],
            ['nama' => 'Pedoman SAKIP dan Peraturan KemenPAN-RB terkait Kelembagaan', 'semua' => true, 'tp' => range(1, 9)],
        ];
        $this->saveBahanKerja($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) Subbagian Kelembagaan dan Pelaporan',
            'Program Kerja dan Rencana Aksi Tahunan',
            'SOP Penyusunan Laporan Akuntabilitas Kinerja',
            'Komputer dan Akses Aplikasi e-SAKIP/SIMARI',
            'Disposisi Pimpinan',
        ];
        $this->savePerangkatKerja($ut->id, $pkList, $tpMap);
    }

    /**
     * UT ID: 13 | Jabatan ID: 292 | Kepala Sub Bagian Ketatalaksanaan
     */
    private function seedUt292(): void
    {
        $ut = UraianTugas::where('jabatan_id', 292)->firstOrFail();
        $ut->kode_jabatan = 'DJA.1.03.02';
        $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
        $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
        $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
        $ut->administrator = 'Kepala Bagian Organisasi dan Tata Laksana';
        $ut->pengawas = '-';
        $ut->pelaksana = '-';
        $ut->fungsional = '-';

        $ut->ikhtisar = 'Melaksanakan penyiapan bahan perumusan standar operasional prosedur (SOP), penyusunan peta proses bisnis, pengelolaan manajemen risiko (MR), dan pembinaan ketatalaksanaan di lingkungan Ditjen Badan Peradilan Agama.';

        $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Ilmu Administrasi Publik/Hukum/Manajemen/Pemerintahan';
        $ut->pendidikan_pelatihan = ['Diklat PKP atau yang setara'];
        $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pelaksana atau Jabatan Fungsional yang setingkat paling singkat 4 (empat) tahun'];
        $ut->waktu_efektif = 1300;

        $ut->tanggung_jawab = [
            'Menjamin ketersediaan dan ketepatan SOP pelayanan dan administrasi peradilan agama',
            'Keakuratan identifikasi dan pemetaan profil Manajemen Risiko (MR)',
            'Kesesuaian penyusunan arsitektur peta proses bisnis organisasi',
            'Pelaksanaan tugas kedinasan lain dari atasan',
        ];

        $ut->wewenang = [
            'Menelaah dan memvalidasi draft SOP usulan dari unit-unit kerja',
            'Mengoordinasikan workshop penyusunan manajemen risiko dan proses bisnis',
            'Memberikan saran penyederhanaan alur birokrasi dan tata laksana',
            'Mengarahkan staf pelaksana ketatalaksanaan',
        ];

        $ut->korelasi_jabatan = [
            ['jabatan' => 'Pejabat Administrator', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Konsultasi ketatalaksanaan dan proses bisnis'],
            ['jabatan' => 'Pejabat Pengawas', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Koordinasi penyusunan SOP unit kerja'],
            ['jabatan' => 'Pejabat Fungsional', 'unit_kerja' => 'Ditjen Badilag', 'dalam_hal' => 'Koordinasi teknis penataan alur kerja'],
        ];

        $ut->lingkungan_kerja = $this->defaultLingkungan();
        $ut->risiko_bahaya = $this->defaultRisiko();
        $ut->keterampilan_kerja = 'Mampu melakukan perancangan SOP berbasis regulasi, pemetaan proses bisnis (Probiss), dan analisis manajemen risiko';
        $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
        $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
        $ut->minat_kerja = ['R', 'I', 'S', 'K'];
        $ut->upaya_fisik = $this->defaultUpayaFisik();
        $ut->kondisi_fisik = $this->defaultKondisiFisik();
        $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
        $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];
        $ut->prestasi_kerja = 'Baik/sangat baik.';
        $ut->kelas_jabatan = 19;
        $ut->penutup_tempat = 'Jakarta';
        $ut->penutup_bulan_tahun = 'September 2026';
        $ut->penandatangan_jabatan = 'Sekretaris';
        $ut->penandatangan_nama = 'Arief Hidayat';
        $ut->status = 'lengkap';
        $ut->save();

        // 4 TP Kasubbag Ketatalaksanaan
        $tpData = [
            1 => ['satuan' => 'Dokumen', 'jml' => 15, 'jam' => 20],
            2 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 30],
            3 => ['satuan' => 'Dokumen', 'jml' => 2, 'jam' => 40],
            4 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
        ];
        $tpMap = $this->updateTps($ut->id, $tpData);

        $hkList = [
            ['Bahan Draft Dokumen Standar Operating Procedure (SOP)', 'Dokumen'],
            ['Bahan Draft Dokumen Manajemen Risiko (MR)', 'Dokumen'],
            ['Bahan Draft Dokumen Proses Bisnis Ditjen Badilag', 'Dokumen'],
            ['Tugas Kedinasan Terkait', 'Kegiatan'],
        ];
        $this->saveHasilKerja($ut->id, $hkList);

        $bkList = [
            ['nama' => 'Inventarisasi SOP Eksisting dan Aturan Teknis Terkait', 'semua' => false, 'tp' => [1]],
            ['nama' => 'Identifikasi Risiko Operasional dan Kebijakan Organisasi', 'semua' => false, 'tp' => [2]],
            ['nama' => 'Struktur Organisasi dan Tata Kerja Ditjen Badilag', 'semua' => false, 'tp' => [3]],
            ['nama' => 'Disposisi Pimpinan', 'semua' => false, 'tp' => [4]],
            ['nama' => 'Peraturan MenPAN-RB terkait Pedoman SOP dan Manajemen Risiko', 'semua' => true, 'tp' => range(1, 4)],
        ];
        $this->saveBahanKerja($ut->id, $bkList, $tpMap);

        $pkList = [
            'Petunjuk Operasional Kegiatan (POK) Subbagian Ketatalaksanaan',
            'Program Kerja Ketatalaksanaan dan Reformasi Birokrasi',
            'SOP Penyusunan dan Evaluasi SOP',
            'Komputer dan Akses Aplikasi Proses Bisnis/MR',
            'Disposisi Pimpinan',
        ];
        $this->savePerangkatKerja($ut->id, $pkList, $tpMap);
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    private function updateTps(int $utId, array $tpData): array
    {
        $allTps = TugasPokok::where('uraian_tugas_id', $utId)->orderBy('urutan')->get();
        $tpMap = [];
        foreach ($allTps as $tp) {
            $u = $tp->urutan;
            if (isset($tpData[$u])) {
                $tp->satuan_hasil = $tpData[$u]['satuan'];
                $tp->hasil_kerja = $tpData[$u]['satuan'];
                $tp->jumlah_hasil = $tpData[$u]['jml'];
                $tp->waktu_jam = $tpData[$u]['jam'];
                $tp->save();
            }
            $tpMap[$u] = $tp->id;
        }
        return $tpMap;
    }

    private function saveHasilKerja(int $utId, array $hkList): void
    {
        HasilKerja::where('uraian_tugas_id', $utId)->delete();
        foreach ($hkList as $i => [$hkText, $satuan]) {
            HasilKerja::create([
                'uraian_tugas_id' => $utId,
                'urutan' => $i + 1,
                'hasil_kerja' => $hkText,
                'satuan_hasil' => $satuan,
            ]);
        }
    }

    private function saveBahanKerja(int $utId, array $bkList, array $tpMap): void
    {
        DB::table('uraian_tugas_bahan_kerja_tugas')
            ->whereIn('bahan_kerja_id', BahanKerja::where('uraian_tugas_id', $utId)->pluck('id'))
            ->delete();
        BahanKerja::where('uraian_tugas_id', $utId)->delete();

        foreach ($bkList as $i => $b) {
            $bk = BahanKerja::create([
                'uraian_tugas_id' => $utId,
                'urutan' => $i + 1,
                'nama' => $b['nama'],
                'semua_tugas' => $b['semua'],
            ]);
            $targetTpIds = [];
            foreach ($b['tp'] as $u) {
                if (isset($tpMap[$u])) {
                    $targetTpIds[] = $tpMap[$u];
                }
            }
            $bk->tugasPokok()->sync($targetTpIds);
        }
    }

    private function savePerangkatKerja(int $utId, array $pkList, array $tpMap): void
    {
        DB::table('uraian_tugas_perangkat_kerja_tugas')
            ->whereIn('perangkat_kerja_id', PerangkatKerja::where('uraian_tugas_id', $utId)->pluck('id'))
            ->delete();
        PerangkatKerja::where('uraian_tugas_id', $utId)->delete();

        $allTpIds = array_values($tpMap);
        foreach ($pkList as $i => $pkNama) {
            $pk = PerangkatKerja::create([
                'uraian_tugas_id' => $utId,
                'urutan' => $i + 1,
                'nama' => $pkNama,
                'semua_tugas' => true,
            ]);
            $pk->tugasPokok()->sync($allTpIds);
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
            ['bahaya' => 'Depresive Disorder', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Hemoroid', 'penyebab' => 'Terlalu sering duduk'],
            ['bahaya' => 'Sakit Kepala', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Gastritis', 'penyebab' => 'Tekanan dan volume pekerjaan'],
            ['bahaya' => 'Penyakit Mata (Miopia/Astigmatisme)', 'penyebab' => 'Terlalu sering menatap layar PC/Laptop'],
        ];
    }

    private function defaultUpayaFisik(): string
    {
        return 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Pengamatan secara mendalam, Melihat berbagai warna';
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
}

