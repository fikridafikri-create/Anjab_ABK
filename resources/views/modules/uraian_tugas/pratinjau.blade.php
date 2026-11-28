@extends('layouts.print')

@section('title', 'Pratinjau Uraian Tugas - ' . $jabatan->nama_jabatan)

@section('content')
<!-- BAR ATAS AKSI (LAYAR SAJA, TIDAK TERCETAK) -->
<div class="no-print bg-slate-900 text-white shadow-md sticky top-0 z-50 border-b border-slate-800">
    <div class="max-w-6xl mx-auto px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center space-x-3">
            <a href="{{ route('anjab.index') }}" 
               class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold transition flex items-center space-x-1.5 border border-slate-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali ke Daftar Anjab</span>
            </a>
            <span class="text-slate-400 font-medium hidden sm:inline">&bull;</span>
            <span class="font-bold text-slate-100 hidden sm:inline truncate max-w-md">
                Pratinjau: {{ $jabatan->nama_jabatan }}
            </span>
        </div>

        <div class="flex items-center space-x-2">
            <a href="{{ route('uraian-tugas.edit', $jabatan->id) }}" 
               class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-300 font-bold transition flex items-center space-x-1.5 border border-slate-700">
                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>Ubah Dokumen</span>
            </a>

            <button 
                type="button" 
                onclick="window.print()" 
                class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition flex items-center space-x-1.5 shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak (A4)</span>
            </button>
        </div>
    </div>
</div>

<!-- SPANDUK INFORMASI (LAYAR SAJA, TIDAK TERCETAK) -->
<div class="no-print max-w-4xl mx-auto px-4 mt-4 space-y-2 text-xs">
    @if($uraianTugas->status === 'draft')
        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 flex items-center space-x-2">
            <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <span><strong>Catatan:</strong> Dokumen uraian tugas ini masih berstatus <strong>DRAFT</strong> (sedang disusun).</span>
        </div>
    @endif

    @if($uraianTugas->bagian_lain_belum_diisi)
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 flex items-center space-x-2">
            <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
            <span><strong>Informasi:</strong> Dokumen ini diimpor dari format sebelumnya. <strong>{{ $uraianTugas->bagian_lain_belum_diisi_label }}</strong> secara lengkap.</span>
        </div>
    @endif

    <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-center justify-between">
        <div class="flex items-center space-x-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Pratinjau Dokumen Analisis Jabatan Lengkap (<strong>Bagian 1 s/d 17</strong> &amp; Pengesahan Dokumen sesuai Keputusan Sekma RI No. 378/SEK/SK/V/2019).</span>
        </div>
        <span class="text-[11px] text-emerald-700 font-semibold hidden md:inline">Gunakan Ctrl+P untuk mencetak A4</span>
    </div>
</div>

<!-- LEMBAR KERTAS PRATINJAU CETAK (A4) -->
<div class="print-sheet text-slate-900">
    @include('modules.uraian_tugas.partials.print_bagian_1_3')
    @include('modules.uraian_tugas.partials.print_bagian_4_5')
    @include('modules.uraian_tugas.partials.print_bagian_6')
    @include('modules.uraian_tugas.partials.print_bagian_7')
    @include('modules.uraian_tugas.partials.print_bagian_8_9')
    @include('modules.uraian_tugas.partials.print_bagian_10_11')
    @include('modules.uraian_tugas.partials.print_bagian_12_14')
    @include('modules.uraian_tugas.partials.print_bagian_15')
    @include('modules.uraian_tugas.partials.print_bagian_16_17')
</div>
@endsection

