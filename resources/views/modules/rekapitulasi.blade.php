@extends('layouts.app')

@section('title', 'Rekapitulasi Kebutuhan Pegawai (Form E)')
@section('page_title', 'Rekapitulasi Kebutuhan Formasi Pegawai - Form E')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">
    
    <!-- HEADER REKAPITULASI SESUAI FORM E SK SEKMA NO. 415/SEK/SK/VIII/2019 -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold mb-2">
                <span>Keputusan Sekretaris Mahkamah Agung RI No. 415/SEK/SK/VIII/2019</span>
                <span>&bull;</span>
                <span>Form E &bull; Rekapitulasi Tingkat Unit</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Rekapitulasi Kebutuhan Formasi &bull; Form E</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-3xl leading-relaxed">
                Rekapitulasi Kebutuhan Pejabat/Pegawai, Tingkat Efisiensi Unit (EU), dan Prestasi Kerja Unit (PU) di Lingkungan Satuan Kerja Direktorat Jenderal Badan Peradilan Agama.
            </p>
        </div>
        <div class="flex items-center space-x-3 shrink-0 flex-wrap gap-2">
            <a href="{{ route('abk.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs border border-slate-300 flex items-center space-x-2 transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Lihat Form D (Per Jabatan)</span>
            </a>
            <button onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-semibold text-xs shadow-xs flex items-center space-x-2 transition">
                <svg class="w-4 h-4 text-gold-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Form E</span>
            </button>
        </div>
    </div>

    <!-- 5 KARTU REKAPITULASI TINGKAT INSTANSI (DITJEN BADILAG) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        
        <!-- Total Beban Unit -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Beban Kerja Unit</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 font-mono mt-1">
                    {{ number_format($grandTotal['total_beban_jam'], 0, ',', '.') }}
                    <span class="text-xs font-normal text-slate-500">Jam</span>
                </h3>
                <span class="text-[10px] text-slate-400">{{ $grandTotal['total_unit'] }} Unit Kerja / Bagian</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-badilag-50 text-badilag-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
        </div>

        <!-- Total Kebutuhan Formasi -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-blue-200/80 bg-blue-50/20 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-blue-800">Kebutuhan Formasi</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-blue-700 font-mono mt-1">
                    {{ $grandTotal['total_kebutuhan'] }}
                    <span class="text-xs font-normal text-blue-600">Orang</span>
                </h3>
                <span class="text-[10px] text-blue-600">Σ Kolom 4 Unit</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
        </div>

        <!-- Total Pegawai Ada (Bezetting Unit) -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-emerald-200/80 bg-emerald-50/20 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Pegawai Ada (Bezetting)</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-emerald-700 font-mono mt-1">
                    {{ $grandTotal['total_bezetting'] }}
                    <span class="text-xs font-normal text-emerald-600">Orang</span>
                </h3>
                <span class="text-[10px] text-emerald-600">Σ Kolom 5 Unit</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
        </div>

        <!-- Selisih Formasi Unit (+/-) -->
        @php
            $isKurang = $grandTotal['total_selisih'] < 0;
            $isLebih = $grandTotal['total_selisih'] > 0;
        @endphp
        <div class="bg-white rounded-2xl p-4 sm:p-5 border {{ $isKurang ? 'border-rose-200/80 bg-rose-50/20' : ($isLebih ? 'border-amber-200/80 bg-amber-50/20' : 'border-slate-200/90') }} shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider {{ $isKurang ? 'text-rose-800' : ($isLebih ? 'text-amber-800' : 'text-slate-500') }}">
                    Selisih Formasi (+/-)
                </p>
                <h3 class="text-xl sm:text-2xl font-extrabold font-mono mt-1 {{ $isKurang ? 'text-rose-700' : ($isLebih ? 'text-amber-700' : 'text-slate-800') }}">
                    {{ $grandTotal['total_selisih'] > 0 ? '+' : '' }}{{ $grandTotal['total_selisih'] }}
                    <span class="text-xs font-normal">Orang</span>
                </h3>
                <span class="text-[10px] {{ $isKurang ? 'text-rose-600' : ($isLebih ? 'text-amber-600' : 'text-slate-400') }}">
                    {{ $isKurang ? 'Kekurangan Pegawai' : ($isLebih ? 'Kelebihan Pegawai' : 'Sesuai Kebutuhan') }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl {{ $isKurang ? 'bg-rose-100 text-rose-700' : ($isLebih ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600') }} flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
            </div>
        </div>

        <!-- Efisiensi Unit (EU) & Prestasi Kerja Unit (PU) -->
        <div class="col-span-2 sm:col-span-1 bg-gradient-to-br from-badilag-900 to-emerald-950 text-white rounded-2xl p-4 sm:p-5 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-200">Nilai EU &bull; PU</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-gold-400 font-mono mt-1">
                    {{ number_format($grandTotal['eu'], 2, ',', '.') }}
                    <span class="text-xs px-2 py-0.5 rounded bg-white/20 text-white font-bold ml-1">
                        {{ $grandTotal['pu'] }}
                    </span>
                </h3>
                <span class="text-[10px] text-emerald-200">{{ $grandTotal['pu_label'] }}</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-white/10 text-gold-300 border border-white/20 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138z"/></svg>
            </div>
        </div>

    </div>

    <!-- FILTER ESELON II -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex items-center justify-between flex-wrap gap-4">
        <form method="GET" action="{{ route('rekapitulasi.index') }}" class="flex items-center space-x-3 flex-wrap gap-2">
            <span class="text-xs font-bold text-slate-700">Filter Eselon II:</span>
            <select 
                name="satker" 
                onchange="this.form.submit()"
                class="px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white font-medium focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                <option value="all">Seluruh Eselon II Ditjen Badilag</option>
                <option value="sekretariat" {{ $satkerFilter === 'sekretariat' ? 'selected' : '' }}>Sekretariat Ditjen</option>
                <option value="binganis" {{ $satkerFilter === 'binganis' ? 'selected' : '' }}>Dit. Pembinaan Tenaga Teknis (Binganis)</option>
                <option value="binadmin" {{ $satkerFilter === 'binadmin' ? 'selected' : '' }}>Dit. Pembinaan Administrasi (BinAdmin)</option>
                <option value="pratalak" {{ $satkerFilter === 'pratalak' ? 'selected' : '' }}>Dit. Pranata &amp; Tata Laksana (Pratalak)</option>
            </select>
            @if($satkerFilter && $satkerFilter !== 'all')
                <a href="{{ route('rekapitulasi.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                    Reset Filter
                </a>
            @endif
        </form>

        <div class="text-xs text-slate-500 font-medium">
            Standar Penghitungan: <strong>{{ number_format($wkeTahunan, 0, ',', '.') }} Jam Kerja Efektif / Tahun</strong>
        </div>
    </div>

    <!-- TABEL UTAMA FORM E: STANDAR RESMI SK SEKMA NO. 415/SEK/SK/VIII/2019 (KOLOM 1 - 9) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-800 text-sm sm:text-base">
                    Tabel Form E &bull; Rekapitulasi Kebutuhan Pejabat / Pegawai Tingkat Unit
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Rekapitulasi per Satker dan Unit Kerja Organisasi sesuai SK Sekma No. 415/SEK/SK/VIII/2019
                </p>
            </div>
            <span class="text-xs px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold">
                Ditjen Badilag MA-RI
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200 select-none">
                    <tr>
                        <th class="py-3 px-2 text-center w-12 border-r border-slate-200/80">No<br><span class="text-[10px] font-normal text-slate-400">(1)</span></th>
                        <th class="py-3 px-4 min-w-[240px] border-r border-slate-200/80">Nama Unit Organisasi<br><span class="text-[10px] font-normal text-slate-400">(2) Bagian / Subdit</span></th>
                        <th class="py-3 px-3 text-right w-36 border-r border-slate-200/80">
                            Beban Kerja<br><span class="text-[10px] font-normal text-slate-400">(3) [Jam/Tahun]</span>
                        </th>
                        <th class="py-3 px-3 text-center w-32 border-r border-slate-200/80 bg-blue-50/50 text-blue-900">
                            Kebutuhan Peg<br><span class="text-[10px] font-normal text-blue-700">(4) [Kol 3 / {{ number_format($wkeTahunan, 0, ',', '.') }}]</span>
                        </th>
                        <th class="py-3 px-3 text-center w-32 border-r border-slate-200/80 bg-emerald-50/50 text-emerald-900">
                            Pegawai Ada<br><span class="text-[10px] font-normal text-emerald-700">(5) [Bezetting]</span>
                        </th>
                        <th class="py-3 px-3 text-center w-24 border-r border-slate-200/80">
                            +/-<br><span class="text-[10px] font-normal text-slate-400">(6) Selisih</span>
                        </th>
                        <th class="py-3 px-3 text-center w-24 border-r border-slate-200/80 bg-amber-50/40 text-amber-900">
                            EU<br><span class="text-[10px] font-normal text-amber-700">(7) [Efisiensi]</span>
                        </th>
                        <th class="py-3 px-3 text-center w-28 border-r border-slate-200/80 bg-purple-50/40 text-purple-900">
                            PU<br><span class="text-[10px] font-normal text-purple-700">(8) [Prestasi]</span>
                        </th>
                        <th class="py-3 px-4 min-w-[150px]">
                            Keterangan<br><span class="text-[10px] font-normal text-slate-400">(9) Status Formasi</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @php $rowNo = 1; @endphp
                    @forelse($rekapDivisi as $divisi)
                        
                        <!-- HEADER DIVISI / SATKER -->
                        <tr class="bg-badilag-900 text-white font-bold">
                            <td class="py-2.5 px-3 text-center text-gold-300">
                                <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            </td>
                            <td colspan="8" class="py-2.5 px-4 text-xs tracking-wide">
                                <span>{{ strtoupper($divisi['nama']) }}</span>
                                <span class="ml-2 font-normal text-emerald-200 text-xs">({{ $divisi['total_unit'] }} Unit Kerja &bull; {{ $divisi['total_jabatan'] }} Jabatan)</span>
                            </td>
                        </tr>

                        <!-- BARIS UNIT KERJA (BAGIAN / SUBDIREKTORAT) -->
                        @foreach($divisi['units'] as $unit)
                            <tr class="hover:bg-slate-50/80 transition">
                                
                                <!-- (1) No -->
                                <td class="py-3 px-2 text-center text-slate-400 font-mono border-r border-slate-100">
                                    {{ $rowNo++ }}
                                </td>

                                <!-- (2) Nama Unit Organisasi -->
                                <td class="py-3 px-4 border-r border-slate-100">
                                    <div class="font-bold text-slate-900 text-xs">
                                        {{ $unit['nama'] }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 mt-0.5 flex items-center space-x-2">
                                        <span>{{ ucfirst($unit['tipe']) }}</span>
                                        <span>&bull;</span>
                                        <span class="text-slate-600 font-medium">{{ $unit['total_jabatan'] }} Jabatan</span>
                                    </div>
                                </td>

                                <!-- (3) Beban Kerja Unit (Jam) -->
                                <td class="py-3 px-3 text-right font-mono font-bold text-slate-800 border-r border-slate-100 whitespace-nowrap">
                                    {{ number_format($unit['beban_kerja_jam'], 0, ',', '.') }}
                                    <span class="text-[10px] text-slate-400 font-normal ml-0.5">Jam</span>
                                </td>

                                <!-- (4) Kebutuhan Pegawai Unit -->
                                <td class="py-3 px-3 text-center border-r border-slate-100 bg-blue-50/20">
                                    <div class="font-mono font-bold text-blue-900 text-xs">
                                        {{ number_format($unit['kebutuhan_float'], 2, ',', '.') }}
                                    </div>
                                    <div class="text-[10px] font-semibold text-blue-700 mt-0.5">
                                        ({{ $unit['kebutuhan_pegawai'] }} Orang)
                                    </div>
                                </td>

                                <!-- (5) Pegawai Yang Ada (Bezetting) -->
                                <td class="py-3 px-3 text-center border-r border-slate-100 bg-emerald-50/20 font-mono text-xs">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-emerald-100 text-emerald-900 font-bold border border-emerald-200">
                                        {{ $unit['bezetting'] }} Orang
                                    </span>
                                </td>

                                <!-- (6) Selisih (+/-) -->
                                <td class="py-3 px-3 text-center font-mono border-r border-slate-100">
                                    @if($unit['selisih'] < 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold">
                                            {{ $unit['selisih'] }}
                                        </span>
                                    @elseif($unit['selisih'] > 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-xs font-bold">
                                            +{{ $unit['selisih'] }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-50 text-slate-600 border border-slate-200 text-xs font-semibold">
                                            0
                                        </span>
                                    @endif
                                </td>

                                <!-- (7) EU (Efektivitas dan Efisiensi Unit) -->
                                <td class="py-3 px-3 text-center font-mono border-r border-slate-100 bg-amber-50/20">
                                    <span class="text-slate-800 text-xs font-bold">{{ number_format($unit['eu'], 2, ',', '.') }}</span>
                                    <div class="text-[10px] text-slate-500 font-medium">
                                        {{ round($unit['eu'] * 100) }}%
                                    </div>
                                </td>

                                <!-- (8) PU (Prestasi Kerja Unit) -->
                                <td class="py-3 px-3 text-center border-r border-slate-100 bg-purple-50/20">
                                    <div class="flex flex-col items-center justify-center">
                                        <span class="w-6 h-6 rounded-md flex items-center justify-center font-extrabold text-xs border {{ $unit['pu_badge'] }}">
                                            {{ $unit['pu'] }}
                                        </span>
                                        <span class="text-[10px] font-medium text-slate-500 mt-0.5 whitespace-nowrap">
                                            {{ $unit['pu_label'] }}
                                        </span>
                                    </div>
                                </td>

                                <!-- (9) Keterangan -->
                                <td class="py-3 px-4 text-xs">
                                    <span class="font-semibold {{ $unit['selisih'] < 0 ? 'text-rose-700' : ($unit['selisih'] > 0 ? 'text-blue-700' : 'text-slate-600') }}">
                                        {{ $unit['keterangan'] }}
                                    </span>
                                </td>

                            </tr>
                        @endforeach

                        <!-- SUBTOTAL DIVISI / SATKER -->
                        <tr class="bg-slate-100/90 font-bold text-slate-900 border-t border-b-2 border-slate-300">
                            <td colspan="2" class="py-2.5 px-4 text-right uppercase text-[11px] tracking-wider text-slate-700">
                                Subtotal {{ $divisi['nama'] }}:
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-xs whitespace-nowrap text-slate-800">
                                {{ number_format($divisi['beban_kerja_jam'], 0, ',', '.') }}
                                <span class="text-[10px] text-slate-500 font-normal ml-0.5">Jam</span>
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono text-xs text-blue-900 bg-blue-100/50">
                                <div class="font-bold">{{ number_format($divisi['kebutuhan_float'], 2, ',', '.') }}</div>
                                <div class="text-[10px] text-blue-700 font-semibold">({{ $divisi['kebutuhan_pegawai'] }} Orang)</div>
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono text-xs text-emerald-900 bg-emerald-100/50">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-900 font-bold border border-emerald-200">
                                    {{ $divisi['bezetting'] }} Orang
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono text-xs">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md font-bold text-xs {{ $divisi['selisih'] < 0 ? 'bg-rose-100 text-rose-800 border border-rose-200' : ($divisi['selisih'] > 0 ? 'bg-blue-100 text-blue-800 border border-blue-200' : 'bg-slate-100 text-slate-700 border border-slate-200') }}">
                                    {{ $divisi['selisih'] > 0 ? '+' : '' }}{{ $divisi['selisih'] }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono text-xs bg-amber-100/50">
                                <div class="font-bold text-slate-800">{{ number_format($divisi['eu'], 2, ',', '.') }}</div>
                                <div class="text-[10px] text-slate-500 font-medium">{{ round($divisi['eu'] * 100) }}%</div>
                            </td>
                            <td class="py-2.5 px-3 text-center bg-purple-100/50">
                                <div class="flex flex-col items-center justify-center">
                                    <span class="w-6 h-6 rounded-md flex items-center justify-center font-extrabold text-xs border {{ $divisi['pu_badge'] }}">
                                        {{ $divisi['pu'] }}
                                    </span>
                                    <span class="text-[10px] font-medium text-slate-500 mt-0.5 whitespace-nowrap">
                                        {{ $divisi['pu_label'] }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-2.5 px-4 text-xs font-semibold {{ $divisi['selisih'] < 0 ? 'text-rose-700' : ($divisi['selisih'] > 0 ? 'text-blue-700' : 'text-slate-600') }}">
                                {{ $divisi['keterangan'] }}
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-400">
                                Tidak ada data unit kerja.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                <!-- FOOTER GRAND TOTAL DITJEN BADILAG -->
                <tfoot class="bg-gradient-to-r from-badilag-950 via-badilag-900 to-emerald-950 text-white font-extrabold border-t-2 border-emerald-700 text-xs">
                    <tr>
                        <td colspan="2" class="py-3.5 px-4 text-right uppercase tracking-wider text-gold-300 font-bold text-xs">
                            JUMLAH TOTAL DITJEN BADILAG:
                        </td>
                        <td class="py-3.5 px-3 text-right font-mono font-bold text-gold-300 text-sm whitespace-nowrap">
                            {{ number_format($grandTotal['total_beban_jam'], 0, ',', '.') }}
                            <span class="text-xs font-normal text-gold-200/80 ml-0.5">Jam</span>
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono text-sm text-blue-200">
                            <div class="font-bold">{{ number_format($grandTotal['total_kebutuhan_float'], 2, ',', '.') }}</div>
                            <div class="text-[10px] text-blue-300 font-medium">({{ $grandTotal['total_kebutuhan'] }} Orang)</div>
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono text-sm text-emerald-200">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-emerald-500/20 text-emerald-200 font-bold text-xs border border-emerald-400/30">
                                {{ $grandTotal['total_bezetting'] }} Orang
                            </span>
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono text-xs">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md font-bold {{ $grandTotal['total_selisih'] < 0 ? 'bg-rose-500/30 text-rose-200 border border-rose-400/40' : 'bg-emerald-500/30 text-emerald-200 border border-emerald-400/40' }}">
                                {{ $grandTotal['total_selisih'] > 0 ? '+' : '' }}{{ $grandTotal['total_selisih'] }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono text-sm text-amber-200">
                            <div class="font-bold">{{ number_format($grandTotal['eu'], 2, ',', '.') }}</div>
                            <div class="text-[10px] text-amber-300/80 font-medium">{{ round($grandTotal['eu'] * 100) }}%</div>
                        </td>
                        <td class="py-3.5 px-3 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <span class="w-6 h-6 rounded-md bg-gold-400 text-badilag-950 font-black text-xs inline-flex items-center justify-center shadow-xs">
                                    {{ $grandTotal['pu'] }}
                                </span>
                                <span class="text-[10px] text-emerald-200 mt-0.5 whitespace-nowrap font-medium">
                                    {{ $grandTotal['pu_label'] }}
                                </span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-xs font-bold {{ $grandTotal['total_selisih'] < 0 ? 'text-rose-200' : 'text-emerald-200' }}">
                            {{ $grandTotal['total_selisih'] < 0 ? 'Kurang ' . abs($grandTotal['total_selisih']) . ' Orang' : 'Kebutuhan Terpenuhi' }}
                        </td>
                    </tr>
                </tfoot>

            </table>
        </div>

    </div>

    <!-- PANDUAN FORM E SK SEKMA NO. 415/SEK/SK/VIII/2019 (FOOTER INFORMATIF) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6">
        <h4 class="font-bold text-slate-900 text-sm flex items-center space-x-2 mb-3">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Pedoman Rekapitulasi Form E (Keputusan Sekretaris Mahkamah Agung RI No. 415/SEK/SK/VIII/2019)</span>
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-slate-600">
            
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                <p class="font-bold text-slate-800">1. Efektivitas &amp; Efisiensi Unit (EU)</p>
                <p class="text-[11px] leading-relaxed">
                    Rumus: <strong>EU = Beban Kerja Unit (Jam) / (Jumlah Pegawai Unit &times; {{ number_format($wkeTahunan, 0, ',', '.') }} Jam)</strong>.<br>
                    Mengukur rasio pemanfaatan jam kerja efektif seluruh pegawai dalam unit kerja yang bersangkutan.
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                <p class="font-bold text-slate-800">2. Prestasi Kerja Unit (PU)</p>
                <div class="text-[11px] space-y-0.5">
                    <div>&bull; <strong>EU &gt; 1,00</strong> : <span class="font-bold text-emerald-700">A (Sangat Baik)</span></div>
                    <div>&bull; <strong>0,90 &le; EU &le; 1,00</strong> : <span class="font-bold text-blue-700">B (Baik)</span></div>
                    <div>&bull; <strong>0,70 &le; EU &le; 0,89</strong> : <span class="font-bold text-amber-700">C (Cukup)</span></div>
                    <div>&bull; <strong>0,50 &le; EU &le; 0,69</strong> : <span class="font-bold text-orange-700">D (Sedang)</span></div>
                    <div>&bull; <strong>EU &lt; 0,50</strong> : <span class="font-bold text-rose-700">E (Kurang)</span></div>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                <p class="font-bold text-slate-800">3. Pengesahan &amp; Tindak Lanjut</p>
                <p class="text-[11px] leading-relaxed">
                    Laporan Form E ini menjadi dasar penetapan formasi kepegawaian, pengusulan CPNS/PPPK, redistribusi pegawai antar unit, dan penataan kelembagaan di Lingkungan Mahkamah Agung RI.
                </p>
            </div>

        </div>
    </div>

</div>
@endsection
