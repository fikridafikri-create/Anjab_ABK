<!DOCTYPE html>
<html lang="id" class="h-full @hasSection('light_glass_theme') bg-emerald-50 light-glass-shell @else bg-slate-100 @endif">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title', 'Home') - SI ANJAB & ABK | Ditjen Badilag Mahkamah Agung RI</title>
    
    <!-- Favicon resmi Mahkamah Agung RI (logo_ma.png) -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo_ma.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo_ma.png') }}">

    <!-- Meta CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Alpine.js Core (Loaded with defer in head) -->
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.5/dist/cdn.min.js" defer></script>

    @hasSection('light_glass_theme')
    @else
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        badilag: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                            950: '#052e16',
                        },
                        gold: {
                            50: '#fffbeb',
                            100: '#fef3c7',
                            200: '#fde68a',
                            300: '#fcd34d',
                            400: '#fbbf24',
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                            800: '#92400e',
                            900: '#78350f',
                        }
                    }
                }
            }
        }
    </script>
    @endif

    <style>
        [x-cloak] { display: none !important; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
    @stack('styles')
    @stack('head')
</head>
<body class="h-full font-sans antialiased flex flex-col @hasSection('light_glass_theme') text-slate-800 bg-gradient-to-br from-emerald-50/90 via-white to-green-50/80 @else text-slate-800 bg-slate-100 @endif">

    <div class="flex-1 flex overflow-hidden">
        
        <!-- BACKDROP MOBILE SIDEBAR -->
        <div id="sidebarBackdrop" class="fixed inset-0 z-40 bg-emerald-950/35 backdrop-blur-sm hidden lg:hidden transition-opacity"></div>

        <!-- SIDEBAR UTAMA DITJEN BADILAG MA-RI (Responsif + GPU will-change: transform) -->
        <aside id="mainSidebar" style="will-change: transform;" class="fixed lg:static inset-y-0 left-0 z-50 w-72 text-white flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out shadow-2xl lg:shadow-none shrink-0 @hasSection('light_glass_theme') bg-gradient-to-b from-badilag-950/95 via-badilag-900/95 to-emerald-950/95 backdrop-blur-xl border-r border-emerald-500/20 @else bg-gradient-to-b from-badilag-950 via-badilag-900 to-emerald-950 @endif">
            
            <!-- Bagian Atas Sidebar: Logo & Navigasi -->
            <div class="flex-1 flex flex-col overflow-y-auto">
                
                <!-- Header Sidebar dengan logo_ma.png proporsi & warna asli -->
                <div class="p-5 border-b border-emerald-800/80 bg-black/10">
                    <div class="flex items-center space-x-3.5">
                        <div class="p-1.5 bg-white/10 rounded-xl border border-white/20 shadow-inner shrink-0">
                            <img src="{{ asset('images/logo_ma.png') }}" 
                                 alt="Logo Mahkamah Agung RI" 
                                 class="h-12 w-auto object-contain"
                                 style="aspect-ratio: 691 / 880;">
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-base font-extrabold text-white tracking-tight break-words">SI ANJAB &amp; ABK</h2>
                            <p class="text-[11px] font-semibold text-emerald-300 uppercase tracking-wider break-words">Ditjen Badilag MA-RI</p>
                        </div>
                    </div>
                </div>

                <!-- Informasi Ringkas Satuan Kerja Pengguna -->
                <div class="px-5 py-3 bg-emerald-900/40 border-b border-emerald-800/60 text-xs">
                    <div class="text-[10px] text-emerald-400 uppercase tracking-wider font-semibold">Satker Pengguna</div>
                    <div class="font-medium text-emerald-100 break-words [overflow-wrap:anywhere] leading-snug mt-0.5">
                        {{ Auth::user()->satuan_kerja }}
                    </div>
                </div>

                <!-- Menu Navigasi (1 Role - Semua Fitur Terbuka Penuh) -->
                <nav class="p-4 space-y-1 text-sm font-medium">
                    
                    <div class="px-3 pt-2 pb-1 text-[11px] font-semibold text-emerald-400 uppercase tracking-wider">
                        Menu Utama
                    </div>

                    <!-- Home -->
                    <a href="{{ route('dashboard') }}" 
                       class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-emerald-600 text-white shadow-md' : 'text-emerald-100 hover:bg-emerald-800/60 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span>Home</span>
                    </a>

                    <!-- Data Pegawai (Menu Utama) -->
                    <a href="{{ route('pegawai.index') }}" 
                       class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('pegawai.*') ? 'bg-emerald-600 text-white shadow-md' : 'text-emerald-100 hover:bg-emerald-800/60 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span>Data Pegawai</span>
                    </a>

                    <!-- Data Jabatan (CRUD) -->
                    <a href="{{ route('jabatan.index') }}" 
                       class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('jabatan.*') ? 'bg-emerald-600 text-white shadow-md' : 'text-emerald-100 hover:bg-emerald-800/60 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                        <span>Data Jabatan</span>
                    </a>

                    <!-- Struktur Organisasi -->
                    <a href="{{ route('struktur-organisasi') }}" 
                       class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('struktur-organisasi') || request()->routeIs('satker.*') ? 'bg-emerald-600 text-white shadow-md' : 'text-emerald-100 hover:bg-emerald-800/60 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                        </svg>
                        <span>Struktur Organisasi</span>
                    </a>

                    <div class="px-3 pt-4 pb-1 text-[11px] font-semibold text-emerald-400 uppercase tracking-wider">
                        Modul Analisis
                    </div>

                    <!-- Analisis Jabatan (Anjab) -->
                    <a href="{{ route('anjab.index') }}" 
                       class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('anjab.*') || request()->routeIs('uraian-tugas.*') ? 'bg-emerald-600 text-white shadow-md' : 'text-emerald-100 hover:bg-emerald-800/60 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Analisis Jabatan (Anjab)</span>
                    </a>

                    <!-- Analisis Beban Kerja (ABK) -->
                    <a href="{{ route('abk.index') }}" 
                       class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('abk.*') ? 'bg-emerald-600 text-white shadow-md' : 'text-emerald-100 hover:bg-emerald-800/60 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        <span>Analisis Beban Kerja (ABK)</span>
                    </a>

                    <!-- Rekapitulasi & Kebutuhan Pegawai -->
                    <a href="{{ route('rekapitulasi.index') }}" 
                       class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('rekapitulasi.*') ? 'bg-emerald-600 text-white shadow-md' : 'text-emerald-100 hover:bg-emerald-800/60 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <span>Rekapitulasi Kebutuhan</span>
                    </a>

                    <div class="px-3 pt-4 pb-1 text-[11px] font-semibold text-emerald-400 uppercase tracking-wider">
                        Akun
                    </div>

                    <!-- Profil Pengguna -->
                    <a href="{{ route('profil') }}" 
                       class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('profil') ? 'bg-emerald-600 text-white shadow-md' : 'text-emerald-100 hover:bg-emerald-800/60 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span>Profil Saya</span>
                    </a>

                </nav>
            </div>

            <!-- Bagian Bawah Sidebar: User Info & Logout Button -->
            <div class="p-4 border-t border-emerald-800/80 bg-black/20">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-emerald-700 border border-emerald-500/50 flex items-center justify-center font-bold text-xs text-white uppercase shrink-0">
                            {{ substr(Auth::user()->name, 0, 2) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-white break-words leading-tight">{{ Auth::user()->name }}</p>
                            <p class="text-[11px] text-emerald-300 font-mono break-all leading-tight">NIP: {{ Auth::user()->nip }}</p>
                        </div>
                    </div>

                    <!-- Form Logout -->
                    <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" 
                                title="Keluar dari Sistem" 
                                class="p-2 text-emerald-300 hover:text-rose-300 hover:bg-rose-950/40 rounded-lg transition"
                                onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?')">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

        </aside>

        <!-- KONTEN AREA UTAMA -->
        <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
            
            <!-- TOPBAR HEADER -->
            <header class="sticky top-0 z-30 @hasSection('light_glass_theme') bg-white/75 backdrop-blur-xl border-b border-emerald-500/15 shadow-xs @else bg-white border-b border-slate-200/90 shadow-xs @endif">
                <div class="px-3 sm:px-6 lg:px-8 py-3 sm:py-3.5 flex items-center justify-between gap-3">
                    
                    <!-- Mobile Hamburger Button & Title -->
                    <div class="flex items-center space-x-2.5 sm:space-x-3 min-w-0 flex-1">
                        <button type="button" 
                                id="mobileSidebarToggle" 
                                class="p-2 rounded-lg text-slate-600 hover:text-emerald-800 hover:bg-emerald-50 lg:hidden focus:outline-none shrink-0"
                                aria-label="Buka Menu Navigasi">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>
                        <div class="min-w-0 flex-1">
                            <h1 class="text-sm sm:text-base lg:text-lg font-bold text-slate-900 leading-tight truncate">
                                @yield('page_title', 'Home')
                            </h1>
                            <p class="text-[11px] sm:text-xs text-slate-500 hidden sm:block truncate">
                                Direktorat Jenderal Badan Peradilan Agama &bull; Mahkamah Agung Republik Indonesia
                            </p>
                        </div>
                    </div>

                    <!-- Right Topbar: Satker Pill, Waktu, dan User Profile -->
                    <div class="flex items-center space-x-2 sm:space-x-4 shrink-0">
                        
                        <!-- Badge Satker Aktif -->
                        <div class="hidden lg:flex items-center px-3 py-1.5 rounded-full bg-emerald-50/90 border border-emerald-200/80 text-xs font-medium text-emerald-800 max-w-xs">
                            <svg class="w-3.5 h-3.5 mr-1.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span class="truncate leading-tight">{{ Auth::user()->satuan_kerja }}</span>
                        </div>

                        <!-- Info Waktu -->
                        <div class="hidden xl:block text-right text-xs text-slate-500">
                            <div class="font-medium text-slate-700" id="currentDate">
                                {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y') }}
                            </div>
                            <div class="text-[11px] text-slate-400">Waktu Indonesia</div>
                        </div>

                        <!-- User Profile Dropdown Button -->
                        <div class="flex items-center space-x-2 pl-2 sm:pl-3 border-l border-slate-200">
                            <a href="{{ route('profil') }}" class="flex items-center space-x-2 hover:opacity-80 transition" title="Profil Saya">
                                <div class="w-8 h-8 rounded-full bg-badilag-800 text-white font-bold text-xs flex items-center justify-center shadow-xs shrink-0">
                                    {{ substr(Auth::user()->name, 0, 2) }}
                                </div>
                                <span class="hidden md:inline-block text-xs font-semibold text-slate-700 truncate max-w-[120px] leading-tight">
                                    {{ Auth::user()->name }}
                                </span>
                            </a>
                        </div>

                    </div>

                </div>
            </header>

            <!-- KONTEN UTAMA HALAMAN -->
            <main class="flex-1 p-3 sm:p-6 lg:p-8">
                @yield('content')
            </main>

            <!-- FOOTER RESMI KONSISTEN -->
            <footer class="py-3 sm:py-4 px-4 sm:px-6 text-center text-xs text-slate-500 border-t @hasSection('light_glass_theme') border-emerald-500/15 bg-white/70 backdrop-blur-md @else border-slate-200 bg-white @endif">
                <p>&copy; {{ date('Y') }} Direktorat Jenderal Badan Peradilan Agama &bull; Mahkamah Agung RI</p>
            </footer>

        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('mobileSidebarToggle');
            const sidebar = document.getElementById('mainSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');

            function closeSidebar() {
                if (sidebar) sidebar.classList.add('-translate-x-full');
                if (backdrop) backdrop.classList.add('hidden');
            }

            function openSidebar() {
                if (sidebar) sidebar.classList.remove('-translate-x-full');
                if (backdrop) backdrop.classList.remove('hidden');
            }

            if (toggleBtn && sidebar && backdrop) {
                toggleBtn.addEventListener('click', function () {
                    const isClosed = sidebar.classList.contains('-translate-x-full');
                    if (isClosed) {
                        openSidebar();
                    } else {
                        closeSidebar();
                    }
                });

                backdrop.addEventListener('click', closeSidebar);

                // Auto close on Esc key
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' || e.key === 'Esc') {
                        closeSidebar();
                    }
                });

                // Auto close on clicking any link inside sidebar when on mobile
                sidebar.querySelectorAll('a').forEach(link => {
                    link.addEventListener('click', function() {
                        if (window.innerWidth < 1024) {
                            closeSidebar();
                        }
                    });
                });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>

