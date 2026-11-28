<!-- BAGIAN 12: KORELASI JABATAN -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        12. KORELASI JABATAN
    </div>

    @php
        $korelasiList = is_array($uraianTugas->korelasi_jabatan) 
            ? array_values(array_filter($uraianTugas->korelasi_jabatan, fn($x) => is_array($x) && (!empty($x['jabatan']) || !empty($x['unit_kerja']) || !empty($x['dalam_hal']))))
            : [];
    @endphp

    <table class="print-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">NO</th>
                <th class="text-center" style="width: 200px;">JABATAN</th>
                <th class="text-center" style="width: 220px;">UNIT KERJA / INSTANSI</th>
                <th class="text-center">DALAM HAL</th>
            </tr>
        </thead>
        <tbody>
            @forelse($korelasiList as $idx => $kor)
                <tr>
                    <td class="text-center font-mono font-medium">{{ $idx + 1 }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">{{ $kor['jabatan'] ?? '-' }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">{{ $kor['unit_kerja'] ?? '-' }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">{{ $kor['dalam_hal'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td class="text-center font-mono">-</td>
                    <td class="text-center italic text-slate-500">-</td>
                    <td class="text-center italic text-slate-500">-</td>
                    <td class="text-center italic text-slate-500">-</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- BAGIAN 13: KONDISI LINGKUNGAN KERJA -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        13. KONDISI LINGKUNGAN KERJA
    </div>

    @php
        $lingkunganKamus = $kamus['lingkungan_kerja'] ?? [
            'tempat_kerja' => ['huruf' => 'a', 'label' => 'Tempat kerja'],
            'suhu' => ['huruf' => 'b', 'label' => 'Suhu'],
            'udara' => ['huruf' => 'c', 'label' => 'Udara'],
            'keadaan_ruangan' => ['huruf' => 'd', 'label' => 'Keadaan Ruangan'],
            'letak' => ['huruf' => 'e', 'label' => 'Letak'],
            'penerangan' => ['huruf' => 'f', 'label' => 'Penerangan'],
            'suara' => ['huruf' => 'g', 'label' => 'Suara'],
            'keadaan_tempat_kerja' => ['huruf' => 'h', 'label' => 'Keadaan tempat kerja'],
            'getaran' => ['huruf' => 'i', 'label' => 'Getaran'],
        ];
        $lingkunganData = is_array($uraianTugas->lingkungan_kerja) ? $uraianTugas->lingkungan_kerja : [];
    @endphp

    <table class="print-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">NO</th>
                <th class="text-center" style="width: 250px;">ASPEK</th>
                <th class="text-center">FAKTOR</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lingkunganKamus as $key => $aspek)
                <tr>
                    <td class="text-center font-mono font-medium">{{ $aspek['huruf'] ?? '-' }}.</td>
                    <td class="font-medium text-slate-800">{{ $aspek['label'] ?? '-' }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">
                        {{ !empty($lingkunganData[$key]) ? $lingkunganData[$key] : '-' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<!-- BAGIAN 14: RISIKO BAHAYA -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        14. RISIKO BAHAYA
    </div>

    @php
        $risikoList = is_array($uraianTugas->risiko_bahaya) 
            ? array_values(array_filter($uraianTugas->risiko_bahaya, fn($x) => is_array($x) && (!empty($x['bahaya']) || !empty($x['penyebab']))))
            : [];
    @endphp

    <table class="print-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">NO</th>
                <th class="text-center" style="width: 250px;">NAMA RISIKO (FISIK / MENTAL)</th>
                <th class="text-center">PENYEBAB</th>
            </tr>
        </thead>
        <tbody>
            @forelse($risikoList as $idx => $r)
                <tr>
                    <td class="text-center font-mono font-medium">{{ $idx + 1 }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">{{ $r['bahaya'] ?? '-' }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">{{ $r['penyebab'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td class="text-center font-mono">-</td>
                    <td class="text-center italic text-slate-500">-</td>
                    <td class="text-center italic text-slate-500">-</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

