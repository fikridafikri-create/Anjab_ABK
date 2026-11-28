@extends('layouts.app')

@section('title', $title ?? 'Form Uraian Tugas')
@section('page_title', 'Form Uraian Tugas Jabatan')

@section('content')
<style>
    [x-cloak] { display: none !important; }
</style>

<div class="space-y-6 max-w-6xl mx-auto" x-data="formUraianTugasApp()" x-cloak>
    
    <!-- NOTIFIKASI ERROR / VALIDASI -->
    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-xs">
            <div class="font-bold flex items-center mb-1.5">
                <svg class="w-4 h-4 mr-1.5 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                </svg>
                <span>Terdapat kesalahan pengisian formulir:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-700 pl-1">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- HEADER JABATAN & INFORMASI DOKUMEN -->
    <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/90 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-2">
            <div class="flex items-center flex-wrap gap-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-semibold border border-emerald-200/60">
                    Dokumen Uraian Tugas &bull; Tahun {{ $tahun }}
                </span>
                
                @if($bagianLainBelumDiisi)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                        {{ $bagianLainBelumDiisiLabel ?? 'Bagian 1-5 dan 7-11 belum diisi' }}
                    </span>
                @endif

                @if($jumlahWaktuBelumDiisi)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                        Jumlah dan waktu belum diisi
                    </span>
                @endif
            </div>

            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 leading-snug break-words [overflow-wrap:anywhere]">
                {{ $jabatan->nama_jabatan }}
            </h2>

            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                <span x-show="kodeJabatan && kodeJabatan.trim() !== '' && kodeJabatan.trim() !== '-'" class="inline-flex items-center gap-2">
                    <span class="font-mono bg-slate-100 text-slate-700 px-2 py-0.5 rounded-md font-bold" x-text="kodeJabatan">
                        {{ $uraianTugas->kode_jabatan ?? $jabatan->kode_jabatan }}
                    </span>
                    <span class="text-slate-300">&bull;</span>
                </span>
                <span>Satker: <strong class="text-slate-800">{{ $satkerNama }}</strong></span>
                <span class="text-slate-300">&bull;</span>
                <span>Kategori:
                    @if($jabatan->kategori === 'Struktural')
                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-blue-100 text-blue-800 border border-blue-200">Struktural</span>
                    @elseif($jabatan->kategori === 'Pelaksana')
                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-amber-100 text-amber-800 border border-amber-200">Pelaksana</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-purple-100 text-purple-800 border border-purple-200">Fungsional</span>
                    @endif
                </span>
                <span class="text-slate-300">&bull;</span>
                <span>Status Saat Ini:
                    @if($uraianTugas->status === 'lengkap')
                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-emerald-100 text-emerald-800 border border-emerald-200">Lengkap</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-amber-100 text-amber-800 border border-amber-200">Draft</span>
                    @endif
                </span>
            </div>
        </div>

        <div class="shrink-0">
            <a href="{{ route('anjab.index') }}" 
               class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 shadow-xs transition flex items-center space-x-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Daftar Analisis Jabatan</span>
            </a>
        </div>
    </div>

    <!-- FORM UTAMA DENGAN STEPPER / 4 TAB -->
    <form id="formUraianTugas" action="{{ route('uraian-tugas.update', $jabatan->id) }}" method="POST" @submit="isSubmitting = true">
        @csrf
        @method('PUT')

        <!-- TOKEN OPTIMISTIC LOCKING -->
        <input type="hidden" name="updated_at_check" value="{{ $updatedAtCheck }}">
        <input type="hidden" name="status" x-model="status">

        <!-- STEPPER / TAB NAVIGATION (7 LANGKAH) -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-2 shadow-xs mb-6">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-1.5">
                <!-- Tab 1 -->
                <button 
                    type="button" 
                    @click="activeTab = 1"
                    class="p-2 rounded-xl text-left transition flex items-center space-x-2 border"
                    :class="activeTab === 1 ? 'bg-badilag-50/70 border-badilag-600 text-badilag-900 shadow-xs font-bold' : 'bg-white border-transparent hover:bg-slate-50 text-slate-600'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0"
                          :class="activeTab === 1 ? 'bg-badilag-800 text-white' : 'bg-slate-100 text-slate-600'">
                        1
                    </span>
                    <div class="min-w-0">
                        <span class="block text-xs font-bold truncate">Info Jabatan</span>
                        <span class="block text-[9px] text-slate-400 font-normal truncate">Bagian 1 - 3</span>
                    </div>
                    @if($errors->hasAny(['kode_jabatan', 'jpt_utama', 'jpt_madya', 'jpt_pratama', 'administrator', 'pengawas', 'pelaksana', 'fungsional']))
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 ml-auto shrink-0" title="Ada isian error di tab ini"></span>
                    @endif
                </button>

                <!-- Tab 2 -->
                <button 
                    type="button" 
                    @click="activeTab = 2"
                    class="p-2 rounded-xl text-left transition flex items-center space-x-2 border"
                    :class="activeTab === 2 ? 'bg-badilag-50/70 border-badilag-600 text-badilag-900 shadow-xs font-bold' : 'bg-white border-transparent hover:bg-slate-50 text-slate-600'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0"
                          :class="activeTab === 2 ? 'bg-badilag-800 text-white' : 'bg-slate-100 text-slate-600'">
                        2
                    </span>
                    <div class="min-w-0">
                        <span class="block text-xs font-bold truncate">Kualifikasi</span>
                        <span class="block text-[9px] text-slate-400 font-normal truncate">Bagian 4 - 5</span>
                    </div>
                    @if($errors->hasAny(['ikhtisar', 'pendidikan_formal', 'pendidikan_pelatihan', 'pendidikan_pelatihan.*', 'pengalaman_kerja', 'pengalaman_kerja.*']))
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 ml-auto shrink-0" title="Ada isian error di tab ini"></span>
                    @endif
                </button>

                <!-- Tab 3: Tugas Pokok, Hasil Kerja, Bahan & Alat (Bagian 6 - 9) -->
                <button 
                    type="button" 
                    @click="activeTab = 3"
                    class="p-2 rounded-xl text-left transition flex items-center space-x-2 border"
                    :class="activeTab === 3 ? 'bg-badilag-50/70 border-badilag-600 text-badilag-900 shadow-xs font-bold' : 'bg-white border-transparent hover:bg-slate-50 text-slate-600'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0"
                          :class="activeTab === 3 ? 'bg-badilag-800 text-white' : 'bg-slate-100 text-slate-600'">
                        3
                    </span>
                    <div class="min-w-0">
                        <span class="block text-xs font-bold truncate">Tugas, Hasil &amp; Alat</span>
                        <span class="block text-[9px] text-slate-400 font-normal truncate">Bagian 6 - 9</span>
                    </div>
                    @if($errors->hasAny(['tugas', 'tugas.*', 'tugas_client_key', 'tugas_client_key.*', 'satuan_hasil', 'satuan_hasil.*', 'jumlah_hasil', 'jumlah_hasil.*', 'waktu_jam', 'waktu_jam.*', 'waktu_efektif', 'hasil_kerja_text', 'hasil_kerja_text.*', 'satuan_hasil_kerja', 'satuan_hasil_kerja.*', 'bahan', 'bahan.*', 'perangkat', 'perangkat.*']))
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 ml-auto shrink-0" title="Ada isian error di tab ini"></span>
                    @endif
                </button>

                <!-- Tab 4 -->
                <button 
                    type="button" 
                    @click="activeTab = 4"
                    class="p-2 rounded-xl text-left transition flex items-center space-x-2 border"
                    :class="activeTab === 4 ? 'bg-badilag-50/70 border-badilag-600 text-badilag-900 shadow-xs font-bold' : 'bg-white border-transparent hover:bg-slate-50 text-slate-600'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0"
                          :class="activeTab === 4 ? 'bg-badilag-800 text-white' : 'bg-slate-100 text-slate-600'">
                        4
                    </span>
                    <div class="min-w-0">
                        <span class="block text-xs font-bold truncate">Tanggung Jawab</span>
                        <span class="block text-[9px] text-slate-400 font-normal truncate">Bagian 10 - 11</span>
                    </div>
                    @if($errors->hasAny(['tanggung_jawab', 'tanggung_jawab.*', 'wewenang', 'wewenang.*']))
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 ml-auto shrink-0" title="Ada isian error di tab ini"></span>
                    @endif
                </button>

                <!-- Tab 5 -->
                <button 
                    type="button" 
                    @click="activeTab = 5"
                    class="p-2 rounded-xl text-left transition flex items-center space-x-2 border"
                    :class="activeTab === 5 ? 'bg-badilag-50/70 border-badilag-600 text-badilag-900 shadow-xs font-bold' : 'bg-white border-transparent hover:bg-slate-50 text-slate-600'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0"
                          :class="activeTab === 5 ? 'bg-badilag-800 text-white' : 'bg-slate-100 text-slate-600'">
                        5
                    </span>
                    <div class="min-w-0">
                        <span class="block text-xs font-bold truncate">Korelasi &amp; Lingk.</span>
                        <span class="block text-[9px] text-slate-400 font-normal truncate">Bagian 12 - 14</span>
                    </div>
                    @if($errors->hasAny(['korelasi_jabatan', 'korelasi_json', 'lingkungan_kerja', 'lingkungan_json', 'risiko_bahaya', 'risiko_json']))
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 ml-auto shrink-0" title="Ada isian error di tab ini"></span>
                    @endif
                </button>

                <!-- Tab 6 -->
                <button 
                    type="button" 
                    @click="activeTab = 6"
                    class="p-2 rounded-xl text-left transition flex items-center space-x-2 border"
                    :class="activeTab === 6 ? 'bg-badilag-50/70 border-badilag-600 text-badilag-900 shadow-xs font-bold' : 'bg-white border-transparent hover:bg-slate-50 text-slate-600'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0"
                          :class="activeTab === 6 ? 'bg-badilag-800 text-white' : 'bg-slate-100 text-slate-600'">
                        6
                    </span>
                    <div class="min-w-0">
                        <span class="block text-xs font-bold truncate">Syarat Jabatan</span>
                        <span class="block text-[9px] text-slate-400 font-normal truncate">Bagian 15</span>
                    </div>
                    @if($errors->hasAny(['syarat_json', 'keterampilan_kerja', 'bakat_kerja', 'temperamen_kerja', 'minat_kerja', 'upaya_fisik', 'kondisi_fisik', 'fungsi_data', 'fungsi_orang']))
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 ml-auto shrink-0" title="Ada isian error di tab ini"></span>
                    @endif
                </button>

                <!-- Tab 7 -->
                <button 
                    type="button" 
                    @click="activeTab = 7"
                    class="p-2 rounded-xl text-left transition flex items-center space-x-2 border"
                    :class="activeTab === 7 ? 'bg-badilag-50/70 border-badilag-600 text-badilag-900 shadow-xs font-bold' : 'bg-white border-transparent hover:bg-slate-50 text-slate-600'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0"
                          :class="activeTab === 7 ? 'bg-badilag-800 text-white' : 'bg-slate-100 text-slate-600'">
                        7
                    </span>
                    <div class="min-w-0">
                        <span class="block text-xs font-bold truncate">Prestasi &amp; Penutup</span>
                        <span class="block text-[9px] text-slate-400 font-normal truncate">Bagian 16 - 17</span>
                    </div>
                    @if($errors->hasAny(['prestasi_kerja', 'kelas_jabatan', 'penutup_tempat', 'penutup_bulan_tahun', 'penandatangan_jabatan', 'penandatangan_nama', 'penandatangan_nip']))
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 ml-auto shrink-0" title="Ada isian error di tab ini"></span>
                    @endif
                </button>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 1: INFORMASI JABATAN (BAGIAN 1 - 3)                   -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 1" class="space-y-6">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-6">
                
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>Bagian 1: Nama Jabatan</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 mb-3">
                        Nama jabatan diambil otomatis dari master data dan bersifat tetap.
                    </p>
                    <input 
                        type="text" 
                        value="{{ $jabatan->nama_jabatan }}" 
                        disabled 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold cursor-not-allowed">
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>Bagian 2: Kode Jabatan</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 mb-3">
                        Kode jabatan resmi sesuai tata naskah (contoh: DJA.1.01). Kosongkan jika belum memiliki kode resmi.
                    </p>
                    <input 
                        type="text" 
                        name="kode_jabatan" 
                        x-model="kodeJabatan"
                        @input="markDirty()"
                        placeholder="Contoh: DJA.1.01 (atau kosongkan)"
                        class="w-full sm:w-80 px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                </div>

                <div class="pt-4 border-t border-slate-100 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                                <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                                <span>Bagian 3: Unit Kerja (Hierarki Organisasi)</span>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Susunan hierarki organisasi jabatan (a s/d g) dari pimpinan tertinggi hingga tingkatan jabatan.
                            </p>
                        </div>

                        <!-- Tombol Isi Ulang dari Struktur Organisasi -->
                        <button 
                            type="button" 
                            @click="confirmHierarkiReset()"
                            class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 shadow-xs transition flex items-center space-x-2 shrink-0 self-start sm:self-auto">
                            <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Isi Ulang dari Struktur Organisasi</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                        <!-- a. JPT Utama -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                a. JPT Utama
                            </label>
                            <input 
                                type="text" 
                                name="jpt_utama" 
                                x-model="hierarki.jpt_utama" 
                                @input="markDirty()"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                        </div>

                        <!-- b. JPT Madya -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                b. JPT Madya
                            </label>
                            <input 
                                type="text" 
                                name="jpt_madya" 
                                x-model="hierarki.jpt_madya" 
                                @input="markDirty()"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                        </div>

                        <!-- c. JPT Pratama -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                c. JPT Pratama (Pimpinan Divisi)
                            </label>
                            <input 
                                type="text" 
                                name="jpt_pratama" 
                                x-model="hierarki.jpt_pratama" 
                                @input="markDirty()"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                        </div>

                        <!-- d. Administrator -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                d. Administrator (Kepala Bagian / Subdit)
                            </label>
                            <input 
                                type="text" 
                                name="administrator" 
                                x-model="hierarki.administrator" 
                                @input="markDirty()"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                        </div>

                        <!-- e. Pengawas -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                e. Pengawas (Kepala Seksi / Kasubbag)
                            </label>
                            <input 
                                type="text" 
                                name="pengawas" 
                                x-model="hierarki.pengawas" 
                                @input="markDirty()"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                        </div>

                        <!-- f. Pelaksana -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                f. Pelaksana
                            </label>
                            <input 
                                type="text" 
                                name="pelaksana" 
                                x-model="hierarki.pelaksana" 
                                @input="markDirty()"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                        </div>

                        <!-- g. Jabatan Fungsional -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                g. Jabatan Fungsional
                            </label>
                            <input 
                                type="text" 
                                name="fungsional" 
                                x-model="hierarki.fungsional" 
                                @input="markDirty()"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 2: IKHTISAR & KUALIFIKASI (BAGIAN 4 - 5)              -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 2" class="space-y-6">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-6">
                
                <!-- Bagian 4: Ikhtisar Jabatan -->
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>Bagian 4: Ikhtisar Jabatan</span>
                        <span class="text-rose-500 font-normal text-xs">* (Wajib simpan Lengkap)</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 mb-3">
                        Uraian singkat mengenai tugas pokok, tujuan, dan lingkup tanggung jawab jabatan secara keseluruhan.
                    </p>
                    <textarea 
                        name="ikhtisar" 
                        x-model="ikhtisar" 
                        x-init="$nextTick(() => autoResize($el))"
                        x-effect="ikhtisar; $nextTick(() => autoResize($el))"
                        @input="markDirty(); autoResize($el)"
                        rows="3" 
                        placeholder="Tuliskan ikhtisar jabatan secara komprehensif, contoh: Melaksanakan pengelolaan dan pembinaan administrasi kepegawaian di lingkungan Ditjen Badilag sesuai dengan peraturan perundang-undangan..."
                        style="field-sizing: content;"
                        class="auto-grow-textarea w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white leading-relaxed resize-none overflow-hidden min-h-[46px]"></textarea>
                </div>

                <!-- Bagian 5a: Pendidikan Formal -->
                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>Bagian 5a: Kualifikasi Pendidikan Formal</span>
                        <span class="text-rose-500 font-normal text-xs">* (Wajib simpan Lengkap)</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5 mb-3">
                        Jenjang dan jurusan pendidikan formal yang dipersyaratkan.
                    </p>
                    <textarea 
                        name="pendidikan_formal" 
                        x-model="pendidikanFormal" 
                        x-init="$nextTick(() => autoResize($el))"
                        x-effect="pendidikanFormal; $nextTick(() => autoResize($el))"
                        @input="markDirty(); autoResize($el)"
                        rows="2" 
                        placeholder="Contoh: S-1 (Strata Satu) / D-4 (Diploma Empat) bidang Hukum / Administrasi Negara / Manajemen atau bidang lain yang relevan dengan tugas jabatan"
                        style="field-sizing: content;"
                        class="auto-grow-textarea w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white leading-relaxed resize-none overflow-hidden min-h-[42px]"></textarea>
                </div>

                <!-- Bagian 5b: Pendidikan dan Pelatihan (Diklat) -->
                <div class="pt-4 border-t border-slate-100 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                                <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                                <span>Bagian 5b: Pendidikan &amp; Pelatihan (Diklat)</span>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Diklat penjenjangan, manajerial, maupun teknis substantif yang relevan.
                            </p>
                        </div>
                        <button 
                            type="button" 
                            @click="addDiklat()" 
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 shadow-xs transition flex items-center space-x-1 shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span>Tambah Diklat</span>
                        </button>
                    </div>

                    <div class="space-y-2 pt-1">
                        <template x-for="(diklat, index) in diklatList" :key="'diklat-' + index">
                            <div class="flex items-center space-x-2">
                                <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-600 text-xs font-mono font-bold flex items-center justify-center shrink-0">
                                    <span x-text="index + 1"></span>
                                </span>
                                <input 
                                    type="text" 
                                    name="pendidikan_pelatihan[]" 
                                    x-model="diklatList[index]"
                                    @input="markDirty()"
                                    placeholder="Contoh: Diklat Fungsional Tingkat Pertama / Diklat Teknis Tata Naskah Dinas"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                                <button 
                                    type="button" 
                                    @click="removeDiklat(index)" 
                                    class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition shrink-0"
                                    title="Hapus baris diklat">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Bagian 5c: Pengalaman Kerja -->
                <div class="pt-4 border-t border-slate-100 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                                <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                                <span>Bagian 5c: Pengalaman Kerja</span>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pengalaman bidang tugas yang dipersyaratkan untuk menduduki jabatan ini.
                            </p>
                        </div>
                        <button 
                            type="button" 
                            @click="addPengalaman()" 
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 shadow-xs transition flex items-center space-x-1 shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span>Tambah Pengalaman</span>
                        </button>
                    </div>

                    <div class="space-y-2 pt-1">
                        <template x-for="(pengalaman, index) in pengalamanList" :key="'pengalaman-' + index">
                            <div class="flex items-center space-x-2">
                                <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-600 text-xs font-mono font-bold flex items-center justify-center shrink-0">
                                    <span x-text="index + 1"></span>
                                </span>
                                <input 
                                    type="text" 
                                    name="pengalaman_kerja[]" 
                                    x-model="pengalamanList[index]"
                                    @input="markDirty()"
                                    placeholder="Contoh: Memiliki pengalaman minimal 2 tahun di bidang administrasi peradilan / kepegawaian"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                                <button 
                                    type="button" 
                                    @click="removePengalaman(index)" 
                                    class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition shrink-0"
                                    title="Hapus baris pengalaman">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 3: TUGAS POKOK, HASIL KERJA, BAHAN & ALAT (BAGIAN 6 - 9) -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 3" class="space-y-6">
            <!-- BAGIAN 6: BUTIR URAIAN TUGAS POKOK -->
            <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/90 shadow-xs space-y-4">
                
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                            <span>Bagian 6: Butir Uraian Tugas Pokok</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Rincian butir uraian tugas pokok dan satuan hasil kerja jabatan sesuai pedoman analisis jabatan.
                        </p>
                    </div>

                    <!-- Parameter Waktu Efektif Dokumen (Disimpan sebagai default untuk modul ABK) -->
                    <input type="hidden" name="waktu_efektif" :value="waktuEfektif || 1200">
                </div>

                <!-- Datalist Satuan Hasil -->
                <datalist id="satuan_options">
                    <option value="Dokumen"></option>
                    <option value="Laporan"></option>
                    <option value="Kegiatan"></option>
                    <option value="Berkas"></option>
                    <option value="Sertifikat"></option>
                    <option value="Surat"></option>
                    <option value="Paket"></option>
                </datalist>

                <!-- TABEL BUTIR URAIAN TUGAS POKOK & SATUAN HASIL -->
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-3 text-center w-12">No</th>
                                <th class="py-3 px-4">Uraian Tugas Pokok</th>
                                <th class="py-3 px-4 w-48 sm:w-60">Satuan Hasil</th>
                                <th class="py-3 px-3 text-center w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 bg-white">
                            <template x-for="(item, index) in tugasList" :key="index">
                                <tr class="hover:bg-slate-50/70 transition">
                                    <!-- No Urut Kontinu 1..N -->
                                    <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-400 align-top pt-3.5">
                                        <span x-text="index + 1"></span>
                                        <input type="hidden" name="tugas_id[]" :value="item.id">
                                        <input type="hidden" name="tugas_client_key[]" :value="item.client_key">
                                        <!-- Nilai Beban Kerja Disimpan agar tidak tereset dari input ABK -->
                                        <input type="hidden" name="jumlah_hasil[]" :value="item.jumlah_hasil || 0">
                                        <input type="hidden" name="waktu_jam[]" :value="item.waktu_jam || 0">
                                    </td>

                                    <!-- Uraian Tugas Pokok -->
                                    <td class="py-2.5 px-4 align-top">
                                        <input type="hidden" name="kelompok[]" :value="item.kelompok || ''">
                                        <!-- Textarea Uraian Tugas -->
                                        <textarea 
                                            name="tugas[]" 
                                            x-model="item.uraian"
                                            x-init="$nextTick(() => autoResize($el))"
                                            x-effect="item.uraian; $nextTick(() => autoResize($el))"
                                            @input="markDirty(); autoResize($el)"
                                            rows="1" 
                                            placeholder="Tuliskan butir rincian tugas pokok secara lengkap..."
                                            style="field-sizing: content;"
                                            class="auto-grow-textarea w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none leading-relaxed bg-white overflow-hidden resize-none min-h-[38px]"></textarea>
                                    </td>

                                    <!-- Satuan Hasil -->
                                    <td class="py-2.5 px-4 align-top pt-2.5">
                                        <input 
                                            type="text" 
                                            name="satuan_hasil[]" 
                                            x-model="item.satuan_hasil"
                                            @input="markDirty()"
                                            list="satuan_options"
                                            placeholder="Dokumen"
                                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs focus:ring-1 focus:ring-badilag-600 focus:outline-none bg-white">
                                    </td>

                                    <!-- Aksi: Naik, Turun, Hapus -->
                                    <td class="py-2.5 px-3 text-center align-top pt-3">
                                        <div class="inline-flex items-center space-x-1">
                                            <!-- Tombol Naik -->
                                            <button 
                                                type="button" 
                                                @click="moveTugasUp(index)"
                                                :disabled="index === 0"
                                                :class="index === 0 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                                class="p-1 rounded transition" 
                                                title="Pindahkan ke atas">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                            </button>

                                            <!-- Tombol Turun -->
                                            <button 
                                                type="button" 
                                                @click="moveTugasDown(index)"
                                                :disabled="index === tugasList.length - 1"
                                                :class="index === tugasList.length - 1 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                                class="p-1 rounded transition" 
                                                title="Pindahkan ke bawah">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                            </button>

                                            <!-- Tombol Hapus Baris -->
                                            <button 
                                                type="button" 
                                                @click="removeTugas(index)"
                                                class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" 
                                                title="Hapus butir tugas ini">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Informasi Khusus ABK -->
                <div class="p-3 bg-blue-50/80 border border-blue-200/90 rounded-xl text-blue-900 text-xs flex items-center space-x-2.5">
                    <svg class="w-5 h-5 text-blue-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>
                        <strong>Informasi Analisis Beban Kerja:</strong> Input <em>Jumlah Hasil (Volume)</em>, <em>Waktu Penyelesaian (Jam)</em>, <em>Waktu Efektif</em>, dan perhitungan <em>Kebutuhan Pegawai</em> dikelola secara terpusat pada menu <a href="{{ route('abk.index') }}" class="font-bold underline hover:text-blue-700">Analisis Beban Kerja (ABK)</a>.
                    </span>
                </div>

                <!-- Tombol Tambah Butir Tugas -->
                <div class="pt-2">
                    <button 
                        type="button" 
                        @click="addTugas()" 
                        class="w-full py-2.5 rounded-xl border-2 border-dashed border-slate-300 hover:border-badilag-600 hover:bg-badilag-50 text-slate-600 hover:text-badilag-800 text-xs font-bold transition flex items-center justify-center space-x-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Butir Tugas Pokok Berikutnya</span>
                    </button>
                </div>

            </div>

            <!-- BAGIAN 7: HASIL KERJA -->
            <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/90 shadow-xs space-y-4">
                
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                            <span>Bagian 7: Hasil Kerja</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Daftar deskripsi output nyata hasil kerja jabatan beserta satuannya.
                        </p>
                    </div>

                    <button 
                        type="button" 
                        @click="addHasilKerja()" 
                        class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 shadow-xs transition flex items-center space-x-1 shrink-0 self-start sm:self-auto">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Hasil Kerja</span>
                    </button>
                </div>

                <!-- TABEL DINAMIS HASIL KERJA -->
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs min-w-[600px]">
                        <thead class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-3 text-center w-12">No</th>
                                <th class="py-3 px-4">Hasil Kerja (Output Deskriptif)</th>
                                <th class="py-3 px-4 w-48">Satuan Hasil</th>
                                <th class="py-3 px-3 text-center w-20">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 bg-white">
                            <template x-for="(hk, hkIdx) in hasilKerjaList" :key="hkIdx">
                                <tr class="hover:bg-slate-50/70 transition">
                                    <!-- No -->
                                    <td class="py-3 px-3 text-center font-mono font-bold text-slate-400 align-top pt-4">
                                        <span x-text="hkIdx + 1"></span>
                                        <input type="hidden" name="hasil_kerja_id[]" :value="hk.id">
                                    </td>

                                    <!-- Deskripsi Hasil Kerja -->
                                    <td class="py-3 px-4 align-top">
                                        <textarea 
                                            name="hasil_kerja_text[]" 
                                            x-model="hk.hasil_kerja"
                                            x-init="$nextTick(() => autoResize($el))"
                                            x-effect="hk.hasil_kerja; $nextTick(() => autoResize($el))"
                                            @input="markDirty(); autoResize($el)"
                                            rows="1"
                                            placeholder="Contoh: Laporan dan daftar seleksi arsip inaktif yang akan musnah"
                                            style="field-sizing: content;"
                                            class="auto-grow-textarea w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white resize-none overflow-hidden leading-relaxed min-h-[38px]"></textarea>
                                    </td>

                                    <!-- Satuan Hasil -->
                                    <td class="py-3 px-4 align-top">
                                        <input 
                                            type="text" 
                                            name="satuan_hasil_kerja[]" 
                                            x-model="hk.satuan_hasil"
                                            @input="markDirty()"
                                            list="satuan_options"
                                            placeholder="Dokumen / Laporan"
                                            class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                                    </td>

                                    <!-- Aksi Hapus -->
                                    <td class="py-3 px-3 text-center align-top pt-3">
                                        <button 
                                            type="button" 
                                            @click="removeHasilKerja(hkIdx)" 
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition"
                                            title="Hapus baris hasil kerja">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Tombol Tambah Baris Bawah -->
                <div class="pt-2">
                    <button 
                        type="button" 
                        @click="addHasilKerja()" 
                        class="w-full py-2.5 rounded-xl border-2 border-dashed border-slate-300 hover:border-badilag-600 hover:bg-badilag-50 text-slate-600 hover:text-badilag-800 text-xs font-bold transition flex items-center justify-center space-x-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Butir Hasil Kerja Berikutnya</span>
                    </button>
                </div>

            </div>

            <!-- BAGIAN 8: BAHAN KERJA -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                            <span>Bagian 8: Bahan Kerja</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Bahan yang digunakan dalam pelaksanaan tugas jabatan (dokumen, data, disposisi, dsb).
                        </p>
                    </div>
                </div>

                <!-- Tabel Dinamis Bahan Kerja -->
                <div class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3 w-12 text-center">NO</th>
                                <th class="py-2.5 px-3 min-w-[220px]">BAHAN KERJA</th>
                                <th class="py-2.5 px-3 min-w-[280px]">PENGGUNAAN DALAM TUGAS</th>
                                <th class="py-2.5 px-2 w-24 text-center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(item, index) in bahanList" :key="index">
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-2.5 px-3 text-center font-mono text-slate-500 font-bold align-top pt-3" x-text="index + 1"></td>
                                    
                                    <!-- Input Nama Bahan Kerja (Ketik Manual - Auto Fit) -->
                                    <td class="py-2.5 px-3 align-top pt-2.5">
                                        <textarea 
                                            x-model="item.nama"
                                            x-init="$nextTick(() => autoResize($el))"
                                            x-effect="item.nama; $nextTick(() => autoResize($el))"
                                            @input="markDirty(); autoResize($el)"
                                            @keydown.enter.prevent=""
                                            rows="1"
                                            placeholder="Contoh: Data statistik terkait"
                                            style="field-sizing: content;"
                                            class="auto-grow-textarea w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white resize-none overflow-hidden leading-relaxed min-h-[38px]"></textarea>
                                    </td>

                                    <!-- Penggunaan dalam Tugas (Ketik Manual - Bahan Kerja) -->
                                    <td class="py-2.5 px-3 align-top pt-2.5">
                                        <textarea 
                                            x-model="item.penggunaan"
                                            x-init="$nextTick(() => autoResize($el))"
                                            x-effect="item.penggunaan; $nextTick(() => autoResize($el))"
                                            @input="markDirty(); autoResize($el)"
                                            rows="1"
                                            placeholder="Ketik manual penggunaan dalam tugas (contoh: Sebagai bahan penyusunan laporan, dasar pelaksanaan tugas kedinasan...)"
                                            style="field-sizing: content;"
                                            class="auto-grow-textarea w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white resize-none overflow-hidden leading-relaxed min-h-[38px]"></textarea>
                                    </td>

                                    <!-- Tombol Aksi: Naik, Turun, Hapus -->
                                    <td class="py-2.5 px-2 text-center align-top pt-2.5">
                                        <div class="inline-flex items-center space-x-1">
                                            <button 
                                                type="button" 
                                                @click="moveBahanUp(index)"
                                                :disabled="index === 0"
                                                :class="index === 0 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                                class="p-1 rounded transition" 
                                                title="Pindahkan ke atas">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                            <button 
                                                type="button" 
                                                @click="moveBahanDown(index)"
                                                :disabled="index === bahanList.length - 1"
                                                :class="index === bahanList.length - 1 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                                class="p-1 rounded transition" 
                                                title="Pindahkan ke bawah">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <button 
                                                type="button" 
                                                @click="removeBahan(index)"
                                                class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" 
                                                title="Hapus baris bahan kerja ini">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="pt-1">
                    <button 
                        type="button" 
                        @click="addBahan()" 
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center space-x-1.5 border border-slate-300">
                        <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Butir Bahan Kerja</span>
                    </button>
                </div>
            </div>

            <!-- BAGIAN 9: PERANGKAT KERJA -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                            <span>Bagian 9: Perangkat Kerja</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Alat, sarana kerja, peraturan, atau pedoman yang digunakan dalam pelaksanaan tugas jabatan.
                        </p>
                    </div>
                </div>

                <!-- Tabel Dinamis Perangkat Kerja -->
                <div class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3 w-12 text-center">NO</th>
                                <th class="py-2.5 px-3 min-w-[220px]">PERANGKAT KERJA</th>
                                <th class="py-2.5 px-3 min-w-[280px]">PENGGUNAAN DALAM TUGAS</th>
                                <th class="py-2.5 px-2 w-24 text-center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(item, index) in perangkatList" :key="index">
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-2.5 px-3 text-center font-mono text-slate-500 font-bold align-top pt-3" x-text="index + 1"></td>
                                    
                                    <!-- Input Nama Perangkat Kerja (Ketik Manual - Auto Fit) -->
                                    <td class="py-2.5 px-3 align-top pt-2.5">
                                        <textarea 
                                            x-model="item.nama"
                                            x-init="$nextTick(() => autoResize($el))"
                                            x-effect="item.nama; $nextTick(() => autoResize($el))"
                                            @input="markDirty(); autoResize($el)"
                                            @keydown.enter.prevent=""
                                            rows="1"
                                            placeholder="Contoh: SOP serta Peraturan yang berlaku"
                                            style="field-sizing: content;"
                                            class="auto-grow-textarea w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white resize-none overflow-hidden leading-relaxed min-h-[38px]"></textarea>
                                    </td>

                                    <!-- Penggunaan dalam Tugas (Ketik Manual - Perangkat Kerja) -->
                                    <td class="py-2.5 px-3 align-top pt-2.5">
                                        <textarea 
                                            x-model="item.penggunaan"
                                            x-init="$nextTick(() => autoResize($el))"
                                            x-effect="item.penggunaan; $nextTick(() => autoResize($el))"
                                            @input="markDirty(); autoResize($el)"
                                            rows="1"
                                            placeholder="Ketik manual penggunaan dalam tugas (contoh: Digunakan dalam pelaksanaan tugas kedinasan sehari-hari, sarana pengolahan data...)"
                                            style="field-sizing: content;"
                                            class="auto-grow-textarea w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white resize-none overflow-hidden leading-relaxed min-h-[38px]"></textarea>
                                    </td>

                                    <!-- Tombol Aksi: Naik, Turun, Hapus -->
                                    <td class="py-2.5 px-2 text-center align-top pt-2.5">
                                        <div class="inline-flex items-center space-x-1">
                                            <button 
                                                type="button" 
                                                @click="movePerangkatUp(index)"
                                                :disabled="index === 0"
                                                :class="index === 0 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                                class="p-1 rounded transition" 
                                                title="Pindahkan ke atas">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                            <button 
                                                type="button" 
                                                @click="movePerangkatDown(index)"
                                                :disabled="index === perangkatList.length - 1"
                                                :class="index === perangkatList.length - 1 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                                class="p-1 rounded transition" 
                                                title="Pindahkan ke bawah">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <button 
                                                type="button" 
                                                @click="removePerangkat(index)"
                                                class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" 
                                                title="Hapus baris perangkat kerja ini">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="pt-1">
                    <button 
                        type="button" 
                        @click="addPerangkat()" 
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center space-x-1.5 border border-slate-300">
                        <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Butir Perangkat Kerja</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 4: TANGGUNG JAWAB & WEWENANG (BAGIAN 10 - 11)          -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 4" class="space-y-6">
            <!-- BAGIAN 10: TANGGUNG JAWAB -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                            <span>Bagian 10: Tanggung Jawab</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Daftar tanggung jawab yang melekat pada jabatan (satu butir per baris).
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    <template x-for="(item, index) in tanggungJawabList" :key="index">
                        <div class="flex items-start space-x-2.5 p-2 rounded-xl border border-slate-200 bg-slate-50/30">
                            <span class="w-7 h-7 rounded-lg bg-badilag-50 text-badilag-900 font-mono text-xs font-bold flex items-center justify-center shrink-0 mt-0.5" x-text="index + 1"></span>
                            <div class="flex-1">
                                <textarea 
                                    x-model="tanggungJawabList[index]"
                                    x-init="$nextTick(() => autoResize($el))"
                                    x-effect="tanggungJawabList[index]; $nextTick(() => autoResize($el))"
                                    @input="markDirty(); autoResize($el)"
                                    rows="1" 
                                    placeholder="Contoh: Keakuratan data dan informasi SDM aparatur yang diolah."
                                    style="field-sizing: content;"
                                    class="auto-grow-textarea w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none leading-relaxed bg-white resize-none overflow-hidden min-h-[38px]"></textarea>
                            </div>
                            <div class="flex flex-col space-y-1 shrink-0 pt-0.5">
                                <button 
                                    type="button" 
                                    @click="moveTanggungJawabUp(index)"
                                    :disabled="index === 0"
                                    :class="index === 0 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                    class="p-1 rounded transition" 
                                    title="Pindahkan ke atas">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                </button>
                                <button 
                                    type="button" 
                                    @click="moveTanggungJawabDown(index)"
                                    :disabled="index === tanggungJawabList.length - 1"
                                    :class="index === tanggungJawabList.length - 1 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                    class="p-1 rounded transition" 
                                    title="Pindahkan ke bawah">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <button 
                                    type="button" 
                                    @click="removeTanggungJawab(index)"
                                    class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" 
                                    title="Hapus butir tanggung jawab ini">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="pt-1">
                    <button 
                        type="button" 
                        @click="addTanggungJawab()" 
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center space-x-1.5 border border-slate-300">
                        <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Butir Tanggung Jawab</span>
                    </button>
                </div>
            </div>

            <!-- BAGIAN 11: WEWENANG -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                            <span>Bagian 11: Wewenang</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Daftar kewenangan yang dimiliki pemangku jabatan dalam menjalankan tugasnya.
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    <template x-for="(item, index) in wewenangList" :key="index">
                        <div class="flex items-start space-x-2.5 p-2 rounded-xl border border-slate-200 bg-slate-50/30">
                            <span class="w-7 h-7 rounded-lg bg-badilag-50 text-badilag-900 font-mono text-xs font-bold flex items-center justify-center shrink-0 mt-0.5" x-text="index + 1"></span>
                            <div class="flex-1">
                                <textarea 
                                    x-model="wewenangList[index]"
                                    x-init="$nextTick(() => autoResize($el))"
                                    x-effect="wewenangList[index]; $nextTick(() => autoResize($el))"
                                    @input="markDirty(); autoResize($el)"
                                    rows="1" 
                                    placeholder="Contoh: Melakukan verifikasi data kepegawaian."
                                    style="field-sizing: content;"
                                    class="auto-grow-textarea w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none leading-relaxed bg-white resize-none overflow-hidden min-h-[38px]"></textarea>
                            </div>
                            <div class="flex flex-col space-y-1 shrink-0 pt-0.5">
                                <button 
                                    type="button" 
                                    @click="moveWewenangUp(index)"
                                    :disabled="index === 0"
                                    :class="index === 0 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                    class="p-1 rounded transition" 
                                    title="Pindahkan ke atas">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                </button>
                                <button 
                                    type="button" 
                                    @click="moveWewenangDown(index)"
                                    :disabled="index === wewenangList.length - 1"
                                    :class="index === wewenangList.length - 1 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                    class="p-1 rounded transition" 
                                    title="Pindahkan ke bawah">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <button 
                                    type="button" 
                                    @click="removeWewenang(index)"
                                    class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" 
                                    title="Hapus butir wewenang ini">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="pt-1">
                    <button 
                        type="button" 
                        @click="addWewenang()" 
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center space-x-1.5 border border-slate-300">
                        <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Butir Wewenang</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 5: KORELASI, LINGKUNGAN & RISIKO (BAGIAN 12 - 14)    -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 5" class="space-y-6">

            <!-- HEADER TAB & TOMBOL TEMPLATE STANDAR -->
            <div class="bg-badilag-900 text-white rounded-2xl p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold flex items-center space-x-2">
                        <span>Bagian 12 - 14: Korelasi Jabatan, Lingkungan Kerja &amp; Risiko</span>
                    </h3>
                    <p class="text-xs text-badilag-200 mt-0.5">
                        Kelola hubungan kerja jabatan, kondisi lingkungan tempat kerja, serta potensi risiko bahaya.
                    </p>
                </div>
                <button 
                    type="button" 
                    @click="confirmTemplate(5)"
                    class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold border border-white/20 transition flex items-center space-x-1.5 self-start sm:self-auto shrink-0">
                    <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span>Isi dari Template Standar</span>
                </button>
            </div>

            <!-- BAGIAN 12: KORELASI JABATAN -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                            <span>Bagian 12: Korelasi Jabatan</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Hubungan kerja jabatan dengan jabatan lain (vertikal, horizontal, atau diagonal) dalam dan luar instansi (maks. 20 baris).
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold">
                                <th class="py-2.5 px-3 w-10 text-center">No</th>
                                <th class="py-2.5 px-3 w-1/4">Jabatan</th>
                                <th class="py-2.5 px-3 w-1/3">Unit Kerja / Instansi</th>
                                <th class="py-2.5 px-3">Dalam Hal (Hubungan Kerja)</th>
                                <th class="py-2.5 px-3 w-20 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(item, idx) in korelasiList" :key="idx">
                                <tr class="hover:bg-slate-50/50">
                                    <td class="py-2.5 px-3 text-center font-bold text-slate-500" x-text="idx + 1"></td>
                                    <td class="py-2 px-3">
                                        <input 
                                            type="text" 
                                            x-model="item.jabatan"
                                            @input="markDirty()"
                                            placeholder="Nama jabatan relasi..."
                                            class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                                    </td>
                                    <td class="py-2 px-3">
                                        <input 
                                            type="text" 
                                            x-model="item.unit_kerja"
                                            @input="markDirty()"
                                            placeholder="Unit kerja atau instansi..."
                                            class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                                    </td>
                                    <td class="py-2 px-3">
                                        <input 
                                            type="text" 
                                            x-model="item.dalam_hal"
                                            @input="markDirty()"
                                            placeholder="Contoh: Dalam rangka koordinasi pelaksanaan tugas..."
                                            class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                                    </td>
                                    <td class="py-2 px-3 text-center">
                                        <div class="flex items-center justify-center space-x-1">
                                            <button 
                                                type="button" 
                                                @click="moveKorelasiUp(idx)"
                                                :disabled="idx === 0"
                                                :class="idx === 0 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                                class="p-1 rounded transition" 
                                                title="Pindahkan ke atas">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                            <button 
                                                type="button" 
                                                @click="moveKorelasiDown(idx)"
                                                :disabled="idx === korelasiList.length - 1"
                                                :class="idx === korelasiList.length - 1 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                                class="p-1 rounded transition" 
                                                title="Pindahkan ke bawah">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <button 
                                                type="button" 
                                                @click="removeKorelasi(idx)"
                                                class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" 
                                                title="Hapus baris korelasi ini">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="korelasiList.length === 0">
                                <td colspan="5" class="py-4 text-center text-xs text-slate-400">
                                    Belum ada data korelasi jabatan. Klik tombol di bawah atau gunakan template standar.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="pt-1 flex items-center justify-between">
                    <button 
                        type="button" 
                        @click="addKorelasi()" 
                        :disabled="korelasiList.length >= 20"
                        :class="korelasiList.length >= 20 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-200'"
                        class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold transition flex items-center space-x-1.5 border border-slate-300">
                        <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Baris Korelasi</span>
                    </button>
                    <span class="text-[11px] text-slate-400" x-text="korelasiList.length + ' / 20 baris'"></span>
                </div>
            </div>

            <!-- BAGIAN 13: KONDISI LINGKUNGAN KERJA -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>Bagian 13: Kondisi Lingkungan Kerja</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Karakteristik tempat dan lingkungan fisik dalam melaksanakan tugas jabatan (9 aspek tetap a sampai i).
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold">
                                <th class="py-2.5 px-3 w-10 text-center">No</th>
                                <th class="py-2.5 px-3 w-56">Aspek Lingkungan Kerja</th>
                                <th class="py-2.5 px-3">Kondisi / Keadaan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($kamus['lingkungan_kerja'] as $k => $info)
                                <tr class="hover:bg-slate-50/50">
                                    <td class="py-2.5 px-3 text-center font-bold text-slate-500">{{ $info['huruf'] }}.</td>
                                    <td class="py-2.5 px-3 font-semibold text-slate-700">{{ $info['label'] }}</td>
                                    <td class="py-2 px-3">
                                        <input 
                                            type="text" 
                                            x-model="lingkunganData.{{ $k }}"
                                            @input="markDirty()"
                                            list="datalist_lingkungan_{{ $k }}"
                                            placeholder="Pilih atau ketik kondisi..."
                                            class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                                        <datalist id="datalist_lingkungan_{{ $k }}">
                                            @foreach($info['saran'] as $saran)
                                                <option value="{{ $saran }}"></option>
                                            @endforeach
                                        </datalist>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- BAGIAN 14: RISIKO BAHAYA -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                            <span>Bagian 14: Risiko Bahaya</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Risiko bahaya fisik maupun psikis yang timbul selama menjalankan tugas pekerjaan (maks. 20 baris).
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold">
                                <th class="py-2.5 px-3 w-10 text-center">No</th>
                                <th class="py-2.5 px-3 w-1/3">Nama Risiko Bahaya (Fisik / Mental)</th>
                                <th class="py-2.5 px-3">Penyebab Terjadinya Risiko</th>
                                <th class="py-2.5 px-3 w-20 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(item, idx) in risikoList" :key="idx">
                                <tr class="hover:bg-slate-50/50">
                                    <td class="py-2.5 px-3 text-center font-bold text-slate-500" x-text="idx + 1"></td>
                                    <td class="py-2 px-3">
                                        <input 
                                            type="text" 
                                            x-model="item.bahaya"
                                            @input="markDirty()"
                                            placeholder="Nama risiko bahaya..."
                                            class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                                    </td>
                                    <td class="py-2 px-3">
                                        <input 
                                            type="text" 
                                            x-model="item.penyebab"
                                            @input="markDirty()"
                                            placeholder="Penyebab timbulnya risiko..."
                                            class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                                    </td>
                                    <td class="py-2 px-3 text-center">
                                        <div class="flex items-center justify-center space-x-1">
                                            <button 
                                                type="button" 
                                                @click="moveRisikoUp(idx)"
                                                :disabled="idx === 0"
                                                :class="idx === 0 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                                class="p-1 rounded transition" 
                                                title="Pindahkan ke atas">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                            <button 
                                                type="button" 
                                                @click="moveRisikoDown(idx)"
                                                :disabled="idx === risikoList.length - 1"
                                                :class="idx === risikoList.length - 1 ? 'opacity-30 cursor-not-allowed' : 'hover:bg-slate-100 text-slate-600'"
                                                class="p-1 rounded transition" 
                                                title="Pindahkan ke bawah">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <button 
                                                type="button" 
                                                @click="removeRisiko(idx)"
                                                class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" 
                                                title="Hapus baris risiko ini">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="risikoList.length === 0">
                                <td colspan="4" class="py-4 text-center text-xs text-slate-400">
                                    Belum ada data risiko bahaya. Klik tombol di bawah atau gunakan template standar.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="pt-1 flex items-center justify-between">
                    <button 
                        type="button" 
                        @click="addRisiko()" 
                        :disabled="risikoList.length >= 20"
                        :class="risikoList.length >= 20 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-200'"
                        class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold transition flex items-center space-x-1.5 border border-slate-300">
                        <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Baris Risiko</span>
                    </button>
                    <span class="text-[11px] text-slate-400" x-text="risikoList.length + ' / 20 baris'"></span>
                </div>
            </div>

        </div>

        <!-- ======================================================== -->
        <!-- TAB 6: SYARAT JABATAN LAIN (BAGIAN 15 A - G)             -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 6" class="space-y-6">

            <!-- HEADER TAB & TOMBOL TEMPLATE STANDAR -->
            <div class="bg-badilag-900 text-white rounded-2xl p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold flex items-center space-x-2">
                        <span>Bagian 15: Syarat Jabatan Lain (Keterampilan, Bakat, Minat, dll)</span>
                    </h3>
                    <p class="text-xs text-badilag-200 mt-0.5">
                        Persyaratan kompetensi, temperamen, minat, upaya dan kondisi fisik, serta fungsi pekerjaan.
                    </p>
                </div>
                <button 
                    type="button" 
                    @click="confirmTemplate(6)"
                    class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold border border-white/20 transition flex items-center space-x-1.5 self-start sm:self-auto shrink-0">
                    <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span>Isi dari Template Standar</span>
                </button>
            </div>

            <!-- 15.a KETERAMPILAN KERJA -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-3">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                    <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                    <span>15.a Keterampilan Kerja</span>
                </h3>
                <p class="text-xs text-slate-500">
                    Keterampilan teknis, manajerial, atau keahlian spesifik yang dibutuhkan untuk menjalankan pekerjaan.
                </p>
                <textarea 
                    x-model="syaratData.keterampilan_kerja"
                    x-init="$nextTick(() => autoResize($el))"
                    x-effect="syaratData.keterampilan_kerja; $nextTick(() => autoResize($el))"
                    @input="markDirty(); autoResize($el)"
                    rows="2"
                    placeholder="Contoh: Menguasai teknik analisis data, mengoperasikan komputer dan aplikasi perkantoran, dll."
                    style="field-sizing: content;"
                    class="auto-grow-textarea w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none leading-relaxed bg-white resize-none overflow-hidden min-h-[46px]"></textarea>
            </div>

            <!-- 15.b BAKAT KERJA -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>15.b Bakat Kerja</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pilih satu atau beberapa kapasitas/potensi kemampuan belajar yang dipersyaratkan.
                    </p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($kamus['bakat_kerja'] as $code => $bakat)
                        <label class="flex items-start space-x-3 p-3.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition select-none"
                               :class="syaratData.bakat.includes('{{ $code }}') ? 'bg-badilag-50/50 border-badilag-500 shadow-2xs' : ''">
                            <input 
                                type="checkbox" 
                                value="{{ $code }}" 
                                x-model="syaratData.bakat"
                                @change="markDirty()"
                                class="mt-0.5 rounded text-badilag-800 focus:ring-badilag-500">
                            <div class="min-w-0">
                                <span class="font-bold text-xs text-slate-900">{{ $code }} &bull; {{ $bakat['nama'] }}</span>
                                <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">{{ $bakat['keterangan'] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- 15.c TEMPERAMEN KERJA -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>15.c Temperamen Kerja</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pilih kecocokan kemampuan penyesuaian diri terhadap situasi kerja yang relevan.
                    </p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($kamus['temperamen_kerja'] as $code => $temp)
                        <label class="flex items-start space-x-3 p-3.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition select-none"
                               :class="syaratData.temperamen.includes('{{ $code }}') ? 'bg-badilag-50/50 border-badilag-500 shadow-2xs' : ''">
                            <input 
                                type="checkbox" 
                                value="{{ $code }}" 
                                x-model="syaratData.temperamen"
                                @change="markDirty()"
                                class="mt-0.5 rounded text-badilag-800 focus:ring-badilag-500">
                            <div class="min-w-0">
                                <span class="font-bold text-xs text-slate-900">{{ $code }} &bull; {{ $temp['nama'] }}</span>
                                <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">{{ $temp['keterangan'] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- 15.d MINAT KERJA -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>15.d Minat Kerja</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kecenderungan minat terhadap lingkungan aktivitas pekerjaan sesuai formulir Anjab.
                    </p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($kamus['minat_kerja'] as $code => $minat)
                        <label class="flex items-start space-x-3 p-3.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition select-none"
                               :class="syaratData.minat.includes('{{ $code }}') ? 'bg-badilag-50/50 border-badilag-500 shadow-2xs' : ''">
                            <input 
                                type="checkbox" 
                                value="{{ $code }}" 
                                x-model="syaratData.minat"
                                @change="markDirty()"
                                class="mt-0.5 rounded text-badilag-800 focus:ring-badilag-500">
                            <div class="min-w-0">
                                <span class="font-bold text-xs text-slate-900">Kode {{ $code }}</span>
                                <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">{{ $minat['keterangan'] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- 15.e UPAYA FISIK -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-3">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                    <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                    <span>15.e Upaya Fisik</span>
                </h3>
                <p class="text-xs text-slate-500">
                    Aktivitas fisik dominan yang dilakukan (contoh: Duduk, Berdiri, Berjalan, Berbicara, Melihat berbagai warna, dll).
                </p>
                <textarea 
                    x-model="syaratData.upaya_fisik"
                    x-init="$nextTick(() => autoResize($el))"
                    x-effect="syaratData.upaya_fisik; $nextTick(() => autoResize($el))"
                    @input="markDirty(); autoResize($el)"
                    rows="2"
                    placeholder="Contoh: Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat..."
                    style="field-sizing: content;"
                    class="auto-grow-textarea w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none leading-relaxed bg-white resize-none overflow-hidden min-h-[46px]"></textarea>
            </div>

            <!-- 15.f KONDISI FISIK -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>15.f Kondisi Fisik</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Persyaratan jasmani atau kondisi fisik pemegang jabatan (6 komponen a sampai f).
                    </p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- a. Jenis Kelamin -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">a. Jenis Kelamin</label>
                        <input 
                            type="text" 
                            x-model="syaratData.kondisi_fisik.jenis_kelamin"
                            @input="markDirty()"
                            list="datalist_kf_jk"
                            placeholder="Contoh: laki-laki/perempuan"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                        <datalist id="datalist_kf_jk">
                            <option value="laki-laki/perempuan"></option>
                            <option value="Laki-laki"></option>
                            <option value="Perempuan"></option>
                        </datalist>
                    </div>

                    <!-- b. Umur -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">b. Umur</label>
                        <input 
                            type="text" 
                            x-model="syaratData.kondisi_fisik.umur"
                            @input="markDirty()"
                            placeholder="Contoh: tidak ada persyaratan khusus"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                    </div>

                    <!-- c. Tinggi Badan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">c. Tinggi Badan</label>
                        <input 
                            type="text" 
                            x-model="syaratData.kondisi_fisik.tinggi_badan"
                            @input="markDirty()"
                            placeholder="Contoh: tidak ada persyaratan khusus"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                    </div>

                    <!-- d. Berat Badan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">d. Berat Badan</label>
                        <input 
                            type="text" 
                            x-model="syaratData.kondisi_fisik.berat_badan"
                            @input="markDirty()"
                            placeholder="Contoh: tidak ada persyaratan khusus"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                    </div>

                    <!-- e. Postur Badan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">e. Postur Badan</label>
                        <input 
                            type="text" 
                            x-model="syaratData.kondisi_fisik.postur_badan"
                            @input="markDirty()"
                            placeholder="Contoh: tidak ada persyaratan khusus"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                    </div>

                    <!-- f. Penampilan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">f. Penampilan</label>
                        <input 
                            type="text" 
                            x-model="syaratData.kondisi_fisik.penampilan"
                            @input="markDirty()"
                            placeholder="Contoh: bersih dan rapi"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                    </div>
                </div>
            </div>

            <!-- 15.g FUNGSI PEKERJAAN -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-6">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>15.g Fungsi Pekerjaan</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Tingkat keterlibatan jabatan dengan data dan orang sesuai kamus jabatan.
                    </p>
                </div>

                <!-- Fungsi Data -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-slate-800 tracking-wide">Fungsi Terhadap Data:</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                        @foreach($kamus['fungsi_data'] as $code => $fData)
                            <label class="flex items-center space-x-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition select-none"
                                   :class="syaratData.fungsi_data.includes('{{ $code }}') ? 'bg-badilag-50/50 border-badilag-500 shadow-2xs' : ''">
                                <input 
                                    type="checkbox" 
                                    value="{{ $code }}" 
                                    x-model="syaratData.fungsi_data"
                                    @change="markDirty()"
                                    class="rounded text-badilag-800 focus:ring-badilag-500">
                                <span class="font-bold text-xs text-slate-800 font-mono">{{ $code }}</span>
                                <span class="text-xs text-slate-600 truncate">{{ $fData['keterangan'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Fungsi Orang -->
                <div class="space-y-3 pt-3 border-t border-slate-100">
                    <h4 class="text-xs font-bold text-slate-800 tracking-wide">Fungsi Terhadap Orang:</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                        @foreach($kamus['fungsi_orang'] as $code => $fOrang)
                            <label class="flex items-center space-x-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition select-none"
                                   :class="syaratData.fungsi_orang.includes('{{ $code }}') ? 'bg-badilag-50/50 border-badilag-500 shadow-2xs' : ''">
                                <input 
                                    type="checkbox" 
                                    value="{{ $code }}" 
                                    x-model="syaratData.fungsi_orang"
                                    @change="markDirty()"
                                    class="rounded text-badilag-800 focus:ring-badilag-500">
                                <span class="font-bold text-xs text-slate-800 font-mono">{{ $code }}</span>
                                <span class="text-xs text-slate-600 truncate">{{ $fOrang['keterangan'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

        </div>

        <!-- ======================================================== -->
        <!-- TAB 7: PRESTASI, KELAS & PENUTUP (BAGIAN 16 - 17 & PENUTUP) -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 7" class="space-y-6">

            <!-- HEADER TAB & TOMBOL TEMPLATE STANDAR -->
            <div class="bg-badilag-900 text-white rounded-2xl p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold flex items-center space-x-2">
                        <span>Bagian 16 - 17 &amp; Pengesahan (Penutup)</span>
                    </h3>
                    <p class="text-xs text-badilag-200 mt-0.5">
                        Target prestasi kerja, penetapan kelas jabatan, serta blok tanda tangan pengesahan dokumen.
                    </p>
                </div>
                <button 
                    type="button" 
                    @click="confirmTemplate(7)"
                    class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold border border-white/20 transition flex items-center space-x-1.5 self-start sm:self-auto shrink-0">
                    <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span>Isi dari Template Standar</span>
                </button>
            </div>

            <!-- BAGIAN 16: PRESTASI KERJA -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-3">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                    <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                    <span>Bagian 16: Prestasi Kerja yang Diharapkan</span>
                </h3>
                <p class="text-xs text-slate-500">
                    Predikat atau tolok ukur hasil kerja yang dipersyaratkan oleh instansi (default: "Baik/sangat baik.").
                </p>
                <input 
                    type="text" 
                    x-model="prestasiKerja"
                    @input="markDirty()"
                    placeholder="Contoh: Baik/sangat baik."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
            </div>

            <!-- BAGIAN 17: KELAS JABATAN -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-3">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                    <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                    <span>Bagian 17: Kelas Jabatan</span>
                </h3>
                <p class="text-xs text-slate-500">
                    Tingkatan kelas jabatan resmi (angka 1 sampai 30). Nilai 0 di master data diperlakukan sebagai belum diisi. Wajib diisi bila status dokumen disimpan sebagai <strong>Lengkap</strong>.
                </p>
                <div class="max-w-xs">
                    <input 
                        type="number" 
                        min="1" 
                        max="30"
                        x-model="kelasJabatan"
                        @input="markDirty()"
                        placeholder="Contoh: 7"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm font-bold focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                </div>
            </div>

            <!-- PENGESAHAN DOKUMEN (PENUTUP / TANDA TANGAN) -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-badilag-600"></span>
                        <span>Pengesahan Dokumen (Tanda Tangan)</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Informasi tempat, waktu penetapan, serta pejabat yang menetapkan dan menandatangani formulir analisis jabatan.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Tempat -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat Penetapan</label>
                        <input 
                            type="text" 
                            x-model="penutupData.tempat"
                            @input="markDirty()"
                            placeholder="Contoh: Jakarta"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                    </div>

                    <!-- Bulan & Tahun -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bulan &amp; Tahun Penetapan</label>
                        <input 
                            type="text" 
                            x-model="penutupData.bulan_tahun"
                            @input="markDirty()"
                            placeholder="Contoh: Januari 2026 atau 2026"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                    </div>

                    <!-- Jabatan Penandatangan -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan Pejabat Penandatangan</label>
                        <input 
                            type="text" 
                            x-model="penutupData.jabatan"
                            @input="markDirty()"
                            placeholder="Contoh: Sekretaris Mahkamah Syar'iyah / Pengadilan Agama ..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                    </div>

                    <!-- Nama Penandatangan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pejabat Penandatangan</label>
                        <input 
                            type="text" 
                            x-model="penutupData.nama"
                            @input="markDirty()"
                            placeholder="Contoh: Arief Hidayat"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                    </div>

                    <!-- NIP Penandatangan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIP Pejabat Penandatangan</label>
                        <input 
                            type="text" 
                            x-model="penutupData.nip"
                            @input="markDirty()"
                            placeholder="Contoh: 196503021990031002 (atau tanda hubung '-')"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                    </div>
                </div>
            </div>

        </div>

        <!-- ======================================================== -->
        <!-- FOOTER NAVIGASI STEPPER & AKSI SIMPAN                     -->
        <!-- ======================================================== -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            
            <!-- Tombol Navigasi Stepper -->
            <div class="flex items-center space-x-2">
                <button 
                    type="button" 
                    @click="activeTab = Math.max(1, activeTab - 1)" 
                    :disabled="activeTab === 1"
                    :class="activeTab === 1 ? 'opacity-40 cursor-not-allowed bg-slate-100 text-slate-400' : 'bg-slate-100 hover:bg-slate-200 text-slate-700'"
                    class="px-4 py-2.5 rounded-xl font-bold text-xs transition flex items-center space-x-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    <span>Sebelumnya</span>
                </button>

                <button 
                    type="button" 
                    @click="activeTab = Math.min(7, activeTab + 1)" 
                    :disabled="activeTab === 7"
                    :class="activeTab === 7 ? 'opacity-40 cursor-not-allowed bg-slate-100 text-slate-400' : 'bg-slate-100 hover:bg-slate-200 text-slate-700'"
                    class="px-4 py-2.5 rounded-xl font-bold text-xs transition flex items-center space-x-1.5">
                    <span>Berikutnya</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            <!-- Tombol Simpan Draft & Simpan Lengkap -->
            <div class="flex items-center space-x-2 self-end sm:self-auto">
                <!-- Simpan Draft -->
                <button 
                    type="button" 
                    @click="handleSave('draft')"
                    class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-xs transition flex items-center space-x-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                    <span>Simpan Draft</span>
                </button>

                <!-- Simpan Lengkap -->
                <button 
                    type="button" 
                    @click="handleSave('lengkap')"
                    class="px-6 py-2.5 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs shadow-md transition flex items-center space-x-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>Simpan Lengkap</span>
                </button>
            </div>

        </div>

        <!-- Input penanda batas form & fallback ringkas JSON -->
        <input type="hidden" name="form_end" value="1">
        <input type="hidden" name="bahan_json" :value="JSON.stringify(bahanList)">
        <input type="hidden" name="perangkat_json" :value="JSON.stringify(perangkatList)">
        <input type="hidden" name="tanggung_jawab_json" :value="JSON.stringify(tanggungJawabList.filter(x => x.trim() !== ''))">
        <input type="hidden" name="wewenang_json" :value="JSON.stringify(wewenangList.filter(x => x.trim() !== ''))">

        <!-- Input Tahap 3 (Bagian 12 - 17 & Penutup) -->
        <input type="hidden" name="korelasi_json" :value="JSON.stringify(korelasiList.filter(k => (k.jabatan || '').trim() !== '' || (k.unit_kerja || '').trim() !== '' || (k.dalam_hal || '').trim() !== ''))">
        <input type="hidden" name="lingkungan_json" :value="JSON.stringify(lingkunganData)">
        <input type="hidden" name="risiko_json" :value="JSON.stringify(risikoList.filter(r => (r.bahaya || '').trim() !== '' || (r.penyebab || '').trim() !== ''))">
        <input type="hidden" name="syarat_json" :value="JSON.stringify(syaratData)">
        <input type="hidden" name="prestasi_kerja" :value="prestasiKerja">
        <input type="hidden" name="kelas_jabatan" :value="kelasJabatan">
        <input type="hidden" name="penutup_tempat" :value="penutupData.tempat">
        <input type="hidden" name="penutup_bulan_tahun" :value="penutupData.bulan_tahun">
        <input type="hidden" name="penandatangan_jabatan" :value="penutupData.jabatan">
        <input type="hidden" name="penandatangan_nama" :value="penutupData.nama">
        <input type="hidden" name="penandatangan_nip" :value="penutupData.nip">

    </form>

    <!-- MODAL KONFIRMASI ISI ULANG HIERARKI -->
    <div 
        x-show="showHierarkiModal" 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0">
        <div 
            class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200 space-y-4"
            @click.away="showHierarkiModal = false">
            <div class="flex items-center space-x-3 text-amber-600">
                <div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <h4 class="text-base font-bold text-slate-900">Konfirmasi Isi Ulang Hierarki</h4>
            </div>

            <p class="text-xs text-slate-600 leading-relaxed">
                Isian unit kerja <strong>Bagian 3 (a sampai g)</strong> akan digantikan dengan data hierarki struktur organisasi terkini. Perubahan ini hanya diterapkan pada tampilan form dan <strong>belum disimpan</strong> ke database sampai Anda menekan tombol Simpan.
            </p>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button 
                    type="button" 
                    @click="showHierarkiModal = false"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                    Batal
                </button>
                <button 
                    type="button" 
                    @click="fetchHierarki()"
                    class="px-5 py-2 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs shadow-xs transition">
                    Ya, Isi Ulang
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI UBAH LENGKAP JADI DRAFT -->
    <div 
        x-show="showDraftModal" 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0">
        <div 
            class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200 space-y-4"
            @click.away="showDraftModal = false">
            <div class="flex items-center space-x-3 text-amber-600">
                <div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <h4 class="text-base font-bold text-slate-900">Ubah Status Menjadi Draft?</h4>
            </div>

            <p class="text-xs text-slate-600 leading-relaxed">
                Dokumen ini saat ini berstatus <strong>Lengkap</strong>. Jika Anda menyimpannya melalui tombol <strong>Simpan Draft</strong>, status dokumen akan diturunkan menjadi <strong>Draft</strong>. Apakah Anda yakin ingin melanjutkan?
            </p>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button 
                    type="button" 
                    @click="showDraftModal = false"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                    Batal
                </button>
                <button 
                    type="button" 
                    @click="submitForm('draft')"
                    class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-xs transition">
                    Ya, Simpan sebagai Draft
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI ISI DARI TEMPLATE STANDAR (TAB 7, 8, 9) -->
    <div 
        x-show="showTemplateModal" 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0">
        <div 
            class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200 space-y-4"
            @click.away="showTemplateModal = false">
            <div class="flex items-center space-x-3 text-badilag-700">
                <div class="w-10 h-10 rounded-full bg-badilag-100 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6 text-badilag-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </div>
                <h4 class="text-base font-bold text-slate-900" x-text="templateModalTitle"></h4>
            </div>

            <p class="text-xs text-slate-600 leading-relaxed" x-text="templateModalMessage"></p>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button 
                    type="button" 
                    @click="showTemplateModal = false"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                    Batal
                </button>
                <button 
                    type="button" 
                    @click="applyTemplateConfirm()"
                    class="px-5 py-2 rounded-xl bg-badilag-800 hover:bg-badilag-900 text-white font-bold text-xs shadow-xs transition">
                    Ya, Terapkan Template
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
@php
    $initialTab = 1;
    if ($errors->hasAny(['ikhtisar', 'pendidikan_formal', 'pendidikan_pelatihan', 'pendidikan_pelatihan.*', 'pengalaman_kerja', 'pengalaman_kerja.*'])) {
        $initialTab = 2;
    } elseif ($errors->hasAny(['tugas', 'tugas.*', 'tugas_client_key', 'tugas_client_key.*', 'satuan_hasil', 'satuan_hasil.*', 'jumlah_hasil', 'jumlah_hasil.*', 'waktu_jam', 'waktu_jam.*', 'waktu_efektif', 'hasil_kerja_text', 'hasil_kerja_text.*', 'satuan_hasil_kerja', 'satuan_hasil_kerja.*', 'bahan', 'bahan.*', 'perangkat', 'perangkat.*'])) {
        $initialTab = 3;
    } elseif ($errors->hasAny(['tanggung_jawab', 'tanggung_jawab.*', 'wewenang', 'wewenang.*'])) {
        $initialTab = 4;
    } elseif ($errors->hasAny(['korelasi_jabatan', 'korelasi_json', 'lingkungan_kerja', 'lingkungan_json', 'risiko_bahaya', 'risiko_json'])) {
        $initialTab = 5;
    } elseif ($errors->hasAny(['syarat_json', 'keterampilan_kerja', 'bakat_kerja', 'temperamen_kerja', 'minat_kerja', 'upaya_fisik', 'kondisi_fisik', 'fungsi_data', 'fungsi_orang'])) {
        $initialTab = 6;
    } elseif ($errors->hasAny(['prestasi_kerja', 'kelas_jabatan', 'penutup_tempat', 'penutup_bulan_tahun', 'penandatangan_jabatan', 'penandatangan_nama', 'penandatangan_nip'])) {
        $initialTab = 7;
    } elseif ($errors->hasAny(['kode_jabatan', 'jpt_utama', 'jpt_madya', 'jpt_pratama', 'administrator', 'pengawas', 'pelaksana', 'fungsional'])) {
        $initialTab = 1;
    }
@endphp
<script>
    function formUraianTugasApp() {
        return {
            activeTab: {{ $initialTab }},
            isDirty: false,
            isSubmitting: false,
            currentStatusOriginal: '{{ $uraianTugas->status ?? "draft" }}',
            status: '{{ old("status", $uraianTugas->status ?? "draft") }}',
            showHierarkiModal: false,
            showDraftModal: false,

            // Tab 1: Informasi Jabatan
            kodeJabatan: '{{ old("kode_jabatan", ($uraianTugas->kode_jabatan ?? $jabatan->kode_jabatan) ?: "") }}',
            hierarki: {
                jpt_utama: '{{ old("jpt_utama", $uraianTugas->jpt_utama ?? "-") }}',
                jpt_madya: '{{ old("jpt_madya", $uraianTugas->jpt_madya ?? "Direktur Jenderal Badilag MA-RI") }}',
                jpt_pratama: '{{ old("jpt_pratama", $uraianTugas->jpt_pratama ?? "-") }}',
                administrator: '{{ old("administrator", $uraianTugas->administrator ?? "-") }}',
                pengawas: '{{ old("pengawas", $uraianTugas->pengawas ?? "-") }}',
                pelaksana: '{{ old("pelaksana", $uraianTugas->pelaksana ?? "-") }}',
                fungsional: '{{ old("fungsional", $uraianTugas->fungsional ?? "-") }}'
            },

            // Tab 2: Ikhtisar & Kualifikasi
            ikhtisar: @json(old('ikhtisar', $uraianTugas->ikhtisar ?? '')),
            pendidikanFormal: @json(old('pendidikan_formal', $uraianTugas->pendidikan_formal ?? '')),
            diklatList: @json($initialDiklat),
            pengalamanList: @json($initialPengalaman),

            // Tab 3: Tugas Pokok
            waktuEfektif: {{ old('waktu_efektif', (float)($uraianTugas->waktu_efektif ?? 1300)) }},
            nextTmpId: {{ $initialNextTmpId }},
            tugasList: @json($initialTugasPokok),

            // Tab 4: Hasil Kerja
            hasilKerjaList: @json($initialHasilKerja),

            // Tab 5: Bahan Kerja & Perangkat Kerja
            bahanList: @json($initialBahanKerja),
            perangkatList: @json($initialPerangkatKerja),

            // Tab 6: Tanggung Jawab & Wewenang
            tanggungJawabList: @json($initialTanggungJawab),
            wewenangList: @json($initialWewenang),

            // Tab 7: Korelasi, Lingkungan & Risiko
            korelasiList: @json($initialKorelasi),
            lingkunganData: @json($initialLingkungan),
            risikoList: @json($initialRisiko),

            // Tab 8: Syarat Jabatan Lain
            syaratData: @json($initialSyarat),

            // Tab 9: Prestasi, Kelas & Penutup
            prestasiKerja: @json($initialPrestasi),
            kelasJabatan: @json($initialKelasJabatan),
            penutupData: @json($initialPenutup),

            // Template Defaults & Modal State
            templateDefaults: @json($templateDefaults),
            showTemplateModal: false,
            templateModalTab: 7,
            templateModalTitle: '',
            templateModalMessage: '',

            init() {
                // Konfigurasi peringatan keluar halaman sebelum disimpan
                window.addEventListener('beforeunload', (e) => {
                    if (this.isDirty && !this.isSubmitting) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });

                // Auto-resize semua textarea ketika tab Tugas Pokok, Hasil Kerja, Bahan & Alat (Tab 3) dibuka
                this.$watch('activeTab', (tab) => {
                    if (tab === 3) {
                        this.$nextTick(() => {
                            this.resizeAllTextareas();
                        });
                    }
                });

                // Auto-resize saat pertama kali komponen Alpine dimuat
                this.$nextTick(() => {
                    this.resizeAllTextareas();
                });
            },

            autoResize(el) {
                if (!el) return;
                el.style.height = 'auto';
                if (el.scrollHeight > 0) {
                    el.style.height = (el.scrollHeight + 2) + 'px';
                }
            },

            resizeAllTextareas() {
                document.querySelectorAll('.auto-grow-textarea').forEach(el => {
                    this.autoResize(el);
                });
            },

            markDirty() {
                this.isDirty = true;
            },

            // Diklat actions
            addDiklat() {
                this.diklatList.push('');
                this.markDirty();
            },
            removeDiklat(idx) {
                if (this.diklatList.length > 1) {
                    this.diklatList.splice(idx, 1);
                } else {
                    this.diklatList = [''];
                }
                this.markDirty();
            },

            // Pengalaman actions
            addPengalaman() {
                this.pengalamanList.push('');
                this.markDirty();
            },
            removePengalaman(idx) {
                if (this.pengalamanList.length > 1) {
                    this.pengalamanList.splice(idx, 1);
                } else {
                    this.pengalamanList = [''];
                }
                this.markDirty();
            },

            // Tugas Pokok actions
            addTugas() {
                const newKey = 'tmp-' + this.nextTmpId++;
                this.tugasList.push({
                    id: null,
                    client_key: newKey,
                    kelompok: '',
                    uraian: '',
                    satuan_hasil: '',
                    jumlah_hasil: '',
                    waktu_jam: ''
                });
                this.markDirty();
            },
            removeTugas(idx) {
                const removedKey = this.tugasList[idx]?.client_key;
                if (this.tugasList.length > 1) {
                    this.tugasList.splice(idx, 1);
                } else {
                    const newKey = 'tmp-' + this.nextTmpId++;
                    this.tugasList[0] = {
                        id: null,
                        client_key: newKey,
                        kelompok: '',
                        uraian: '',
                        satuan_hasil: '',
                        jumlah_hasil: '',
                        waktu_jam: ''
                    };
                }
                this.markDirty();
            },
            moveTugasUp(idx) {
                if (idx > 0) {
                    const temp = this.tugasList[idx];
                    this.tugasList[idx] = this.tugasList[idx - 1];
                    this.tugasList[idx - 1] = temp;
                    this.markDirty();
                }
            },
            moveTugasDown(idx) {
                if (idx < this.tugasList.length - 1) {
                    const temp = this.tugasList[idx];
                    this.tugasList[idx] = this.tugasList[idx + 1];
                    this.tugasList[idx + 1] = temp;
                    this.markDirty();
                }
            },

            getAvailableTugas() {
                const available = [];
                this.tugasList.forEach((item, index) => {
                    const uraianText = (item.uraian || '').trim();
                    if (uraianText !== '') {
                        const shortUraian = uraianText.length > 70 ? uraianText.substring(0, 67) + '...' : uraianText;
                        available.push({
                            client_key: item.client_key,
                            displayNo: index + 1,
                            uraian: shortUraian
                        });
                    }
                });
                return available;
            },

            // Hasil Kerja actions
            addHasilKerja() {
                this.hasilKerjaList.push({
                    id: null,
                    hasil_kerja: '',
                    satuan_hasil: ''
                });
                this.markDirty();
            },
            removeHasilKerja(idx) {
                if (this.hasilKerjaList.length > 1) {
                    this.hasilKerjaList.splice(idx, 1);
                } else {
                    this.hasilKerjaList[0] = {
                        id: null,
                        hasil_kerja: '',
                        satuan_hasil: ''
                    };
                }
                this.markDirty();
            },

            // Bahan Kerja actions (Ketik Manual)
            addBahan() {
                this.bahanList.push({
                    id: null,
                    nama: '',
                    penggunaan: ''
                });
                this.markDirty();
                this.$nextTick(() => this.resizeAllTextareas());
            },
            removeBahan(idx) {
                if (this.bahanList.length > 1) {
                    this.bahanList.splice(idx, 1);
                } else {
                    this.bahanList[0] = {
                        id: null,
                        nama: '',
                        penggunaan: ''
                    };
                }
                this.markDirty();
                this.$nextTick(() => this.resizeAllTextareas());
            },
            moveBahanUp(idx) {
                if (idx > 0) {
                    const temp = this.bahanList[idx];
                    this.bahanList[idx] = this.bahanList[idx - 1];
                    this.bahanList[idx - 1] = temp;
                    this.markDirty();
                    this.$nextTick(() => this.resizeAllTextareas());
                }
            },
            moveBahanDown(idx) {
                if (idx < this.bahanList.length - 1) {
                    const temp = this.bahanList[idx];
                    this.bahanList[idx] = this.bahanList[idx + 1];
                    this.bahanList[idx + 1] = temp;
                    this.markDirty();
                    this.$nextTick(() => this.resizeAllTextareas());
                }
            },

            // Perangkat Kerja actions (Ketik Manual)
            addPerangkat() {
                this.perangkatList.push({
                    id: null,
                    nama: '',
                    penggunaan: ''
                });
                this.markDirty();
                this.$nextTick(() => this.resizeAllTextareas());
            },
            removePerangkat(idx) {
                if (this.perangkatList.length > 1) {
                    this.perangkatList.splice(idx, 1);
                } else {
                    this.perangkatList[0] = {
                        id: null,
                        nama: '',
                        penggunaan: ''
                    };
                }
                this.markDirty();
                this.$nextTick(() => this.resizeAllTextareas());
            },
            movePerangkatUp(idx) {
                if (idx > 0) {
                    const temp = this.perangkatList[idx];
                    this.perangkatList[idx] = this.perangkatList[idx - 1];
                    this.perangkatList[idx - 1] = temp;
                    this.markDirty();
                    this.$nextTick(() => this.resizeAllTextareas());
                }
            },
            movePerangkatDown(idx) {
                if (idx < this.perangkatList.length - 1) {
                    const temp = this.perangkatList[idx];
                    this.perangkatList[idx] = this.perangkatList[idx + 1];
                    this.perangkatList[idx + 1] = temp;
                    this.markDirty();
                    this.$nextTick(() => this.resizeAllTextareas());
                }
            },

            // Tanggung Jawab actions
            addTanggungJawab() {
                this.tanggungJawabList.push('');
                this.markDirty();
                this.$nextTick(() => this.resizeAllTextareas());
            },
            removeTanggungJawab(idx) {
                if (this.tanggungJawabList.length > 1) {
                    this.tanggungJawabList.splice(idx, 1);
                } else {
                    this.tanggungJawabList = [''];
                }
                this.markDirty();
                this.$nextTick(() => this.resizeAllTextareas());
            },
            moveTanggungJawabUp(idx) {
                if (idx > 0) {
                    const temp = this.tanggungJawabList[idx];
                    this.tanggungJawabList[idx] = this.tanggungJawabList[idx - 1];
                    this.tanggungJawabList[idx - 1] = temp;
                    this.markDirty();
                    this.$nextTick(() => this.resizeAllTextareas());
                }
            },
            moveTanggungJawabDown(idx) {
                if (idx < this.tanggungJawabList.length - 1) {
                    const temp = this.tanggungJawabList[idx];
                    this.tanggungJawabList[idx] = this.tanggungJawabList[idx + 1];
                    this.tanggungJawabList[idx + 1] = temp;
                    this.markDirty();
                    this.$nextTick(() => this.resizeAllTextareas());
                }
            },

            // Wewenang actions
            addWewenang() {
                this.wewenangList.push('');
                this.markDirty();
                this.$nextTick(() => this.resizeAllTextareas());
            },
            removeWewenang(idx) {
                if (this.wewenangList.length > 1) {
                    this.wewenangList.splice(idx, 1);
                } else {
                    this.wewenangList = [''];
                }
                this.markDirty();
                this.$nextTick(() => this.resizeAllTextareas());
            },
            moveWewenangUp(idx) {
                if (idx > 0) {
                    const temp = this.wewenangList[idx];
                    this.wewenangList[idx] = this.wewenangList[idx - 1];
                    this.wewenangList[idx - 1] = temp;
                    this.markDirty();
                    this.$nextTick(() => this.resizeAllTextareas());
                }
            },
            moveWewenangDown(idx) {
                if (idx < this.wewenangList.length - 1) {
                    const temp = this.wewenangList[idx];
                    this.wewenangList[idx] = this.wewenangList[idx + 1];
                    this.wewenangList[idx + 1] = temp;
                    this.markDirty();
                    this.$nextTick(() => this.resizeAllTextareas());
                }
            },

            // Korelasi Jabatan actions (Bagian 12)
            addKorelasi() {
                if (this.korelasiList.length >= 20) {
                    alert('Batas maksimal baris korelasi jabatan adalah 20 baris.');
                    return;
                }
                this.korelasiList.push({
                    jabatan: '',
                    unit_kerja: '',
                    dalam_hal: ''
                });
                this.markDirty();
            },
            removeKorelasi(idx) {
                this.korelasiList.splice(idx, 1);
                this.markDirty();
            },
            moveKorelasiUp(idx) {
                if (idx > 0) {
                    const temp = this.korelasiList[idx];
                    this.korelasiList[idx] = this.korelasiList[idx - 1];
                    this.korelasiList[idx - 1] = temp;
                    this.markDirty();
                }
            },
            moveKorelasiDown(idx) {
                if (idx < this.korelasiList.length - 1) {
                    const temp = this.korelasiList[idx];
                    this.korelasiList[idx] = this.korelasiList[idx + 1];
                    this.korelasiList[idx + 1] = temp;
                    this.markDirty();
                }
            },

            // Risiko Bahaya actions (Bagian 14)
            addRisiko() {
                if (this.risikoList.length >= 20) {
                    alert('Batas maksimal baris risiko bahaya adalah 20 baris.');
                    return;
                }
                this.risikoList.push({
                    bahaya: '',
                    penyebab: ''
                });
                this.markDirty();
            },
            removeRisiko(idx) {
                this.risikoList.splice(idx, 1);
                this.markDirty();
            },
            moveRisikoUp(idx) {
                if (idx > 0) {
                    const temp = this.risikoList[idx];
                    this.risikoList[idx] = this.risikoList[idx - 1];
                    this.risikoList[idx - 1] = temp;
                    this.markDirty();
                }
            },
            moveRisikoDown(idx) {
                if (idx < this.risikoList.length - 1) {
                    const temp = this.risikoList[idx];
                    this.risikoList[idx] = this.risikoList[idx + 1];
                    this.risikoList[idx + 1] = temp;
                    this.markDirty();
                }
            },

            // Template Standar Confirmation & Application (Tabs 5, 6, 7)
            confirmTemplate(tabNumber) {
                this.templateModalTab = tabNumber;
                if (tabNumber === 5) {
                    this.templateModalTitle = 'Terapkan Template Tab 5?';
                    this.templateModalMessage = 'Isian Bagian 12 (Korelasi Jabatan), Bagian 13 (Kondisi Lingkungan Kerja), dan Bagian 14 (Risiko Bahaya) akan digantikan dengan data template standar. Perubahan ini hanya diterapkan pada tampilan form dan belum disimpan ke database sampai Anda menekan tombol Simpan.';
                } else if (tabNumber === 6 || tabNumber === 8) {
                    this.templateModalTitle = 'Terapkan Template Tab 6?';
                    this.templateModalMessage = 'Isian Bagian 15 (Keterampilan, Bakat, Temperamen, Minat, Upaya Fisik, Kondisi Fisik, dan Fungsi Pekerjaan) akan digantikan dengan data template standar. Perubahan ini hanya diterapkan pada tampilan form dan belum disimpan ke database sampai Anda menekan tombol Simpan.';
                } else if (tabNumber === 7 || tabNumber === 9) {
                    this.templateModalTitle = 'Terapkan Template Tab 7?';
                    this.templateModalMessage = 'Isian Bagian 16 (Prestasi Kerja) dan Pengesahan Dokumen (Penutup Tanda Tangan) akan digantikan dengan data template standar. Perubahan ini hanya diterapkan pada tampilan form dan belum disimpan ke database sampai Anda menekan tombol Simpan.';
                }
                this.showTemplateModal = true;
            },
            applyTemplateConfirm() {
                if (this.templateModalTab === 5) {
                    this.korelasiList = JSON.parse(JSON.stringify(this.templateDefaults.korelasi_jabatan || []));
                    this.lingkunganData = JSON.parse(JSON.stringify(this.templateDefaults.lingkungan_kerja || {}));
                    this.risikoList = JSON.parse(JSON.stringify(this.templateDefaults.risiko_bahaya || []));
                } else if (this.templateModalTab === 6 || this.templateModalTab === 8) {
                    const sy = this.templateDefaults.syarat_jabatan || {};
                    this.syaratData.keterampilan_kerja = sy.keterampilan_kerja || '';
                    this.syaratData.bakat = [...(sy.bakat || [])];
                    this.syaratData.temperamen = [...(sy.temperamen || [])];
                    this.syaratData.minat = [...(sy.minat || [])];
                    this.syaratData.upaya_fisik = sy.upaya_fisik || '';
                    this.syaratData.kondisi_fisik = JSON.parse(JSON.stringify(sy.kondisi_fisik || {}));
                    this.syaratData.fungsi_data = [...(sy.fungsi_data || [])];
                    this.syaratData.fungsi_orang = [...(sy.fungsi_orang || [])];
                } else if (this.templateModalTab === 7 || this.templateModalTab === 9) {
                    this.prestasiKerja = this.templateDefaults.prestasi_kerja || 'Baik/sangat baik.';
                    const pen = this.templateDefaults.penutup || {};
                    this.penutupData.tempat = pen.tempat || '';
                    this.penutupData.bulan_tahun = pen.bulan_tahun || '';
                    this.penutupData.jabatan = pen.jabatan || '';
                    this.penutupData.nama = pen.nama || '';
                    this.penutupData.nip = pen.nip || '';
                }
                this.markDirty();
                this.showTemplateModal = false;
            },

            // Perhitungan Rumus Live di Alpine
            calculateRowKebutuhan(item) {
                const we = parseFloat(this.waktuEfektif);
                if (isNaN(we) || we <= 0) return '0,00';
                const jml = parseFloat(item.jumlah_hasil);
                const jam = parseFloat(item.waktu_jam);
                if (isNaN(jml) || isNaN(jam) || jml <= 0 || jam <= 0) return '0,00';
                const res = (jml * jam) / we;
                return res.toFixed(2).replace('.', ',');
            },

            hasAnyPositiveNumber() {
                for (let i = 0; i < this.tugasList.length; i++) {
                    const jml = parseFloat(this.tugasList[i].jumlah_hasil);
                    const jam = parseFloat(this.tugasList[i].waktu_jam);
                    if (!isNaN(jml) && jml > 0 && !isNaN(jam) && jam > 0) {
                        return true;
                    }
                }
                return false;
            },

            calculateTotalWaktuFormatted() {
                let total = 0;
                let hasInput = false;
                for (let i = 0; i < this.tugasList.length; i++) {
                    const jam = parseFloat(this.tugasList[i].waktu_jam);
                    if (!isNaN(jam) && jam > 0) {
                        total += jam;
                        hasInput = true;
                    }
                }
                if (!hasInput) return 'Belum dihitung';
                return total.toFixed(2).replace('.', ',');
            },

            calculateTotalKebutuhanFormatted() {
                const we = parseFloat(this.waktuEfektif);
                if (isNaN(we) || we <= 0 || !this.hasAnyPositiveNumber()) {
                    return 'Belum dihitung';
                }
                let rawTotal = 0;
                for (let i = 0; i < this.tugasList.length; i++) {
                    const jml = parseFloat(this.tugasList[i].jumlah_hasil);
                    const jam = parseFloat(this.tugasList[i].waktu_jam);
                    if (!isNaN(jml) && !isNaN(jam) && jml > 0 && jam > 0) {
                        rawTotal += (jml * jam) / we;
                    }
                }
                const rounded2 = Math.round(rawTotal * 100) / 100;
                return rounded2.toFixed(2).replace('.', ',');
            },

            calculateJumlahPegawaiFormatted() {
                const we = parseFloat(this.waktuEfektif);
                if (isNaN(we) || we <= 0 || !this.hasAnyPositiveNumber()) {
                    return 'Belum dihitung';
                }
                let rawTotal = 0;
                for (let i = 0; i < this.tugasList.length; i++) {
                    const jml = parseFloat(this.tugasList[i].jumlah_hasil);
                    const jam = parseFloat(this.tugasList[i].waktu_jam);
                    if (!isNaN(jml) && !isNaN(jam) && jml > 0 && jam > 0) {
                        rawTotal += (jml * jam) / we;
                    }
                }
                const rounded2 = Math.round(rawTotal * 100) / 100;
                const roundedPegawai = Math.round(rounded2);
                return roundedPegawai + ' Orang';
            },

            // Hierarki Reset via API
            confirmHierarkiReset() {
                this.showHierarkiModal = true;
            },
            async fetchHierarki() {
                try {
                    const res = await fetch('{{ route("uraian-tugas.hierarki", $jabatan->id) }}');
                    if (!res.ok) throw new Error('Gagal mengambil hierarki');
                    const data = await res.json();
                    this.hierarki.jpt_utama = data.jpt_utama ?? '-';
                    this.hierarki.jpt_madya = data.jpt_madya ?? 'Direktur Jenderal Badilag MA-RI';
                    this.hierarki.jpt_pratama = data.jpt_pratama ?? '-';
                    this.hierarki.administrator = data.administrator ?? '-';
                    this.hierarki.pengawas = data.pengawas ?? '-';
                    this.hierarki.pelaksana = data.pelaksana ?? '-';
                    this.hierarki.fungsional = data.fungsional ?? '-';
                    this.markDirty();
                    this.showHierarkiModal = false;
                } catch (err) {
                    alert('Gagal mengambil hierarki dari struktur organisasi: ' + err.message);
                    this.showHierarkiModal = false;
                }
            },

            // Form Submit Handlers
            handleSave(targetStatus) {
                if (targetStatus === 'draft' && this.currentStatusOriginal === 'lengkap') {
                    this.showDraftModal = true;
                    return;
                }
                this.submitForm(targetStatus);
            },
            submitForm(finalStatus) {
                this.status = finalStatus;
                this.isSubmitting = true;
                this.$nextTick(() => {
                    document.getElementById('formUraianTugas').submit();
                });
            }
        };
    }
</script>
@endpush
