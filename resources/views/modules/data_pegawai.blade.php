@extends('layouts.app')

@section('title', 'Data Pegawai')
@section('page_title', 'Manajemen Data Pegawai Ditjen Badilag MA-RI')

@section('content')
<style>
    [x-cloak] { display: none !important; }
</style>

<div class="space-y-6 max-w-7xl mx-auto" x-data="dataPegawaiApp()">
    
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
                Terjadi kesalahan pengisian formulir:
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- HEADER MODUL DATA PEGAWAI -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold mb-2">
                <span>Daftar Bezetting Pegawai Riil</span>
                <span>&bull;</span>
                <span>10 November 2026</span>
                <span>&bull;</span>
                <span>Ditjen Badilag MA-RI</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Data Pegawai &bull; Ditjen Badilag</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-3xl leading-relaxed">
                Manajemen data pokok aparatur, NIP, NIK, riwayat kepangkatan, TMT golongan, jabatan struktural &amp; fungsional, serta penempatan pegawai di lingkungan Direktorat Jenderal Badan Peradilan Agama.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('pegawai.export', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-300 shadow-xs transition flex items-center space-x-1.5" title="Unduh CSV">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Ekspor CSV</span>
            </a>

            <button 
                type="button" 
                @click="openAddModal()" 
                class="px-4 py-2.5 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white text-xs font-bold shadow-md transition flex items-center space-x-1.5">
                <svg class="w-4 h-4 text-gold-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Pegawai</span>
            </button>
        </div>
    </div>

    <!-- 5 KARTU STATISTIK DATA PEGAWAI -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        
        <!-- Total Pegawai -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Pegawai</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ $stats['total'] }}</h3>
                <span class="text-[10px] text-slate-400">Bezetting Riil</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
        </div>

        <!-- Laki-laki -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Laki-laki</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-blue-900 font-mono mt-1">{{ $stats['laki'] }}</h3>
                <span class="text-[10px] text-slate-400">{{ $stats['total'] > 0 ? round(($stats['laki'] / $stats['total']) * 100, 1) : 0 }}% Proporsi</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <span class="font-bold text-sm">♂ L</span>
            </div>
        </div>

        <!-- Perempuan -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Perempuan</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-rose-900 font-mono mt-1">{{ $stats['perempuan'] }}</h3>
                <span class="text-[10px] text-slate-400">{{ $stats['total'] > 0 ? round(($stats['perempuan'] / $stats['total']) * 100, 1) : 0 }}% Proporsi</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <span class="font-bold text-sm">♀ P</span>
            </div>
        </div>

        <!-- Golongan IV (Pimpinan / Madya) -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-purple-600">Golongan IV</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-purple-900 font-mono mt-1">{{ $stats['gol_iv'] }}</h3>
                <span class="text-[10px] text-slate-400">Pembina / Pimpinan</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
            </div>
        </div>

        <!-- Golongan III & PPPK -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex items-center justify-between col-span-2 sm:col-span-1">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Gol. III &amp; PPPK</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-amber-900 font-mono mt-1">{{ $stats['gol_iii'] + $stats['pppk_lain'] }}</h3>
                <span class="text-[10px] text-slate-400">Pelaksana &amp; Fungsional</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
        </div>

    </div>

    <!-- FILTER & PENCARIAN (HANYA MENCARI KETIKA TOMBOL CARI DIKLIK / ENTER) -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
        <form method="GET" action="{{ route('pegawai.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-3 items-center">
            
            <!-- Input Pencarian -->
            <div class="md:col-span-4 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input 
                    type="text" 
                    name="q" 
                    value="{{ request('q') }}" 
                    placeholder="Cari nama, NIP, NIK, jabatan, atau kota..."
                    class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
            </div>

            <!-- Filter Golongan -->
            <div class="md:col-span-2">
                <select 
                    name="golongan" 
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all">Semua Golongan</option>
                    <option value="IV" {{ request('golongan') === 'IV' ? 'selected' : '' }}>Semua Golongan IV</option>
                    <option value="III" {{ request('golongan') === 'III' ? 'selected' : '' }}>Semua Golongan III</option>
                    <option value="PPPK" {{ request('golongan') === 'PPPK' ? 'selected' : '' }}>PPPK (IX, VII, V)</option>
                    @foreach ($listGolongan as $gol)
                        <option value="{{ $gol }}" {{ request('golongan') === $gol ? 'selected' : '' }}>Gol. {{ $gol }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Pendidikan -->
            <div class="md:col-span-2">
                <select 
                    name="pendidikan" 
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all">Semua Pendidikan</option>
                    @foreach ($listPendidikan as $pend)
                        <option value="{{ $pend }}" {{ request('pendidikan') === $pend ? 'selected' : '' }}>{{ $pend }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Jenis Kelamin -->
            <div class="md:col-span-2">
                <select 
                    name="jk" 
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                    <option value="all">Semua JK</option>
                    <option value="L" {{ request('jk') === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                    <option value="P" {{ request('jk') === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                </select>
            </div>

            <!-- Tombol Cari & Reset -->
            <div class="md:col-span-2 flex items-center justify-end space-x-1.5">
                <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs transition text-center shadow-xs">
                    Cari
                </button>
                @if(request()->hasAny(['q', 'golongan', 'pendidikan', 'jk']) && (request('golongan') !== 'all' || request('pendidikan') !== 'all' || request('jk') !== 'all' || request()->filled('q')))
                    <a href="{{ route('pegawai.index') }}" 
                       class="py-2 px-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition text-center flex items-center justify-center shrink-0 border border-slate-300"
                       title="Reset Filter">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- TABEL UTAMA PEGAWAI (DESKTOP) & KARTU BERTUMPUK (MOBILE) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h3 class="font-bold text-slate-800 text-sm sm:text-base">
                    Daftar Aparatur Pegawai Ditjen Badilag
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Menampilkan {{ $pegawais->firstItem() ?? 0 }} - {{ $pegawais->lastItem() ?? 0 }} dari {{ $pegawais->total() }} pegawai terdaftar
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
                        <th class="py-3.5 px-4 min-w-[220px] border-r border-slate-200/80">Nama Pegawai &amp; NIP/NIK</th>
                        <th class="py-3.5 px-4 min-w-[230px] border-r border-slate-200/80">Jabatan &amp; Satuan Kerja</th>
                        <th class="py-3.5 px-3 text-center min-w-[120px] border-r border-slate-200/80">Gol / Pangkat</th>
                        <th class="py-3.5 px-3 text-center min-w-[140px] border-r border-slate-200/80">Tempat, Tgl Lahir</th>
                        <th class="py-3.5 px-3 text-center min-w-[90px] border-r border-slate-200/80">Pendidikan</th>
                        <th class="py-3.5 px-3 text-center min-w-[110px] border-r border-slate-200/80">TMT Mutasi</th>
                        <th class="py-3.5 px-4 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-sans">
                    @forelse ($pegawais as $index => $peg)
                        @php
                            $rowNum = $pegawais->firstItem() ? ($pegawais->firstItem() + $index) : ($index + 1);
                            $isGolIv = str_starts_with((string)$peg->golongan, 'IV');
                            $isGolIii = str_starts_with((string)$peg->golongan, 'III');
                            $isPppk = in_array((string)$peg->golongan, ['IX', 'VII', 'V', 'I']);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition group">
                            
                            <!-- Nomor Urut -->
                            <td class="py-3.5 px-3 text-center text-slate-400 font-mono font-medium border-r border-slate-100">
                                {{ $peg->no_urut ?? $rowNum }}
                            </td>

                            <!-- Nama, NIP, NIK & JK -->
                            <td class="py-3.5 px-4 border-r border-slate-100">
                                <div class="flex items-start space-x-2.5">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs shrink-0 mt-0.5 {{ $peg->jenis_kelamin === 'P' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ mb_substr($peg->nama, 0, 1) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center space-x-1.5 flex-wrap">
                                            <span class="font-bold text-slate-900 group-hover:text-badilag-800 transition leading-snug">
                                                {{ $peg->nama }}
                                            </span>
                                            @if($peg->jenis_kelamin)
                                                <span class="px-1.5 py-0.2 rounded text-[10px] font-bold {{ $peg->jenis_kelamin === 'P' ? 'bg-rose-50 text-rose-600 border border-rose-200' : 'bg-blue-50 text-blue-600 border border-blue-200' }}">
                                                    {{ $peg->jenis_kelamin }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="font-mono text-[11px] text-slate-500 mt-0.5">
                                            NIP: {{ $peg->formatted_nip }}
                                        </div>
                                        @if($peg->nik)
                                            <div class="font-mono text-[10px] text-slate-400">
                                                NIK: {{ $peg->nik }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- Jabatan & Satker -->
                            <td class="py-3.5 px-4 border-r border-slate-100">
                                <div class="font-medium text-slate-800 leading-snug">
                                    {{ $peg->jabatan }}
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 flex items-center space-x-1">
                                    <span>{{ $peg->satker }}</span>
                                    <span>&bull;</span>
                                    <span class="font-semibold text-slate-600">{{ $peg->kls }}</span>
                                </div>
                            </td>

                            <!-- Golongan & Pangkat -->
                            <td class="py-3.5 px-3 text-center border-r border-slate-100">
                                @if($isGolIv)
                                    <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200 font-mono">
                                        Gol. {{ $peg->golongan }}
                                    </span>
                                @elseif($isGolIii)
                                    <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 font-mono">
                                        Gol. {{ $peg->golongan }}
                                    </span>
                                @elseif($isPppk)
                                    <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 font-mono">
                                        Gol. {{ $peg->golongan }}
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 font-mono">
                                        {{ $peg->golongan ?: '-' }}
                                    </span>
                                @endif
                                @if($peg->tmt_gol)
                                    <div class="text-[10px] text-slate-400 font-mono mt-0.5" title="TMT Golongan">
                                        TMT: {{ $peg->tmt_gol->format('d/m/Y') }}
                                    </div>
                                @endif
                            </td>

                            <!-- Tempat, Tanggal Lahir & Usia -->
                            <td class="py-3.5 px-3 text-center border-r border-slate-100">
                                <div class="text-slate-800 font-medium">
                                    {{ $peg->tempat_lahir ?: '-' }}
                                </div>
                                <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                                    {{ $peg->tanggal_lahir ? $peg->tanggal_lahir->format('d-m-Y') : '-' }}
                                </div>
                                @if($peg->usia)
                                    <div class="text-[10px] text-slate-400">
                                        ({{ $peg->usia }} tahun)
                                    </div>
                                @endif
                            </td>

                            <!-- Pendidikan -->
                            <td class="py-3.5 px-3 text-center border-r border-slate-100">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $peg->pendidikan_terakhir ?: '-' }}
                                </span>
                            </td>

                            <!-- TMT Mutasi -->
                            <td class="py-3.5 px-3 text-center border-r border-slate-100">
                                <span class="font-mono text-slate-600 text-xs">
                                    {{ $peg->tmt_mutasi ? $peg->tmt_mutasi->format('d-m-Y') : '-' }}
                                </span>
                            </td>

                            <!-- Aksi (Detail, Ubah, Hapus) -->
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center space-x-1.5">
                                    
                                    <!-- Detail -->
                                    <button 
                                        type="button" 
                                        @click="openDetailModal({{ json_encode($peg) }})" 
                                        class="p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold transition"
                                        title="Detail Lengkap Pegawai">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>

                                    <!-- Ubah -->
                                    <button 
                                        type="button" 
                                        @click="openEditModal({{ json_encode($peg) }})" 
                                        class="p-1.5 rounded-lg bg-badilag-50 hover:bg-badilag-100 text-badilag-800 font-bold transition"
                                        title="Ubah Data Pegawai">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>

                                    <!-- Hapus -->
                                    <button 
                                        type="button" 
                                        @click="openDeleteModal('{{ route('pegawai.destroy', $peg->id) }}', '{{ addslashes($peg->nama) }}')" 
                                        class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold transition"
                                        title="Hapus Pegawai">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 px-4 text-center text-slate-500">
                                <div class="max-w-sm mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                    </div>
                                    <p class="font-bold text-slate-800 text-sm">Data Pegawai Tidak Ditemukan</p>
                                    <p class="text-xs text-slate-500">Silakan periksa kata kunci pencarian atau sesuaikan pilihan filter Anda.</p>
                                    <a href="{{ route('pegawai.index') }}" class="inline-block px-4 py-2 rounded-xl bg-badilag-800 text-white text-xs font-bold transition">
                                        Reset Filter
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 2. TAMPILAN MOBILE (LAYAR < 768px - KARTU BERTUMPUK) -->
        <div class="block md:hidden divide-y divide-slate-100">
            @forelse ($pegawais as $index => $peg)
                @php
                    $rowNum = $pegawais->firstItem() ? ($pegawais->firstItem() + $index) : ($index + 1);
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start space-x-2.5">
                            <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-500 font-mono text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">
                                {{ $peg->no_urut ?? $rowNum }}
                            </span>
                            <div>
                                <h4 class="font-bold text-slate-900 text-sm leading-snug">{{ $peg->nama }}</h4>
                                <div class="font-mono text-xs text-slate-500 mt-0.5">NIP: {{ $peg->formatted_nip }}</div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg text-xs font-bold font-mono bg-purple-50 text-purple-700 border border-purple-200 shrink-0">
                            {{ $peg->golongan ?: '-' }}
                        </span>
                    </div>

                    <div class="p-3 bg-slate-50 rounded-xl space-y-1 text-xs">
                        <div class="font-semibold text-slate-800">{{ $peg->jabatan }}</div>
                        <div class="text-[11px] text-slate-500">{{ $peg->satker }} &bull; {{ $peg->kls }}</div>
                        <div class="text-[11px] text-slate-600 pt-1 border-t border-slate-200/60 flex items-center justify-between">
                            <span>Pendidikan: <strong>{{ $peg->pendidikan_terakhir ?: '-' }}</strong></span>
                            <span>TTL: <strong>{{ $peg->tempat_lahir }}, {{ $peg->tanggal_lahir ? $peg->tanggal_lahir->format('d/m/Y') : '-' }}</strong></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end space-x-2 pt-1">
                        <button 
                            type="button" 
                            @click="openDetailModal({{ json_encode($peg) }})" 
                            class="flex-1 py-1.5 rounded-xl bg-blue-50 text-blue-700 font-bold text-xs text-center transition">
                            Detail
                        </button>
                        <button 
                            type="button" 
                            @click="openEditModal({{ json_encode($peg) }})" 
                            class="flex-1 py-1.5 rounded-xl bg-badilag-50 text-badilag-800 font-bold text-xs text-center transition">
                            Ubah
                        </button>
                        <button 
                            type="button" 
                            @click="openDeleteModal('{{ route('pegawai.destroy', $peg->id) }}', '{{ addslashes($peg->nama) }}')" 
                            class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 font-bold text-xs transition">
                            Hapus
                        </button>
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center text-slate-500">
                    <p class="font-bold text-slate-700 text-sm">Data Pegawai Tidak Ditemukan</p>
                    <a href="{{ route('pegawai.index') }}" class="mt-3 inline-block px-4 py-2 rounded-xl bg-badilag-800 text-white text-xs font-bold transition">
                        Reset Filter
                    </a>
                </div>
            @endforelse
        </div>

        <!-- PAGINASI HALAMAN -->
        @if ($pegawais->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-200/80 bg-slate-50/50">
                {{ $pegawais->links() }}
            </div>
        @endif

    </div>

    <!-- MODAL DETAIL PEGAWAI -->
    <div 
        x-show="showDetailModal" 
        x-cloak 
        @keydown.escape.window="closeDetailModal()"
        class="fixed inset-0 z-50 overflow-y-auto" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div 
                x-show="showDetailModal" 
                @click="closeDetailModal()" 
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                aria-hidden="true"
            ></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div 
                x-show="showDetailModal" 
                @click.outside="closeDetailModal()"
                class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200"
            >
                <!-- Header Modal Detail -->
                <div class="p-6 bg-gradient-to-r from-badilag-950 via-badilag-900 to-emerald-900 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-xs flex items-center justify-center font-bold text-lg text-gold-300 border border-white/20">
                            <span x-text="detailPegawai.nama ? detailPegawai.nama.substring(0, 1) : 'P'"></span>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-bold text-white leading-snug" x-text="detailPegawai.nama"></h3>
                            <p class="text-xs text-emerald-200 font-mono mt-0.5">NIP: <span x-text="detailPegawai.nip || '-'"></span></p>
                        </div>
                    </div>
                    <button type="button" @click="closeDetailModal()" class="p-1 rounded-lg text-emerald-200 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Konten Modal Detail -->
                <div class="p-6 space-y-4 text-xs sm:text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Jabatan Kedudukan</span>
                            <p class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5" x-text="detailPegawai.jabatan"></p>
                        </div>

                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Pangkat / Golongan</span>
                            <div class="flex items-center space-x-2 mt-0.5">
                                <span class="px-2 py-0.5 rounded font-mono font-bold text-xs bg-purple-100 text-purple-800" x-text="'Gol. ' + (detailPegawai.golongan || '-')"></span>
                                <span class="text-slate-500 font-mono text-[11px]" x-text="'TMT: ' + (formatDate(detailPegawai.tmt_gol) || '-')"></span>
                            </div>
                        </div>

                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Nomor Induk Kependudukan (NIK)</span>
                            <p class="font-mono text-slate-800 mt-0.5" x-text="detailPegawai.nik || '-'"></p>
                        </div>

                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Tempat, Tanggal Lahir</span>
                            <p class="text-slate-800 font-medium mt-0.5">
                                <span x-text="detailPegawai.tempat_lahir || '-'"></span>, 
                                <span class="font-mono" x-text="formatDate(detailPegawai.tanggal_lahir) || '-'"></span>
                            </p>
                        </div>

                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Jenis Kelamin</span>
                            <p class="text-slate-800 font-medium mt-0.5" x-text="detailPegawai.jenis_kelamin === 'L' ? 'Laki-laki' : (detailPegawai.jenis_kelamin === 'P' ? 'Perempuan' : '-')"></p>
                        </div>

                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Pendidikan Terakhir</span>
                            <p class="text-slate-800 font-bold mt-0.5" x-text="detailPegawai.pendidikan_terakhir || '-'"></p>
                        </div>

                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">TMT Mutasi</span>
                            <p class="font-mono text-slate-800 mt-0.5" x-text="formatDate(detailPegawai.tmt_mutasi) || '-'"></p>
                        </div>

                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Satuan Kerja &amp; Kelas</span>
                            <p class="text-slate-800 font-medium mt-0.5">
                                <span x-text="detailPegawai.satker || 'Ditjen Badilag'"></span>
                                (<span x-text="detailPegawai.kls || 'Pusat'"></span>)
                            </p>
                        </div>

                    </div>

                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Wilayah Pembinaan</span>
                        <p class="text-slate-800 font-medium mt-0.5" x-text="detailPegawai.wilayah || 'Mahkamah Agung'"></p>
                    </div>

                    <template x-if="detailPegawai.keterangan">
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Keterangan Tambahan</span>
                            <p class="text-slate-700 mt-0.5 whitespace-pre-wrap text-xs" x-text="detailPegawai.keterangan"></p>
                        </div>
                    </template>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end">
                    <button type="button" @click="closeDetailModal()" class="px-5 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL FORM TAMBAH PEGAWAI -->
    <div 
        x-show="showAddModal" 
        x-cloak 
        @keydown.escape.window="closeAddModal()"
        class="fixed inset-0 z-50 overflow-y-auto" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div 
                x-show="showAddModal" 
                @click="closeAddModal()" 
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                aria-hidden="true"
            ></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div 
                x-show="showAddModal" 
                @click.outside="closeAddModal()"
                class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200"
            >
                <form method="POST" action="{{ route('pegawai.store') }}">
                    @csrf
                    
                    <div class="p-6 bg-gradient-to-r from-badilag-950 via-badilag-900 to-emerald-900 text-white flex items-center justify-between">
                        <div>
                            <h3 class="text-base sm:text-lg font-bold text-white">Tambah Pegawai Baru</h3>
                            <p class="text-xs text-emerald-200 mt-0.5">Input data pokok aparatur ke dalam database Ditjen Badilag</p>
                        </div>
                        <button type="button" @click="closeAddModal()" class="p-1 rounded-lg text-emerald-200 hover:text-white transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-4 text-xs sm:text-sm max-h-[70vh] overflow-y-auto">
                        
                        <!-- Nama Pegawai -->
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama Lengkap &amp; Gelar <span class="text-rose-600">*</span></label>
                            <input type="text" name="nama" required placeholder="Contoh: Drs. Arief Hidayat, S.H., M.M." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- NIP -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">NIP / NRP</label>
                                <input type="text" name="nip" placeholder="Contoh: 196809041993031004" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- NIK -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">NIK (KTP)</label>
                                <input type="text" name="nik" placeholder="16 digit NIK" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>
                        </div>

                        <!-- Jabatan -->
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Jabatan &amp; Unit Kerja <span class="text-rose-600">*</span></label>
                            <input type="text" name="jabatan" required placeholder="Contoh: Kepala Bagian Kepegawaian" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                        </div>

                        <!-- Hubungkan ke Jabatan Sistem (Opsional) -->
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Relasi Peta Jabatan (Opsional)</label>
                            <select name="jabatan_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                                <option value="">-- Pilih Jabatan Terdaftar (Opsional) --</option>
                                @foreach ($allJabatans as $jb)
                                    <option value="{{ $jb->id }}">{{ $jb->nama_jabatan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Golongan -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Golongan</label>
                                <input type="text" name="golongan" placeholder="IV/b, III/c, IX, dll" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- TMT Golongan -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">TMT Golongan</label>
                                <input type="date" name="tmt_gol" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- TMT Mutasi -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">TMT Mutasi</label>
                                <input type="date" name="tmt_mutasi" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Tempat Lahir -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" placeholder="Kota / Kabupaten" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- Tanggal Lahir -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- Jenis Kelamin -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Jenis Kelamin</label>
                                <select name="jenis_kelamin" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                                    <option value="">-- Pilih --</option>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Pendidikan Terakhir -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Pendidikan Terakhir</label>
                                <input type="text" name="pendidikan_terakhir" placeholder="S-2, S-1, D-IV, D-III, SLTA" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- Satker -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Satker</label>
                                <input type="text" name="satker" value="Direktorat Jenderal Badan Peradilan Agama" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>
                        </div>

                        <!-- Keterangan -->
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                            <textarea name="keterangan" rows="2" placeholder="Catatan tambahan..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600"></textarea>
                        </div>

                    </div>

                    <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end space-x-2">
                        <button type="button" @click="closeAddModal()" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs shadow-md transition">
                            Simpan Data Pegawai
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- MODAL FORM UBAH PEGAWAI -->
    <div 
        x-show="showEditModal" 
        x-cloak 
        @keydown.escape.window="closeEditModal()"
        class="fixed inset-0 z-50 overflow-y-auto" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div 
                x-show="showEditModal" 
                @click="closeEditModal()" 
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                aria-hidden="true"
            ></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div 
                x-show="showEditModal" 
                @click.outside="closeEditModal()"
                class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200"
            >
                <form method="POST" :action="editFormUrl">
                    @csrf
                    @method('PUT')
                    
                    <div class="p-6 bg-gradient-to-r from-badilag-950 via-badilag-900 to-emerald-900 text-white flex items-center justify-between">
                        <div>
                            <h3 class="text-base sm:text-lg font-bold text-white">Ubah Data Pegawai</h3>
                            <p class="text-xs text-emerald-200 mt-0.5">Perbarui biodata dan data kepangkatan pegawai</p>
                        </div>
                        <button type="button" @click="closeEditModal()" class="p-1 rounded-lg text-emerald-200 hover:text-white transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-4 text-xs sm:text-sm max-h-[70vh] overflow-y-auto">
                        
                        <!-- Nama Pegawai -->
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama Lengkap &amp; Gelar <span class="text-rose-600">*</span></label>
                            <input type="text" name="nama" x-model="editPegawai.nama" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- NIP -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">NIP / NRP</label>
                                <input type="text" name="nip" x-model="editPegawai.nip" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- NIK -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">NIK (KTP)</label>
                                <input type="text" name="nik" x-model="editPegawai.nik" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>
                        </div>

                        <!-- Jabatan -->
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Jabatan &amp; Unit Kerja <span class="text-rose-600">*</span></label>
                            <input type="text" name="jabatan" x-model="editPegawai.jabatan" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                        </div>

                        <!-- Hubungkan ke Jabatan Sistem (Opsional) -->
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Relasi Peta Jabatan (Opsional)</label>
                            <select name="jabatan_id" x-model="editPegawai.jabatan_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                                <option value="">-- Pilih Jabatan Terdaftar (Opsional) --</option>
                                @foreach ($allJabatans as $jb)
                                    <option value="{{ $jb->id }}">{{ $jb->nama_jabatan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Golongan -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Golongan</label>
                                <input type="text" name="golongan" x-model="editPegawai.golongan" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- TMT Golongan -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">TMT Golongan</label>
                                <input type="date" name="tmt_gol" x-model="editPegawai.tmt_gol" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- TMT Mutasi -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">TMT Mutasi</label>
                                <input type="date" name="tmt_mutasi" x-model="editPegawai.tmt_mutasi" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Tempat Lahir -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" x-model="editPegawai.tempat_lahir" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- Tanggal Lahir -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" x-model="editPegawai.tanggal_lahir" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- Jenis Kelamin -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Jenis Kelamin</label>
                                <select name="jenis_kelamin" x-model="editPegawai.jenis_kelamin" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-badilag-600">
                                    <option value="">-- Pilih --</option>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Pendidikan Terakhir -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Pendidikan Terakhir</label>
                                <input type="text" name="pendidikan_terakhir" x-model="editPegawai.pendidikan_terakhir" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>

                            <!-- Satker -->
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Satker</label>
                                <input type="text" name="satker" x-model="editPegawai.satker" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600">
                            </div>
                        </div>

                        <!-- Keterangan -->
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                            <textarea name="keterangan" x-model="editPegawai.keterangan" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-badilag-600"></textarea>
                        </div>

                    </div>

                    <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end space-x-2">
                        <button type="button" @click="closeEditModal()" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs shadow-md transition">
                            Simpan Perubahan
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS PEGAWAI -->
    <div 
        x-show="showDeleteModal" 
        x-cloak 
        @keydown.escape.window="closeDeleteModal()"
        class="fixed inset-0 z-50 overflow-y-auto" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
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
                <form method="POST" :action="deleteFormUrl">
                    @csrf
                    @method('DELETE')

                    <div class="p-6 text-center space-y-4">
                        <div class="w-14 h-14 rounded-full bg-rose-100 text-rose-600 mx-auto flex items-center justify-center">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </div>

                        <div>
                            <h3 class="text-base sm:text-lg font-bold text-slate-900">Konfirmasi Hapus Pegawai</h3>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                                Apakah Anda yakin ingin menghapus data pegawai:
                            </p>
                            <p class="font-bold text-rose-600 text-sm sm:text-base mt-1" x-text="deletePegawaiNama"></p>
                            <p class="text-[11px] text-slate-400 mt-2">
                                Tindakan ini bersifat permanen dan menghapus catatan pegawai dari bezetting sistem.
                            </p>
                        </div>
                    </div>

                    <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-center space-x-2">
                        <button type="button" @click="closeDeleteModal()" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md transition">
                            Ya, Hapus Data Pegawai
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
    function dataPegawaiApp() {
        return {
            showDetailModal: false,
            detailPegawai: {},

            showAddModal: false,

            showEditModal: false,
            editPegawai: {},
            editFormUrl: '',

            showDeleteModal: false,
            deletePegawaiNama: '',
            deleteFormUrl: '',

            openDetailModal(pegawai) {
                this.detailPegawai = pegawai;
                this.showDetailModal = true;
            },

            closeDetailModal() {
                this.showDetailModal = false;
                this.detailPegawai = {};
            },

            openAddModal() {
                this.showAddModal = true;
            },

            closeAddModal() {
                this.showAddModal = false;
            },

            openEditModal(pegawai) {
                this.editPegawai = Object.assign({}, pegawai);
                // Format tanggal YYYY-MM-DD untuk input date HTML
                if (pegawai.tanggal_lahir) {
                    this.editPegawai.tanggal_lahir = pegawai.tanggal_lahir.substring(0, 10);
                }
                if (pegawai.tmt_gol) {
                    this.editPegawai.tmt_gol = pegawai.tmt_gol.substring(0, 10);
                }
                if (pegawai.tmt_mutasi) {
                    this.editPegawai.tmt_mutasi = pegawai.tmt_mutasi.substring(0, 10);
                }
                this.editFormUrl = '{{ url('data-pegawai') }}/' + pegawai.id;
                this.showEditModal = true;
            },

            closeEditModal() {
                this.showEditModal = false;
                this.editPegawai = {};
                this.editFormUrl = '';
            },

            openDeleteModal(url, nama) {
                this.deleteFormUrl = url;
                this.deletePegawaiNama = nama;
                this.showDeleteModal = true;
            },

            closeDeleteModal() {
                this.showDeleteModal = false;
                this.deleteFormUrl = '';
                this.deletePegawaiNama = '';
            },

            formatDate(dateStr) {
                if (!dateStr) return '';
                // Handle ISO format YYYY-MM-DD
                const clean = dateStr.substring(0, 10);
                const parts = clean.split('-');
                if (parts.length === 3) {
                    return parts[2] + '-' + parts[1] + '-' + parts[0];
                }
                return dateStr;
            }
        };
    }
</script>
@endpush
@endsection
