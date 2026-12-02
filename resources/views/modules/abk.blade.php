@extends('layouts.app')

@section('title', 'Analisis Beban Kerja (ABK)')
@section('page_title', 'Modul Analisis Beban Kerja (ABK) - Form D')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto" x-data="abkModuleApp()">
    
    <!-- HEADER MODUL ABK SESUAI SK SEKMA NO. 415/SEK/SK/VIII/2019 -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold mb-2">
                <span>Standar Data Resmi Excel Anjab &amp; ABK</span>
                <span>&bull;</span>
                <span>WKE: {{ number_format($wkeTahunan, 0, ',', '.') }} Jam/Tahun ({{ number_format($wkeTahunan * 60, 0, ',', '.') }} Menit)</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Analisis Beban Kerja (ABK) &bull; Form D</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-3xl leading-relaxed">
                Perhitungan Kebutuhan Pejabat/Pegawai, Tingkat Efektivitas dan Efisiensi Jabatan (EJ), serta Prestasi Kerja Jabatan (PJ) di Lingkungan Direktorat Jenderal Badan Peradilan Agama.
            </p>
        </div>
        <div class="flex items-center space-x-3 shrink-0 flex-wrap gap-2">
            <a href="{{ route('rekapitulasi.index') }}" class="px-4 py-2.5 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-semibold text-xs shadow-xs flex items-center space-x-2 transition">
                <svg class="w-4 h-4 text-gold-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span>Rekapitulasi Unit (Form E)</span>
            </a>
            <button onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs border border-slate-300 flex items-center space-x-2 transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Form D</span>
            </button>
        </div>
    </div>

    <!-- 5 KARTU INDIKATOR UTAMA ABK (STANDAR SK SEKMA NO. 415/2019) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        
        <!-- Total Beban Kerja (Jam) -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Beban Kerja Total</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 font-mono mt-1">
                    {{ number_format($stats['total_beban_jam'], 0, ',', '.') }}
                    <span class="text-xs font-normal text-slate-500">Jam</span>
                </h3>
                <span class="text-[10px] text-slate-400">Σ (Volume × Waktu) / Tahun</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-badilag-50 text-badilag-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <!-- Total Kebutuhan Pegawai (Kolom 4) -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-blue-200/80 bg-blue-50/20 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-blue-800">Kebutuhan Formasi</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-blue-700 font-mono mt-1">
                    {{ $stats['total_kebutuhan'] }}
                    <span class="text-xs font-normal text-blue-600">Orang</span>
                </h3>
                <span class="text-[10px] text-blue-600">WKE {{ number_format($wkeTahunan, 0, ',', '.') }} Jam &bull; Struktural = 1 Org</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
        </div>

        <!-- Pegawai Ada / Bezetting (Kolom 5) -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-emerald-200/80 bg-emerald-50/20 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Pegawai Ada (Bezetting)</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-emerald-700 font-mono mt-1">
                    {{ $stats['total_bezetting'] }}
                    <span class="text-xs font-normal text-emerald-600">Orang</span>
                </h3>
                <span class="text-[10px] text-emerald-600">Jumlah Riil Pemangku</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
        </div>

        <!-- Selisih Formasi (+/-) (Kolom 6) -->
        @php
            $isKurang = $stats['total_selisih'] < 0;
            $isLebih = $stats['total_selisih'] > 0;
        @endphp
        <div class="bg-white rounded-2xl p-4 sm:p-5 border {{ $isKurang ? 'border-rose-200/80 bg-rose-50/20' : ($isLebih ? 'border-amber-200/80 bg-amber-50/20' : 'border-slate-200/90') }} shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider {{ $isKurang ? 'text-rose-800' : ($isLebih ? 'text-amber-800' : 'text-slate-500') }}">
                    Selisih (+/-)
                </p>
                <h3 class="text-xl sm:text-2xl font-extrabold font-mono mt-1 {{ $isKurang ? 'text-rose-700' : ($isLebih ? 'text-amber-700' : 'text-slate-800') }}">
                    {{ $stats['total_selisih'] > 0 ? '+' : '' }}{{ $stats['total_selisih'] }}
                    <span class="text-xs font-normal">Orang</span>
                </h3>
                <span class="text-[10px] {{ $isKurang ? 'text-rose-600' : ($isLebih ? 'text-amber-600' : 'text-slate-400') }}">
                    {{ $isKurang ? 'Kekurangan Formasi' : ($isLebih ? 'Kelebihan Formasi' : 'Formasi Berimbang') }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl {{ $isKurang ? 'bg-rose-100 text-rose-700' : ($isLebih ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600') }} flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
            </div>
        </div>

        <!-- Efisiensi Rata-Rata (EJ) & Prestasi Kerja (PJ) -->
        <div class="col-span-2 sm:col-span-1 bg-gradient-to-br from-badilag-900 to-emerald-950 text-white rounded-2xl p-4 sm:p-5 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-200">Rata-rata EJ &bull; PJ</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-gold-400 font-mono mt-1">
                    {{ number_format($stats['rata_rata_ej'], 2, ',', '.') }}
                    <span class="text-xs px-2 py-0.5 rounded bg-white/20 text-white font-bold ml-1">
                        {{ $stats['rata_rata_ej'] > 1.0 ? 'A' : ($stats['rata_rata_ej'] >= 0.9 ? 'B' : ($stats['rata_rata_ej'] >= 0.7 ? 'C' : ($stats['rata_rata_ej'] >= 0.5 ? 'D' : 'E'))) }}
                    </span>
                </h3>
                <span class="text-[10px] text-emerald-200">
                    {{ $stats['rata_rata_ej'] > 1.0 ? 'Sangat Baik' : ($stats['rata_rata_ej'] >= 0.9 ? 'Baik' : ($stats['rata_rata_ej'] >= 0.7 ? 'Cukup' : ($stats['rata_rata_ej'] >= 0.5 ? 'Sedang' : 'Kurang'))) }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-white/10 text-gold-300 border border-white/20 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
            </div>
        </div>

    </div>

    <!-- FILTER PENCARIAN & SELEKSI SATKER + UNIT KERJA TERPISAH BERDAMPINGAN -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
        <form method="GET" action="{{ route('abk.index') }}" id="abkFilterForm" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-3 items-center">
            
            <!-- Input Pencarian -->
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

            <!-- Filter Kategori / Keberadaan (Semua Kategori, Ada, Tidak Ada) -->
            <div class="md:col-span-2">
                <select 
                    name="kategori" 
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all" {{ request('kategori', 'all') === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                    <option value="ada" {{ request('kategori') === 'ada' ? 'selected' : '' }}>Ada</option>
                    <option value="tidak_ada" {{ request('kategori') === 'tidak_ada' ? 'selected' : '' }}>Tidak Ada</option>
                </select>
            </div>

            <!-- Filter Status Formasi / Prestasi (PJ) -->
            <div class="md:col-span-1">
                <select 
                    name="status_formasi" 
                    onchange="this.form.submit()"
                    class="w-full px-2 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all" {{ request('status_formasi', 'all') === 'all' ? 'selected' : '' }}>Formasi</option>
                    <option value="kurang" {{ request('status_formasi') === 'kurang' ? 'selected' : '' }}>Kurang (-)</option>
                    <option value="lebih" {{ request('status_formasi') === 'lebih' ? 'selected' : '' }}>Lebih (+)</option>
                    <option value="pas" {{ request('status_formasi') === 'pas' ? 'selected' : '' }}>Sesuai (=)</option>
                    <option value="lowong" {{ request('status_formasi') === 'lowong' ? 'selected' : '' }}>Lowong</option>
                </select>
            </div>

            <!-- Tombol Cari & Reset Filter -->
            <div class="md:col-span-1 flex items-center justify-end space-x-1">
                <button type="submit" class="w-full py-2 px-2.5 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs transition text-center">
                    Cari
                </button>
                @if(request()->hasAny(['q', 'satker', 'unit_kerja', 'kategori', 'status_formasi', 'pj']) && (request('satker') !== 'all' || request('unit_kerja') !== 'all' || request('kategori') !== 'all' || request('status_formasi') !== 'all' || request()->filled('q')))
                    <a href="{{ route('abk.index') }}" 
                       class="py-2 px-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition text-center flex items-center justify-center shrink-0"
                       title="Reset Filter">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- TABEL UTAMA FORM D: STANDAR RESMI SK SEKMA NO. 415/SEK/SK/VIII/2019 (KOLOM 1 - 9) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-slate-200/80 flex items-center justify-between flex-wrap gap-2 bg-slate-50/50">
            <div>
                <h3 class="font-bold text-slate-800 text-sm sm:text-base flex items-center space-x-2">
                    <span>Tabel Form D &bull; Perhitungan Kebutuhan Pejabat / Pegawai</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Menampilkan {{ $jabatans->firstItem() ?? 0 }} - {{ $jabatans->lastItem() ?? 0 }} dari {{ $jabatans->total() }} jabatan
                </p>
            </div>
            <div class="flex items-center space-x-2 text-xs">
                <span class="text-slate-500">Tampilkan:</span>
                <select onchange="window.location.href = this.value" class="px-2 py-1 rounded-lg border border-slate-300 text-xs bg-white font-medium focus:ring-1 focus:ring-badilag-600">
                    @foreach([25, 50, 100] as $sz)
                        <option value="{{ request()->fullUrlWithQuery(['per_page' => $sz]) }}" {{ (request('per_page', 25) == $sz) ? 'selected' : '' }}>
                            {{ $sz }} / hal
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200 select-none">
                    <tr>
                        <th class="py-3.5 px-3 text-center w-12 border-r border-slate-200/80">No<br><span class="text-[10px] font-normal text-slate-400">(1)</span></th>
                        <th class="py-3.5 px-4 min-w-[240px] border-r border-slate-200/80">Nama Jabatan<br><span class="text-[10px] font-normal text-slate-400">(2)</span></th>
                        <th class="py-3.5 px-3 text-right min-w-[120px] border-r border-slate-200/80">
                            Beban Kerja<br><span class="text-[10px] font-normal text-slate-400">(3) [Jam]</span>
                        </th>
                        <th class="py-3.5 px-3 text-center min-w-[120px] border-r border-slate-200/80 bg-blue-50/40 text-blue-900">
                            Kebutuhan Pegawai<br><span class="text-[10px] font-normal text-blue-700">(4) [Kol 3 / {{ number_format($wkeTahunan, 0, ',', '.') }}]</span>
                        </th>
                        <th class="py-3.5 px-3 text-center min-w-[110px] border-r border-slate-200/80 bg-emerald-50/40 text-emerald-900">
                            Pegawai Ada<br><span class="text-[10px] font-normal text-emerald-700">(5) [Bezetting]</span>
                        </th>
                        <th class="py-3.5 px-3 text-center min-w-[90px] border-r border-slate-200/80">
                            +/-<br><span class="text-[10px] font-normal text-slate-400">(6) [Kol 5 - 4]</span>
                        </th>
                        <th class="py-3.5 px-3 text-center min-w-[90px] border-r border-slate-200/80 bg-amber-50/40 text-amber-900">
                            EJ<br><span class="text-[10px] font-normal text-amber-700">(7)</span>
                        </th>
                        <th class="py-3.5 px-3 text-center min-w-[100px] border-r border-slate-200/80 bg-purple-50/40 text-purple-900">
                            PJ<br><span class="text-[10px] font-normal text-purple-700">(8)</span>
                        </th>
                        <th class="py-3.5 px-3 min-w-[130px] border-r border-slate-200/80">
                            Keterangan<br><span class="text-[10px] font-normal text-slate-400">(9)</span>
                        </th>
                        <th class="py-3.5 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse ($jabatans as $index => $jab)
                        @php
                            $bebanJam = $jab->beban_kerja_jam;
                            $kebFloat = $jab->kebutuhan_float;
                            $kebRounded = $jab->kebutuhan_pegawai;
                            $bezetting = $jab->bezetting_pegawai;
                            $selisih = $jab->selisih_pegawai;
                            $ej = $jab->ej;
                            $pj = $jab->pj;
                            $pjLabel = $jab->pj_label;
                            $pjBadge = $jab->pj_badge_class;
                            $ket = $jab->keterangan_abk;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition group" id="row-jabatan-{{ $jab->id }}">
                            
                            <!-- (1) No -->
                            <td class="py-3 px-3 text-center text-slate-400 font-mono border-r border-slate-100">
                                {{ $jabatans->firstItem() + $index }}
                            </td>

                            <!-- (2) Nama Jabatan -->
                            <td class="py-3 px-4 border-r border-slate-100">
                                <div class="font-bold text-slate-900 text-xs leading-snug">
                                    {{ $jab->nama_jabatan }}
                                </div>
                                <div class="flex items-center space-x-1.5 mt-1 text-[11px] text-slate-500 flex-wrap gap-1">
                                    @php
                                        $displayKodeAbk = $jab->kode_jabatan;
                                        $hasRealKodeAbk = $displayKodeAbk && $displayKodeAbk !== '-' && !str_starts_with($displayKodeAbk, 'JAB-');
                                    @endphp
                                    <span class="font-mono text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded text-[10px]">
                                        {{ $hasRealKodeAbk ? $displayKodeAbk : '-' }}
                                    </span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="text-slate-600">{{ $jab->bagian_nama ?: $jab->resolved_satker_nama }}</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold
                                        {{ $jab->kategori === 'Struktural' ? 'bg-indigo-50 text-indigo-700' : ($jab->kategori === 'Fungsional' ? 'bg-purple-50 text-purple-700' : 'bg-slate-100 text-slate-600') }}">
                                        {{ $jab->kategori }}
                                    </span>
                                    <span class="text-slate-300">&bull;</span>
                                    @if(($jab->status_keberadaan ?? '') === 'ada')
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 inline-flex items-center space-x-1" title="Posisi Terisi Pegawai Sesuai Struktur Organisasi">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            <span>Ada</span>
                                        </span>
                                        @if(!empty($jab->pemangku_list))
                                            <span class="text-[10px] text-slate-600 font-medium truncate max-w-[120px]" title="{{ implode(', ', $jab->pemangku_list) }}">
                                                ({{ $jab->pemangku_list[0] }}{{ count($jab->pemangku_list) > 1 ? ' +' . (count($jab->pemangku_list) - 1) : '' }})
                                            </span>
                                        @endif
                                    @else
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500 border border-slate-200 inline-flex items-center space-x-1" title="Posisi Belum Terisi Pegawai Sesuai Struktur Organisasi">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            <span>Tidak Ada</span>
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- (3) Beban Kerja (Jam) -->
                            <td class="py-3 px-3 text-right font-mono font-bold text-slate-800 border-r border-slate-100" id="beban-col-{{ $jab->id }}">
                                @if($bebanJam > 0)
                                    <div>{{ number_format($bebanJam, 2, ',', '.') }}</div>
                                    <div class="text-[10px] font-normal text-slate-400">
                                        {{ number_format($bebanJam * 60, 0, ',', '.') }} mnt
                                    </div>
                                @else
                                    <span class="text-slate-300 font-normal italic">0 Jam</span>
                                @endif
                            </td>

                            <!-- (4) Kebutuhan Pegawai (Jam / WKE; Struktural = 1 Org) -->
                            <td class="py-3 px-3 text-center border-r border-slate-100 bg-blue-50/20" id="keb-col-{{ $jab->id }}">
                                @if($bebanJam > 0)
                                    <div class="font-mono font-bold text-blue-900 text-xs">
                                        {{ number_format($kebFloat, 2, ',', '.') }}
                                    </div>
                                    <div class="text-[10px] font-semibold text-blue-700 mt-0.5">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-blue-100 text-blue-800 font-bold">
                                            {{ $kebRounded }} Orang
                                        </span>
                                    </div>
                                    @if($jab->kategori === 'Struktural' && round(round($kebFloat, 2), 0, PHP_ROUND_HALF_UP) > 1)
                                        <div class="text-[9px] text-indigo-600 font-semibold mt-0.5" title="Jabatan Pimpinan Struktural hanya 1 orang sesuai struktur organisasi">
                                            Dikunci 1 Org (Struktural)
                                        </div>
                                    @endif
                                @else
                                    <span class="text-slate-300 font-mono">0 Orang</span>
                                @endif
                            </td>

                            <!-- (5) Pegawai Yang Ada (Bezetting) -->
                            <td class="py-3 px-3 text-center border-r border-slate-100 bg-emerald-50/20">
                                <button 
                                    type="button"
                                    @click="openEditBezettingModal({{ $jab->id }}, '{{ addslashes($jab->nama_jabatan) }}', {{ $bezetting }})"
                                    onclick="openEditBezettingModalFallback({{ $jab->id }}, '{{ addslashes($jab->nama_jabatan) }}', {{ $bezetting }})"
                                    class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg border border-emerald-300 bg-white hover:bg-emerald-50 text-emerald-800 font-mono font-bold text-xs transition shadow-xs cursor-pointer group-hover:border-emerald-400"
                                    title="Klik untuk ubah jumlah pegawai yang ada (bezetting)">
                                    <span id="bezetting-val-{{ $jab->id }}">{{ $bezetting }}</span>
                                    <span class="text-[10px] font-normal text-emerald-600">Org</span>
                                    <svg class="w-3 h-3 text-emerald-500 opacity-60 group-hover:opacity-100" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </button>
                            </td>

                            <!-- (6) Lebih / Kurang (+/-) -->
                            <td class="py-3 px-3 text-center font-mono border-r border-slate-100" id="selisih-col-{{ $jab->id }}">
                                @if($selisih < 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold">
                                        {{ $selisih }}
                                    </span>
                                @elseif($selisih > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-xs font-bold">
                                        +{{ $selisih }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-50 text-slate-600 border border-slate-200 text-xs font-semibold">
                                        0
                                    </span>
                                @endif
                            </td>

                            <!-- (7) Efektivitas & Efisiensi Jabatan (EJ) -->
                            <td class="py-3 px-3 text-center font-mono border-r border-slate-100 bg-amber-50/20" id="ej-col-{{ $jab->id }}">
                                @if($ej !== null)
                                    <span class="text-slate-800 text-xs font-bold">{{ number_format($ej, 2, ',', '.') }}</span>
                                    <div class="text-[10px] text-slate-500 font-medium">
                                        {{ round($ej * 100) }}%
                                    </div>
                                @else
                                    <span class="text-slate-300 font-normal">-</span>
                                @endif
                            </td>

                            <!-- (8) Prestasi Kerja Jabatan (PJ) -->
                            <td class="py-3 px-3 text-center border-r border-slate-100 bg-purple-50/20" id="pj-col-{{ $jab->id }}">
                                @if($pj !== '-')
                                    <div class="flex flex-col items-center justify-center">
                                        <span class="w-6 h-6 rounded-md flex items-center justify-center font-extrabold text-xs border {{ $pjBadge }}">
                                            {{ $pj }}
                                        </span>
                                        <span class="text-[10px] font-medium text-slate-500 mt-0.5 whitespace-nowrap">
                                            {{ $pjLabel }}
                                        </span>
                                    </div>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] bg-slate-100 text-slate-500">
                                        -
                                    </span>
                                @endif
                            </td>

                            <!-- (9) Keterangan -->
                            <td class="py-3 px-3 text-xs border-r border-slate-100" id="ket-col-{{ $jab->id }}">
                                <span class="font-semibold {{ $selisih < 0 ? 'text-rose-700' : ($selisih > 0 ? 'text-blue-700' : 'text-slate-600') }}">
                                    {{ $ket }}
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td class="py-3 px-3 text-center space-x-1 shrink-0">
                                <button 
                                    type="button"
                                    @click="openFormCModal({{ $jab->id }})"
                                    onclick="openFormCModalFallback({{ $jab->id }})"
                                    class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-badilag-800 transition shadow-2xs cursor-pointer"
                                    title="Lihat Rincian Beban Kerja Tugas Pokok (Form C)">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </button>
                                <button 
                                    type="button" 
                                    @click="openInputABKModal({{ $jab->id }})" 
                                    onclick="openInputABKModalFallback({{ $jab->id }})"
                                    class="p-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 transition inline-block shadow-2xs cursor-pointer"
                                    title="Input / Hitung Nilai Beban Kerja (Jumlah Hasil & Waktu)">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <p class="font-bold text-slate-600 text-sm">Tidak ada data jabatan ditemukan</p>
                                    <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau filter Eselon II / Eselon III.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($jabatans->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-200/80 bg-slate-50/50 flex items-center justify-between">
                <span class="text-xs text-slate-500">
                    Menampilkan <strong>{{ $jabatans->firstItem() }}</strong> - <strong>{{ $jabatans->lastItem() }}</strong> dari <strong>{{ $jabatans->total() }}</strong> baris
                </span>
                <div>
                    {{ $jabatans->links() }}
                </div>
            </div>
        @endif

    </div>

    <!-- PANDUAN RUMUS SK SEKMA NO. 415/SEK/SK/VIII/2019 (FOOTER INFORMATIF) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6">
        <h4 class="font-bold text-slate-900 text-sm flex items-center space-x-2 mb-3">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Pedoman Rumus &amp; Kriteria Penilaian ABK (Keputusan Sekretaris Mahkamah Agung RI No. 415/SEK/SK/VIII/2019)</span>
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-slate-600">
            
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                <p class="font-bold text-slate-800">1. Waktu Kerja Efektif (WKE)</p>
                <p class="text-[11px] leading-relaxed">
                    Jam kerja efektif harian sesuai dokumen Excel = <strong>5,5 Jam/Hari (330 Menit)</strong>.<br>
                    Hari kerja efektif per tahun = 235 hari.<br>
                    <strong>WKE Tahunan &approx; {{ number_format($wkeTahunan, 0, ',', '.') }} Jam ({{ number_format($wkeTahunan * 60, 0, ',', '.') }} Menit)</strong>.
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                <p class="font-bold text-slate-800">2. Rumus Form D Kolom 4 &amp; 7</p>
                <p class="text-[11px] leading-relaxed">
                    <strong>Kebutuhan Pegawai (Kol 4)</strong> = Beban Kerja Jabatan (Jam) / {{ number_format($wkeTahunan, 0, ',', '.') }} Jam (<em>Struktural dikunci 1 Orang</em>).<br>
                    <strong>Selisih (Kol 6)</strong> = Kolom 5 - Kolom 4.<br>
                    <strong>EJ (Kol 7)</strong> = Beban Kerja (Jam) / (Bezetting &times; {{ number_format($wkeTahunan, 0, ',', '.') }} Jam).
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                <p class="font-bold text-slate-800">3. Tingkat Prestasi Kerja Jabatan (PJ)</p>
                <div class="text-[11px] space-y-0.5">
                    <div>&bull; <strong>EJ &gt; 1,00</strong> : <span class="font-bold text-emerald-700">A (Sangat Baik)</span></div>
                    <div>&bull; <strong>0,90 &le; EJ &le; 1,00</strong> : <span class="font-bold text-blue-700">B (Baik)</span></div>
                    <div>&bull; <strong>0,70 &le; EJ &le; 0,89</strong> : <span class="font-bold text-amber-700">C (Cukup)</span></div>
                    <div>&bull; <strong>0,50 &le; EJ &le; 0,69</strong> : <span class="font-bold text-orange-700">D (Sedang)</span></div>
                    <div>&bull; <strong>EJ &lt; 0,50</strong> : <span class="font-bold text-rose-700">E (Kurang)</span></div>
                </div>
            </div>

        </div>
    </div>

    <!-- MODAL EDIT BEZETTING PEGAWAI (QUICK AJAX) -->
    <div 
        id="modalEditBezetting"
        x-show="showBezettingModal" 
        x-cloak 
        style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
        @click.self="closeBezetting()"
        onclick="if(event.target === this) closeBezettingModalFallback()"
        @keydown.escape.window="closeBezetting()">
        
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200" @click.stop>
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-sm sm:text-base flex items-center space-x-2">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Ubah Jumlah Pegawai (Bezetting)</span>
                </h3>
                <button 
                    type="button"
                    @click="closeBezetting()" 
                    onclick="closeBezettingModalFallback()"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer"
                    title="Tutup (Esc)">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form @submit.prevent="submitBezettingUpdate()" id="formEditBezetting" onsubmit="event.preventDefault(); submitBezettingUpdateFallback();" class="mt-4 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Jabatan:</label>
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800" id="bezettingModalNamaJabatan" x-text="editJabatanNama"></div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Pegawai Yang Ada Saat Ini (Orang):</label>
                    <input 
                        type="number" 
                        min="0" 
                        max="999" 
                        id="bezettingModalInput"
                        x-model.number="editBezettingVal" 
                        required
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-300 font-mono font-bold text-base focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    <p class="text-[11px] text-slate-400 mt-1">
                        Sesuai SK Sekma No. 415/2019 Form D Kolom (5). Sistem akan langsung menghitung ulang Selisih (+/-), EJ (Kolom 7), dan PJ (Kolom 8).
                    </p>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button 
                        type="button" 
                        @click="closeBezetting()" 
                        onclick="closeBezettingModalFallback()"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        id="bezettingSubmitBtn"
                        :disabled="isSubmittingBezetting"
                        class="px-5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs shadow-xs transition flex items-center space-x-1.5 cursor-pointer">
                        <span id="bezettingBtnText" x-show="!isSubmittingBezetting">Simpan Perubahan</span>
                        <span id="bezettingBtnLoading" x-show="isSubmittingBezetting" style="display: none;">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL RINCIAN TUGAS POKOK (FORM C / FORM A) -->
    <div 
        id="modalFormC"
        x-show="showFormCModal" 
        x-cloak 
        style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
        @click.self="closeFormC()"
        onclick="if(event.target === this) closeFormCModalFallback()"
        @keydown.escape.window="closeFormC()">
        
        <div class="bg-white rounded-2xl max-w-4xl w-full p-6 shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col" @click.stop>
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 shrink-0">
                <div>
                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">Form C &bull; Rekapitulasi Beban Kerja</span>
                    <h3 class="font-bold text-slate-900 text-base sm:text-lg mt-0.5" id="formCJabatanNama" x-text="formCJabatan?.nama || 'Rincian Tugas Pokok'"></h3>
                    <p class="text-xs text-slate-500" id="formCJabatanSub" x-text="(formCJabatan?.satker || '') + ' • ' + (formCJabatan?.bagian || '')"></p>
                </div>
                <button 
                    type="button"
                    @click="closeFormC()" 
                    onclick="closeFormCModalFallback()"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer"
                    title="Tutup (Esc)">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Loading State -->
            <div id="formCLoading" x-show="isLoadingFormC" class="py-16 text-center text-slate-400">
                <svg class="w-8 h-8 mx-auto animate-spin text-badilag-600 mb-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <p class="text-xs font-medium">Memuat rincian butir tugas...</p>
            </div>

            <!-- Konten Tabel Form C (Responsif dengan Horisontal Scroll pada Layar HP) -->
            <div id="formCTableContainer" x-show="!isLoadingFormC" class="overflow-auto flex-1 my-4 border border-slate-200 rounded-xl">
                <table class="w-full min-w-[640px] text-left text-xs border-collapse">
                    <thead class="bg-slate-100 text-slate-700 font-bold sticky top-0 border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3 text-center w-10">No</th>
                            <th class="py-2.5 px-3">Rincian Tugas / Kegiatan</th>
                            <th class="py-2.5 px-3">Satuan</th>
                            <th class="py-2.5 px-3 text-right">Volume</th>
                            <th class="py-2.5 px-3 text-right">Norma (Jam)</th>
                            <th class="py-2.5 px-3 text-right bg-emerald-50 text-emerald-900">Beban (Jam)</th>
                            <th class="py-2.5 px-3 text-right bg-blue-50 text-blue-900">Kebutuhan</th>
                        </tr>
                    </thead>
                    <tbody id="formCTasksBody" class="divide-y divide-slate-100 text-slate-700">
                        <template x-for="task in formCTasks" :key="task.no">
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-2.5 px-3 text-center font-mono text-slate-400" x-text="task.no"></td>
                                <td class="py-2.5 px-3 font-medium text-slate-800" x-text="task.uraian"></td>
                                <td class="py-2.5 px-3 text-slate-500" x-text="task.satuan_hasil"></td>
                                <td class="py-2.5 px-3 text-right font-mono" x-text="task.volume"></td>
                                <td class="py-2.5 px-3 text-right font-mono" x-text="task.waktu_jam + ' Jam'"></td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700 bg-emerald-50/30" x-text="task.beban_jam + ' Jam'"></td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-blue-700 bg-blue-50/30" x-text="task.kebutuhan"></td>
                            </tr>
                        </template>
                        <tr x-show="formCTasks.length === 0" id="formCEmptyRow">
                            <td colspan="7" class="py-8 text-center text-slate-400">Belum ada rincian tugas pokok yang diinput.</td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-slate-100 font-bold text-slate-900 border-t border-slate-200">
                        <tr>
                            <td colspan="5" class="py-3 px-3 text-right uppercase text-xs">Total Beban Kerja Jabatan (Jam):</td>
                            <td class="py-3 px-3 text-right font-mono text-sm text-emerald-800 bg-emerald-100/60" id="formCFootBeban" x-text="(formCJabatan?.beban_jam || 0) + ' Jam'"></td>
                            <td class="py-3 px-3 text-right font-mono text-sm text-blue-800 bg-blue-100/60" id="formCFootKeb" x-text="(formCJabatan?.kebutuhan_float || 0) + ' Org'"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100 shrink-0 text-xs">
                <span class="text-slate-500">
                    Kebutuhan Dihitung dengan WKE = <strong>{{ number_format($wkeTahunan, 0, ',', '.') }} Jam/Tahun</strong> (Jabatan Struktural = 1 Orang)
                </span>
                <div class="flex items-center space-x-2">
                    <button 
                        type="button" 
                        @click="switchToInputABK()" 
                        class="px-4 py-2 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold transition flex items-center space-x-1.5 shadow-xs cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-gold-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Input / Ubah Nilai ABK</span>
                    </button>
                    <button 
                        type="button" 
                        @click="closeFormC()" 
                        onclick="closeFormCModalFallback()"
                        class="px-5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition cursor-pointer text-center">
                        Tutup
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- MODAL INPUT / HITUNG BEBAN KERJA (FORM C) KHUSUS MODUL ABK -->
    <div 
        id="modalInputBebanKerja"
        x-show="showInputBebanKerjaModal" 
        x-cloak 
        style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
        @click.self="closeInputBebanKerja()"
        onclick="if(event.target === this) closeInputBebanKerjaFallback()"
        @keydown.escape.window="closeInputBebanKerja()">
        
        <div class="bg-white rounded-2xl max-w-5xl w-full p-6 shadow-2xl border border-slate-200 max-h-[92vh] flex flex-col" @click.stop>
            
            <!-- Header Modal Input ABK -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100 shrink-0">
                <div>
                    <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wider mb-1">
                        <span>Form C &bull; Analisis Beban Kerja (ABK)</span>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base sm:text-lg" id="inputABKJabatanNama" x-text="inputABKJabatan?.nama || 'Input Analisis Beban Kerja'"></h3>
                    <p class="text-xs text-slate-500" id="inputABKJabatanSub" x-text="(inputABKJabatan?.satker || '') + ' • ' + (inputABKJabatan?.bagian || '')"></p>
                </div>
                
                <div class="flex items-center space-x-3">
                    <!-- Parameter Waktu Kerja Efektif (WKE) -->
                    <div class="flex items-center space-x-2 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-200 text-xs">
                        <label class="font-bold text-slate-700 whitespace-nowrap">WKE Tahunan:</label>
                        <input 
                            type="number" 
                            id="inputABKWkeInput"
                            x-model.number="inputABKWke"
                            min="1" 
                            step="1"
                            class="w-20 px-2 py-1 text-xs font-mono font-bold text-center rounded-lg border border-slate-300 focus:ring-1 focus:ring-badilag-600 focus:outline-none bg-white">
                        <span class="text-slate-500 font-semibold">Jam/Thn</span>
                    </div>

                    <button 
                        type="button"
                        @click="closeInputBebanKerja()" 
                        onclick="closeInputBebanKerjaFallback()"
                        class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer"
                        title="Tutup (Esc)">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <!-- Loading State -->
            <div id="inputABKLoading" x-show="isLoadingInputABK" class="py-16 text-center text-slate-400">
                <svg class="w-8 h-8 mx-auto animate-spin text-emerald-600 mb-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <p class="text-xs font-medium">Memuat butir tugas pokok...</p>
            </div>

            <!-- Tabel Input ABK (Jumlah Hasil & Waktu Jam) -->
            <div id="inputABKTableContainer" x-show="!isLoadingInputABK" class="overflow-auto flex-1 my-4 border border-slate-200 rounded-xl">
                <table class="w-full min-w-[760px] text-left text-xs border-collapse">
                    <thead class="bg-slate-100 text-slate-700 font-bold sticky top-0 border-b border-slate-200 z-10 select-none">
                        <tr>
                            <th class="py-2.5 px-3 text-center w-12 border-r border-slate-200">No</th>
                            <th class="py-2.5 px-4 min-w-[240px] border-r border-slate-200">Uraian Tugas Pokok</th>
                            <th class="py-2.5 px-3 w-32 border-r border-slate-200">Satuan Hasil</th>
                            <th class="py-2.5 px-3 text-center w-28 border-r border-slate-200 bg-amber-50/50 text-amber-900">
                                Jumlah Hasil<br><span class="text-[10px] font-normal text-amber-700">(Volume / Thn)</span>
                            </th>
                            <th class="py-2.5 px-3 text-center w-28 border-r border-slate-200 bg-amber-50/50 text-amber-900">
                                Waktu (Jam)<br><span class="text-[10px] font-normal text-amber-700">(Penyelesaian)</span>
                            </th>
                            <th class="py-2.5 px-3 text-center w-28 border-r border-slate-200 bg-emerald-50/40 text-emerald-900">
                                Beban Kerja<br><span class="text-[10px] font-normal text-emerald-700">(Vol × Jam)</span>
                            </th>
                            <th class="py-2.5 px-3 text-center w-24 bg-blue-50/40 text-blue-900">
                                Kebutuhan<br><span class="text-[10px] font-normal text-blue-700">(Pegawai)</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody id="inputABKTasksBody" class="divide-y divide-slate-100 text-slate-700 bg-white">
                        <template x-for="(task, idx) in inputABKTasks" :key="task.id || idx">
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-400 border-r border-slate-100" x-text="idx + 1"></td>
                                <td class="py-2.5 px-4 font-medium text-slate-800 leading-snug border-r border-slate-100" x-text="task.uraian"></td>
                                <td class="py-2.5 px-3 text-slate-600 border-r border-slate-100">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px] font-semibold" x-text="task.satuan_hasil || 'Dokumen'"></span>
                                </td>
                                <!-- Input Jumlah Hasil (Volume) -->
                                <td class="py-2 px-2.5 text-center border-r border-slate-100 bg-amber-50/20">
                                    <input 
                                        type="number" 
                                        step="any" 
                                        min="0"
                                        x-model.number="task.volume"
                                        placeholder="0"
                                        class="w-full px-2 py-1.5 text-center font-mono font-bold text-xs rounded-lg border border-amber-300 focus:ring-2 focus:ring-emerald-600 focus:outline-none bg-white">
                                </td>
                                <!-- Input Waktu Penyelesaian (Jam) -->
                                <td class="py-2 px-2.5 text-center border-r border-slate-100 bg-amber-50/20">
                                    <input 
                                        type="number" 
                                        step="any" 
                                        min="0"
                                        x-model.number="task.waktu_jam"
                                        placeholder="0"
                                        class="w-full px-2 py-1.5 text-center font-mono font-bold text-xs rounded-lg border border-amber-300 focus:ring-2 focus:ring-emerald-600 focus:outline-none bg-white">
                                </td>
                                <!-- Hasil Beban Kerja (Jam) -->
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-emerald-800 bg-emerald-50/20 border-r border-slate-100">
                                    <span x-text="calculateRowBebanFormatted(task)"></span>
                                </td>
                                <!-- Hasil Kebutuhan Pegawai -->
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-blue-800 bg-blue-50/20">
                                    <span x-text="calculateRowKebFormatted(task)"></span>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="inputABKTasks.length === 0">
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <p class="font-bold text-slate-700">Belum ada tugas pokok pada dokumen Anjab</p>
                                <p class="text-xs text-slate-400 mt-0.5">Silakan isi butir uraian tugas terlebih dahulu di menu Analisis Jabatan.</p>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-slate-100 font-bold text-slate-900 border-t-2 border-slate-200">
                        <tr>
                            <td colspan="5" class="py-3 px-4 text-right uppercase text-xs">Total Beban Kerja Jabatan (Jam):</td>
                            <td class="py-3 px-3 text-center font-mono text-sm text-emerald-800 bg-emerald-100/70">
                                <span x-text="calculateTotalBebanFormatted()"></span> Jam
                            </td>
                            <td class="py-3 px-3 text-center font-mono text-sm text-blue-800 bg-blue-100/70">
                                <span x-text="calculateTotalKebFormatted()"></span> Org
                            </td>
                        </tr>
                        <tr class="bg-emerald-50/60 border-t border-emerald-200/50">
                            <td colspan="6" class="py-2.5 px-4 text-emerald-950 text-right uppercase text-xs font-extrabold">
                                Pembulatan Kebutuhan Pegawai:
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-extrabold text-sm text-emerald-900">
                                <span x-text="calculateTotalKebBulat()"></span> Orang
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Footer Modal Input ABK -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100 shrink-0 text-xs">
                <span class="text-slate-500">
                    Rumus Baku ABK: <strong>Kebutuhan = Total Beban (Jam) ÷ WKE (<span x-text="inputABKWke || {{ (int)$wkeTahunan }}"></span> Jam)</strong>
                    <template x-if="inputABKJabatan?.kategori === 'Struktural'">
                        <span class="ml-1 text-indigo-600 font-semibold">(Dikunci 1 Orang untuk Jabatan Struktural)</span>
                    </template>
                </span>
                <div class="flex items-center justify-end space-x-2">
                    <button 
                        type="button" 
                        @click="closeInputBebanKerja()" 
                        onclick="closeInputBebanKerjaFallback()"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button 
                        type="button" 
                        @click="submitInputABK()" 
                        :disabled="isSubmittingInputABK || inputABKTasks.length === 0"
                        class="px-5 py-2 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold transition flex items-center space-x-1.5 shadow-md disabled:opacity-50 cursor-pointer">
                        <svg x-show="!isSubmittingInputABK" class="w-4 h-4 text-gold-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <svg x-show="isSubmittingInputABK" class="w-4 h-4 animate-spin text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Simpan Analisis Beban Kerja</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

        </div>
    </div>

</div>

@push('scripts')
<script>
    function abkModuleApp() {
        return {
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

            // Modal Edit Bezetting
            showBezettingModal: false,
            editJabatanId: null,
            editJabatanNama: '',
            editBezettingVal: 0,
            isSubmittingBezetting: false,

            openEditBezettingModal(id, nama, currBezetting) {
                this.editJabatanId = id;
                this.editJabatanNama = nama;
                this.editBezettingVal = currBezetting;
                this.showBezettingModal = true;
                const el = document.getElementById('modalEditBezetting');
                if (el) el.style.display = 'flex';
            },

            closeBezetting() {
                this.showBezettingModal = false;
                this.isSubmittingBezetting = false;
                const el = document.getElementById('modalEditBezetting');
                if (el) el.style.display = 'none';
            },

            submitBezettingUpdate() {
                if (!this.editJabatanId) return;
                this.isSubmittingBezetting = true;

                const url = `/abk/${this.editJabatanId}/bezetting`;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ bezetting: this.editBezettingVal })
                })
                .then(res => res.json())
                .then(data => {
                    this.isSubmittingBezetting = false;
                    if (data.success) {
                        this.closeBezetting();
                        applyBezettingUpdateToDOM(this.editJabatanId, data.data);
                    } else {
                        alert(data.message || 'Terjadi kesalahan.');
                    }
                })
                .catch(err => {
                    this.isSubmittingBezetting = false;
                    alert('Gagal memperbarui bezetting.');
                });
            },

            // Modal Form C
            showFormCModal: false,
            isLoadingFormC: false,
            formCJabatan: null,
            formCTasks: [],

            openFormCModal(id) {
                this.showFormCModal = true;
                this.isLoadingFormC = true;
                this.formCJabatan = null;
                this.formCTasks = [];
                const el = document.getElementById('modalFormC');
                if (el) el.style.display = 'flex';

                fetch(`/abk/${id}/form-c`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    this.isLoadingFormC = false;
                    this.formCJabatan = data.jabatan;
                    this.formCTasks = data.tasks || [];
                    renderFormCToDOM(data);
                })
                .catch(err => {
                    this.isLoadingFormC = false;
                    alert('Gagal memuat data Form C.');
                });
            },

            closeFormC() {
                this.showFormCModal = false;
                this.isLoadingFormC = false;
                const el = document.getElementById('modalFormC');
                if (el) el.style.display = 'none';
            },

            // Modal Input Beban Kerja (Form C) Khusus Modul ABK
            showInputBebanKerjaModal: false,
            isLoadingInputABK: false,
            isSubmittingInputABK: false,
            inputABKJabatan: null,
            inputABKWke: {{ (int)$wkeTahunan }},
            inputABKTasks: [],

            openInputABKModal(id) {
                this.showInputBebanKerjaModal = true;
                this.isLoadingInputABK = true;
                this.inputABKJabatan = null;
                this.inputABKTasks = [];
                const el = document.getElementById('modalInputBebanKerja');
                if (el) el.style.display = 'flex';

                fetch(`/abk/${id}/form-c`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    this.isLoadingInputABK = false;
                    this.inputABKJabatan = data.jabatan;
                    this.inputABKWke = data.waktu_efektif || {{ (int)$wkeTahunan }};
                    this.inputABKTasks = (data.tasks || []).map(t => ({
                        id: t.id,
                        uraian: t.uraian,
                        satuan_hasil: t.satuan_hasil,
                        volume: t.volume ?? 0,
                        waktu_jam: t.waktu_jam ?? 0
                    }));
                })
                .catch(err => {
                    this.isLoadingInputABK = false;
                    alert('Gagal memuat rincian butir tugas untuk ABK.');
                });
            },

            closeInputBebanKerja() {
                this.showInputBebanKerjaModal = false;
                this.isSubmittingInputABK = false;
                const el = document.getElementById('modalInputBebanKerja');
                if (el) el.style.display = 'none';
            },

            switchToInputABK() {
                const jId = this.formCJabatan?.id;
                this.closeFormC();
                if (jId) {
                    this.openInputABKModal(jId);
                }
            },

            calculateRowBeban(task) {
                const vol = parseFloat(task.volume) || 0;
                const wkt = parseFloat(task.waktu_jam) || 0;
                return vol * wkt;
            },

            calculateRowBebanFormatted(task) {
                const b = this.calculateRowBeban(task);
                return Number(b.toFixed(2)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' Jam';
            },

            calculateRowKeb(task) {
                const b = this.calculateRowBeban(task);
                const wke = parseFloat(this.inputABKWke) || {{ (int)$wkeTahunan }};
                return wke > 0 ? (b / wke) : 0;
            },

            calculateRowKebFormatted(task) {
                const k = this.calculateRowKeb(task);
                return Number(k).toFixed(2).replace('.', ',');
            },

            calculateTotalBeban() {
                return this.inputABKTasks.reduce((sum, t) => sum + this.calculateRowBeban(t), 0);
            },

            calculateTotalBebanFormatted() {
                const total = this.calculateTotalBeban();
                return Number(total.toFixed(2)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
            },

            calculateTotalKeb() {
                const totalBeban = this.calculateTotalBeban();
                const wke = parseFloat(this.inputABKWke) || {{ (int)$wkeTahunan }};
                return wke > 0 ? (totalBeban / wke) : 0;
            },

            calculateTotalKebFormatted() {
                return this.calculateTotalKeb().toFixed(2).replace('.', ',');
            },

            calculateTotalKebBulat() {
                if (this.inputABKJabatan?.kategori === 'Struktural') {
                    return this.calculateTotalBeban() > 0 ? 1 : 0;
                }
                return Math.round(this.calculateTotalKeb());
            },

            submitInputABK() {
                if (!this.inputABKJabatan?.id) return;
                this.isSubmittingInputABK = true;

                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                const payload = {
                    waktu_efektif: this.inputABKWke,
                    tasks: this.inputABKTasks.map(t => ({
                        id: t.id,
                        jumlah_hasil: parseFloat(t.volume) || 0,
                        waktu_jam: parseFloat(t.waktu_jam) || 0
                    }))
                };

                fetch(`/abk/${this.inputABKJabatan.id}/beban-kerja`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                })
                .then(res => res.json())
                .then(data => {
                    this.isSubmittingInputABK = false;
                    if (data.success) {
                        this.closeInputBebanKerja();
                        applyBebanKerjaUpdateToDOM(this.inputABKJabatan.id, data.data);
                        alert(data.message || 'Analisis beban kerja berhasil disimpan!');
                    } else {
                        alert(data.message || 'Terjadi kesalahan saat menyimpan.');
                    }
                })
                .catch(err => {
                    this.isSubmittingInputABK = false;
                    alert('Gagal menyimpan analisis beban kerja.');
                });
            }
        };
    }

    // HELPER UPDATE DOM BEBAN KERJA & KEBUTUHAN BARIS TABEL ABK
    function applyBebanKerjaUpdateToDOM(jId, data) {
        const bebanEl = document.getElementById(`beban-col-${jId}`);
        if (bebanEl) {
            if (data.beban_kerja_jam > 0) {
                const jamFormatted = Number(data.beban_kerja_jam).toFixed(2).replace('.', ',');
                const mntFormatted = Math.round(data.beban_kerja_jam * 60).toLocaleString('id-ID');
                bebanEl.innerHTML = `<div>${jamFormatted}</div><div class="text-[10px] font-normal text-slate-400">${mntFormatted} mnt</div>`;
            } else {
                bebanEl.innerHTML = `<span class="text-slate-300 font-normal italic">0 Jam</span>`;
            }
        }

        const kebEl = document.getElementById(`keb-col-${jId}`);
        if (kebEl) {
            if (data.beban_kerja_jam > 0) {
                const kebFloatFormatted = Number(data.kebutuhan_float).toFixed(2).replace('.', ',');
                kebEl.innerHTML = `
                    <div class="font-mono font-bold text-blue-900 text-xs">${kebFloatFormatted}</div>
                    <div class="text-[10px] font-semibold text-blue-700 mt-0.5">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-blue-100 text-blue-800 font-bold">
                            ${data.kebutuhan_pegawai} Orang
                        </span>
                    </div>
                `;
            } else {
                kebEl.innerHTML = `<span class="text-slate-300 font-mono">0 Orang</span>`;
            }
        }

        applyBezettingUpdateToDOM(jId, data);
    }

    // HELPER UPDATE DOM BARIS TABEL ABK
    function applyBezettingUpdateToDOM(jId, data) {
        const bValEl = document.getElementById(`bezetting-val-${jId}`);
        if (bValEl) bValEl.innerText = data.bezetting;

        const selisihEl = document.getElementById(`selisih-col-${jId}`);
        if (selisihEl) {
            const s = data.selisih;
            if (s < 0) {
                selisihEl.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold">${s}</span>`;
            } else if (s > 0) {
                selisihEl.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-xs font-bold">+${s}</span>`;
            } else {
                selisihEl.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-50 text-slate-600 border border-slate-200 text-xs font-semibold">0</span>`;
            }
        }

        const ejEl = document.getElementById(`ej-col-${jId}`);
        if (ejEl) {
            if (data.ej !== null) {
                ejEl.innerHTML = `<span class="text-slate-800 text-xs font-bold">${Number(data.ej).toFixed(2).replace('.', ',')}</span><div class="text-[10px] text-slate-500 font-medium">(${Math.round(data.ej * 100)}%)</div>`;
            } else {
                ejEl.innerHTML = `<span class="text-slate-300 font-normal">-</span>`;
            }
        }

        const pjEl = document.getElementById(`pj-col-${jId}`);
        if (pjEl) {
            if (data.pj !== '-') {
                pjEl.innerHTML = `<div class="flex flex-col items-center justify-center"><span class="w-6 h-6 rounded-md flex items-center justify-center font-extrabold text-xs border ${data.pj_badge_class}">${data.pj}</span><span class="text-[10px] font-medium text-slate-500 mt-0.5 whitespace-nowrap">${data.pj_label}</span></div>`;
            } else {
                pjEl.innerHTML = `<span class="px-2 py-0.5 rounded text-[10px] bg-slate-100 text-slate-500">-</span>`;
            }
        }

        const ketEl = document.getElementById(`ket-col-${jId}`);
        if (ketEl) {
            const s = data.selisih;
            const colorClass = s < 0 ? 'text-rose-700' : (s > 0 ? 'text-blue-700' : 'text-slate-600');
            ketEl.innerHTML = `<span class="font-semibold ${colorClass}">${data.keterangan}</span>`;
        }
    }

    // HELPER RENDER FORM C DOM
    function renderFormCToDOM(data) {
        const namaEl = document.getElementById('formCJabatanNama');
        if (namaEl) namaEl.innerText = data.jabatan?.nama || 'Rincian Tugas Pokok';

        const subEl = document.getElementById('formCJabatanSub');
        if (subEl) subEl.innerText = (data.jabatan?.satker || '') + ' • ' + (data.jabatan?.bagian || '');

        const loadingEl = document.getElementById('formCLoading');
        if (loadingEl) loadingEl.style.display = 'none';

        const tableEl = document.getElementById('formCTableContainer');
        if (tableEl) tableEl.style.display = 'block';

        const footBebanEl = document.getElementById('formCFootBeban');
        if (footBebanEl) footBebanEl.innerText = (data.jabatan?.beban_jam || 0) + ' Jam';

        const footKebEl = document.getElementById('formCFootKeb');
        if (footKebEl) footKebEl.innerText = (data.jabatan?.kebutuhan_float || 0) + ' Org';

        const tbody = document.getElementById('formCTasksBody');
        if (tbody) {
            const tasks = data.tasks || [];
            if (tasks.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada rincian tugas pokok yang diinput.</td></tr>';
            } else {
                let html = '';
                tasks.forEach(t => {
                    html += `
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-2.5 px-3 text-center font-mono text-slate-400">${t.no}</td>
                            <td class="py-2.5 px-3 font-medium text-slate-800">${t.uraian}</td>
                            <td class="py-2.5 px-3 text-slate-500">${t.satuan_hasil}</td>
                            <td class="py-2.5 px-3 text-right font-mono">${t.volume}</td>
                            <td class="py-2.5 px-3 text-right font-mono">${t.waktu_jam} Jam</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700 bg-emerald-50/30">${t.beban_jam} Jam</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-blue-700 bg-blue-50/30">${t.kebutuhan}</td>
                        </tr>
                    `;
                });
                tbody.innerHTML = html;
            }
        }
    }

    // FALLBACK FUNCTIONS FOR GLOBAL SCOPE (VANILLA JS)
    window.closeFormCModalFallback = function() {
        const el = document.getElementById('modalFormC');
        if (el) el.style.display = 'none';
        try {
            const root = document.querySelector('[x-data]');
            if (root && window.Alpine) {
                Alpine.$data(root).showFormCModal = false;
            }
        } catch(e) {}
    };

    window.closeBezettingModalFallback = function() {
        const el = document.getElementById('modalEditBezetting');
        if (el) el.style.display = 'none';
        try {
            const root = document.querySelector('[x-data]');
            if (root && window.Alpine) {
                Alpine.$data(root).showBezettingModal = false;
            }
        } catch(e) {}
    };

    window.openFormCModalFallback = function(id) {
        const el = document.getElementById('modalFormC');
        if (el) el.style.display = 'flex';
        const loadingEl = document.getElementById('formCLoading');
        if (loadingEl) loadingEl.style.display = 'block';
        const tableEl = document.getElementById('formCTableContainer');
        if (tableEl) tableEl.style.display = 'none';

        fetch(`/abk/${id}/form-c`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => renderFormCToDOM(data))
            .catch(err => {
                if (loadingEl) loadingEl.style.display = 'none';
                alert('Gagal memuat data Form C.');
            });
    };

    window.openEditBezettingModalFallback = function(id, nama, currBezetting) {
        const el = document.getElementById('modalEditBezetting');
        if (el) el.style.display = 'flex';
        const nameEl = document.getElementById('bezettingModalNamaJabatan');
        if (nameEl) nameEl.innerText = nama;
        const inputEl = document.getElementById('bezettingModalInput');
        if (inputEl) {
            inputEl.value = currBezetting;
            inputEl.dataset.jabatanId = id;
        }
    };

    window.submitBezettingUpdateFallback = function() {
        const inputEl = document.getElementById('bezettingModalInput');
        const id = inputEl?.dataset?.jabatanId;
        const bezetting = inputEl?.value;
        if (!id) return;

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        fetch(`/abk/${id}/bezetting`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ bezetting: parseInt(bezetting, 10) })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                window.closeBezettingModalFallback();
                applyBezettingUpdateToDOM(id, data.data);
            } else {
                alert(data.message || 'Terjadi kesalahan.');
            }
        })
        .catch(err => alert('Gagal memperbarui bezetting.'));
    };

    window.closeInputBebanKerjaFallback = function() {
        const el = document.getElementById('modalInputBebanKerja');
        if (el) el.style.display = 'none';
        try {
            const root = document.querySelector('[x-data]');
            if (root && window.Alpine) {
                Alpine.$data(root).showInputBebanKerjaModal = false;
            }
        } catch(e) {}
    };

    window.openInputABKModalFallback = function(id) {
        try {
            const root = document.querySelector('[x-data]');
            if (root && window.Alpine) {
                Alpine.$data(root).openInputABKModal(id);
                return;
            }
        } catch(e) {}
        const el = document.getElementById('modalInputBebanKerja');
        if (el) el.style.display = 'flex';
    };

    // Global escape key handler as extra failsafe
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' || e.key === 'Esc') {
            window.closeFormCModalFallback();
            window.closeBezettingModalFallback();
            window.closeInputBebanKerjaFallback();
        }
    });
</script>
@endpush
@endsection
