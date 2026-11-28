@extends('layouts.app')

@section('title', 'Profil Pengguna')
@section('page_title', 'Profil & Informasi Akun Pegawai')

@section('content')
<div class="space-y-6 max-w-4xl mx-auto">

    <!-- KARTU IDENTITAS PENGGUNA -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xs">
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5 pb-6 border-b border-slate-100">
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-badilag-800 via-badilag-900 to-emerald-950 text-white font-extrabold text-2xl flex items-center justify-center shadow-md border-2 border-emerald-500/30">
                    {{ substr($user->name, 0, 2) }}
                </div>
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-500 font-mono mt-0.5">NIP: {{ $user->nip }}</p>
                    <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 mr-1.5"></span>
                            Akun Aktif
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                            Ditjen Badilag MA-RI
                        </span>
                    </div>
                </div>
            </div>

            <div class="shrink-0 flex items-center space-x-2">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" 
                            onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?')"
                            class="px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold border border-rose-200 transition flex items-center space-x-1.5">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>Keluar Sistem</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- DETAIL INFORMASI AKUN -->
        <div class="mt-6">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Informasi Kepegawaian &amp; Akun</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm">
                
                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Nama Lengkap</span>
                    <span class="font-bold text-slate-900">{{ $user->name }}</span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Nomor Induk Pegawai (NIP)</span>
                    <span class="font-bold text-slate-900 font-mono">{{ $user->nip }}</span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Satuan Kerja Pengguna</span>
                    <span class="font-semibold text-slate-800 leading-snug">{{ $user->satuan_kerja }}</span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Jabatan Pemangku</span>
                    <span class="font-semibold text-slate-800">{{ $user->jabatan ?? '-' }}</span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Alamat Email Resmi</span>
                    <span class="font-semibold text-slate-800 font-mono">{{ $user->email }}</span>
                </div>

                <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-200/80">
                    <span class="text-[11px] font-bold text-emerald-800 uppercase tracking-wider block mb-1">Hak Akses Sistem</span>
                    <div class="flex items-center space-x-1.5 text-emerald-900 font-bold">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Akses Penuh (1 Role - Pengguna Umum)</span>
                    </div>
                </div>

            </div>
        </div>

    </div>

    <!-- PANDUAN NAVIGASI CEPAT -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs">
        <h4 class="font-bold text-slate-900 text-sm mb-3 flex items-center space-x-2">
            <svg class="w-4 h-4 text-badilag-800" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            <span>Navigasi Cepat Modul Anjab &amp; ABK</span>
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <a href="{{ route('dashboard') }}" class="p-3.5 rounded-xl border border-slate-200 hover:border-badilag-600 hover:bg-slate-50 transition group block">
                <span class="font-bold text-xs text-slate-800 group-hover:text-badilag-800 transition block">Home Dashboard</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Ringkasan formasi &amp; status penyelesaian</span>
            </a>
            <a href="{{ route('abk.index') }}" class="p-3.5 rounded-xl border border-slate-200 hover:border-badilag-600 hover:bg-slate-50 transition group block">
                <span class="font-bold text-xs text-slate-800 group-hover:text-badilag-800 transition block">Analisis Beban Kerja (Form D)</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Hitung WKE, EJ, PJ, dan kebutuhan formasi</span>
            </a>
            <a href="{{ route('rekapitulasi.index') }}" class="p-3.5 rounded-xl border border-slate-200 hover:border-badilag-600 hover:bg-slate-50 transition group block">
                <span class="font-bold text-xs text-slate-800 group-hover:text-badilag-800 transition block">Rekapitulasi Unit (Form E)</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Rekapitulasi kebutuhan pegawai tingkat unit</span>
            </a>
        </div>
    </div>

</div>
@endsection
