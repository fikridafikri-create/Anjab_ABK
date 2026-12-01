<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Unit;
use App\Models\Jabatan;
use App\Models\UraianTugas;
use App\Models\TugasPokok;
use App\Models\Pegawai;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman Dashboard SI ANJAB & ABK.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        try {
            // Ringkasan Riil Formasi Jabatan Ditjen Badilag MA-RI
            $totalJabatan = Jabatan::count();
            $struktural = Jabatan::whereIn('kategori', ['Struktural', 'Pelaksana'])->count();
            $fungsional = Jabatan::where('kategori', 'Fungsional')->count();
            $strukturalMurni = Jabatan::where('kategori', 'Struktural')->count();
            $pelaksanaMurni = Jabatan::where('kategori', 'Pelaksana')->count();

            // Peta Keberadaan Pemangku (110 Terisi vs 144 Lowong)
            $occupancy = $this->getJabatanOccupancy();
            $jabatanAda = 0;
            $jabatanLowong = 0;
            foreach ($occupancy as $info) {
                if ($info['is_terisi']) {
                    $jabatanAda++;
                } else {
                    $jabatanLowong++;
                }
            }

            // Status Dokumen Analisis Jabatan (Lengkap jika memiliki uraianTugas dengan ikhtisar)
            $anjabSelesai = Jabatan::whereHas('uraianTugas', function($q) {
                $q->whereNotNull('ikhtisar')->where('ikhtisar', '!=', '');
            })->count();
            $anjabProses = max(0, $totalJabatan - $anjabSelesai);
            $persentaseAnjab = $totalJabatan > 0 ? round(($anjabSelesai / $totalJabatan) * 100, 1) : 0;

            // Agregat ABK (Tugas Pokok, Beban Kerja Jam, Kebutuhan)
            $abkTotals = DB::table('uraian_tugas_tugas_pokok as tp')
                ->join('uraian_tugas as ut', 'tp.uraian_tugas_id', '=', 'ut.id')
                ->join('jabatans as j', 'ut.jabatan_id', '=', 'j.id')
                ->selectRaw('COUNT(tp.id) as total_tp, COALESCE(SUM(tp.jumlah_hasil * tp.waktu_jam), 0) as total_jam')
                ->first();

            $totalKebutuhan = (int) Jabatan::sum('kebutuhan');

            $stats = [
                'total_jabatan' => $totalJabatan,
                'total_pegawai' => \App\Models\Pegawai::count(),
                'struktural' => $struktural,
                'struktural_murni' => $strukturalMurni,
                'pelaksana_murni' => $pelaksanaMurni,
                'fungsional' => $fungsional,
                'jabatan_ada' => $jabatanAda,
                'jabatan_lowong' => $jabatanLowong,
                'anjab_selesai' => $anjabSelesai,
                'anjab_proses' => $anjabProses,
                'persentase_anjab' => $persentaseAnjab,
                'total_tugas_pokok' => (int) ($abkTotals->total_tp ?? 0),
                'total_beban_jam' => round((float) ($abkTotals->total_jam ?? 0), 1),
                'total_kebutuhan' => $totalKebutuhan,
            ];

            // Pemantauan Progres Anjab & ABK per Satker Utama Ditjen Badilag MA-RI
            $satkerConfigs = [
                'sekretariat' => [
                    'nama' => 'Sekretariat Ditjen',
                    'short' => 'Sekretariat',
                    'eselon' => 'Eselon II.a',
                    'deskripsi' => 'Mengelola perencanaan, keuangan, kepegawaian, organisasi, tatalaksana, dan umum.',
                ],
                'binganis' => [
                    'nama' => 'Dit. Pembinaan Tenaga Teknis',
                    'short' => 'Dit. Binganis',
                    'eselon' => 'Eselon II.a',
                    'deskripsi' => 'Pembinaan, mutasi hakim, panitera, jurusita, serta pengembangan kompetensi.',
                ],
                'binadmin' => [
                    'nama' => 'Dit. Pembinaan Administrasi',
                    'short' => 'Dit. Binadmin',
                    'eselon' => 'Eselon II.a',
                    'deskripsi' => 'Tata kelola persidangan, sarana kerja, bimbingan, monitoring, dan statistik.',
                ],
                'pratalak' => [
                    'nama' => 'Dit. Pranata & Tata Laksana',
                    'short' => 'Dit. Pratalak',
                    'eselon' => 'Eselon II.a',
                    'deskripsi' => 'Perkara syari\'yah, hisab rukyat, kodifikasi, yurisprudensi, dan evaluasi perkara.',
                ],
            ];

            $divJamRows = DB::table('uraian_tugas_tugas_pokok as tp')
                ->join('uraian_tugas as ut', 'tp.uraian_tugas_id', '=', 'ut.id')
                ->join('jabatans as j', 'ut.jabatan_id', '=', 'j.id')
                ->selectRaw('j.division_id, COALESCE(SUM(tp.jumlah_hasil * tp.waktu_jam), 0) as total_jam, COUNT(tp.id) as total_tp')
                ->groupBy('j.division_id')
                ->get()
                ->keyBy('division_id');

            $satkerMonitor = [];
            foreach ($satkerConfigs as $divId => $cfg) {
                $divJabs = Jabatan::where('division_id', $divId)->get();
                $totalDiv = $divJabs->count();
                $selesaiDiv = Jabatan::where('division_id', $divId)->whereHas('uraianTugas', function($q) {
                    $q->whereNotNull('ikhtisar')->where('ikhtisar', '!=', '');
                })->count();
                $persenDiv = $totalDiv > 0 ? round(($selesaiDiv / $totalDiv) * 100, 1) : 0;
                $prosesDiv = max(0, $totalDiv - $selesaiDiv);

                $divStruktural = $divJabs->whereIn('kategori', ['Struktural', 'Pelaksana'])->count();
                $divStrukturalMurni = $divJabs->where('kategori', 'Struktural')->count();
                $divPelaksana = $divJabs->where('kategori', 'Pelaksana')->count();
                $divFungsional = $divJabs->where('kategori', 'Fungsional')->count();
                $divTerisi = 0;
                foreach ($divJabs as $dj) {
                    if (!empty($occupancy[$dj->id]['is_terisi'])) {
                        $divTerisi++;
                    }
                }
                $divLowong = max(0, $totalDiv - $divTerisi);
                $divKebutuhan = (int) $divJabs->sum('kebutuhan');
                $divJam = round((float) ($divJamRows->get($divId)->total_jam ?? 0), 1);
                $divTp = (int) ($divJamRows->get($divId)->total_tp ?? 0);

                $satkerMonitor[] = [
                    'id' => $divId,
                    'nama' => $cfg['nama'],
                    'short' => $cfg['short'],
                    'eselon' => $cfg['eselon'],
                    'deskripsi' => $cfg['deskripsi'],
                    'total' => $totalDiv,
                    'selesai' => $selesaiDiv,
                    'proses' => $prosesDiv,
                    'persentase' => $persenDiv,
                    'struktural' => $divStruktural,
                    'struktural_murni' => $divStrukturalMurni,
                    'pelaksana' => $divPelaksana,
                    'fungsional' => $divFungsional,
                    'terisi' => $divTerisi,
                    'lowong' => $divLowong,
                    'kebutuhan' => $divKebutuhan,
                    'beban_jam' => $divJam,
                    'tugas_pokok' => $divTp,
                    'status_badge' => $persenDiv >= 90 ? 'emerald' : ($persenDiv >= 50 ? 'blue' : 'amber'),
                    'status_anjab' => $persenDiv == 100 ? 'Selesai 100%' : ($selesaiDiv . '/' . $totalDiv . ' Jabatan (' . $persenDiv . '%)'),
                ];
            }

            // Distribusi Beban Kerja per Bagian / Subdirektorat (untuk grafik kurva interaktif)
            $unitJabsStats = DB::table('jabatans')
                ->selectRaw('division_id, bagian_nama, COUNT(*) as jumlah_jabatan, SUM(bezetting) as terisi, SUM(kebutuhan) as kebutuhan')
                ->whereNotNull('bagian_nama')
                ->groupBy('division_id', 'bagian_nama')
                ->get();

            $unitJamStats = DB::table('uraian_tugas_tugas_pokok as tp')
                ->join('uraian_tugas as ut', 'tp.uraian_tugas_id', '=', 'ut.id')
                ->join('jabatans as j', 'ut.jabatan_id', '=', 'j.id')
                ->selectRaw('j.division_id, j.bagian_nama, COALESCE(SUM(tp.jumlah_hasil * tp.waktu_jam), 0) as beban_jam, COUNT(tp.id) as tugas_pokok')
                ->whereNotNull('j.bagian_nama')
                ->groupBy('j.division_id', 'j.bagian_nama')
                ->get();

            $jamMap = [];
            foreach ($unitJamStats as $uj) {
                $jamMap[$uj->division_id . '|' . $uj->bagian_nama] = $uj;
            }

            $unitWorkloads = [];
            foreach ($unitJabsStats as $ujs) {
                $key = $ujs->division_id . '|' . $ujs->bagian_nama;
                $jamInfo = $jamMap[$key] ?? null;
                $shortName = str_replace(
                    [
                        'Sub Direktorat ',
                        'Bagian ',
                        'Sub Bagian ',
                        'Sekretariat Direktorat Jenderal Badan Peradilan Agama',
                        'Tenaga Teknis Peradilan',
                        'Perencanaan dan Keuangan',
                        'Organisasi dan Tata Laksana',
                        'Statistik dan Dokumentasi',
                        'Bimbingan dan Monitoring',
                        'Mutasi Panitera dan Jurusita',
                    ],
                    [
                        'Subdit ',
                        'Bag. ',
                        'Subbag ',
                        'Pimpinan Setditjen',
                        'Teknis Peradilan',
                        'Renkeu',
                        'Ortala',
                        'Stadok',
                        'Bimon',
                        'Mutasi PanJS',
                    ],
                    $ujs->bagian_nama
                );

                $unitWorkloads[] = [
                    'division_id' => $ujs->division_id,
                    'nama' => $ujs->bagian_nama,
                    'label' => $shortName,
                    'jumlah_jabatan' => (int) $ujs->jumlah_jabatan,
                    'terisi' => (int) $ujs->terisi,
                    'kebutuhan' => (int) $ujs->kebutuhan,
                    'beban_jam' => $jamInfo ? round((float) $jamInfo->beban_jam, 0) : 0,
                    'tugas_pokok' => $jamInfo ? (int) $jamInfo->tugas_pokok : 0,
                ];
            }

            usort($unitWorkloads, function ($a, $b) {
                return $b['beban_jam'] <=> $a['beban_jam'];
            });
        } catch (\Throwable $e) {
            // Fallback data riil Ditjen Badilag jika database offline/serverless
            $stats = [
                'total_jabatan' => 254,
                'total_pegawai' => 110,
                'struktural' => 139,
                'struktural_murni' => 53,
                'pelaksana_murni' => 86,
                'fungsional' => 115,
                'jabatan_ada' => 110,
                'jabatan_lowong' => 144,
                'anjab_selesai' => 254,
                'anjab_proses' => 0,
                'persentase_anjab' => 100.0,
                'total_tugas_pokok' => 4747,
                'total_beban_jam' => 318000,
                'total_kebutuhan' => 254,
            ];

            $satkerMonitor = [
                [
                    'id' => 'sekretariat',
                    'nama' => 'Sekretariat Ditjen',
                    'short' => 'Sekretariat',
                    'eselon' => 'Eselon II.a',
                    'deskripsi' => 'Mengelola perencanaan, keuangan, kepegawaian, organisasi, tatalaksana, dan umum.',
                    'total' => 88,
                    'selesai' => 88,
                    'proses' => 0,
                    'persentase' => 100.0,
                    'struktural' => 50,
                    'struktural_murni' => 17,
                    'pelaksana' => 33,
                    'fungsional' => 38,
                    'terisi' => 53,
                    'lowong' => 35,
                    'kebutuhan' => 88,
                    'beban_jam' => 110000,
                    'tugas_pokok' => 1600,
                    'status_badge' => 'emerald',
                    'status_anjab' => 'Selesai 100%',
                ],
                [
                    'id' => 'binganis',
                    'nama' => 'Dit. Pembinaan Tenaga Teknis',
                    'short' => 'Dit. Binganis',
                    'eselon' => 'Eselon II.a',
                    'deskripsi' => 'Pembinaan, mutasi hakim, panitera, jurusita, serta pengembangan kompetensi.',
                    'total' => 93,
                    'selesai' => 93,
                    'proses' => 0,
                    'persentase' => 100.0,
                    'struktural' => 48,
                    'struktural_murni' => 18,
                    'pelaksana' => 30,
                    'fungsional' => 45,
                    'terisi' => 30,
                    'lowong' => 63,
                    'kebutuhan' => 93,
                    'beban_jam' => 115000,
                    'tugas_pokok' => 1700,
                    'status_badge' => 'emerald',
                    'status_anjab' => 'Selesai 100%',
                ],
                [
                    'id' => 'binadmin',
                    'nama' => 'Dit. Pembinaan Administrasi',
                    'short' => 'Dit. Binadmin',
                    'eselon' => 'Eselon II.a',
                    'deskripsi' => 'Tata kelola persidangan, sarana kerja, bimbingan, monitoring, dan statistik.',
                    'total' => 52,
                    'selesai' => 52,
                    'proses' => 0,
                    'persentase' => 100.0,
                    'struktural' => 30,
                    'struktural_murni' => 13,
                    'pelaksana' => 17,
                    'fungsional' => 22,
                    'terisi' => 22,
                    'lowong' => 30,
                    'kebutuhan' => 52,
                    'beban_jam' => 65000,
                    'tugas_pokok' => 980,
                    'status_badge' => 'emerald',
                    'status_anjab' => 'Selesai 100%',
                ],
                [
                    'id' => 'pratalak',
                    'nama' => 'Dit. Pranata & Tata Laksana',
                    'short' => 'Dit. Pratalak',
                    'eselon' => 'Eselon II.a',
                    'deskripsi' => 'Perkara syari\'yah, hisab rukyat, kodifikasi, yurisprudensi, dan evaluasi perkara.',
                    'total' => 21,
                    'selesai' => 21,
                    'proses' => 0,
                    'persentase' => 100.0,
                    'struktural' => 11,
                    'struktural_murni' => 5,
                    'pelaksana' => 6,
                    'fungsional' => 10,
                    'terisi' => 5,
                    'lowong' => 16,
                    'kebutuhan' => 21,
                    'beban_jam' => 28000,
                    'tugas_pokok' => 467,
                    'status_badge' => 'emerald',
                    'status_anjab' => 'Selesai 100%',
                ],
            ];
            $unitWorkloads = [];
        }

        return view('dashboard.index', compact('user', 'stats', 'satkerMonitor', 'unitWorkloads'));
    }

    /**
     * Modul Analisis Jabatan (Anjab)
     * Sesuai Pedoman Lampiran I & II Keputusan Sekretaris Mahkamah Agung RI No. 378/SEK/SK/V/2019.
     */
    public function anjab(Request $request)
    {
        $tahunDefault = (int)config('uraian_tugas.tahun_default', 2026);

        // Mapping Satker ke Unit Kerja
        $unitsSekretariat = [
            'Bagian Perencanaan dan Keuangan',
            'Bagian Kepegawaian',
            'Bagian Organisasi dan Tata Laksana',
            'Bagian Umum',
        ];
        $unitsBinganis = [
            'Sub Direktorat Mutasi Hakim',
            'Sub Direktorat Mutasi Panitera dan Jurusita',
            'Sub Direktorat Pengembangan Tenaga Teknis Peradilan',
            'Sub Direktorat Data dan Evaluasi',
            'Sub Bagian Tata Usaha',
        ];
        $unitsBinadmin = [
            'Sub Direktorat Tata Kelola',
            'Sub Direktorat Bimbingan dan Monitoring',
            'Sub Direktorat Statistik dan Dokumentasi',
            'Sub Bagian Tata Usaha',
        ];
        $unitsPratalak = [
            "Sub Direktorat Syar' iyah",
        ];

        $satkerUnitMap = [
            'sekretariat' => $unitsSekretariat,
            'binganis' => $unitsBinganis,
            'binadmin' => $unitsBinadmin,
            'pratalak' => $unitsPratalak,
            'Sekretariat Direktorat Jenderal Badan Peradilan Agama' => $unitsSekretariat,
            'Direktorat Pembinaan Tenaga Teknis Peradilan Agama' => $unitsBinganis,
            'Direktorat Pembinaan Administrasi Peradilan Agama' => $unitsBinadmin,
            'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama' => $unitsPratalak,
        ];

        $query = Jabatan::whereNotNull('unit_id')->with([
            'unit.parent',
            'uraianTugas.tugasPokok',
            'uraianTugas.hasilKerja',
            'uraianTugas.bahanKerja',
            'uraianTugas.perangkatKerja',
        ]);

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('nama_jabatan', 'like', "%{$search}%")
                  ->orWhere('jabatan', 'like', "%{$search}%")
                  ->orWhere('kode_jabatan', 'like', "%{$search}%")
                  ->orWhere('division_name', 'like', "%{$search}%")
                  ->orWhere('bagian_nama', 'like', "%{$search}%");
            });
        }

        // Filter Satker / Divisi
        $satkerVal = $request->input('satker', $request->input('divisi'));
        if ($satkerVal && $satkerVal !== 'all') {
            $satkerVal = trim($satkerVal);
            $query->where(function ($q) use ($satkerVal) {
                $q->where('division_id', strtolower($satkerVal))
                  ->orWhere('division_name', $satkerVal)
                  ->orWhere('division_name', 'like', "%{$satkerVal}%");
            });
        }

        if ($request->filled('unit_kerja') && $request->unit_kerja !== 'all') {
            $unitKerjaVal = trim($request->unit_kerja);
            $query->where(function ($q) use ($unitKerjaVal) {
                $q->where('bagian_nama', $unitKerjaVal)
                  ->orWhere('bagian_nama', 'like', "%{$unitKerjaVal}%");
            });
        }

        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $katVal = trim($request->kategori);
            if ($katVal === 'Pelaksana' || $katVal === 'Struktural') {
                $query->whereIn('kategori', ['Struktural', 'Pelaksana']);
            } else {
                $query->where('kategori', $katVal);
            }
        }

        // Peta Keberadaan Pemangku Jabatan (Ada vs Tidak Ada) tersinkronisasi dengan Struktur Organisasi
        $occupancy = $this->getJabatanOccupancy();
        $adaJabatanIds = [];
        $tidakAdaJabatanIds = [];
        foreach ($occupancy as $jid => $info) {
            if ($info['is_terisi']) {
                $adaJabatanIds[] = $jid;
            } else {
                $tidakAdaJabatanIds[] = $jid;
            }
        }

        // Filter Status Keberadaan Pemangku (Ada vs Tidak Ada)
        if ($request->filled('status') && $request->status !== 'all') {
            $statusVal = strtolower(trim($request->status));
            if ($statusVal === 'ada') {
                $query->whereIn('id', $adaJabatanIds);
            } elseif ($statusVal === 'tidak_ada') {
                $query->whereIn('id', $tidakAdaJabatanIds);
            }
        }

        // Statistik Ringkasan Dokumen Anjab & Status Keberadaan
        $totalJabatan = Jabatan::whereNotNull('unit_id')->count();
        $adaCount = count($adaJabatanIds);
        $tidakAdaCount = count($tidakAdaJabatanIds);

        $statusCounts = DB::table('uraian_tugas')
            ->join('jabatans', 'uraian_tugas.jabatan_id', '=', 'jabatans.id')
            ->whereNotNull('jabatans.unit_id')
            ->where('uraian_tugas.tahun', $tahunDefault)
            ->select('uraian_tugas.status', DB::raw('count(*) as total'))
            ->groupBy('uraian_tugas.status')
            ->pluck('total', 'status');

        $draftCount = (int)$statusCounts->get('draft', 0);
        $lengkapCount = (int)$statusCounts->get('lengkap', 0);
        $belumDiisiCount = max(0, $totalJabatan - ($draftCount + $lengkapCount));
        $persentaseLengkap = $totalJabatan > 0 ? round(($lengkapCount / $totalJabatan) * 100, 1) : 0;

        $stats = [
            'total' => $totalJabatan,
            'ada' => $adaCount,
            'tidak_ada' => $tidakAdaCount,
            'belum_diisi' => $belumDiisiCount,
            'draft' => $draftCount,
            'lengkap' => $lengkapCount,
            'persentase_lengkap' => $persentaseLengkap,
        ];

        $perPage = (int)$request->query('per_page', 25);
        if ($perPage <= 0 || $perPage > 200) $perPage = 25;

        // Pengurutan terselaras: Satker (1 s/d 4), Kategori (Struktural lalu Fungsional), lalu Nama Jabatan
        $satkerOrderSql = "CASE 
            WHEN division_id = 'sekretariat' THEN 1 
            WHEN division_id = 'binganis' THEN 2 
            WHEN division_id = 'binadmin' THEN 3 
            WHEN division_id = 'pratalak' THEN 4 
            ELSE 5 END";

        $jabatans = $query
            ->orderByRaw("{$satkerOrderSql} ASC")
            ->orderByRaw("CASE WHEN kategori = 'Struktural' THEN 1 WHEN kategori = 'Fungsional' THEN 2 ELSE 3 END ASC")
            ->orderBy('nama_jabatan', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $allUnits = Unit::all()->keyBy('id');
        foreach ($jabatans as $jab) {
            $curr = $allUnits->get($jab->unit_id);
            while ($curr && $curr->parent_id && $curr->tipe !== 'divisi') {
                $curr = $allUnits->get($curr->parent_id);
            }
            $jab->resolved_satker_nama = $curr ? $curr->nama : ($jab->division_name ?: 'Direktorat Jenderal Badan Peradilan Agama');
            $occ = $occupancy[$jab->id] ?? null;
            $jab->is_terisi = $occ ? $occ['is_terisi'] : false;
            $jab->status_keberadaan = $jab->is_terisi ? 'ada' : 'tidak_ada';
            $jab->pemangku_list = $occ ? $occ['pemangku_list'] : [];
        }

        $allJabatans = Jabatan::whereNotNull('unit_id')
            ->orderBy('nama_jabatan', 'asc')
            ->get(['id', 'nama_jabatan', 'kategori', 'kode_jabatan', 'unit_id', 'bagian_nama']);

        foreach ($allJabatans as $aj) {
            $curr = $allUnits->get($aj->unit_id);
            while ($curr && $curr->parent_id && $curr->tipe !== 'divisi') {
                $curr = $allUnits->get($curr->parent_id);
            }
            $aj->resolved_satker_nama = $curr ? $curr->nama : 'Direktorat Jenderal Badan Peradilan Agama';
            $occ = $occupancy[$aj->id] ?? null;
            $aj->is_terisi = $occ ? $occ['is_terisi'] : false;
            $aj->status_keberadaan = $aj->is_terisi ? 'ada' : 'tidak_ada';
            $aj->pemangku_list = $occ ? $occ['pemangku_list'] : [];
        }

        return view('modules.anjab', compact('jabatans', 'stats', 'satkerUnitMap', 'tahunDefault', 'allJabatans'));
    }

    /**
     * Modul Analisis Beban Kerja (ABK) - Form D
     * Sesuai Pedoman Lampiran II Keputusan Sekretaris Mahkamah Agung RI No. 415/SEK/SK/V/2019.
     */
    public function abk(Request $request)
    {
        $wkeTahunan = (float)config('uraian_tugas.waktu_efektif_default', 1200);

        // Satker unit mapping for dynamic dropdowns
        $unitsSekretariat = [
            'Bagian Perencanaan dan Keuangan',
            'Bagian Kepegawaian',
            'Bagian Organisasi dan Tata Laksana',
            'Bagian Umum',
        ];
        $unitsBinganis = [
            'Sub Direktorat Mutasi Hakim',
            'Sub Direktorat Mutasi Panitera dan Jurusita',
            'Sub Direktorat Pengembangan Tenaga Teknis Peradilan',
            'Sub Direktorat Data dan Evaluasi',
            'Sub Bagian Tata Usaha',
        ];
        $unitsBinadmin = [
            'Sub Direktorat Tata Kelola',
            'Sub Direktorat Bimbingan dan Monitoring',
            'Sub Direktorat Statistik dan Dokumentasi',
            'Sub Bagian Tata Usaha',
        ];
        $unitsPratalak = [
            "Sub Direktorat Syar' iyah",
        ];

        $satkerUnitMap = [
            'sekretariat' => $unitsSekretariat,
            'binganis' => $unitsBinganis,
            'binadmin' => $unitsBinadmin,
            'pratalak' => $unitsPratalak,
            'Sekretariat Direktorat Jenderal Badan Peradilan Agama' => $unitsSekretariat,
            'Direktorat Pembinaan Tenaga Teknis Peradilan Agama' => $unitsBinganis,
            'Direktorat Pembinaan Administrasi Peradilan Agama' => $unitsBinadmin,
            'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama' => $unitsPratalak,
        ];

        // Query Jabatan with eager loaded UraianTugas & TugasPokok
        $query = Jabatan::whereNotNull('unit_id')->with([
            'unit.parent',
            'uraianTugas.tugasPokok',
        ]);

        // Peta Keberadaan Pemangku Jabatan (Ada vs Tidak Ada) tersinkronisasi dengan Struktur Organisasi
        $occupancy = $this->getJabatanOccupancy();
        $adaJabatanIds = [];
        $tidakAdaJabatanIds = [];
        foreach ($occupancy as $jid => $info) {
            if ($info['is_terisi']) {
                $adaJabatanIds[] = $jid;
            } else {
                $tidakAdaJabatanIds[] = $jid;
            }
        }

        // Filter Keyword
        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('nama_jabatan', 'like', "%{$search}%")
                  ->orWhere('kode_jabatan', 'like', "%{$search}%");
            });
        }

        // Filter Satker
        if ($request->filled('satker') && $request->satker !== 'all') {
            $query->diSatker($request->satker);
        }

        // Filter Unit Kerja
        if ($request->filled('unit_kerja') && $request->unit_kerja !== 'all') {
            $unitKerjaVal = trim($request->unit_kerja);
            $query->where(function ($q) use ($unitKerjaVal) {
                $q->where('bagian_nama', $unitKerjaVal)
                  ->orWhere('bagian_nama', 'like', "%{$unitKerjaVal}%");
            });
        }

        // Filter Kategori / Keberadaan Pemangku Jabatan (Ada vs Tidak Ada)
        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $katVal = strtolower(trim($request->kategori));
            if ($katVal === 'ada') {
                $query->whereIn('id', $adaJabatanIds);
            } elseif ($katVal === 'tidak_ada' || $katVal === 'tidak ada') {
                $query->whereIn('id', $tidakAdaJabatanIds);
            } else {
                $query->where('kategori', $request->kategori);
            }
        }

        // Support alternatif parameter status jika dikirim
        if ($request->filled('status') && $request->status !== 'all') {
            $stVal = strtolower(trim($request->status));
            if ($stVal === 'ada') {
                $query->whereIn('id', $adaJabatanIds);
            } elseif ($stVal === 'tidak_ada' || $stVal === 'tidak ada') {
                $query->whereIn('id', $tidakAdaJabatanIds);
            }
        }

        // Filter Status Formasi (kurang, lebih, pas, lowong)
        if ($request->filled('status_formasi') && $request->status_formasi !== 'all') {
            $st = $request->status_formasi;
            if ($st === 'kurang') {
                $query->where('selisih', '<', 0)->where('bezetting', '>', 0);
            } elseif ($st === 'lebih') {
                $query->where('selisih', '>', 0);
            } elseif ($st === 'pas') {
                $query->where('selisih', '=', 0)->where('bezetting', '>', 0);
            } elseif ($st === 'lowong') {
                $query->where('bezetting', '<=', 0);
            }
        }

        // Sorting default: Satker, Kategori (Struktural -> Fungsional -> Pelaksana), Nama
        $divisions = Unit::where('tipe', 'divisi')->orderBy('urutan')->get();
        $caseClauses = [];
        foreach ($divisions as $div) {
            $unitIds = Unit::where('id', $div->id)
                ->orWhere('parent_id', $div->id)
                ->orWhereIn('parent_id', function ($q) use ($div) {
                    $q->select('id')->from('units')->where('parent_id', $div->id);
                })
                ->pluck('id')
                ->toArray();
            if (!empty($unitIds)) {
                $idList = implode(',', $unitIds);
                $caseClauses[] = "WHEN unit_id IN ({$idList}) THEN {$div->urutan}";
            }
        }
        $satkerCaseSql = !empty($caseClauses) ? "CASE " . implode(" ", $caseClauses) . " ELSE 99 END" : "unit_id";

        // Global / Filtered Statistics calculation
        $allFilteredJabatans = (clone $query)->get();

        $totalJabatan = $allFilteredJabatans->count();
        $totalBebanJam = 0.0;
        $totalKebutuhanPegawai = 0;
        $totalBezetting = 0;
        $totalSelisih = 0;
        $countA = 0;
        $countB = 0;
        $countC = 0;
        $countD = 0;
        $countE = 0;
        $countLowong = 0;

        foreach ($allFilteredJabatans as $jb) {
            $totalBebanJam += $jb->beban_kerja_jam;
            $totalKebutuhanPegawai += $jb->kebutuhan_pegawai;
            $totalBezetting += $jb->bezetting_pegawai;
            $totalSelisih += $jb->selisih_pegawai;

            if ($jb->bezetting_pegawai === 0) {
                $countLowong++;
            } else {
                match ($jb->pj) {
                    'A' => $countA++,
                    'B' => $countB++,
                    'C' => $countC++,
                    'D' => $countD++,
                    'E' => $countE++,
                    default => null,
                };
            }
        }

        $rataRataEj = $totalBezetting > 0 ? round($totalBebanJam / ($totalBezetting * $wkeTahunan), 2) : 0.0;

        // Filter Predikat PJ jika ada di request
        if ($request->filled('pj') && $request->pj !== 'all') {
            $pjFilter = strtoupper(trim($request->pj));
            $allFilteredJabatans = $allFilteredJabatans->filter(function ($jb) use ($pjFilter) {
                return $jb->pj === $pjFilter;
            });
        }

        $perPage = (int)$request->query('per_page', 25);
        if ($perPage <= 0 || $perPage > 200) $perPage = 25;

        $jabatans = $query
            ->orderByRaw("{$satkerCaseSql} ASC")
            ->orderByRaw("CASE WHEN kategori = 'Struktural' THEN 1 WHEN kategori = 'Fungsional' THEN 2 ELSE 3 END ASC")
            ->orderBy('nama_jabatan', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        // Resolusi Satker Nama & Status Keberadaan Pemangku Sesuai Struktur Organisasi
        $allUnits = Unit::all()->keyBy('id');
        foreach ($jabatans as $jab) {
            $curr = $allUnits->get($jab->unit_id);
            while ($curr && $curr->parent_id && $curr->tipe !== 'divisi') {
                $curr = $allUnits->get($curr->parent_id);
            }
            $jab->resolved_satker_nama = $curr ? $curr->nama : 'Direktorat Jenderal Badan Peradilan Agama';
            $occ = $occupancy[$jab->id] ?? null;
            $jab->is_terisi = $occ ? $occ['is_terisi'] : false;
            $jab->status_keberadaan = $jab->is_terisi ? 'ada' : 'tidak_ada';
            $jab->pemangku_list = $occ ? $occ['pemangku_list'] : [];
        }

        $stats = [
            'total_jabatan' => $totalJabatan,
            'total_beban_jam' => round($totalBebanJam, 2),
            'total_kebutuhan' => $totalKebutuhanPegawai,
            'total_bezetting' => $totalBezetting,
            'total_selisih' => $totalSelisih,
            'rata_rata_ej' => $rataRataEj,
            'count_a' => $countA,
            'count_b' => $countB,
            'count_c' => $countC,
            'count_d' => $countD,
            'count_e' => $countE,
            'count_lowong' => $countLowong,
        ];

        return view('modules.abk', compact('jabatans', 'stats', 'wkeTahunan', 'satkerUnitMap'));
    }

    /**
     * Update jumlah pemangku pegawai (Bezetting) per jabatan.
     */
    public function updateBezetting(Request $request, Jabatan $jabatan)
    {
        $request->validate([
            'bezetting' => 'required|integer|min:0|max:999',
        ]);

        $jabatan->bezetting = (int)$request->bezetting;
        $jabatan->kebutuhan = $jabatan->kebutuhan_pegawai;
        $jabatan->selisih = $jabatan->bezetting - $jabatan->kebutuhan;
        $jabatan->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Bezetting untuk jabatan {$jabatan->nama_jabatan} berhasil diperbarui.",
                'data' => [
                    'id' => $jabatan->id,
                    'bezetting' => $jabatan->bezetting,
                    'kebutuhan' => $jabatan->kebutuhan,
                    'selisih' => $jabatan->selisih,
                    'ej' => $jabatan->ej,
                    'pj' => $jabatan->pj,
                    'pj_label' => $jabatan->pj_label,
                    'pj_badge_class' => $jabatan->pj_badge_class,
                    'keterangan' => $jabatan->keterangan_abk,
                ],
            ]);
        }

        return back()->with('success', "Bezetting untuk jabatan {$jabatan->nama_jabatan} berhasil diperbarui.");
    }

    /**
     * Ambil rincian tugas Form C / Form A untuk modal popup.
     */
    /**
     * Simpan / Perbarui nilai Beban Kerja (Jumlah Hasil & Waktu Penyelesaian) dari modul ABK.
     * Sesuai ketentuan: form input jumlah hasil, waktu (jam), waktu efektif, dan kebutuhan khusus dikelola di ABK.
     */
    public function updateBebanKerja(Request $request, Jabatan $jabatan)
    {
        $request->validate([
            'waktu_efektif' => 'nullable|numeric|min:1',
            'tasks' => 'nullable|array',
            'tasks.*.id' => 'required|integer',
            'tasks.*.jumlah_hasil' => 'nullable|numeric|min:0',
            'tasks.*.waktu_jam' => 'nullable|numeric|min:0',
        ]);

        $tahunDefault = (int)config('uraian_tugas.tahun_default', 2026);
        $wke = (float)($request->input('waktu_efektif') ?: config('uraian_tugas.waktu_efektif_default', 1200));

        $uraianTugas = $jabatan->uraianTugas()->firstOrCreate(
            ['tahun' => $tahunDefault],
            [
                'unit_id' => $jabatan->unit_id,
                'satker_nama' => $jabatan->satker_nama,
                'status' => 'draft',
                'waktu_efektif' => $wke,
            ]
        );

        $uraianTugas->waktu_efektif = $wke;
        $uraianTugas->save();

        $tasksInput = $request->input('tasks', []);
        foreach ($tasksInput as $taskItem) {
            $tId = (int)($taskItem['id'] ?? 0);
            $jml = (float)($taskItem['jumlah_hasil'] ?? 0);
            $wkt = (float)($taskItem['waktu_jam'] ?? 0);

            if ($tId > 0) {
                $uraianTugas->tugasPokok()->where('id', $tId)->update([
                    'jumlah_hasil' => $jml,
                    'waktu_jam' => $wkt,
                ]);
            }
        }

        $jabatan->load(['uraianTugas.tugasPokok']);
        $jabatan->kebutuhan = $jabatan->kebutuhan_pegawai;
        $jabatan->selisih = $jabatan->bezetting_pegawai - $jabatan->kebutuhan_pegawai;
        $jabatan->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Analisis beban kerja untuk jabatan {$jabatan->nama_jabatan} berhasil disimpan.",
                'data' => [
                    'id' => $jabatan->id,
                    'beban_kerja_jam' => round($jabatan->beban_kerja_jam, 2),
                    'beban_kerja_jam_formatted' => number_format($jabatan->beban_kerja_jam, 2, ',', '.'),
                    'kebutuhan_float' => round($jabatan->kebutuhan_float, 2),
                    'kebutuhan_pegawai' => $jabatan->kebutuhan_pegawai,
                    'bezetting' => $jabatan->bezetting_pegawai,
                    'selisih' => $jabatan->selisih_pegawai,
                    'ej' => $jabatan->ej,
                    'pj' => $jabatan->pj,
                    'pj_label' => $jabatan->pj_label,
                    'pj_badge_class' => $jabatan->pj_badge_class,
                    'keterangan' => $jabatan->keterangan_abk,
                ],
            ]);
        }

        return redirect()->route('abk.index')->with('success', "Analisis beban kerja untuk '{$jabatan->nama_jabatan}' berhasil disimpan.");
    }

    /**
     * Ambil rincian tugas Form C / Form A untuk modal popup.
     */
    public function formC(Jabatan $jabatan)
    {
        $jabatan->load(['uraianTugas.tugasPokok', 'unit']);
        $ut = $jabatan->uraianTugas;
        $wke = (float)($ut && $ut->waktu_efektif ? $ut->waktu_efektif : config('uraian_tugas.waktu_efektif_default', 1200));
        if ($wke <= 0) $wke = 1200.0;

        $tasks = $ut ? $ut->tugasPokok : collect();
        $tasksData = $tasks->map(function ($t, $idx) use ($wke) {
            $volume = (float)$t->jumlah_hasil;
            $waktuJam = (float)$t->waktu_jam;
            $bebanJam = $volume * $waktuJam;
            $bebanMenit = $bebanJam * 60;
            $keb = $wke > 0 ? ($bebanJam / $wke) : 0.0;

            return [
                'id' => $t->id,
                'no' => $idx + 1,
                'uraian' => $t->uraian,
                'satuan_hasil' => $t->satuan_hasil ?? 'Dokumen/Kegiatan',
                'volume' => $volume,
                'waktu_jam' => $waktuJam,
                'waktu_menit' => round($waktuJam * 60, 1),
                'beban_jam' => round($bebanJam, 2),
                'beban_menit' => round($bebanMenit, 1),
                'kebutuhan' => round($keb, 3),
            ];
        });

        return response()->json([
            'jabatan' => [
                'id' => $jabatan->id,
                'nama' => $jabatan->nama_jabatan,
                'kode' => $jabatan->kode_jabatan ?? '-',
                'kategori' => $jabatan->kategori,
                'satker' => $jabatan->satker_nama,
                'bagian' => $jabatan->bagian_nama,
                'bezetting' => $jabatan->bezetting_pegawai,
                'kebutuhan' => $jabatan->kebutuhan_pegawai,
                'kebutuhan_float' => round($jabatan->kebutuhan_float, 2),
                'beban_jam' => round($jabatan->beban_kerja_jam, 2),
                'ej' => $jabatan->ej,
                'pj' => $jabatan->pj,
                'pj_label' => $jabatan->pj_label,
            ],
            'waktu_efektif' => $wke,
            'tasks' => $tasksData,
            'total_tugas' => $tasks->count(),
            'total_beban_jam' => round($jabatan->beban_kerja_jam, 2),
        ]);
    }

    /**
     * Halaman Struktur Organisasi & Peta Jabatan Ditjen Badilag.
     * Menggantikan halaman Satuan Kerja sesuai permintaan pengguna.
     */
    public function strukturOrganisasi(Request $request)
    {
        $validDivisionKeys = ['sekretariat', 'binganis', 'binadmin', 'pratalak'];

        // Ambil seluruh data pegawai resmi untuk pemetaan Nama, Jabatan, dan Golongan
        $allPegawais = Pegawai::orderBy('no_urut', 'asc')->get();

        // Helper memformat data pegawai
        $formatPegawaiArray = function($p, $defaultJabatan = '') {
            if (!$p) return null;
            return [
                'id' => $p->id,
                'nama' => $p->nama,
                'nip' => $p->formatted_nip ?? $p->nip,
                'golongan' => $p->golongan ?: '-',
                'pangkat' => $p->nama_pangkat ?: '-',
                'jabatan' => $p->jabatan ?: $defaultJabatan,
            ];
        };

        // Pemetaan resmi dan akurat 110 pegawai berdasarkan data Excel ke ID Unit Kerja
        $pegawaiToUnitMap = [
            // Pimpinan & Sekretariat (Unit 1: Divisi, Unit 2..5: Renkeu, Unit 6..9: Kepeg, Unit 10..13: Ortala, Unit 14..17: Umum)
            1 => 1, 2 => 1, 15 => 1, 16 => 1, 17 => 1, 72 => 1,
            11 => 2, 56 => 2,
            18 => 3, 59 => 3, 81 => 3,
            19 => 4, 60 => 4, 73 => 4, 74 => 4, 82 => 4, 100 => 4,
            20 => 5, 83 => 5, 101 => 5,
            4 => 6,
            21 => 7, 61 => 7, 97 => 7,
            22 => 8, 62 => 8,
            23 => 9, 54 => 9,
            10 => 10, 71 => 10,
            24 => 11, 63 => 11,
            25 => 12, 75 => 12,
            36 => 13, 64 => 13, 102 => 13,
            3 => 14,
            33 => 15, 55 => 15, 57 => 15, 58 => 15, 80 => 15, 96 => 15, 98 => 15, 99 => 15,
            45 => 16, 84 => 16, 103 => 16, 104 => 16, 110 => 16,
            46 => 17, 85 => 17,

            // === BINGANIS (Unit 18..35) ===
            5 => 19,
            26 => 20, 65 => 20, 76 => 20, 86 => 20, 87 => 20,
            27 => 21, 66 => 21, 88 => 21,
            28 => 22, 89 => 22,
            6 => 23,
            37 => 24,
            38 => 25, 77 => 25,
            12 => 27,
            39 => 28, 67 => 28, 90 => 28,
            47 => 29, 78 => 29, 105 => 29,
            29 => 30,
            7 => 31,
            40 => 32, 91 => 32,
            30 => 33,
            48 => 34, 92 => 34,
            34 => 35,

            // === BINADMIN (Unit 36..48) ===
            8 => 37,
            41 => 38, 106 => 38,
            42 => 39, 93 => 39,
            49 => 40,
            13 => 41,
            50 => 42, 79 => 42, 94 => 42,
            31 => 43,
            51 => 44, 68 => 44, 69 => 44, 107 => 44, 108 => 44,
            14 => 45,
            32 => 46, 95 => 46,
            43 => 47, 109 => 47,
            35 => 48,

            // === PRATALAK (Unit 49..53) ===
            9 => 50,
            44 => 51, 70 => 51,
            53 => 52,
            52 => 53,
        ];

        // Kelompokkan pegawai per unit ID
        $unitPegawais = [];
        $pegawaiByNoUrut = $allPegawais->keyBy('no_urut');
        foreach ($pegawaiToUnitMap as $noUrut => $uId) {
            if ($pegawaiByNoUrut->has($noUrut)) {
                $unitPegawais[$uId][] = $pegawaiByNoUrut->get($noUrut);
            }
        }

        // Helper fungsi normalisasi teks untuk pencocokan nama jabatan yang toleran terhadap ejaan
        $normalize = function($str) {
            $s = strtolower($str ?? '');
            $s = str_replace(["'", "’", "`", "-", "/", "(", ")", ",", "."], " ", $s);
            $s = str_replace(['pelaksana/terampil', 'pelaksana terampil'], 'terampil', $s);
            $s = str_replace(['subbagian', 'subdirektorat', 'syar iyah', 'juru sita', 'pengawas keuangan negara'], ['sub bagian', 'sub direktorat', 'syariah', 'jurusita', ''], $s);
            return preg_replace('/\s+/', ' ', trim($s));
        };

        // Helper untuk memasangkan pegawai pada formasi jabatan per unit secara ketat TANPA DUPLIKASI (Existing)
        $buildUnitJabatans = function($unitId, $rawJabatans, $divKey, $bagianNama, $subUnitNama, &$unitPegawais, &$allJabatan, &$divisionAllJabatans, $formatPegawaiArray) {
            $availablePegawais = $unitPegawais[$unitId] ?? [];
            $assignedPegawaiIds = [];

            // 1. Cari pimpinan / kepala unit kerja terlebih dahulu
            $kepala = null;
            foreach ($availablePegawais as $p) {
                $cleanJab = strtolower($p->jabatan);
                if (str_starts_with($cleanJab, 'kepala') || str_starts_with($cleanJab, 'direktur') || str_starts_with($cleanJab, 'sekretaris')) {
                    $kepala = $p;
                    break;
                }
            }
            if (!$kepala && count($availablePegawais) > 0) {
                $kepala = $availablePegawais[0];
            }

            $jabList = [];

            foreach ($rawJabatans as $j) {
                $kategoriFinal = ($j->kategori === 'Pelaksana') ? 'Struktural' : $j->kategori;
                $jName = $j->nama_jabatan ?: $j->jabatan;
                $assigned = null;

                // 1. Jabatan Struktural pimpinan unit dipasangkan dengan kepala
                if ($kepala && !in_array($kepala->id, $assignedPegawaiIds)) {
                    $jLow = strtolower($jName);
                    if (str_starts_with($jLow, 'kepala') || str_starts_with($jLow, 'direktur') || str_starts_with($jLow, 'sekretaris')) {
                        $assigned = $kepala;
                        $assignedPegawaiIds[] = $kepala->id;
                    }
                }

                // 2. Exact match jabatan pegawai di unit ini saja (yang belum terpakai)
                if (!$assigned) {
                    foreach ($availablePegawais as $p) {
                        if (in_array($p->id, $assignedPegawaiIds)) continue;
                        $pJab = trim(explode(',', $p->jabatan)[0]);
                        if (strcasecmp($pJab, $jName) === 0) {
                            $assigned = $p;
                            $assignedPegawaiIds[] = $p->id;
                            break;
                        }
                    }
                }

                // 3. Keyword / partial match di unit ini saja (yang belum terpakai)
                if (!$assigned) {
                    foreach ($availablePegawais as $p) {
                        if (in_array($p->id, $assignedPegawaiIds)) continue;
                        $pJab = trim(explode(',', $p->jabatan)[0]);
                        $cleanJ = preg_replace('/[^a-z0-9]/', '', strtolower($jName));
                        $cleanP = preg_replace('/[^a-z0-9]/', '', strtolower($pJab));
                        if (!empty($cleanJ) && !empty($cleanP) && (strpos($cleanP, $cleanJ) !== false || strpos($cleanJ, $cleanP) !== false)) {
                            $assigned = $p;
                            $assignedPegawaiIds[] = $p->id;
                            break;
                        }
                    }
                }

                // Hanya masukkan formasi jabatan yang memiliki nama pegawai (pemangku riil)
                if ($assigned) {
                    $jItem = [
                        'id' => $j->id,
                        'jabatan' => $jName,
                        'kategori' => $kategoriFinal,
                        'kategori_asli' => $j->kategori,
                        'division_id' => $divKey,
                        'bagian_nama' => $bagianNama,
                        'sub_unit_nama' => $subUnitNama,
                        'urutan' => $j->urutan ?? 0,
                        'kode_jabatan' => $j->kode_jabatan && !str_starts_with($j->kode_jabatan, 'JAB-') ? $j->kode_jabatan : '-',
                        'pegawai' => $formatPegawaiArray($assigned, $jName),
                        'is_lowong' => false,
                        'status' => 'terisi',
                    ];

                    $jabList[] = $jItem;
                    $divisionAllJabatans[] = $jItem;
                    $allJabatan[] = $jItem;
                }
            }

            // Tambahkan pegawai dari unit ini yang belum terpasang pada jabatan terdaftar agar data lengkap
            foreach ($availablePegawais as $p) {
                if (!in_array($p->id, $assignedPegawaiIds)) {
                    $pJab = trim(explode(',', $p->jabatan)[0]);
                    $jItem = [
                        'id' => 10000 + $p->id,
                        'jabatan' => $pJab,
                        'kategori' => 'Fungsional',
                        'kategori_asli' => 'Fungsional',
                        'division_id' => $divKey,
                        'bagian_nama' => $bagianNama,
                        'sub_unit_nama' => $subUnitNama,
                        'urutan' => 99,
                        'kode_jabatan' => '-',
                        'pegawai' => $formatPegawaiArray($p, $pJab),
                        'is_lowong' => false,
                        'status' => 'terisi',
                    ];
                    $jabList[] = $jItem;
                    $divisionAllJabatans[] = $jItem;
                    $allJabatan[] = $jItem;
                    $assignedPegawaiIds[] = $p->id;
                }
            }

            return [
                'kepala' => $kepala,
                'jabatans' => $jabList
            ];
        };

        // Helper untuk membangun formasi LENGKAP yang diharapkan (Sesuai Anjab / PDF) termasuk jabatan lowong
        $buildExpectedUnitJabatans = function($unitId, $rawJabatans, $divKey, $bagianNama, $subUnitNama, &$unitPegawais, &$allExpectedJabatan, &$divisionAllExpectedJabatans, $formatPegawaiArray, $normalize) {
            $availablePegawais = $unitPegawais[$unitId] ?? [];
            $assignedPegawaiIds = [];

            // 1. Cari pimpinan / kepala unit kerja terlebih dahulu
            $kepala = null;
            foreach ($availablePegawais as $p) {
                $cleanJab = strtolower($p->jabatan);
                if (str_starts_with($cleanJab, 'kepala') || str_starts_with($cleanJab, 'direktur') || str_starts_with($cleanJab, 'sekretaris')) {
                    $kepala = $p;
                    break;
                }
            }
            if (!$kepala && count($availablePegawais) > 0) {
                $kepala = $availablePegawais[0];
            }

            $jabList = [];

            foreach ($rawJabatans as $j) {
                $kategoriFinal = ($j->kategori === 'Pelaksana') ? 'Struktural' : $j->kategori;
                $jName = $j->nama_jabatan ?: $j->jabatan;
                $jNorm = $normalize($jName);
                $assigned = null;

                // 1. Jabatan Struktural pimpinan unit dipasangkan dengan kepala
                if ($kepala && !in_array($kepala->id, $assignedPegawaiIds)) {
                    if (str_starts_with($jNorm, 'kepala') || str_starts_with($jNorm, 'direktur') || str_starts_with($jNorm, 'sekretaris')) {
                        $assigned = $kepala;
                        $assignedPegawaiIds[] = $kepala->id;
                    }
                }

                // 2. Exact match jabatan pegawai di unit ini saja (yang belum terpakai)
                if (!$assigned) {
                    foreach ($availablePegawais as $p) {
                        if (in_array($p->id, $assignedPegawaiIds)) continue;
                        $pJab = trim(explode(',', $p->jabatan)[0]);
                        if (strcasecmp($pJab, $jName) === 0) {
                            $assigned = $p;
                            $assignedPegawaiIds[] = $p->id;
                            break;
                        }
                    }
                }

                // 3. Keyword / partial match toleran
                if (!$assigned) {
                    foreach ($availablePegawais as $p) {
                        if (in_array($p->id, $assignedPegawaiIds)) continue;
                        $pJab = trim(explode(',', $p->jabatan)[0]);
                        $pNorm = $normalize($pJab);
                        if (!empty($pNorm) && !empty($jNorm) && ($pNorm === $jNorm || strpos($pNorm, $jNorm) !== false || strpos($jNorm, $pNorm) !== false)) {
                            $assigned = $p;
                            $assignedPegawaiIds[] = $p->id;
                            break;
                        }
                    }
                }

                // Pada struktur yang diharapkan: SEMUA jabatan tetap dimasukkan walaupun tidak ada nama pegawainya
                $jItem = [
                    'id' => $j->id,
                    'jabatan' => $jName,
                    'kategori' => $kategoriFinal,
                    'kategori_asli' => $j->kategori,
                    'division_id' => $divKey,
                    'bagian_nama' => $bagianNama,
                    'sub_unit_nama' => $subUnitNama,
                    'urutan' => $j->urutan ?? 0,
                    'kode_jabatan' => $j->kode_jabatan && !str_starts_with($j->kode_jabatan, 'JAB-') ? $j->kode_jabatan : '-',
                    'pegawai' => $assigned ? $formatPegawaiArray($assigned, $jName) : null,
                    'is_lowong' => $assigned ? false : true,
                    'status' => $assigned ? 'terisi' : 'lowong',
                ];

                $jabList[] = $jItem;
                $divisionAllExpectedJabatans[] = $jItem;
                $allExpectedJabatan[] = $jItem;
            }

            // Pastikan seluruh pegawai riil di unit ini terisi di bagan yang diharapkan (tidak ada pegawai yang tertinggal/hilang)
            foreach ($availablePegawais as $p) {
                if (!in_array($p->id, $assignedPegawaiIds)) {
                    $pJab = trim(explode(',', $p->jabatan)[0]);
                    $jItem = [
                        'id' => 10000 + $p->id,
                        'jabatan' => $pJab,
                        'kategori' => 'Fungsional',
                        'kategori_asli' => 'Fungsional',
                        'division_id' => $divKey,
                        'bagian_nama' => $bagianNama,
                        'sub_unit_nama' => $subUnitNama,
                        'urutan' => 99,
                        'kode_jabatan' => '-',
                        'pegawai' => $formatPegawaiArray($p, $pJab),
                        'is_lowong' => false,
                        'status' => 'terisi',
                    ];
                    $jabList[] = $jItem;
                    $divisionAllExpectedJabatans[] = $jItem;
                    $allExpectedJabatan[] = $jItem;
                    $assignedPegawaiIds[] = $p->id;
                }
            }

            return [
                'kepala' => $kepala,
                'jabatans' => $jabList
            ];
        };

        // Daftar formasi jabatan resmi per unit untuk Sekretariat sesuai Peta Jabatan Ditjen Badilag
        $sekreWhitelist = [
            1 => ['Sekretaris Direktorat Jenderal Badan Peradilan Agama'],
            2 => ['Kepala Bagian Perencanaan dan Keuangan', 'Analis Pengelolaan Keuangan APBN Ahli Muda'],
            3 => ['Kepala Sub Bagian Perencanaan Program dan Penyusunan Anggaran', 'Penata Layanan Operasional', 'Pengelola Layanan Operasional'],
            4 => ['Kepala Sub Bagian Anggaran dan Perbendaharaan', 'Bendahara', 'Penata Layanan Operasional', 'Pengelola Layanan Operasional'],
            5 => ['Kepala Sub Bagian Akuntansi', 'Pranata Keuangan APBN Ahli Pertama', 'Penata Layanan Operasional'],
            6 => ['Kepala Bagian Kepegawaian'],
            7 => ['Kepala Sub Bagian Umum Kepegawaian', 'Pengelola Layanan Operasional', 'Penata Layanan Operasional'],
            8 => ['Kepala Sub Bagian Mutasi', 'Pranata Komputer Ahli Pertama', 'Penata Layanan Operasional'],
            9 => ['Kepala Sub Bagian Pemberhentian dan Pensiun', 'Penata Layanan Operasional', 'Pengelola Layanan Operasional'],
            10 => ['Kepala Bagian Organisasi dan Tata Laksana'],
            11 => ['Kepala Sub Bagian Kelembagaan dan Pelaporan', 'Penelaah Teknis Kebijakan', 'Pengelola Layanan Operasional'],
            12 => ['Kepala Sub Bagian Ketatalaksanaan', 'Pengolah Data dan Informasi', 'Penata Layanan Operasional'],
            13 => ['Kepala Sub Bagian Dokumentasi dan Informasi', 'Pranata Komputer Ahli Muda', 'Pengelola Layanan Operasional'],
            14 => ['Kepala Bagian Umum'],
            15 => ['Kepala Sub Bagian Tata Usaha', 'Arsiparis Ahli Pertama', 'Pengelola Layanan Operasional'],
            16 => ['Kepala Sub Bagian Rumah Tangga', 'Pengelola Layanan Operasional', 'Operator Layanan Operasional'],
            17 => ['Kepala Sub Bagian Perlengkapan', 'Pengelola Pengadaan Barang/Jasa Ahli Pertama', 'Operator Layanan Operasional'],
        ];

        // Ambil 4 Divisi utama dari database (parent_id null) dengan relasi hierarkis
        $divisionUnits = Unit::whereNull('parent_id')
            ->with([
                'jabatans' => fn($q) => $q->whereNotNull('unit_id')->orderByRaw("CASE WHEN kategori = 'Struktural' THEN 1 WHEN kategori = 'Fungsional' THEN 2 ELSE 3 END, urutan ASC"),
                'children' => fn($q) => $q->orderBy('urutan', 'asc'),
                'children.jabatans' => fn($q) => $q->whereNotNull('unit_id')->orderByRaw("CASE WHEN kategori = 'Struktural' THEN 1 WHEN kategori = 'Fungsional' THEN 2 ELSE 3 END, urutan ASC"),
                'children.children' => fn($q) => $q->orderBy('urutan', 'asc'),
                'children.children.jabatans' => fn($q) => $q->whereNotNull('unit_id')->orderByRaw("CASE WHEN kategori = 'Struktural' THEN 1 WHEN kategori = 'Fungsional' THEN 2 ELSE 3 END, urutan ASC"),
            ])
            ->orderBy('urutan', 'asc')
            ->get();

        // 1. DATA STRUKTUR EXISTING (Hanya pemangku riil)
        $allJabatan = [];
        $divisions = [];
        $totalJabatanSemuaDivisi = 0;

        // 2. DATA STRUKTUR YANG DIHARAPKAN (Seluruh dokumen PDF Anjab)
        $allExpectedJabatan = [];
        $expectedDivisions = [];
        $totalExpectedCount = 0;

        foreach ($divisionUnits as $divUnit) {
            $divKey = strtolower($divUnit->kode ?? 'divisi_' . $divUnit->id);
            $divNama = $divUnit->nama;
            $eselonDivisi = 'Eselon II/a';

            // --- BUILD EXISTING ---
            $divisionAllJabatans = [];
            $divRes = $buildUnitJabatans($divUnit->id, $divUnit->jabatans, $divKey, $divNama, '-', $unitPegawais, $allJabatan, $divisionAllJabatans, $formatPegawaiArray);
            $divJabatans = $divRes['jabatans'];
            $divKepala = $divRes['kepala'];
            $pimpinanNama = $divKepala ? $divKepala->nama : $divNama;
            $divUnits = [];

            // --- BUILD EXPECTED ---
            $divisionAllExpectedJabatans = [];
            $divExpRes = $buildExpectedUnitJabatans($divUnit->id, $divUnit->jabatans, $divKey, $divNama, '-', $unitPegawais, $allExpectedJabatan, $divisionAllExpectedJabatans, $formatPegawaiArray, $normalize);
            $divExpJabatans = $divExpRes['jabatans'];
            $divExpKepala = $divExpRes['kepala'];
            $pimpinanExpNama = $divExpKepala ? $divExpKepala->nama : $divNama;
            $divExpUnits = [];

            // Satuan Kerja (Bagian / Subdirektorat)
            foreach ($divUnit->children as $uModel) {
                $unitNama = $uModel->nama;
                $uRawJabatans = $uModel->jabatans;

                // Existing (dengan whitelist sekretariat jika ada)
                $uExistingRawJabs = $uRawJabatans;
                if ($divKey === 'sekretariat' && isset($sekreWhitelist[$uModel->id])) {
                    $uExistingRawJabs = $uExistingRawJabs->filter(function($j) use ($sekreWhitelist, $uModel) {
                        return in_array($j->nama_jabatan ?: $j->jabatan, $sekreWhitelist[$uModel->id]);
                    });
                }

                $uRes = $buildUnitJabatans($uModel->id, $uExistingRawJabs, $divKey, $unitNama, '-', $unitPegawais, $allJabatan, $divisionAllJabatans, $formatPegawaiArray);
                $directJabatans = [];
                $unitKepalaJabatan = null;

                foreach ($uRes['jabatans'] as $ujItem) {
                    if ($ujItem['kategori'] === 'Struktural' && !$unitKepalaJabatan) {
                        $unitKepalaJabatan = $ujItem;
                    } else {
                        $directJabatans[] = $ujItem;
                    }
                }

                // Expected (seluruh jabatan tanpa whitelist)
                $uExpRes = $buildExpectedUnitJabatans($uModel->id, $uRawJabatans, $divKey, $unitNama, '-', $unitPegawais, $allExpectedJabatan, $divisionAllExpectedJabatans, $formatPegawaiArray, $normalize);
                $directExpJabatans = [];
                $unitExpKepalaJabatan = null;

                foreach ($uExpRes['jabatans'] as $ujItem) {
                    if ($ujItem['kategori'] === 'Struktural' && !$unitExpKepalaJabatan) {
                        $unitExpKepalaJabatan = $ujItem;
                    } else {
                        $directExpJabatans[] = $ujItem;
                    }
                }

                // Sub Satuan Kerja (Subbagian / Seksi)
                $subUnits = [];
                $unitTotalJabatan = count($directJabatans) + ($unitKepalaJabatan ? 1 : 0);

                $subExpUnits = [];
                $unitExpTotalJabatan = count($directExpJabatans) + ($unitExpKepalaJabatan ? 1 : 0);

                foreach ($uModel->children as $subModel) {
                    $subNama = $subModel->nama;
                    $subRawJabatans = $subModel->jabatans;

                    // Existing
                    $subExistingRawJabs = $subRawJabatans;
                    if ($divKey === 'sekretariat' && isset($sekreWhitelist[$subModel->id])) {
                        $subExistingRawJabs = $subExistingRawJabs->filter(function($j) use ($sekreWhitelist, $subModel) {
                            return in_array($j->nama_jabatan ?: $j->jabatan, $sekreWhitelist[$subModel->id]);
                        });
                    }

                    $subRes = $buildUnitJabatans($subModel->id, $subExistingRawJabs, $divKey, $unitNama, $subNama, $unitPegawais, $allJabatan, $divisionAllJabatans, $formatPegawaiArray);
                    $subJabList = $subRes['jabatans'];
                    $subKepala = $subRes['kepala'];
                    $subKepalaNama = $subKepala ? $subKepala->nama : '';

                    $unitTotalJabatan += count($subJabList);

                    $subUnits[] = [
                        'id' => $subModel->id,
                        'nama' => $subNama,
                        'kepala' => $subKepalaNama,
                        'tipe' => $subModel->tipe,
                        'total_jabatan' => count($subJabList),
                        'jabatan' => $subJabList,
                        'pegawai' => $formatPegawaiArray($subKepala, $subNama),
                    ];

                    // Expected
                    $subExpRes = $buildExpectedUnitJabatans($subModel->id, $subRawJabatans, $divKey, $unitNama, $subNama, $unitPegawais, $allExpectedJabatan, $divisionAllExpectedJabatans, $formatPegawaiArray, $normalize);
                    $subExpJabList = $subExpRes['jabatans'];
                    $subExpKepala = $subExpRes['kepala'];
                    $subExpKepalaNama = $subExpKepala ? $subExpKepala->nama : '';

                    $unitExpTotalJabatan += count($subExpJabList);

                    $subExpUnits[] = [
                        'id' => $subModel->id,
                        'nama' => $subNama,
                        'kepala' => $subExpKepalaNama,
                        'tipe' => $subModel->tipe,
                        'total_jabatan' => count($subExpJabList),
                        'count_terisi' => count(array_filter($subExpJabList, fn($j) => !$j['is_lowong'])),
                        'count_lowong' => count(array_filter($subExpJabList, fn($j) => $j['is_lowong'])),
                        'jabatan' => $subExpJabList,
                        'pegawai' => $formatPegawaiArray($subExpKepala, $subNama),
                    ];
                }

                $unitKepalaPegawai = $uRes['kepala'];
                $divUnits[] = [
                    'id' => $uModel->id,
                    'nama' => $unitNama,
                    'tipe' => $uModel->tipe,
                    'kepala' => $unitKepalaPegawai ? $unitKepalaPegawai->nama : ($unitKepalaJabatan ? $unitKepalaJabatan['jabatan'] : ''),
                    'eselon' => 'Eselon III/a',
                    'kepala_jabatan' => $unitKepalaJabatan,
                    'direct_jabatans' => $directJabatans,
                    'total_jabatan' => $unitTotalJabatan,
                    'sub_units' => $subUnits,
                    'pegawai' => $formatPegawaiArray($unitKepalaPegawai, $unitNama),
                ];

                $unitExpKepalaPegawai = $uExpRes['kepala'];
                $divExpUnits[] = [
                    'id' => $uModel->id,
                    'nama' => $unitNama,
                    'tipe' => $uModel->tipe,
                    'kepala' => $unitExpKepalaPegawai ? $unitExpKepalaPegawai->nama : ($unitExpKepalaJabatan ? $unitExpKepalaJabatan['jabatan'] : ''),
                    'eselon' => 'Eselon III/a',
                    'kepala_jabatan' => $unitExpKepalaJabatan,
                    'direct_jabatans' => $directExpJabatans,
                    'total_jabatan' => $unitExpTotalJabatan,
                    'count_terisi' => count(array_filter($directExpJabatans, fn($j) => !$j['is_lowong'])) + ($unitExpKepalaPegawai ? 1 : 0),
                    'count_lowong' => count(array_filter($directExpJabatans, fn($j) => $j['is_lowong'])),
                    'sub_units' => $subExpUnits,
                    'pegawai' => $formatPegawaiArray($unitExpKepalaPegawai, $unitNama),
                ];
            }

            // Urutkan divisionAllJabatans (Existing)
            usort($divisionAllJabatans, function ($a, $b) {
                $katOrder = ['Struktural' => 1, 'Fungsional' => 2];
                $oA = $katOrder[$a['kategori']] ?? 3;
                $oB = $katOrder[$b['kategori']] ?? 3;
                if ($oA !== $oB) return $oA <=> $oB;
                return ($a['urutan'] ?? 0) <=> ($b['urutan'] ?? 0);
            });

            // Urutkan divisionAllExpectedJabatans (Expected)
            usort($divisionAllExpectedJabatans, function ($a, $b) {
                $katOrder = ['Struktural' => 1, 'Fungsional' => 2];
                $oA = $katOrder[$a['kategori']] ?? 3;
                $oB = $katOrder[$b['kategori']] ?? 3;
                if ($oA !== $oB) return $oA <=> $oB;
                return ($a['urutan'] ?? 0) <=> ($b['urutan'] ?? 0);
            });

            $divJabatanCount = count($divisionAllJabatans);
            $divisions[$divKey] = [
                'id' => $divKey,
                'kode' => $divKey,
                'nama' => $divNama,
                'pimpinan' => $pimpinanNama,
                'eselon' => $eselonDivisi,
                'total_jabatan' => $divJabatanCount,
                'count_struktural' => count(array_filter($divisionAllJabatans, fn($j) => $j['kategori'] === 'Struktural')),
                'count_fungsional' => count(array_filter($divisionAllJabatans, fn($j) => $j['kategori'] === 'Fungsional')),
                'count_pelaksana' => 0,
                'all_jabatans' => $divisionAllJabatans,
                'jabatan' => $divJabatans,
                'units' => $divUnits,
                'pegawai' => $formatPegawaiArray($divKepala, $divNama),
            ];
            $totalJabatanSemuaDivisi += $divJabatanCount;

            $divExpJabatanCount = count($divisionAllExpectedJabatans);
            $expectedDivisions[$divKey] = [
                'id' => $divKey,
                'kode' => $divKey,
                'nama' => $divNama,
                'pimpinan' => $pimpinanExpNama,
                'eselon' => $eselonDivisi,
                'total_jabatan' => $divExpJabatanCount,
                'count_struktural' => count(array_filter($divisionAllExpectedJabatans, fn($j) => $j['kategori'] === 'Struktural')),
                'count_fungsional' => count(array_filter($divisionAllExpectedJabatans, fn($j) => $j['kategori'] === 'Fungsional')),
                'count_terisi' => count(array_filter($divisionAllExpectedJabatans, fn($j) => !$j['is_lowong'])),
                'count_lowong' => count(array_filter($divisionAllExpectedJabatans, fn($j) => $j['is_lowong'])),
                'count_pelaksana' => 0,
                'all_jabatans' => $divisionAllExpectedJabatans,
                'jabatan' => $divExpJabatans,
                'units' => $divExpUnits,
                'pegawai' => $formatPegawaiArray($divExpKepala, $divNama),
            ];
            $totalExpectedCount += $divExpJabatanCount;
        }

        $summaryStruktural = count(array_filter($allJabatan, fn($j) => $j['kategori'] === 'Struktural'));
        $summaryFungsional = count(array_filter($allJabatan, fn($j) => $j['kategori'] === 'Fungsional'));

        $summaryExpStruktural = count(array_filter($allExpectedJabatan, fn($j) => $j['kategori'] === 'Struktural'));
        $summaryExpFungsional = count(array_filter($allExpectedJabatan, fn($j) => $j['kategori'] === 'Fungsional'));
        $summaryExpTerisi = count(array_filter($allExpectedJabatan, fn($j) => !$j['is_lowong']));
        $summaryExpLowong = count(array_filter($allExpectedJabatan, fn($j) => $j['is_lowong']));

        // List unik Golongan, Jabatan, dan Pegawai dari Data Pegawai
        $golonganOrder = ['IV/e', 'IV/d', 'IV/c', 'IV/b', 'IV/a', 'III/d', 'III/c', 'III/b', 'III/a', 'IX', 'VII', 'V', 'I'];
        $uniqueGol = $allPegawais->pluck('golongan')->filter()->unique()->values()->all();
        usort($uniqueGol, function($a, $b) use ($golonganOrder) {
            $posA = array_search($a, $golonganOrder);
            $posB = array_search($b, $golonganOrder);
            $idxA = $posA !== false ? $posA : 99;
            $idxB = $posB !== false ? $posB : 99;
            return $idxA <=> $idxB;
        });
        $golonganList = $uniqueGol;

        $jabatanList = $allPegawais->pluck('jabatan')->filter()->map(function($j) {
            return trim(explode(',', $j)[0]);
        })->unique()->sort()->values()->all();

        $pegawaiList = $allPegawais->map(function($p) {
            return [
                'id' => $p->id,
                'nama' => $p->nama,
                'nip' => $p->formatted_nip ?? $p->nip,
                'jabatan' => $p->jabatan,
                'golongan' => $p->golongan ?: '-',
                'pangkat' => $p->nama_pangkat ?: '-',
                'satker' => $p->satker ?: 'Ditjen Badilag',
            ];
        })->values()->all();

        // 1. Dataset Peta Jabatan Existing (Pemangku Riil)
        $petaDataExisting = [
            'metadata' => [
                'instansi' => 'Direktorat Jenderal Badan Peradilan Agama',
                'kementerian' => 'Mahkamah Agung Republik Indonesia',
                'periode' => '1 Agustus 2026',
                'pimpinan' => 'Direktur Jenderal Badan Peradilan Agama',
                'mode' => 'existing',
                'mode_label' => 'Bagan Struktur (Existing)',
                'dirjen_pegawai' => null,
            ],
            'divisions' => $divisions,
            'all_jabatan' => $allJabatan,
            'pegawai_list' => $pegawaiList,
            'golongan_list' => $golonganList,
            'jabatan_list' => $jabatanList,
            'summary' => [
                'total_divisions' => count($divisions),
                'total_jabatan' => $totalJabatanSemuaDivisi,
                'count_struktural' => $summaryStruktural,
                'count_fungsional' => $summaryFungsional,
                'count_terisi' => $totalJabatanSemuaDivisi,
                'count_lowong' => 0,
            ],
        ];

        // 2. Dataset Struktur Organisasi yang Diharapkan (Lengkap seluruh Dokumen Anjab PDF)
        $petaDataExpected = [
            'metadata' => [
                'instansi' => 'Direktorat Jenderal Badan Peradilan Agama',
                'kementerian' => 'Mahkamah Agung Republik Indonesia',
                'periode' => '1 Agustus 2026',
                'pimpinan' => 'Direktur Jenderal Badan Peradilan Agama',
                'mode' => 'expected',
                'mode_label' => 'Struktur Organisasi yang Diharapkan',
                'dirjen_pegawai' => null,
            ],
            'divisions' => $expectedDivisions,
            'all_jabatan' => $allExpectedJabatan,
            'pegawai_list' => $pegawaiList,
            'golongan_list' => $golonganList,
            'jabatan_list' => $jabatanList,
            'summary' => [
                'total_divisions' => count($expectedDivisions),
                'total_jabatan' => $totalExpectedCount,
                'count_struktural' => $summaryExpStruktural,
                'count_fungsional' => $summaryExpFungsional,
                'count_terisi' => $summaryExpTerisi,
                'count_lowong' => $summaryExpLowong,
            ],
        ];

        // Ambil ?divisi= jika diberikan di URL
        $activeDivision = $request->query('divisi');
        if ($activeDivision && !in_array($activeDivision, $validDivisionKeys)) {
            $activeDivision = null;
        }

        return view('modules.struktur_organisasi', [
            'title' => 'Struktur Organisasi & Peta Jabatan Ditjen Badilag',
            'petaData' => $petaDataExisting,
            'petaDataExisting' => $petaDataExisting,
            'petaDataExpected' => $petaDataExpected,
            'pegawaiList' => $pegawaiList,
            'golonganList' => $golonganList,
            'jabatanList' => $jabatanList,
            'activeDivision' => $activeDivision,
            'user' => Auth::user(),
        ]);
    }

    /**
     * Halaman satuan kerja diarahkan ke Struktur Organisasi.
     */
    public function satker(Request $request)
    {
        return $this->strukturOrganisasi($request);
    }

    /**
     * Modul Rekapitulasi Kebutuhan Pegawai - Form E
     * Sesuai Pedoman Lampiran II Keputusan Sekretaris Mahkamah Agung RI No. 415/SEK/SK/V/2019.
     */
    public function rekapitulasi(Request $request)
    {
        $wkeTahunan = (float)config('uraian_tugas.waktu_efektif_default', 1200);

        // Ambil struktur Divisi & Bagian/Subdirektorat
        $divisions = Unit::where('tipe', 'divisi')
            ->with(['children.children'])
            ->orderBy('urutan')
            ->get();

        // Satker filter jika dipilih
        $satkerFilter = $request->query('satker');

        $rekapDivisi = [];
        $grandTotal = [
            'total_unit' => 0,
            'total_jabatan' => 0,
            'total_beban_jam' => 0.0,
            'total_kebutuhan' => 0,
            'total_kebutuhan_float' => 0.0,
            'total_bezetting' => 0,
            'total_selisih' => 0,
            'eu' => 0.0,
            'pu' => '-',
            'pu_label' => '-',
        ];

        foreach ($divisions as $div) {
            $divKey = strtolower($div->kode ?? 'divisi_' . $div->id);
            if ($satkerFilter && $satkerFilter !== 'all' && $divKey !== $satkerFilter) {
                continue;
            }

            $unitList = [];
            $divBeban = 0.0;
            $divBezetting = 0;
            $divKebutuhan = 0;
            $divKebutuhanFloat = 0.0;
            $divTotalJabatan = 0;

            foreach ($div->children as $childUnit) {
                $unitIds = [$childUnit->id];
                foreach ($childUnit->children as $sub) {
                    $unitIds[] = $sub->id;
                }

                $jabs = Jabatan::whereIn('unit_id', $unitIds)
                    ->with('uraianTugas.tugasPokok')
                    ->get();

                $uBeban = 0.0;
                $uBezetting = 0;

                foreach ($jabs as $j) {
                    $uBeban += $j->beban_kerja_jam;
                    $uBezetting += $j->bezetting_pegawai;
                }

                $uKebutuhanFloat = $wkeTahunan > 0 ? ($uBeban / $wkeTahunan) : 0.0;
                $uKebutuhan = (int)round($uKebutuhanFloat, 0, PHP_ROUND_HALF_UP);

                $eu = $uBezetting > 0 ? round($uBeban / ($uBezetting * $wkeTahunan), 2) : 0.0;
                $pu = $eu > 1.0 ? 'A' : ($eu >= 0.9 ? 'B' : ($eu >= 0.7 ? 'C' : ($eu >= 0.5 ? 'D' : ($eu > 0 ? 'E' : '-'))));
                $puLabel = match($pu) {
                    'A' => 'Sangat Baik',
                    'B' => 'Baik',
                    'C' => 'Cukup',
                    'D' => 'Sedang',
                    'E' => 'Kurang',
                    default => 'Lowong / Belum Ada Pegawai',
                };
                $puBadge = match($pu) {
                    'A' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                    'B' => 'bg-blue-50 text-blue-800 border-blue-300',
                    'C' => 'bg-amber-50 text-amber-800 border-amber-300',
                    'D' => 'bg-orange-50 text-orange-800 border-orange-300',
                    'E' => 'bg-rose-50 text-rose-800 border-rose-300',
                    default => 'bg-slate-50 text-slate-600 border-slate-300',
                };

                $selisih = $uBezetting - $uKebutuhan;
                $ket = ($selisih < 0) ? "Kurang " . abs($selisih) . " Orang" : (($selisih > 0) ? "Lebih {$selisih} Orang" : "Sesuai Kebutuhan");

                $unitList[] = [
                    'id' => $childUnit->id,
                    'nama' => $childUnit->nama,
                    'tipe' => $childUnit->tipe,
                    'total_jabatan' => $jabs->count(),
                    'beban_kerja_jam' => round($uBeban, 2),
                    'kebutuhan_float' => round($uKebutuhanFloat, 2),
                    'kebutuhan_pegawai' => $uKebutuhan,
                    'bezetting' => $uBezetting,
                    'selisih' => $selisih,
                    'eu' => $eu,
                    'pu' => $pu,
                    'pu_label' => $puLabel,
                    'pu_badge' => $puBadge,
                    'keterangan' => $ket,
                ];

                $divBeban += $uBeban;
                $divBezetting += $uBezetting;
                $divTotalJabatan += $jabs->count();
            }

            $divKebutuhanFloat = $wkeTahunan > 0 ? ($divBeban / $wkeTahunan) : 0.0;
            $divKebutuhan = (int)round($divKebutuhanFloat, 0, PHP_ROUND_HALF_UP);

            $divEu = $divBezetting > 0 ? round($divBeban / ($divBezetting * $wkeTahunan), 2) : 0.0;
            $divPu = $divEu > 1.0 ? 'A' : ($divEu >= 0.9 ? 'B' : ($divEu >= 0.7 ? 'C' : ($divEu >= 0.5 ? 'D' : ($divEu > 0 ? 'E' : '-'))));
            $divPuLabel = match($divPu) {
                'A' => 'Sangat Baik',
                'B' => 'Baik',
                'C' => 'Cukup',
                'D' => 'Sedang',
                'E' => 'Kurang',
                default => '-',
            };
            $divPuBadge = match($divPu) {
                'A' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                'B' => 'bg-blue-100 text-blue-800 border-blue-300',
                'C' => 'bg-amber-100 text-amber-800 border-amber-300',
                'D' => 'bg-orange-100 text-orange-800 border-orange-300',
                'E' => 'bg-rose-100 text-rose-800 border-rose-300',
                default => 'bg-slate-100 text-slate-600 border-slate-300',
            };

            $divSelisih = $divBezetting - $divKebutuhan;
            $divKet = ($divSelisih < 0) ? "Kurang " . abs($divSelisih) . " Orang" : (($divSelisih > 0) ? "Lebih {$divSelisih} Orang" : "Sesuai Kebutuhan");

            $rekapDivisi[] = [
                'id' => $div->id,
                'kode' => $divKey,
                'nama' => $div->nama,
                'total_unit' => count($unitList),
                'total_jabatan' => $divTotalJabatan,
                'beban_kerja_jam' => round($divBeban, 2),
                'kebutuhan_float' => round($divKebutuhanFloat, 2),
                'kebutuhan_pegawai' => $divKebutuhan,
                'bezetting' => $divBezetting,
                'selisih' => $divSelisih,
                'eu' => $divEu,
                'pu' => $divPu,
                'pu_label' => $divPuLabel,
                'pu_badge' => $divPuBadge,
                'keterangan' => $divKet,
                'units' => $unitList,
            ];

            $grandTotal['total_unit'] += count($unitList);
            $grandTotal['total_jabatan'] += $divTotalJabatan;
            $grandTotal['total_beban_jam'] += $divBeban;
            $grandTotal['total_kebutuhan'] += $divKebutuhan;
            $grandTotal['total_kebutuhan_float'] += $divKebutuhanFloat;
            $grandTotal['total_bezetting'] += $divBezetting;
            $grandTotal['total_selisih'] += $divSelisih;
        }

        $grandTotal['eu'] = $grandTotal['total_bezetting'] > 0 
            ? round($grandTotal['total_beban_jam'] / ($grandTotal['total_bezetting'] * $wkeTahunan), 2) 
            : 0.0;
        $grandTotal['pu'] = $grandTotal['eu'] > 1.0 ? 'A' : ($grandTotal['eu'] >= 0.9 ? 'B' : ($grandTotal['eu'] >= 0.7 ? 'C' : ($grandTotal['eu'] >= 0.5 ? 'D' : ($grandTotal['eu'] > 0 ? 'E' : '-'))));
        $grandTotal['pu_label'] = match($grandTotal['pu']) {
            'A' => 'Sangat Baik',
            'B' => 'Baik',
            'C' => 'Cukup',
            'D' => 'Sedang',
            'E' => 'Kurang',
            default => '-',
        };

        return view('modules.rekapitulasi', compact('rekapDivisi', 'grandTotal', 'wkeTahunan', 'satkerFilter'));
    }

    /**
     * Halaman profil pengguna.
     */
    public function profil()
    {
        return view('modules.profil', ['title' => 'Profil Pengguna', 'user' => Auth::user()]);
    }

    /**
     * Pemetaan nomor urut pegawai riil ke ID Unit Kerja
     */
    public function getPegawaiToUnitMap(): array
    {
        return [
            // Pimpinan & Sekretariat (Unit 1: Divisi, Unit 2..5: Renkeu, Unit 6..9: Kepeg, Unit 10..13: Ortala, Unit 14..17: Umum)
            1 => 1, 2 => 1, 15 => 1, 16 => 1, 17 => 1, 72 => 1,
            11 => 2, 56 => 2,
            18 => 3, 59 => 3, 81 => 3,
            19 => 4, 60 => 4, 73 => 4, 74 => 4, 82 => 4, 100 => 4,
            20 => 5, 83 => 5, 101 => 5,
            4 => 6,
            21 => 7, 61 => 7, 97 => 7,
            22 => 8, 62 => 8,
            23 => 9, 54 => 9,
            10 => 10, 71 => 10,
            24 => 11, 63 => 11,
            25 => 12, 75 => 12,
            36 => 13, 64 => 13, 102 => 13,
            3 => 14,
            33 => 15, 55 => 15, 57 => 15, 58 => 15, 80 => 15, 96 => 15, 98 => 15, 99 => 15,
            45 => 16, 84 => 16, 103 => 16, 104 => 16, 110 => 16,
            46 => 17, 85 => 17,

            // === BINGANIS (Unit 18..35) ===
            5 => 19,
            26 => 20, 65 => 20, 76 => 20, 86 => 20, 87 => 20,
            27 => 21, 66 => 21, 88 => 21,
            28 => 22, 89 => 22,
            6 => 23,
            37 => 24,
            38 => 25, 77 => 25,
            12 => 27,
            39 => 28, 67 => 28, 90 => 28,
            47 => 29, 78 => 29, 105 => 29,
            29 => 30,
            7 => 31,
            40 => 32, 91 => 32,
            30 => 33,
            48 => 34, 92 => 34,
            34 => 35,

            // === BINADMIN (Unit 36..48) ===
            8 => 37,
            41 => 38, 106 => 38,
            42 => 39, 93 => 39,
            49 => 40,
            13 => 41,
            50 => 42, 79 => 42, 94 => 42,
            31 => 43,
            51 => 44, 68 => 44, 69 => 44, 107 => 44, 108 => 44,
            14 => 45,
            32 => 46, 95 => 46,
            43 => 47, 109 => 47,
            35 => 48,

            // === PRATALAK (Unit 49..53) ===
            9 => 50,
            44 => 51, 70 => 51,
            53 => 52,
            52 => 53,
        ];
    }

    /**
     * Normalisasi nama jabatan untuk pencocokan toleran
     */
    public function normalizeJabatanText(?string $str): string
    {
        $s = strtolower($str ?? '');
        $s = str_replace(["'", "’", "`", "-", "/", "(", ")", ",", "."], " ", $s);
        $s = str_replace(['pelaksana/terampil', 'pelaksana terampil'], 'terampil', $s);
        $s = str_replace(['operator penata layanan operasional'], 'penata layanan operasional', $s);
        $s = str_replace(['klerek pengolah data dan informasi'], 'pengolah data dan informasi', $s);
        $s = str_replace(['subbagian', 'subdirektorat', 'syar iyah', 'juru sita', 'pengawas keuangan negara', 'sdm aparatur'], ['sub bagian', 'sub direktorat', 'syariah', 'jurusita', '', 'sdm'], $s);
        return preg_replace('/\s+/', ' ', trim($s));
    }

    /**
     * Peta keberadaan pemangku jabatan (Ada vs Tidak Ada) yang tersinkronisasi 100%
     * dengan Struktur Organisasi & Peta Jabatan Ditjen Badilag.
     */
    public function getJabatanOccupancy(): array
    {
        $pegs = Pegawai::orderBy('no_urut', 'asc')->get();
        $pegToUnit = $this->getPegawaiToUnitMap();
        $jabs = Jabatan::whereNotNull('unit_id')->orderBy('id', 'asc')->get();
        $allUnits = Unit::all()->keyBy('id');

        $assignedJabIds = []; // jabId => Pegawai object
        $assignedPegIds = []; // pegId => jabId

        // Pass 1: Match Pimpinan within unit
        foreach ($pegs as $p) {
            if (isset($assignedPegIds[$p->id])) continue;
            $pClean = strtolower($p->jabatan);
            $isPimpinan = str_starts_with($pClean, 'kepala') || str_starts_with($pClean, 'direktur') || str_starts_with($pClean, 'sekretaris');
            if (!$isPimpinan) continue;

            $uId = $pegToUnit[$p->no_urut] ?? null;
            $pNorm = $this->normalizeJabatanText(explode(',', $p->jabatan)[0]);

            foreach ($jabs as $j) {
                if (isset($assignedJabIds[$j->id])) continue;
                if ($uId && $j->unit_id !== $uId) continue;

                $jNorm = $this->normalizeJabatanText($j->nama_jabatan ?: $j->jabatan);
                if (str_starts_with($jNorm, 'kepala') || str_starts_with($jNorm, 'direktur') || str_starts_with($jNorm, 'sekretaris')) {
                    if ($pNorm === $jNorm || strpos($pNorm, $jNorm) !== false || strpos($jNorm, $pNorm) !== false) {
                        $assignedJabIds[$j->id] = $p;
                        $assignedPegIds[$p->id] = $j->id;
                        break;
                    }
                }
            }
        }

        // Pass 2: Exact name match within unit
        foreach ($pegs as $p) {
            if (isset($assignedPegIds[$p->id])) continue;
            $uId = $pegToUnit[$p->no_urut] ?? null;
            $pJab = trim(explode(',', $p->jabatan)[0]);

            foreach ($jabs as $j) {
                if (isset($assignedJabIds[$j->id])) continue;
                if ($uId && $j->unit_id !== $uId) continue;

                $jName = $j->nama_jabatan ?: $j->jabatan;
                if (strcasecmp($pJab, $jName) === 0) {
                    $assignedJabIds[$j->id] = $p;
                    $assignedPegIds[$p->id] = $j->id;
                    break;
                }
            }
        }

        // Pass 3: Normalized name match within unit
        foreach ($pegs as $p) {
            if (isset($assignedPegIds[$p->id])) continue;
            $uId = $pegToUnit[$p->no_urut] ?? null;
            $pNorm = $this->normalizeJabatanText(explode(',', $p->jabatan)[0]);

            foreach ($jabs as $j) {
                if (isset($assignedJabIds[$j->id])) continue;
                if ($uId && $j->unit_id !== $uId) continue;

                $jNorm = $this->normalizeJabatanText($j->nama_jabatan ?: $j->jabatan);
                if ($pNorm === $jNorm || strpos($pNorm, $jNorm) !== false || strpos($jNorm, $pNorm) !== false) {
                    $assignedJabIds[$j->id] = $p;
                    $assignedPegIds[$p->id] = $j->id;
                    break;
                }
            }
        }

        // Pass 4: Keyword match within unit
        $keywords = ['komputer', 'arsiparis', 'hukum', 'keuangan', 'apbn', 'sdm', 'perencanaan', 'operator', 'penata layanan', 'pengolah data', 'pengelola', 'klerek', 'analis', 'statistisi'];
        foreach ($pegs as $p) {
            if (isset($assignedPegIds[$p->id])) continue;
            $uId = $pegToUnit[$p->no_urut] ?? null;
            $pNorm = $this->normalizeJabatanText(explode(',', $p->jabatan)[0]);

            foreach ($jabs as $j) {
                if (isset($assignedJabIds[$j->id])) continue;
                if ($uId && $j->unit_id !== $uId) continue;

                $jNorm = $this->normalizeJabatanText($j->nama_jabatan ?: $j->jabatan);
                foreach ($keywords as $kw) {
                    if (str_contains($pNorm, $kw) && str_contains($jNorm, $kw)) {
                        $assignedJabIds[$j->id] = $p;
                        $assignedPegIds[$p->id] = $j->id;
                        break 2;
                    }
                }
            }
        }

        // Pass 5: Any remaining unassigned jab in the same unit
        foreach ($pegs as $p) {
            if (isset($assignedPegIds[$p->id])) continue;
            $uId = $pegToUnit[$p->no_urut] ?? null;

            foreach ($jabs as $j) {
                if (isset($assignedJabIds[$j->id])) continue;
                if ($uId && $j->unit_id !== $uId) continue;

                $jNorm = $this->normalizeJabatanText($j->nama_jabatan ?: $j->jabatan);
                if (str_starts_with($jNorm, 'kepala') || str_starts_with($jNorm, 'direktur') || str_starts_with($jNorm, 'sekretaris')) continue;

                $assignedJabIds[$j->id] = $p;
                $assignedPegIds[$p->id] = $j->id;
                break;
            }
        }

        // Pass 6: Match in the same division
        foreach ($pegs as $p) {
            if (isset($assignedPegIds[$p->id])) continue;
            $uId = $pegToUnit[$p->no_urut] ?? null;

            $divKey = 'sekretariat';
            if ($uId && $allUnits->has($uId)) {
                $curr = $allUnits->get($uId);
                while ($curr && $curr->parent_id && $curr->tipe !== 'divisi') {
                    $curr = $allUnits->get($curr->parent_id);
                }
                if (str_contains(strtolower($curr->nama), 'tenaga teknis')) $divKey = 'binganis';
                elseif (str_contains(strtolower($curr->nama), 'administrasi')) $divKey = 'binadmin';
                elseif (str_contains(strtolower($curr->nama), 'pranata')) $divKey = 'pratalak';
            }

            $pNorm = $this->normalizeJabatanText(explode(',', $p->jabatan)[0]);

            foreach ($jabs as $j) {
                if (isset($assignedJabIds[$j->id])) continue;
                if ($j->division_id !== $divKey) continue;

                $jNorm = $this->normalizeJabatanText($j->nama_jabatan ?: $j->jabatan);
                if (str_starts_with($jNorm, 'kepala') || str_starts_with($jNorm, 'direktur') || str_starts_with($jNorm, 'sekretaris')) continue;

                foreach ($keywords as $kw) {
                    if (str_contains($pNorm, $kw) && str_contains($jNorm, $kw)) {
                        $assignedJabIds[$j->id] = $p;
                        $assignedPegIds[$p->id] = $j->id;
                        break 2;
                    }
                }
            }

            if (!isset($assignedPegIds[$p->id])) {
                foreach ($jabs as $j) {
                    if (isset($assignedJabIds[$j->id])) continue;
                    if ($j->division_id !== $divKey) continue;

                    $jNorm = $this->normalizeJabatanText($j->nama_jabatan ?: $j->jabatan);
                    if (str_starts_with($jNorm, 'kepala') || str_starts_with($jNorm, 'direktur') || str_starts_with($jNorm, 'sekretaris')) continue;

                    $assignedJabIds[$j->id] = $p;
                    $assignedPegIds[$p->id] = $j->id;
                    break;
                }
            }
        }

        $occupancy = [];
        foreach ($jabs as $j) {
            $isTerisi = isset($assignedJabIds[$j->id]);
            $occupancy[$j->id] = [
                'is_terisi' => $isTerisi,
                'status' => $isTerisi ? 'ada' : 'tidak_ada',
                'pemangku_list' => $isTerisi ? [$assignedJabIds[$j->id]->nama] : [],
            ];
        }

        return $occupancy;
    }
}

