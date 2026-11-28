<!-- BAGIAN 6: TUGAS POKOK -->
<div class="mt-4">
    <div class="section-header">
        6. TUGAS POKOK
    </div>

    <table class="print-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">NO</th>
                <th class="text-center">URAIAN TUGAS</th>
                <th class="text-center" style="width: 90px;">HASIL KERJA</th>
                <th class="text-center" style="width: 65px;">JUMLAH HASIL</th>
                <th class="text-center" style="width: 80px;">WAKTU PENYELESAIAN (JAM)</th>
                <th class="text-center" style="width: 70px;">WAKTU EFEKTIF (JAM)</th>
                <th class="text-center" style="width: 75px;">KEBUTUHAN PEGAWAI</th>
            </tr>
        </thead>
        <tbody>
            @php
                $currentGroup = null;
                $noCounter = 1;
                $we = (float)($uraianTugas->waktu_efektif ?: 1300);
                $weFormatted = (float)$we == (int)$we ? (int)$we : number_format($we, 2, ',', '.');
                $totalWaktu = 0;
            @endphp

            @forelse($uraianTugas->tugasPokok as $tp)
                @php
                    $kelompok = trim((string)($tp->kelompok ?? ''));
                    $jml = (float)$tp->jumlah_hasil;
                    $jam = (float)$tp->waktu_jam;
                    $totalWaktu += $jam;

                    // Satuan hasil: prefill dari hasil_kerja lama jika satuan_hasil kosong
                    $satuan = $tp->satuan_hasil;
                    if (empty($satuan) && !empty($tp->hasil_kerja)) {
                        $satuan = $tp->hasil_kerja;
                    }

                    // Format angka tanpa desimal jika bilangan bulat
                    $jmlFormatted = ((float)$jml == (int)$jml) ? (int)$jml : number_format($jml, 2, ',', '.');
                    $jamFormatted = ((float)$jam == (int)$jam) ? (int)$jam : number_format($jam, 2, ',', '.');

                    // Kebutuhan baris
                    if ($jml > 0 && $jam > 0 && $we > 0) {
                        $kebRow = ($jml * $jam) / $we;
                        $kebFormatted = number_format(round($kebRow, 2), 2, ',', '.');
                    } else {
                        $kebFormatted = '-';
                    }
                @endphp

                {{-- Baris Header Kelompok (jika terisi) --}}
                @if($kelompok !== '' && $kelompok !== $currentGroup)
                    @php $currentGroup = $kelompok; @endphp
                    <tr class="bg-slate-100 font-bold">
                        <td colspan="7" class="py-1 px-2 uppercase text-slate-800 tracking-wide text-xs">
                            {{ $kelompok }}
                        </td>
                    </tr>
                @endif

                {{-- Baris Butir Tugas --}}
                <tr>
                    <td class="text-center font-mono font-medium">{{ $noCounter++ }}</td>
                    <td class="leading-relaxed text-justify break-words [overflow-wrap:anywhere]">{{ $tp->uraian }}</td>
                    <td class="text-center break-words">{{ $satuan ?: '-' }}</td>
                    <td class="text-center font-mono">{{ $jmlFormatted }}</td>
                    <td class="text-center font-mono">{{ $jamFormatted }}</td>
                    <td class="text-center font-mono">{{ $weFormatted }}</td>
                    <td class="text-center font-mono font-semibold">{{ $kebFormatted }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center italic py-2 text-slate-500">
                        Belum ada butir tugas pokok yang diisi.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            @php
                $isSemuaNol = $uraianTugas->semua_angka_nol;
                $totWaktuFormatted = ((float)$totalWaktu == (int)$totalWaktu) ? (int)$totalWaktu : number_format($totalWaktu, 2, ',', '.');
                $totKebFormatted = number_format($uraianTugas->total_kebutuhan_rounded, 2, ',', '.');
            @endphp
            {{-- Baris JUMLAH --}}
            <tr class="font-bold bg-slate-50">
                <td colspan="4" class="text-right py-1 px-3 uppercase tracking-wider">JUMLAH</td>
                <td class="text-center font-mono">{{ $isSemuaNol ? $totWaktuFormatted : $totWaktuFormatted }}</td>
                <td class="text-center font-mono">-</td>
                <td class="text-center font-mono">{{ $isSemuaNol ? '-' : $totKebFormatted }}</td>
            </tr>
            {{-- Baris JUMLAH PEGAWAI --}}
            <tr class="font-bold bg-slate-100">
                <td colspan="6" class="text-right py-1.5 px-3 uppercase tracking-wider">JUMLAH PEGAWAI</td>
                <td class="text-center font-mono font-bold text-slate-900">
                    {{ $isSemuaNol ? 'Belum dihitung' : $uraianTugas->jumlah_pegawai . ' Orang' }}
                </td>
            </tr>
        </tfoot>
    </table>
</div>

