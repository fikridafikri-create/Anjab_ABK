@extends('layouts.app')

@section('title', 'Analisis Jabatan (Anjab)')
@section('page_title', 'Modul Analisis Jabatan (Anjab) & Uraian Tugas')

@section('content')
<style>
    [x-cloak] { display: none !important; }
</style>

<div class="space-y-6 max-w-7xl mx-auto" x-data="anjabApp()">
    
    <!-- NOTIFIKASI FLASH -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between shadow-xs">
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-xs font-semibold">Tutup</button>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center justify-between shadow-xs">
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="font-medium">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 text-xs font-semibold">Tutup</button>
        </div>
    @endif

    @if (session('info'))
        <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-800 text-sm flex items-center justify-between shadow-xs">
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-blue-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="font-medium">{{ session('info') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-blue-600 hover:text-blue-900 text-xs font-semibold">Tutup</button>
        </div>
    @endif

    <!-- HEADER MODUL ANJAB SESUAI SK SEKMA NO. 378/SEK/SK/V/2019 -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold mb-2">
                <span>Keputusan Sekretaris Mahkamah Agung RI No. 378/SEK/SK/V/2019</span>
                <span>&bull;</span>
                <span>17 Butir Informasi Jabatan</span>
                <span>&bull;</span>
                <span class="font-mono">Tahun {{ $tahunDefault }}</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Analisis Jabatan (Anjab) &bull; Ditjen Badilag</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-3xl leading-relaxed">
                Penyusunan Informasi Jabatan, Ikhtisar, Uraian Tugas Pokok, Bahan &amp; Perangkat Kerja, Hasil Kerja, Tanggung Jawab, Wewenang, Korelasi, Lingkungan, Risiko, dan Syarat Jabatan sesuai pedoman baku Mahkamah Agung RI.
            </p>
        </div>
        <div class="flex items-center space-x-2.5 shrink-0 flex-wrap gap-2">
            <button 
                type="button" 
                @click="openSelectJabatanModal()" 
                class="px-4 py-2.5 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs shadow-md transition flex items-center space-x-1.5">
                <svg class="w-4 h-4 text-gold-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Input Analisis Jabatan</span>
            </button>
            <a href="{{ route('abk.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 shadow-xs flex items-center space-x-1.5 transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>Analisis Beban Kerja (ABK)</span>
            </a>
            <a href="{{ route('struktur-organisasi') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 shadow-xs flex items-center space-x-1.5 transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
                <span>Bagan Struktur</span>
            </a>
        </div>
    </div>

    <!-- 5 KARTU STATISTIK FORMASI & DOKUMEN ANJAB -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        
        <!-- Total Formasi Jabatan -->
        <a href="{{ route('anjab.index') }}" class="bg-white hover:bg-slate-50 transition rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Jabatan</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ $stats['total'] }}</h3>
                <span class="text-[10px] text-slate-400">Seluruh Peta Jabatan</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
        </a>

        <!-- Status Ada (Terisi Pemangku) -->
        <a href="{{ route('anjab.index', ['status' => 'ada']) }}" class="bg-white hover:bg-emerald-50/50 transition rounded-2xl p-4 sm:p-5 border border-emerald-200/80 bg-emerald-50/20 shadow-xs flex items-center justify-between {{ request('status') === 'ada' ? 'ring-2 ring-emerald-500' : '' }}">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Jabatan Ada</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-emerald-700 font-mono mt-1">{{ $stats['ada'] }}</h3>
                <span class="text-[10px] text-emerald-600">Terisi Pemangku</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
        </a>

        <!-- Status Tidak Ada (Lowong / Kosong) -->
        <a href="{{ route('anjab.index', ['status' => 'tidak_ada']) }}" class="bg-white hover:bg-amber-50/50 transition rounded-2xl p-4 sm:p-5 border border-amber-200/80 bg-amber-50/20 shadow-xs flex items-center justify-between {{ request('status') === 'tidak_ada' ? 'ring-2 ring-amber-500' : '' }}">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Tidak Ada</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-amber-700 font-mono mt-1">{{ $stats['tidak_ada'] }}</h3>
                <span class="text-[10px] text-amber-600">Kosong / Lowong</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
            </div>
        </a>

        <!-- Dokumen Lengkap -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Anjab Lengkap</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-800 font-mono mt-1">{{ $stats['lengkap'] }}</h3>
                <span class="text-[10px] text-slate-400">Dokumen Selesai</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <!-- Persentase Kelengkapan -->
        <div class="col-span-2 sm:col-span-1 bg-gradient-to-br from-badilag-900 to-emerald-900 text-white rounded-2xl p-4 sm:p-5 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-200">Kelengkapan</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-gold-400 font-mono mt-1">{{ $stats['persentase_lengkap'] }}%</h3>
                <span class="text-[10px] text-emerald-200">{{ $stats['lengkap'] }} dari {{ $stats['total'] }} Dokumen</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-white/10 text-gold-300 border border-white/20 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
        </div>

    </div>

    <!-- FILTER PENCARIAN & SELEKSI SATKER + UNIT KERJA TERPISAH BERDAMPINGAN -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
        <form method="GET" action="{{ route('anjab.index') }}" id="anjabFilterForm" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-3 items-center">
            
            <!-- Input Pencarian (Hanya cari ketika klik tombol Cari) -->
            <div class="md:col-span-3 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input 
                    type="text" 
                    name="q" 
                    value="{{ request('q') }}" 
                    placeholder="Cari nama atau kode jabatan..."
                    class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
            </div>

            <!-- Filter Eselon II (Dropdown 1) -->
            <div class="md:col-span-2">
                <select 
                    name="satker" 
                    x-model="filterSatker"
                    @change="onSatkerChange($event)"
                    class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all">Semua Eselon II</option>
                    <option value="sekretariat" {{ request('satker') === 'sekretariat' ? 'selected' : '' }}>Sekretariat Ditjen</option>
                    <option value="binganis" {{ request('satker') === 'binganis' ? 'selected' : '' }}>Dit. Pembinaan Tenaga Teknis (Binganis)</option>
                    <option value="binadmin" {{ request('satker') === 'binadmin' ? 'selected' : '' }}>Dit. Pembinaan Administrasi (BinAdmin)</option>
                    <option value="pratalak" {{ request('satker') === 'pratalak' ? 'selected' : '' }}>Dit. Pranata &amp; Tata Laksana (Pratalak)</option>
                </select>
            </div>

            <!-- Filter Eselon III Berdampingan (Dropdown 2: Menyesuaikan Eselon II) -->
            <div class="md:col-span-3">
                <select 
                    name="unit_kerja" 
                    x-model="filterUnitKerja"
                    @change="$el.form.submit()"
                    class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all">Semua Eselon III</option>
                    <template x-for="unit in filterUnitList" :key="unit">
                        <option :value="unit" x-text="unit" :selected="unit === filterUnitKerja"></option>
                    </template>
                </select>
            </div>

            <!-- Filter Kategori (Hanya Struktural dan Fungsional) -->
            <div class="md:col-span-2">
                <select 
                    name="kategori" 
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all" {{ request('kategori', 'all') === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                    <option value="Struktural" {{ request('kategori') === 'Struktural' ? 'selected' : '' }}>Struktural</option>
                    <option value="Fungsional" {{ request('kategori') === 'Fungsional' ? 'selected' : '' }}>Fungsional</option>
                </select>
            </div>

            <!-- Filter Status Keberadaan Jabatan (Ada vs Tidak Ada) -->
            <div class="md:col-span-1">
                <select 
                    name="status" 
                    onchange="this.form.submit()"
                    class="w-full px-2 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="ada" {{ request('status') === 'ada' ? 'selected' : '' }}>Ada</option>
                    <option value="tidak_ada" {{ request('status') === 'tidak_ada' ? 'selected' : '' }}>Tidak Ada</option>
                </select>
            </div>

            <!-- Tombol Submit & Reset -->
            <div class="md:col-span-1 flex items-center justify-end space-x-1">
                <button type="submit" class="w-full py-2 px-2.5 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs transition text-center">
                    Cari
                </button>
                @if(request()->hasAny(['q', 'satker', 'unit_kerja', 'kategori', 'status']) && (request('satker') !== 'all' || request('unit_kerja') !== 'all' || request('kategori') !== 'all' || request('status') !== 'all' || request()->filled('q')))
                    <a href="{{ route('anjab.index') }}" 
                       class="py-2 px-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition text-center flex items-center justify-center shrink-0"
                       title="Reset Filter">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- TABEL UTAMA (DESKTOP) & KARTU BERTUMPUK (MOBILE) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h3 class="font-bold text-slate-800 text-sm sm:text-base">
                    Daftar Dokumen Analisis Jabatan (Anjab) &amp; Uraian Tugas
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Menampilkan {{ $jabatans->firstItem() ?? 0 }} - {{ $jabatans->lastItem() ?? 0 }} dari {{ $jabatans->total() }} jabatan &bull; Format Resmi SK Sekma No. 378/SEK/SK/V/2019
                </p>
            </div>
            
            <div class="flex items-center space-x-2 text-xs">
                <span class="text-slate-500">Tampilkan:</span>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 font-bold text-slate-700 font-mono">25 / halaman</span>
            </div>
        </div>

        <!-- 1. TAMPILAN TABEL DESKTOP (LAYAR >= 768px) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200 select-none">
                    <tr>
                        <th class="py-3.5 px-3 text-center w-12 border-r border-slate-200/80">No</th>
                        <th class="py-3.5 px-4 min-w-[240px] border-r border-slate-200/80">Nama Jabatan &amp; Kode</th>
                        <th class="py-3.5 px-4 min-w-[200px] border-r border-slate-200/80">Eselon II &amp; Eselon III</th>
                        <th class="py-3.5 px-3 text-center min-w-[100px] border-r border-slate-200/80">Kategori</th>
                        <th class="py-3.5 px-3 text-center min-w-[110px] border-r border-slate-200/80">Status</th>
                        <th class="py-3.5 px-4 min-w-[260px] border-r border-slate-200/80 text-left">Ringkasan Tugas &amp; Ikhtisar</th>
                        <th class="py-3.5 px-4 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($jabatans as $index => $jab)
                        @php
                            $ut = $jab->uraianTugas;
                            $hasUraian = $ut !== null;
                            $status = $hasUraian ? $ut->status : 'belum_diisi';
                            $tasksCount = $hasUraian ? $ut->tugasPokok->count() : 0;
                            $missing = $hasUraian ? $ut->missing_sections : range(1, 11);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            
                            <!-- No -->
                            <td class="py-3 px-3 text-center text-slate-400 font-mono border-r border-slate-100">
                                {{ ($jabatans->currentPage() - 1) * $jabatans->perPage() + $index + 1 }}
                            </td>

                            <!-- Nama Jabatan & Kode -->
                            <td class="py-3 px-4 border-r border-slate-100">
                                <span class="font-bold text-slate-900 block text-xs leading-snug break-words [overflow-wrap:anywhere]">{{ $jab->nama_jabatan }}</span>
                                @php
                                    $displayKode = $jab->kode_jabatan ?: ($ut?->kode_jabatan ?? null);
                                    $hasRealKode = $displayKode && $displayKode !== '-' && !str_starts_with($displayKode, 'JAB-');
                                @endphp
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    <span class="font-mono text-[10px] {{ $hasRealKode ? 'text-slate-700 bg-slate-100 font-medium' : 'text-slate-400 bg-slate-50' }} px-1.5 py-0.5 rounded border border-slate-200">
                                        {{ $hasRealKode ? $displayKode : '-' }}
                                    </span>
                                </div>
                            </td>

                            <!-- Eselon II & Eselon III -->
                            <td class="py-3 px-4 border-r border-slate-100">
                                <span class="font-medium text-slate-800 block text-xs leading-snug break-words [overflow-wrap:anywhere]">
                                    {{ $jab->resolved_satker_nama }}
                                </span>
                                @if($jab->bagian_nama && $jab->bagian_nama !== $jab->resolved_satker_nama)
                                    <div class="mt-1">
                                        <span class="inline-flex items-center text-[11px] font-semibold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">
                                            {{ $jab->bagian_nama }}
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <!-- Kategori -->
                            <td class="py-3 px-3 text-center border-r border-slate-100">
                                @if($jab->kategori === 'Struktural' || $jab->kategori === 'Pelaksana')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200 shrink-0 whitespace-nowrap">
                                        Struktural
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200 shrink-0 whitespace-nowrap">
                                        Fungsional
                                    </span>
                                @endif
                            </td>

                            <!-- Status Keberadaan (Ada vs Tidak Ada Sesuai Struktur Organisasi) -->
                            <td class="py-3 px-3 text-center border-r border-slate-100">
                                @if(($jab->status_keberadaan ?? '') === 'ada')
                                    <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px] bg-emerald-100 text-emerald-800 border border-emerald-300 shrink-0 whitespace-nowrap inline-flex items-center space-x-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        <span>Ada</span>
                                    </span>
                                    @if(!empty($jab->pemangku_list))
                                        <div class="text-[10px] text-slate-700 mt-1 font-semibold truncate max-w-[130px] mx-auto text-center" title="{{ implode(', ', $jab->pemangku_list) }}">
                                            {{ $jab->pemangku_list[0] }}{{ count($jab->pemangku_list) > 1 ? ' (+'.(count($jab->pemangku_list)-1).')' : '' }}
                                        </div>
                                    @endif
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px] bg-slate-100 text-slate-600 border border-slate-300 shrink-0 whitespace-nowrap inline-flex items-center space-x-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>Tidak Ada</span>
                                    </span>
                                    <div class="text-[9px] text-slate-400 mt-0.5 italic text-center">Kosong / Lowong</div>
                                @endif
                            </td>

                            <!-- Ringkasan Tugas & Ikhtisar -->
                            <td class="py-3 px-4 border-r border-slate-100 text-slate-700">
                                @if($hasUraian && ($ut->ikhtisar || $tasksCount > 0))
                                    <div class="space-y-1">
                                        @if($ut->ikhtisar)
                                            <p class="text-xs text-slate-800 leading-snug line-clamp-2">
                                                {{ $ut->ikhtisar }}
                                            </p>
                                        @elseif($tasksCount > 0)
                                            <p class="text-xs text-slate-800 leading-snug line-clamp-2">
                                                1. {{ $ut->tugasPokok->first()->uraian }}
                                            </p>
                                        @endif
                                        <div class="flex items-center gap-1.5 flex-wrap text-[10px] pt-0.5">
                                            @if($status === 'lengkap')
                                                <span class="inline-flex items-center font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">
                                                    Dokumen Lengkap
                                                </span>
                                            @elseif($status === 'draft')
                                                <span class="inline-flex items-center font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">
                                                    Draft
                                                </span>
                                            @else
                                                <span class="inline-flex items-center font-medium text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">
                                                    Belum Diisi
                                                </span>
                                            @endif

                                            @if($tasksCount > 0)
                                                <span class="inline-flex items-center font-bold text-badilag-800 bg-badilag-50 px-2 py-0.5 rounded-md border border-badilag-200/70">
                                                    {{ $tasksCount }} butir tugas
                                                </span>
                                            @endif
                                            <span class="inline-flex items-center text-slate-600 bg-slate-100 px-2 py-0.5 rounded-md">
                                                Kebutuhan: <strong class="ml-1 text-slate-800">{{ $ut->formatted_kebutuhan }}</strong>
                                            </span>
                                        </div>
                                    </div>
                                @elseif($hasUraian)
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 text-[10px]">
                                            Draft Dokumen
                                        </span>
                                        <p class="text-slate-400 italic text-xs">Belum ada butir tugas</p>
                                    </div>
                                @else
                                    <div class="flex items-center space-x-1.5">
                                        <span class="inline-flex items-center font-medium text-slate-400 bg-slate-50 px-2 py-0.5 rounded-md border border-slate-200 text-[10px]">
                                            Belum Diisi
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center justify-center space-x-1.5">
                                    @if(!$hasUraian)
                                        <!-- Tombol Input (Jika Belum Diisi) -->
                                        <a href="{{ route('uraian-tugas.edit', $jab->id) }}" 
                                           title="Input Analisis Jabatan"
                                           class="px-2.5 py-1 rounded-lg bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs shadow-xs transition flex items-center space-x-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                            <span>Input</span>
                                        </a>
                                    @else
                                        <!-- READ: Tombol Lihat (Pratinjau Dokumen 17 Butir di Tab Baru) -->
                                        <a href="{{ route('uraian-tugas.pratinjau', $jab->id) }}" 
                                           target="_blank"
                                           title="Lihat Pratinjau Dokumen Cetak (17 Butir Anjab)"
                                           class="p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 transition flex items-center justify-center">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>

                                        <!-- UPDATE: Tombol Ubah (Form Edit Anjab) -->
                                        <a href="{{ route('uraian-tugas.edit', $jab->id) }}" 
                                           title="Ubah Data Analisis Jabatan"
                                           class="p-1.5 rounded-lg bg-badilag-50 hover:bg-badilag-100 text-badilag-800 transition flex items-center justify-center">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>

                                        <!-- DELETE: Tombol Hapus Dokumen Anjab -->
                                        <button 
                                            type="button" 
                                            data-url="{{ route('uraian-tugas.destroy', $jab->id) }}"
                                            data-nama="{{ $jab->nama_jabatan }}"
                                            @click="confirmDelete($el)"
                                            title="Hapus Dokumen Analisis Jabatan"
                                            class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 transition flex items-center justify-center">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-500">
                                <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <p class="text-sm font-bold text-slate-700">Dokumen Analisis Jabatan Tidak Ditemukan</p>
                                <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau reset filter.</p>
                                <a href="{{ route('anjab.index') }}" class="mt-3 inline-block px-4 py-2 rounded-xl bg-badilag-800 text-white text-xs font-bold transition">
                                    Reset Filter
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 2. TAMPILAN KARTU BERTUMPUK MOBILE (LAYAR < 768px, TANPA SCROLL HORIZONTAL) -->
        <div class="block md:hidden divide-y divide-slate-100">
            @forelse ($jabatans as $idx => $jab)
                @php
                    $ut = $jab->uraianTugas;
                    $hasUraian = $ut !== null;
                    $status = $hasUraian ? $ut->status : 'belum_diisi';
                    $tasksCount = $hasUraian ? $ut->tugasPokok->count() : 0;
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <span class="text-[10px] font-mono font-bold text-slate-400">
                                #{{ ($jabatans->currentPage() - 1) * $jabatans->perPage() + $idx + 1 }}
                                @php
                                    $displayKodeMob = $jab->kode_jabatan ?: ($ut?->kode_jabatan ?? null);
                                    $hasRealKodeMob = $displayKodeMob && $displayKodeMob !== '-' && !str_starts_with($displayKodeMob, 'JAB-');
                                @endphp
                                &bull; <span class="font-mono">{{ $hasRealKodeMob ? $displayKodeMob : '-' }}</span>
                            </span>
                            <h4 class="text-sm font-bold text-slate-900 leading-snug break-words [overflow-wrap:anywhere] mt-0.5">
                                {{ $jab->nama_jabatan }}
                            </h4>
                            <div class="mt-1 space-y-0.5 text-xs">
                                <p class="text-slate-600"><span class="text-slate-400">Eselon II:</span> <span class="font-medium text-slate-800">{{ $jab->resolved_satker_nama }}</span></p>
                                @if($jab->bagian_nama && $jab->bagian_nama !== $jab->resolved_satker_nama)
                                    <p class="text-slate-600"><span class="text-slate-400">Eselon III:</span> <span class="font-semibold text-emerald-800">{{ $jab->bagian_nama }}</span></p>
                                @endif
                            </div>
                        </div>
                        <div class="shrink-0 flex flex-col items-end gap-1">
                            @if(($jab->status_keberadaan ?? '') === 'ada')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 inline-flex items-center space-x-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                    <span>Ada</span>
                                </span>
                                @if(!empty($jab->pemangku_list))
                                    <span class="text-[10px] text-slate-700 font-semibold truncate max-w-[130px] text-right" title="{{ implode(', ', $jab->pemangku_list) }}">
                                        {{ $jab->pemangku_list[0] }}{{ count($jab->pemangku_list) > 1 ? ' (+'.(count($jab->pemangku_list)-1).')' : '' }}
                                    </span>
                                @endif
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-300 inline-flex items-center space-x-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                    <span>Tidak Ada</span>
                                </span>
                                <span class="text-[9px] text-slate-400 italic">Lowong</span>
                            @endif

                            @if($jab->kategori === 'Struktural' || $jab->kategori === 'Pelaksana')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                    Struktural
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                    Fungsional
                                </span>
                            @endif

                            @if($status === 'lengkap')
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    Dokumen Lengkap
                                </span>
                            @elseif($status === 'draft')
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                    Draft
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Ringkasan Tugas / Ikhtisar Mobile -->
                    @if($hasUraian && ($ut->ikhtisar || $tasksCount > 0))
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs space-y-1.5">
                            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Ringkasan Dokumen:</span>
                            @if($ut->ikhtisar)
                                <p class="text-slate-800 text-xs leading-snug line-clamp-2">
                                    {{ $ut->ikhtisar }}
                                </p>
                            @elseif($tasksCount > 0)
                                <p class="text-slate-800 text-xs leading-snug line-clamp-2">
                                    1. {{ $ut->tugasPokok->first()->uraian }}
                                </p>
                            @endif
                            <div class="flex items-center gap-2 flex-wrap text-[10px] pt-0.5">
                                @if($tasksCount > 0)
                                    <span class="inline-block font-bold text-badilag-800 bg-badilag-50 px-2 py-0.5 rounded-md border border-badilag-200/70">
                                        {{ $tasksCount }} butir tugas
                                    </span>
                                @endif
                                <span class="inline-flex items-center text-slate-600 bg-slate-100 px-2 py-0.5 rounded-md">
                                    Kebutuhan: <strong class="ml-1 text-slate-800">{{ $ut->formatted_kebutuhan }}</strong>
                                </span>
                            </div>
                        </div>
                    @endif

                    <!-- Footer Action Mobile -->
                    <div class="flex items-center justify-end space-x-2 pt-1">
                        @if(!$hasUraian)
                            <a href="{{ route('uraian-tugas.edit', $jab->id) }}" 
                               class="w-full py-2 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs shadow-xs transition flex items-center justify-center space-x-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                <span>Input Analisis Jabatan</span>
                            </a>
                        @else
                            <!-- READ: Tombol Lihat (Pratinjau Cetak di Tab Baru) -->
                            <a href="{{ route('uraian-tugas.pratinjau', $jab->id) }}" 
                               target="_blank"
                               class="flex-1 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition text-center flex items-center justify-center space-x-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Lihat</span>
                            </a>
                            <a href="{{ route('uraian-tugas.edit', $jab->id) }}" 
                               class="flex-1 py-1.5 rounded-xl bg-badilag-50 hover:bg-badilag-100 text-badilag-800 font-bold text-xs transition text-center flex items-center justify-center space-x-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Ubah</span>
                            </a>
                            <button 
                                type="button" 
                                data-url="{{ route('uraian-tugas.destroy', $jab->id) }}"
                                data-nama="{{ $jab->nama_jabatan }}"
                                @click="confirmDelete($el)"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs transition flex items-center space-x-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Hapus</span>
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center text-slate-500">
                    <p class="text-sm font-bold text-slate-700">Dokumen Analisis Jabatan Tidak Ditemukan</p>
                    <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau reset filter.</p>
                    <a href="{{ route('anjab.index') }}" class="mt-3 inline-block px-4 py-2 rounded-xl bg-badilag-800 text-white text-xs font-bold transition">
                        Reset Filter
                    </a>
                </div>
            @endforelse
        </div>

        <!-- PAGINASI HALAMAN -->
        @if ($jabatans->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-200/80 bg-slate-50/50">
                {{ $jabatans->links() }}
            </div>
        @endif

    </div>

    <!-- MODAL PILIH JABATAN UNTUK INPUT ANJAB (CREATE DARI HEADER) -->
    <div 
        x-show="showSelectJabatanModal" 
        x-cloak 
        @keydown.escape.window="closeSelectJabatanModal()"
        class="fixed inset-0 z-50 overflow-y-auto" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div 
                x-show="showSelectJabatanModal" 
                @click="closeSelectJabatanModal()" 
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                aria-hidden="true"
            ></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div 
                x-show="showSelectJabatanModal" 
                @click.outside="closeSelectJabatanModal()"
                class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200"
            >
                <div class="p-6 bg-gradient-to-r from-badilag-950 to-emerald-900 text-white flex items-center justify-between">
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-white">Input Analisis Jabatan Baru</h3>
                        <p class="text-xs text-emerald-200 mt-0.5">Pilih jabatan yang akan diisi dokumen Anjab &amp; uraian tugasnya</p>
                    </div>
                    <button type="button" @click="closeSelectJabatanModal()" class="p-1 rounded-lg text-emerald-200 hover:text-white transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">
                            Pilih Jabatan Target <span class="text-rose-500">*</span>
                        </label>
                        <select 
                            x-model="selectedJabatanId" 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                            @foreach ($allJabatans as $aj)
                                <option value="{{ $aj->id }}">
                                    {{ $aj->nama_jabatan }} ({{ $aj->kategori }} &bull; {{ $aj->resolved_satker_nama }}{{ $aj->bagian_nama ? ' - ' . $aj->bagian_nama : '' }} &bull; Status: {{ ($aj->status_keberadaan ?? '') === 'ada' ? 'Ada' : 'Tidak Ada' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-2">
                    <button type="button" @click="closeSelectJabatanModal()" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition">
                        Batal
                    </button>
                    <button type="button" @click="goToSelectedJabatanEdit()" class="px-5 py-2 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white text-xs font-bold shadow-md transition flex items-center space-x-1.5">
                        <span>Buka Form Input</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS DOKUMEN ANJAB (ALPINE.JS) -->
    <div 
        x-show="showDeleteModal" 
        x-cloak 
        @keydown.escape.window="closeDeleteModal()"
        class="fixed inset-0 z-50 overflow-y-auto" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop Klik di Luar Modal -->
            <div 
                x-show="showDeleteModal" 
                @click="closeDeleteModal()" 
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                aria-hidden="true"
            ></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div 
                x-show="showDeleteModal" 
                @click.outside="closeDeleteModal()"
                class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-200"
            >
                <form id="deleteForm" :action="deleteActionUrl" action="" method="POST">
                    @csrf
                    @method('DELETE')
                    
                    <div class="p-6 bg-gradient-to-r from-rose-950 to-rose-900 text-white flex items-center justify-between">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 rounded-lg bg-rose-500/20 text-rose-300 border border-rose-400/40 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                            <h3 class="text-base font-bold text-white">Konfirmasi Hapus</h3>
                        </div>
                        <button type="button" @click="closeDeleteModal()" class="p-1 rounded-lg text-rose-200 hover:text-white transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-3">
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Apakah Anda yakin ingin menghapus dokumen Analisis Jabatan (Anjab) beserta seluruh uraian tugas pokok untuk jabatan:
                        </p>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900 break-words [overflow-wrap:anywhere]" x-text="deletingJabatanNama"></div>
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 leading-relaxed">
                            <strong>Perhatian:</strong> Tindakan ini hanya menghapus dokumen analisis jabatan dan tugas pokoknya, dan <strong>TIDAK</strong> akan menghapus data master jabatan.
                        </div>
                    </div>

                    <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-2">
                        <button type="button" @click="closeDeleteModal()" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md transition">
                            Ya, Hapus Dokumen Anjab
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PANDUAN 17 BUTIR ANJAB SK SEKMA NO. 378/SEK/SK/V/2019 (FOOTER INFORMATIF) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6">
        <h4 class="font-bold text-slate-900 text-sm flex items-center space-x-2 mb-3">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span>Struktur 17 Butir Formulir Analisis Jabatan (Keputusan Sekretaris Mahkamah Agung RI No. 378/SEK/SK/V/2019)</span>
        </h4>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs text-slate-600">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-bold text-slate-800 block">1 - 4. Identitas</span>
                <p class="text-[11px] text-slate-500 mt-1">Nama Jabatan, Kode, Eselon II, Ikhtisar Jabatan</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-bold text-slate-800 block">5 - 8. Tugas &amp; Sarana</span>
                <p class="text-[11px] text-slate-500 mt-1">Uraian Tugas Pokok, Bahan Kerja, Perangkat Kerja, Hasil Kerja</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-bold text-slate-800 block">9 - 12. Tanggung Jawab</span>
                <p class="text-[11px] text-slate-500 mt-1">Tanggung Jawab, Wewenang, Korelasi Jabatan, Kondisi Lingkungan</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-bold text-slate-800 block">13 - 17. Syarat &amp; Prestasi</span>
                <p class="text-[11px] text-slate-500 mt-1">Risiko Bahaya, Syarat Jabatan, Prestasi Kerja, Kelas Jabatan</p>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function anjabApp() {
        return {
            showDeleteModal: false,
            deleteActionUrl: '',
            deletingJabatanNama: '',

            satkerMap: @json($satkerUnitMap),
            filterSatker: '{{ request('satker', 'all') }}',
            filterUnitKerja: '{{ request('unit_kerja', 'all') }}',

            get allUnitsList() {
                let list = [];
                for (let satker in this.satkerMap) {
                    if (this.satkerMap[satker] && Array.isArray(this.satkerMap[satker])) {
                        list.push(...this.satkerMap[satker]);
                    }
                }
                return [...new Set(list)];
            },

            get filterUnitList() {
                if (this.filterSatker === 'all' || !this.satkerMap[this.filterSatker]) {
                    return this.allUnitsList;
                }
                return this.satkerMap[this.filterSatker] || [];
            },

            onSatkerChange(e) {
                if (this.filterUnitKerja !== 'all' && this.filterSatker !== 'all') {
                    const validUnits = this.satkerMap[this.filterSatker] || [];
                    if (!validUnits.includes(this.filterUnitKerja)) {
                        this.filterUnitKerja = 'all';
                    }
                }
                e.target.form.submit();
            },

            showSelectJabatanModal: false,
            selectedJabatanId: '{{ $allJabatans->first()->id ?? '' }}',

            openSelectJabatanModal() {
                this.showSelectJabatanModal = true;
            },

            closeSelectJabatanModal() {
                this.showSelectJabatanModal = false;
            },

            goToSelectedJabatanEdit() {
                if (this.selectedJabatanId) {
                    window.location.href = '{{ url('uraian-tugas') }}/' + this.selectedJabatanId + '/edit';
                }
            },

            confirmDelete(el) {
                const url = el.getAttribute('data-url') || '';
                const nama = el.getAttribute('data-nama') || '';
                this.deleteActionUrl = url;
                this.deletingJabatanNama = nama;
                
                const form = document.getElementById('deleteForm');
                if (form) {
                    form.action = url;
                }
                this.showDeleteModal = true;
            },

            closeDeleteModal() {
                this.showDeleteModal = false;
                this.deleteActionUrl = '';
                this.deletingJabatanNama = '';
                const form = document.getElementById('deleteForm');
                if (form) {
                    form.action = '';
                }
            }
        };
    }
</script>
@endpush
