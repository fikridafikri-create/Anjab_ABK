<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiController extends Controller
{
    /**
     * Tampilkan Halaman Data Pegawai (Menu Utama)
     */
    public function index(Request $request)
    {
        $query = Pegawai::query()->with('jabatanRelasi');

        // 1. Filter Pencarian Keyword (Nama, NIP, NIK, Jabatan, Tempat Lahir, Golongan)
        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->search($search);
        }

        // 2. Filter Golongan
        if ($request->filled('golongan') && $request->golongan !== 'all') {
            $query->filterGolongan($request->golongan);
        }

        // 3. Filter Pendidikan
        if ($request->filled('pendidikan') && $request->pendidikan !== 'all') {
            $query->filterPendidikan($request->pendidikan);
        }

        // 4. Filter Jenis Kelamin
        if ($request->filled('jk') && $request->jk !== 'all') {
            $query->filterJenisKelamin($request->jk);
        }

        // Urutkan default berdasarkan nomor urut asli atau id
        $pegawais = $query->orderByRaw('COALESCE(no_urut, 9999) ASC')
                          ->orderBy('id', 'asc')
                          ->paginate(25)
                          ->appends($request->query());

        // Statistik Pegawai Keseluruhan
        $totalPegawai = Pegawai::count();
        $totalLaki = Pegawai::where('jenis_kelamin', 'L')->count();
        $totalPerempuan = Pegawai::where('jenis_kelamin', 'P')->count();
        $totalGolIv = Pegawai::where('golongan', 'like', 'IV/%')->count();
        $totalGolIii = Pegawai::where('golongan', 'like', 'III/%')->count();
        $totalPppkLain = Pegawai::whereIn('golongan', ['IX', 'VII', 'V', 'I'])->count();

        $stats = [
            'total' => $totalPegawai,
            'laki' => $totalLaki,
            'perempuan' => $totalPerempuan,
            'gol_iv' => $totalGolIv,
            'gol_iii' => $totalGolIii,
            'pppk_lain' => $totalPppkLain,
        ];

        // Daftar Golongan untuk Dropdown Filter
        $listGolongan = Pegawai::whereNotNull('golongan')
            ->where('golongan', '!=', '')
            ->distinct()
            ->orderBy('golongan', 'asc')
            ->pluck('golongan');

        // Daftar Pendidikan untuk Dropdown Filter
        $listPendidikan = Pegawai::whereNotNull('pendidikan_terakhir')
            ->where('pendidikan_terakhir', '!=', '')
            ->distinct()
            ->orderBy('pendidikan_terakhir', 'asc')
            ->pluck('pendidikan_terakhir');

        // Seluruh Jabatan untuk dropdown tambah/ubah pegawai
        $allJabatans = Jabatan::orderBy('nama_jabatan', 'asc')->get(['id', 'nama_jabatan']);

        return view('modules.data_pegawai', compact(
            'pegawais',
            'stats',
            'listGolongan',
            'listPendidikan',
            'allJabatans'
        ));
    }

    /**
     * Tambah Data Pegawai Baru (Store)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nip' => 'nullable|string|max:30',
            'nik' => 'nullable|string|max:30',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:L,P',
            'pendidikan_terakhir' => 'nullable|string|max:50',
            'jabatan' => 'required|string|max:255',
            'jabatan_id' => 'nullable|exists:jabatans,id',
            'tmt_gol' => 'nullable|date',
            'golongan' => 'nullable|string|max:20',
            'tmt_mutasi' => 'nullable|date',
            'satker' => 'nullable|string|max:255',
            'kls' => 'nullable|string|max:50',
            'wilayah' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
        ], [
            'nama.required' => 'Nama lengkap pegawai wajib diisi.',
            'jabatan.required' => 'Jabatan pegawai wajib diisi.',
        ]);

        // Berikan nomor urut baru jika belum ada
        $maxUrut = Pegawai::max('no_urut') ?? 0;
        $validated['no_urut'] = $maxUrut + 1;
        $validated['satker'] = $validated['satker'] ?: 'Direktorat Jenderal Badan Peradilan Agama';
        $validated['kls'] = $validated['kls'] ?: 'Pusat';
        $validated['wilayah'] = $validated['wilayah'] ?: 'Mahkamah Agung';

        Pegawai::create($validated);

        return redirect()->route('pegawai.index')
            ->with('success', "Pegawai atas nama '{$validated['nama']}' berhasil ditambahkan ke database.");
    }

    /**
     * Perbarui Data Pegawai (Update)
     */
    public function update(Request $request, Pegawai $pegawai)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nip' => 'nullable|string|max:30',
            'nik' => 'nullable|string|max:30',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:L,P',
            'pendidikan_terakhir' => 'nullable|string|max:50',
            'jabatan' => 'required|string|max:255',
            'jabatan_id' => 'nullable|exists:jabatans,id',
            'tmt_gol' => 'nullable|date',
            'golongan' => 'nullable|string|max:20',
            'tmt_mutasi' => 'nullable|date',
            'satker' => 'nullable|string|max:255',
            'kls' => 'nullable|string|max:50',
            'wilayah' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
        ], [
            'nama.required' => 'Nama lengkap pegawai wajib diisi.',
            'jabatan.required' => 'Jabatan pegawai wajib diisi.',
        ]);

        $pegawai->update($validated);

        return redirect()->route('pegawai.index')
            ->with('success', "Data pegawai '{$pegawai->nama}' berhasil diperbarui.");
    }

    /**
     * Hapus Data Pegawai (Destroy)
     */
    public function destroy(Pegawai $pegawai)
    {
        $nama = $pegawai->nama;
        $pegawai->delete();

        return redirect()->route('pegawai.index')
            ->with('success', "Data pegawai '{$nama}' berhasil dihapus dari sistem.");
    }

    /**
     * Ekspor Data Pegawai ke Format CSV
     */
    public function export(Request $request): StreamedResponse
    {
        $query = Pegawai::query();

        if ($request->filled('q')) {
            $query->search(trim($request->q));
        }
        if ($request->filled('golongan') && $request->golongan !== 'all') {
            $query->filterGolongan($request->golongan);
        }
        if ($request->filled('pendidikan') && $request->pendidikan !== 'all') {
            $query->filterPendidikan($request->pendidikan);
        }
        if ($request->filled('jk') && $request->jk !== 'all') {
            $query->filterJenisKelamin($request->jk);
        }

        $pegawais = $query->orderByRaw('COALESCE(no_urut, 9999) ASC')->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="data_pegawai_ditjen_badilag_' . date('Ymd_His') . '.csv"',
        ];

        return response()->stream(function () use ($pegawais) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['NO', 'NAMA', 'NIP', 'NIK', 'TEMPAT LAHIR', 'TANGGAL LAHIR', 'JK', 'PENDIDIKAN TERAKHIR', 'JABATAN', 'TMT GOL', 'GOLONGAN', 'TMT MUTASI', 'SATKER', 'KELAS', 'WILAYAH', 'KETERANGAN']);

            foreach ($pegawais as $idx => $p) {
                fputcsv($handle, [
                    $p->no_urut ?? ($idx + 1),
                    $p->nama,
                    $p->nip,
                    $p->nik,
                    $p->tempat_lahir,
                    $p->tanggal_lahir ? $p->tanggal_lahir->format('d-m-Y') : '',
                    $p->jenis_kelamin,
                    $p->pendidikan_terakhir,
                    $p->jabatan,
                    $p->tmt_gol ? $p->tmt_gol->format('d-m-Y') : '',
                    $p->golongan,
                    $p->tmt_mutasi ? $p->tmt_mutasi->format('d-m-Y') : '',
                    $p->satker,
                    $p->kls,
                    $p->wilayah,
                    $p->keterangan,
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }
}

