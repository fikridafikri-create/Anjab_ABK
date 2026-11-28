@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $delta = 1; // Jumlah halaman yang ditampilkan di kiri/kanan halaman aktif

        $pages = [];
        if ($last <= 5) {
            $pages = range(1, $last);
        } else {
            $left = max(2, $current - $delta);
            $right = min($last - 1, $current + $delta);

            $pages[] = 1;
            if ($left > 2) {
                $pages[] = '...';
            }
            for ($i = $left; $i <= $right; $i++) {
                $pages[] = $i;
            }
            if ($right < $last - 1) {
                $pages[] = '...';
            }
            $pages[] = $last;
        }
    @endphp

    <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
        
        {{-- 1. TAMPILAN MOBILE (RINGKAS & MINIMALIS) --}}
        <div class="flex items-center justify-between w-full sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400 bg-slate-50 cursor-not-allowed inline-flex items-center space-x-1 font-semibold select-none">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition inline-flex items-center space-x-1 font-semibold shadow-2xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </a>
            @endif

            <span class="text-xs text-slate-600 font-medium">
                Hal <strong class="text-slate-900 font-bold">{{ $current }}</strong> dari <strong class="text-slate-900 font-bold">{{ $last }}</strong>
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition inline-flex items-center space-x-1 font-semibold shadow-2xs">
                    <span>Next</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400 bg-slate-50 cursor-not-allowed inline-flex items-center space-x-1 font-semibold select-none">
                    <span>Next</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif
        </div>

        {{-- 2. TAMPILAN DESKTOP (KOMPAK & ELEGAN, TIDAK PANJANG) --}}
        <div class="hidden sm:flex sm:items-center sm:justify-between w-full">
            
            {{-- Keterangan Data --}}
            <p class="text-xs text-slate-500">
                Menampilkan 
                <span class="font-bold text-slate-800">{{ $paginator->firstItem() ?? 0 }}</span>
                sampai 
                <span class="font-bold text-slate-800">{{ $paginator->lastItem() ?? 0 }}</span>
                dari 
                <span class="font-bold text-slate-800">{{ $paginator->total() }}</span> 
                data
            </p>

            {{-- Klaster Tombol Navigasi Minimalis --}}
            <div class="inline-flex items-center space-x-1 bg-white p-1 rounded-xl border border-slate-200/90 shadow-2xs">
                
                {{-- Tombol Previous (<) --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Sebelumnya" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-300 bg-slate-50 cursor-not-allowed select-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-600 hover:text-badilag-800 hover:bg-emerald-50 transition" title="Halaman Sebelumnya">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                @endif

                {{-- Angka Halaman (Minimized Sliding Window) --}}
                @foreach ($pages as $p)
                    @if ($p === '...')
                        <span class="w-7 h-8 flex items-center justify-center text-slate-400 font-bold select-none text-xs">&hellip;</span>
                    @elseif ($p == $current)
                        <span aria-current="page" class="min-w-[32px] h-8 px-2 rounded-lg flex items-center justify-center bg-badilag-800 text-white font-bold text-xs shadow-xs">
                            {{ $p }}
                        </span>
                    @else
                        <a href="{{ $paginator->url($p) }}" class="min-w-[32px] h-8 px-2 rounded-lg flex items-center justify-center text-slate-700 hover:text-badilag-800 hover:bg-emerald-50 text-xs font-semibold transition" title="Halaman {{ $p }}">
                            {{ $p }}
                        </a>
                    @endif
                @endforeach

                {{-- Tombol Next (>) --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-600 hover:text-badilag-800 hover:bg-emerald-50 transition" title="Halaman Selanjutnya">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Selanjutnya" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-300 bg-slate-50 cursor-not-allowed select-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </span>
                @endif

            </div>

        </div>

    </nav>
@endif
