@extends('layouts.app')

@section('title', 'Data Satuan Kerja')
@section('page_title', 'Satuan Kerja Peradilan Agama Seluruh Indonesia')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">
    
    <!-- HEADER RESMI SATKER -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold mb-2">
                <span>Direktorat Jenderal Badan Peradilan Agama</span>
                <span>&bull;</span>
                <span>Mahkamah Agung Republik Indonesia</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Satuan Kerja Peradilan Agama</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-3xl leading-relaxed">
                Pemetaan seluruh satuan kerja peradilan agama se-Indonesia yang berada di bawah pembinaan Ditjen Badilag Mahkamah Agung RI, mencakup tingkat pusat, tingkat banding, dan tingkat pertama.
            </p>
        </div>
        <div class="flex items-center space-x-3 shrink-0 flex-wrap gap-2">
            <span class="px-4 py-2 rounded-xl bg-badilag-800 text-white text-xs font-bold shadow-xs">
                Total: 443 Satker Aktif
            </span>
        </div>
    </div>

    <!-- 4 KARTU TINGKAT SATUAN KERJA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Tingkat Pusat -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Tingkat Pusat</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-slate-900">1</div>
                <p class="text-xs text-slate-500 mt-1">Direktorat Jenderal Badan Peradilan Agama</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-emerald-700 font-semibold flex items-center">
                <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span>
                Gedung Sekretariat MA-RI Jakarta
            </div>
        </div>

        <!-- Tingkat Banding -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Tingkat Banding</span>
                <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-slate-900">30</div>
                <p class="text-xs text-slate-500 mt-1">29 Pengadilan Tinggi Agama &bull; 1 Mahkamah Syar'iyah Aceh</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-blue-700 font-semibold">
                Kawal Depan Mahkamah Agung RI
            </div>
        </div>

        <!-- Tingkat Pertama -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Tingkat Pertama</span>
                <div class="w-9 h-9 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-slate-900">412</div>
                <p class="text-xs text-slate-500 mt-1">392 Pengadilan Agama &bull; 20 Mahkamah Syar'iyah</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-purple-700 font-semibold">
                Satker Garis Depan Pelayanan Masyarakat
            </div>
        </div>

        <!-- Total Seluruh Satker -->
        <div class="bg-gradient-to-br from-badilag-900 to-emerald-950 text-white rounded-2xl p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-emerald-200 uppercase tracking-wider">Total Satuan Kerja</span>
                <div class="w-9 h-9 rounded-xl bg-white/10 text-gold-300 border border-white/20 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-gold-400">443</div>
                <p class="text-xs text-emerald-100/90 mt-1">Seluruh Wilayah Hukum Indonesia</p>
            </div>
            <div class="mt-4 pt-3 border-t border-emerald-800 text-[11px] text-emerald-200 font-semibold flex items-center">
                <span class="w-2 h-2 rounded-full bg-gold-400 mr-1.5"></span>
                Terhubung dalam pembinaan teknis &amp; administrasi
            </div>
        </div>

    </div>

    <!-- PANDUAN STRUKTUR PUSAT DITJEN BADILAG -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs">
        <h3 class="text-base font-bold text-slate-900 mb-2">Satker Pusat: Direktorat Jenderal Badan Peradilan Agama</h3>
        <p class="text-xs text-slate-500 mb-5 leading-relaxed">
            Terdiri dari 1 Sekretariat Ditjen dan 3 Direktorat Teknis eselon II yang membawahi formasi jabatan struktural dan fungsional.
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('struktur-organisasi', ['divisi' => 'sekretariat']) }}" class="p-4 rounded-xl border border-slate-200 hover:border-badilag-600 hover:shadow-xs transition bg-slate-50/50 block group">
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-badilag-100 text-badilag-800 uppercase tracking-wider">Eselon II.a</span>
                <h4 class="font-bold text-sm text-slate-900 group-hover:text-badilag-800 transition mt-2">Sekretariat Ditjen</h4>
                <p class="text-xs text-slate-500 mt-1">4 Bagian &bull; 71 Formasi Jabatan</p>
            </a>

            <a href="{{ route('struktur-organisasi', ['divisi' => 'binganis']) }}" class="p-4 rounded-xl border border-slate-200 hover:border-badilag-600 hover:shadow-xs transition bg-slate-50/50 block group">
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-badilag-100 text-badilag-800 uppercase tracking-wider">Eselon II.a</span>
                <h4 class="font-bold text-sm text-slate-900 group-hover:text-badilag-800 transition mt-2">Dit. Pembinaan Tenaga Teknis</h4>
                <p class="text-xs text-slate-500 mt-1">4 Subdirektorat &bull; 1 Subbag TU &bull; 56 Formasi</p>
            </a>

            <a href="{{ route('struktur-organisasi', ['divisi' => 'binadmin']) }}" class="p-4 rounded-xl border border-slate-200 hover:border-badilag-600 hover:shadow-xs transition bg-slate-50/50 block group">
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-badilag-100 text-badilag-800 uppercase tracking-wider">Eselon II.a</span>
                <h4 class="font-bold text-sm text-slate-900 group-hover:text-badilag-800 transition mt-2">Dit. Pembinaan Administrasi</h4>
                <p class="text-xs text-slate-500 mt-1">3 Subdirektorat &bull; 1 Subbag TU &bull; 44 Formasi</p>
            </a>

            <a href="{{ route('struktur-organisasi', ['divisi' => 'pratalak']) }}" class="p-4 rounded-xl border border-slate-200 hover:border-badilag-600 hover:shadow-xs transition bg-slate-50/50 block group">
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-badilag-100 text-badilag-800 uppercase tracking-wider">Eselon II.a</span>
                <h4 class="font-bold text-sm text-slate-900 group-hover:text-badilag-800 transition mt-2">Dit. Pranata &amp; Tata Laksana</h4>
                <p class="text-xs text-slate-500 mt-1">3 Subdirektorat &bull; 1 Subbag TU &bull; 41 Formasi</p>
            </a>
        </div>
    </div>

</div>
@endsection
