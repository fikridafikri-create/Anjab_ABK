<?php

namespace App\Http\Controllers;

use App\Http\Requests\UraianTugasRequest;
use App\Models\Jabatan;
use App\Models\Unit;
use App\Models\UraianTugas;
use App\Models\BahanKerja;
use App\Models\PerangkatKerja;
use App\Services\HierarkiJabatanResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UraianTugasController extends Controller
{
    /**
     * Tampilkan halaman Daftar Uraian Tugas Jabatan.
     */
    public function index(Request $request)
    {
        $tahunDefault = (int)config('uraian_tugas.tahun_default', 2026);

        // 1. Hitung Statistik Ringkasan Global (dari seluruh 254 jabatan aktif)
        $totalJabatan = Jabatan::whereNotNull('unit_id')->count();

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
            'belum_diisi' => $belumDiisiCount,
            'draft' => $draftCount,
            'lengkap' => $lengkapCount,
            'persentase_lengkap' => $persentaseLengkap,
        ];

        // 2. Query Daftar Jabatan
        $query = Jabatan::whereNotNull('unit_id');

        // Filter Pencarian (nama_jabatan, jabatan, kode_jabatan, division_name, bagian_nama)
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

        // Filter Unit Kerja (Bagian / Subdirektorat)
        if ($request->filled('unit_kerja') && $request->unit_kerja !== 'all') {
            $unitKerjaVal = trim($request->unit_kerja);
            $query->where(function ($q) use ($unitKerjaVal) {
                $q->where('bagian_nama', $unitKerjaVal)
                  ->orWhere('bagian_nama', 'like', "%{$unitKerjaVal}%");
            });
        }

        // Filter Kategori (Struktural, Fungsional)
        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $katVal = trim($request->kategori);
            if ($katVal === 'Pelaksana' || $katVal === 'Struktural') {
                $query->whereIn('kategori', ['Struktural', 'Pelaksana']);
            } else {
                $query->where('kategori', $katVal);
            }
        }

        // Filter Status Uraian Tugas (belum_diisi, draft, lengkap)
        if ($request->filled('status') && $request->status !== 'all') {
            $statusVal = strtolower(trim($request->status));
            if ($statusVal === 'belum_diisi') {
                $query->whereDoesntHave('uraianTugas');
            } elseif (in_array($statusVal, ['draft', 'lengkap'])) {
                $query->whereHas('uraianTugas', function ($q) use ($statusVal, $tahunDefault) {
                    $q->where('status', $statusVal)
                      ->where('tahun', $tahunDefault);
                });
            }
        }

        // 3. Mapping ID Unit untuk Pengurutan Satker Default
        // Urutan: Sekretariat Ditjen (1), Dit. Binganis (2), Dit. BinAdmin (3), Dit. Pratalak (4)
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

        // 4. Eager Loading & Paginasi (Zero N+1 Query)
        // Ambil data jabatan dengan relasi uraianTugas, tugasPokok, hasilKerja, bahanKerja, dan perangkatKerja
        $jabatans = $query
            ->with([
                'uraianTugas.tugasPokok',
                'uraianTugas.hasilKerja',
                'uraianTugas.bahanKerja',
                'uraianTugas.perangkatKerja',
            ])
            ->orderByRaw("{$satkerCaseSql} ASC")
            ->orderByRaw("CASE WHEN kategori = 'Struktural' THEN 1 WHEN kategori = 'Fungsional' THEN 2 ELSE 3 END ASC")
            ->orderBy('nama_jabatan', 'asc')
            ->paginate(25)
            ->withQueryString();

        // 5. Resolusi Nama Satker In-Memory (Zero N+1 Query)
        $allUnits = Unit::all()->keyBy('id');
        $unitToSatkerNama = [];

        foreach ($allUnits as $u) {
            $curr = $u;
            while ($curr && $curr->parent_id && $curr->tipe !== 'divisi') {
                $curr = $allUnits->get($curr->parent_id);
            }
            $unitToSatkerNama[$u->id] = $curr ? $curr->nama : 'Direktorat Jenderal Badan Peradilan Agama';
        }

        foreach ($jabatans as $jab) {
            $jab->resolved_satker_nama = $unitToSatkerNama[$jab->unit_id] ?? 'Direktorat Jenderal Badan Peradilan Agama';
        }

        $allJabatans = Jabatan::whereNotNull('unit_id')
            ->orderBy('nama_jabatan', 'asc')
            ->get(['id', 'nama_jabatan', 'kategori', 'kode_jabatan', 'unit_id', 'bagian_nama']);

        foreach ($allJabatans as $aj) {
            $aj->resolved_satker_nama = $unitToSatkerNama[$aj->unit_id] ?? 'Direktorat Jenderal Badan Peradilan Agama';
        }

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

        return view('modules.uraian_tugas.index', compact('jabatans', 'stats', 'tahunDefault', 'allJabatans', 'satkerUnitMap'));
    }

    /**
     * Halaman pratinjau cetak dokumen uraian tugas jabatan (Bagian 1 - 7).
     * Murni membaca data (read-only), tidak menulis apa pun ke basis data.
     */
    public function pratinjau(Jabatan $jabatan)
    {
        if (!$jabatan->unit_id) {
            abort(404, 'Jabatan tidak memiliki unit kerja yang valid.');
        }

        $tahunDefault = (int)config('uraian_tugas.tahun_default', 2026);

        $uraianTugas = UraianTugas::where('jabatan_id', $jabatan->id)
            ->where('tahun', $tahunDefault)
            ->with([
                'tugasPokok' => fn($q) => $q->orderBy('urutan', 'asc'),
                'hasilKerja' => fn($q) => $q->orderBy('urutan', 'asc'),
                'bahanKerja.tugasPokok' => fn($q) => $q->orderBy('urutan', 'asc'),
                'perangkatKerja.tugasPokok' => fn($q) => $q->orderBy('urutan', 'asc'),
            ])
            ->first();

        // Jika dokumen belum dibuat, arahkan ke form Isi
        if (!$uraianTugas) {
            return redirect()->route('uraian-tugas.edit', $jabatan->id)
                ->with('info', 'Dokumen belum dibuat.');
        }

        // Resolusi nama Satker
        $allUnits = Unit::all()->keyBy('id');
        $curr = $allUnits->get($jabatan->unit_id);
        while ($curr && $curr->parent_id && $curr->tipe !== 'divisi') {
            $curr = $allUnits->get($curr->parent_id);
        }
        $satkerNama = $curr ? $curr->nama : 'Direktorat Jenderal Badan Peradilan Agama';
        $kamus = config('uraian_tugas.kamus', []);

        return view('modules.uraian_tugas.pratinjau', compact('jabatan', 'uraianTugas', 'satkerNama', 'tahunDefault', 'kamus'));
    }

    /**
     * Ambil data hierarki organisasi (Bagian 3) untuk sebuah jabatan via JSON.
     * Dipakai untuk tombol "Isi ulang dari struktur organisasi".
     */
    public function hierarki(Jabatan $jabatan, HierarkiJabatanResolver $resolver)
    {
        if (!$jabatan->unit_id) {
            abort(404, 'Jabatan tidak memiliki unit kerja yang valid.');
        }

        return response()->json($resolver->resolve($jabatan));
    }

    /**
     * Halaman form input & pengubahan bertahap (4 tab) uraian tugas jabatan.
     * Tidak menulis apa pun ke basis data saat GET.
     */
    public function edit(Jabatan $jabatan, HierarkiJabatanResolver $resolver)
    {
        // Hanya jabatan dengan unit_id terisi yang bisa dibuka
        if (!$jabatan->unit_id) {
            abort(404, 'Jabatan tidak memiliki unit kerja yang valid.');
        }

        $tahunDefault = (int)config('uraian_tugas.tahun_default', 2026);

        $uraianTugas = UraianTugas::where('jabatan_id', $jabatan->id)
            ->where('tahun', $tahunDefault)
            ->with([
                'tugasPokok' => fn($q) => $q->orderBy('urutan', 'asc'),
                'hasilKerja' => fn($q) => $q->orderBy('urutan', 'asc'),
                'bahanKerja.tugasPokok' => fn($q) => $q->orderBy('urutan', 'asc'),
                'perangkatKerja.tugasPokok' => fn($q) => $q->orderBy('urutan', 'asc'),
            ])
            ->first();

        // Resolusi nama Satker jabatan
        $allUnits = Unit::all()->keyBy('id');
        $curr = $allUnits->get($jabatan->unit_id);
        while ($curr && $curr->parent_id && $curr->tipe !== 'divisi') {
            $curr = $allUnits->get($curr->parent_id);
        }
        $satkerNama = $curr ? $curr->nama : 'Direktorat Jenderal Badan Peradilan Agama';

        $indonesianMonths = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        $defaultBulanTahun = $indonesianMonths[(int)date('n')] . ' ' . date('Y');

        // Jika dokumen belum ada, inisialisasi di memori TANPA menyimpan ke database
        $isNewDocument = false;
        if (!$uraianTugas) {
            $isNewDocument = true;
            $hierarkiAwal = $resolver->resolve($jabatan);

            $uraianTugas = new UraianTugas([
                'jabatan_id' => $jabatan->id,
                'tahun' => $tahunDefault,
                'status' => 'draft',
                'kode_jabatan' => $jabatan->kode_jabatan ?? null,
                'jpt_utama' => $hierarkiAwal['jpt_utama'],
                'jpt_madya' => $hierarkiAwal['jpt_madya'],
                'jpt_pratama' => $hierarkiAwal['jpt_pratama'],
                'administrator' => $hierarkiAwal['administrator'],
                'pengawas' => $hierarkiAwal['pengawas'],
                'pelaksana' => $hierarkiAwal['pelaksana'],
                'fungsional' => $hierarkiAwal['fungsional'],
                'ikhtisar' => '',
                'pendidikan_formal' => '',
                'pendidikan_pelatihan' => [],
                'pengalaman_kerja' => [],
                'waktu_efektif' => (float)config('uraian_tugas.waktu_efektif_default', 1300),
                'korelasi_jabatan' => config('uraian_tugas.template.korelasi_jabatan', []),
                'lingkungan_kerja' => config('uraian_tugas.template.lingkungan_kerja', []),
                'risiko_bahaya' => config('uraian_tugas.template.risiko_bahaya', []),
                'keterampilan_kerja' => config('uraian_tugas.template.syarat_jabatan.keterampilan_kerja', 'Keterampilan mengoperasikan komputer dan menganalisis data kepegawaian'),
                'bakat_kerja' => config('uraian_tugas.template.syarat_jabatan.bakat', []),
                'temperamen_kerja' => config('uraian_tugas.template.syarat_jabatan.temperamen', []),
                'minat_kerja' => config('uraian_tugas.template.syarat_jabatan.minat', []),
                'upaya_fisik' => config('uraian_tugas.template.syarat_jabatan.upaya_fisik', ''),
                'kondisi_fisik' => config('uraian_tugas.template.syarat_jabatan.kondisi_fisik', []),
                'fungsi_data' => config('uraian_tugas.template.syarat_jabatan.fungsi_data', []),
                'fungsi_orang' => config('uraian_tugas.template.syarat_jabatan.fungsi_orang', []),
                'prestasi_kerja' => config('uraian_tugas.template.prestasi_kerja', 'Baik/sangat baik.'),
                'kelas_jabatan' => ($jabatan->kls > 0 ? (int)$jabatan->kls : null),
                'penutup_tempat' => config('uraian_tugas.template.penutup.tempat', 'Jakarta'),
                'penutup_bulan_tahun' => $defaultBulanTahun,
                'penandatangan_jabatan' => config('uraian_tugas.template.penutup.jabatan', 'Sekretaris'),
                'penandatangan_nama' => config('uraian_tugas.template.penutup.nama', 'Arief Hidayat'),
                'penandatangan_nip' => '',
            ]);
        }

        // 1. Data Awal Diklat (Pendidikan & Pelatihan)
        $initialDiklat = $uraianTugas->pendidikan_pelatihan ?? [];
        if (empty($initialDiklat)) {
            $initialDiklat = [''];
        }

        // 2. Data Awal Pengalaman Kerja
        $initialPengalaman = $uraianTugas->pengalaman_kerja ?? [];
        if (empty($initialPengalaman)) {
            $initialPengalaman = [''];
        }

        // 3. Data Awal Tugas Pokok (Bagian 6)
        $initialTugasPokok = [];
        $tugasIdToClientKey = [];
        if ($uraianTugas->relationLoaded('tugasPokok') && $uraianTugas->tugasPokok->isNotEmpty()) {
            foreach ($uraianTugas->tugasPokok as $idx => $tp) {
                // Keputusan A: Jika satuan_hasil kosong dan hasil_kerja terisi, prefill satuan dari hasil_kerja
                $satuanVal = $tp->satuan_hasil;
                if (empty($satuanVal) && !empty($tp->hasil_kerja)) {
                    $satuanVal = $tp->hasil_kerja;
                }

                // Keputusan C: kolom angka di form tampil kosong dengan placeholder "0" bila nilainya 0
                $jmlVal = (float)$tp->jumlah_hasil > 0 ? (float)$tp->jumlah_hasil : '';
                $waktuVal = (float)$tp->waktu_jam > 0 ? (float)$tp->waktu_jam : '';
                $clientKey = (string)$tp->id;
                $tugasIdToClientKey[$tp->id] = $clientKey;

                $initialTugasPokok[] = [
                    'id' => $tp->id,
                    'client_key' => $clientKey,
                    'kelompok' => $tp->kelompok ?? '',
                    'uraian' => $tp->uraian ?? '',
                    'satuan_hasil' => $satuanVal ?? '',
                    'jumlah_hasil' => $jmlVal,
                    'waktu_jam' => $waktuVal,
                ];
            }
        } else {
            $initialTugasPokok = [
                [
                    'id' => null,
                    'client_key' => 'tmp-1',
                    'kelompok' => '',
                    'uraian' => '',
                    'satuan_hasil' => '',
                    'jumlah_hasil' => '',
                    'waktu_jam' => '',
                ]
            ];
        }

        // 4. Data Awal Hasil Kerja (Bagian 7)
        $initialHasilKerja = [];
        if ($uraianTugas->relationLoaded('hasilKerja') && $uraianTugas->hasilKerja->isNotEmpty()) {
            foreach ($uraianTugas->hasilKerja as $hk) {
                $initialHasilKerja[] = [
                    'id' => $hk->id,
                    'hasil_kerja' => $hk->hasil_kerja ?? '',
                    'satuan_hasil' => $hk->satuan_hasil ?? '',
                ];
            }
        } else {
            $initialHasilKerja = [
                [
                    'id' => null,
                    'hasil_kerja' => '',
                    'satuan_hasil' => '',
                ]
            ];
        }

        // 5. Data Awal Bahan Kerja (Bagian 8 - Ketik Manual)
        $initialBahanKerja = [];
        if ($uraianTugas->relationLoaded('bahanKerja') && $uraianTugas->bahanKerja->isNotEmpty()) {
            foreach ($uraianTugas->bahanKerja as $bk) {
                $penggunaanText = $bk->penggunaan ?? '';
                if ($penggunaanText === '') {
                    if ((bool)$bk->semua_tugas) {
                        $penggunaanText = 'Seluruh butir kegiatan dalam uraian tugas';
                    } elseif ($bk->tugasPokok && $bk->tugasPokok->isNotEmpty()) {
                        $penggunaanText = $bk->tugasPokok->pluck('uraian')->filter()->implode("\n");
                    }
                }
                $initialBahanKerja[] = [
                    'id' => $bk->id,
                    'nama' => $bk->nama ?? '',
                    'penggunaan' => $penggunaanText,
                ];
            }
        } else {
            $initialBahanKerja = [
                [
                    'id' => null,
                    'nama' => '',
                    'penggunaan' => '',
                ]
            ];
        }

        // 6. Data Awal Perangkat Kerja (Bagian 9 - Ketik Manual)
        $initialPerangkatKerja = [];
        if ($uraianTugas->relationLoaded('perangkatKerja') && $uraianTugas->perangkatKerja->isNotEmpty()) {
            foreach ($uraianTugas->perangkatKerja as $pk) {
                $penggunaanText = $pk->penggunaan ?? '';
                if ($penggunaanText === '') {
                    if ((bool)$pk->semua_tugas) {
                        $penggunaanText = 'Seluruh butir kegiatan dalam uraian tugas';
                    } elseif ($pk->tugasPokok && $pk->tugasPokok->isNotEmpty()) {
                        $penggunaanText = $pk->tugasPokok->pluck('uraian')->filter()->implode("\n");
                    }
                }
                $initialPerangkatKerja[] = [
                    'id' => $pk->id,
                    'nama' => $pk->nama ?? '',
                    'penggunaan' => $penggunaanText,
                ];
            }
        } else {
            $initialPerangkatKerja = [
                [
                    'id' => null,
                    'nama' => '',
                    'penggunaan' => '',
                ]
            ];
        }

        // 7. Data Awal Tanggung Jawab (Bagian 10) & Wewenang (Bagian 11)
        $initialTanggungJawab = $uraianTugas->tanggung_jawab ?? [];
        if (empty($initialTanggungJawab)) {
            $initialTanggungJawab = [''];
        }

        $initialWewenang = $uraianTugas->wewenang ?? [];
        if (empty($initialWewenang)) {
            $initialWewenang = [''];
        }

        // 8. Pemulihan input dari old() jika terjadi kegagalan validasi
        if (old('tugas') !== null && is_array(old('tugas'))) {
            $initialTugasPokok = [];
            $oldIds = old('tugas_id', []);
            $oldClientKeys = old('tugas_client_key', []);
            $oldKelompoks = old('kelompok', []);
            $oldUraians = old('tugas', []);
            $oldSatuans = old('satuan_hasil', []);
            $oldJmls = old('jumlah_hasil', []);
            $oldWaktus = old('waktu_jam', []);

            foreach ($oldUraians as $idx => $tText) {
                $rowId = isset($oldIds[$idx]) && is_numeric($oldIds[$idx]) ? (int)$oldIds[$idx] : null;
                $cKey = $oldClientKeys[$idx] ?? ($rowId ? (string)$rowId : "tmp-" . ($idx + 1));
                $initialTugasPokok[] = [
                    'id' => $rowId,
                    'client_key' => $cKey,
                    'kelompok' => $oldKelompoks[$idx] ?? '',
                    'uraian' => $tText ?? '',
                    'satuan_hasil' => $oldSatuans[$idx] ?? '',
                    'jumlah_hasil' => $oldJmls[$idx] ?? '',
                    'waktu_jam' => $oldWaktus[$idx] ?? '',
                ];
            }
        }

        if (old('hasil_kerja_text') !== null && is_array(old('hasil_kerja_text'))) {
            $initialHasilKerja = [];
            $oldHkIds = old('hasil_kerja_id', []);
            $oldHkTexts = old('hasil_kerja_text', []);
            $oldHkSatuans = old('satuan_hasil_kerja', []);

            foreach ($oldHkTexts as $idx => $hkText) {
                $initialHasilKerja[] = [
                    'id' => isset($oldHkIds[$idx]) && is_numeric($oldHkIds[$idx]) ? (int)$oldHkIds[$idx] : null,
                    'hasil_kerja' => $hkText ?? '',
                    'satuan_hasil' => $oldHkSatuans[$idx] ?? '',
                ];
            }
        }

        if (old('bahan') !== null && is_array(old('bahan'))) {
            $initialBahanKerja = [];
            foreach (old('bahan') as $b) {
                $initialBahanKerja[] = [
                    'id' => isset($b['id']) && is_numeric($b['id']) ? (int)$b['id'] : null,
                    'nama' => $b['nama'] ?? '',
                    'penggunaan' => $b['penggunaan'] ?? '',
                ];
            }
            if (empty($initialBahanKerja)) {
                $initialBahanKerja = [['id' => null, 'nama' => '', 'penggunaan' => '']];
            }
        }

        if (old('perangkat') !== null && is_array(old('perangkat'))) {
            $initialPerangkatKerja = [];
            foreach (old('perangkat') as $p) {
                $initialPerangkatKerja[] = [
                    'id' => isset($p['id']) && is_numeric($p['id']) ? (int)$p['id'] : null,
                    'nama' => $p['nama'] ?? '',
                    'penggunaan' => $p['penggunaan'] ?? '',
                ];
            }
            if (empty($initialPerangkatKerja)) {
                $initialPerangkatKerja = [['id' => null, 'nama' => '', 'penggunaan' => '']];
            }
        }

        if (old('tanggung_jawab') !== null && is_array(old('tanggung_jawab'))) {
            $initialTanggungJawab = old('tanggung_jawab');
            if (empty($initialTanggungJawab)) {
                $initialTanggungJawab = [''];
            }
        }

        if (old('wewenang') !== null && is_array(old('wewenang'))) {
            $initialWewenang = old('wewenang');
            if (empty($initialWewenang)) {
                $initialWewenang = [''];
            }
        }

        if (old('pendidikan_pelatihan') !== null && is_array(old('pendidikan_pelatihan'))) {
            $initialDiklat = old('pendidikan_pelatihan');
            if (empty($initialDiklat)) {
                $initialDiklat = [''];
            }
        }

        if (old('pengalaman_kerja') !== null && is_array(old('pengalaman_kerja'))) {
            $initialPengalaman = old('pengalaman_kerja');
            if (empty($initialPengalaman)) {
                $initialPengalaman = [''];
            }
        }

        // 9. Data Awal Bagian 12: Korelasi Jabatan (Tab 7)
        $initialKorelasi = $uraianTugas->korelasi_jabatan ?? [];
        if (old('korelasi_json') !== null) {
            $dec = json_decode(old('korelasi_json'), true);
            if (is_array($dec)) $initialKorelasi = $dec;
        }

        // 10. Data Awal Bagian 13: Kondisi Lingkungan Kerja (Tab 7)
        $baseLingkungan = [
            'tempat_kerja' => '',
            'suhu' => '',
            'udara' => '',
            'keadaan_ruangan' => '',
            'letak' => '',
            'penerangan' => '',
            'suara' => '',
            'keadaan_tempat_kerja' => '',
            'getaran' => '',
        ];
        $initialLingkungan = array_merge($baseLingkungan, (array)($uraianTugas->lingkungan_kerja ?? []));
        if (old('lingkungan_json') !== null) {
            $dec = json_decode(old('lingkungan_json'), true);
            if (is_array($dec)) $initialLingkungan = array_merge($baseLingkungan, $dec);
        }

        // 11. Data Awal Bagian 14: Risiko Bahaya (Tab 7)
        $initialRisiko = $uraianTugas->risiko_bahaya ?? [];
        if (old('risiko_json') !== null) {
            $dec = json_decode(old('risiko_json'), true);
            if (is_array($dec)) $initialRisiko = $dec;
        }

        // 12. Data Awal Bagian 15: Syarat Jabatan Lain (Tab 8)
        $baseKondisiFisik = [
            'jenis_kelamin' => '',
            'umur' => '',
            'tinggi_badan' => '',
            'berat_badan' => '',
            'postur_badan' => '',
            'penampilan' => '',
        ];
        $initialKondisiFisik = array_merge($baseKondisiFisik, (array)($uraianTugas->kondisi_fisik ?? []));

        $initialSyarat = [
            'keterampilan_kerja' => $uraianTugas->keterampilan_kerja ?? '',
            'bakat' => (array)($uraianTugas->bakat_kerja ?? []),
            'temperamen' => (array)($uraianTugas->temperamen_kerja ?? []),
            'minat' => (array)($uraianTugas->minat_kerja ?? []),
            'upaya_fisik' => $uraianTugas->upaya_fisik ?? '',
            'kondisi_fisik' => $initialKondisiFisik,
            'fungsi_data' => (array)($uraianTugas->fungsi_data ?? []),
            'fungsi_orang' => (array)($uraianTugas->fungsi_orang ?? []),
        ];

        if (old('syarat_json') !== null) {
            $dec = json_decode(old('syarat_json'), true);
            if (is_array($dec)) {
                $initialSyarat['keterampilan_kerja'] = $dec['keterampilan_kerja'] ?? $initialSyarat['keterampilan_kerja'];
                $initialSyarat['upaya_fisik'] = $dec['upaya_fisik'] ?? $initialSyarat['upaya_fisik'];
                $initialSyarat['bakat'] = (array)($dec['bakat'] ?? $initialSyarat['bakat']);
                $initialSyarat['temperamen'] = (array)($dec['temperamen'] ?? $initialSyarat['temperamen']);
                $initialSyarat['minat'] = (array)($dec['minat'] ?? $initialSyarat['minat']);
                $initialSyarat['fungsi_data'] = (array)($dec['fungsi_data'] ?? $initialSyarat['fungsi_data']);
                $initialSyarat['fungsi_orang'] = (array)($dec['fungsi_orang'] ?? $initialSyarat['fungsi_orang']);
                if (isset($dec['kondisi_fisik']) && is_array($dec['kondisi_fisik'])) {
                    $initialSyarat['kondisi_fisik'] = array_merge($baseKondisiFisik, $dec['kondisi_fisik']);
                }
            }
        }

        // 13. Data Awal Bagian 16, 17, dan Penutup (Tab 9)
        $initialPrestasi = old('prestasi_kerja', $uraianTugas->prestasi_kerja ?? '');

        $initialKelasJabatan = '';
        if ($uraianTugas->kelas_jabatan !== null && $uraianTugas->kelas_jabatan > 0) {
            $initialKelasJabatan = (string)$uraianTugas->kelas_jabatan;
        } elseif ($jabatan->kls > 0) {
            $initialKelasJabatan = (string)$jabatan->kls;
        }
        $initialKelasJabatan = old('kelas_jabatan', $initialKelasJabatan);

        $initialPenutup = [
            'tempat' => old('penutup_tempat', $uraianTugas->penutup_tempat ?? ''),
            'bulan_tahun' => old('penutup_bulan_tahun', $uraianTugas->penutup_bulan_tahun ?? ''),
            'jabatan' => old('penandatangan_jabatan', $uraianTugas->penandatangan_jabatan ?? ''),
            'nama' => old('penandatangan_nama', $uraianTugas->penandatangan_nama ?? ''),
            'nip' => old('penandatangan_nip', $uraianTugas->penandatangan_nip ?? ''),
        ];

        // Kamus kode & konfigurasi template standar
        $kamus = config('uraian_tugas.kamus', []);
        $templateDefaults = config('uraian_tugas.template', []);
        $templateDefaults['penutup']['bulan_tahun'] = $defaultBulanTahun;

        // Tentukan penghitung awal tmp-N (tertinggi dari initial/old + 1)
        $maxTmpNum = 0;
        foreach ($initialTugasPokok as $t) {
            $ck = $t['client_key'] ?? '';
            if (preg_match('/^tmp-(\d+)$/', (string)$ck, $m)) {
                $n = (int)$m[1];
                if ($n > $maxTmpNum) $maxTmpNum = $n;
            }
        }
        $initialNextTmpId = $maxTmpNum + 1;

        // Kunci optimistis ringan: bawa timestamp updated_at saat dibuka
        $updatedAtCheck = $uraianTugas->exists ? (string)$uraianTugas->updated_at : '';

        // Penanda kelengkapan dokumen lama
        $bagianLainBelumDiisi = $uraianTugas->exists ? $uraianTugas->bagian_lain_belum_diisi : false;
        $bagianLainBelumDiisiLabel = $uraianTugas->exists ? $uraianTugas->bagian_lain_belum_diisi_label : null;
        $jumlahWaktuBelumDiisi = $uraianTugas->exists ? $uraianTugas->semua_angka_nol : false;

        return view('modules.uraian_tugas.form', [
            'title' => 'Form Uraian Tugas - ' . $jabatan->nama_jabatan,
            'jabatan' => $jabatan,
            'satkerNama' => $satkerNama,
            'uraianTugas' => $uraianTugas,
            'isNewDocument' => $isNewDocument,
            'initialDiklat' => $initialDiklat,
            'initialPengalaman' => $initialPengalaman,
            'initialTugasPokok' => $initialTugasPokok,
            'initialHasilKerja' => $initialHasilKerja,
            'initialBahanKerja' => $initialBahanKerja,
            'initialPerangkatKerja' => $initialPerangkatKerja,
            'initialTanggungJawab' => $initialTanggungJawab,
            'initialWewenang' => $initialWewenang,
            'initialKorelasi' => $initialKorelasi,
            'initialLingkungan' => $initialLingkungan,
            'initialRisiko' => $initialRisiko,
            'initialSyarat' => $initialSyarat,
            'initialPrestasi' => $initialPrestasi,
            'initialKelasJabatan' => $initialKelasJabatan,
            'initialPenutup' => $initialPenutup,
            'kamus' => $kamus,
            'templateDefaults' => $templateDefaults,
            'initialNextTmpId' => $initialNextTmpId,
            'updatedAtCheck' => $updatedAtCheck,
            'bagianLainBelumDiisi' => $bagianLainBelumDiisi,
            'bagianLainBelumDiisiLabel' => $bagianLainBelumDiisiLabel,
            'jumlahWaktuBelumDiisi' => $jumlahWaktuBelumDiisi,
            'tahun' => $tahunDefault,
        ]);
    }

    /**
     * Simpan data uraian tugas bertahap (header, tugas pokok, hasil kerja, bahan kerja, perangkat kerja).
     * Disimpan dalam 1 DB::transaction secara atomik berdasarkan ID baris.
     */
    public function update(UraianTugasRequest $request, Jabatan $jabatan)
    {
        // Hanya jabatan dengan unit_id terisi yang bisa disimpan
        if (!$jabatan->unit_id) {
            abort(404, 'Jabatan tidak memiliki unit kerja yang valid.');
        }

        // Batas input PHP: cegah penyimpanan jika form_end terpotong
        if (!$request->has('form_end')) {
            throw ValidationException::withMessages([
                'form_end' => 'Data formulir terpotong karena terlalu besar, simpan dibatalkan.'
            ]);
        }

        $tahunDefault = (int)config('uraian_tugas.tahun_default', 2026);

        // Kunci optimistis: cegah menimpa jika dokumen telah diubah sesi lain
        $existing = UraianTugas::where('jabatan_id', $jabatan->id)
            ->where('tahun', $tahunDefault)
            ->first();

        if ($existing && $request->filled('updated_at_check')) {
            if ((string)$existing->updated_at !== $request->input('updated_at_check')) {
                throw ValidationException::withMessages([
                    'optimistic_lock' => 'Dokumen telah diperbarui oleh pengguna lain saat Anda sedang menyunting. Silakan muat ulang halaman terlebih dahulu.'
                ]);
            }
        }

        DB::transaction(function () use ($request, $jabatan, $tahunDefault) {
            // 1. Dokumen Header (firstOrCreate untuk jabatan_id + tahun)
            $uraianTugas = UraianTugas::firstOrCreate(
                [
                    'jabatan_id' => $jabatan->id,
                    'tahun' => $tahunDefault,
                ],
                [
                    'status' => $request->input('status', 'draft'),
                    'waktu_efektif' => (float)$request->input('waktu_efektif', 1300),
                    'created_by' => auth()->id(),
                ]
            );

            // Update atribut header
            $uraianTugas->status = $request->input('status', 'draft');
            $uraianTugas->updated_by = auth()->id();
            $rawKode = $request->input('kode_jabatan');
            $cleanKode = ($rawKode !== null && trim($rawKode) !== '' && trim($rawKode) !== '-') 
                ? trim($rawKode) 
                : null;
            $uraianTugas->kode_jabatan = $cleanKode;

            // Sinkronkan ke model Jabatan master agar kode jabatan terbarui di seluruh sistem
            $jabatan->kode_jabatan = $cleanKode;
            $jabatan->save();
            $uraianTugas->jpt_utama = $request->input('jpt_utama', '-');
            $uraianTugas->jpt_madya = $request->input('jpt_madya', 'Direktur Jenderal Badilag MA-RI');
            $uraianTugas->jpt_pratama = $request->input('jpt_pratama', '-');
            $uraianTugas->administrator = $request->input('administrator', '-');
            $uraianTugas->pengawas = $request->input('pengawas', '-');
            $uraianTugas->pelaksana = $request->input('pelaksana', '-');
            $uraianTugas->fungsional = $request->input('fungsional', '-');
            $uraianTugas->ikhtisar = $request->input('ikhtisar');
            $uraianTugas->pendidikan_formal = $request->input('pendidikan_formal');
            $uraianTugas->pendidikan_pelatihan = $request->input('pendidikan_pelatihan', []);
            $uraianTugas->pengalaman_kerja = $request->input('pengalaman_kerja', []);
            $uraianTugas->waktu_efektif = (float)$request->input('waktu_efektif', 1300);

            // Tanggung Jawab & Wewenang: daftar string di-trim, empty filtered, array_values, atau null jika kosong
            $tjList = $request->input('tanggung_jawab', []);
            if (empty($tjList) && $request->filled('tanggung_jawab_json')) {
                $decoded = json_decode($request->input('tanggung_jawab_json'), true);
                if (is_array($decoded)) $tjList = $decoded;
            }
            if (is_array($tjList)) {
                $cleanTj = array_values(array_filter(array_map('trim', $tjList), fn($s) => $s !== ''));
                $uraianTugas->tanggung_jawab = !empty($cleanTj) ? $cleanTj : null;
            } else {
                $uraianTugas->tanggung_jawab = null;
            }

            $wwList = $request->input('wewenang', []);
            if (empty($wwList) && $request->filled('wewenang_json')) {
                $decoded = json_decode($request->input('wewenang_json'), true);
                if (is_array($decoded)) $wwList = $decoded;
            }
            if (is_array($wwList)) {
                $cleanWw = array_values(array_filter(array_map('trim', $wwList), fn($s) => $s !== ''));
                $uraianTugas->wewenang = !empty($cleanWw) ? $cleanWw : null;
            } else {
                $uraianTugas->wewenang = null;
            }

            // 7. Korelasi Jabatan (Bagian 12)
            $korelasi = $request->input('korelasi_jabatan');
            if (empty($korelasi) && $request->filled('korelasi_json')) {
                $decoded = json_decode($request->input('korelasi_json'), true);
                if (is_array($decoded)) $korelasi = $decoded;
            }
            if (is_array($korelasi)) {
                $cleanKorelasi = [];
                foreach ($korelasi as $k) {
                    if (is_array($k)) {
                        $jbt = trim($k['jabatan'] ?? '');
                        $uk = trim($k['unit_kerja'] ?? '');
                        $dh = trim($k['dalam_hal'] ?? '');
                        if ($jbt !== '' || $uk !== '' || $dh !== '') {
                            $cleanKorelasi[] = [
                                'jabatan' => $jbt,
                                'unit_kerja' => $uk,
                                'dalam_hal' => $dh,
                            ];
                        }
                    }
                }
                $uraianTugas->korelasi_jabatan = !empty($cleanKorelasi) ? array_values($cleanKorelasi) : null;
            } else {
                $uraianTugas->korelasi_jabatan = null;
            }

            // 8. Kondisi Lingkungan Kerja (Bagian 13)
            $lingkungan = $request->input('lingkungan_kerja');
            if (empty($lingkungan) && $request->filled('lingkungan_json')) {
                $decoded = json_decode($request->input('lingkungan_json'), true);
                if (is_array($decoded)) $lingkungan = $decoded;
            }
            if (is_array($lingkungan)) {
                $cleanLing = [];
                $hasNonEmptyLing = false;
                foreach ($lingkungan as $k => $v) {
                    $val = trim((string)$v);
                    $cleanLing[trim((string)$k)] = $val;
                    if ($val !== '') $hasNonEmptyLing = true;
                }
                $uraianTugas->lingkungan_kerja = $hasNonEmptyLing ? $cleanLing : null;
            } else {
                $uraianTugas->lingkungan_kerja = null;
            }

            // 9. Risiko Bahaya (Bagian 14)
            $risiko = $request->input('risiko_bahaya');
            if (empty($risiko) && $request->filled('risiko_json')) {
                $decoded = json_decode($request->input('risiko_json'), true);
                if (is_array($decoded)) $risiko = $decoded;
            }
            if (is_array($risiko)) {
                $cleanRisiko = [];
                foreach ($risiko as $r) {
                    if (is_array($r)) {
                        $bh = trim($r['bahaya'] ?? '');
                        $py = trim($r['penyebab'] ?? '');
                        if ($bh !== '' || $py !== '') {
                            $cleanRisiko[] = [
                                'bahaya' => $bh,
                                'penyebab' => $py,
                            ];
                        }
                    }
                }
                $uraianTugas->risiko_bahaya = !empty($cleanRisiko) ? array_values($cleanRisiko) : null;
            } else {
                $uraianTugas->risiko_bahaya = null;
            }

            // 10. Syarat Jabatan Lain (Bagian 15)
            $uraianTugas->keterampilan_kerja = $request->filled('keterampilan_kerja') 
                ? trim((string)$request->input('keterampilan_kerja')) 
                : null;
            $uraianTugas->upaya_fisik = $request->filled('upaya_fisik') 
                ? trim((string)$request->input('upaya_fisik')) 
                : null;

            $bakat = $request->input('bakat_kerja');
            if (is_array($bakat)) {
                $cleanBakat = array_values(array_filter(array_map('trim', $bakat), fn($x) => $x !== ''));
                $uraianTugas->bakat_kerja = !empty($cleanBakat) ? $cleanBakat : null;
            } else {
                $uraianTugas->bakat_kerja = null;
            }

            $temperamen = $request->input('temperamen_kerja');
            if (is_array($temperamen)) {
                $cleanTemp = array_values(array_filter(array_map('trim', $temperamen), fn($x) => $x !== ''));
                $uraianTugas->temperamen_kerja = !empty($cleanTemp) ? $cleanTemp : null;
            } else {
                $uraianTugas->temperamen_kerja = null;
            }

            $minat = $request->input('minat_kerja');
            if (is_array($minat)) {
                $cleanMinat = array_values(array_filter(array_map('trim', $minat), fn($x) => $x !== ''));
                $uraianTugas->minat_kerja = !empty($cleanMinat) ? $cleanMinat : null;
            } else {
                $uraianTugas->minat_kerja = null;
            }

            $kondisiFisik = $request->input('kondisi_fisik');
            if (is_array($kondisiFisik)) {
                $cleanKf = [];
                $hasNonEmptyKf = false;
                foreach ($kondisiFisik as $k => $v) {
                    $val = trim((string)$v);
                    $cleanKf[trim((string)$k)] = $val;
                    if ($val !== '') $hasNonEmptyKf = true;
                }
                $uraianTugas->kondisi_fisik = $hasNonEmptyKf ? $cleanKf : null;
            } else {
                $uraianTugas->kondisi_fisik = null;
            }

            $fungsiData = $request->input('fungsi_data');
            if (is_array($fungsiData)) {
                $cleanFd = array_values(array_filter(array_map('trim', $fungsiData), fn($x) => $x !== ''));
                $uraianTugas->fungsi_data = !empty($cleanFd) ? $cleanFd : null;
            } else {
                $uraianTugas->fungsi_data = null;
            }

            $fungsiOrang = $request->input('fungsi_orang');
            if (is_array($fungsiOrang)) {
                $cleanFo = array_values(array_filter(array_map('trim', $fungsiOrang), fn($x) => $x !== ''));
                $uraianTugas->fungsi_orang = !empty($cleanFo) ? $cleanFo : null;
            } else {
                $uraianTugas->fungsi_orang = null;
            }

            // 11. Prestasi Kerja & Kelas Jabatan (Bagian 16 & 17)
            $uraianTugas->prestasi_kerja = $request->filled('prestasi_kerja') 
                ? trim((string)$request->input('prestasi_kerja')) 
                : null;
            $uraianTugas->kelas_jabatan = ($request->filled('kelas_jabatan') && is_numeric($request->input('kelas_jabatan'))) 
                ? (int)$request->input('kelas_jabatan') 
                : null;

            // 12. Penutup & Tanda Tangan
            $uraianTugas->penutup_tempat = $request->filled('penutup_tempat') 
                ? trim((string)$request->input('penutup_tempat')) 
                : null;
            $uraianTugas->penutup_bulan_tahun = $request->filled('penutup_bulan_tahun') 
                ? trim((string)$request->input('penutup_bulan_tahun')) 
                : null;
            $uraianTugas->penandatangan_jabatan = $request->filled('penandatangan_jabatan') 
                ? trim((string)$request->input('penandatangan_jabatan')) 
                : null;
            $uraianTugas->penandatangan_nama = $request->filled('penandatangan_nama') 
                ? trim((string)$request->input('penandatangan_nama')) 
                : null;
            $uraianTugas->penandatangan_nip = $request->filled('penandatangan_nip') 
                ? trim((string)$request->input('penandatangan_nip')) 
                : null;

            $uraianTugas->save();

            // 2. Simpan Tugas Pokok (Berdasarkan ID baris) & Bangun Kamus Kunci
            $tugasIds = $request->input('tugas_id', []);
            $tugasClientKeys = $request->input('tugas_client_key', []);
            $tugasTexts = $request->input('tugas', []);
            $satuanList = $request->input('satuan_hasil', []);
            $jmlList = $request->input('jumlah_hasil', []);
            $waktuList = $request->input('waktu_jam', []);
            $kelompokList = $request->input('kelompok', []);

            $submittedValidTpIds = [];
            $existingTpRows = $uraianTugas->tugasPokok()->get()->keyBy('id');
            $keyToActualIdMap = [];
            $discardedEmptyKeys = [];

            $urutanTp = 1;
            foreach ($tugasTexts as $idx => $tugasText) {
                $tugasText = trim((string)$tugasText);
                $satuan = isset($satuanList[$idx]) ? trim((string)$satuanList[$idx]) : '';
                $rowId = isset($tugasIds[$idx]) && is_numeric($tugasIds[$idx]) ? (int)$tugasIds[$idx] : null;
                $cKey = isset($tugasClientKeys[$idx]) ? trim((string)$tugasClientKeys[$idx]) : ($rowId ? (string)$rowId : "tmp-" . ($idx + 1));
                $existingRow = ($rowId && $existingTpRows->has($rowId)) ? $existingTpRows->get($rowId) : null;

                $jml = isset($jmlList[$idx]) && is_numeric($jmlList[$idx]) && (float)$jmlList[$idx] > 0 
                    ? (float)$jmlList[$idx] 
                    : ($existingRow ? (float)$existingRow->jumlah_hasil : 0.0);
                $waktu = isset($waktuList[$idx]) && is_numeric($waktuList[$idx]) && (float)$waktuList[$idx] > 0 
                    ? (float)$waktuList[$idx] 
                    : ($existingRow ? (float)$existingRow->waktu_jam : 0.0);
                $kelompok = isset($kelompokList[$idx]) ? trim((string)$kelompokList[$idx]) : null;

                // Jika baris kosong sama sekali dan tidak disimpan
                $isEmptyRow = ($tugasText === '' && $satuan === '' && $jml <= 0 && $waktu <= 0 && $kelompok === null);
                if ($isEmptyRow) {
                    $discardedEmptyKeys[$cKey] = true;
                    if ($rowId) $discardedEmptyKeys[(string)$rowId] = true;
                    continue;
                }

                $tpPayload = [
                    'urutan' => $urutanTp++,
                    'kelompok' => $kelompok ?: null,
                    'uraian' => $tugasText,
                    'satuan_hasil' => $satuan ?: null,
                    'jumlah_hasil' => $jml,
                    'waktu_jam' => $waktu,
                ];

                if ($rowId) {
                    if (!$existingTpRows->has($rowId)) {
                        throw ValidationException::withMessages([
                            'tugas' => "Tugas pokok dengan ID {$rowId} bukan milik dokumen ini."
                        ]);
                    }
                    $existingTpRows->get($rowId)->update($tpPayload);
                    $actualId = $rowId;
                    $submittedValidTpIds[] = $actualId;
                } else {
                    $newTp = $uraianTugas->tugasPokok()->create($tpPayload);
                    $actualId = $newTp->id;
                    $submittedValidTpIds[] = $actualId;
                }

                $keyToActualIdMap[$cKey] = $actualId;
                $keyToActualIdMap[(string)$actualId] = $actualId;
            }

            // Hapus baris tugas pokok yang dihapus di form (hanya milik dokumen ini)
            $toDeleteTp = $existingTpRows->keys()->diff($submittedValidTpIds);
            if ($toDeleteTp->isNotEmpty()) {
                $uraianTugas->tugasPokok()->whereIn('id', $toDeleteTp)->delete();
            }

            // 3. Simpan Bahan Kerja (Bagian 8 - Ketik Manual)
            $bahanItems = $request->input('bahan', []);
            if (empty($bahanItems) && $request->filled('bahan_json')) {
                $decoded = json_decode($request->input('bahan_json'), true);
                if (is_array($decoded)) $bahanItems = $decoded;
            }
            $existingBkRows = $uraianTugas->bahanKerja()->get()->keyBy('id');
            $submittedValidBkIds = [];
            $urutanBk = 1;

            if (is_array($bahanItems)) {
                foreach ($bahanItems as $idx => $b) {
                    $baris = $idx + 1;
                    $nama = trim($b['nama'] ?? '');
                    $penggunaan = trim($b['penggunaan'] ?? '');
                    $bkRowId = isset($b['id']) && is_numeric($b['id']) ? (int)$b['id'] : null;

                    if ($bkRowId && !$existingBkRows->has($bkRowId)) {
                        throw ValidationException::withMessages([
                            "bahan.{$idx}.id" => "Bahan kerja baris {$baris}: ID baris tidak valid atau bukan milik dokumen ini."
                        ]);
                    }

                    if ($nama !== '' || $penggunaan !== '' || $bkRowId) {
                        $bkPayload = [
                            'urutan' => $urutanBk++,
                            'nama' => $nama,
                            'penggunaan' => $penggunaan,
                            'semua_tugas' => false,
                        ];

                        if ($bkRowId && $existingBkRows->has($bkRowId)) {
                            $bkModel = $existingBkRows->get($bkRowId);
                            $bkModel->update($bkPayload);
                            $submittedValidBkIds[] = $bkRowId;
                        } else {
                            $bkModel = $uraianTugas->bahanKerja()->create($bkPayload);
                            $submittedValidBkIds[] = $bkModel->id;
                        }

                        $bkModel->tugasPokok()->sync([]);
                    }
                }
            }

            // Hapus bahan kerja yang dihapus di form (hanya milik dokumen ini)
            $toDeleteBk = $existingBkRows->keys()->diff($submittedValidBkIds);
            if ($toDeleteBk->isNotEmpty()) {
                $uraianTugas->bahanKerja()->whereIn('id', $toDeleteBk)->delete();
            }

            // 4. Simpan Perangkat Kerja (Bagian 9 - Ketik Manual)
            $perangkatItems = $request->input('perangkat', []);
            if (empty($perangkatItems) && $request->filled('perangkat_json')) {
                $decoded = json_decode($request->input('perangkat_json'), true);
                if (is_array($decoded)) $perangkatItems = $decoded;
            }
            $existingPkRows = $uraianTugas->perangkatKerja()->get()->keyBy('id');
            $submittedValidPkIds = [];
            $urutanPk = 1;

            if (is_array($perangkatItems)) {
                foreach ($perangkatItems as $idx => $p) {
                    $baris = $idx + 1;
                    $nama = trim($p['nama'] ?? '');
                    $penggunaan = trim($p['penggunaan'] ?? '');
                    $pkRowId = isset($p['id']) && is_numeric($p['id']) ? (int)$p['id'] : null;

                    if ($pkRowId && !$existingPkRows->has($pkRowId)) {
                        throw ValidationException::withMessages([
                            "perangkat.{$idx}.id" => "Perangkat kerja baris {$baris}: ID baris tidak valid atau bukan milik dokumen ini."
                        ]);
                    }

                    if ($nama !== '' || $penggunaan !== '' || $pkRowId) {
                        $pkPayload = [
                            'urutan' => $urutanPk++,
                            'nama' => $nama,
                            'penggunaan' => $penggunaan,
                            'semua_tugas' => false,
                        ];

                        if ($pkRowId && $existingPkRows->has($pkRowId)) {
                            $pkModel = $existingPkRows->get($pkRowId);
                            $pkModel->update($pkPayload);
                            $submittedValidPkIds[] = $pkRowId;
                        } else {
                            $pkModel = $uraianTugas->perangkatKerja()->create($pkPayload);
                            $submittedValidPkIds[] = $pkModel->id;
                        }

                        $pkModel->tugasPokok()->sync([]);
                    }
                }
            }

            // Hapus perangkat kerja yang dihapus di form (hanya milik dokumen ini)
            $toDeletePk = $existingPkRows->keys()->diff($submittedValidPkIds);
            if ($toDeletePk->isNotEmpty()) {
                $uraianTugas->perangkatKerja()->whereIn('id', $toDeletePk)->delete();
            }

            // 5. Simpan Hasil Kerja (Bagian 7, Berdasarkan ID baris)
            $hkIds = $request->input('hasil_kerja_id', []);
            $hkTexts = $request->input('hasil_kerja_text', []);
            $hkSatuans = $request->input('satuan_hasil_kerja', []);

            $submittedValidHkIds = [];
            $existingHkRows = $uraianTugas->hasilKerja()->get()->keyBy('id');

            $urutanHk = 1;
            foreach ($hkTexts as $idx => $hkText) {
                $hkText = trim((string)$hkText);
                $satuanHk = isset($hkSatuans[$idx]) ? trim((string)$hkSatuans[$idx]) : '';
                $hkRowId = isset($hkIds[$idx]) && is_numeric($hkIds[$idx]) ? (int)$hkIds[$idx] : null;

                if ($hkText !== '' || $satuanHk !== '') {
                    $hkPayload = [
                        'urutan' => $urutanHk++,
                        'hasil_kerja' => $hkText,
                        'satuan_hasil' => $satuanHk ?: null,
                    ];

                    if ($hkRowId && $existingHkRows->has($hkRowId)) {
                        $existingHkRows->get($hkRowId)->update($hkPayload);
                        $submittedValidHkIds[] = $hkRowId;
                    } else {
                        $newHk = $uraianTugas->hasilKerja()->create($hkPayload);
                        $submittedValidHkIds[] = $newHk->id;
                    }
                }
            }

            // Hapus baris hasil kerja yang dihapus di form (hanya milik dokumen ini)
            $toDeleteHk = $existingHkRows->keys()->diff($submittedValidHkIds);
            if ($toDeleteHk->isNotEmpty()) {
                $uraianTugas->hasilKerja()->whereIn('id', $toDeleteHk)->delete();
            }

            // 6. Touch uraian_tugas agar updated_at selalu terbarui
            $uraianTugas->touch();
        });

        $statusLabel = $request->input('status') === 'lengkap' ? 'Lengkap (Final)' : 'Draft';
        return redirect()->route('anjab.index')
            ->with('success', 'Dokumen analisis jabatan (Anjab) untuk jabatan "' . $jabatan->nama_jabatan . '" berhasil disimpan sebagai ' . $statusLabel . '.');
    }

    /**
     * Hapus data uraian tugas (beserta seluruh tugas pokok & hasil kerjanya).
     * TIDAK menghapus data master jabatan.
     */
    public function destroy(Jabatan $jabatan)
    {
        $tahunDefault = (int)config('uraian_tugas.tahun_default', 2026);
        $uraianTugas = UraianTugas::where('jabatan_id', $jabatan->id)
            ->where('tahun', $tahunDefault)
            ->first();

        if ($uraianTugas) {
            $namaJab = $jabatan->nama_jabatan;
            $uraianTugas->delete(); // Otomatis cascade on delete

            return redirect()->route('anjab.index')
                ->with('success', 'Data analisis jabatan (Anjab) untuk jabatan "' . $namaJab . '" berhasil dihapus.');
        }

        return redirect()->route('anjab.index')
            ->with('error', 'Data analisis jabatan (Anjab) untuk jabatan tersebut tidak ditemukan.');
    }
}
