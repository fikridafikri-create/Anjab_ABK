<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title', 'Login') - SI ANJAB & ABK | Ditjen Badilag Mahkamah Agung RI</title>
    
    <!-- Favicon resmi Mahkamah Agung RI (logo_ma.png) -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo_ma.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo_ma.png') }}">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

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

    <style>
        /* Modern Web Guidance: Validate input after interaction */
        input:user-invalid {
            border-color: #ef4444 !important;
            background-color: #fef2f2 !important;
        }
        input:user-valid:not([type="checkbox"]):not([type="radio"]) {
            border-color: #22c55e;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-slate-50 flex flex-col justify-between">

    @yield('content')

    <!-- Footer Konsisten -->
    <footer class="py-4 text-center text-xs text-slate-500 border-t border-slate-200 bg-white/70 backdrop-blur-sm">
        <div class="max-w-7xl mx-auto px-4">
            <p>&copy; {{ date('Y') }} Direktorat Jenderal Badan Peradilan Agama, Mahkamah Agung RI</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

