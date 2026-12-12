@extends('layouts.app')

@section('title', 'Home')
@section('page_title', 'Home')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">
    
    <!-- FLASH ALERT JIKA ADA -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between shadow-xs">
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-xs font-semibold">Tutup</button>
        </div>
    @endif

    <!-- HERO BANNER INFORMASI DITJEN BADILAG MA-RI -->
    <div class="relative overflow-hidden rounded-2xl bg-badilag-950 border border-emerald-900 text-white p-6 sm:p-8 shadow-lg">
        <div class="absolute right-8 top-1/2 -translate-y-1/2 hidden md:block opacity-15 pointer-events-none select-none">
            <img src="{{ asset('images/logo_ma.png') }}" 
                 alt="Logo Mahkamah Agung RI" 
                 class="h-52 w-auto object-contain"
                 style="aspect-ratio: 691 / 880;">
        </div>

        <div class="relative z-10 max-w-3xl">
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-900/80 text-emerald-200 text-xs font-semibold mb-3 border border-emerald-700/60">
                <span>Direktorat Jenderal Badan Peradilan Agama</span>
                <span>&bull;</span>
                <span class="text-gold-300 font-bold uppercase tracking-wider">Mahkamah Agung RI</span>
            </div>

            <h2 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight text-white mb-2 leading-tight">
                Selamat Datang, {{ $user->name }}
            </h2>
            <p class="text-xs sm:text-sm text-emerald-100/90 leading-relaxed mb-5">
                SIAA Badilag (Sistem Informasi Analisis Jabatan dan Analisis Beban Kerja) Ditjen Badilag Mahkamah Agung RI. Berfungsi mengelola formasi jabatan, perhitungan jam kerja efektif, dan visualisasi bagan struktur organisasi sesuai pedoman SK Sekma No. 415/SEK/SK/VIII/2019.
            </p>

            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('abk.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-gold-500 hover:bg-gold-600 text-slate-900 text-xs font-bold uppercase tracking-wider shadow-sm transition">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    Analisis Beban Kerja (ABK)
                </a>
                <a href="{{ route('rekapitulasi.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-emerald-800 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-wider border border-emerald-600/70 shadow-sm transition">
                    <svg class="w-4 h-4 mr-1.5 text-gold-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    Rekapitulasi Unit (Form E)
                </a>
                <a href="{{ route('anjab.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold border border-white/20 transition">
                    <svg class="w-4 h-4 mr-1.5 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Analisis Jabatan (Anjab)
                </a>
                <a href="{{ route('struktur-organisasi') }}" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold border border-white/20 transition">
                    <svg class="w-4 h-4 mr-1.5 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" /></svg>
                    Bagan Struktur
                </a>
                <a href="{{ route('pegawai.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold border border-white/20 transition">
                    <svg class="w-4 h-4 mr-1.5 text-gold-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    Data Pegawai
                </a>
                <a href="{{ route('jabatan.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-emerald-900/90 hover:bg-emerald-800 text-emerald-100 text-xs font-semibold border border-emerald-700/60 transition">
                    <svg class="w-4 h-4 mr-1.5 text-gold-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    Master Data Jabatan
                </a>
            </div>
        </div>
    </div>

    <!-- 4 KARTU METRIK UTAMA SATKER & ANJAB -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        
        <!-- Card 1: Total Formasi Jabatan Ditjen Badilag -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Formasi Jabatan</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($stats['total_jabatan'], 0, ',', '.') }}</div>
                <p class="text-xs text-slate-500 mt-1">
                    4 Satker Eselon II &bull; Ditjen Badilag MA-RI
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-emerald-700 font-semibold flex items-center">
                <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span>
                Semua formasi aktif terdata
            </div>
        </div>

        <!-- Card 2: Formasi Jabatan Struktural -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Jabatan Struktural</span>
                <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ $stats['struktural'] }}</div>
                <p class="text-xs text-slate-500 mt-1">
                    Pimpinan &amp; Pelaksana Struktural
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-blue-700 font-semibold">
                {{ round(($stats['struktural'] / max(1, $stats['total_jabatan'])) * 100, 1) }}% dari Total Formasi
            </div>
        </div>

        <!-- Card 3: Formasi Jabatan Fungsional -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Jabatan Fungsional</span>
                <div class="w-9 h-9 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ $stats['fungsional'] }}</div>
                <p class="text-xs text-slate-500 mt-1">
                    Keahlian &amp; Keterampilan Teknis
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-purple-700 font-semibold">
                {{ round(($stats['fungsional'] / max(1, $stats['total_jabatan'])) * 100, 1) }}% dari Total Formasi
            </div>
        </div>

        <!-- Card 4: Status Dokumen Anjab -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Penyelesaian Anjab</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ $stats['persentase_anjab'] }}%</div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ $stats['anjab_selesai'] }} Jabatan Lengkap &bull; {{ $stats['anjab_proses'] }} Dalam Proses
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100">
                <div class="w-full bg-slate-100 rounded-full h-2">
                    <div class="bg-emerald-600 h-2 rounded-full" style="width: {{ $stats['persentase_anjab'] }}%"></div>
                </div>
            </div>
        </div>

    </div>

    <!-- DUA KOLOM: STRUKTUR ORGANISASI & TABEL MONITORING SATKER -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- KOLOM KIRI: 4 DIVISI UTAMA DITJEN BADILAG (7 Kolom) -->
        <div class="lg:col-span-7 bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Satker Utama Ditjen Badilag MA-RI</h3>
                    <p class="text-xs text-slate-500">Struktur unit eselon II di bawah Direktur Jenderal Badan Peradilan Agama</p>
                </div>
                <a href="{{ route('struktur-organisasi') }}" class="text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-50 text-badilag-800 hover:bg-emerald-100 transition">
                    Lihat Hierarki Penuh &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                
                <a href="{{ route('struktur-organisasi', ['divisi' => 'sekretariat']) }}" class="p-4 rounded-xl border border-slate-200 hover:border-badilag-600 hover:shadow-xs transition bg-slate-50/50 block group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-badilag-100 text-badilag-800 uppercase tracking-wider">Satker 1</span>
                        <span class="text-[11px] font-mono text-slate-400">Eselon II.a</span>
                    </div>
                    <h4 class="font-bold text-sm text-slate-900 group-hover:text-badilag-800 transition">Sekretariat Ditjen</h4>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">Mengelola perencanaan, keuangan, kepegawaian, organisasi, tatalaksana, dan umum.</p>
                </a>

                <a href="{{ route('struktur-organisasi', ['divisi' => 'binganis']) }}" class="p-4 rounded-xl border border-slate-200 hover:border-badilag-600 hover:shadow-xs transition bg-slate-50/50 block group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-badilag-100 text-badilag-800 uppercase tracking-wider">Satker 2</span>
                        <span class="text-[11px] font-mono text-slate-400">Eselon II.a</span>
                    </div>
                    <h4 class="font-bold text-sm text-slate-900 group-hover:text-badilag-800 transition">Dit. Pembinaan Tenaga Teknis</h4>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">Pembinaan, mutasi hakim, panitera, jurusita, serta pengembangan kompetensi.</p>
                </a>

                <a href="{{ route('struktur-organisasi', ['divisi' => 'binadmin']) }}" class="p-4 rounded-xl border border-slate-200 hover:border-badilag-600 hover:shadow-xs transition bg-slate-50/50 block group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-badilag-100 text-badilag-800 uppercase tracking-wider">Satker 3</span>
                        <span class="text-[11px] font-mono text-slate-400">Eselon II.a</span>
                    </div>
                    <h4 class="font-bold text-sm text-slate-900 group-hover:text-badilag-800 transition">Dit. Pembinaan Administrasi</h4>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">Tata kelola persidangan, sarana kerja, bimbingan, monitoring, dan statistik.</p>
                </a>

                <a href="{{ route('struktur-organisasi', ['divisi' => 'pratalak']) }}" class="p-4 rounded-xl border border-slate-200 hover:border-badilag-600 hover:shadow-xs transition bg-slate-50/50 block group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-badilag-100 text-badilag-800 uppercase tracking-wider">Satker 4</span>
                        <span class="text-[11px] font-mono text-slate-400">Eselon II.a</span>
                    </div>
                    <h4 class="font-bold text-sm text-slate-900 group-hover:text-badilag-800 transition">Dit. Pranata &amp; Tata Laksana</h4>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">Perkara syari'yah, hisab rukyat, kodifikasi, yurisprudensi, dan evaluasi perkara.</p>
                </a>

            </div>

            <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Master data formasi &amp; status jabatan aktif</span>
                <a href="{{ route('jabatan.index') }}" class="font-semibold text-badilag-800 hover:underline inline-flex items-center">
                    <span>Buka Master Data Jabatan</span>
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

        <!-- KOLOM KANAN: STATUS MONITORING SATKER DITJEN BADILAG (5 Kolom) -->
        <div class="lg:col-span-5 bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Progres per Satker</h3>
                        <p class="text-xs text-slate-500">Kelengkapan dokumen Analisis Jabatan (Anjab)</p>
                    </div>
                    <span class="text-[10px] font-semibold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Ditjen Badilag
                    </span>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach ($satkerMonitor as $satker)
                        <div class="py-3.5 flex items-center justify-between">
                            <div class="min-w-0 pr-3 flex-1">
                                <div class="flex items-center justify-between mb-1.5">
                                    <h4 class="text-xs font-bold text-slate-800 truncate" title="{{ $satker['nama'] }}">
                                        {{ $satker['nama'] }}
                                    </h4>
                                    <span class="text-[11px] font-mono font-bold text-slate-700 ml-2">
                                        {{ $satker['selesai'] }}/{{ $satker['total'] }}
                                    </span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5 mb-1.5">
                                    <div class="bg-emerald-600 h-1.5 rounded-full" style="width: {{ $satker['persentase'] }}%"></div>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-slate-500">
                                    <span>{{ $satker['eselon'] }}</span>
                                    <span class="font-semibold {{ $satker['persentase'] >= 90 ? 'text-emerald-700' : 'text-blue-700' }}">
                                        {{ $satker['persentase'] }}% Selesai
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Total Anjab: <strong class="text-slate-800">{{ $stats['anjab_selesai'] }}/{{ $stats['total_jabatan'] }}</strong> Selesai</span>
                <a href="{{ route('anjab.index') }}" class="font-semibold text-badilag-800 hover:underline inline-flex items-center">
                    <span>Buka Modul Anjab</span>
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

    </div>

</div>
@endsection
