<!-- BAGIAN 10: TANGGUNG JAWAB -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        10. TANGGUNG JAWAB
    </div>

    @php
        $tjList = is_array($uraianTugas->tanggung_jawab) 
            ? array_values(array_filter(array_map('trim', $uraianTugas->tanggung_jawab), fn($x) => $x !== '')) 
            : [];
    @endphp

    @if(!empty($tjList))
        <ol class="list-decimal pl-5 space-y-1 text-justify text-[9.5pt] leading-relaxed">
            @foreach($tjList as $tj)
                <li class="pl-1 break-words [overflow-wrap:anywhere]">{!! nl2br(e($tj)) !!}</li>
            @endforeach
        </ol>
    @else
        <div class="text-[9.5pt] text-slate-700 italic pl-1">-</div>
    @endif
</div>

<!-- BAGIAN 11: WEWENANG -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        11. WEWENANG
    </div>

    @php
        $wwList = is_array($uraianTugas->wewenang) 
            ? array_values(array_filter(array_map('trim', $uraianTugas->wewenang), fn($x) => $x !== '')) 
            : [];
    @endphp

    @if(!empty($wwList))
        <ol class="list-decimal pl-5 space-y-1 text-justify text-[9.5pt] leading-relaxed">
            @foreach($wwList as $ww)
                <li class="pl-1 break-words [overflow-wrap:anywhere]">{!! nl2br(e($ww)) !!}</li>
            @endforeach
        </ol>
    @else
        <div class="text-[9.5pt] text-slate-700 italic pl-1">-</div>
    @endif
</div>

