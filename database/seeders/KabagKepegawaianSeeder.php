<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\UraianTugas;
use App\Models\TugasPokok;
use App\Models\HasilKerja;
use App\Models\BahanKerja;
use App\Models\PerangkatKerja;
use Illuminate\Support\Facades\DB;

class KabagKepegawaianSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Mengisi data Uraian Tugas Kepala Bagian Kepegawaian (Jabatan ID: 261)
     * sesuai dokumen resmi pada storage/2. KEPEGAWAIAN - ALL + COVER.pdf
     */
    public function run(): void
    {
        DB::transaction(function () {
            $ut = UraianTugas::where('jabatan_id', 261)->first();
            if (!$ut) {
                $ut = new UraianTugas();
                $ut->jabatan_id = 261;
                $ut->tahun = (int)config('uraian_tugas.tahun_default', 2026);
            }

            // 1. Header Information (Bagian 1 - 5, 10 - 17, Penutup)
            $ut->kode_jabatan = 'DJA.1.02';
            $ut->jpt_utama = 'Sekretaris Mahkamah Agung RI';
            $ut->jpt_madya = 'Direktur Jenderal Badilag MA-RI';
            $ut->jpt_pratama = 'Sekretaris Ditjen Badilag MA-RI';
            $ut->administrator = '-';
            $ut->pengawas = '-';
            $ut->pelaksana = '-';
            $ut->fungsional = '-';

            $ut->ikhtisar = 'Memimpin dan melaksanakan kegiatan administrasi kepegawaian, usulan mutasi kepegawaian, dan usulan pemberhentian dan pensiun pegawai di lingkungan Ditjen Badan Peradilan Agama berdasarkan peraturan dan ketentuan yang berlaku untuk mewujudkan pengelolaan kepegawaian yang akuntabel.';

            $ut->pendidikan_formal = 'S-1 (Strata-Satu) bidang Administrasi/Hukum/Ekonomi/Sosial/Humaniora/Pemerintahan/Komunikasi/Komputer/Teknik';
            $ut->pendidikan_pelatihan = ['Diklat PKA atau yang setara'];
            $ut->pengalaman_kerja = ['Memiliki pengalaman pada Jabatan Pengawas atau Jabatan Fungsional yang setingkat paling singkat 3 (tiga) tahun'];

            $ut->waktu_efektif = 1300;

            // Bagian 10: Tanggung Jawab
            $ut->tanggung_jawab = [
                'Menjamin terlaksananya tugas di bidang kepegawaian',
                'Ketepatan dan kecepatan dalam pelaksanaan tugas di bidang kepegawaian',
                'Pelaksanaan fungsi lain yang diberikan oleh atasan sesuai dengan tugasnya',
            ];

            // Bagian 11: Wewenang
            $ut->wewenang = [
                'Memantau pelaksanaan tupoksi',
                'Memantau pelaksanaan koordinasi',
                'Memantau pelaksanaan kerjasama',
                'Memantau pelaksanaan koordinasi dengan para stakeholder',
            ];

            // Bagian 12: Korelasi Jabatan
            $ut->korelasi_jabatan = [
                [
                    'jabatan' => 'Pejabat Pimpinan Tinggi Pratama',
                    'unit_kerja' => 'Ditjen Badilag',
                    'dalam_hal' => 'Dalam rangka konsultasi',
                ],
                [
                    'jabatan' => 'Pejabat Administrator',
                    'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama',
                    'dalam_hal' => 'Dalam rangka koordinasi',
                ],
                [
                    'jabatan' => 'Pejabat Pengawas',
                    'unit_kerja' => 'Ditjen Badilag dan Mahkamah Agung RI',
                    'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas',
                ],
            ];

            // Bagian 13: Kondisi Lingkungan Kerja
            $ut->lingkungan_kerja = [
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

            // Bagian 14: Risiko Bahaya
            $ut->risiko_bahaya = [
                [
                    'bahaya' => 'Depresive Disorder',
                    'penyebab' => 'Tekanan dan volume pekerjaan',
                ],
                [
                    'bahaya' => 'Hemoroid',
                    'penyebab' => 'Terlalu sering duduk',
                ],
                [
                    'bahaya' => 'Sakit Kepala',
                    'penyebab' => 'Tekanan dan volume pekerjaan',
                ],
                [
                    'bahaya' => 'Gastritis',
                    'penyebab' => 'Tekanan dan volume pekerjaan',
                ],
                [
                    'bahaya' => 'Penyakit Mata (Miopia, Hipermetropia, Astigmatisme)',
                    'penyebab' => 'Terlalu sering menatap layar PC/Laptop',
                ],
            ];

            // Bagian 15: Syarat Jabatan Lain
            $ut->keterampilan_kerja = 'Mampu melakukan pengendalian kegiatan di bidang kepegawaian';
            $ut->bakat_kerja = ['G', 'V', 'N', 'Q'];
            $ut->temperamen_kerja = ['D', 'F', 'I', 'J', 'M', 'P', 'R', 'V'];
            $ut->minat_kerja = ['R', 'I', 'S', 'K'];
            $ut->upaya_fisik = 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Pengamatan secara mendalam, Melihat berbagai warna';
            $ut->kondisi_fisik = [
                'jenis_kelamin' => 'laki-laki/perempuan',
                'umur' => 'tidak ada persyaratan khusus',
                'tinggi_badan' => 'tidak ada persyaratan khusus',
                'berat_badan' => 'tidak ada persyaratan khusus',
                'postur_badan' => 'tidak ada persyaratan khusus',
                'penampilan' => 'bersih dan rapi',
            ];
            $ut->fungsi_data = ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'];
            $ut->fungsi_orang = ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'];

            // Bagian 16 & 17: Prestasi Kerja & Kelas Jabatan
            $ut->prestasi_kerja = 'Baik/sangat baik.';
            $ut->kelas_jabatan = 22;

            // Penutup / Tanda Tangan
            $ut->penutup_tempat = 'Jakarta';
            $ut->penutup_bulan_tahun = 'September 2026';
            $ut->penandatangan_jabatan = 'Sekretaris';
            $ut->penandatangan_nama = 'Arief Hidayat';
            $ut->penandatangan_nip = null;

            $ut->status = 'lengkap';
            $ut->save();

            // 2. 20 Butir Tugas Pokok
            $tpData = [
                1 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
                2 => ['satuan' => 'Dokumen', 'jml' => 17, 'jam' => 10],
                3 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
                4 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
                5 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
                6 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 10],
                7 => ['satuan' => 'Dokumen', 'jml' => 2, 'jam' => 10],
                8 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 20],
                9 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 20],
                10 => ['satuan' => 'Dokumen', 'jml' => 6, 'jam' => 20],
                11 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 20],
                12 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
                13 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
                14 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
                15 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 15],
                16 => ['satuan' => 'Dokumen', 'jml' => 12, 'jam' => 20],
                17 => ['satuan' => 'Dokumen', 'jml' => 3, 'jam' => 20],
                18 => ['satuan' => 'Dokumen', 'jml' => 1, 'jam' => 10],
                19 => ['satuan' => 'Dokumen', 'jml' => 4, 'jam' => 10],
                20 => ['satuan' => 'Kegiatan', 'jml' => 12, 'jam' => 20],
            ];

            $allTps = TugasPokok::where('uraian_tugas_id', $ut->id)->orderBy('urutan')->get();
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

            // 3. Bagian 7: Hasil Kerja
            HasilKerja::where('uraian_tugas_id', $ut->id)->delete();
            $hkList = [
                ['Presensi SIKEP', 'Dokumen'],
                ['Presensi KOMDANAS', 'Dokumen'],
                ['SKP Triwulan dan Tahunan', 'Dokumen'],
                ['Traning Needs Analysis', 'Dokumen'],
                ['Bezetting', 'Dokumen'],
                ['DUK', 'Dokumen'],
                ['Hukuman Disiplin', 'Dokumen'],
                ['Izin Belajar', 'Dokumen'],
                ['Izin Luar Negeri', 'Dokumen'],
                ['Mutasi & Promosi Pegawai dan PPNPN', 'Dokumen'],
                ['Kenaikan Pangkat', 'Dokumen'],
                ['Kenaikan Gaji Berkala', 'Dokumen'],
                ['Penyesuaian Ijasah', 'Dokumen'],
                ['Ijin Pencantuman Gelar', 'Dokumen'],
                ['Penyesuaian Masa Kerja', 'Dokumen'],
                ['Pemberhentian dan Pensiun Pegawai', 'Dokumen'],
                ['Satya Lencana Pegawai', 'Dokumen'],
                ['Absensi, penilaian dan cuti PPNPN', 'Dokumen'],
                ['Tugas tambahan lainnya', 'Kegiatan'],
            ];

            foreach ($hkList as $i => [$hkText, $satuan]) {
                HasilKerja::create([
                    'uraian_tugas_id' => $ut->id,
                    'urutan' => $i + 1,
                    'hasil_kerja' => $hkText,
                    'satuan_hasil' => $satuan,
                ]);
            }

            // 4. Bagian 8: Bahan Kerja & Pivot
            DB::table('uraian_tugas_bahan_kerja_tugas')
                ->whereIn('bahan_kerja_id', BahanKerja::where('uraian_tugas_id', $ut->id)->pluck('id'))
                ->delete();
            BahanKerja::where('uraian_tugas_id', $ut->id)->delete();

            $bkDefs = [
                [
                    'nama' => 'Laporan Presensi Pegawai',
                    'semua' => false,
                    'tp_urutan' => [1, 19],
                ],
                [
                    'nama' => 'Laporan Kinerja Pegawai',
                    'semua' => false,
                    'tp_urutan' => [2, 3],
                ],
                [
                    'nama' => 'Laporan Bezetting dan DUK',
                    'semua' => false,
                    'tp_urutan' => [4, 5],
                ],
                [
                    'nama' => 'Laporan Hukuman Disiplin',
                    'semua' => false,
                    'tp_urutan' => [6],
                ],
                [
                    'nama' => 'Berkas Kepegawaian',
                    'semua' => false,
                    'tp_urutan' => [7, 10, 11, 12, 13, 14, 16, 17, 18],
                ],
                [
                    'nama' => 'Formasi Jabatan',
                    'semua' => false,
                    'tp_urutan' => [9],
                ],
                [
                    'nama' => 'Peta Jabatan',
                    'semua' => false,
                    'tp_urutan' => [9],
                ],
                [
                    'nama' => 'Usul Kenaikan Pangkat/Gaji Berkala',
                    'semua' => false,
                    'tp_urutan' => [10, 11],
                ],
                [
                    'nama' => 'Disposisi Pimpinan',
                    'semua' => false,
                    'tp_urutan' => [20],
                ],
                [
                    'nama' => 'Peraturan perundang-undangan yang berlaku',
                    'semua' => true,
                    'tp_urutan' => range(1, 20),
                ],
                [
                    'nama' => 'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Kepegawaian',
                    'semua' => true,
                    'tp_urutan' => range(1, 20),
                ],
                [
                    'nama' => 'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian kepegawaian',
                    'semua' => true,
                    'tp_urutan' => range(1, 20),
                ],
                [
                    'nama' => 'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
                    'semua' => true,
                    'tp_urutan' => range(1, 20),
                ],
            ];

            foreach ($bkDefs as $i => $b) {
                $bk = BahanKerja::create([
                    'uraian_tugas_id' => $ut->id,
                    'urutan' => $i + 1,
                    'nama' => $b['nama'],
                    'semua_tugas' => $b['semua'],
                ]);
                $targetTpIds = [];
                foreach ($b['tp_urutan'] as $u) {
                    if (isset($tpMap[$u])) {
                        $targetTpIds[] = $tpMap[$u];
                    }
                }
                $bk->tugasPokok()->sync($targetTpIds);
            }

            // 5. Bagian 9: Perangkat Kerja & Pivot
            DB::table('uraian_tugas_perangkat_kerja_tugas')
                ->whereIn('perangkat_kerja_id', PerangkatKerja::where('uraian_tugas_id', $ut->id)->pluck('id'))
                ->delete();
            PerangkatKerja::where('uraian_tugas_id', $ut->id)->delete();

            $pkDefs = [
                'Petunjuk Operasional Kegiatan (POK) untuk Penyusunan rencana kegiatan bagian kepegawaian',
                'Program Kerja untuk Penyusunan Rencana Kegiatan Bagian Kepegawaian',
                'Jadwal dan rencana kegiatan sebagai bahan kelengkapan dalam pelaksanaan kegiatan',
                'SOP dan Peraturan perundang-undangan terkait',
                'Disposisi Pimpinan',
            ];

            $allTpIds = array_values($tpMap);
            foreach ($pkDefs as $i => $pkNama) {
                $pk = PerangkatKerja::create([
                    'uraian_tugas_id' => $ut->id,
                    'urutan' => $i + 1,
                    'nama' => $pkNama,
                    'semua_tugas' => true,
                ]);
                $pk->tugasPokok()->sync($allTpIds);
            }
        });
    }
}

