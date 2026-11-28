<!-- BAGIAN 15: SYARAT JABATAN LAIN -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        15. SYARAT JABATAN LAIN
    </div>

    <!-- 15.a Keterampilan Kerja -->
    <div class="mt-2 text-[9.5pt]">
        <div class="font-bold text-slate-900">a. Keterampilan Kerja :</div>
        <div class="pl-4 text-justify leading-relaxed mt-0.5 text-slate-800">
            {{ $uraianTugas->keterampilan_kerja ?: '-' }}
        </div>
    </div>

    <!-- 15.b Bakat Kerja -->
    <div class="mt-3 text-[9.5pt]">
        <div class="font-bold text-slate-900">b. Bakat Kerja :</div>
        @php
            $bakatList = is_array($uraianTugas->bakat_kerja) ? $uraianTugas->bakat_kerja : [];
            $bakatKamus = $kamus['bakat_kerja'] ?? [];
        @endphp
        @if(!empty($bakatList))
            <ol class="list-decimal pl-8 space-y-1 mt-0.5 text-justify leading-relaxed">
                @foreach($bakatList as $bCode)
                    @php $bInfo = $bakatKamus[$bCode] ?? null; @endphp
                    <li class="pl-1">
                        <strong>{{ $bCode }} ({{ $bInfo['nama'] ?? $bCode }})</strong> : 
                        {{ $bInfo['keterangan'] ?? '-' }}
                    </li>
                @endforeach
            </ol>
        @else
            <div class="pl-4 italic text-slate-500 mt-0.5">-</div>
        @endif
    </div>

    <!-- 15.c Temperamen Kerja -->
    <div class="mt-3 text-[9.5pt]">
        <div class="font-bold text-slate-900">c. Temperamen Kerja :</div>
        @php
            $tempList = is_array($uraianTugas->temperamen_kerja) ? $uraianTugas->temperamen_kerja : [];
            $tempKamus = $kamus['temperamen_kerja'] ?? [];
        @endphp
        @if(!empty($tempList))
            <ol class="list-decimal pl-8 space-y-1 mt-0.5 text-justify leading-relaxed">
                @foreach($tempList as $tCode)
                    @php $tInfo = $tempKamus[$tCode] ?? null; @endphp
                    <li class="pl-1">
                        <strong>{{ $tCode }} - {{ $tInfo['nama'] ?? $tCode }}</strong> : 
                        {{ $tInfo['keterangan'] ?? '-' }}
                    </li>
                @endforeach
            </ol>
        @else
            <div class="pl-4 italic text-slate-500 mt-0.5">-</div>
        @endif
    </div>

    <!-- 15.d Minat Kerja -->
    <div class="mt-3 text-[9.5pt]">
        <div class="font-bold text-slate-900">d. Minat Kerja :</div>
        @php
            $minatList = is_array($uraianTugas->minat_kerja) ? $uraianTugas->minat_kerja : [];
            $minatKamus = $kamus['minat_kerja'] ?? [];
        @endphp
        @if(!empty($minatList))
            <ol class="list-decimal pl-8 space-y-1 mt-0.5 text-justify leading-relaxed">
                @foreach($minatList as $mCode)
                    @php $mInfo = $minatKamus[$mCode] ?? null; @endphp
                    <li class="pl-1">
                        <strong>Kode {{ $mCode }}</strong> : 
                        {{ $mInfo['keterangan'] ?? '-' }}
                    </li>
                @endforeach
            </ol>
        @else
            <div class="pl-4 italic text-slate-500 mt-0.5">-</div>
        @endif
    </div>

    <!-- 15.e Upaya Fisik -->
    <div class="mt-3 text-[9.5pt]">
        <div class="font-bold text-slate-900">e. Upaya Fisik :</div>
        <div class="pl-4 text-justify leading-relaxed mt-0.5 text-slate-800">
            {{ $uraianTugas->upaya_fisik ?: '-' }}
        </div>
    </div>

    <!-- 15.f Kondisi Fisik -->
    <div class="mt-3 text-[9.5pt]">
        <div class="font-bold text-slate-900">f. Kondisi Fisik :</div>
        @php
            $kf = is_array($uraianTugas->kondisi_fisik) ? $uraianTugas->kondisi_fisik : [];
        @endphp
        <div class="pl-4 mt-0.5 space-y-0.5">
            <div>1) Jenis Kelamin : {{ !empty($kf['jenis_kelamin']) ? $kf['jenis_kelamin'] : '-' }}</div>
            <div>2) Umur : {{ !empty($kf['umur']) ? $kf['umur'] : '-' }}</div>
            <div>3) Tinggi Badan : {{ !empty($kf['tinggi_badan']) ? $kf['tinggi_badan'] : '-' }}</div>
            <div>4) Berat Badan : {{ !empty($kf['berat_badan']) ? $kf['berat_badan'] : '-' }}</div>
            <div>5) Postur Badan : {{ !empty($kf['postur_badan']) ? $kf['postur_badan'] : '-' }}</div>
            <div>6) Penampilan : {{ !empty($kf['penampilan']) ? $kf['penampilan'] : '-' }}</div>
        </div>
    </div>

    <!-- 15.g Fungsi Pekerjaan -->
    <div class="mt-3 text-[9.5pt]">
        <div class="font-bold text-slate-900">g. Fungsi Pekerjaan :</div>
        @php
            $fData = is_array($uraianTugas->fungsi_data) ? $uraianTugas->fungsi_data : [];
            $fOrang = is_array($uraianTugas->fungsi_orang) ? $uraianTugas->fungsi_orang : [];
            $fdKamus = $kamus['fungsi_data'] ?? [];
            $foKamus = $kamus['fungsi_orang'] ?? [];
        @endphp
        <div class="pl-4 mt-0.5 space-y-2">
            <!-- Fungsi Data -->
            <div>
                <span class="font-semibold text-slate-800">1) Hubungan dengan Data :</span>
                @if(!empty($fData))
                    <div class="pl-4 space-y-0.5 mt-0.5">
                        @foreach($fData as $fdCode)
                            <div>&bull; <strong>{{ $fdCode }}</strong> : {{ $fdKamus[$fdCode]['keterangan'] ?? '-' }}</div>
                        @endforeach
                    </div>
                @else
                    <span class="italic text-slate-500 pl-1">-</span>
                @endif
            </div>

            <!-- Fungsi Orang -->
            <div>
                <span class="font-semibold text-slate-800">2) Hubungan dengan Orang :</span>
                @if(!empty($fOrang))
                    <div class="pl-4 space-y-0.5 mt-0.5">
                        @foreach($fOrang as $foCode)
                            <div>&bull; <strong>{{ $foCode }}</strong> : {{ $foKamus[$foCode]['keterangan'] ?? '-' }}</div>
                        @endforeach
                    </div>
                @else
                    <span class="italic text-slate-500 pl-1">-</span>
                @endif
            </div>
        </div>
    </div>

</div>

