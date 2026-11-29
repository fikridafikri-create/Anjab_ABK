<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\Unit;
use Illuminate\Http\Request;

class JabatanController extends Controller
{
    /**
     * Tampilkan halaman Data Jabatan (Tabel Lengkap dengan Fitur CRUD).
     */
    public function index(Request $request)
    {
        $query = Jabatan::with(['pegawais', 'unit.parent']);

        // Filter Pencarian Keyword (Nama Jabatan, Kode Jabatan, Satker, Bagian, Subbagian, Nama Pegawai, NIP)
        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('nama_jabatan', 'like', "%{$search}%")
                  ->orWhere('jabatan', 'like', "%{$search}%")
                  ->orWhere('kode_jabatan', 'like', "%{$search}%")
                  ->orWhere('division_name', 'like', "%{$search}%")
                  ->orWhere('bagian_nama', 'like', "%{$search}%")
                  ->orWhere('sub_unit_nama', 'like', "%{$search}%")
                  ->orWhereHas('pegawais', function($pq) use ($search) {
                      $pq->where('nama', 'like', "%{$search}%")
                         ->orWhere('nip', 'like', "%{$search}%")
                         ->orWhere('golongan', 'like', "%{$search}%");
                  });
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

        // Filter Kategori (Struktural / Fungsional)
        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $katVal = trim($request->kategori);
            if ($katVal === 'Pelaksana' || $katVal === 'Struktural') {
                $query->whereIn('kategori', ['Struktural', 'Pelaksana']);
            } else {
                $query->where('kategori', $katVal);
            }
        }

        // Filter Unit Kerja (Bagian / Subdirektorat)
        if ($request->filled('unit_kerja') && $request->unit_kerja !== 'all') {
            $unitKerjaVal = trim($request->unit_kerja);
            $query->where(function ($q) use ($unitKerjaVal) {
                $q->where('bagian_nama', $unitKerjaVal)
                  ->orWhere('bagian_nama', 'like', "%{$unitKerjaVal}%");
            });
        }

        // Filter Bagian / Subbagian (Sub Unit / Seksi)
        if ($request->filled('sub_unit') && $request->sub_unit !== 'all') {
            $subVal = trim($request->sub_unit);
            $query->where(function ($q) use ($subVal) {
                $q->where('sub_unit_nama', $subVal)
                  ->orWhere('sub_unit_nama', 'like', "%{$subVal}%");
            });
        }

        // Filter Tahun
        if ($request->filled('tahun') && $request->tahun !== 'all') {
            $query->where('tahun', (int)$request->tahun);
        }

        // Filter Status Keaktifan (aktif, tidak_aktif)
        if ($request->filled('status') && $request->status !== 'all') {
            if (in_array($request->status, ['aktif', 'tidak_aktif'])) {
                $query->where('status', $request->status);
            }
        }

        // Opsi Divisi Resmi untuk Filter Dropdown
        $divisiOptions = Unit::whereNull('parent_id')->orderBy('urutan')->pluck('nama');
        if ($divisiOptions->isEmpty()) {
            $divisiOptions = collect([
                'Sekretariat Direktorat Jenderal Badan Peradilan Agama',
                'Direktorat Pembinaan Tenaga Teknis Peradilan Agama',
                'Direktorat Pembinaan Administrasi Peradilan Agama',
                'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama',
            ]);
        }

        // Opsi Tahun untuk Filter Dropdown
        $tahunOptions = Jabatan::distinct()->whereNotNull('tahun')->pluck('tahun')->sortDesc()->values();
        if ($tahunOptions->isEmpty()) {
            $tahunOptions = collect([2026, 2025, 2024]);
        }

        // Pagination default 25 per halaman
        $perPage = (int)$request->query('per_page', 25);
        if ($perPage <= 0 || $perPage > 200) $perPage = 25;

        // Pengurutan terselaras: Satker (1 s/d 4), Kategori (Struktural lalu Fungsional), lalu Nama Jabatan
        $satkerOrderSql = "CASE 
            WHEN division_id = 'sekretariat' THEN 1 
            WHEN division_id = 'binganis' THEN 2 
            WHEN division_id = 'binadmin' THEN 3 
            WHEN division_id = 'pratalak' THEN 4 
            ELSE 5 END";

