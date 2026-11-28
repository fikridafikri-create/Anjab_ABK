@extends('layouts.auth')

@section('title', 'Masuk Sistem')

@section('content')
<main class="flex-1 flex items-center justify-center p-4 sm:p-6 lg:p-10">
    <div class="w-full max-w-5xl bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[620px]">
        
        <!-- KOLOM KIRI: BRANDING & IDENTITAS BADILAG MA-RI (Desktop: 7 kolom, Mobile: full) -->
        <div class="lg:col-span-6 bg-gradient-to-br from-badilag-950 via-badilag-900 to-emerald-900 p-8 sm:p-10 lg:p-12 text-white flex flex-col justify-between relative overflow-hidden">
            <!-- Background Decorative Ornament -->
            <div class="absolute -right-24 -top-24 w-80 h-80 rounded-full bg-emerald-700/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -left-20 -bottom-20 w-80 h-80 rounded-full bg-gold-600/15 blur-3xl pointer-events-none"></div>
            
            <!-- Header Brand -->
            <div class="relative z-10">
                <div class="flex items-center space-x-3 mb-6">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-800/80 text-emerald-200 border border-emerald-600/50 tracking-wide uppercase">
                        Sistem Informasi Resmi
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-gold-500/20 text-gold-300 border border-gold-500/40 tracking-wider">
                        Ditjen Badilag
                    </span>
                </div>

                <!-- Logo Mahkamah Agung RI - Asli tanpa distorsi proporsi maupun warna -->
                <div class="mb-6 flex justify-center lg:justify-start">
                    <div class="p-3 bg-white/10 backdrop-blur-md rounded-2xl border border-white/15 shadow-inner inline-block">
                        <img src="{{ asset('images/logo_ma.png') }}" 
                             alt="Logo Mahkamah Agung Republik Indonesia" 
                             class="h-28 sm:h-36 md:h-40 w-auto object-contain transition-transform duration-300 hover:scale-105"
                             style="max-width: 100%; aspect-ratio: 691 / 880;"
                             loading="eager">
                    </div>
                </div>

                <!-- Judul & Nama Sistem -->
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white mb-2">
                    SI ANJAB &amp; ABK
                </h1>
                <p class="text-emerald-200 font-semibold text-base sm:text-lg mb-3 leading-snug">
                    Sistem Informasi Analisis Jabatan dan Analisis Beban Kerja
                </p>
                <p class="text-xs sm:text-sm text-emerald-100/90 font-medium leading-relaxed">
                    Direktorat Jenderal Badan Peradilan Agama<br>
                    <span class="text-white/80">Mahkamah Agung Republik Indonesia</span>
                </p>
            </div>

            <!-- Deskripsi Singkat Sistem -->
            <div class="relative z-10 mt-8 pt-6 border-t border-emerald-800/80 text-xs sm:text-sm text-emerald-200/90 leading-relaxed">
                <p class="mb-3">
                    Membantu satuan kerja peradilan agama <strong>(Pengadilan Tinggi Agama, Pengadilan Agama, dan Mahkamah Syar'iyah)</strong> dalam menyusun Analisis Jabatan (Anjab) dan Analisis Beban Kerja (ABK), serta menghitung formasi kebutuhan pegawai secara akurat dan objektif.
                </p>
                <div class="grid grid-cols-2 gap-2 text-xs text-emerald-100 font-medium">
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>Standar MenPAN-RB &amp; BKN</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>Kalkulator Beban Kerja Otomatis</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: FORMULIR LOGIN (Desktop: 5 kolom) -->
        <div class="lg:col-span-6 p-8 sm:p-10 lg:p-12 flex flex-col justify-center bg-white">
            <div class="w-full max-w-md mx-auto">
                
                <!-- Header Form -->
                <div class="mb-6">
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                        Masuk ke Akun
                    </h2>
                    <p class="text-sm text-slate-500 mt-1.5">
                        Gunakan NIP atau Email terdaftar untuk mengakses aplikasi.
                    </p>
                </div>

                <!-- KOTAK FITUR OTOMATIS LOGIN ADMIN -->
                <div class="mb-6 p-4 rounded-2xl bg-gradient-to-br from-emerald-50 via-teal-50 to-emerald-50/60 border-2 border-emerald-300 shadow-sm relative overflow-hidden">
                    <div class="flex items-center justify-between mb-2.5">
                        <div class="flex items-center space-x-2">
                            <span class="flex h-2.5 w-2.5 relative">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                            </span>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-900">
                                Otomatis Login Administrator
                            </span>
                        </div>
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-200/80 text-emerald-800">
                            Ditjen Badilag
                        </span>
                    </div>

                    <div class="text-xs text-slate-600 mb-3 space-y-1 bg-white/70 backdrop-blur-sm p-2.5 rounded-xl border border-emerald-200/60">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-medium">Email Admin:</span>
                            <span class="font-mono font-semibold text-emerald-800">admin@badilag.net</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 font-medium">Kata Sandi:</span>
                            <span class="font-mono font-semibold text-emerald-800">admin123</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <!-- Tombol Otomatis Masuk (1 Klik Langsung Submit) -->
                        <button 
                            type="button" 
                            id="quickLoginBtn" 
                            onclick="handleQuickLogin()"
                            class="w-full flex items-center justify-center py-2.5 px-3 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 shadow-sm hover:shadow transition duration-150 group cursor-pointer">
                            <svg class="w-4 h-4 mr-1.5 text-emerald-200 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span>Masuk Cepat Admin</span>
                        </button>

                        <!-- Tombol Isi Formulir Saja -->
                        <button 
                            type="button" 
                            id="fillFieldsBtn" 
                            onclick="fillAdminCredentials()"
                            class="w-full flex items-center justify-center py-2.5 px-3 rounded-xl text-xs font-semibold text-emerald-800 bg-white hover:bg-emerald-100/70 border border-emerald-300 transition duration-150 cursor-pointer">
                            <svg class="w-4 h-4 mr-1 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            <span>Isi Form Saja</span>
                        </button>
                    </div>
                </div>

                <!-- Notifikasi Flash -->
                @if (session('success'))
                    <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start space-x-3">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('info'))
                    <div class="mb-5 p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-sm flex items-start space-x-3">
                        <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                @if ($errors->has('login'))
                    <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start space-x-3">
                        <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div>
                            <span class="font-semibold">Gagal Masuk:</span>
                            <p class="mt-0.5">{{ $errors->first('login') }}</p>
                        </div>
                    </div>
                @endif

                <!-- FORM LOGIN -->
                <form id="loginForm" action="{{ route('login') }}" method="POST" class="space-y-5">
                    @csrf

                    <!-- FIELD 1: NIP / Email -->
                    <div>
                        <label for="login" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            NIP / Email
                        </label>
                        <div class="relative rounded-xl shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </div>
                            <input 
                                type="text" 
                                id="login" 
                                name="login" 
                                value="{{ old('login', 'admin@badilag.net') }}" 
                                placeholder="Masukkan NIP atau Email Anda" 
                                autocomplete="username" 
                                spellcheck="false" 
                                autocorrect="off" 
                                autocapitalize="none"
                                required 
                                autofocus
                                class="w-full pl-11 pr-4 py-3 rounded-xl border {{ $errors->has('login') ? 'border-rose-400 bg-rose-50/40 focus:ring-rose-500 focus:border-rose-500' : 'border-slate-300 focus:ring-badilag-600 focus:border-badilag-600' }} text-slate-800 placeholder-slate-400 text-sm focus:outline-none focus:ring-2 transition duration-150">
                        </div>
                        @if ($errors->has('login') && old('login'))
                            <p class="mt-1.5 text-xs text-rose-600 flex items-center space-x-1">
                                <span>{{ $errors->first('login') }}</span>
                            </p>
                        @endif
                    </div>

                    <!-- FIELD 2: Kata Sandi (dengan tombol Tampil / Sembunyikan) -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-sm font-semibold text-slate-700">
                                Kata Sandi
                            </label>
                            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-badilag-700 hover:text-badilag-800 transition">
                                Lupa kata sandi?
                            </a>
                        </div>
                        <div class="relative rounded-xl shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </div>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                value="{{ old('password', 'admin123') }}"
                                placeholder="Masukkan kata sandi" 
                                autocomplete="current-password" 
                                enterkeyhint="done"
                                required 
                                class="w-full pl-11 pr-12 py-3 rounded-xl border {{ $errors->has('login') ? 'border-rose-400 bg-rose-50/40 focus:ring-rose-500 focus:border-rose-500' : 'border-slate-300 focus:ring-badilag-600 focus:border-badilag-600' }} text-slate-800 placeholder-slate-400 text-sm focus:outline-none focus:ring-2 transition duration-150">
                            
                            <!-- Tombol Tampil/Sembunyikan Kata Sandi -->
                            <button 
                                type="button" 
                                id="togglePasswordBtn" 
                                aria-label="Tampilkan kata sandi" 
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-700 focus:outline-none">
                                <svg id="eyeIcon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg id="eyeOffIcon" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- CHECKBOX "Ingat Saya" -->
                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center space-x-2.5 cursor-pointer select-none">
                            <input 
                                type="checkbox" 
                                id="remember" 
                                name="remember" 
                                value="1" 
                                {{ old('remember') ? 'checked' : '' }}
                                class="w-4 h-4 text-badilag-700 border-slate-300 rounded focus:ring-badilag-600 cursor-pointer">
                            <span class="text-sm text-slate-600">Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <!-- TOMBOL MASUK DENGAN STATUS LOADING -->
                    <div class="pt-2">
                        <button 
                            type="submit" 
                            id="submitBtn" 
                            class="w-full flex items-center justify-center py-3.5 px-6 rounded-xl text-white font-semibold bg-badilag-800 hover:bg-badilag-900 active:bg-badilag-950 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-badilag-700 shadow-lg shadow-badilag-900/20 transition-all duration-200">
                            
                            <!-- Loading Spinner (default hidden) -->
                            <svg id="btnSpinner" class="animate-spin -ml-1 mr-2.5 h-5 w-5 text-white hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            
                            <span id="btnText" class="flex items-center">
                                <span>Masuk</span>
                                <svg class="ml-2 w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                </svg>
                            </span>
                        </button>
                    </div>
                </form>

                <!-- TAUTAN DAFTAR AKUN BARU -->
                <div class="mt-6 pt-5 border-t border-slate-200 text-center">
                    <p class="text-sm text-slate-600">
                        Belum memiliki akun satuan kerja?
                        <a href="{{ route('register') }}" class="font-bold text-badilag-700 hover:text-badilag-900 hover:underline transition">
                            Daftar akun baru
                        </a>
                    </p>
                </div>

            </div>
        </div>

    </div>
</main>
@endsection

@push('scripts')
<script>
    // Fungsi Isi Otomatis Kredensial Admin
    function fillAdminCredentials() {
        const loginInput = document.getElementById('login');
        const passwordInput = document.getElementById('password');
        if (loginInput) {
            loginInput.value = 'admin@badilag.net';
            loginInput.focus();
        }
        if (passwordInput) {
            passwordInput.value = 'admin123';
        }
    }

    // Fungsi Masuk Cepat sebagai Admin (Otomatis Isi dan Langsung Submit)
    function handleQuickLogin() {
        fillAdminCredentials();
        const loginForm = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnSpinner = document.getElementById('btnSpinner');
        const btnText = document.getElementById('btnText');
        const quickLoginBtn = document.getElementById('quickLoginBtn');

        if (quickLoginBtn) {
            quickLoginBtn.disabled = true;
            quickLoginBtn.classList.add('opacity-75', 'cursor-not-allowed');
            quickLoginBtn.innerHTML = '<svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><span>Masuk Admin...</span>';
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
        }
        if (btnSpinner) btnSpinner.classList.remove('hidden');
        if (btnText) btnText.innerHTML = '<span>Memverifikasi Admin...</span>';

        if (loginForm) {
            setTimeout(function() {
                loginForm.submit();
            }, 150);
        }
    }

    window.fillAdminCredentials = fillAdminCredentials;
    window.handleQuickLogin = handleQuickLogin;

    document.addEventListener('DOMContentLoaded', function () {
        const togglePasswordBtn = document.getElementById('togglePasswordBtn');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');
        const eyeOffIcon = document.getElementById('eyeOffIcon');
        const loginForm = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnSpinner = document.getElementById('btnSpinner');
        const btnText = document.getElementById('btnText');
        const loginInput = document.getElementById('login');

        // Fitur Tampil / Sembunyikan Kata Sandi
        if (togglePasswordBtn && passwordInput) {
            togglePasswordBtn.addEventListener('click', function () {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                if (isPassword) {
                    passwordInput.setAttribute('type', 'text');
                    eyeIcon.classList.add('hidden');
                    eyeOffIcon.classList.remove('hidden');
                    togglePasswordBtn.setAttribute('aria-label', 'Sembunyikan kata sandi');
                } else {
                    passwordInput.setAttribute('type', 'password');
                    eyeIcon.classList.remove('hidden');
                    eyeOffIcon.classList.add('hidden');
                    togglePasswordBtn.setAttribute('aria-label', 'Tampilkan kata sandi');
                }
            });
        }

        // Status Loading pada Tombol Masuk Saat Submit
        if (loginForm && submitBtn) {
            loginForm.addEventListener('submit', function (e) {
                // Cegah multiple submit
                if (submitBtn.disabled) {
                    e.preventDefault();
                    return;
                }
                
                // Tampilkan status loading
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
                btnSpinner.classList.remove('hidden');
                btnText.innerHTML = '<span>Memverifikasi...</span>';
            });
        }
    });
</script>
@endpush

