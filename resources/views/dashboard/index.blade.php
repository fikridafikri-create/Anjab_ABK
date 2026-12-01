@extends('layouts.app')

@section('title', 'Home')
@section('page_title', 'Home')
@section('light_glass_theme', 'true')

@push('head')
    @vite(['resources/css/app.css', 'resources/js/dashboard.jsx'])
@endpush

@section('content')
@php
    $dashboardPayload = [
        'user' => [
            'name' => $user->name,
            'nip' => $user->nip,
            'satuan_kerja' => $user->satuan_kerja,
        ],
        'stats' => $stats,
        'satkerMonitor' => $satkerMonitor,
        'unitWorkloads' => $unitWorkloads ?? [],
        'logoUrl' => asset('images/logo_ma.png'),
        'flashSuccess' => session('success'),
        'routes' => [
            'abk' => route('abk.index'),
            'rekapitulasi' => route('rekapitulasi.index'),
            'anjab' => route('anjab.index'),
            'strukturOrganisasi' => route('struktur-organisasi'),
            'pegawai' => route('pegawai.index'),
            'jabatan' => route('jabatan.index'),
            'profil' => route('profil'),
        ],
    ];
@endphp

<script id="dashboard-payload" type="application/json">
    @json($dashboardPayload)
</script>

<div id="react-dashboard-root">
    <!-- Skeleton loading tema terang sebelum React mount -->
    <div class="max-w-7xl mx-auto space-y-6 animate-pulse">
        <div class="h-48 rounded-2xl bg-white/70 border border-emerald-500/15"></div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
            <div class="h-36 rounded-2xl bg-white/70 border border-emerald-500/15"></div>
            <div class="h-36 rounded-2xl bg-white/70 border border-emerald-500/15"></div>
            <div class="h-36 rounded-2xl bg-white/70 border border-emerald-500/15"></div>
            <div class="h-36 rounded-2xl bg-white/70 border border-emerald-500/15"></div>
        </div>
    </div>
</div>
@endsection
