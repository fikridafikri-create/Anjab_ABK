<!-- BAGIAN 8: BAHAN KERJA -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        8. BAHAN KERJA
    </div>

    <table class="print-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">NO</th>
                <th class="text-center" style="width: 250px;">BAHAN KERJA</th>
                <th class="text-center">PENGGUNAAN DALAM TUGAS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($uraianTugas->bahanKerja as $idx => $bk)
                <tr>
                    <td class="text-center font-mono font-medium">{{ $idx + 1 }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">{{ $bk->nama ?: '-' }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">
                        @if(!empty($bk->penggunaan))
                            {!! nl2br(e($bk->penggunaan)) !!}
                        @elseif($bk->semua_tugas)
                            Seluruh butir kegiatan dalam uraian tugas
                        @elseif($bk->tugasPokok && $bk->tugasPokok->isNotEmpty())
                            @foreach($bk->tugasPokok as $t)
                                <div class="py-0.5 leading-snug">{{ $t->uraian ?: '-' }}</div>
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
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

<!-- BAGIAN 9: PERANGKAT KERJA -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        9. PERANGKAT KERJA
    </div>

    <table class="print-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">NO</th>
                <th class="text-center" style="width: 250px;">PERANGKAT KERJA</th>
                <th class="text-center">PENGGUNAAN DALAM TUGAS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($uraianTugas->perangkatKerja as $idx => $pk)
                <tr>
                    <td class="text-center font-mono font-medium">{{ $idx + 1 }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">{{ $pk->nama ?: '-' }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">
                        @if(!empty($pk->penggunaan))
                            {!! nl2br(e($pk->penggunaan)) !!}
                        @elseif($pk->semua_tugas)
                            Seluruh butir kegiatan dalam uraian tugas
                        @elseif($pk->tugasPokok && $pk->tugasPokok->isNotEmpty())
                            @foreach($pk->tugasPokok as $t)
                                <div class="py-0.5 leading-snug">{{ $t->uraian ?: '-' }}</div>
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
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

