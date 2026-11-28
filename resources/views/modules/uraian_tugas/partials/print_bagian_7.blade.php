<!-- BAGIAN 7: HASIL KERJA -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        7. HASIL KERJA
    </div>

    <table class="print-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">NO</th>
                <th class="text-center">HASIL KERJA</th>
                <th class="text-center" style="width: 140px;">SATUAN HASIL</th>
            </tr>
        </thead>
        <tbody>
            @forelse($uraianTugas->hasilKerja as $idx => $hk)
                <tr>
                    <td class="text-center font-mono font-medium">{{ $idx + 1 }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">{{ $hk->hasil_kerja }}</td>
                    <td class="text-center break-words">{{ $hk->satuan_hasil ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td class="text-center font-mono">-</td>
                    <td class="text-center italic text-slate-500">-</td>
                    <td class="text-center font-mono">-</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

