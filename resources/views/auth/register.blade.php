@extends('layouts.auth')

@section('title', 'Daftar Akun Baru')

@section('content')
<main class="flex-1 flex items-center justify-center p-4 sm:p-6 lg:p-10">
    <div class="w-full max-w-4xl bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        
        <!-- KOLOM KIRI: BRANDING & INFORMASI PENDAFTARAN -->
        <div class="lg:col-span-5 bg-gradient-to-br from-badilag-950 via-badilag-900 to-emerald-900 p-8 text-white flex flex-col justify-between relative overflow-hidden">
            <div class="relative z-10">
                <a href="{{ route('login') }}" class="inline-flex items-center text-xs font-semibold text-emerald-200 hover:text-white mb-6 transition">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Kembali ke Halaman Login
                </a>

                <div class="mb-5">
                    <img src="{{ asset('images/logo_ma.png') }}" 
                         alt="Logo Mahkamah Agung Republik Indonesia" 
                         class="h-20 w-auto object-contain"
                         style="aspect-ratio: 691 / 880;">
                </div>

                <h1 class="text-2xl font-extrabold tracking-tight text-white mb-1">
                    SI ANJAB &amp; ABK
                </h1>
                <p class="text-sm font-semibold text-emerald-200 mb-6">
                    Registrasi Pengguna Satuan Kerja
                </p>

                <div class="text-xs text-emerald-100/90 space-y-2.5 leading-relaxed">
                    <p>Pendaftaran ini diperuntukkan bagi pejabat/pegawai satuan kerja di lingkungan Peradilan Agama untuk:</p>
                    <ul class="space-y-1.5 list-disc list-inside">
                        <li>Menyusun Informasi &amp; Peta Jabatan (Anjab)</li>
                        <li>Menghitung Beban Kerja Riil (ABK)</li>
                        <li>Menentukan Kebutuhan Pegawai Satker</li>
                    </ul>
                </div>
            </div>

            <div class="relative z-10 pt-6 mt-6 border-t border-emerald-800 text-[11px] text-emerald-300">
                Direktorat Jenderal Badan Peradilan Agama &bull; Mahkamah Agung RI
            </div>
        </div>

        <!-- KOLOM KANAN: FORMULIR PENDAFTARAN -->
        <div class="lg:col-span-7 p-6 sm:p-8 lg:p-10 bg-white">
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-slate-900 tracking-tight">
                    Pendaftaran Akun Baru
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Lengkapi formulir di bawah ini dengan data pegawai dan satuan kerja yang valid.
                </p>
            </div>

            @if ($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm">
                    <div class="font-semibold mb-1 flex items-center">
                        <svg class="w-4 h-4 mr-1 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                        Mohon periksa kesalahan pengisian:
                    </div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="registerForm" action="{{ route('register') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Nama Lengkap -->
                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                        Nama Lengkap (beserta gelar) <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        value="{{ old('name') }}" 
                        placeholder="Contoh: Ahmad Fauzi, S.H., M.H." 
                        required 
                        autocomplete="name"
                        class="w-full px-3.5 py-2.5 rounded-lg border {{ $errors->has('name') ? 'border-rose-400 bg-rose-50/50' : 'border-slate-300' }} text-slate-800 text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                </div>

                <!-- Baris: NIP & Email -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nip" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                            NIP Pegawai <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="nip" 
                            name="nip" 
                            value="{{ old('nip') }}" 
                            placeholder="18 Digit NIP (tanpa spasi)" 
                            required 
                            autocomplete="off"
                            class="w-full px-3.5 py-2.5 rounded-lg border {{ $errors->has('nip') ? 'border-rose-400 bg-rose-50/50' : 'border-slate-300' }} text-slate-800 text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                            Alamat Email Aktif <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            value="{{ old('email') }}" 
                            placeholder="nama@badilag.mahkamahagung.go.id" 
                            required 
                            autocomplete="email"
                            class="w-full px-3.5 py-2.5 rounded-lg border {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/50' : 'border-slate-300' }} text-slate-800 text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                    </div>
                </div>

                <!-- Satuan Kerja -->
                <div>
                    <label for="satuan_kerja" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                        Satuan Kerja Peradilan Agama <span class="text-rose-500">*</span>
                    </label>
                    <select 
                        id="satuan_kerja" 
                        name="satuan_kerja" 
                        required 
                        class="w-full px-3.5 py-2.5 rounded-lg border {{ $errors->has('satuan_kerja') ? 'border-rose-400 bg-rose-50/50' : 'border-slate-300' }} text-slate-800 text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none bg-white">
                        <option value="">-- Pilih Satuan Kerja Anda --</option>
                        @foreach ($satkerList as $satker)
                            <option value="{{ $satker }}" {{ old('satuan_kerja') == $satker ? 'selected' : '' }}>
                                {{ $satker }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Jabatan -->
                <div>
                    <label for="jabatan" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                        Jabatan Saat Ini (Opsional)
                    </label>
                    <input 
                        type="text" 
                        id="jabatan" 
                        name="jabatan" 
                        value="{{ old('jabatan') }}" 
                        placeholder="Contoh: Analis SDM Aparatur / Panitera Pengganti" 
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-slate-800 text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                </div>

                <!-- Kata Sandi & Konfirmasi -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                            Kata Sandi <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Minimal 6 karakter" 
                            required 
                            autocomplete="new-password"
                            class="w-full px-3.5 py-2.5 rounded-lg border {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/50' : 'border-slate-300' }} text-slate-800 text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                            Ulangi Kata Sandi <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            type="password" 
                            id="password_confirmation" 
                            name="password_confirmation" 
                            placeholder="Ketik ulang kata sandi" 
                            required 
                            autocomplete="new-password"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-slate-800 text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none">
                    </div>
                </div>

                <!-- Tombol Submit -->
                <div class="pt-3">
                    <button 
                        type="submit" 
                        id="submitRegBtn" 
                        class="w-full flex items-center justify-center py-3 px-5 rounded-xl text-white font-semibold bg-badilag-800 hover:bg-badilag-900 active:bg-badilag-950 focus:outline-none focus:ring-2 focus:ring-badilag-700 shadow-md transition">
                        
                        <svg id="regSpinner" class="animate-spin -ml-1 mr-2.5 h-5 w-5 text-white hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>

                        <span id="regBtnText">Daftar Akun Baru</span>
                    </button>
                </div>

                <div class="text-center pt-2">
                    <p class="text-xs text-slate-600">
                        Sudah punya akun?
                        <a href="{{ route('login') }}" class="font-bold text-badilag-700 hover:text-badilag-900">
                            Masuk di sini
                        </a>
                    </p>
                </div>
            </form>
        </div>

    </div>
</main>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const registerForm = document.getElementById('registerForm');
        const submitRegBtn = document.getElementById('submitRegBtn');
        const regSpinner = document.getElementById('regSpinner');
        const regBtnText = document.getElementById('regBtnText');

        if (registerForm && submitRegBtn) {
            registerForm.addEventListener('submit', function (e) {
                if (submitRegBtn.disabled) {
                    e.preventDefault();
                    return;
                }
                submitRegBtn.disabled = true;
                submitRegBtn.classList.add('opacity-80', 'cursor-not-allowed');
                regSpinner.classList.remove('hidden');
                regBtnText.textContent = 'Mendaftarkan Akun...';
            });
        }
    });
</script>
@endpush

