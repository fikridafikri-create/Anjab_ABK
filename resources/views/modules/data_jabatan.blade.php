@extends('layouts.app')

@section('title', 'Data Jabatan')
@section('page_title', 'Manajemen Master Data Jabatan Ditjen Badilag')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto" x-data="dataJabatanApp()">
    
    <!-- NOTIFIKASI SUKSES -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between shadow-xs">
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-xs font-semibold">Tutup</button>
        </div>
    @endif

    <!-- NOTIFIKASI ERROR -->
    @if (isset($errors) && $errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-xs">
            <div class="font-bold flex items-center mb-1">
                <svg class="w-4 h-4 mr-1 text-rose-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                Terjadi kesalahan pengisian form:
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- HEADER & AKSI UTAMA -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold mb-2">
                <span>Modul Master Jabatan</span>
                <span>&bull;</span>
                <span>Ditjen Badilag MA-RI</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Data Jabatan</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Kelola master data jabatan, penempatan unit kerja, serta bagian/subbagian dari data resmi.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('struktur-organisasi') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-300 shadow-xs transition flex items-center space-x-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" /></svg>
                <span>Lihat Struktur Organisasi</span>
            </a>

            <button 
                type="button" 
                @click="openAddModal()" 
                class="px-4 py-2.5 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white text-xs font-bold shadow-md transition flex items-center space-x-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Jabatan Baru</span>
            </button>
        </div>
    </div>

    <!-- FILTER & PENCARIAN DENGAN FILTER BAGIAN/SUBBAGIAN -->
    <div class="bg-white rounded-2xl p-3 sm:p-3.5 border border-slate-200/90 shadow-xs">
        <form method="GET" action="{{ route('jabatan.index') }}" class="flex flex-nowrap items-center gap-1.5 sm:gap-2 w-full overflow-x-auto pb-0.5">
            
            <!-- Input Pencarian (Cari Jabatan, Kode, Bagian) -->
            <div class="flex-1 min-w-[120px] relative">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input 
                    type="text" 
                    name="q" 
                    value="{{ request('q') }}" 
                    placeholder="Cari nama/kode jabatan..."
                    class="w-full pl-8 pr-2.5 py-1.5 rounded-xl border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-badilag-600">
            </div>

            <!-- Filter Eselon II (Dropdown 1) -->
            <div class="shrink-0">
                <select 
                    name="satker" 
                    x-model="filterSatker"
                    @change="onFilterSatkerChange($event)"
                    class="w-full px-2 py-1.5 pr-6 rounded-xl border border-slate-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600 max-w-[135px] truncate">
                    <option value="all">Semua Eselon II</option>
                    <option value="sekretariat" {{ (request('satker') === 'sekretariat' || request('divisi') === 'sekretariat' || str_contains((string)request('divisi'), 'Sekretariat')) ? 'selected' : '' }}>Sekretariat Ditjen</option>
                    <option value="binganis" {{ (request('satker') === 'binganis' || request('divisi') === 'binganis' || str_contains((string)request('divisi'), 'Tenaga Teknis')) ? 'selected' : '' }}>Dit. Binganis</option>
                    <option value="binadmin" {{ (request('satker') === 'binadmin' || request('divisi') === 'binadmin' || str_contains((string)request('divisi'), 'Administrasi')) ? 'selected' : '' }}>Dit. Binadmin</option>
                    <option value="pratalak" {{ (request('satker') === 'pratalak' || request('divisi') === 'pratalak' || str_contains((string)request('divisi'), 'Pranata')) ? 'selected' : '' }}>Dit. Pratalak</option>
                </select>
            </div>

            <!-- Filter Eselon III (Bagian / Subdirektorat - Dropdown 2) -->
            <div class="shrink-0">
                <select 
                    name="unit_kerja" 
                    x-model="filterUnitKerja"
                    @change="filterSubUnit = 'all'; $el.form.submit()"
                    class="w-full px-2 py-1.5 pr-6 rounded-xl border border-slate-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600 max-w-[135px] truncate">
                    <option value="all">Semua Eselon III</option>
                    <template x-for="unit in filterUnitList" :key="unit">
                        <option :value="unit" x-text="unit" :selected="unit === filterUnitKerja"></option>
                    </template>
                </select>
            </div>

            <!-- Filter Eselon IV (Sub-unit / Seksi - Dropdown 3) -->
            <div class="shrink-0">
                <select 
                    name="sub_unit" 
                    x-model="filterSubUnit"
                    @change="$el.form.submit()"
                    class="w-full px-2 py-1.5 pr-6 rounded-xl border border-slate-300 bg-white text-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600 font-medium max-w-[110px] truncate">
                    <option value="all">Eselon IV</option>
                    <template x-for="sub in filterSubUnitList" :key="sub">
                        <option :value="sub" x-text="sub" :selected="sub === filterSubUnit"></option>
                    </template>
                </select>
            </div>

            <!-- Filter Kategori (Struktural & Fungsional) -->
            <div class="shrink-0">
                <select 
                    name="kategori" 
                    onchange="this.form.submit()"
                    class="w-full px-2 py-1.5 pr-6 rounded-xl border border-slate-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all" {{ request('kategori', 'all') == 'all' ? 'selected' : '' }}>Kategori</option>
                    <option value="Struktural" {{ request('kategori') == 'Struktural' ? 'selected' : '' }}>Struktural</option>
                    <option value="Fungsional" {{ request('kategori') == 'Fungsional' ? 'selected' : '' }}>Fungsional</option>
                </select>
            </div>

            <!-- Filter Status Keaktifan -->
            <div class="shrink-0">
                <select 
                    name="status" 
                    onchange="this.form.submit()"
                    class="w-full px-2 py-1.5 pr-6 rounded-xl border border-slate-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all" {{ request('status', 'all') == 'all' ? 'selected' : '' }}>Status</option>
                    <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="tidak_aktif" {{ request('status') == 'tidak_aktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <!-- Tombol Submit & Reset -->
            <div class="flex items-center space-x-1 shrink-0">
                <button type="submit" class="py-1.5 px-3 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-semibold text-xs transition">
                    Cari
                </button>
                @if(request()->hasAny(['q', 'satker', 'divisi', 'unit_kerja', 'sub_unit', 'kategori', 'tahun', 'status']) && (request('satker') !== 'all' || request('unit_kerja') !== 'all' || request('sub_unit') !== 'all' || request('kategori') !== 'all' || request('status') !== 'all' || request()->filled('q')))
                    <a href="{{ route('jabatan.index') }}" class="py-1.5 px-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-xs transition flex items-center justify-center" title="Reset Filter">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- TABEL MASTER DATA JABATAN LENGKAP DENGAN BAGIAN / SUBBAGIAN -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-slate-800 text-sm">Daftar Master Data Jabatan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Menampilkan {{ $jabatans->firstItem() ?? 0 }} - {{ $jabatans->lastItem() ?? 0 }} dari {{ $jabatans->total() }} total formasi jabatan</p>
            </div>
            
            <div class="flex items-center space-x-2 text-xs">
                <span class="text-slate-500">Tampilkan:</span>
                <select onchange="location.href = this.value" class="px-2 py-1 rounded-lg border border-slate-300 text-xs bg-white">
                    <option value="{{ request()->fullUrlWithQuery(['per_page' => 25]) }}" {{ request('per_page', 25) == 25 ? 'selected' : '' }}>25</option>
                    <option value="{{ request()->fullUrlWithQuery(['per_page' => 50]) }}" {{ request('per_page', 50) == 50 ? 'selected' : '' }}>50</option>
                    <option value="{{ request()->fullUrlWithQuery(['per_page' => 100]) }}" {{ request('per_page', 100) == 100 ? 'selected' : '' }}>100</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 font-bold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-3 text-center w-10">No</th>
                        <th class="py-3 px-4 min-w-[220px]">Nama Jabatan &amp; Kode</th>
                        <th class="py-3 px-3">Satker</th>
                        <th class="py-3 px-4 min-w-[170px]">Unit Kerja (Eselon III)</th>
                        <th class="py-3 px-4 min-w-[190px] bg-emerald-50/50 text-emerald-950">Bagian / Subbagian</th>
                        <th class="py-3 px-3 text-center">Kategori</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($jabatans as $idx => $jab)
                        <tr class="hover:bg-slate-50/80 transition">
                            
                            <!-- No -->
                            <td class="py-3 px-3 text-center text-slate-400 font-mono text-[11px]">
                                {{ $jabatans->firstItem() + $idx }}
                            </td>

                            <!-- Nama Jabatan & Kode -->
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-900 block text-xs leading-snug">{{ $jab->jabatan }}</span>
                                <div class="flex items-center space-x-1.5 mt-1">
                                    @if($jab->kode_jabatan)
                                        <span class="px-1.5 py-0.5 rounded font-mono text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $jab->kode_jabatan }}
                                        </span>
                                    @endif
                                    @if($jab->keterangan)
                                        <span class="text-[10px] text-slate-400 italic truncate max-w-[150px]" title="{{ $jab->keterangan }}">{{ $jab->keterangan }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Satker -->
                            <td class="py-3 px-3 text-slate-700">
                                <span class="font-medium text-slate-800 block text-xs leading-tight">
                                    @if($jab->division_id === 'sekretariat')
                                        Sekretariat Ditjen
                                    @elseif($jab->division_id === 'binganis')
                                        Dit. Binganis
                                    @elseif($jab->division_id === 'binadmin')
                                        Dit. Binadmin
                                    @elseif($jab->division_id === 'pratalak')
                                        Dit. Pratalak
                                    @else
                                        {{ $jab->division_name ?: 'Ditjen Badilag' }}
                                    @endif
                                </span>
                            </td>

                            <!-- Unit Kerja (Eselon III: Bagian / Subdirektorat) -->
                            <td class="py-3 px-4 text-slate-700">
                                @if($jab->bagian_nama && $jab->bagian_nama !== $jab->division_name && $jab->bagian_nama !== '-')
                                    <span class="inline-flex items-center text-xs font-semibold text-emerald-900 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 leading-tight">
                                        {{ $jab->bagian_nama }}
                                    </span>
                                @else
                                    <span class="text-slate-400 text-xs italic">-</span>
                                @endif
                            </td>

                            <!-- Bagian / Subbagian (Eselon IV: Sub Bagian / Seksi) -->
                            <td class="py-3 px-4 bg-emerald-50/30 text-slate-700">
                                @if($jab->sub_unit_nama && $jab->sub_unit_nama !== '-' && $jab->sub_unit_nama !== $jab->bagian_nama)
                                    <span class="inline-flex items-center text-xs font-bold text-teal-900 bg-teal-50 px-2 py-0.5 rounded border border-teal-200 leading-tight">
                                        {{ $jab->sub_unit_nama }}
                                    </span>
                                @else
                                    <span class="text-slate-400 text-xs italic">-</span>
                                @endif
                            </td>

                            <!-- Kategori -->
                            <td class="py-3 px-3 text-center">
                                @if($jab->kategori === 'Struktural' || $jab->kategori === 'Pelaksana')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                        Struktural
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                        Fungsional
                                    </span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold inline-flex items-center space-x-1 {{ $jab->status === 'tidak_aktif' ? 'bg-slate-100 text-slate-600 border border-slate-300' : 'bg-emerald-100 text-emerald-800 border border-emerald-300' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $jab->status === 'tidak_aktif' ? 'bg-slate-400' : 'bg-emerald-500' }}"></span>
                                    <span>{{ $jab->status === 'tidak_aktif' ? 'Nonaktif' : 'Aktif' }}</span>
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center space-x-1">
                                    
                                    <!-- Tombol Detail Master Jabatan -->
                                    <button 
                                        type="button" 
                                        @click="openDetailModal({{ json_encode($jab) }})" 
                                        title="Lihat Detail Master Jabatan"
                                        class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>

                                    <!-- Tombol Edit Master Jabatan -->
                                    <button 
                                        type="button" 
                                        @click="openEditModal({{ json_encode($jab) }})" 
                                        title="Ubah Data Master Jabatan"
                                        class="p-1.5 rounded-lg bg-badilag-50 hover:bg-badilag-100 text-badilag-800 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>

                                    <!-- Tombol Hapus (Delete) -->
                                    <form action="{{ route('jabatan.destroy', $jab->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jabatan &quot;{{ addslashes($jab->jabatan) }}&quot;?')">
                                        @csrf
                                        @method('DELETE')
                                        <button 
                                             type="submit" 
                                            title="Hapus Jabatan"
                                            class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-500">
                                <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <p class="text-sm font-bold text-slate-700">Tidak ada data jabatan ditemukan</p>
                                <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau reset filter.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- PAGINATION LINKS -->
        @if ($jabatans->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $jabatans->links() }}
            </div>
        @endif

    </div>

    <!-- MODAL CREATE (TAMBAH JABATAN BARU) DENGAN FORM BAGIAN -->
    <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showAddModal" @click="showAddModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div x-show="showAddModal" class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200">
                
                <form action="{{ route('jabatan.store') }}" method="POST">
                    @csrf
                    
                    <div class="p-6 bg-gradient-to-r from-badilag-950 to-emerald-900 text-white flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-white">Tambah Data Jabatan Baru</h3>
                            <p class="text-xs text-emerald-200 mt-0.5">Input master data formasi jabatan dan unit kerja organisasi</p>
                        </div>
                        <button type="button" @click="showAddModal = false" class="p-1 rounded-lg text-emerald-200 hover:text-white transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-4 max-h-[72vh] overflow-y-auto">
                        
                        <!-- Nama Jabatan & Kode Jabatan -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                    Nama Jabatan <span class="text-rose-500">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    name="jabatan" 
                                    required 
                                    placeholder="Contoh: Penata Layanan Operasional"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                    Kode Jabatan
                                </label>
                                <input 
                                    type="text" 
                                    name="kode_jabatan" 
                                    placeholder="Contoh: DJA.1.01 atau kosongkan (-)"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                            </div>
                        </div>

                        <!-- Struktur 3 Tingkat: Satker, Unit Kerja, Bagian / Subbagian -->
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <span class="block text-xs font-bold text-slate-800 uppercase tracking-wider">
                                Penempatan Organisasi (Hierarki 3 Tingkat)
                            </span>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <!-- Tingkat 1: Satker -->
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                                        Satker <span class="text-rose-500">*</span>
                                    </label>
                                    <select 
                                        name="divisi" 
                                        x-model="addSatker"
                                        @change="addUnitKerja = ''; addSubUnit = ''"
                                        required 
                                        class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs bg-white focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                        <option value="Sekretariat Direktorat Jenderal Badan Peradilan Agama">Sekretariat Ditjen</option>
                                        <option value="Direktorat Pembinaan Tenaga Teknis Peradilan Agama">Dit. Binganis</option>
                                        <option value="Direktorat Pembinaan Administrasi Peradilan Agama">Dit. Binadmin</option>
                                        <option value="Direktorat Pranata dan Tata Laksana Perkara Perdata Agama">Dit. Pratalak</option>
                                    </select>
                                </div>

                                <!-- Tingkat 2: Unit Kerja (Bagian/Subdit) -->
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                                        Unit Kerja (Eselon III)
                                    </label>
                                    <select 
                                        name="unit_kerja" 
                                        x-model="addUnitKerja"
                                        @change="addSubUnit = ''"
                                        class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs bg-white focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                        <option value="">-- Pilih Unit Kerja --</option>
                                        <template x-for="uk in addUnitList" :key="uk">
                                            <option :value="uk" x-text="uk"></option>
                                        </template>
                                    </select>
                                </div>

                                <!-- Tingkat 3: Bagian / Subbagian (Subbagian/Seksi) -->
                                <div>
                                    <label class="block text-[11px] font-bold text-emerald-800 mb-1 flex items-center">
                                        <span>Bagian / Subbagian</span>
                                        <span class="ml-1 text-[9px] px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-700">Form Bagian</span>
                                    </label>
                                    <select 
                                        name="sub_unit_nama" 
                                        x-model="addSubUnit"
                                        class="w-full px-2.5 py-2 rounded-xl border-2 border-emerald-400 bg-white text-xs focus:ring-2 focus:ring-emerald-600 focus:outline-none font-medium">
                                        <option value="">-- Pilih Bagian/Subbagian --</option>
                                        <template x-for="sub in addSubUnitList" :key="sub">
                                            <option :value="sub" x-text="sub"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>
                        </div>



                        <!-- Kategori & Tahun & Status -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                    Kategori <span class="text-rose-500">*</span>
                                </label>
                                <select 
                                    name="kategori" 
                                    required 
                                    class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                    <option value="Struktural">Struktural</option>
                                    <option value="Fungsional" selected>Fungsional</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                    Tahun <span class="text-rose-500">*</span>
                                </label>
                                <input 
                                    type="number" 
                                    name="tahun" 
                                    required 
                                    value="{{ date('Y') }}"
                                    min="2000"
                                    max="2100"
                                    class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm font-mono text-center focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                    Status <span class="text-rose-500">*</span>
                                </label>
                                <select 
                                    name="status" 
                                    required 
                                    class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                    <option value="aktif" selected>Aktif</option>
                                    <option value="tidak_aktif">Tidak Aktif</option>
                                </select>
                            </div>
                        </div>

                        <!-- Keterangan -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                Catatan / Keterangan
                            </label>
                            <textarea 
                                name="keterangan" 
                                rows="2" 
                                placeholder="Keterangan tambahan (opsional)"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none"></textarea>
                        </div>

                    </div>

                    <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-2">
                        <button type="button" @click="showAddModal = false" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white text-xs font-bold shadow-md transition">
                            Simpan Jabatan Baru
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>

    <!-- MODAL EDIT (UBAH DATA JABATAN) DENGAN FORM BAGIAN -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showEditModal" @click="showEditModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div x-show="showEditModal" class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200">
                
                <template x-if="editingJabatan">
                    <form :action="'{{ url('data-jabatan') }}/' + editingJabatan.id" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="p-6 bg-gradient-to-r from-badilag-950 to-emerald-900 text-white flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-bold text-white">Ubah Data Jabatan</h3>
                                <p class="text-xs text-emerald-200 mt-0.5" x-text="editingJabatan.jabatan"></p>
                            </div>
                            <button type="button" @click="showEditModal = false" class="p-1 rounded-lg text-emerald-200 hover:text-white transition">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="p-6 space-y-4 max-h-[72vh] overflow-y-auto">
                            
                            <!-- Nama Jabatan & Kode Jabatan -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                        Nama Jabatan <span class="text-rose-500">*</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="jabatan" 
                                        x-model="editingJabatan.jabatan"
                                        required 
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                        Kode Jabatan
                                    </label>
                                    <input 
                                        type="text" 
                                        name="kode_jabatan" 
                                        x-model="editingJabatan.kode_jabatan"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                </div>
                            </div>

                            <!-- Struktur 3 Tingkat: Satker, Unit Kerja, Bagian / Subbagian -->
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                                <span class="block text-xs font-bold text-slate-800 uppercase tracking-wider">
                                    Penempatan Organisasi (Hierarki 3 Tingkat)
                                </span>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                                            Satker <span class="text-rose-500">*</span>
                                        </label>
                                        <select 
                                            name="divisi" 
                                            x-model="editingJabatan.divisi"
                                            @change="editingJabatan.unit_kerja = ''; editingJabatan.sub_unit_nama = ''"
                                            required 
                                            class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs bg-white focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                            <option value="Sekretariat Direktorat Jenderal Badan Peradilan Agama">Sekretariat Ditjen</option>
                                            <option value="Direktorat Pembinaan Tenaga Teknis Peradilan Agama">Dit. Binganis</option>
                                            <option value="Direktorat Pembinaan Administrasi Peradilan Agama">Dit. Binadmin</option>
                                            <option value="Direktorat Pranata dan Tata Laksana Perkara Perdata Agama">Dit. Pratalak</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                                            Unit Kerja (Eselon III)
                                        </label>
                                        <select 
                                            name="unit_kerja" 
                                            x-model="editingJabatan.unit_kerja"
                                            @change="editingJabatan.sub_unit_nama = ''"
                                            class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs bg-white focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                            <option value="">-- Pilih Unit Kerja --</option>
                                            <template x-for="uk in editUnitList" :key="uk">
                                                <option :value="uk" x-text="uk" :selected="uk === editingJabatan.unit_kerja"></option>
                                            </template>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-bold text-emerald-800 mb-1 flex items-center">
                                            <span>Bagian / Subbagian</span>
                                            <span class="ml-1 text-[9px] px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-700">Form Bagian</span>
                                        </label>
                                        <select 
                                            name="sub_unit_nama" 
                                            x-model="editingJabatan.sub_unit_nama"
                                            class="w-full px-2.5 py-2 rounded-xl border-2 border-emerald-400 bg-white text-xs focus:ring-2 focus:ring-emerald-600 focus:outline-none font-medium">
                                            <option value="">-- Pilih Bagian/Subbagian --</option>
                                            <template x-for="sub in editSubUnitList" :key="sub">
                                                <option :value="sub" x-text="sub" :selected="sub === editingJabatan.sub_unit_nama"></option>
                                            </template>
                                        </select>
                                    </div>
                                </div>
                            </div>



                            <!-- Kategori & Tahun & Status -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                        Kategori <span class="text-rose-500">*</span>
                                    </label>
                                    <select 
                                        name="kategori" 
                                        x-model="editingJabatan.kategori"
                                        required 
                                        class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                        <option value="Struktural">Struktural</option>
                                        <option value="Fungsional">Fungsional</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                        Tahun <span class="text-rose-500">*</span>
                                    </label>
                                    <input 
                                        type="number" 
                                        name="tahun" 
                                        x-model="editingJabatan.tahun"
                                        required 
                                        min="2000"
                                        max="2100"
                                        class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm font-mono text-center focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                        Status <span class="text-rose-500">*</span>
                                    </label>
                                    <select 
                                        name="status" 
                                        x-model="editingJabatan.status"
                                        required 
                                        class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                                        <option value="aktif">Aktif</option>
                                        <option value="tidak_aktif">Tidak Aktif</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Keterangan -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                    Catatan / Keterangan
                                </label>
                                <textarea 
                                    name="keterangan" 
                                    x-model="editingJabatan.keterangan"
                                    rows="2" 
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none"></textarea>
                            </div>

                        </div>

                        <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-2">
                            <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white text-xs font-bold shadow-md transition">
                                Simpan Perubahan
                            </button>
                        </div>

                    </form>
                </template>

            </div>
        </div>
    </div>

    <!-- MODAL DETAIL (READ DETAIL) -->
    <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showDetailModal" @click="showDetailModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div x-show="showDetailModal" class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-200">
                <template x-if="detailJabatan">
                    <div>
                        <div class="p-6 bg-gradient-to-r from-badilag-950 to-emerald-900 text-white flex items-start justify-between">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-full bg-gold-500/20 text-gold-300 border border-gold-400/40 text-[10px] font-bold uppercase tracking-wider">
                                    Detail Data Jabatan
                                </span>
                                <h3 class="text-lg font-bold text-white mt-1.5 leading-snug" x-text="detailJabatan.jabatan"></h3>
                                <p class="text-xs text-emerald-200 mt-1 font-mono">
                                    Kode: <strong x-text="detailJabatan.kode_jabatan || '-'"></strong>
                                </p>
                            </div>
                            <button type="button" @click="showDetailModal = false" class="p-1 rounded-lg text-emerald-200 hover:text-white transition">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-2.5">
                                <div class="flex items-center justify-between py-1 border-b border-slate-200/70">
                                    <span class="text-slate-500">Nama Jabatan:</span>
                                    <strong class="text-slate-900 text-right" x-text="detailJabatan.jabatan"></strong>
                                </div>
                                <div class="flex items-center justify-between py-1 border-b border-slate-200/70">
                                    <span class="text-slate-500">Kode Jabatan:</span>
                                    <strong class="text-slate-800 font-mono" x-text="detailJabatan.kode_jabatan || '-'"></strong>
                                </div>
                                <div class="flex items-center justify-between py-1 border-b border-slate-200/70">
                                    <span class="text-slate-500">Satker:</span>
                                    <strong class="text-slate-900 text-right" x-text="detailJabatan.division_name || 'Sekretariat Ditjen Badilag'"></strong>
                                </div>
                                <div class="flex items-center justify-between py-1 border-b border-slate-200/70" x-show="detailJabatan.bagian_nama && detailJabatan.bagian_nama !== '-'">
                                    <span class="text-slate-500">Unit Kerja (Eselon III):</span>
                                    <strong class="text-emerald-800 text-right font-semibold" x-text="detailJabatan.bagian_nama"></strong>
                                </div>
                                <div class="flex items-center justify-between py-1 border-b border-slate-200/70" x-show="detailJabatan.sub_unit_nama && detailJabatan.sub_unit_nama !== '-'">
                                    <span class="text-slate-500">Bagian / Subbagian:</span>
                                    <strong class="text-teal-800 text-right font-bold" x-text="detailJabatan.sub_unit_nama"></strong>
                                </div>

                                <div class="flex items-center justify-between py-1 border-b border-slate-200/70">
                                    <span class="text-slate-500">Kategori Jabatan:</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                          :class="detailJabatan.kategori === 'Struktural' || detailJabatan.kategori === 'Pelaksana' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800'"
                                          x-text="detailJabatan.kategori === 'Pelaksana' ? 'Struktural' : (detailJabatan.kategori || 'Fungsional')"></span>
                                </div>
                                <div class="flex items-center justify-between py-1 border-b border-slate-200/70">
                                    <span class="text-slate-500">Tahun:</span>
                                    <strong class="text-slate-700 font-mono" x-text="detailJabatan.tahun || 2026"></strong>
                                </div>
                                <div class="flex items-center justify-between py-1">
                                    <span class="text-slate-500">Status Keaktifan:</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold inline-flex items-center space-x-1"
                                          :class="detailJabatan.status === 'tidak_aktif' ? 'bg-slate-200 text-slate-700' : 'bg-emerald-100 text-emerald-800 border border-emerald-300'">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="detailJabatan.status === 'tidak_aktif' ? 'bg-slate-500' : 'bg-emerald-600'"></span>
                                        <span x-text="detailJabatan.status === 'tidak_aktif' ? 'Tidak Aktif' : 'Aktif'"></span>
                                    </span>
                                </div>
                            </div>

                            <template x-if="detailJabatan.keterangan">
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                                    <span class="font-bold text-slate-700 block mb-0.5">Catatan / Keterangan:</span>
                                    <p x-text="detailJabatan.keterangan"></p>
                                </div>
                            </template>
                        </div>

                        <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-2">
                            <button type="button" @click="showDetailModal = false" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition">
                                Tutup
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function dataJabatanApp() {
        return {
            showAddModal: false,
            showEditModal: false,
            showDetailModal: false,
            
            unitHierarchy: @json($unitHierarchy),
            filterSatker: '{{ request('satker', request('divisi', 'all')) }}',
            filterUnitKerja: '{{ request('unit_kerja', 'all') }}',
            filterSubUnit: '{{ request('sub_unit', 'all') }}',

            addSatker: 'Sekretariat Direktorat Jenderal Badan Peradilan Agama',
            addUnitKerja: '',
            addSubUnit: '',

            editingJabatan: {
                id: null,
                jabatan: '',
                kode_jabatan: '',
                divisi: 'Sekretariat Direktorat Jenderal Badan Peradilan Agama',
                unit_kerja: '',
                sub_unit_nama: '',
                kategori: 'Fungsional',
                tahun: 2026,
                status: 'aktif',
                keterangan: ''
            },
            detailJabatan: null,

            resolveSatkerName(key) {
                const map = {
                    'sekretariat': 'Sekretariat Direktorat Jenderal Badan Peradilan Agama',
                    'binganis': 'Direktorat Pembinaan Tenaga Teknis Peradilan Agama',
                    'binadmin': 'Direktorat Pembinaan Administrasi Peradilan Agama',
                    'pratalak': 'Direktorat Pranata dan Tata Laksana Perkara Perdata Agama',
                };
                return map[key] || key;
            },

            getUnitList(satkerName) {
                if (!satkerName || !this.unitHierarchy[satkerName]) return [];
                return Object.keys(this.unitHierarchy[satkerName]);
            },

            getSubUnitList(satkerName, unitName) {
                if (!satkerName || !unitName || !this.unitHierarchy[satkerName] || !this.unitHierarchy[satkerName][unitName]) {
                    return [];
                }
                return this.unitHierarchy[satkerName][unitName] || [];
            },

            get filterUnitList() {
                if (this.filterSatker === 'all') {
                    let allUnits = [];
                    for (let s in this.unitHierarchy) {
                        allUnits.push(...Object.keys(this.unitHierarchy[s]));
                    }
                    return [...new Set(allUnits)];
                }
                let sFull = this.resolveSatkerName(this.filterSatker);
                return this.getUnitList(sFull);
            },

            get filterSubUnitList() {
                if (this.filterUnitKerja !== 'all') {
                    let sFull = this.resolveSatkerName(this.filterSatker);
                    if (sFull && this.filterSatker !== 'all') {
                        return this.getSubUnitList(sFull, this.filterUnitKerja);
                    }
                    for (let s in this.unitHierarchy) {
                        if (this.unitHierarchy[s][this.filterUnitKerja]) {
                            return this.unitHierarchy[s][this.filterUnitKerja];
                        }
                    }
                }
                let allSubs = [];
                for (let s in this.unitHierarchy) {
                    for (let u in this.unitHierarchy[s]) {
                        allSubs.push(...this.unitHierarchy[s][u]);
                    }
                }
                return [...new Set(allSubs)];
            },

            get addUnitList() {
                return this.getUnitList(this.addSatker);
            },

            get addSubUnitList() {
                return this.getSubUnitList(this.addSatker, this.addUnitKerja);
            },

            get editUnitList() {
                if (!this.editingJabatan) return [];
                return this.getUnitList(this.editingJabatan.divisi);
            },

            get editSubUnitList() {
                if (!this.editingJabatan) return [];
                return this.getSubUnitList(this.editingJabatan.divisi, this.editingJabatan.unit_kerja);
            },

            onFilterSatkerChange(e) {
                this.filterUnitKerja = 'all';
                this.filterSubUnit = 'all';
                e.target.form.submit();
            },

            openAddModal() {
                this.addSatker = 'Sekretariat Direktorat Jenderal Badan Peradilan Agama';
                this.addUnitKerja = '';
                this.addSubUnit = '';
                this.showAddModal = true;
            },

            openEditModal(jab) {
                this.editingJabatan = Object.assign({}, jab);
                if (!this.editingJabatan.kode_jabatan) {
                    this.editingJabatan.kode_jabatan = '';
                }
                let currentDiv = jab.division_name || '';
                if (!currentDiv || currentDiv === 'Sekretariat Direktorat Jenderal') {
                    currentDiv = 'Sekretariat Direktorat Jenderal Badan Peradilan Agama';
                }
                this.editingJabatan.divisi = currentDiv;
                this.editingJabatan.unit_kerja = jab.bagian_nama || '';
                this.editingJabatan.sub_unit_nama = (jab.sub_unit_nama && jab.sub_unit_nama !== '-') ? jab.sub_unit_nama : '';
                if (!this.editingJabatan.kategori) {
                    this.editingJabatan.kategori = 'Fungsional';
                }
                if (!this.editingJabatan.tahun) {
                    this.editingJabatan.tahun = 2026;
                }
                if (!this.editingJabatan.status) {
                    this.editingJabatan.status = 'aktif';
                }
                this.showEditModal = true;
            },

            openDetailModal(jab) {
                this.detailJabatan = jab;
                this.showDetailModal = true;
            }
        };
    }
</script>
@endpush
