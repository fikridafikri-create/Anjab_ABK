<!-- BAGIAN 4 - 5: IKHTISAR & KUALIFIKASI JABATAN -->
<div class="space-y-3 mt-4 break-inside-avoid">
    <table class="w-full text-xs" style="border-collapse: collapse;">
        <tbody>
            <!-- 4. Ikhtisar Jabatan -->
            <tr>
                <td class="w-8 font-bold align-top py-1">4.</td>
                <td class="w-48 font-bold align-top py-1 uppercase">IKHTISAR JABATAN</td>
                <td class="w-4 align-top py-1">:</td>
                <td class="align-top py-1 text-slate-900 leading-relaxed text-justify break-words [overflow-wrap:anywhere]">
                    {!! nl2br(e($uraianTugas->ikhtisar ?: '-')) !!}
                </td>
            </tr>

            <!-- 5. Kualifikasi Jabatan -->
            <tr>
                <td class="font-bold align-top py-1">5.</td>
                <td class="font-bold align-top py-1 uppercase">KUALIFIKASI JABATAN</td>
                <td class="align-top py-1">:</td>
                <td class="align-top py-1"></td>
            </tr>
            <tr>
                <td></td>
                <td colspan="3" class="pl-4 py-0.5">
                    <table class="w-full text-xs" style="border-collapse: collapse;">
                        <tbody>
                            <!-- a. Pendidikan Formal -->
                            <tr>
                                <td class="w-6 align-top py-1 font-semibold">a.</td>
                                <td class="w-44 align-top py-1 font-semibold text-slate-800">Pendidikan Formal</td>
                                <td class="w-3 align-top py-1">:</td>
                                <td class="align-top py-1 text-slate-900 leading-relaxed break-words [overflow-wrap:anywhere]">
                                    {!! nl2br(e($uraianTugas->pendidikan_formal ?: '-')) !!}
                                </td>
                            </tr>

                            <!-- b. Pendidikan dan Pelatihan -->
                            <tr>
                                <td class="align-top py-1 font-semibold">b.</td>
                                <td class="align-top py-1 font-semibold text-slate-800">Pendidikan dan Pelatihan</td>
                                <td class="align-top py-1">:</td>
                                <td class="align-top py-1 text-slate-900">
                                    @php
                                        $diklat = $uraianTugas->pendidikan_pelatihan ?? [];
                                        $filteredDiklat = array_filter($diklat, fn($v) => trim((string)$v) !== '');
                                    @endphp
                                    @if(!empty($filteredDiklat))
                                        <ol class="list-decimal list-outside pl-4 space-y-0.5">
                                            @foreach($filteredDiklat as $d)
                                                <li class="leading-relaxed break-words [overflow-wrap:anywhere]">{{ $d }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                            </tr>

                            <!-- c. Pengalaman Kerja -->
                            <tr>
                                <td class="align-top py-1 font-semibold">c.</td>
                                <td class="align-top py-1 font-semibold text-slate-800">Pengalaman Kerja</td>
                                <td class="align-top py-1">:</td>
                                <td class="align-top py-1 text-slate-900">
                                    @php
                                        $pengalaman = $uraianTugas->pengalaman_kerja ?? [];
                                        $filteredPengalaman = array_filter($pengalaman, fn($v) => trim((string)$v) !== '');
                                    @endphp
                                    @if(!empty($filteredPengalaman))
                                        <ol class="list-decimal list-outside pl-4 space-y-0.5">
                                            @foreach($filteredPengalaman as $p)
                                                <li class="leading-relaxed break-words [overflow-wrap:anywhere]">{{ $p }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</div>

