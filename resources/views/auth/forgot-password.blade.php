@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi')

@section('content')
<main class="flex-1 flex items-center justify-center p-4 sm:p-6 lg:p-10">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200/80 p-6 sm:p-8">
        
        <div class="text-center mb-6">
            <div class="inline-block p-2 bg-emerald-50 rounded-2xl border border-emerald-100 mb-3">
                <img src="{{ asset('images/logo_ma.png') }}" 
                     alt="Logo Mahkamah Agung RI" 
                     class="h-16 w-auto object-contain mx-auto"
                     style="aspect-ratio: 691 / 880;">
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Pemulihan Kata Sandi</h1>
            <p class="text-xs text-slate-500 mt-1">SI ANJAB &amp; ABK Ditjen Badilag Mahkamah Agung RI</p>
        </div>

        @if (session('status'))
            <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm">
                <div class="font-semibold flex items-center mb-1">
                    <svg class="w-4 h-4 text-emerald-600 mr-1.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                    Permintaan Diterima
                </div>
                <p>{{ session('status') }}</p>
            </div>
        @endif

        @if ($errors->has('identifier'))
            <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                {{ $errors->first('identifier') }}
            </div>
        @endif

        <p class="text-xs sm:text-sm text-slate-600 mb-5 leading-relaxed">
            Masukkan <strong>NIP</strong> atau <strong>alamat Email</strong> yang terdaftar pada akun Anda. Sistem akan mencari akun Anda untuk proses verifikasi reset sandi.
        </p>

        <form id="forgotForm" action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="identifier" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                    NIP / Email Terdaftar
                </label>
                <input 
                    type="text" 
                    id="identifier" 
                    name="identifier" 
                    value="{{ old('identifier') }}" 
                    placeholder="Contoh: 198501012010121001 atau nama@badilag.net" 
                    required 
                    autofocus
                    class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('identifier') ? 'border-rose-400 bg-rose-50/50' : 'border-slate-300' }} text-slate-800 text-sm focus:ring-2 focus:ring-badilag-600 focus:outline-none">
            </div>

            <div>
                <button 
                    type="submit" 
                    id="submitForgotBtn" 
                    class="w-full flex items-center justify-center py-3 px-4 rounded-xl text-white font-semibold bg-badilag-800 hover:bg-badilag-900 active:bg-badilag-950 focus:outline-none focus:ring-2 focus:ring-badilag-700 shadow-md text-sm transition">
                    <span id="forgotBtnText">Kirim Permintaan Reset</span>
                </button>
            </div>

            <div class="text-center pt-3 border-t border-slate-100">
                <a href="{{ route('login') }}" class="text-xs font-semibold text-badilag-700 hover:text-badilag-900 inline-flex items-center">
                    <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Kembali ke Halaman Masuk
                </a>
            </div>
        </form>

    </div>
</main>
@endsection