        $jabatans = $query->orderByRaw("{$satkerOrderSql} ASC")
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
        }

        // Struktur Hierarki Lengkap 3 Tingkat: Satker -> Unit Kerja (Bagian/Subdit) -> Subbagian / Seksi
        $unitHierarchy = [
            'Sekretariat Direktorat Jenderal Badan Peradilan Agama' => [
                'Bagian Perencanaan dan Keuangan' => [
                    'Sub Bagian Perencanaan Program dan Penyusunan Anggaran',
                    'Sub Bagian Anggaran dan Perbendaharaan',
                    'Sub Bagian Akuntansi',
                ],
                'Bagian Kepegawaian' => [
                    'Sub Bagian Umum Kepegawaian',
                    'Sub Bagian Mutasi',
                    'Sub Bagian Pemberhentian dan Pensiun',
                ],
                'Bagian Organisasi dan Tata Laksana' => [
                    'Sub Bagian Kelembagaan dan Pelaporan',
                    'Sub Bagian Ketatalaksanaan',
                    'Sub Bagian Dokumentasi dan Informasi',
                ],
                'Bagian Umum' => [
                    'Sub Bagian Tata Usaha',
                    'Sub Bagian Rumah Tangga',
                    'Sub Bagian Perlengkapan',
                ],
            ],
            'Direktorat Pembinaan Tenaga Teknis Peradilan Agama' => [
                'Sub Direktorat Mutasi Hakim' => [
                    'Seksi Mutasi I',
                    'Seksi Mutasi II',
                    'Seksi Tata Naskah',
                ],
                'Sub Direktorat Mutasi Panitera dan Jurusita' => [
                    'Seksi Mutasi I',
                    'Seksi Mutasi II',
                    'Seksi Tata Naskah',
                ],
                'Sub Direktorat Pengembangan Tenaga Teknis Peradilan' => [
                    'Seksi Peningkatan Mutu Hakim',
                    'Seksi Peningkatan Mutu Panitera dan Jurusita',
                    'Seksi Evaluasi dan Rasionalisasi',
                ],
                'Sub Direktorat Data dan Evaluasi' => [
                    'Seksi Arsip dan Dokumentasi',
                    'Seksi Data dan Informasi Tenaga Teknis Peradilan',
                    'Seksi Evaluasi dan Pelaporan',
                ],
                'Sub Bagian Tata Usaha' => [],
            ],
            'Direktorat Pembinaan Administrasi Peradilan Agama' => [
                'Sub Direktorat Tata Kelola' => [
                    'Seksi Tata Persidangan',
                    'Seksi Pelayanan Peradilan',
                    'Seksi Sarana Kerja Pengadilan',
                ],
                'Sub Direktorat Bimbingan dan Monitoring' => [
                    'Seksi Bimbingan I',
                    'Seksi Bimbingan II',
                    'Seksi Monitoring dan Evaluasi',
                ],
                'Sub Direktorat Statistik dan Dokumentasi' => [
                    'Seksi Statistik',
                    'Seksi Dokumentasi Wilayah Hukum',
                ],
                'Sub Bagian Tata Usaha' => [],
            ],
            'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama' => [
                "Sub Direktorat Syar' iyah" => [
                    "Seksi Pengkajian Syar' iyah dan Hisab Rukyat",
                    "Seksi Kodifikasi dan Yurisprudensi Perkara Syar' iyah",
                    "Seksi Evaluasi dan Pengendalian",
                ],
            ],
        ];

        // Sederhanakan daftar bagian per satker untuk kompatibilitas filter sebelumnya
        $satkerUnitMap = [];
        foreach ($unitHierarchy as $sName => $uList) {
            $satkerUnitMap[$sName] = array_keys($uList);
        }
        $satkerUnitMap['sekretariat'] = $satkerUnitMap['Sekretariat Direktorat Jenderal Badan Peradilan Agama'];
        $satkerUnitMap['binganis'] = $satkerUnitMap['Direktorat Pembinaan Tenaga Teknis Peradilan Agama'];
        $satkerUnitMap['binadmin'] = $satkerUnitMap['Direktorat Pembinaan Administrasi Peradilan Agama'];
        $satkerUnitMap['pratalak'] = $satkerUnitMap['Direktorat Pranata dan Tata Laksana Perkara Perdata Agama'];

        $pegawaiOptions = collect();

        return view('modules.data_jabatan', compact(
            'jabatans',
            'tahunOptions',
            'divisiOptions',
            'satkerUnitMap',
            'unitHierarchy',
            'pegawaiOptions'
        ));
    }

    /**
     * Simpan data jabatan baru (Create).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jabatan' => ['required', 'string', 'max:255'],
            'kode_jabatan' => ['nullable', 'string', 'max:50'],
            'divisi' => ['required', 'string', 'max:255'],
            'unit_kerja' => ['nullable', 'string', 'max:255'],
            'sub_unit_nama' => ['nullable', 'string', 'max:255'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawais,id'],
            'kategori' => ['required', 'string', 'in:Struktural,Fungsional,Pelaksana'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', 'string', 'in:aktif,tidak_aktif'],
            'keterangan' => ['nullable', 'string'],
        ], [
            'jabatan.required' => 'Nama jabatan wajib diisi.',
            'divisi.required' => 'Satker wajib dipilih.',
            'kategori.required' => 'Kategori jabatan wajib dipilih.',
            'kategori.in' => 'Kategori harus Struktural, Fungsional, atau Pelaksana.',
            'tahun.required' => 'Tahun wajib diisi.',
            'status.required' => 'Status jabatan wajib dipilih.',
            'status.in' => 'Status jabatan harus Aktif atau Tidak Aktif.',
        ]);

        $kodeJabatan = !empty($validated['kode_jabatan']) && trim($validated['kode_jabatan']) !== '-'
            ? trim($validated['kode_jabatan']) 
            : null;

        // Standarisasi nama Satker resmi dan division_id
        $divisionId = 'sekretariat';
        $divisionName = 'Sekretariat Direktorat Jenderal Badan Peradilan Agama';
        $unitId = 1;

        if (str_contains($validated['divisi'], 'Tenaga Teknis') || $validated['divisi'] === 'binganis') {
            $divisionId = 'binganis';
            $divisionName = 'Direktorat Pembinaan Tenaga Teknis Peradilan Agama';
            $unitId = 18;
        } elseif (str_contains($validated['divisi'], 'Administrasi') || $validated['divisi'] === 'binadmin') {
            $divisionId = 'binadmin';
            $divisionName = 'Direktorat Pembinaan Administrasi Peradilan Agama';
            $unitId = 36;
        } elseif (str_contains($validated['divisi'], 'Pranata') || $validated['divisi'] === 'pratalak') {
            $divisionId = 'pratalak';
            $divisionName = 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama';
            $unitId = 49;
        }

        $bagianNama = (!empty($validated['unit_kerja']) && $validated['unit_kerja'] !== 'all')
            ? trim($validated['unit_kerja'])
            : $divisionName;

        $subUnitNama = (!empty($validated['sub_unit_nama']) && $validated['sub_unit_nama'] !== 'all' && $validated['sub_unit_nama'] !== '-')
            ? trim($validated['sub_unit_nama'])
            : '-';

        // Cari Unit ID yang paling spesifik (Sub-unit jika ada, jika tidak Bagian)
        if ($subUnitNama !== '-') {
            $matchingSub = Unit::where('nama', $subUnitNama)->first();
            if ($matchingSub) {
                $unitId = $matchingSub->id;
            }
        }
        if ($unitId === 1 && $bagianNama !== $divisionName) {
            $matchingBagian = Unit::where('nama', $bagianNama)->first();
            if ($matchingBagian) {
                $unitId = $matchingBagian->id;
            }
        }

        $hasPegawai = !empty($validated['pegawai_id']);

        $newJabatan = Jabatan::create([
            'unit_id' => $unitId,
            'nama_jabatan' => $validated['jabatan'],
            'urutan' => (Jabatan::where('unit_id', $unitId)->max('urutan') ?? 0) + 1,
            'is_active' => $validated['status'] === 'aktif',
            'division_id' => $divisionId,
            'division_name' => $divisionName,
            'bagian_nama' => $bagianNama,
            'sub_unit_nama' => $subUnitNama,
            'jabatan' => $validated['jabatan'],
            'kode_jabatan' => $kodeJabatan,
            'unit_kerja' => $bagianNama,
            'kategori' => $validated['kategori'],
            'tahun' => (int)$validated['tahun'],
            'status' => $validated['status'],
            'kls' => 0,
            'bezetting' => $hasPegawai ? 1 : 0,
            'kebutuhan' => 1,
            'selisih' => $hasPegawai ? 0 : -1,
            'unit_path' => $divisionName,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        // Hubungkan Pegawai jika dipilih
        if ($hasPegawai) {
            Pegawai::where('id', $validated['pegawai_id'])->update(['jabatan_id' => $newJabatan->id]);
        }

        return redirect()->route('jabatan.index')
            ->with('success', 'Data jabatan baru "' . $validated['jabatan'] . '" (' . ($subUnitNama !== '-' ? $subUnitNama : $bagianNama) . ') berhasil ditambahkan!');
    }

    /**
     * Perbarui data jabatan yang ada (Update).
     */
    public function update(Request $request, Jabatan $jabatan)
    {
        $validated = $request->validate([
            'jabatan' => ['required', 'string', 'max:255'],
            'kode_jabatan' => ['nullable', 'string', 'max:50'],
            'divisi' => ['required', 'string', 'max:255'],
            'unit_kerja' => ['nullable', 'string', 'max:255'],
            'sub_unit_nama' => ['nullable', 'string', 'max:255'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawais,id'],
            'kategori' => ['required', 'string', 'in:Struktural,Fungsional,Pelaksana'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', 'string', 'in:aktif,tidak_aktif'],
            'keterangan' => ['nullable', 'string'],
        ], [
            'jabatan.required' => 'Nama jabatan wajib diisi.',
            'divisi.required' => 'Satker wajib dipilih.',
            'kategori.required' => 'Kategori jabatan wajib dipilih.',
            'kategori.in' => 'Kategori harus Struktural, Fungsional, atau Pelaksana.',
            'tahun.required' => 'Tahun wajib diisi.',
            'status.required' => 'Status jabatan wajib dipilih.',
            'status.in' => 'Status jabatan harus Aktif atau Tidak Aktif.',
        ]);

        $kodeJabatan = !empty($validated['kode_jabatan']) && trim($validated['kode_jabatan']) !== '-'
            ? trim($validated['kode_jabatan']) 
            : null;

        // Sinkronkan ke dokumen Uraian Tugas jika ada
        \App\Models\UraianTugas::where('jabatan_id', $jabatan->id)->update(['kode_jabatan' => $kodeJabatan]);

        // Standarisasi nama Satker resmi dan division_id
        $divisionId = 'sekretariat';
        $divisionName = 'Sekretariat Direktorat Jenderal Badan Peradilan Agama';
        $unitId = 1;

        if (str_contains($validated['divisi'], 'Tenaga Teknis') || $validated['divisi'] === 'binganis') {
            $divisionId = 'binganis';
            $divisionName = 'Direktorat Pembinaan Tenaga Teknis Peradilan Agama';
            $unitId = 18;
        } elseif (str_contains($validated['divisi'], 'Administrasi') || $validated['divisi'] === 'binadmin') {
            $divisionId = 'binadmin';
            $divisionName = 'Direktorat Pembinaan Administrasi Peradilan Agama';
            $unitId = 36;
        } elseif (str_contains($validated['divisi'], 'Pranata') || $validated['divisi'] === 'pratalak') {
            $divisionId = 'pratalak';
            $divisionName = 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama';
            $unitId = 49;
        }

        $bagianNama = (!empty($validated['unit_kerja']) && $validated['unit_kerja'] !== 'all')
            ? trim($validated['unit_kerja'])
            : ($jabatan->bagian_nama ?: $divisionName);

        $subUnitNama = (!empty($validated['sub_unit_nama']) && $validated['sub_unit_nama'] !== 'all' && $validated['sub_unit_nama'] !== '-')
            ? trim($validated['sub_unit_nama'])
            : ($jabatan->sub_unit_nama ?: '-');

        // Cari Unit ID yang paling spesifik (Sub-unit jika ada, jika tidak Bagian)
        if ($subUnitNama !== '-') {
            $matchingSub = Unit::where('nama', $subUnitNama)->first();
            if ($matchingSub) {
                $unitId = $matchingSub->id;
            }
        }
        if ($unitId === 1 && $bagianNama !== $divisionName) {
            $matchingBagian = Unit::where('nama', $bagianNama)->first();
            if ($matchingBagian) {
                $unitId = $matchingBagian->id;
            }
        }

        $hasPegawai = !empty($validated['pegawai_id']);

        $jabatan->update([
            'unit_id' => $unitId,
            'nama_jabatan' => $validated['jabatan'],
            'is_active' => $validated['status'] === 'aktif',
            'division_id' => $divisionId,
            'division_name' => $divisionName,
            'jabatan' => $validated['jabatan'],
            'kode_jabatan' => $kodeJabatan,
            'unit_kerja' => $bagianNama,
            'bagian_nama' => $bagianNama,
            'sub_unit_nama' => $subUnitNama,
            'kategori' => $validated['kategori'],
            'tahun' => (int)$validated['tahun'],
            'status' => $validated['status'],
            'bezetting' => $hasPegawai ? 1 : 0,
            'unit_path' => $divisionName,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        // Perbarui hubungan pegawai
        if ($hasPegawai) {
            Pegawai::where('id', $validated['pegawai_id'])->update(['jabatan_id' => $jabatan->id]);
        } elseif ($request->has('pegawai_id') && empty($validated['pegawai_id'])) {
            // Pengguna mengosongkan / memilih lowong
            Pegawai::where('jabatan_id', $jabatan->id)->update(['jabatan_id' => null]);
        }

        return redirect()->route('jabatan.index')
            ->with('success', 'Data jabatan "' . $jabatan->jabatan . '" berhasil diperbarui!');
    }

    /**
     * Hapus data jabatan (Delete).
     */
    public function destroy(Jabatan $jabatan)
    {
        $nama = $jabatan->jabatan;
        // Lepas relasi pegawai jika ada
        Pegawai::where('jabatan_id', $jabatan->id)->update(['jabatan_id' => null]);
        $jabatan->delete();

        return redirect()->route('jabatan.index')
            ->with('success', 'Jabatan "' . $nama . '" berhasil dihapus dari sistem.');
    }
}
