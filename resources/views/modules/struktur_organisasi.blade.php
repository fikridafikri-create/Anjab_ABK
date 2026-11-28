@extends('layouts.app')

@section('title', 'Struktur Organisasi & Peta Jabatan')
@section('page_title', 'Struktur Organisasi & Peta Jabatan Ditjen Badilag')

@section('content')
<style>
    [x-cloak] { display: none !important; }
    mark, .search-keyword {
        padding: 0 !important;
        margin: 0 !important;
        background: transparent !important;
        background-color: transparent !important;
        color: inherit !important;
        font-weight: 800 !important;
        text-decoration: underline !important;
        text-decoration-thickness: 1.5px !important;
        text-underline-offset: 3px !important;
        display: inline !important;
    }
    .org-scroll-container {
        cursor: grab;
    }
    .org-scroll-container.is-dragging {
        cursor: grabbing !important;
        user-select: none !important;
    }
    .org-scroll-container::-webkit-scrollbar {
        height: 8px;
        width: 8px;
    }
    .org-scroll-container::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 6px;
    }
    .org-scroll-container::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 6px;
    }
    .org-scroll-container::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
</style>

<div class="space-y-6 max-w-7xl mx-auto" x-data="strukturApp()">
    
    <!-- 1. HEADER & RINGKASAN FORMASI -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold mb-2">
                <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path></svg>
                <span>Direktorat Jenderal Badan Peradilan Agama</span>
                <span>&bull;</span>
                <span>Mahkamah Agung RI</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Struktur Organisasi &amp; Peta Jabatan</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-3xl">
                Bagan hierarki unit kerja dan pemetaan jabatan di lingkungan Direktorat Jenderal Badan Peradilan Agama.
            </p>
        </div>

        <!-- Metric Ringkasan -->
        <div class="flex items-center flex-wrap gap-2.5 shrink-0 self-start lg:self-auto">
            <div class="px-4 py-2.5 rounded-2xl bg-slate-50 border border-slate-200/90 text-center shadow-xs">
                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Total Formasi</div>
                <div class="text-base sm:text-lg font-extrabold text-badilag-900 font-mono mt-0.5" x-text="petaData.summary.total_jabatan + ' Jabatan'">{{ $petaData['summary']['total_jabatan'] }} Jabatan</div>
            </div>
            <div class="px-4 py-2.5 rounded-2xl bg-blue-50 border border-blue-200 text-center shadow-xs">
                <div class="text-[10px] font-bold text-blue-700 uppercase tracking-wider">Struktural</div>
                <div class="text-base sm:text-lg font-extrabold text-blue-900 font-mono mt-0.5" x-text="petaData.summary.count_struktural + ' Jabatan'">{{ $petaData['summary']['count_struktural'] }} Jabatan</div>
            </div>
            <div class="px-4 py-2.5 rounded-2xl bg-purple-50 border border-purple-200 text-center shadow-xs">
                <div class="text-[10px] font-bold text-purple-700 uppercase tracking-wider">Fungsional</div>
                <div class="text-base sm:text-lg font-extrabold text-purple-900 font-mono mt-0.5" x-text="petaData.summary.count_fungsional + ' Jabatan'">{{ $petaData['summary']['count_fungsional'] }} Jabatan</div>
            </div>
        </div>
    </div>

    <!-- 2. PENCARIAN & FILTER DENGAN TAMPILAN DATA LANGSUNG (BERDASARKAN DATA PEGAWAI) -->
    <div class="bg-gradient-to-r from-badilag-950 via-badilag-900 to-emerald-900 rounded-2xl p-5 sm:p-6 text-white shadow-lg relative z-20">
        <div>
            <div class="flex items-center justify-between mb-1 flex-wrap gap-2">
                <label for="jabatanSearchInput" class="text-sm font-bold text-emerald-200 flex items-center">
                    <svg class="w-4 h-4 mr-2 text-gold-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    Pencarian Struktur &amp; Data Pegawai
                </label>
                <!-- Indikator saat filter aktif -->
                <div x-show="isFilterActive" x-cloak class="flex items-center space-x-2">
                    <span class="text-xs font-mono font-bold px-2.5 py-0.5 rounded-full"
                          :class="filterKategori === 'lowong' ? 'bg-amber-400 text-slate-900' : 'bg-gold-400 text-slate-900'"
                          x-text="totalFilteredCount + ' Posisi Cocok'"></span>
                    <button 
                        type="button" 
                        @click="resetFilter()"
                        class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-xs text-emerald-200 hover:text-white transition flex items-center space-x-1 cursor-pointer"
                        title="Reset Pencarian">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Reset</span>
                    </button>
                </div>
            </div>
            <p class="text-xs text-emerald-100/80 mb-3">
                Pilih kategori pencarian (Nama Pegawai, Jabatan, atau Golongan) untuk menampilkan dan menyorot posisinya secara instan pada bagan struktur.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                
                <!-- Input Pencarian Dinamis -->
                <div class="sm:col-span-6 relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>

                    <!-- Input Teks (Untuk Kategori: All, Nama, Jabatan, Lowong, Struktural, Fungsional) -->
                    <div x-show="filterKategori !== 'golongan'">
                        <input 
                            type="text" 
                            id="jabatanSearchInput"
                            x-model="searchQuery"
                            :list="filterKategori === 'nama' ? 'datalist_pegawai_nama' : (filterKategori === 'jabatan' ? 'datalist_pegawai_jabatan' : (filterKategori === 'lowong' ? 'datalist_jabatan_lowong' : 'datalist_pegawai_semua'))"
                            :placeholder="getSearchPlaceholder()"
                            class="w-full pl-10 pr-9 py-2.5 rounded-xl border border-white/20 bg-white text-slate-900 placeholder-slate-400 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-gold-400 shadow-sm font-medium">
                    </div>

                    <!-- Dropdown Pilihan Golongan (Untuk Kategori: Golongan) -->
                    <div x-show="filterKategori === 'golongan'" x-cloak>
                        <select 
                            x-model="selectedGolongan" 
                            @change="onGolonganSelect()"
                            class="w-full pl-10 pr-9 py-2.5 rounded-xl border-2 border-gold-400 bg-white text-slate-900 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-gold-400 shadow-sm font-bold">
                            <option value="all">-- Pilih Golongan Pegawai (Tampilkan di Bagan) --</option>
                            <template x-for="gol in golonganList" :key="gol">
                                <option :value="gol" x-text="'Golongan ' + gol"></option>
                            </template>
                        </select>
                    </div>

                    <button 
                        type="button" 
                        x-show="searchQuery.length > 0 || (filterKategori === 'golongan' && selectedGolongan !== 'all') || filterKategori === 'lowong'"
                        @click="resetFilter()"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600"
                        title="Hapus pencarian">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Filter Eselon II -->
                <div class="sm:col-span-3">
                    <select 
                        x-model="filterSatker"
                        class="w-full px-3 py-2.5 rounded-xl border border-white/20 bg-white text-slate-800 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-gold-400 shadow-sm font-medium">
                        <option value="all">Semua Eselon II</option>
                        <option value="sekretariat">Sekretariat Ditjen</option>
                        <option value="binganis">Dit. Pembinaan Tenaga Teknis</option>
                        <option value="binadmin">Dit. Pembinaan Administrasi</option>
                        <option value="pratalak">Dit. Pranata dan Tata Laksana</option>
                    </select>
                </div>

                <!-- Filter Kategori (Nama, Jabatan, Golongan, Lowong, Struktural, Fungsional) -->
                <div class="sm:col-span-3">
                    <select 
                        x-model="filterKategori"
                        @change="onKategoriChange()"
                        class="w-full px-3 py-2.5 rounded-xl border-2 border-gold-400 bg-white text-slate-900 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-gold-400 shadow-sm font-bold">
                        <option value="jabatan">Jabatan</option>
                        <option value="nama">Nama Pegawai</option>
                        <option value="golongan">Golongan</option>
                        <option value="struktural">Struktural</option>
                        <option value="fungsional">Fungsional</option>
                        <option value="lowong">&#9888; Posisi Kosong / Lowong (160 Formasi)</option>
                    </select>
                </div>

            </div>

            <!-- Datalists Autocomplete untuk Memudahkan Pengguna -->
            <datalist id="datalist_pegawai_nama">
                <template x-for="p in pegawaiList" :key="'dl-p-' + p.id">
                    <option :value="p.nama" :label="p.jabatan + ' (' + p.golongan + ')'"></option>
                </template>
            </datalist>
            <datalist id="datalist_pegawai_jabatan">
                <template x-for="jStr in jabatanList" :key="'dl-j-' + jStr">
                    <option :value="jStr"></option>
                </template>
            </datalist>
            <datalist id="datalist_jabatan_lowong">
                <template x-for="jStr in getLowongDatalist()" :key="'dl-lowong-' + jStr">
                    <option :value="jStr"></option>
                </template>
            </datalist>
            <datalist id="datalist_pegawai_semua">
                <template x-for="p in pegawaiList" :key="'dl-all-' + p.id">
                    <option :value="p.nama" :label="p.jabatan + ' - Gol. ' + p.golongan"></option>
                </template>
            </datalist>

        </div>
    </div>

    <!-- 3. AREA UTAMA: BAGAN STRUKTUR ORGANISASI (KONSISTEN & TANPA GARIS PUTUS) -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xs relative overflow-hidden">
        
        <!-- Header Bagan & Toolbar Navigasi -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 mb-4 border-b border-slate-200">
            <div>
                <div class="flex items-center space-x-2">
                    <h3 class="text-base sm:text-xl font-bold text-slate-900 flex items-center">
                        <svg class="w-5 h-5 text-badilag-800 mr-2 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
                        <span x-text="viewMode === 'expected' ? 'Struktur Organisasi yang Diharapkan' : 'Bagan Struktur Organisasi Ditjen Badilag'"></span>
                    </h3>
                    <span 
                        :class="viewMode === 'expected' ? 'bg-blue-100 text-blue-800 border-blue-200' : 'bg-emerald-100 text-emerald-800 border-emerald-200'"
                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border uppercase"
                        x-text="viewMode === 'expected' ? 'Peta Anjab (Lengkap)' : 'Struktur Existing'">
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5" x-text="viewMode === 'expected' ? 'Seluruh formasi jabatan dari dokumen Informasi Jabatan (Anjab). Termasuk formasi lowong.' : 'Hierarki unit kerja resmi Mahkamah Agung RI. Klik kotak unit untuk melihat formasi jabatan.'">
                </p>
            </div>

            <!-- Toolbar Kontrol Tampilan -->
            <div class="flex items-center flex-wrap gap-2">
                
                <!-- Pilihan Mode Tampilan: Bagan Struktur (Existing) vs Struktur Organisasi yang Diharapkan -->
                <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200 text-xs font-semibold">
                    <button 
                        type="button" 
                        @click="switchMode('existing')"
                        :class="viewMode === 'existing' ? 'bg-white text-badilag-900 shadow-xs border border-slate-200 font-bold' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3.5 py-1.5 rounded-lg transition flex items-center space-x-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                        <span>Bagan Struktur</span>
                    </button>
                    <button 
                        type="button" 
                        @click="switchMode('expected')"
                        :class="viewMode === 'expected' ? 'bg-white text-badilag-900 shadow-xs border border-slate-200 font-bold' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3.5 py-1.5 rounded-lg transition flex items-center space-x-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Struktur Organisasi yang Diharapkan</span>
                    </button>
                </div>

                <!-- Sub-Toggle pada Mode Struktur yang Diharapkan: Bagan Pohon vs Rincian Satker -->
                <template x-if="viewMode === 'expected'">
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200 text-xs font-semibold">
                        <button 
                            type="button" 
                            @click="expectedSubView = 'bagan'" 
                            :class="expectedSubView === 'bagan' ? 'bg-white text-emerald-900 shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-lg transition">
                            Bagan Pohon
                        </button>
                        <button 
                            type="button" 
                            @click="expectedSubView = 'daftar'" 
                            :class="expectedSubView === 'daftar' ? 'bg-white text-emerald-900 shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-lg transition">
                            Rincian Satker
                        </button>
                    </div>
                </template>

                <!-- Kontrol Zoom (Mode Bagan) -->
                <template x-if="viewMode === 'existing' || (viewMode === 'expected' && expectedSubView === 'bagan')">
                    <div class="flex items-center space-x-2">
                        <template x-if="filterSatker === 'all'">
                            <span class="hidden md:inline-flex items-center space-x-1 text-[11px] text-slate-500 bg-slate-100/90 px-2.5 py-1 rounded-lg border border-slate-200">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8m0 0l-4-4m4 4l-4 4m0 6H8m0 0l4 4m-4-4l4-4"/></svg>
                                <span>Geser kiri/kanan atau drag mouse</span>
                            </span>
                        </template>
                        <div class="inline-flex items-center rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold overflow-hidden">
                            <button 
                                type="button" 
                                @click="zoomOut()" 
                                title="Perkecil"
                                class="px-2 py-1.5 hover:bg-slate-200/80 text-slate-700 transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                            </button>
                            <span class="px-2 py-1.5 font-mono text-[11px] text-slate-600" x-text="treeZoom + '%'"></span>
                            <button 
                                type="button" 
                                @click="zoomIn()" 
                                title="Perbesar"
                                class="px-2 py-1.5 hover:bg-slate-200/80 text-slate-700 transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            </button>
                            <button 
                                type="button" 
                                @click="resetZoom()" 
                                title="Reset 100%"
                                class="px-2 py-1.5 text-[10px] font-bold border-l border-slate-200 hover:bg-slate-200/80 text-slate-600 transition cursor-pointer">
                                100%
                            </button>
                            <button 
                                type="button" 
                                @click="centerTree(true)" 
                                title="Pusatkan posisi bagan ke tengah"
                                class="px-2.5 py-1.5 text-[10px] font-bold border-l border-slate-200 hover:bg-slate-200/80 text-emerald-800 bg-emerald-50/50 hover:bg-emerald-100 transition cursor-pointer flex items-center space-x-1">
                                <svg class="w-3 h-3 text-emerald-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m-8-8h16"/></svg>
                                <span>Tengah</span>
                            </button>
                        </div>
                    </div>
                </template>

            </div>
        </div>

        <!-- Banner Indikator Mode Aktif -->
        <template x-if="viewMode === 'expected'">
            <div class="mb-4 p-3.5 rounded-xl bg-gradient-to-r from-emerald-50 via-teal-50 to-blue-50 border border-emerald-200/90 flex items-center justify-between flex-wrap gap-2 text-xs">
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 animate-pulse"></span>
                    <span class="font-bold text-emerald-950">Struktur Organisasi yang Diharapkan (Peta Formasi Jabatan Ditjen Badilag)</span>
                    <span class="text-slate-500 hidden sm:inline">&bull; Data lengkap seluruh formasi dari dokumen Informasi Jabatan (Anjab).</span>
                </div>
                <div class="flex items-center space-x-2 flex-wrap">
                    <button 
                        type="button" 
                        @click="resetFilter()"
                        class="px-2.5 py-1 rounded-full bg-white hover:bg-slate-100 border border-emerald-300 font-mono font-bold text-emerald-900 text-[11px] cursor-pointer transition shadow-2xs" 
                        x-text="petaData.summary.total_jabatan + ' Total Formasi'">
                    </button>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 border border-emerald-300 font-semibold text-emerald-800 text-[11px]" x-text="(petaData.summary.count_terisi || 0) + ' Terisi'"></span>
                    <button 
                        type="button" 
                        @click="toggleFilterLowong()"
                        :class="filterKategori === 'lowong' ? 'bg-amber-400 text-slate-900 ring-2 ring-amber-500 font-extrabold shadow-sm' : 'bg-amber-100 hover:bg-amber-200 text-amber-800 border-amber-300 font-semibold'"
                        class="px-3 py-1 rounded-full text-[11px] border transition flex items-center space-x-1.5 cursor-pointer shadow-2xs"
                        title="Klik untuk menyaring dan melihat seluruh posisi kosong / lowong">
                        <span class="w-2 h-2 rounded-full" :class="filterKategori === 'lowong' ? 'bg-amber-900 animate-ping' : 'bg-amber-500'"></span>
                        <span x-text="(petaData.summary.count_lowong || 0) + ' Lowong / Kebutuhan'"></span>
                        <span class="text-[9px] px-1.5 py-0.2 rounded font-bold uppercase" :class="filterKategori === 'lowong' ? 'bg-amber-600 text-white' : 'bg-amber-200 text-amber-800'" x-text="filterKategori === 'lowong' ? 'Aktif' : 'Filter'"></span>
                    </button>
                </div>
            </div>
        </template>
        <template x-if="viewMode === 'existing'">
            <div class="mb-4 p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between flex-wrap gap-2 text-xs">
                <div class="flex items-center space-x-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                    <span class="font-bold text-slate-800">Bagan Struktur Organisasi Ditjen Badilag</span>
                    <span class="text-slate-500 hidden sm:inline">&bull; Bagan hierarki resmi unit kerja dan pemetaan jabatan struktural.</span>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-300 font-mono font-bold text-slate-700 text-[11px]" x-text="petaData.summary.total_jabatan + ' Jabatan'"></span>
            </div>
        </template>

        <!-- ============================================================== -->
        <!-- MODE 1: BAGAN STRUKTUR DENGAN GARIS KONSISTEN TANPA PUTUS     -->
        <!-- ============================================================== -->
        <div 
            x-show="viewMode === 'existing' || (viewMode === 'expected' && expectedSubView === 'bagan')" 
            class="org-scroll-container pb-8 pt-2 select-none w-full"
            :class="filterSatker === 'all' ? 'overflow-x-auto' : 'overflow-x-auto lg:overflow-x-hidden'">
            <div 
                :style="'transform: scale(' + (treeZoom / 100) + '); transform-origin: top center; transition: transform 0.2s ease-out;'"
                class="flex flex-col items-center mx-auto"
                :class="filterSatker === 'all' ? 'w-[2180px] min-w-[2180px] px-8' : 'w-full max-w-full px-4'">
                
                <!-- TINGKAT 1: DIREKTUR JENDERAL BADAN PERADILAN AGAMA -->
                <div class="flex flex-col items-center">
                    <div 
                        id="node-dirjen"
                        @click="showUnitDetail({ nama: 'Direktorat Jenderal Badan Peradilan Agama', eselon: 'Pimpinan Eselon I', total_jabatan: 1, jabatan: [{ id: 9999, jabatan: 'Direktur Jenderal Badan Peradilan Agama', kategori: 'Struktural', division_id: 'pimpinan', bagian_nama: 'Ditjen Badilag', sub_unit_nama: '-', pegawai: petaData.metadata.dirjen_pegawai, is_lowong: !petaData.metadata.dirjen_pegawai, status: petaData.metadata.dirjen_pegawai ? 'terisi' : 'lowong' }], pegawai: petaData.metadata.dirjen_pegawai })"
                        :title="'Direktur Jenderal Badan Peradilan Agama' + (petaData.metadata.dirjen_pegawai ? ' - ' + petaData.metadata.dirjen_pegawai.nama : '')"
                        :class="isNodeHighlighted('Direktur Jenderal Badan Peradilan Agama', petaData.metadata.dirjen_pegawai) ? 'relative z-10 ring-4 ring-gold-400 bg-amber-900 border-gold-300 shadow-2xl scale-102 animate-pulse' : 'relative z-0 bg-gradient-to-br from-badilag-950 via-badilag-900 to-emerald-900 border-2 border-gold-400'"
                        class="w-80 min-h-24 flex flex-col items-center justify-center p-3 rounded-2xl text-white text-center shadow-lg cursor-pointer hover:brightness-110 transition">
                        <div class="inline-block px-2.5 py-0.5 rounded-full bg-gold-500/20 text-gold-300 border border-gold-400/40 text-[9px] font-extrabold tracking-widest uppercase mb-1">
                            Pimpinan Eselon I
                        </div>

                        <!-- Mode Kategori: Nama Pegawai -->
                        <template x-if="filterKategori === 'nama'">
                            <div>
                                <template x-if="petaData.metadata.dirjen_pegawai">
                                    <div>
                                        <h4 class="text-sm font-extrabold text-gold-300 tracking-tight" x-text="petaData.metadata.dirjen_pegawai.nama"></h4>
                                        <p class="text-[10px] text-emerald-200 mt-0.5">Direktur Jenderal Badan Peradilan Agama</p>
                                    </div>
                                </template>
                                <template x-if="!petaData.metadata.dirjen_pegawai">
                                    <div>
                                        <h4 class="text-sm font-extrabold tracking-tight">Direktur Jenderal Badan Peradilan Agama</h4>
                                        <p class="text-[10px] text-amber-300 font-medium italic mt-0.5">(Posisi Belum Ada Pejabat / Lowong)</p>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <!-- Mode Kategori: Jabatan -->
                        <template x-if="filterKategori === 'jabatan'">
                            <div>
                                <h4 class="text-sm font-extrabold tracking-tight">Direktur Jenderal Badan Peradilan Agama</h4>
                                <p class="text-[10px] text-emerald-200 mt-0.5">Mahkamah Agung Republik Indonesia</p>
                            </div>
                        </template>

                        <!-- Mode Kategori: Golongan -->
                        <template x-if="filterKategori === 'golongan'">
                            <div>
                                <template x-if="petaData.metadata.dirjen_pegawai">
                                    <div>
                                        <span class="inline-block px-2 py-0.5 rounded bg-purple-500/30 text-purple-200 border border-purple-400/50 text-[10px] font-extrabold uppercase mb-0.5" x-text="'Golongan ' + petaData.metadata.dirjen_pegawai.golongan + ' • Pembina Utama'"></span>
                                        <h4 class="text-xs font-bold text-white tracking-tight" x-text="petaData.metadata.dirjen_pegawai.nama"></h4>
                                        <p class="text-[9px] text-emerald-200">Dirjen Badilag</p>
                                    </div>
                                </template>
                                <template x-if="!petaData.metadata.dirjen_pegawai">
                                    <div>
                                        <h4 class="text-sm font-extrabold tracking-tight">Direktur Jenderal Badan Peradilan Agama</h4>
                                        <p class="text-[10px] text-emerald-200 mt-0.5">Jabatan Pimpinan Tinggi Madya</p>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <!-- Mode Kategori: Posisi Kosong / Lowong -->
                        <template x-if="filterKategori === 'lowong'">
                            <div>
                                <h4 class="text-sm font-extrabold tracking-tight">Direktur Jenderal Badan Peradilan Agama</h4>
                                <div class="inline-flex items-center space-x-1.5 mt-1 px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/40 text-[10px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-ping"></span>
                                    <span>Posisi Lowong / Belum Terisi</span>
                                </div>
                            </div>
                        </template>

                        <!-- Mode Kategori: Struktural -->
                        <template x-if="filterKategori === 'struktural'">
                            <div>
                                <h4 class="text-sm font-extrabold tracking-tight text-blue-300">Direktur Jenderal Badan Peradilan Agama</h4>
                                <div class="inline-flex items-center space-x-1 mt-1 px-2 py-0.5 rounded bg-blue-500/30 text-blue-200 border border-blue-400/40 text-[9.5px] font-bold">
                                    <span>Jabatan Pimpinan Tinggi Madya (Struktural)</span>
                                </div>
                            </div>
                        </template>

                        <!-- Mode Kategori: Fungsional -->
                        <template x-if="filterKategori === 'fungsional'">
                            <div>
                                <h4 class="text-sm font-extrabold tracking-tight">Direktur Jenderal Badan Peradilan Agama</h4>
                                <p class="text-[10px] text-emerald-200 mt-0.5">Mahkamah Agung Republik Indonesia</p>
                            </div>
                        </template>

                        <!-- Mode Kategori: Semua (Default / Nama Jabatan) -->
                        <template x-if="filterKategori === 'all'">
                            <div>
                                <h4 class="text-sm font-extrabold tracking-tight">Direktur Jenderal Badan Peradilan Agama</h4>
                                <p class="text-[10px] text-emerald-200 mt-0.5">Mahkamah Agung Republik Indonesia</p>
                            </div>
                        </template>
                    </div>

                    <!-- Garis Utama Penghubung ke Bawah -->
                    <div class="w-0.5 h-8 bg-slate-400"></div>
                </div>

                <!-- TINGKAT 2: 4 SATUAN KERJA ESELON II DENGAN PENGHUBUNG MATEMATIS TERSAMBUNG -->
                <div class="w-full flex items-start justify-center flex-nowrap">
                    
                    <!-- ====================================================== -->
                    <!-- SATKER 1: SEKRETARIAT DIREKTORAT JENDERAL (4 BAGIAN)  -->
                    <!-- ====================================================== -->
                    <div 
                        x-show="filterSatker === 'all' || filterSatker === 'sekretariat'"
                        class="flex flex-col items-center shrink-0 w-[560px]">
                        
                        <!-- Header Penghubung Kolom 1: Garis Horizontal dari tengah ke kanan -->
                        <template x-if="filterSatker === 'all'">
                            <div class="relative w-full h-6">
                                <div class="absolute top-0 right-0 w-1/2 h-0.5 bg-slate-400"></div>
                                <div class="absolute top-0 left-1/2 -translate-x-1/2 w-0.5 h-6 bg-slate-400"></div>
                            </div>
                        </template>
                        <template x-if="filterSatker !== 'all'">
                            <div class="w-0.5 h-6 bg-slate-400"></div>
                        </template>

                        <!-- Kotak Satker 1 (Ukuran Konsisten: w-64 h-24) -->
                        <div 
                            id="node-satker-sekretariat"
                            @click="showSatkerDetail('sekretariat')"
                            :title="'Sekretariat Direktorat Jenderal' + (petaData.divisions.sekretariat.pegawai ? ' - ' + petaData.divisions.sekretariat.pegawai.nama : '')"
                            :class="isNodeHighlighted('Sekretariat Direktorat Jenderal', petaData.divisions.sekretariat.pegawai, petaData.divisions.sekretariat) ? 'relative z-10 ring-4 ring-gold-400 bg-amber-900 border-gold-300 shadow-2xl scale-102 animate-pulse' : 'relative z-0 bg-gradient-to-br from-badilag-900 to-badilag-800 border-2 border-emerald-400'"
                            class="w-64 min-h-24 flex flex-col items-center justify-center p-3 rounded-xl text-white text-center shadow-md cursor-pointer hover:brightness-110 transition">
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 uppercase mb-1">
                                Eselon II/a
                            </span>
                            <template x-if="filterKategori === 'nama'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight text-gold-300 break-words" x-text="petaData.divisions.sekretariat.pegawai?.nama || 'Drs. Arief Hidayat, S.H., M.M.'"></h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Sekretaris Ditjen Badilag</p>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'jabatan'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Sekretariat Direktorat Jenderal</h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Badan Peradilan Agama</p>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'golongan'">
                                <div>
                                    <span class="inline-block px-2 py-0.5 rounded bg-purple-500/30 text-purple-200 border border-purple-400/50 text-[9.5px] font-extrabold uppercase mb-0.5" x-text="'Golongan ' + (petaData.divisions.sekretariat.pegawai?.golongan || 'IV/d')"></span>
                                    <h5 class="text-[11px] font-bold leading-tight break-words" x-text="petaData.divisions.sekretariat.pegawai?.nama || 'Drs. Arief Hidayat, S.H., M.M.'"></h5>
                                    <p class="text-[9px] text-emerald-200">Sekretaris Ditjen</p>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'lowong'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Sekretariat Direktorat Jenderal</h5>
                                    <div class="mt-1 inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-amber-500/25 text-amber-200 border border-amber-400/40 text-[9.5px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                        <span x-text="(petaData.divisions.sekretariat.count_lowong || 0) + ' Posisi Lowong'"></span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'struktural'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight text-blue-300 break-words">Sekretariat Direktorat Jenderal</h5>
                                    <span class="inline-block px-2 py-0.5 rounded bg-blue-500/30 text-blue-200 border border-blue-400/40 text-[9px] font-bold mt-1">Jabatan Pimpinan Tinggi Pratama</span>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'fungsional'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Sekretariat Direktorat Jenderal</h5>
                                    <div class="text-[9.5px] text-purple-200 mt-1 font-semibold" x-text="(petaData.divisions.sekretariat.count_fungsional || 0) + ' Jabatan Fungsional'"></div>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'all'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Sekretariat Direktorat Jenderal</h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Badan Peradilan Agama</p>
                                </div>
                            </template>
                        </div>

                        <!-- Garis Turun dari Sekretariat ke 4 Bagian -->
                        <div class="w-0.5 h-6 bg-slate-400"></div>

                        <!-- 4 Kolom Bagian di Bawah Sekretariat -->
                        <div class="w-full flex items-start justify-center">
                            <template x-for="(unit, uIdx) in petaData.divisions.sekretariat.units" :key="unit.id">
                                <div class="flex flex-col items-center w-[140px] shrink-0">
                                    
                                    <!-- Garis Cabang Horizontal & Vertikal Bagian -->
                                    <div class="relative w-full h-5">
                                        <div 
                                            :class="{
                                                'right-0 w-1/2': uIdx === 0,
                                                'inset-x-0 w-full': uIdx > 0 && uIdx < petaData.divisions.sekretariat.units.length - 1,
                                                'left-0 w-1/2': uIdx === petaData.divisions.sekretariat.units.length - 1
                                            }"
                                            class="absolute top-0 h-0.5 bg-slate-400"></div>
                                        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-0.5 h-5 bg-slate-400"></div>
                                    </div>

                                    <!-- Kotak Bagian (Ukuran Konsisten: w-[128px] min-h-[82px]) -->
                                    <div 
                                        :id="'node-unit-' + unit.id"
                                        @click="showUnitDetail(unit)"
                                        :title="unit.nama + (unit.pegawai ? ' - ' + unit.pegawai.nama + ' (' + (unit.pegawai.golongan || '-') + ')' : '')"
                                        :class="isNodeHighlighted(unit.nama, unit.pegawai, unit) ? 'relative z-10 ring-3 ring-gold-400 bg-amber-900 border-gold-300 shadow-xl scale-102 animate-pulse' : 'relative z-0 bg-slate-800 hover:bg-slate-700 border-slate-700'"
                                        class="w-[128px] min-h-[82px] flex flex-col items-center justify-center p-2 rounded-xl text-white text-center shadow-xs border cursor-pointer transition duration-150">
                                        <span class="text-[7.5px] font-bold px-1.5 py-0.5 rounded bg-blue-500/25 text-blue-300 border border-blue-400/40 uppercase mb-1">
                                            Eselon III/a
                                        </span>
                                        <template x-if="filterKategori === 'nama'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight text-gold-300 line-clamp-3 break-words" x-text="unit.pegawai?.nama || unit.nama"></h6>
                                                <div class="text-[7.5px] text-slate-300 mt-0.5 line-clamp-2 break-words" x-text="unit.nama"></div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'jabatan'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9.5px] font-bold leading-tight line-clamp-3 break-words" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'golongan'">
                                            <div class="w-full px-0.5">
                                                <span class="inline-block px-1 py-0.2 rounded bg-purple-500/30 text-purple-200 border border-purple-400/40 text-[8px] font-bold font-mono uppercase mb-0.5" x-text="'Gol. ' + (unit.pegawai?.golongan || '-')"></span>
                                                <div class="text-[8px] font-medium leading-tight line-clamp-2 break-words" x-text="unit.pegawai?.nama || unit.nama"></div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'lowong'">
                                            <div class="w-full px-0.5 text-center">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-2 break-words" x-text="unit.nama"></h6>
                                                <div class="mt-1 flex items-center justify-center">
                                                    <span class="inline-flex items-center space-x-1 px-1.5 py-0.5 rounded-full text-[8px] font-extrabold border"
                                                          :class="(unit.count_lowong || 0) > 0 ? 'bg-amber-400 text-slate-900 border-amber-300' : 'bg-slate-700/60 text-slate-400 border-slate-600'">
                                                        <span class="w-1.5 h-1.5 rounded-full" :class="(unit.count_lowong || 0) > 0 ? 'bg-amber-900 animate-pulse' : 'bg-slate-500'"></span>
                                                        <span x-text="(unit.count_lowong || 0) + ' Lowong'"></span>
                                                    </span>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'struktural'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-3 break-words text-blue-200" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'fungsional'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-3 break-words" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'all'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9.5px] font-bold leading-tight line-clamp-3 break-words" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Garis Turun dari Bagian ke Subbagian -->
                                    <div class="w-0.5 h-4 bg-slate-400"></div>

                                    <!-- Kolom 3 Subbagian Terhubung Garis Vertikal Tanpa Putus -->
                                    <div class="flex flex-col items-center w-full">
                                        <template x-for="(sub, sIdx) in unit.sub_units" :key="sub.id">
                                            <div class="flex flex-col items-center w-full">
                                                <template x-if="sIdx > 0">
                                                    <div class="w-0.5 h-3 bg-slate-300"></div>
                                                </template>
                                                
                                                <!-- Kotak Subbagian (Ukuran Konsisten: w-[128px] min-h-[74px]) -->
                                                <div 
                                                    :id="'node-sub-' + sub.id"
                                                    @click="showUnitDetail(sub)"
                                                    :title="sub.nama + (sub.pegawai ? ' - ' + sub.pegawai.nama + ' (' + (sub.pegawai.golongan || '-') + ')' : '')"
                                                    :class="isNodeHighlighted(sub.nama, sub.pegawai, sub) ? 'relative z-10 ring-3 ring-gold-400 bg-amber-100 border-amber-500 shadow-xl scale-102 animate-pulse' : 'relative z-0 bg-white border-slate-300 hover:border-emerald-500 hover:bg-emerald-50/50'"
                                                    class="w-[128px] min-h-[74px] flex flex-col items-center justify-center p-1.5 rounded-xl border text-center shadow-2xs transition duration-150 cursor-pointer">
                                                    <span class="text-[7px] font-bold px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-800 uppercase mb-0.5">
                                                        Eselon IV/a
                                                    </span>
                                                    <template x-if="filterKategori === 'nama'">
                                                        <div class="w-full px-0.5">
                                                            <div class="text-[8.5px] font-bold text-emerald-900 leading-tight line-clamp-2 break-words" x-text="sub.pegawai?.nama || sub.nama"></div>
                                                            <div class="text-[7.5px] text-slate-500 line-clamp-2 break-words mt-0.5" x-text="sub.nama"></div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'jabatan'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'golongan'">
                                                        <div class="w-full px-0.5">
                                                            <span class="inline-block px-1 py-0.2 rounded bg-purple-100 text-purple-900 border border-purple-200 text-[8px] font-bold font-mono uppercase mb-0.5" x-text="'Gol. ' + (sub.pegawai?.golongan || '-')"></span>
                                                            <div class="text-[7.5px] font-medium text-slate-700 leading-tight line-clamp-2 break-words" x-text="sub.pegawai?.nama || sub.nama"></div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'lowong'">
                                                        <div class="w-full px-0.5 text-center">
                                                            <div class="text-[8px] font-bold text-slate-800 leading-tight line-clamp-2 break-words" x-text="sub.nama"></div>
                                                            <div class="mt-0.5 flex items-center justify-center">
                                                                <span class="inline-flex items-center space-x-1 px-1.5 py-0.2 rounded-full text-[7.5px] font-extrabold border"
                                                                      :class="(sub.count_lowong || 0) > 0 ? 'bg-amber-500 text-white border-amber-600' : 'bg-slate-100 text-slate-400 border-slate-200'">
                                                                    <span class="w-1 h-1 rounded-full" :class="(sub.count_lowong || 0) > 0 ? 'bg-white animate-pulse' : 'bg-slate-400'"></span>
                                                                    <span x-text="(sub.count_lowong || 0) + ' Lowong'"></span>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'struktural'">
                                                        <div class="text-[8.5px] font-semibold text-blue-900 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'fungsional'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'all'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                </div>
                            </template>
                        </div>

                    </div>

                    <!-- ====================================================== -->
                    <!-- SATKER 2: DIT. PEMBINAAN TENAGA TEKNIS (5 SUBDIT/SUBBAG)-->
                    <!-- ====================================================== -->
                    <div 
                        x-show="filterSatker === 'all' || filterSatker === 'binganis'"
                        class="flex flex-col items-center shrink-0 w-[700px]">
                        
                        <!-- Header Penghubung Kolom 2: Garis Horizontal Penuh -->
                        <template x-if="filterSatker === 'all'">
                            <div class="relative w-full h-6">
                                <div class="absolute top-0 inset-x-0 h-0.5 bg-slate-400"></div>
                                <div class="absolute top-0 left-1/2 -translate-x-1/2 w-0.5 h-6 bg-slate-400"></div>
                            </div>
                        </template>
                        <template x-if="filterSatker !== 'all'">
                            <div class="w-0.5 h-6 bg-slate-400"></div>
                        </template>

                        <!-- Kotak Satker 2 (Ukuran Konsisten: w-64 h-24) -->
                        <div 
                            id="node-satker-binganis"
                            @click="showSatkerDetail('binganis')"
                            :title="'Dit. Pembinaan Tenaga Teknis' + (petaData.divisions.binganis.pegawai ? ' - ' + petaData.divisions.binganis.pegawai.nama : '')"
                            :class="isNodeHighlighted('Dit. Pembinaan Tenaga Teknis', petaData.divisions.binganis.pegawai, petaData.divisions.binganis) ? 'relative z-10 ring-4 ring-gold-400 bg-amber-900 border-gold-300 shadow-2xl scale-102 animate-pulse' : 'relative z-0 bg-gradient-to-br from-badilag-900 to-badilag-800 border-2 border-emerald-400'"
                            class="w-64 min-h-24 flex flex-col items-center justify-center p-3 rounded-xl text-white text-center shadow-md cursor-pointer hover:brightness-110 transition">
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 uppercase mb-1">
                                Eselon II/a
                            </span>
                            <template x-if="filterKategori === 'nama'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight text-gold-300 break-words" x-text="petaData.divisions.binganis.pegawai?.nama || 'Direktur Binganis'"></h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Dit. Pembinaan Tenaga Teknis</p>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'jabatan'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pembinaan Tenaga Teknis</h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Peradilan Agama</p>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'golongan'">
                                <div>
                                    <span class="inline-block px-2 py-0.5 rounded bg-purple-500/30 text-purple-200 border border-purple-400/50 text-[9.5px] font-extrabold uppercase mb-0.5" x-text="'Golongan ' + (petaData.divisions.binganis.pegawai?.golongan || 'IV/c')"></span>
                                    <h5 class="text-[11px] font-bold leading-tight break-words" x-text="petaData.divisions.binganis.pegawai?.nama || 'Direktur Binganis'"></h5>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'lowong'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pembinaan Tenaga Teknis</h5>
                                    <div class="mt-1 inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-amber-500/25 text-amber-200 border border-amber-400/40 text-[9.5px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                        <span x-text="(petaData.divisions.binganis.count_lowong || 0) + ' Posisi Lowong'"></span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'struktural'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight text-blue-300 break-words">Dit. Pembinaan Tenaga Teknis</h5>
                                    <span class="inline-block px-2 py-0.5 rounded bg-blue-500/30 text-blue-200 border border-blue-400/40 text-[9px] font-bold mt-1">Jabatan Pimpinan Tinggi Pratama</span>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'fungsional'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pembinaan Tenaga Teknis</h5>
                                    <div class="text-[9.5px] text-purple-200 mt-1 font-semibold" x-text="(petaData.divisions.binganis.count_fungsional || 0) + ' Jabatan Fungsional'"></div>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'all'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pembinaan Tenaga Teknis</h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Peradilan Agama</p>
                                </div>
                            </template>
                        </div>

                        <!-- Garis Turun dari Direktorat -->
                        <div class="w-0.5 h-6 bg-slate-400"></div>

                        <!-- 5 Unit di Bawah Binganis (Subbag TU & 4 Subdit) -->
                        <div class="w-full flex items-start justify-center">
                            <template x-for="(unit, uIdx) in petaData.divisions.binganis.units" :key="unit.id">
                                <div class="flex flex-col items-center w-[140px] shrink-0">
                                    
                                    <!-- Garis Cabang Horizontal & Vertikal Subdit -->
                                    <div class="relative w-full h-5">
                                        <div 
                                            :class="{
                                                'right-0 w-1/2': uIdx === 0,
                                                'inset-x-0 w-full': uIdx > 0 && uIdx < petaData.divisions.binganis.units.length - 1,
                                                'left-0 w-1/2': uIdx === petaData.divisions.binganis.units.length - 1
                                            }"
                                            class="absolute top-0 h-0.5 bg-slate-400"></div>
                                        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-0.5 h-5 bg-slate-400"></div>
                                    </div>

                                    <!-- Kotak Subdirektorat / Subbag TU (Ukuran Konsisten: w-[128px] min-h-[82px]) -->
                                    <div 
                                        :id="'node-unit-' + unit.id"
                                        @click="showUnitDetail(unit)"
                                        :title="unit.nama + (unit.pegawai ? ' - ' + unit.pegawai.nama + ' (' + (unit.pegawai.golongan || '-') + ')' : '')"
                                        :class="isNodeHighlighted(unit.nama, unit.pegawai, unit) ? 'relative z-10 ring-3 ring-gold-400 bg-amber-900 border-gold-300 shadow-xl scale-102 animate-pulse' : 'relative z-0 bg-slate-800 hover:bg-slate-700 border-slate-700'"
                                        class="w-[128px] min-h-[82px] flex flex-col items-center justify-center p-2 rounded-xl text-white text-center shadow-xs border cursor-pointer transition duration-150">
                                        <span 
                                            :class="unit.tipe === 'subdirektorat' ? 'bg-blue-500/25 text-blue-300 border-blue-400/40' : 'bg-emerald-500/25 text-emerald-300 border-emerald-400/40'"
                                            class="text-[7.5px] font-bold px-1.5 py-0.5 rounded uppercase border mb-1">
                                            <span x-text="unit.tipe === 'subdirektorat' ? 'Eselon III/a' : 'Eselon IV/a'"></span>
                                        </span>
                                        <template x-if="filterKategori === 'nama'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight text-gold-300 line-clamp-3 break-words" x-text="unit.pegawai?.nama || unit.nama"></h6>
                                                <div class="text-[7.5px] text-slate-300 mt-0.5 line-clamp-2 break-words" x-text="unit.nama"></div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'jabatan'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9.5px] font-bold leading-tight line-clamp-3 break-words" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'golongan'">
                                            <div class="w-full px-0.5">
                                                <span class="inline-block px-1 py-0.2 rounded bg-purple-500/30 text-purple-200 border border-purple-400/40 text-[8px] font-bold font-mono uppercase mb-0.5" x-text="'Gol. ' + (unit.pegawai?.golongan || '-')"></span>
                                                <div class="text-[8px] font-medium leading-tight line-clamp-2 break-words" x-text="unit.pegawai?.nama || unit.nama"></div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'lowong'">
                                            <div class="w-full px-0.5 text-center">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-2 break-words" x-text="unit.nama"></h6>
                                                <div class="mt-1 flex items-center justify-center">
                                                    <span class="inline-flex items-center space-x-1 px-1.5 py-0.5 rounded-full text-[8px] font-extrabold border"
                                                          :class="(unit.count_lowong || 0) > 0 ? 'bg-amber-400 text-slate-900 border-amber-300' : 'bg-slate-700/60 text-slate-400 border-slate-600'">
                                                        <span class="w-1.5 h-1.5 rounded-full" :class="(unit.count_lowong || 0) > 0 ? 'bg-amber-900 animate-pulse' : 'bg-slate-500'"></span>
                                                        <span x-text="(unit.count_lowong || 0) + ' Lowong'"></span>
                                                    </span>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'struktural'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-3 break-words text-blue-200" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'fungsional'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-3 break-words" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'all'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9.5px] font-bold leading-tight line-clamp-3 break-words px-0.5" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Garis Turun ke Seksi jika ada -->
                                    <template x-if="unit.sub_units.length > 0">
                                        <div class="w-0.5 h-4 bg-slate-400"></div>
                                    </template>

                                    <!-- Kolom Seksi di Bawah Subdit -->
                                    <div class="flex flex-col items-center w-full">
                                        <template x-for="(sub, sIdx) in unit.sub_units" :key="sub.id">
                                            <div class="flex flex-col items-center w-full">
                                                <template x-if="sIdx > 0">
                                                    <div class="w-0.5 h-3 bg-slate-300"></div>
                                                </template>

                                                <!-- Kotak Seksi (Ukuran Konsisten: w-[128px] min-h-[74px]) -->
                                                <div 
                                                    :id="'node-sub-' + sub.id"
                                                    @click="showUnitDetail(sub)"
                                                    :title="sub.nama + (sub.pegawai ? ' - ' + sub.pegawai.nama + ' (' + (sub.pegawai.golongan || '-') + ')' : '')"
                                                    :class="isNodeHighlighted(sub.nama, sub.pegawai, sub) ? 'relative z-10 ring-3 ring-gold-400 bg-amber-100 border-amber-500 shadow-xl scale-102 animate-pulse' : 'relative z-0 bg-white border-slate-300 hover:border-emerald-500 hover:bg-emerald-50/50'"
                                                    class="w-[128px] min-h-[74px] flex flex-col items-center justify-center p-1.5 rounded-xl border text-center shadow-2xs transition duration-150 cursor-pointer">
                                                    <span class="text-[7px] font-bold px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-800 uppercase mb-0.5">
                                                        Eselon IV/a
                                                    </span>
                                                    <template x-if="filterKategori === 'nama'">
                                                        <div class="w-full px-0.5">
                                                            <div class="text-[8.5px] font-bold text-emerald-900 leading-tight line-clamp-2 break-words" x-text="sub.pegawai?.nama || sub.nama"></div>
                                                            <div class="text-[7.5px] text-slate-500 line-clamp-2 break-words mt-0.5" x-text="sub.nama"></div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'jabatan'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'golongan'">
                                                        <div class="w-full px-0.5">
                                                            <span class="inline-block px-1 py-0.2 rounded bg-purple-100 text-purple-900 border border-purple-200 text-[8px] font-bold font-mono uppercase mb-0.5" x-text="'Gol. ' + (sub.pegawai?.golongan || '-')"></span>
                                                            <div class="text-[7.5px] font-medium text-slate-700 leading-tight line-clamp-2 break-words" x-text="sub.pegawai?.nama || sub.nama"></div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'lowong'">
                                                        <div class="w-full px-0.5 text-center">
                                                            <div class="text-[8px] font-bold text-slate-800 leading-tight line-clamp-2 break-words" x-text="sub.nama"></div>
                                                            <div class="mt-0.5 flex items-center justify-center">
                                                                <span class="inline-flex items-center space-x-1 px-1.5 py-0.2 rounded-full text-[7.5px] font-extrabold border"
                                                                      :class="(sub.count_lowong || 0) > 0 ? 'bg-amber-500 text-white border-amber-600' : 'bg-slate-100 text-slate-400 border-slate-200'">
                                                                    <span class="w-1 h-1 rounded-full" :class="(sub.count_lowong || 0) > 0 ? 'bg-white animate-pulse' : 'bg-slate-400'"></span>
                                                                    <span x-text="(sub.count_lowong || 0) + ' Lowong'"></span>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'struktural'">
                                                        <div class="text-[8.5px] font-semibold text-blue-900 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'fungsional'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'all'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                </div>
                            </template>
                        </div>

                    </div>

                    <!-- ====================================================== -->
                    <!-- SATKER 3: DIT. PEMBINAAN ADMINISTRASI (4 SUBDIT/SUBBAG)-->
                    <!-- ====================================================== -->
                    <div 
                        x-show="filterSatker === 'all' || filterSatker === 'binadmin'"
                        class="flex flex-col items-center shrink-0 w-[560px]">
                        
                        <!-- Header Penghubung Kolom 3: Garis Horizontal Penuh -->
                        <template x-if="filterSatker === 'all'">
                            <div class="relative w-full h-6">
                                <div class="absolute top-0 inset-x-0 h-0.5 bg-slate-400"></div>
                                <div class="absolute top-0 left-1/2 -translate-x-1/2 w-0.5 h-6 bg-slate-400"></div>
                            </div>
                        </template>
                        <template x-if="filterSatker !== 'all'">
                            <div class="w-0.5 h-6 bg-slate-400"></div>
                        </template>

                        <!-- Kotak Satker 3 (Ukuran Konsisten: w-64 h-24) -->
                        <div 
                            id="node-satker-binadmin"
                            @click="showSatkerDetail('binadmin')"
                            :title="'Dit. Pembinaan Administrasi' + (petaData.divisions.binadmin.pegawai ? ' - ' + petaData.divisions.binadmin.pegawai.nama : '')"
                            :class="isNodeHighlighted('Dit. Pembinaan Administrasi', petaData.divisions.binadmin.pegawai, petaData.divisions.binadmin) ? 'relative z-10 ring-4 ring-gold-400 bg-amber-900 border-gold-300 shadow-2xl scale-102 animate-pulse' : 'relative z-0 bg-gradient-to-br from-badilag-900 to-badilag-800 border-2 border-emerald-400'"
                            class="w-64 min-h-24 flex flex-col items-center justify-center p-3 rounded-xl text-white text-center shadow-md cursor-pointer hover:brightness-110 transition">
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 uppercase mb-1">
                                Eselon II/a
                            </span>
                            <template x-if="filterKategori === 'nama'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight text-gold-300 break-words" x-text="petaData.divisions.binadmin.pegawai?.nama || 'Sutarno, S.I.P., M.M.'"></h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Direktur Pembinaan Administrasi</p>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'jabatan'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pembinaan Administrasi</h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Peradilan Agama</p>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'golongan'">
                                <div>
                                    <span class="inline-block px-2 py-0.5 rounded bg-purple-500/30 text-purple-200 border border-purple-400/50 text-[9.5px] font-extrabold uppercase mb-0.5" x-text="'Golongan ' + (petaData.divisions.binadmin.pegawai?.golongan || 'IV/c')"></span>
                                    <h5 class="text-[11px] font-bold leading-tight break-words" x-text="petaData.divisions.binadmin.pegawai?.nama || 'Sutarno, S.I.P., M.M.'"></h5>
                                    <p class="text-[9px] text-emerald-200">Direktur Binadmin</p>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'lowong'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pembinaan Administrasi</h5>
                                    <div class="mt-1 inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-amber-500/25 text-amber-200 border border-amber-400/40 text-[9.5px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                        <span x-text="(petaData.divisions.binadmin.count_lowong || 0) + ' Posisi Lowong'"></span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'struktural'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight text-blue-300 break-words">Dit. Pembinaan Administrasi</h5>
                                    <span class="inline-block px-2 py-0.5 rounded bg-blue-500/30 text-blue-200 border border-blue-400/40 text-[9px] font-bold mt-1">Jabatan Pimpinan Tinggi Pratama</span>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'fungsional'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pembinaan Administrasi</h5>
                                    <div class="text-[9.5px] text-purple-200 mt-1 font-semibold" x-text="(petaData.divisions.binadmin.count_fungsional || 0) + ' Jabatan Fungsional'"></div>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'all'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pembinaan Administrasi</h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Peradilan Agama</p>
                                </div>
                            </template>
                        </div>

                        <!-- Garis Turun dari Direktorat -->
                        <div class="w-0.5 h-6 bg-slate-400"></div>

                        <!-- 4 Unit di Bawah Binadmin -->
                        <div class="w-full flex items-start justify-center">
                            <template x-for="(unit, uIdx) in petaData.divisions.binadmin.units" :key="unit.id">
                                <div class="flex flex-col items-center w-[140px] shrink-0">
                                    
                                    <!-- Garis Cabang Horizontal & Vertikal Subdit -->
                                    <div class="relative w-full h-5">
                                        <div 
                                            :class="{
                                                'right-0 w-1/2': uIdx === 0,
                                                'inset-x-0 w-full': uIdx > 0 && uIdx < petaData.divisions.binadmin.units.length - 1,
                                                'left-0 w-1/2': uIdx === petaData.divisions.binadmin.units.length - 1
                                            }"
                                            class="absolute top-0 h-0.5 bg-slate-400"></div>
                                        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-0.5 h-5 bg-slate-400"></div>
                                    </div>

                                    <!-- Kotak Subdirektorat / Subbag TU (Ukuran Konsisten: w-[128px] min-h-[82px]) -->
                                    <div 
                                        :id="'node-unit-' + unit.id"
                                        @click="showUnitDetail(unit)"
                                        :title="unit.nama + (unit.pegawai ? ' - ' + unit.pegawai.nama + ' (' + (unit.pegawai.golongan || '-') + ')' : '')"
                                        :class="isNodeHighlighted(unit.nama, unit.pegawai, unit) ? 'relative z-10 ring-3 ring-gold-400 bg-amber-900 border-gold-300 shadow-xl scale-102 animate-pulse' : 'relative z-0 bg-slate-800 hover:bg-slate-700 border-slate-700'"
                                        class="w-[128px] min-h-[82px] flex flex-col items-center justify-center p-2 rounded-xl text-white text-center shadow-xs border cursor-pointer transition duration-150">
                                        <span 
                                            :class="unit.tipe === 'subdirektorat' ? 'bg-blue-500/25 text-blue-300 border-blue-400/40' : 'bg-emerald-500/25 text-emerald-300 border-emerald-400/40'"
                                            class="text-[7.5px] font-bold px-1.5 py-0.5 rounded uppercase border mb-1">
                                            <span x-text="unit.tipe === 'subdirektorat' ? 'Eselon III/a' : 'Eselon IV/a'"></span>
                                        </span>
                                        <template x-if="filterKategori === 'nama'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight text-gold-300 line-clamp-3 break-words" x-text="unit.pegawai?.nama || unit.nama"></h6>
                                                <div class="text-[7.5px] text-slate-300 mt-0.5 line-clamp-2 break-words" x-text="unit.nama"></div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'jabatan'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9.5px] font-bold leading-tight line-clamp-3 break-words" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'golongan'">
                                            <div class="w-full px-0.5">
                                                <span class="inline-block px-1 py-0.2 rounded bg-purple-500/30 text-purple-200 border border-purple-400/40 text-[8px] font-bold font-mono uppercase mb-0.5" x-text="'Gol. ' + (unit.pegawai?.golongan || '-')"></span>
                                                <div class="text-[8px] font-medium leading-tight line-clamp-2 break-words" x-text="unit.pegawai?.nama || unit.nama"></div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'lowong'">
                                            <div class="w-full px-0.5 text-center">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-2 break-words" x-text="unit.nama"></h6>
                                                <div class="mt-1 flex items-center justify-center">
                                                    <span class="inline-flex items-center space-x-1 px-1.5 py-0.5 rounded-full text-[8px] font-extrabold border"
                                                          :class="(unit.count_lowong || 0) > 0 ? 'bg-amber-400 text-slate-900 border-amber-300' : 'bg-slate-700/60 text-slate-400 border-slate-600'">
                                                        <span class="w-1.5 h-1.5 rounded-full" :class="(unit.count_lowong || 0) > 0 ? 'bg-amber-900 animate-pulse' : 'bg-slate-500'"></span>
                                                        <span x-text="(unit.count_lowong || 0) + ' Lowong'"></span>
                                                    </span>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'struktural'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-3 break-words text-blue-200" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'fungsional'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-3 break-words" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'all'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9.5px] font-bold leading-tight line-clamp-3 break-words px-0.5" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                    </div>

                                    <template x-if="unit.sub_units.length > 0">
                                        <div class="w-0.5 h-4 bg-slate-400"></div>
                                    </template>

                                    <!-- Kolom Seksi di Bawah Subdit -->
                                    <div class="flex flex-col items-center w-full">
                                        <template x-for="(sub, sIdx) in unit.sub_units" :key="sub.id">
                                            <div class="flex flex-col items-center w-full">
                                                <template x-if="sIdx > 0">
                                                    <div class="w-0.5 h-3 bg-slate-300"></div>
                                                </template>

                                                <!-- Kotak Seksi (Ukuran Konsisten: w-[128px] min-h-[74px]) -->
                                                <div 
                                                    :id="'node-sub-' + sub.id"
                                                    @click="showUnitDetail(sub)"
                                                    :title="sub.nama + (sub.pegawai ? ' - ' + sub.pegawai.nama + ' (' + (sub.pegawai.golongan || '-') + ')' : '')"
                                                    :class="isNodeHighlighted(sub.nama, sub.pegawai, sub) ? 'relative z-10 ring-3 ring-gold-400 bg-amber-100 border-amber-500 shadow-xl scale-102 animate-pulse' : 'relative z-0 bg-white border-slate-300 hover:border-emerald-500 hover:bg-emerald-50/50'"
                                                    class="w-[128px] min-h-[74px] flex flex-col items-center justify-center p-1.5 rounded-xl border text-center shadow-2xs transition duration-150 cursor-pointer">
                                                    <span class="text-[7px] font-bold px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-800 uppercase mb-0.5">
                                                        Eselon IV/a
                                                    </span>
                                                    <template x-if="filterKategori === 'nama'">
                                                        <div class="w-full px-0.5">
                                                            <div class="text-[8.5px] font-bold text-emerald-900 leading-tight line-clamp-2 break-words" x-text="sub.pegawai?.nama || sub.nama"></div>
                                                            <div class="text-[7.5px] text-slate-500 line-clamp-2 break-words mt-0.5" x-text="sub.nama"></div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'jabatan'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'golongan'">
                                                        <div class="w-full px-0.5">
                                                            <span class="inline-block px-1 py-0.2 rounded bg-purple-100 text-purple-900 border border-purple-200 text-[8px] font-bold font-mono uppercase mb-0.5" x-text="'Gol. ' + (sub.pegawai?.golongan || '-')"></span>
                                                            <div class="text-[7.5px] font-medium text-slate-700 leading-tight line-clamp-2 break-words" x-text="sub.pegawai?.nama || sub.nama"></div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'lowong'">
                                                        <div class="w-full px-0.5 text-center">
                                                            <div class="text-[8px] font-bold text-slate-800 leading-tight line-clamp-2 break-words" x-text="sub.nama"></div>
                                                            <div class="mt-0.5 flex items-center justify-center">
                                                                <span class="inline-flex items-center space-x-1 px-1.5 py-0.2 rounded-full text-[7.5px] font-extrabold border"
                                                                      :class="(sub.count_lowong || 0) > 0 ? 'bg-amber-500 text-white border-amber-600' : 'bg-slate-100 text-slate-400 border-slate-200'">
                                                                    <span class="w-1 h-1 rounded-full" :class="(sub.count_lowong || 0) > 0 ? 'bg-white animate-pulse' : 'bg-slate-400'"></span>
                                                                    <span x-text="(sub.count_lowong || 0) + ' Lowong'"></span>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'struktural'">
                                                        <div class="text-[8.5px] font-semibold text-blue-900 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'fungsional'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'all'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                </div>
                            </template>
                        </div>

                    </div>

                    <!-- ====================================================== -->
                    <!-- SATKER 4: DIT. PRANATA DAN TATA LAKSANA (PRATALAK)     -->
                    <!-- ====================================================== -->
                    <div 
                        x-show="filterSatker === 'all' || filterSatker === 'pratalak'"
                        class="flex flex-col items-center shrink-0 w-[280px]">
                        
                        <!-- Header Penghubung Kolom 4: Garis Horizontal dari kiri ke tengah -->
                        <template x-if="filterSatker === 'all'">
                            <div class="relative w-full h-6">
                                <div class="absolute top-0 left-0 w-1/2 h-0.5 bg-slate-400"></div>
                                <div class="absolute top-0 left-1/2 -translate-x-1/2 w-0.5 h-6 bg-slate-400"></div>
                            </div>
                        </template>
                        <template x-if="filterSatker !== 'all'">
                            <div class="w-0.5 h-6 bg-slate-400"></div>
                        </template>

                        <!-- Kotak Satker 4 (Ukuran Konsisten: w-64 h-24) -->
                        <div 
                            id="node-satker-pratalak"
                            @click="showSatkerDetail('pratalak')"
                            :title="'Dit. Pranata & Tata Laksana' + (petaData.divisions.pratalak.pegawai ? ' - ' + petaData.divisions.pratalak.pegawai.nama : '')"
                            :class="isNodeHighlighted('Dit. Pranata & Tata Laksana', petaData.divisions.pratalak.pegawai, petaData.divisions.pratalak) ? 'relative z-10 ring-4 ring-gold-400 bg-amber-900 border-gold-300 shadow-2xl scale-102 animate-pulse' : 'relative z-0 bg-gradient-to-br from-badilag-900 to-badilag-800 border-2 border-emerald-400'"
                            class="w-64 min-h-24 flex flex-col items-center justify-center p-3 rounded-xl text-white text-center shadow-md cursor-pointer hover:brightness-110 transition">
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 uppercase mb-1">
                                Eselon II/a
                            </span>
                            <template x-if="filterKategori === 'nama'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight text-gold-300 break-words" x-text="petaData.divisions.pratalak.pegawai?.nama || 'Direktur Pratalak'"></h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Dit. Pranata &amp; Tata Laksana</p>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'jabatan'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pranata &amp; Tata Laksana</h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Perdata Agama</p>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'golongan'">
                                <div>
                                    <span class="inline-block px-2 py-0.5 rounded bg-purple-500/30 text-purple-200 border border-purple-400/50 text-[9.5px] font-extrabold uppercase mb-0.5" x-text="'Golongan ' + (petaData.divisions.pratalak.pegawai?.golongan || 'IV/c')"></span>
                                    <h5 class="text-[11px] font-bold leading-tight break-words" x-text="petaData.divisions.pratalak.pegawai?.nama || 'Direktur Pratalak'"></h5>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'lowong'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pranata &amp; Tata Laksana</h5>
                                    <div class="mt-1 inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-amber-500/25 text-amber-200 border border-amber-400/40 text-[9.5px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                        <span x-text="(petaData.divisions.pratalak.count_lowong || 0) + ' Posisi Lowong'"></span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'struktural'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight text-blue-300 break-words">Dit. Pranata &amp; Tata Laksana</h5>
                                    <span class="inline-block px-2 py-0.5 rounded bg-blue-500/30 text-blue-200 border border-blue-400/40 text-[9px] font-bold mt-1">Jabatan Pimpinan Tinggi Pratama</span>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'fungsional'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pranata &amp; Tata Laksana</h5>
                                    <div class="text-[9.5px] text-purple-200 mt-1 font-semibold" x-text="(petaData.divisions.pratalak.count_fungsional || 0) + ' Jabatan Fungsional'"></div>
                                </div>
                            </template>
                            <template x-if="filterKategori === 'all'">
                                <div>
                                    <h5 class="text-xs font-extrabold leading-tight break-words">Dit. Pranata &amp; Tata Laksana</h5>
                                    <p class="text-[10px] text-emerald-200 mt-0.5">Perdata Agama</p>
                                </div>
                            </template>
                        </div>

                        <!-- Garis Turun dari Direktorat -->
                        <div class="w-0.5 h-6 bg-slate-400"></div>

                        <!-- Subdirektorat Pratalak -->
                        <div class="w-full flex items-start justify-center">
                            <template x-for="unit in petaData.divisions.pratalak.units" :key="unit.id">
                                <div class="flex flex-col items-center w-[140px] shrink-0">
                                    
                                    <!-- Garis Vertikal Lurus ke Subdit (Tunggal) -->
                                    <div class="w-0.5 h-5 bg-slate-400"></div>

                                    <!-- Kotak Subdirektorat (Ukuran Konsisten: w-[128px] min-h-[82px]) -->
                                    <div 
                                        :id="'node-unit-' + unit.id"
                                        @click="showUnitDetail(unit)"
                                        :title="unit.nama + (unit.pegawai ? ' - ' + unit.pegawai.nama + ' (' + (unit.pegawai.golongan || '-') + ')' : '')"
                                        :class="isNodeHighlighted(unit.nama, unit.pegawai, unit) ? 'relative z-10 ring-3 ring-gold-400 bg-amber-900 border-gold-300 shadow-xl scale-102 animate-pulse' : 'relative z-0 bg-slate-800 hover:bg-slate-700 border-slate-700'"
                                        class="w-[128px] min-h-[82px] flex flex-col items-center justify-center p-2 rounded-xl text-white text-center shadow-xs border cursor-pointer transition duration-150">
                                        <span class="text-[7.5px] font-bold px-1.5 py-0.5 rounded uppercase bg-blue-500/25 text-blue-300 border border-blue-400/40 mb-1">
                                            Eselon III/a
                                        </span>
                                        <template x-if="filterKategori === 'nama'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight text-gold-300 line-clamp-3 break-words" x-text="unit.pegawai?.nama || unit.nama"></h6>
                                                <div class="text-[7.5px] text-slate-300 mt-0.5 line-clamp-2 break-words" x-text="unit.nama"></div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'jabatan'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9.5px] font-bold leading-tight line-clamp-3 break-words" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'golongan'">
                                            <div class="w-full px-0.5">
                                                <span class="inline-block px-1 py-0.2 rounded bg-purple-500/30 text-purple-200 border border-purple-400/40 text-[8px] font-bold font-mono uppercase mb-0.5" x-text="'Gol. ' + (unit.pegawai?.golongan || '-')"></span>
                                                <div class="text-[8px] font-medium leading-tight line-clamp-2 break-words" x-text="unit.pegawai?.nama || unit.nama"></div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'lowong'">
                                            <div class="w-full px-0.5 text-center">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-2 break-words" x-text="unit.nama"></h6>
                                                <div class="mt-1 flex items-center justify-center">
                                                    <span class="inline-flex items-center space-x-1 px-1.5 py-0.5 rounded-full text-[8px] font-extrabold border"
                                                          :class="(unit.count_lowong || 0) > 0 ? 'bg-amber-400 text-slate-900 border-amber-300' : 'bg-slate-700/60 text-slate-400 border-slate-600'">
                                                        <span class="w-1.5 h-1.5 rounded-full" :class="(unit.count_lowong || 0) > 0 ? 'bg-amber-900 animate-pulse' : 'bg-slate-500'"></span>
                                                        <span x-text="(unit.count_lowong || 0) + ' Lowong'"></span>
                                                    </span>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'struktural'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-3 break-words text-blue-200" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'fungsional'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9px] font-bold leading-tight line-clamp-3 break-words" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                        <template x-if="filterKategori === 'all'">
                                            <div class="w-full px-0.5">
                                                <h6 class="text-[9.5px] font-bold leading-tight line-clamp-3 break-words px-0.5" x-text="unit.nama"></h6>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="w-0.5 h-4 bg-slate-400"></div>

                                    <!-- Kolom 3 Seksi di Bawah Subdit Syar'iyah -->
                                    <div class="flex flex-col items-center w-full">
                                        <template x-for="(sub, sIdx) in unit.sub_units" :key="sub.id">
                                            <div class="flex flex-col items-center w-full">
                                                <template x-if="sIdx > 0">
                                                    <div class="w-0.5 h-3 bg-slate-300"></div>
                                                </template>

                                                <!-- Kotak Seksi (Ukuran Konsisten: w-[128px] min-h-[74px]) -->
                                                <div 
                                                    :id="'node-sub-' + sub.id"
                                                    @click="showUnitDetail(sub)"
                                                    :title="sub.nama + (sub.pegawai ? ' - ' + sub.pegawai.nama + ' (' + (sub.pegawai.golongan || '-') + ')' : '')"
                                                    :class="isNodeHighlighted(sub.nama, sub.pegawai, sub) ? 'relative z-10 ring-3 ring-gold-400 bg-amber-100 border-amber-500 shadow-xl scale-102 animate-pulse' : 'relative z-0 bg-white border-slate-300 hover:border-emerald-500 hover:bg-emerald-50/50'"
                                                    class="w-[128px] min-h-[74px] flex flex-col items-center justify-center p-1.5 rounded-xl border text-center shadow-2xs transition duration-150 cursor-pointer">
                                                    <span class="text-[7px] font-bold px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-800 uppercase mb-0.5">
                                                        Eselon IV/a
                                                    </span>
                                                    <template x-if="filterKategori === 'nama'">
                                                        <div class="w-full px-0.5">
                                                            <div class="text-[8.5px] font-bold text-emerald-900 leading-tight line-clamp-2 break-words" x-text="sub.pegawai?.nama || sub.nama"></div>
                                                            <div class="text-[7.5px] text-slate-500 line-clamp-2 break-words mt-0.5" x-text="sub.nama"></div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'jabatan'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'golongan'">
                                                        <div class="w-full px-0.5">
                                                            <span class="inline-block px-1 py-0.2 rounded bg-purple-100 text-purple-900 border border-purple-200 text-[8px] font-bold font-mono uppercase mb-0.5" x-text="'Gol. ' + (sub.pegawai?.golongan || '-')"></span>
                                                            <div class="text-[7.5px] font-medium text-slate-700 leading-tight line-clamp-2 break-words" x-text="sub.pegawai?.nama || sub.nama"></div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'lowong'">
                                                        <div class="w-full px-0.5 text-center">
                                                            <div class="text-[8px] font-bold text-slate-800 leading-tight line-clamp-2 break-words" x-text="sub.nama"></div>
                                                            <div class="mt-0.5 flex items-center justify-center">
                                                                <span class="inline-flex items-center space-x-1 px-1.5 py-0.2 rounded-full text-[7.5px] font-extrabold border"
                                                                      :class="(sub.count_lowong || 0) > 0 ? 'bg-amber-500 text-white border-amber-600' : 'bg-slate-100 text-slate-400 border-slate-200'">
                                                                    <span class="w-1 h-1 rounded-full" :class="(sub.count_lowong || 0) > 0 ? 'bg-white animate-pulse' : 'bg-slate-400'"></span>
                                                                    <span x-text="(sub.count_lowong || 0) + ' Lowong'"></span>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filterKategori === 'struktural'">
                                                        <div class="text-[8.5px] font-semibold text-blue-900 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'fungsional'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                    <template x-if="filterKategori === 'all'">
                                                        <div class="text-[8.5px] font-semibold text-slate-800 leading-tight line-clamp-3 break-words px-0.5 w-full" x-text="sub.nama"></div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                </div>
                            </template>
                        </div>

                    </div>

                </div>

            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODE 2: TAMPILAN RINCIAN SATKER & FORMASI JABATAN (EXPECTED)  -->
        <!-- ============================================================== -->
        <div x-show="viewMode === 'expected' && expectedSubView === 'daftar'" x-cloak class="space-y-4">
            
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-200 text-xs text-slate-500">
                <span>Klik kartu Satuan Kerja untuk melihat rincian seluruh formasi jabatan (termasuk lowong)</span>
                <div class="flex items-center space-x-2">
                    <button 
                        type="button" 
                        @click="openAllDivisions()"
                        class="px-2.5 py-1 rounded-lg text-slate-700 bg-slate-100 hover:bg-slate-200 font-semibold transition">
                        Buka Semua
                    </button>
                    <button 
                        type="button" 
                        @click="closeAllDivisions()"
                        class="px-2.5 py-1 rounded-lg text-slate-700 bg-slate-100 hover:bg-slate-200 font-semibold transition">
                        Tutup Semua
                    </button>
                </div>
            </div>

            <template x-for="(divKey, divIdx) in filteredDivisionKeys" :key="divKey">
                <div class="rounded-2xl border transition-all duration-200 overflow-hidden"
                     :class="isDivisionOpen(divKey) ? 'border-badilag-600 bg-slate-50/40 shadow-xs' : 'border-slate-200 bg-white'">
                    
                    <!-- Header Kartu Satker -->
                    <div 
                        @click="toggleDivision(divKey)"
                        class="p-4 sm:p-5 flex items-center justify-between cursor-pointer select-none hover:bg-slate-50/80 transition">
                        
                        <div class="flex items-center space-x-3.5">
                            <span 
                                class="text-xs font-bold px-2.5 py-1 rounded-lg uppercase tracking-wider transition shrink-0"
                                :class="isDivisionOpen(divKey) ? 'bg-badilag-800 text-white' : 'bg-slate-100 text-slate-700'"
                                x-text="'Satker ' + (divIdx + 1)">
                            </span>
                            <div>
                                <h4 class="text-sm sm:text-base font-bold text-slate-900 leading-snug" x-text="petaData.divisions[divKey].nama"></h4>
                                <div class="flex items-center space-x-2 text-xs text-slate-500 mt-0.5">
                                    <span x-text="petaData.divisions[divKey].pimpinan + ' (' + petaData.divisions[divKey].eselon + ')'"></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center space-x-3 shrink-0">
                            <div class="hidden sm:flex items-center space-x-1.5 text-xs">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                    Struktural: <span x-text="petaData.divisions[divKey].count_struktural"></span>
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                    Fungsional: <span x-text="petaData.divisions[divKey].count_fungsional"></span>
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Terisi: <span x-text="petaData.divisions[divKey].count_terisi || 0"></span>
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                    Lowong: <span x-text="petaData.divisions[divKey].count_lowong || 0"></span>
                                </span>
                            </div>

                            <span class="text-xs font-bold font-mono px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-900 border border-emerald-200"
                                  x-text="petaData.divisions[divKey].total_jabatan + ' Formasi'">
                            </span>

                            <svg 
                                class="w-5 h-5 text-slate-400 transform transition-transform duration-200" 
                                :class="isDivisionOpen(divKey) ? 'rotate-180 text-badilag-800' : ''"
                                fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>

                    </div>

                    <!-- Panel Rincian Jabatan -->
                    <div x-show="isDivisionOpen(divKey)" x-cloak class="p-5 sm:p-6 border-t border-slate-200/80 bg-slate-50/50 space-y-6">
                        
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200 flex-wrap gap-2 text-xs">
                            <div class="flex items-center space-x-2">
                                <span class="font-bold text-slate-700">Daftar Formasi Jabatan Sesuai Anjab</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-600 font-mono font-bold" x-text="getFilteredDivisionJabatans(divKey).length + ' Formasi'"></span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                    Struktural: <span x-text="getDivisionJabatansByCategory(divKey, 'Struktural').length"></span>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                    Fungsional: <span x-text="getDivisionJabatansByCategory(divKey, 'Fungsional').length"></span>
                                </span>
                            </div>
                        </div>

                        <!-- Jika Kosong -->
                        <template x-if="getFilteredDivisionJabatans(divKey).length === 0">
                            <div class="p-8 text-center bg-white rounded-xl border border-slate-200 text-slate-500">
                                <p class="text-xs font-semibold text-slate-700">Tidak ada jabatan yang sesuai dengan filter pencarian</p>
                            </div>
                        </template>

                        <!-- Jabatan Struktural -->
                        <template x-if="getDivisionJabatansByCategory(divKey, 'Struktural').length > 0">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center space-x-2">
                                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-700">Jabatan Struktural</h5>
                                    </div>
                                    <span class="text-[11px] font-mono font-bold text-blue-700" x-text="getDivisionJabatansByCategory(divKey, 'Struktural').length + ' Jabatan'"></span>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                    <template x-for="jab in getDivisionJabatansByCategory(divKey, 'Struktural')" :key="jab.id">
                                        <div class="p-3 rounded-xl border bg-white border-slate-200/90 shadow-2xs hover:border-blue-300 transition flex items-center justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="text-xs font-medium text-slate-800 leading-snug break-words" x-html="highlightText(jab.jabatan)"></span>
                                                    <template x-if="jab.kode_jabatan && jab.kode_jabatan !== '-'">
                                                        <span class="font-mono text-[9px] px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 border border-slate-200 font-semibold" x-text="jab.kode_jabatan"></span>
                                                    </template>
                                                </div>
                                                <div class="text-[10px] text-slate-400 mt-0.5 truncate" x-text="jab.sub_unit_nama !== '-' ? jab.sub_unit_nama : jab.bagian_nama"></div>
                                                <template x-if="jab.pegawai">
                                                    <div class="mt-1 flex items-center space-x-1.5 text-[10.5px]">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        <span class="font-bold text-slate-700 truncate" x-text="jab.pegawai.nama"></span>
                                                        <span class="text-slate-400">&bull;</span>
                                                        <span class="font-mono font-bold text-purple-700" x-text="'Gol. ' + jab.pegawai.golongan"></span>
                                                    </div>
                                                </template>
                                                <template x-if="!jab.pegawai">
                                                    <div class="mt-1 flex items-center space-x-1 text-[10px] text-amber-700 font-semibold italic">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                        <span>Lowong / Kebutuhan</span>
                                                    </div>
                                                </template>
                                            </div>
                                            <div class="flex flex-col items-end gap-1 shrink-0">
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 whitespace-nowrap bg-blue-100 text-blue-800 border border-blue-200">
                                                    Struktural
                                                </span>
                                                <span :class="jab.pegawai ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-amber-100 text-amber-800 border-amber-300'" class="px-2 py-0.5 rounded-full text-[9px] font-bold border whitespace-nowrap" x-text="jab.pegawai ? 'Terisi' : 'Lowong'"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- Jabatan Fungsional -->
                        <template x-if="getDivisionJabatansByCategory(divKey, 'Fungsional').length > 0">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center space-x-2">
                                        <span class="w-2.5 h-2.5 rounded-full bg-purple-600"></span>
                                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-700">Jabatan Fungsional</h5>
                                    </div>
                                    <span class="text-[11px] font-mono font-bold text-purple-700" x-text="getDivisionJabatansByCategory(divKey, 'Fungsional').length + ' Jabatan'"></span>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                    <template x-for="jab in getDivisionJabatansByCategory(divKey, 'Fungsional')" :key="jab.id">
                                        <div class="p-3 rounded-xl border bg-white border-slate-200/90 shadow-2xs hover:border-purple-300 transition flex items-center justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="text-xs font-medium text-slate-800 leading-snug break-words" x-html="highlightText(jab.jabatan)"></span>
                                                    <template x-if="jab.kode_jabatan && jab.kode_jabatan !== '-'">
                                                        <span class="font-mono text-[9px] px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 border border-slate-200 font-semibold" x-text="jab.kode_jabatan"></span>
                                                    </template>
                                                </div>
                                                <div class="text-[10px] text-slate-400 mt-0.5 truncate" x-text="jab.sub_unit_nama !== '-' ? jab.sub_unit_nama : jab.bagian_nama"></div>
                                                <template x-if="jab.pegawai">
                                                    <div class="mt-1 flex items-center space-x-1.5 text-[10.5px]">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        <span class="font-bold text-slate-700 truncate" x-text="jab.pegawai.nama"></span>
                                                        <span class="text-slate-400">&bull;</span>
                                                        <span class="font-mono font-bold text-purple-700" x-text="'Gol. ' + jab.pegawai.golongan"></span>
                                                    </div>
                                                </template>
                                                <template x-if="!jab.pegawai">
                                                    <div class="mt-1 flex items-center space-x-1 text-[10px] text-amber-700 font-semibold italic">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                        <span>Lowong / Kebutuhan</span>
                                                    </div>
                                                </template>
                                            </div>
                                            <div class="flex flex-col items-end gap-1 shrink-0">
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 whitespace-nowrap bg-purple-100 text-purple-800 border border-purple-200">
                                                    Fungsional
                                                </span>
                                                <span :class="jab.pegawai ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-amber-100 text-amber-800 border-amber-300'" class="px-2 py-0.5 rounded-full text-[9px] font-bold border whitespace-nowrap" x-text="jab.pegawai ? 'Terisi' : 'Lowong'"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                    </div>

                </div>
            </template>
        </div>

    </div>

    <!-- 4. HASIL PENCARIAN DATA PEGAWAI & FORMASI (DILETAKKAN DI PALING BAWAH SESUAI PERMINTAAN USER) -->
    <div id="section-hasil-pencarian" x-show="isFilterActive" x-cloak class="bg-gradient-to-r from-badilag-950 via-badilag-900 to-emerald-900 rounded-2xl p-5 sm:p-6 text-white shadow-lg">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-emerald-800/80">
            <div class="flex items-center space-x-2 flex-wrap gap-2">
                <span class="text-xs sm:text-sm font-bold text-emerald-200 flex items-center">
                    <svg class="w-4 h-4 mr-2 text-gold-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span x-text="filterKategori === 'lowong' ? 'Daftar Posisi Kosong / Lowong (Struktur yang Diharapkan):' : 'Hasil Pencarian Data Pegawai & Formasi:'"></span>
                </span>
                <span class="text-xs font-mono font-bold px-2.5 py-0.5 rounded-full"
                      :class="filterKategori === 'lowong' ? 'bg-amber-400 text-slate-900' : 'bg-gold-400 text-slate-900'"
                      x-text="totalFilteredCount + ' Posisi Cocok'"></span>
            </div>
            <button 
                type="button" 
                @click="resetFilter()"
                class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-xs text-emerald-200 hover:text-white transition flex items-center space-x-1 cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                <span>Reset Pencarian</span>
            </button>
        </div>

        <!-- Daftar Kartu Data Hasil Pencarian -->
        <div class="max-h-96 overflow-y-auto pr-1 space-y-2">
            <template x-for="j in filteredJabatanList" :key="j.id">
                <div 
                    @click="openJabatanDetail(j)"
                    class="p-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 flex items-center justify-between gap-3 transition cursor-pointer">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center space-x-2 flex-wrap gap-1">
                            <!-- Nama Pegawai / Formasi Jabatan -->
                            <span class="text-xs font-bold text-white leading-snug" x-html="highlightText(j.jabatan)"></span>
                            <!-- Badge Golongan atau Lowong -->
                            <template x-if="j.pegawai?.golongan && j.pegawai.golongan !== '-'">
                                <span class="text-[9.5px] font-mono font-bold px-2 py-0.5 rounded-full bg-purple-500/30 text-purple-200 border border-purple-400/40" x-text="'Gol. ' + j.pegawai.golongan"></span>
                            </template>
                            <template x-if="!j.pegawai || j.is_lowong">
                                <span class="text-[9.5px] font-bold px-2 py-0.5 rounded-full bg-amber-400/30 text-amber-200 border border-amber-300/40 flex items-center space-x-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                    <span>Lowong / Belum Ada Pemangku</span>
                                </span>
                            </template>
                            <template x-if="j.kode_jabatan && j.kode_jabatan !== '-'">
                                <span class="font-mono text-[9px] px-1.5 py-0.2 rounded bg-black/30 text-slate-300 font-semibold" x-text="j.kode_jabatan"></span>
                            </template>
                        </div>
                        <div class="text-[10px] text-emerald-200/90 mt-1 flex items-center space-x-1.5 flex-wrap">
                            <template x-if="j.pegawai?.nama">
                                <span class="text-white font-medium" x-text="j.pegawai.nama"></span>
                            </template>
                            <template x-if="j.pegawai?.nama">
                                <span>&bull;</span>
                            </template>
                            <span class="font-bold text-gold-300" x-text="getDivisionName(j.division_id)"></span>
                            <span>&bull;</span>
                            <span x-text="j.sub_unit_nama !== '-' ? j.sub_unit_nama : j.bagian_nama"></span>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2 shrink-0">
                        <button 
                            type="button"
                            @click.stop="focusOnJabatanNode(j)"
                            class="px-2.5 py-1 rounded-lg bg-gold-400/20 hover:bg-gold-400/30 text-gold-300 border border-gold-400/40 text-[10px] font-bold transition flex items-center space-x-1 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>Lihat di Bagan</span>
                        </button>
                        <span class="text-[10px] font-semibold text-emerald-200 hover:underline">
                            Detail &rarr;
                        </span>
                    </div>
                </div>
            </template>

            <!-- Jika Tidak Ada Data Cocok -->
            <template x-if="totalFilteredCount === 0">
                <div class="p-6 text-center text-xs text-emerald-200 bg-black/20 rounded-xl border border-white/10">
                    Tidak ditemukan data pegawai atau jabatan yang cocok dengan kriteria pencarian.
                </div>
            </template>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL DETAIL UNIT KERJA & RINCIAN FORMASI JABATAN              -->
    <!-- ============================================================== -->
    <div 
        x-show="modalUnit.open" 
        x-cloak 
        @keydown.escape.window="modalUnit.open = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        
        <div 
            @click.away="modalUnit.open = false"
            class="bg-white rounded-2xl max-w-xl w-full max-h-[85vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
            
            <!-- Header Modal -->
            <div class="p-5 bg-gradient-to-r from-badilag-900 to-badilag-800 text-white flex items-center justify-between">
                <div>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 uppercase" x-text="modalUnit.data?.eselon || 'Unit Kerja'"></span>
                    <h4 class="text-base font-bold text-white mt-1 leading-snug" x-text="modalUnit.data?.nama"></h4>
                    <template x-if="modalUnit.data?.satker">
                        <p class="text-xs text-emerald-200 mt-0.5" x-text="modalUnit.data.satker"></p>
                    </template>
                </div>
                <button 
                    type="button" 
                    @click="modalUnit.open = false" 
                    class="p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Content Modal: Profil Pejabat & Daftar Jabatan -->
            <div class="p-5 overflow-y-auto flex-1 space-y-4">
                
                <!-- PROFIL PEJABAT PEMANGKU (DARI DATA PEGAWAI) -->
                <template x-if="modalUnit.data?.pegawai">
                    <div class="p-4 rounded-xl bg-gradient-to-r from-emerald-50 via-teal-50 to-slate-50 border border-emerald-200/90 shadow-xs">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 mb-2.5 flex items-center space-x-1.5">
                            <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Pejabat / Pemangku Unit</span>
                        </div>
                        <div class="flex items-start space-x-3.5">
                            <div class="w-11 h-11 rounded-full bg-emerald-800 text-gold-300 font-extrabold flex items-center justify-center text-sm shrink-0 border-2 border-emerald-600 shadow-sm" x-text="modalUnit.data.pegawai.nama ? modalUnit.data.pegawai.nama.charAt(0) : 'P'"></div>
                            <div class="min-w-0 flex-1">
                                <h5 class="text-sm font-bold text-slate-900 leading-snug" x-text="modalUnit.data.pegawai.nama"></h5>
                                <div class="text-xs text-slate-600 mt-0.5" x-text="modalUnit.data.pegawai.jabatan"></div>
                                <div class="mt-2.5 flex items-center flex-wrap gap-2 text-[11px]">
                                    <span class="px-2.5 py-0.5 rounded-md bg-white border border-emerald-300 font-mono font-bold text-emerald-900" x-text="'NIP. ' + modalUnit.data.pegawai.nip"></span>
                                    <span class="px-2.5 py-0.5 rounded-md bg-purple-100 border border-purple-200 font-bold text-purple-900" x-text="'Gol. ' + modalUnit.data.pegawai.golongan"></span>
                                    <template x-if="modalUnit.data.pegawai.pangkat && modalUnit.data.pegawai.pangkat !== '-'">
                                        <span class="px-2.5 py-0.5 rounded-md bg-blue-100 border border-blue-200 text-blue-900 font-medium" x-text="modalUnit.data.pegawai.pangkat"></span>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- INDIKATOR KEPALA UNIT LOWONG (PADA MODE EXPECTED) -->
                <template x-if="!modalUnit.data?.pegawai && viewMode === 'expected'">
                    <div class="p-3.5 rounded-xl bg-amber-50/80 border border-amber-200/90 shadow-xs flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-full bg-amber-100 border border-amber-300 text-amber-700 flex items-center justify-center font-bold text-sm shrink-0">
                            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <div>
                            <div class="inline-flex items-center space-x-1.5 px-2 py-0.5 rounded-full bg-amber-200/70 text-amber-800 text-[10px] font-extrabold uppercase">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                <span>Pimpinan / Kepala Unit Lowong</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1">Jabatan pimpinan unit ini belum memiliki pemangku riil (Kebutuhan Formasi Sesuai Dokumen Anjab).</p>
                        </div>
                    </div>
                </template>

                <div class="flex items-center justify-between text-xs text-slate-500 pb-2 border-b border-slate-200">
                    <span class="font-bold text-slate-700" x-text="viewMode === 'expected' ? 'Seluruh Formasi Jabatan Sesuai Anjab' : 'Formasi Jabatan Terisi'"></span>
                    <span class="font-mono font-bold" x-text="getModalJabatans().length + ' Formasi'"></span>
                </div>

                <div class="space-y-2">
                    <template x-for="j in getModalJabatans()" :key="j.id">
                        <div class="p-3 rounded-xl border flex items-center justify-between gap-3 transition"
                             :class="j.pegawai ? 'border-slate-200 bg-slate-50/70' : 'border-amber-200 bg-amber-50/40'">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-xs font-bold text-slate-900 break-words" x-html="highlightText(j.jabatan)"></span>
                                    <template x-if="j.kode_jabatan && j.kode_jabatan !== '-'">
                                        <span class="font-mono text-[9px] px-1.5 py-0.2 rounded bg-slate-200 text-slate-700 font-semibold" x-text="j.kode_jabatan"></span>
                                    </template>
                                </div>
                                <div class="text-[10px] text-slate-400 mt-0.5" x-text="j.sub_unit_nama !== '-' ? j.sub_unit_nama : j.bagian_nama"></div>
                                <template x-if="j.pegawai">
                                    <div class="mt-1.5 flex items-center space-x-1.5 text-[10.5px]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span class="font-bold text-slate-700 truncate" x-text="j.pegawai.nama"></span>
                                        <span class="text-slate-400">&bull;</span>
                                        <span class="font-mono font-bold text-purple-700" x-text="'Gol. ' + j.pegawai.golongan"></span>
                                    </div>
                                </template>
                                <template x-if="!j.pegawai">
                                    <div class="mt-1.5 flex items-center space-x-1 text-[10px] text-amber-700 font-semibold italic">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Lowong / Kebutuhan</span>
                                    </div>
                                </template>
                            </div>
                            <div class="flex flex-col items-end gap-1 shrink-0">
                                <span 
                                    :class="j.kategori === 'Struktural' ? 'bg-blue-100 text-blue-800 border-blue-200' : 'bg-purple-100 text-purple-800 border-purple-200'"
                                    class="text-[9px] font-bold px-2 py-0.5 rounded-full border whitespace-nowrap" 
                                    x-text="j.kategori">
                                </span>
                                <template x-if="viewMode === 'expected'">
                                    <span :class="j.pegawai ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-amber-100 text-amber-800 border-amber-300'" class="px-2 py-0.5 rounded-full text-[9px] font-bold border whitespace-nowrap" x-text="j.pegawai ? 'Terisi' : 'Lowong'"></span>
                                </template>
                            </div>
                        </div>
                    </template>
                    <template x-if="getModalJabatans().length === 0">
                        <p class="text-xs text-slate-500 text-center py-6" x-text="viewMode === 'expected' ? 'Belum ada data formasi pada unit ini.' : 'Belum ada formasi jabatan terisi pada unit ini.'"></p>
                    </template>
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end">
                <button 
                    type="button" 
                    @click="modalUnit.open = false" 
                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition">
                    Tutup
                </button>
            </div>

        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function strukturApp() {
        return {
            petaDataExisting: @json($petaDataExisting),
            petaDataExpected: @json($petaDataExpected),
            petaData: @json($petaDataExisting),
            pegawaiList: @json($pegawaiList),
            golonganList: @json($golonganList),
            jabatanList: @json($jabatanList),
            divisionKeys: ['sekretariat', 'binganis', 'binadmin', 'pratalak'],
            openDivisions: ['sekretariat', 'binganis', 'binadmin', 'pratalak'],
            searchQuery: '',
            filterSatker: 'all',
            filterKategori: 'jabatan',
            selectedGolongan: 'all',
            focusedNodeId: null,

            // Mode Tampilan Utama: 'existing' (Bagan Struktur) atau 'expected' (Struktur Organisasi yang Diharapkan)
            viewMode: 'existing',
            expectedSubView: 'bagan', // 'bagan' (Bagan Pohon) atau 'daftar' (Rincian Satker)
            treeZoom: 100,

            init() {
                this.$nextTick(() => {
                    this.centerTree(false);
                    setTimeout(() => this.centerTree(false), 200);
                });

                this.$watch('filterSatker', (val) => {
                    this.$nextTick(() => {
                        this.centerTree(true);
                    });
                });

                this.setupDragToScroll();
            },

            centerTree(smooth = false) {
                this.$nextTick(() => {
                    const container = document.querySelector('.org-scroll-container');
                    if (!container) return;
                    if (this.filterSatker === 'all') {
                        const maxScroll = container.scrollWidth - container.clientWidth;
                        if (maxScroll > 0) {
                            const targetLeft = Math.round(maxScroll / 2);
                            if (smooth) {
                                container.scrollTo({ left: targetLeft, behavior: 'smooth' });
                            } else {
                                container.scrollLeft = targetLeft;
                            }
                        }
                    } else {
                        container.scrollLeft = 0;
                    }
                });
            },

            setupDragToScroll() {
                this.$nextTick(() => {
                    const container = document.querySelector('.org-scroll-container');
                    if (!container) return;

                    let isDown = false;
                    let startX = 0;
                    let scrollLeft = 0;
                    let hasDragged = false;

                    container.addEventListener('mousedown', (e) => {
                        if (e.target.closest('button, a, input, select, textarea')) return;
                        isDown = true;
                        hasDragged = false;
                        startX = e.pageX - container.offsetLeft;
                        scrollLeft = container.scrollLeft;
                        container.classList.add('is-dragging');
                    });

                    window.addEventListener('mouseup', () => {
                        if (isDown) {
                            isDown = false;
                            container.classList.remove('is-dragging');
                        }
                    });

                    container.addEventListener('mouseleave', () => {
                        isDown = false;
                        container.classList.remove('is-dragging');
                    });

                    container.addEventListener('mousemove', (e) => {
                        if (!isDown) return;
                        e.preventDefault();
                        const x = e.pageX - container.offsetLeft;
                        const walk = (x - startX);
                        if (Math.abs(walk) > 4) {
                            hasDragged = true;
                        }
                        container.scrollLeft = scrollLeft - walk;
                    });

                    container.addEventListener('click', (e) => {
                        if (hasDragged) {
                            e.stopPropagation();
                            hasDragged = false;
                        }
                    }, true);
                });
            },

            // Modal Detail Unit
            modalUnit: {
                open: false,
                data: null
            },

            switchMode(mode) {
                this.viewMode = mode;
                this.petaData = (mode === 'expected') ? this.petaDataExpected : this.petaDataExisting;
                this.focusedNodeId = null;
                this.modalUnit.open = false;
                if (mode === 'existing' && this.filterKategori === 'lowong') {
                    this.filterKategori = 'jabatan';
                }
            },

            toggleFilterLowong() {
                if (this.filterKategori === 'lowong') {
                    this.filterKategori = 'jabatan';
                    this.searchQuery = '';
                } else {
                    this.viewMode = 'expected';
                    this.petaData = this.petaDataExpected;
                    this.expectedSubView = 'bagan';
                    this.filterKategori = 'lowong';
                    this.searchQuery = '';
                    this.openAllDivisions();
                }
            },

            getModalJabatans() {
                if (!this.modalUnit.data || !this.modalUnit.data.jabatan) return [];
                if (this.viewMode === 'expected') {
                    return this.modalUnit.data.jabatan;
                }
                return this.modalUnit.data.jabatan.filter(item => item && item.pegawai && item.pegawai.nama);
            },

            onKategoriChange() {
                this.focusedNodeId = null;
                if (this.filterKategori === 'lowong') {
                    this.viewMode = 'expected';
                    this.petaData = this.petaDataExpected;
                    this.expectedSubView = 'bagan';
                    this.openAllDivisions();
                    this.selectedGolongan = 'all';
                } else if (this.filterKategori === 'golongan') {
                    this.searchQuery = '';
                    this.selectedGolongan = 'all';
                } else {
                    this.selectedGolongan = 'all';
                }
            },

            onGolonganSelect() {
                this.focusedNodeId = null;
                this.openAllDivisions();
                if (this.selectedGolongan !== 'all') {
                    this.$nextTick(() => {
                        const firstMatch = document.querySelector('.animate-pulse, .ring-gold-400');
                        if (firstMatch) {
                            firstMatch.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
                        }
                    });
                }
            },

            getSearchPlaceholder() {
                if (this.filterKategori === 'lowong') {
                    return 'Ketik nama jabatan untuk menyaring posisi kosong (atau biarkan kosong untuk lihat semua 160 posisi)...';
                } else if (this.filterKategori === 'nama') {
                    return 'Ketik nama pegawai (contoh: Drs. Arief Hidayat, Sutarno, Nitasari)...';
                } else if (this.filterKategori === 'jabatan') {
                    return 'Ketik nama jabatan (contoh: Kepala Bagian, Pranata Komputer, Arsiparis)...';
                } else if (this.filterKategori === 'golongan') {
                    return 'Pilih golongan pada dropdown di samping...';
                } else if (this.filterKategori === 'struktural') {
                    return 'Cari jabatan struktural (contoh: Kepala Bagian, Direktur, Kasubbag)...';
                } else if (this.filterKategori === 'fungsional') {
                    return 'Cari jabatan fungsional (contoh: Pranata Komputer, Arsiparis, Analis)...';
                }
                return 'Cari nama jabatan atau unit kerja...';
            },

            getLowongDatalist() {
                if (!this.petaDataExpected || !this.petaDataExpected.all_jabatan) return [];
                const lowongs = this.petaDataExpected.all_jabatan.filter(j => !j.pegawai || j.is_lowong === true);
                const names = [...new Set(lowongs.map(j => j.jabatan))];
                return names.sort();
            },

            isNodeHighlighted(name, pegawai, item = null) {
                // 1. Kategori: Posisi Kosong / Lowong
                if (this.filterKategori === 'lowong') {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (q) {
                        if (name && name.toLowerCase().includes(q)) return true;
                        if (item) {
                            if (item.jabatan && item.jabatan.some(j => (!j.pegawai || j.is_lowong) && j.jabatan && j.jabatan.toLowerCase().includes(q))) return true;
                            if (item.direct_jabatans && item.direct_jabatans.some(j => (!j.pegawai || j.is_lowong) && j.jabatan && j.jabatan.toLowerCase().includes(q))) return true;
                            if (item.sub_units && item.sub_units.some(s => s.nama.toLowerCase().includes(q) || (s.jabatan && s.jabatan.some(j => (!j.pegawai || j.is_lowong) && j.jabatan && j.jabatan.toLowerCase().includes(q))))) return true;
                            if (item.all_jabatans && item.all_jabatans.some(j => (!j.pegawai || j.is_lowong) && j.jabatan && j.jabatan.toLowerCase().includes(q))) return true;
                        }
                        return false;
                    }
                    if (!item && !pegawai) {
                        return true;
                    }
                    if (item && item.count_lowong && item.count_lowong > 0) {
                        return true;
                    }
                    return false;
                }

                // 2. Kategori Golongan
                if (this.filterKategori === 'golongan') {
                    if (this.selectedGolongan && this.selectedGolongan !== 'all') {
                        return pegawai && pegawai.golongan && pegawai.golongan.toLowerCase() === this.selectedGolongan.toLowerCase();
                    }
                    return false;
                }

                // 3. Kategori Nama
                if (this.filterKategori === 'nama') {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) return false;
                    return pegawai && pegawai.nama && pegawai.nama.toLowerCase().includes(q);
                }

                // 4. Kategori Jabatan
                if (this.filterKategori === 'jabatan') {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) return false;
                    const matchJabName = name && name.toLowerCase().includes(q);
                    const matchPegJab = pegawai && pegawai.jabatan && pegawai.jabatan.toLowerCase().includes(q);
                    return matchJabName || matchPegJab;
                }

                // 5. Kategori Struktural
                if (this.filterKategori === 'struktural') {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) return true;
                    const matchName = name && name.toLowerCase().includes(q);
                    const matchPeg = pegawai && pegawai.nama && pegawai.nama.toLowerCase().includes(q);
                    return matchName || matchPeg;
                }

                // 6. Kategori Fungsional
                if (this.filterKategori === 'fungsional') {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) {
                        return item && (item.count_fungsional > 0 || (item.jabatan && item.jabatan.some(j => j.kategori === 'Fungsional')));
                    }
                    return item && item.jabatan && item.jabatan.some(j => j.kategori === 'Fungsional' && j.jabatan.toLowerCase().includes(q));
                }

                // 7. Semua Kategori / Default
                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return false;
                const matchName = name && name.toLowerCase().includes(q);
                const matchPegNama = pegawai && pegawai.nama && pegawai.nama.toLowerCase().includes(q);
                const matchPegJab = pegawai && pegawai.jabatan && pegawai.jabatan.toLowerCase().includes(q);
                const matchGol = pegawai && pegawai.golongan && pegawai.golongan.toLowerCase() === q;
                return matchName || matchPegNama || matchPegJab || matchGol;
            },

            focusOnNode(jabatanName, pegawai, nodeId) {
                if (this.viewMode === 'expected') {
                    this.expectedSubView = 'bagan';
                }
                this.openAllDivisions();
                this.focusedNodeId = nodeId;
                
                if (this.filterKategori === 'golongan' && pegawai && pegawai.golongan) {
                    this.selectedGolongan = pegawai.golongan;
                } else if (this.filterKategori === 'nama' && pegawai && pegawai.nama) {
                    this.searchQuery = pegawai.nama;
                } else if (this.filterKategori === 'jabatan' && jabatanName) {
                    this.searchQuery = jabatanName;
                }

                this.$nextTick(() => {
                    let el = document.getElementById(nodeId);
                    if (!el && jabatanName) {
                        const nodes = document.querySelectorAll('#node-dirjen, [id^="node-satker-"], [id^="node-unit-"], [id^="node-sub-"]');
                        for (let n of nodes) {
                            const txt = n.textContent.toLowerCase();
                            if (txt.includes(jabatanName.toLowerCase()) || (pegawai && txt.includes(pegawai.nama.toLowerCase()))) {
                                el = n;
                                break;
                            }
                        }
                    }
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
                    }
                });
            },

            focusOnJabatanNode(j) {
                if (!j) return;
                this.viewMode = 'expected';
                this.petaData = this.petaDataExpected;
                this.expectedSubView = 'bagan';
                this.openAllDivisions();

                const targetSub = j.sub_unit_nama && j.sub_unit_nama !== '-' ? j.sub_unit_nama : null;
                const targetUnit = j.bagian_nama && j.bagian_nama !== '-' ? j.bagian_nama : null;
                const targetDiv = j.division_id;

                this.$nextTick(() => {
                    let el = null;
                    if (targetSub) {
                        const subNodes = document.querySelectorAll('[id^="node-sub-"]');
                        for (let sn of subNodes) {
                            if (sn.textContent.toLowerCase().includes(targetSub.toLowerCase())) {
                                el = sn;
                                break;
                            }
                        }
                    }
                    if (!el && targetUnit) {
                        const unitNodes = document.querySelectorAll('[id^="node-unit-"]');
                        for (let un of unitNodes) {
                            if (un.textContent.toLowerCase().includes(targetUnit.toLowerCase())) {
                                el = un;
                                break;
                            }
                        }
                    }
                    if (!el && targetDiv) {
                        el = document.getElementById('node-satker-' + targetDiv);
                    }

                    if (el) {
                        this.focusedNodeId = el.id;
                        el.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
                        el.classList.add('ring-4', 'ring-gold-400', 'animate-pulse');
                        setTimeout(() => {
                            el.classList.remove('animate-pulse');
                        }, 3000);
                    }
                });
            },

            showUnitDetail(unit) {
                if (!unit) return;
                let jList = unit.jabatan || [];
                if ((!jList || jList.length === 0) && unit.direct_jabatans) {
                    jList = unit.direct_jabatans;
                }
                this.modalUnit.data = {
                    nama: unit.nama,
                    eselon: unit.tipe ? (unit.tipe === 'subdirektorat' || unit.tipe === 'bagian' ? 'Eselon III/a' : 'Eselon IV/a') : (unit.eselon || 'Unit Kerja'),
                    total_jabatan: jList.length,
                    jabatan: jList,
                    pegawai: unit.pegawai || null
                };
                this.modalUnit.open = true;
            },

            showSatkerDetail(divKey) {
                const div = this.petaData.divisions[divKey];
                if (!div) return;
                this.modalUnit.data = {
                    nama: div.nama,
                    eselon: div.eselon,
                    total_jabatan: div.total_jabatan,
                    jabatan: div.all_jabatans,
                    pegawai: div.pegawai || null
                };
                this.modalUnit.open = true;
            },

            openJabatanDetail(j) {
                if (!j) return;
                this.modalUnit.data = {
                    nama: j.sub_unit_nama !== '-' ? j.sub_unit_nama : j.bagian_nama,
                    eselon: j.kategori,
                    satker: this.getDivisionName(j.division_id),
                    total_jabatan: 1,
                    jabatan: [j],
                    pegawai: j.pegawai || null
                };
                this.modalUnit.open = true;
            },

            getDivisionName(divId) {
                const names = {
                    sekretariat: 'Sekretariat Ditjen',
                    binganis: 'Dit. Pembinaan Tenaga Teknis',
                    binadmin: 'Dit. Pembinaan Administrasi',
                    pratalak: 'Dit. Pranata dan Tata Laksana'
                };
                return names[divId] || divId;
            },

            isUnitHighlighted(unit) {
                if (this.filterKategori === 'lowong') {
                    return unit && unit.count_lowong && unit.count_lowong > 0;
                }

                if (this.filterKategori === 'golongan') {
                    if (this.selectedGolongan !== 'all') {
                        if (unit.pegawai && unit.pegawai.golongan === this.selectedGolongan) return true;
                        if (unit.jabatan && unit.jabatan.some(j => j.pegawai && j.pegawai.golongan === this.selectedGolongan)) return true;
                        if (unit.sub_units && unit.sub_units.some(s => (s.pegawai && s.pegawai.golongan === this.selectedGolongan) || (s.jabatan && s.jabatan.some(j => j.pegawai && j.pegawai.golongan === this.selectedGolongan)))) return true;
                    }
                    return false;
                }

                if (!this.searchQuery.trim()) return false;
                const q = this.searchQuery.trim().toLowerCase();
                if (unit.nama && unit.nama.toLowerCase().includes(q)) return true;
                if (unit.pegawai && unit.pegawai.nama && unit.pegawai.nama.toLowerCase().includes(q)) return true;
                if (unit.jabatan && unit.jabatan.some(j => (j.jabatan && j.jabatan.toLowerCase().includes(q)) || (j.pegawai && j.pegawai.nama && j.pegawai.nama.toLowerCase().includes(q)))) return true;
                if (unit.direct_jabatans && unit.direct_jabatans.some(j => (j.jabatan && j.jabatan.toLowerCase().includes(q)) || (j.pegawai && j.pegawai.nama && j.pegawai.nama.toLowerCase().includes(q)))) return true;
                if (unit.sub_units && unit.sub_units.some(s => s.nama.toLowerCase().includes(q) || (s.pegawai && s.pegawai.nama && s.pegawai.nama.toLowerCase().includes(q)) || (s.jabatan && s.jabatan.some(j => (j.jabatan && j.jabatan.toLowerCase().includes(q)) || (j.pegawai && j.pegawai.nama && j.pegawai.nama.toLowerCase().includes(q)))))) return true;
                return false;
            },

            zoomIn() {
                if (this.treeZoom < 140) this.treeZoom += 10;
            },

            zoomOut() {
                if (this.treeZoom > 30) this.treeZoom -= 10;
            },

            resetZoom() {
                this.treeZoom = 100;
                this.centerTree(true);
            },

            toggleDivision(divKey) {
                if (this.openDivisions.includes(divKey)) {
                    this.openDivisions = this.openDivisions.filter(k => k !== divKey);
                } else {
                    this.openDivisions.push(divKey);
                }
            },

            openAllDivisions() {
                this.openDivisions = [...this.divisionKeys];
            },

            closeAllDivisions() {
                this.openDivisions = [];
            },

            isDivisionOpen(divKey) {
                if (this.isFilterActive) {
                    return this.hasDivisionMatches(divKey);
                }
                return this.openDivisions.includes(divKey);
            },

            get filteredDivisionKeys() {
                if (this.filterSatker === 'all') {
                    return this.divisionKeys;
                }
                return this.divisionKeys.filter(k => k === this.filterSatker);
            },

            get isFilterActive() {
                return this.searchQuery.trim().length > 0 ||
                       this.filterSatker !== 'all' ||
                       (this.filterKategori !== 'jabatan' && this.filterKategori !== 'all') ||
                       (this.filterKategori === 'golongan' && this.selectedGolongan !== 'all');
            },

            matchesJabatan(jab) {
                if (!jab) return false;

                // Filter Satker
                if (this.filterSatker !== 'all' && jab.division_id !== this.filterSatker) {
                    return false;
                }

                // 1. Filter Kategori Posisi Kosong / Lowong
                if (this.filterKategori === 'lowong') {
                    const isLowong = !jab.pegawai || jab.is_lowong === true;
                    if (!isLowong) return false;

                    const q = this.searchQuery.trim().toLowerCase();
                    if (q.length > 0) {
                        const matchNama = jab.jabatan && jab.jabatan.toLowerCase().includes(q);
                        const matchBagian = jab.bagian_nama && jab.bagian_nama.toLowerCase().includes(q);
                        const matchSub = jab.sub_unit_nama && jab.sub_unit_nama.toLowerCase().includes(q);
                        return matchNama || matchBagian || matchSub;
                    }
                    return true;
                }

                // 2. Filter Kategori Golongan
                if (this.filterKategori === 'golongan') {
                    if (this.selectedGolongan !== 'all') {
                        return jab.pegawai && jab.pegawai.golongan && jab.pegawai.golongan.toLowerCase() === this.selectedGolongan.toLowerCase();
                    }
                    return true;
                }

                // 3. Filter Kategori Nama
                if (this.filterKategori === 'nama') {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (q.length > 0) {
                        return jab.pegawai && jab.pegawai.nama && jab.pegawai.nama.toLowerCase().includes(q);
                    }
                    return true;
                }

                // 4. Filter Kategori Jabatan
                if (this.filterKategori === 'jabatan') {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (q.length > 0) {
                        const matchNama = jab.jabatan && jab.jabatan.toLowerCase().includes(q);
                        const matchBagian = jab.bagian_nama && jab.bagian_nama.toLowerCase().includes(q);
                        const matchSub = jab.sub_unit_nama && jab.sub_unit_nama.toLowerCase().includes(q);
                        const matchPegJab = jab.pegawai && jab.pegawai.jabatan && jab.pegawai.jabatan.toLowerCase().includes(q);
                        return matchNama || matchBagian || matchSub || matchPegJab;
                    }
                    return true;
                }

                // 5. Filter Kategori Struktural
                if (this.filterKategori === 'struktural') {
                    if (jab.kategori !== 'Struktural') return false;
                    const q = this.searchQuery.trim().toLowerCase();
                    if (q.length > 0) {
                        const matchNama = jab.jabatan && jab.jabatan.toLowerCase().includes(q);
                        const matchBagian = jab.bagian_nama && jab.bagian_nama.toLowerCase().includes(q);
                        const matchSub = jab.sub_unit_nama && jab.sub_unit_nama.toLowerCase().includes(q);
                        const matchPeg = jab.pegawai && jab.pegawai.nama && jab.pegawai.nama.toLowerCase().includes(q);
                        return matchNama || matchBagian || matchSub || matchPeg;
                    }
                    return true;
                }

                // 6. Filter Kategori Fungsional
                if (this.filterKategori === 'fungsional') {
                    if (jab.kategori !== 'Fungsional') return false;
                    const q = this.searchQuery.trim().toLowerCase();
                    if (q.length > 0) {
                        const matchNama = jab.jabatan && jab.jabatan.toLowerCase().includes(q);
                        const matchBagian = jab.bagian_nama && jab.bagian_nama.toLowerCase().includes(q);
                        const matchSub = jab.sub_unit_nama && jab.sub_unit_nama.toLowerCase().includes(q);
                        const matchPeg = jab.pegawai && jab.pegawai.nama && jab.pegawai.nama.toLowerCase().includes(q);
                        return matchNama || matchBagian || matchSub || matchPeg;
                    }
                    return true;
                }

                // 7. Default / Semua Kategori
                const q = this.searchQuery.trim().toLowerCase();
                if (q.length > 0) {
                    const matchNama = jab.jabatan && jab.jabatan.toLowerCase().includes(q);
                    const matchBagian = jab.bagian_nama && jab.bagian_nama.toLowerCase().includes(q);
                    const matchSub = jab.sub_unit_nama && jab.sub_unit_nama.toLowerCase().includes(q);
                    const matchPegNama = jab.pegawai && jab.pegawai.nama && jab.pegawai.nama.toLowerCase().includes(q);
                    const matchPegJab = jab.pegawai && jab.pegawai.jabatan && jab.pegawai.jabatan.toLowerCase().includes(q);
                    const matchGol = jab.pegawai && jab.pegawai.golongan && jab.pegawai.golongan.toLowerCase() === q;
                    return matchNama || matchBagian || matchSub || matchPegNama || matchPegJab || matchGol;
                }

                return true;
            },

            get filteredJabatanList() {
                const source = (this.filterKategori === 'lowong' && this.petaDataExpected) ? this.petaDataExpected : this.petaData;
                if (!source || !source.all_jabatan) return [];
                if (!this.isFilterActive) return [];
                return source.all_jabatan.filter(j => this.matchesJabatan(j));
            },

            getFilteredDivisionJabatans(divKey) {
                const source = (this.filterKategori === 'lowong' && this.petaDataExpected) ? this.petaDataExpected : this.petaData;
                const div = source.divisions[divKey];
                if (!div || !div.all_jabatans) return [];
                if (!this.isFilterActive) return div.all_jabatans;
                return div.all_jabatans.filter(j => this.matchesJabatan(j));
            },

            getDivisionJabatansByCategory(divKey, kategori) {
                return this.getFilteredDivisionJabatans(divKey).filter(j =>
                    j.kategori.toLowerCase() === kategori.toLowerCase()
                );
            },

            hasDivisionMatches(divKey) {
                if (this.filterSatker !== 'all' && divKey !== this.filterSatker) {
                    return false;
                }
                if (!this.isFilterActive) return true;
                const source = (this.filterKategori === 'lowong' && this.petaDataExpected) ? this.petaDataExpected : this.petaData;
                const div = source.divisions[divKey];
                if (!div || !div.all_jabatans) return false;
                return div.all_jabatans.some(j => this.matchesJabatan(j));
            },

            get totalFilteredCount() {
                const source = (this.filterKategori === 'lowong' && this.petaDataExpected) ? this.petaDataExpected : this.petaData;
                if (!source || !source.all_jabatan) return 0;
                return source.all_jabatan.filter(j => this.matchesJabatan(j)).length;
            },

            resetFilter() {
                this.searchQuery = '';
                this.filterSatker = 'all';
                this.filterKategori = 'jabatan';
                this.selectedGolongan = 'all';
                this.focusedNodeId = null;
                this.openDivisions = ['sekretariat', 'binganis', 'binadmin', 'pratalak'];
                this.treeZoom = 100;
                this.centerTree(true);
            },

            escapeHtml(str) {
                if (!str) return '';
                const map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return String(str).replace(/[&<>"']/g, m => map[m]);
            },

            highlightText(text) {
                const escaped = this.escapeHtml(text);
                const q = this.filterKategori === 'golongan' && this.selectedGolongan !== 'all' 
                    ? this.selectedGolongan 
                    : this.searchQuery.trim();
                if (!q) return escaped;

                const escapedQuery = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const regex = new RegExp(`(${escapedQuery})`, 'gi');
                return escaped.replace(regex, '<mark class="search-keyword">$1</mark>');
            }
        };
    }
</script>
@endpush
